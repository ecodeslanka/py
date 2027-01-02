const express = require('express');
const db = require('../db');
const push = require('../services/push');
const { timeAgo } = require('../helpers');

const router = express.Router();

function visibleWhere(req) {
  if (req.student) {
    const s = req.student;
    return [`n.deleted_at IS NULL AND (n.audience='all' OR (n.audience=? ) OR (n.audience='branch' AND n.target_id=?) OR (n.audience='class' AND n.target_id=?) OR (n.audience='student' AND n.target_id=?))
      AND n.created_at >= DATE_SUB(?, INTERVAL 7 DAY)`, [s.class_type, s.branch_id || 0, s.class_id || 0, s.id, s.created_at], 'student', s.id];
  }
  if (req.user) return ["n.deleted_at IS NULL AND n.audience='staff'", [], 'user', req.user.id];
  return null;
}

async function feed(req, limit = 30, sinceId = 0) {
  const v = visibleWhere(req);
  if (!v) return null;
  const [w, p, type, oid] = v;
  const rows = await db.query(`SELECT n.*, (r.notification_id IS NOT NULL) AS is_read FROM notifications n
    LEFT JOIN notification_reads r ON r.notification_id=n.id AND r.owner_type=? AND r.owner_id=?
    WHERE ${w} AND n.id > ? ORDER BY n.id DESC LIMIT ?`, [type, oid, ...p, sinceId, limit]);
  const [{ unread }] = await db.query(`SELECT COUNT(*) unread FROM notifications n
    LEFT JOIN notification_reads r ON r.notification_id=n.id AND r.owner_type=? AND r.owner_id=?
    WHERE ${w} AND r.notification_id IS NULL`, [type, oid, ...p]);
  return { rows, unread: Number(unread), type, oid };
}

router.get('/vapid', async (req, res, next) => { try { res.json({ key: await push.publicKey() }); } catch (e) { next(e); } });

router.post('/push/subscribe', async (req, res, next) => {
  try {
    if (req.body && req.body.s) { try { req.body = JSON.parse(Buffer.from(req.body.s, 'base64').toString('utf8')); } catch { return res.status(400).json({ ok: false }); } }
    if (req.student) await push.subscribe('student', req.student.id, req.body);
    else if (req.user) await push.subscribe('user', req.user.id, req.body);
    else return res.status(401).json({ ok: false });
    res.json({ ok: true });
  } catch (e) { next(e); }
});

router.get('/notifications', async (req, res, next) => {
  try {
    const f = await feed(req, 20, Number(req.query.since) || 0);
    if (!f) return res.status(401).json({ ok: false });
    // pending approvals badge for staff
    let pending = 0;
    if (req.user && req.user.perms.includes('payments.approve')) {
      const bw = req.user.branch_id ? ' AND s.branch_id=' + Number(req.user.branch_id) : '';
      const [r] = await db.query(`SELECT COUNT(*) n FROM payments p JOIN students s ON s.id=p.student_id WHERE p.status='pending'${bw}`);
      pending = Number(r.n);
    }
    res.json({ ok: true, unread: f.unread, pending, items: f.rows.map(n => ({ id: n.id, title: n.title, body: n.body, image: n.image, link: n.link, read: !!n.is_read, ago: timeAgo(n.created_at), category: n.category })) });
  } catch (e) { next(e); }
});

router.post('/notifications/read', async (req, res, next) => {
  try {
    const f = await feed(req, 200, 0);
    if (!f) return res.status(401).json({ ok: false });
    const ids = req.body.id ? [Number(req.body.id)] : f.rows.filter(r => !r.is_read).map(r => r.id);
    for (const id of ids) await db.query('INSERT IGNORE INTO notification_reads (notification_id, owner_type, owner_id) VALUES (?,?,?)', [id, f.type, f.oid]);
    res.json({ ok: true });
  } catch (e) { next(e); }
});

router.feed = feed;
module.exports = router;
