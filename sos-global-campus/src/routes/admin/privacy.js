// Privacy & data: data-subject requests, breach register, consent overview (Sri Lanka PDPA)
const db = require('../../db');
const notify = require('../../services/notify');
const { POLICY_VERSION } = require('../../services/legal');

const nowLK = () => new Date(Date.now() + 5.5 * 3600e3).toISOString().slice(0, 19).replace('T', ' ');
const dt = (v) => (/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/.test(v || '') ? String(v).slice(0, 16).replace('T', ' ') + ':00' : null);

async function anonymise(studentId) {
  // personal details removed; payment and attendance rows stay (legal record keeping) but no longer identify the person
  await db.query(`UPDATE students SET name=CONCAT('Deleted student ', student_id), mobile='0000000000', whatsapp=NULL, email=NULL, parent_name=NULL, parent_mobile=NULL,
    photo=NULL, status='inactive', pin_hash='x', card_token=CONCAT('del', id, '-', FLOOR(RAND()*1000000)) WHERE id=?`, [studentId]);
  await db.query('DELETE FROM push_subscriptions WHERE owner_type='student' AND owner_id=?', [studentId]).catch(() => {});
}

module.exports = (router, can) => {
  router.get('/privacy', can('privacy.manage'), async (req, res, next) => {
    try {
      const tab = ['requests', 'breaches', 'consent'].includes(req.query.tab) ? req.query.tab : 'requests';
      const requests = await db.query(`SELECT r.*, s.student_id sid, s.name sname FROM data_requests r JOIN students s ON s.id=r.student_id ORDER BY (r.status='open') DESC, r.id DESC LIMIT 200`);
      const breaches = await db.query('SELECT b.*, u.name by_name FROM data_breaches b LEFT JOIN users u ON u.id=b.created_by ORDER BY b.id DESC LIMIT 100');
      const [c] = await db.query(`SELECT COUNT(*) total, SUM(consent_version=?) current_ok, SUM(consent_at IS NULL) never FROM students WHERE status='active'`, [POLICY_VERSION]);
      const needing = tab === 'consent' ? await db.query(`SELECT id, student_id, name, consent_at, consent_version FROM students WHERE status='active' AND (consent_version IS NULL OR consent_version<>?) ORDER BY student_id LIMIT 300`, [POLICY_VERSION]) : [];
      res.render('admin/privacy', { title: 'Privacy & data', active: 'privacy', tab, requests, breaches, c, needing, version: POLICY_VERSION, now: nowLK() });
    } catch (e) { next(e); }
  });

  router.post('/privacy/requests/:id', can('privacy.manage'), async (req, res) => {
    try {
      const r = await db.one('SELECT * FROM data_requests WHERE id=?', [req.params.id]);
      if (!r) throw new Error('Request not found');
      const status = req.body.status === 'rejected' ? 'rejected' : 'done';
      const response = String(req.body.response || '').trim().slice(0, 1000) || null;
      if (status === 'rejected' && !response) throw new Error('Give a reason when you decline a request');
      if (status === 'done' && r.type === 'erasure' && req.body.anonymise === '1') await anonymise(r.student_id);
      await db.update('data_requests', { status, response, handled_by: req.user.id, closed_at: nowLK() }, 'id=?', [r.id]);
      if (!(status === 'done' && r.type === 'erasure' && req.body.anonymise === '1'))
        notify.broadcast({ title: 'Your privacy request was ' + (status === 'done' ? 'completed' : 'answered'), body: response || 'Open Privacy & my data for details.', link: '/portal/privacy', audience: 'student', target_id: r.student_id, category: 'privacy', sent_by: req.user.id }, {}).catch(() => {});
      req.flash('success', 'Request updated');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/privacy');
  });

  router.post('/privacy/breaches', can('privacy.manage'), async (req, res) => {
    try {
      const b = req.body;
      const disc = dt(b.discovered_at); if (!disc) throw new Error('Enter when the breach was discovered');
      if (!String(b.description || '').trim()) throw new Error('Describe what happened');
      await db.insert('data_breaches', {
        occurred_at: dt(b.occurred_at), discovered_at: disc, description: String(b.description).trim().slice(0, 3000),
        data_affected: String(b.data_affected || '').trim().slice(0, 300) || null, people_affected: String(b.people_affected || '').trim().slice(0, 100) || null,
        actions: String(b.actions || '').trim().slice(0, 3000) || null, created_by: req.user.id,
      });
      req.flash('success', 'Breach recorded. If it may harm people, notify the Data Protection Authority and those affected without delay.');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/privacy?tab=breaches');
  });
  router.post('/privacy/breaches/:id', can('privacy.manage'), async (req, res) => {
    const b = req.body;
    await db.update('data_breaches', {
      reported_dpa: b.reported_dpa === '1' ? 1 : 0, reported_at: b.reported_dpa === '1' ? (dt(b.reported_at) || nowLK()) : null,
      notified_people: b.notified_people === '1' ? 1 : 0, actions: String(b.actions || '').trim().slice(0, 3000) || null,
    }, 'id=?', [req.params.id]);
    req.flash('success', 'Breach record updated');
    res.redirect('/admin/privacy?tab=breaches');
  });
};
