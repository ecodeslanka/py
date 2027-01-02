const express = require('express');
const db = require('../db');
const { requireUser, can } = require('../middleware/auth');
const studentsSvc = require('../services/students');
const notify = require('../services/notify');
const sms = require('../services/sms');
const settings = require('../services/settings');
const { uploads, url } = require('../middleware/upload');
const { todayLK, currentMonth, money, fill, fmtDate, displayMobile } = require('../helpers');

const router = express.Router();
router.use(requireUser);

router.get('/', can('attendance.mark', 'payments.collect'), async (req, res, next) => {
  try {
    const bw = req.user.branch_id ? ' AND s.branch_id=' + Number(req.user.branch_id) : '';
    const today = await db.query(`SELECT a.*, s.student_id AS sid, s.name, c.name AS class_name FROM attendance a JOIN students s ON s.id=a.student_id JOIN classes c ON c.id=a.class_id
      WHERE a.att_date=? AND a.mode='qr' ${bw} ORDER BY a.id DESC LIMIT 50`, [todayLK()]);
    const [cash] = await db.query(`SELECT COUNT(*) n, COALESCE(SUM(p.amount),0) total FROM payments p JOIN students s ON s.id=p.student_id WHERE p.method='cash' AND p.status='approved' AND DATE(p.created_at)=? ${bw}`, [todayLK()]);
    res.render('cashier/index', { title: 'Cashier & QR Attendance', today, cash, active: 'cashier' });
  } catch (e) { next(e); }
});

async function findStudent(req, sid) {
  const code = String(sid || '').trim().toUpperCase();
  const row = await db.one('SELECT id, branch_id FROM students WHERE student_id=?', [code]);
  if (!row) throw new Error('Student not found: ' + code);
  if (req.user.branch_id && row.branch_id && row.branch_id !== req.user.branch_id) throw new Error('This student belongs to another branch');
  return studentsSvc.getFull(row.id);
}

router.get('/lookup', can('attendance.mark', 'payments.collect'), async (req, res) => {
  try {
    const st = await findStudent(req, req.query.sid);
    const canC = req.user.perms.includes('students.contact');
    const led = await studentsSvc.ledger(st);
    const att = st.class_id ? await db.one('SELECT * FROM attendance WHERE student_id=? AND class_id=? AND att_date=?', [st.id, st.class_id, todayLK()]) : null;
    const last = await db.query("SELECT att_date FROM attendance WHERE student_id=? ORDER BY att_date DESC LIMIT 5", [st.id]);
    res.json({
      ok: true,
      student: { id: st.id, sid: st.student_id, name: st.name, photo: st.photo, mobile: canC ? displayMobile(st.mobile) : null, parent: canC ? st.parent_name : null, parent_mobile: canC ? displayMobile(st.parent_mobile) : null, branch: st.branch_name, cls: st.class_name, type: st.class_type, status: st.status },
      items: led.items.map(i => ({ key: i.key, type: i.type, past: !!i.past, label: i.label, amount: i.amount, amountTxt: money(i.amount), status: i.status, overdue: i.overdue, grace: i.grace, due: fmtDate(i.dueDate), receipt: i.payment && i.payment.receipt_no })),
      payable: led.payable ? { key: led.payable.key, label: led.payable.label, amount: led.payable.amount, amountTxt: money(led.payable.amount) } : null,
      admission: led.admission ? { status: led.admission.status, amountTxt: money(led.admission.amount), overdue: led.admission.overdue } : null,
      pastDue: led.pastDue.length ? { n: led.pastDue.length, amountTxt: money(led.pastDue.reduce((a, i) => a + i.amount, 0)), classes: [...new Set(led.pastDue.map(i => i.className))].join(', ') } : null,
      outstanding: money(led.outstanding), dueCount: led.items.filter(i => i.status === 'unpaid').length,
      currentPaid: led.access.has(currentMonth()),
      attendedToday: !!att, last: last.map(l => fmtDate(l.att_date)),
      canCollect: req.user.perms.includes('payments.collect'), autoApprove: (await settings.all()).cashier_auto_approve === '1' || req.user.perms.includes('payments.approve'), canMark: req.user.perms.includes('attendance.mark'), canAbsent: req.user.perms.includes('students.absent') && !!st.class_id,
    });
  } catch (e) { res.json({ ok: false, error: e.message }); }
});

router.post('/attend', can('attendance.mark'), async (req, res) => {
  try {
    const st = await findStudent(req, req.body.sid);
    if (!st.class_id) throw new Error('Student has no class assigned');
    const r = await db.query('INSERT IGNORE INTO attendance (student_id, class_id, att_date, month, mode, marked_by) VALUES (?,?,?,?,?,?)',
      [st.id, st.class_id, todayLK(), currentMonth(), 'qr', req.user.id]);
    if (!r.affectedRows) return res.json({ ok: true, already: true, message: 'Already marked today' });
    const S = await settings.all();
    if (S.ev_attendance_sms === '1') {
      sms.send([st.parent_mobile || st.mobile], fill(S.tpl_attendance, { institute: S.institute_name, name: st.name, student_id: st.student_id, class: st.class_name, date: fmtDate(todayLK()) })).catch(() => {});
    }
    res.json({ ok: true, message: `Attendance marked for ${st.name}` });
  } catch (e) { res.json({ ok: false, error: e.message }); }
});

router.post('/absent', can('students.absent'), async (req, res) => {
  try {
    const st = await findStudent(req, req.body.sid);
    await require('../services/absent').mark(req, st, req.body.month || currentMonth(), req.body.reason);
    res.json({ ok: true, message: `${st.name} marked absent. No fee for that month; pays from the next month.` });
  } catch (e) { res.json({ ok: false, error: e.message }); }
});

router.post('/collect', can('payments.collect'), uploads.slip.single('slip'), async (req, res) => {
  try {
    if (!req.file) throw new Error('Upload the payment slip photo first. A slip is required for every payment.');
    const st = await findStudent(req, req.body.sid);
    const led = await studentsSvc.ledger(st);
    if (!led.payable) throw new Error('Nothing due for this student');
    if (req.body.key && req.body.key !== led.payable.key) throw new Error('Collect the oldest due first: ' + led.payable.label);
    const item = led.payable;
    const amount = req.body.amount ? Number(req.body.amount) : item.amount;
    if (!(amount > 0)) throw new Error('Enter a valid amount');
    const id = await db.insert('payments', { student_id: st.id, class_id: item.classId, pay_type: item.type, month: item.month, amount, method: 'cash', status: 'pending', created_by: req.user.id, slip_path: req.file ? url('slips', req.file) : null, note: (req.body.note || '').slice(0, 250) || null });
    const S = await settings.all();
    if (S.cashier_auto_approve === '1' || req.user.perms.includes('payments.approve')) {
      const p = await studentsSvc.approvePayment(id, req.user.id);
      return res.json({ ok: true, message: `LKR ${money(amount)} collected for ${item.label}`, receipt: p.receipt_no, receiptUrl: '/receipt/' + p.receipt_no });
    }
    notify.staffAlert('payments.approve', { title: 'Cashier payment to approve', body: `${st.student_id} · ${item.label} · LKR ${money(amount)}`, url: '/admin/payments?status=pending' }, st.branch_id).catch(() => {});
    res.json({ ok: true, pending: true, message: `LKR ${money(amount)} recorded for ${item.label}. Waiting for approval${req.file ? ' (slip attached)' : ''}.` });
  } catch (e) { res.json({ ok: false, error: e.message }); }
});

module.exports = router;
