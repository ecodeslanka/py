const express = require('express');
const db = require('../db');
const { requireUser, can } = require('../middleware/auth');
const { currentMonth, addMonths, todayLK } = require('../helpers');

const router = express.Router();
router.use(requireUser);
router.use((req, res, next) => {
  res.locals.active = req.path.split('/')[1] || 'dashboard';
  // branch filter snippet for queries on students alias "s"
  req.bw = req.user.branch_id ? ` AND s.branch_id=${Number(req.user.branch_id)}` : '';
  next();
});

// Home for staff without the "see counts & totals" permission (teachers): no student numbers, only their own work.
async function teacherHome(req, res) {
  const p = req.user.perms; const uid = req.user.id;
  const w = ["c.active=1"]; const q = [];
  if (req.user.branch_id) { w.push("(c.branch_id=? OR c.class_type='online')"); q.push(req.user.branch_id); }
  { const [fr, fp] = await require('../services/teacherClasses').limit(uid); if (fr) { w.push(fr); q.push(...fp); } }
  const classes = await db.query(`SELECT c.id, c.name, c.class_type FROM classes c WHERE ${w.join(' AND ')} ORDER BY c.name`, q);
  const pendingPost = p.includes('updates.manage') ? await db.query(`SELECT u.id, u.update_date, c.name class_name FROM pre_class_updates u JOIN classes c ON c.id=u.class_id
    WHERE u.teacher_id=? AND NOT EXISTS (SELECT 1 FROM post_class_updates po WHERE po.pre_id=u.id) ORDER BY u.update_date DESC LIMIT 8`, [uid]) : [];
  let toReview = 0;
  if (p.includes('assignments.manage')) {
    const [r] = await db.query(`SELECT COUNT(*) n FROM assignment_submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.status='submitted' ${p.includes('assignments.view_all') ? '' : 'AND a.created_by=' + Number(uid)}`).catch(() => [{ n: 0 }]);
    toReview = r.n;
  }
  res.render('admin/teacher-home', { title: 'My work', active: 'dashboard', classes, pendingPost, toReview });
}

router.get('/', async (req, res, next) => {
  try {
    const teachy = ['updates.manage', 'content.manage', 'assignments.manage'].some(x => req.user.perms.includes(x));
    if (!req.user.perms.includes('dashboard.view') && !teachy) {
      if (req.user.perms.includes('attendance.mark') || req.user.perms.includes('payments.collect')) return res.redirect('/cashier');
    }
    if (!req.user.perms.includes('stats.view')) return teacherHome(req, res);
    const bw = req.bw; const cur = currentMonth();
    const [stu] = await db.query(`SELECT COUNT(*) total, SUM(class_type='online') online, SUM(class_type='physical') physical, SUM(class_id IS NULL) noclass FROM students s WHERE status='active' ${bw}`);
    const [pend] = await db.query(`SELECT COUNT(*) n, COALESCE(SUM(p.amount),0) amt FROM payments p JOIN students s ON s.id=p.student_id WHERE p.status='pending' AND p.method<>'online' ${bw}`);
    const [coll] = await db.query(`SELECT COALESCE(SUM(p.amount),0) amt, COUNT(*) n FROM payments p JOIN students s ON s.id=p.student_id WHERE p.status='approved' AND p.method<>'waived' AND DATE_FORMAT(p.approved_at,'%Y-%m')=? ${bw}`, [cur]);
    const [att] = await db.query(`SELECT COUNT(*) n FROM attendance a JOIN students s ON s.id=a.student_id WHERE a.att_date=? ${bw}`, [todayLK()]);
    const [unpaid] = await db.query(`SELECT COUNT(*) n FROM students s WHERE s.status='active' AND s.class_id IS NOT NULL AND s.class_start<=? ${bw}
      AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.student_id=s.id AND p.class_id=s.class_id AND p.month=? AND p.status='approved')`, [cur, cur]);
    const months = []; for (let i = 5; i >= 0; i--) months.push(addMonths(cur, -i));
    const chartRows = await db.query(`SELECT DATE_FORMAT(p.approved_at,'%Y-%m') m, SUM(p.amount) amt FROM payments p JOIN students s ON s.id=p.student_id
      WHERE p.status='approved' AND p.method<>'waived' AND p.approved_at >= ? ${bw} GROUP BY m`, [months[0] + '-01']);
    const chart = months.map(m => ({ m, amt: Number((chartRows.find(r => r.m === m) || {}).amt || 0) }));
    const recentPays = await db.query(`SELECT p.*, s.student_id AS sid, s.name FROM payments p JOIN students s ON s.id=p.student_id WHERE (p.method<>'online' OR p.status='approved') ${bw} ORDER BY p.id DESC LIMIT 8`);
    const recentStu = await db.query(`SELECT s.*, b.name branch_name FROM students s LEFT JOIN branches b ON b.id=s.branch_id WHERE 1=1 ${bw} ORDER BY s.id DESC LIMIT 6`);
    const byBranch = await db.query(`SELECT COALESCE(b.name,'Online') name, COUNT(*) n FROM students s LEFT JOIN branches b ON b.id=s.branch_id WHERE s.status='active' ${bw} GROUP BY name ORDER BY n DESC`);
    res.render('admin/dashboard', { title: 'Dashboard', stu, pend, coll, att, unpaid, chart, recentPays, recentStu, byBranch, cur });
  } catch (e) { next(e); }
});

require('./admin/branches')(router, can);
require('./admin/classes')(router, can);
require('./admin/upgrades')(router, can);
require('./admin/ai')(router, can);
require('./admin/practice')(router, can);
require('./admin/speaking')(router, can);
require('./admin/updates')(router, can);
require('./admin/assignments')(router, can);
require('./admin/privacy')(router, can);
require('./admin/audit')(router, can);
require('./admin/content')(router, can);
require('./admin/students')(router, can);
require('./admin/reglinks')(router, can);
require('./admin/exams')(router, can);
require('./admin/payments')(router, can);
require('./admin/attendance')(router, can);
require('./admin/notifications')(router, can);
require('./admin/reports')(router, can);
require('./admin/users')(router, can);
require('./admin/settings')(router, can);

module.exports = router;
