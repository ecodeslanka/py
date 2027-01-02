const db = require('../../db');
const notify = require('../../services/notify');
const push = require('../../services/push');
const audit = require('../../services/audit');
const { uploads, url } = require('../../middleware/upload');

const nowLK = () => new Date(Date.now() + 5.5 * 3600e3).toISOString().slice(0, 19).replace('T', ' ');

// Send one logged bulk message now (after approval, or straight away for approvers)
async function dispatch(m, decidedBy) {
  const r = await notify.broadcast({ title: m.title, body: m.body || '', image: m.image || null, link: m.link || null, audience: m.audience, target_id: m.target_id, category: 'announcement', sent_by: m.requested_by },
    { sms: !!m.ch_sms, whatsapp: !!m.ch_wa });
  await db.update('bulk_messages', { status: 'sent', decided_by: decidedBy, decided_at: nowLK(), notification_id: r.id, recipients: r.recipients == null ? null : r.recipients }, 'id=?', [m.id]);
  return r;
}

module.exports = (router, can) => {
  router.get('/notifications', can('notifications.send', 'notifications.approve'), async (req, res, next) => {
    try {
      const canApprove = req.user.perms.includes('notifications.approve');
      const own = canApprove ? '' : ' AND m.requested_by=' + Number(req.user.id);
      const rows = await db.query(`SELECT m.*, ur.name requester, ud.name decider, ux.name deleter,
        (SELECT COUNT(*) FROM notification_reads r WHERE r.notification_id=m.notification_id) read_count
        FROM bulk_messages m LEFT JOIN users ur ON ur.id=m.requested_by LEFT JOIN users ud ON ud.id=m.decided_by LEFT JOIN users ux ON ux.id=m.deleted_by
        WHERE 1=1 ${own} ORDER BY (m.status='pending') DESC, m.id DESC LIMIT 200`);
      const branches = await db.query('SELECT id, name, code FROM branches WHERE active=1 ORDER BY name');
      const classes = await db.query('SELECT id, name, class_type FROM classes WHERE active=1 ORDER BY name');
      const [subs] = await db.query("SELECT COUNT(DISTINCT owner_id) n FROM push_subscriptions WHERE owner_type='student'");
      res.render('admin/notifications', { title: 'Notifications', rows, branches, classes, subs: subs.n, pre: req.query, canApprove });
    } catch (e) { next(e); }
  });

  router.post('/notifications/send', can('notifications.send', 'notifications.approve'), uploads.banner.single('image'), async (req, res) => {
    try {
      const b = req.body;
      if (!b.title || !b.title.trim()) throw new Error('Title is required');
      let audience = b.audience || 'all', target = null, tname = null;
      if (audience === 'branch') { target = Number(b.branch_id); const x = target && await db.one('SELECT name FROM branches WHERE id=?', [target]); tname = x && x.name; }
      if (audience === 'class') { target = Number(b.class_id); const x = target && await db.one('SELECT name FROM classes WHERE id=?', [target]); tname = x && x.name; }
      if (audience === 'student') {
        const s = await db.one('SELECT id, student_id, name FROM students WHERE student_id=?', [String(b.student_code || '').trim().toUpperCase()]);
        if (!s) throw new Error('Student ID not found'); target = s.id; tname = s.student_id + ' · ' + s.name;
      }
      if (['branch', 'class'].includes(audience) && !target) throw new Error('Select the ' + audience);
      if (req.user.branch_id && ['all', 'online', 'physical'].includes(audience)) { audience = 'branch'; target = req.user.branch_id; const x = await db.one('SELECT name FROM branches WHERE id=?', [target]); tname = x && x.name; }
      const row = {
        title: b.title.trim().slice(0, 200), body: (b.body || '').trim() || null, image: req.file ? url('banners', req.file) : null, link: (b.link || '').trim() || null,
        audience, target_id: target, target_name: tname, ch_sms: b.ch_sms === '1' ? 1 : 0, ch_wa: b.ch_wa === '1' ? 1 : 0, status: 'pending', requested_by: req.user.id,
      };
      const id = await db.insert('bulk_messages', row);
      if (req.user.perms.includes('notifications.approve')) {
        const r = await dispatch({ ...row, id }, req.user.id);
        let msg = `Notification sent to ${r.recipients ?? 'staff'} recipient(s) · ${r.pushed} push delivered`;
        if (r.sms) msg += ` · SMS: ${r.sms.ok ? 'sent' : r.sms.message}`;
        if (b.ch_wa === '1') msg += ` · WhatsApp: ${r.whatsapp} queued (sent one by one)`;
        req.flash('success', msg);
      } else {
        notify.staffAlert('notifications.approve', { title: 'Message waiting for approval', body: `${req.user.name}: ${row.title}`, url: '/admin/notifications' }, null).catch(() => {});
        req.flash('success', 'Your message was sent to the admin for approval. Students get it after it is approved.');
      }
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/notifications');
  });

  router.post('/notifications/:id/approve', can('notifications.approve'), async (req, res) => {
    try {
      const m = await db.one('SELECT * FROM bulk_messages WHERE id=?', [req.params.id]);
      if (!m || m.status !== 'pending' || m.deleted_at) throw new Error('This message is not waiting for approval');
      // claim it first so a double click cannot send twice
      const c = await db.query("UPDATE bulk_messages SET status='sent', decided_by=?, decided_at=? WHERE id=? AND status='pending'", [req.user.id, nowLK(), m.id]);
      if (!c.affectedRows) throw new Error('Already handled');
      const r = await dispatch(m, req.user.id);
      await audit.log(req, 'approve', 'message', m.id, `Approved message "${m.title}" (${m.audience}${m.target_name ? ': ' + m.target_name : ''})`, null);
      if (m.requested_by) push.toUsers([m.requested_by], { title: 'Your message was approved', body: m.title, url: '/admin/notifications', icon: '/img/icon-192.png' }).catch(() => {});
      req.flash('success', `Approved and sent to ${r.recipients ?? 'staff'} recipient(s) · ${r.pushed} push delivered`);
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/notifications');
  });

  router.post('/notifications/:id/reject', can('notifications.approve'), async (req, res) => {
    try {
      const m = await db.one('SELECT * FROM bulk_messages WHERE id=?', [req.params.id]);
      if (!m || m.status !== 'pending') throw new Error('This message is not waiting for approval');
      const note = String(req.body.note || '').trim().slice(0, 300) || null;
      await db.update('bulk_messages', { status: 'rejected', decided_by: req.user.id, decided_at: nowLK(), decision_note: note }, 'id=?', [m.id]);
      await audit.log(req, 'reject', 'message', m.id, `Rejected message "${m.title}"`, { note });
      if (m.requested_by) push.toUsers([m.requested_by], { title: 'Your message was not approved', body: note || m.title, url: '/admin/notifications', icon: '/img/icon-192.png' }).catch(() => {});
      req.flash('success', 'Message rejected. Nothing was sent.');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/notifications');
  });

  // Nothing is ever really deleted: the message is hidden from students and the full copy stays in the log + activity log
  router.post('/notifications/:id/delete', can('notifications.approve'), async (req, res) => {
    try {
      const m = await db.one('SELECT * FROM bulk_messages WHERE id=?', [req.params.id]);
      if (!m) throw new Error('Message not found');
      if (m.deleted_at) throw new Error('Already deleted');
      const n = m.notification_id ? await db.one('SELECT * FROM notifications WHERE id=?', [m.notification_id]) : null;
      await audit.log(req, 'delete', 'message', m.id, `Deleted message "${m.title}" (${m.status}, ${m.audience}${m.target_name ? ': ' + m.target_name : ''})`, { message: m, notification: n });
      await db.update('bulk_messages', { deleted_at: nowLK(), deleted_by: req.user.id }, 'id=?', [m.id]);
      if (m.notification_id) await db.query('UPDATE notifications SET deleted_at=? WHERE id=?', [nowLK(), m.notification_id]);
      req.flash('success', 'Message removed for students. A full copy is kept in the log.');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/notifications');
  });
};
