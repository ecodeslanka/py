/**
 * Class upgrade / move with fee history.
 *  - The old class is kept in student_class_history (start month -> month before the effective month),
 *    so its unpaid fees still show (labelled with the old class) unless the office clears them.
 *  - From the effective month the student is in the new class and pays the new class's fee.
 *  - Fees already paid to the old class for months from the effective month on can be moved
 *    to the new class (so the student is not asked to pay that month twice).
 *  - Effective date in the future -> the upgrade is scheduled and applied automatically on that day.
 */
const db = require('../db');
const notify = require('./notify');
const { todayLK, addMonths, monthLabel, money } = require('../helpers');

const DEFAULTS = { dues: 'carry', transfer: true, chargeAdmission: false, notify: true };

async function checkTarget(st, toClass) {
  const c = await db.one('SELECT * FROM classes WHERE id=?', [toClass]);
  if (!c) throw new Error('New class not found');
  if (!c.active) throw new Error(`${c.name} is inactive`);
  if (c.class_type !== st.class_type) throw new Error(`${st.student_id} is a ${st.class_type} student; ${c.name} is an ${c.class_type} class`);
  if (c.class_type === 'physical' && c.branch_id !== st.branch_id) throw new Error(`${c.name} is in another branch than ${st.student_id}`);
  return c;
}

/** Validate and either apply now or schedule. Returns { applied, scheduled, message } */
async function request(studentId, toClass, effective, opts = {}, userId = null) {
  const st = await db.one('SELECT * FROM students WHERE id=?', [studentId]);
  if (!st) throw new Error('Student not found');
  if (!st.class_id) throw new Error(`${st.student_id} has no class yet — assign a class instead of upgrading`);
  if (Number(toClass) === st.class_id) throw new Error(`${st.student_id} is already in that class`);
  if (!/^\d{4}-\d{2}-\d{2}$/.test(effective || '')) throw new Error('Choose the date the new class starts');
  if (effective.slice(0, 7) < (st.class_start || '0000-00')) throw new Error(`The new class cannot start before ${st.student_id} joined the current class (${monthLabel(st.class_start)})`);
  await checkTarget(st, toClass);
  const o = { ...DEFAULTS, ...opts };
  // one scheduled upgrade per student at a time
  await db.query("UPDATE class_upgrades SET status='cancelled', message='Replaced by a newer upgrade' WHERE student_id=? AND status='scheduled'", [st.id]);
  const id = await db.insert('class_upgrades', { student_id: st.id, from_class: st.class_id, to_class: Number(toClass), effective_date: effective, options: JSON.stringify(o), created_by: userId });
  if (effective <= todayLK()) { const r = await apply(id); return { applied: true, ...r }; }
  return { scheduled: true, message: `Scheduled for ${effective}` };
}

async function apply(upgradeId) {
  const u = await db.one('SELECT * FROM class_upgrades WHERE id=?', [upgradeId]);
  if (!u || u.status !== 'scheduled') return { message: 'Nothing to do' };
  try {
    const o = { ...DEFAULTS, ...JSON.parse(u.options || '{}') };
    const st = await db.one('SELECT * FROM students WHERE id=?', [u.student_id]);
    if (!st || st.class_id !== u.from_class) throw new Error('Student is no longer in the original class');
    const to = await checkTarget(st, u.to_class);
    const from = await db.one('SELECT * FROM classes WHERE id=?', [u.from_class]);
    const eff = String(u.effective_date).slice(0, 10);
    const effMonth = eff.slice(0, 7);
    const conn = await db.getPool().getConnection();
    let histId;
    try {
      await conn.beginTransaction();
      const [h] = await conn.query('INSERT INTO student_class_history SET ?', [{
        student_id: st.id, class_id: st.class_id, start_month: st.class_start || effMonth, joined: st.class_joined || null,
        end_month: addMonths(effMonth, -1), admission_exempt: Number(st.admission_exempt_class) === st.class_id ? 1 : 0, course_exempt: Number(st.course_exempt_class) === st.class_id ? 1 : 0,
        moved_to: to.id, reason: 'upgrade', created_by: u.created_by,
      }]);
      histId = h.insertId;
      if (o.transfer) {
        // month fees already paid / waiting to the old class for months in the new class period -> new class
        await conn.query(`UPDATE payments SET class_id=?, note=CONCAT(COALESCE(note,''), IF(note IS NULL OR note='', '', ' · '), ?) WHERE student_id=? AND class_id=? AND pay_type='monthly' AND month>=? AND status IN ('approved','pending')`,
          [to.id, `Moved from ${from.name}`.slice(0, 80), st.id, st.class_id, effMonth]);
      }
      await conn.query('UPDATE students SET class_id=?, class_start=?, class_joined=?, admission_exempt_class=?, course_exempt_class=? WHERE id=?',
        [to.id, effMonth, eff, o.chargeAdmission ? null : to.id, o.chargeAdmission ? null : to.id, st.id]);
      if (o.feeType) await conn.query('UPDATE students SET fee_type=?, fee_custom=? WHERE id=?', [o.feeType, o.feeCustom == null ? null : o.feeCustom, st.id]);
      await conn.commit();
    } catch (e) { await conn.rollback(); throw e; } finally { conn.release(); }

    let cleared = 0;
    if (o.dues === 'clear') {
      const { ledger } = require('./students');
      const fresh = await db.one('SELECT * FROM students WHERE id=?', [st.id]);
      const led = await ledger(fresh);
      for (const it of led.items.filter(i => i.histId === histId && i.status === 'unpaid')) {
        await db.insert('payments', { student_id: st.id, class_id: it.classId, pay_type: it.type, month: it.month, amount: 0, method: 'waived', status: 'approved', approved_by: u.created_by, approved_at: new Date(), note: 'Cleared on class upgrade', created_by: u.created_by });
        cleared++;
      }
    }
    const msg = `Moved to ${to.name} from ${monthLabel(effMonth)}` + (cleared ? ` · ${cleared} old due(s) cleared` : '');
    await db.query("UPDATE class_upgrades SET status='done', applied_at=NOW(), message=? WHERE id=?", [msg, u.id]);
    if (o.notify) {
      await notify.broadcast({ title: 'Class upgraded 🎓', body: `You are now in ${to.name} from ${monthLabel(effMonth)}. Monthly fee ${(() => { const f = require('./students').feeAmount(to.monthly_fee, o.feeType || st.fee_type, o.feeType ? o.feeCustom : st.fee_custom); return f > 0 ? 'LKR ' + money(f) : 'Free'; })()}.`, audience: 'student', target_id: st.id, category: 'class', link: '/portal/class' }).catch(() => {});
    }
    return { message: msg };
  } catch (e) {
    await db.query("UPDATE class_upgrades SET status='failed', message=? WHERE id=?", [String(e.message).slice(0, 250), u.id]);
    throw e;
  }
}

/** Apply every scheduled upgrade that is due (runs on start and every 30 minutes) */
async function runDue() {
  const due = await db.query("SELECT id FROM class_upgrades WHERE status='scheduled' AND effective_date<=? ORDER BY effective_date, id", [todayLK()]);
  let n = 0;
  for (const r of due) { try { await apply(r.id); n++; } catch (e) { console.error('[SOS] upgrade', r.id, e.message); } }
  return n;
}
let timer = null;
function startScheduler() {
  if (timer) return;
  const tick = () => runDue().catch(e => console.error('[SOS] upgrades:', e.message));
  setTimeout(tick, 5000);
  timer = setInterval(tick, 30 * 60 * 1000);
}

module.exports = { request, apply, runDue, startScheduler };
