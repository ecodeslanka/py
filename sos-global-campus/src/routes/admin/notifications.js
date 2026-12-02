const db = require('../../db');
const notify = require('../../services/notify');
const { uploads, url } = require('../../middleware/upload');

module.exports = (router, can) => {
  router.get('/notifications', can('notifications.send'), async (req, res, next) => {
    try {
      const rows = await db.query(`SELECT n.*, u.name sender,
        CASE n.audience WHEN 'branch' THEN (SELECT name FROM branches WHERE id=n.target_id) WHEN 'class' THEN (SELECT name FROM classes WHERE id=n.target_id)
          WHEN 'student' THEN (SELECT CONCAT(student_id,' · ',name) FROM students WHERE id=n.target_id) ELSE NULL END target_name,
        (SELECT COUNT(*) FROM notification_reads r WHERE r.notification_id=n.id) read_count
        FROM notifications n LEFT JOIN users u ON u.id=n.sent_by WHERE n.category IN ('announcement','class') OR n.sent_by IS NOT NULL ORDER BY n.id DESC LIMIT 100`);
      const branches = await db.query('SELECT id, name, code FROM branches WHERE active=1 ORDER BY name');
      const classes = await db.query('SELECT id, name, class_type FROM classes WHERE active=1 ORDER BY name');
      const [subs] = await db.query("SELECT COUNT(DISTINCT owner_id) n FROM push_subscriptions WHERE owner_type='student'");
      res.render('admin/notifications', { title: 'Notifications', rows, branches, classes, subs: subs.n, pre: req.query });
    } catch (e) { next(e); }
  });

  router.post('/notifications/send', can('notifications.send'), uploads.banner.single('image'), async (req, res) => {
    try {
      const b = req.body;
      if (!b.title) throw new Error('Title is required');
      let audience = b.audience || 'all', target = null;
      if (audience === 'branch') target = Number(b.branch_id);
      if (audience === 'class') target = Number(b.class_id);
      if (audience === 'student') {
        const s = await db.one('SELECT id FROM students WHERE student_id=?', [String(b.student_code || '').trim().toUpperCase()]);
        if (!s) throw new Error('Student ID not found'); target = s.id;
      }
      if (['branch', 'class'].includes(audience) && !target) throw new Error('Select the ' + audience);
      if (req.user.branch_id && ['all', 'online', 'physical'].includes(audience)) { audience = 'branch'; target = req.user.branch_id; }
      const r = await notify.broadcast({ title: b.title.trim(), body: (b.body || '').trim(), image: req.file ? url('banners', req.file) : null, link: b.link || null, audience, target_id: target, category: 'announcement', sent_by: req.user.id },
        { sms: b.ch_sms === '1', whatsapp: b.ch_wa === '1' });
      let msg = `Notification sent to ${r.recipients ?? 'staff'} recipient(s) · ${r.pushed} push delivered`;
      if (r.sms) msg += ` · SMS: ${r.sms.ok ? 'sent' : r.sms.message}`;
      if (b.ch_wa === '1') msg += ` · WhatsApp: ${r.whatsapp} queued (sent one by one)`;
      req.flash('success', msg);
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/notifications');
  });

  router.post('/notifications/:id/delete', can('notifications.send'), async (req, res) => {
    await db.query('DELETE FROM notification_reads WHERE notification_id=?', [req.params.id]);
    await db.query('DELETE FROM notifications WHERE id=?', [req.params.id]);
    req.flash('success', 'Notification deleted');
    res.redirect('/admin/notifications');
  });
};
