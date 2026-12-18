const db = require('../../db');
const upgrade = require('../../services/upgrade');
const studentsSvc = require('../../services/students');
const { todayLK, addMonths, currentMonth, money } = require('../../helpers');

function opts(b, req) {
  const o = { dues: b.dues === 'clear' ? 'clear' : 'carry', transfer: b.transfer === '1', chargeAdmission: b.charge_admission === '1', notify: b.notify === '1' };
  if (req && req.user.perms.includes('students.fee') && ['full', 'half', 'free', 'custom'].includes(b.fee_type)) {
    o.feeType = b.fee_type;
    o.feeCustom = b.fee_type === 'custom' ? Math.max(0, Number(b.fee_custom) || 0) : null;
  }
  return o;
}

module.exports = (router, can) => {
  const scope = (req) => req.user.branch_id ? ` AND (c.branch_id=${Number(req.user.branch_id)} OR c.class_type='online')` : '';

  // Upgrade a whole class (or chosen students) to a new class
  router.get('/classes/:id/upgrade', can('classes.manage'), async (req, res, next) => {
    try {
      const c = await db.one(`SELECT c.*, b.name branch_name FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE c.id=? ${scope(req)}`, [req.params.id]);
      if (!c) return res.redirect('/admin/classes');
      const targets = await db.query(`SELECT c.* FROM classes c WHERE c.active=1 AND c.id<>? AND c.class_type=? ${c.class_type === 'physical' ? 'AND c.branch_id=' + Number(c.branch_id) : ''} ORDER BY c.name`, [c.id, c.class_type]);
      const students = await db.query(`SELECT s.* FROM students s WHERE s.class_id=? AND s.status='active' ORDER BY s.student_id`, [c.id]);
      for (const s of students) {
        const led = await studentsSvc.ledger(s);
        s.due = led.outstanding; s.dueCount = led.items.filter(i => i.status === 'unpaid').length;
        s.sched = await db.one(`SELECT u.*, c.name to_name FROM class_upgrades u JOIN classes c ON c.id=u.to_class WHERE u.student_id=? AND u.status='scheduled'`, [s.id]);
      }
      const nextFirst = addMonths(currentMonth(), 1) + '-01';
      res.render('admin/class-upgrade', { title: 'Upgrade ' + c.name, c, targets, students, nextFirst, to: Number(req.query.to) || null, active: 'classes' });
    } catch (e) { next(e); }
  });

  router.post('/classes/:id/upgrade', can('classes.manage'), async (req, res) => {
    const b = req.body;
    const ids = [].concat(b.student_ids || []).map(Number).filter(Boolean);
    try {
      if (!b.to_class) throw new Error('Choose the new class');
      if (!ids.length) throw new Error('Select at least one student');
      let applied = 0, scheduled = 0; const errors = [];
      for (const sid of ids) {
        try { const r = await upgrade.request(sid, Number(b.to_class), b.effective, opts(b, req), req.user.id); if (r.applied) applied++; else scheduled++; }
        catch (e) { errors.push(e.message); }
      }
      if (b.deactivate === '1' && applied && !errors.length) {
        const [{ n }] = await db.query("SELECT COUNT(*) n FROM students WHERE class_id=? AND status='active'", [req.params.id]);
        if (!n) await db.query('UPDATE classes SET active=0 WHERE id=?', [req.params.id]);
      }
      const parts = [];
      if (applied) parts.push(`${applied} student(s) upgraded`);
      if (scheduled) parts.push(`${scheduled} scheduled for ${b.effective}`);
      if (errors.length) req.flash('error', parts.concat(errors.slice(0, 3)).join(' · ') + (errors.length > 3 ? ` (+${errors.length - 3} more)` : ''));
      else req.flash('success', parts.join(' · '));
      return res.redirect(applied ? '/admin/classes/' + b.to_class : '/admin/classes/' + req.params.id);
    } catch (e) { req.flash('error', e.message); res.redirect(`/admin/classes/${req.params.id}/upgrade`); }
  });

  // One student
  router.post('/students/:id/upgrade', can('classes.manage', 'students.manage'), async (req, res) => {
    try {
      const r = await upgrade.request(Number(req.params.id), Number(req.body.to_class), req.body.effective, opts(req.body, req), req.user.id);
      req.flash('success', r.applied ? r.message : `Upgrade scheduled — it will be applied automatically on ${req.body.effective}`);
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/students/' + req.params.id);
  });

  router.post('/upgrades/:id/cancel', can('classes.manage', 'students.manage'), async (req, res) => {
    await db.query("UPDATE class_upgrades SET status='cancelled', message='Cancelled by office' WHERE id=? AND status='scheduled'", [req.params.id]);
    req.flash('success', 'Scheduled upgrade cancelled');
    res.redirect(req.get('referer') || '/admin/classes');
  });

  // Run due upgrades now (also runs automatically)
  router.post('/upgrades/run', can('classes.manage'), async (req, res) => {
    const n = await upgrade.runDue();
    req.flash('success', `${n} scheduled upgrade(s) applied`);
    res.redirect(req.get('referer') || '/admin/classes');
  });
};
