const db = require('../db');
const settings = require('./settings');
const notify = require('./notify');
const { currentMonth, monthRange, monthLabel, todayLK, token, money, payLabel } = require('../helpers');

/** Next student ID, e.g. branch code AV -> AV001 ; online -> ON001 */
async function nextStudentId(prefix) {
  const s = await settings.all();
  const digits = Math.max(3, Number(s.id_digits) || 3);
  const conn = await db.getPool().getConnection();
  try {
    await conn.beginTransaction();
    await conn.query('INSERT IGNORE INTO id_counters (prefix, last_no) VALUES (?, 0)', [prefix]);
    const [[row]] = await conn.query('SELECT last_no FROM id_counters WHERE prefix=? FOR UPDATE', [prefix]);
    let n = row.last_no + 1;
    // skip any IDs that already exist (e.g. manual imports)
    for (;;) {
      const id = prefix + String(n).padStart(digits, '0');
      const [ex] = await conn.query('SELECT id FROM students WHERE student_id=?', [id]);
      if (!ex.length) break; n++;
    }
    await conn.query('UPDATE id_counters SET last_no=? WHERE prefix=?', [n, prefix]);
    await conn.commit();
    return prefix + String(n).padStart(digits, '0');
  } catch (e) { await conn.rollback(); throw e; } finally { conn.release(); }
}

async function prefixFor(classType, branchId) {
  const s = await settings.all();
  if (classType === 'physical' && branchId) {
    const b = await db.one('SELECT code FROM branches WHERE id=?', [branchId]);
    if (b) return b.code.toUpperCase();
  }
  return (s.online_prefix || 'ON').toUpperCase();
}

/** Monthly fee for a student: class fee, half card, free card or a custom amount */
function feeAmount(base, type, custom) {
  base = Number(base) || 0;
  if (type === 'free') return 0;
  if (type === 'half') return Math.round(base / 2 * 100) / 100;
  if (type === 'custom' && custom != null && custom !== '') return Math.max(0, Number(custom) || 0);
  return base;
}
const FEE_LABELS = { full: 'Full fee', half: 'Half card', free: 'Free card', custom: 'Special fee' };

async function getFull(id) {
  const r = await getFullRaw(id);
  if (r && r.class_id) { r.class_fee = r.monthly_fee; r.monthly_fee = feeAmount(r.monthly_fee, r.fee_type, r.fee_custom); r.fee_label = FEE_LABELS[r.fee_type] || FEE_LABELS.full; }
  return r;
}
async function getFullRaw(id) {
  return db.one(`SELECT s.*, b.name AS branch_name, b.code AS branch_code, c.name AS class_name, c.monthly_fee, c.course_fee, c.admission_enabled, c.admission_fee, c.admission_from, c.due_day, c.class_type AS c_type, c.schedule
    FROM students s LEFT JOIN branches b ON b.id=s.branch_id LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?`, [id]);
}

const JOIN_GRACE_DAYS = 7; // joined after the due day -> 7 days to pay that first month

function addDays(ymd, n) {
  const d = new Date(ymd + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}

/**
 * Fee items for one enrollment (a class from a start month to an end month).
 * Used for the current class and for earlier classes kept in student_class_history.
 */
function enrollmentItems(e, cls, pays, today, cur) {
  const start = e.start || cur;
  const joined = e.joined || `${start}-01`;
  const end = e.end && e.end < cur ? e.end : cur;
  const dueDay = String(Math.min(28, cls.due_day || 10)).padStart(2, '0');
  const find = (type, month) => pays.find(p => p.pay_type === type && (type !== 'monthly' || p.month === month));
  const st = (p) => !p ? 'unpaid' : p.status === 'pending' ? 'pending' : p.method === 'waived' ? 'waived' : 'paid';
  const settled = (s) => s === 'paid' || s === 'waived' || s === 'pending' || s === 'free';
  const freeCard = e.feeType === 'free';
  const monthBase = feeAmount(cls.monthly_fee, e.feeType, e.feeCustom);
  // Monthly fees are always due on the CLASS's due day (no per-student or join-date exceptions).
  const monthDue = (m) => `${m}-${dueDay}`;
  // Admission / course fee (one-off): the class due day of the join month, +7 days if the student joined after it.
  const dueFor = (m) => {
    let d = monthDue(m);
    if (m === start && joined > d) d = addDays(joined, JOIN_GRACE_DAYS);
    return d;
  };
  const k = (key) => (e.prefix || '') + key;
  const lbl = (l) => (e.labelPrefix || '') + l;
  const items = [];
  // Admission fee: per class, when enabled. Students who were already in the class when it was
  // switched on are marked exempt (unless the office chose to charge them too).
  const admFee = Number(cls.admission_fee) || 0;
  const admPay = find('admission');
  const admApplies = (cls.admission_enabled && admFee > 0 && !e.exempt && !freeCard) || !!admPay;
  let admissionOk = true, courseOk = true;
  if (admApplies) {
    const status = st(admPay);
    let dueDate = dueFor(start);
    // switched on after this student joined -> 7 days from the day it was switched on
    const enabledOn = cls.admission_from ? String(cls.admission_from).slice(0, 10) : null;
    if (enabledOn && enabledOn > dueDate) dueDate = addDays(enabledOn, JOIN_GRACE_DAYS);
    const grace = status === 'unpaid' && today <= dueDate;
    admissionOk = settled(status) || grace;
    const amount = admPay && status !== 'unpaid' && admPay.method !== 'waived' ? Number(admPay.amount) : admFee;
    items.push({ key: k('admission'), type: 'admission', month: null, label: lbl('Admission fee'), amount, status, payment: admPay, dueDate, grace, overdue: status === 'unpaid' && !grace });
  }
  if (Number(cls.course_fee) > 0 && ((!e.courseExempt && !freeCard) || find('course'))) {
    const p = find('course');
    const status = st(p);
    const dueDate = dueFor(start);
    const grace = status === 'unpaid' && today <= dueDate;
    courseOk = settled(status) || grace;
    items.push({ key: k('course'), type: 'course', month: null, label: lbl('Course fee'), amount: Number(cls.course_fee), status, payment: p, dueDate, grace, overdue: status === 'unpaid' && !grace });
  }
  const entryOk = admissionOk && courseOk;
  // months from the start month up to the end month (never future months)
  for (const m of start <= end ? monthRange(start, end) : []) {
    const p = find('monthly', m);
    const isAbs = !p && e.absent && e.absent.has(m);
    const status = isAbs ? 'absent' : !p && monthBase <= 0 ? 'free' : st(p);
    const dueDate = monthDue(m);
    const grace = status === 'unpaid' && today <= dueDate;
    const amount = p && status !== 'unpaid' && p.method !== 'waived' && Number(p.amount) > 0 ? Number(p.amount) : monthBase;
    items.push({ key: k(m), type: 'monthly', month: m, label: lbl(monthLabel(m)), amount, status, payment: p, dueDate, grace, overdue: status === 'unpaid' && !grace, open: entryOk && !isAbs && (settled(status) || grace) });
  }
  for (const it of items) { it.classId = cls.id; it.className = cls.name; it.past = !!e.prefix; }
  return { items, admissionOk, courseOk: entryOk };
}

/**
 * Payment ledger for a student.
 * - Current class: months from the join month up to the CURRENT month (no future months).
 *   A month is open when paid / cleared / slip pending, or unpaid but on or before its due date.
 * - Earlier classes (after an upgrade / move): any dues still unpaid there are listed first,
 *   labelled with the old class name, so nothing owed is lost when a student changes class.
 */
async function ledger(student) {
  const empty = { items: [], payable: null, access: new Set(), outstanding: 0, courseOk: true, pastDue: [] };
  const cur = currentMonth();
  const today = todayLK();
  const items = [];
  // earlier classes
  const absRows = student.id ? await db.query('SELECT class_id, month FROM absent_months WHERE student_id=?', [student.id]) : [];
  const absFor = (cid) => new Set(absRows.filter(a => !a.class_id || a.class_id === cid).map(a => a.month));
  const hist = student.id ? await db.query('SELECT * FROM student_class_history WHERE student_id=? ORDER BY start_month, id', [student.id]) : [];
  for (const h of hist) {
    const hc = await db.one('SELECT * FROM classes WHERE id=?', [h.class_id]);
    if (!hc) continue;
    const hp = await db.query(`SELECT * FROM payments WHERE student_id=? AND class_id=? AND (status='approved' OR (status='pending' AND method<>'online')) ORDER BY id DESC`, [student.id, hc.id]);
    const r = enrollmentItems({ start: h.start_month, joined: h.joined ? String(h.joined).slice(0, 10) : null, end: h.end_month, exempt: !!h.admission_exempt, courseExempt: !!h.course_exempt, absent: absFor(hc.id), prefix: `h${h.id}:`, labelPrefix: `${hc.name} · ` }, hc, hp, today, cur);
    // only what is still owed (or waiting for approval) from an old class is shown
    // never in the old class for a full month (moved straight away) -> its entry fees are not owed
    const noMonths = h.start_month > h.end_month;
    items.push(...r.items.filter(i => (i.status === 'unpaid' && !(noMonths && i.type !== 'monthly')) || i.status === 'pending').map(i => ({ ...i, grace: false, overdue: i.status === 'unpaid', histId: h.id })));
  }
  const cls = student.class_id ? await db.one('SELECT * FROM classes WHERE id=?', [student.class_id]) : null;
  let cr = { items: [], admissionOk: true, courseOk: true };
  if (cls) {
    const pays = await db.query(`SELECT * FROM payments WHERE student_id=? AND class_id=? AND (status='approved' OR (status='pending' AND method<>'online')) ORDER BY id DESC`, [student.id, cls.id]);
    const start = student.class_start || cur;
    cr = enrollmentItems({ absent: absFor(cls.id), feeType: student.fee_type, feeCustom: student.fee_custom, start, joined: student.class_joined ? String(student.class_joined).slice(0, 10) : `${start}-01`, exempt: Number(student.admission_exempt_class) === cls.id, courseExempt: Number(student.course_exempt_class) === cls.id }, cls, pays, today, cur);
    items.push(...cr.items);
  }
  if (!items.length && !cls) return empty;
  const payable = items.find(i => i.status === 'unpaid') || null;
  const access = new Set(cr.items.filter(i => i.type === 'monthly' && i.open).map(i => i.month));
  const outstanding = items.filter(i => i.status === 'unpaid').reduce((a, i) => a + i.amount, 0);
  const admission = cr.items.find(i => i.type === 'admission') || null;
  const pastDue = items.filter(i => i.past && i.status === 'unpaid');
  return { cls, items, payable, access, outstanding, courseOk: cr.courseOk, admissionOk: cr.admissionOk, admission, pastDue, joined: student.class_joined };
}

async function nextReceiptNo(paymentId) {
  const m = currentMonth().replace('-', '').slice(2);
  return `R${m}${String(paymentId).padStart(5, '0')}`;
}

/** Approve a payment, give receipt no, send notifications */
async function approvePayment(paymentId, userId) {
  const p = await db.one('SELECT * FROM payments WHERE id=?', [paymentId]);
  if (!p) throw new Error('Payment not found');
  if (p.status === 'approved') return p;
  const receipt = p.receipt_no || await nextReceiptNo(p.id);
  await db.query("UPDATE payments SET status='approved', receipt_no=?, approved_by=?, approved_at=NOW(), reject_reason=NULL WHERE id=?", [receipt, userId || null, p.id]);
  const student = await getFull(p.student_id);
  if (p.method !== 'waived') {
    const s = await settings.all();
    const base = notify.baseUrl(s);
    const item = p.pay_type === 'monthly' ? monthLabel(p.month) + ' fee' : payLabel(p);
    const receiptUrl = `${base}/receipt/${receipt}?t=${student.card_token.slice(0, 10)}`;
    await notify.studentEvent('payment', student, { item, amount: money(p.amount), receipt_no: receipt, receipt_url: receiptUrl }, {
      title: 'Payment approved ✔', body: `${item} — LKR ${money(p.amount)} received. Receipt ${receipt}.`, link: '/portal/payments', category: 'payment',
    });
  } else {
    await notify.broadcast({ title: 'Month cleared', body: `${payLabel(p)} has been cleared by the office.`, audience: 'student', target_id: student.id, category: 'payment', link: '/portal/payments' });
  }
  return db.one('SELECT * FROM payments WHERE id=?', [p.id]);
}

async function rejectPayment(paymentId, userId, reason) {
  const p = await db.one('SELECT * FROM payments WHERE id=?', [paymentId]);
  if (!p) throw new Error('Payment not found');
  await db.update('payments', { status: 'rejected', reject_reason: reason || 'Not verified', approved_by: userId }, 'id=?', [p.id]);
  const student = await getFull(p.student_id);
  const item = p.pay_type === 'monthly' ? monthLabel(p.month) + ' fee' : payLabel(p);
  await notify.studentEvent('reject', student, { item, reason: reason || 'Not verified' }, {
    title: 'Payment not approved', body: `${item}: ${reason || 'Not verified'}. Please submit again.`, link: '/portal/payments', category: 'payment',
  });
}

function newCardToken() { return token(16); }

module.exports = { feeAmount, FEE_LABELS, nextStudentId, prefixFor, getFull, ledger, enrollmentItems, approvePayment, rejectPayment, newCardToken };
