const db = require('../../db');
const { todayLK } = require('../../helpers');

module.exports = (router, can) => {
  router.get('/attendance', can('attendance.mark', 'attendance.manage'), async (req, res, next) => {
    try {
      const date = /^\d{4}-\d{2}-\d{2}$/.test(req.query.date || '') ? req.query.date : todayLK();
      const classId = Number(req.query.class) || 0;
      const classes = await db.query(`SELECT c.id, c.name, c.class_type FROM classes c WHERE c.active=1 ${req.user.branch_id ? 'AND (c.branch_id=' + Number(req.user.branch_id) + " OR c.class_type='online')" : ''} ORDER BY c.name`);
      let roster = [];
      if (classId) {
        roster = await db.query(`SELECT s.id, s.student_id, s.name, s.photo, a.id att_id, a.mode, a.created_at att_time FROM students s
          LEFT JOIN attendance a ON a.student_id=s.id AND a.class_id=s.class_id AND a.att_date=? WHERE s.class_id=? AND s.status='active' ${req.bw} ORDER BY s.student_id`, [date, classId]);
      }
      const recent = await db.query(`SELECT a.*, s.student_id sid, s.name, c.name class_name FROM attendance a JOIN students s ON s.id=a.student_id JOIN classes c ON c.id=a.class_id
        WHERE a.att_date=? ${req.bw} ORDER BY a.id DESC LIMIT 100`, [date]);
      res.render('admin/attendance', { title: 'Attendance', date, classId, classes, roster, recent });
    } catch (e) { next(e); }
  });

  router.post('/attendance/mark', can('attendance.manage', 'attendance.mark'), async (req, res) => {
    const { date, class_id } = req.body;
    const present = new Set([].concat(req.body.present || []).map(Number));
    const all = [].concat(req.body.all || []).map(Number);
    for (const sid of all) {
      if (present.has(sid)) await db.query('INSERT IGNORE INTO attendance (student_id, class_id, att_date, month, mode, marked_by) VALUES (?,?,?,?,?,?)', [sid, class_id, date, date.slice(0, 7), 'manual', req.user.id]);
      else if (req.user.perms.includes('attendance.manage')) await db.query('DELETE FROM attendance WHERE student_id=? AND class_id=? AND att_date=?', [sid, class_id, date]);
    }
    req.flash('success', 'Attendance saved');
    res.redirect(`/admin/attendance?class=${class_id}&date=${date}`);
  });
};
