// Absent months: a student marked absent owes no fee for that month and simply pays the next one.
const db = require('../db');
const notify = require('./notify');
const audit = require('./audit');
const { currentMonth, addMonths, monthLabel } = require('../helpers');

async function mark(req, st, month, reason) {
  month = String(month || '');
  if (!/^\d{4}-\d{2}$/.test(month)) throw new Error('Choose the month');
  if (!st.class_id) throw new Error('The student has no class');
  const cur = currentMonth();
  if (month > addMonths(cur, 1)) throw new Error('You can mark the current or next month only');
  if (st.class_start && month < st.class_start) throw new Error('That month is before the student joined the class');
  const paid = await db.one("SELECT id FROM payments WHERE student_id=? AND class_id=? AND pay_type='monthly' AND month=? AND (status='approved' OR (status='pending' AND method<>'online'))", [st.id, st.class_id, month]);
  if (paid) throw new Error(monthLabel(month) + ' already has a payment. Delete or reject that payment first.');
  const r = await db.query('INSERT IGNORE INTO absent_months (student_id, class_id, month, reason, marked_by) VALUES (?,?,?,?,?)', [st.id, st.class_id, month, String(reason || '').trim().slice(0, 250) || null, req.user.id]);
  if (!r.affectedRows) throw new Error(monthLabel(month) + ' is already marked absent');
  await audit.log(req, 'absent', 'student', st.id, `${st.student_id} ${st.name} marked absent for ${monthLabel(month)}`, { month, reason: reason || null });
  notify.broadcast({ title: 'Marked absent for ' + monthLabel(month), body: `No class fee is due for ${monthLabel(month)}. You continue with the next month.`, audience: 'student', target_id: st.id, category: 'payment', link: '/portal/payments' }).catch(() => {});
}

async function unmark(req, st, month) {
  const r = await db.query('DELETE FROM absent_months WHERE student_id=? AND month=?', [st.id, month]);
  if (r.affectedRows) await audit.log(req, 'absent-removed', 'student', st.id, `${st.student_id} ${st.name} absent mark removed for ${monthLabel(month)}`, { month });
}

module.exports = { mark, unmark };
