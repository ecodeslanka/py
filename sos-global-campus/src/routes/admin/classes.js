const tcl = require('../../services/teacherClasses');
const db = require('../../db');
const { uploads, url } = require('../../middleware/upload');
const { currentMonth, todayLK } = require('../../helpers');
const notify = require('../../services/notify');

const nextMonth = (ym) => { const [y, m] = ym.split('-').map(Number); return m === 12 ? `${y + 1}-01` : `${y}-${String(m + 1).padStart(2, '0')}`; };

module.exports = (router, can) => {
  // staff with assigned classes can only open those classes
  router.use(/^\/classes\/(\d+)/, async (req, res, next) => {
    try {
      const ids = await tcl.assigned(req.user.id);
      if (ids.length && !ids.includes(Number(req.params[0]))) { req.flash('error', 'That class is not assigned to you'); return res.redirect('/admin/classes'); }
      next();
    } catch (e) { next(e); }
  });

  router.get('/classes', can('classes.manage', 'content.manage', 'classes.zoom'), async (req, res, next) => {
    try {
      const f = req.query; const w = ['1=1']; const p = [];
      if (f.type) { w.push('c.class_type=?'); p.push(f.type); }
      if (f.branch) { w.push('c.branch_id=?'); p.push(f.branch); }
      if (req.user.branch_id) { w.push('(c.branch_id=? OR c.class_type=\'online\')'); p.push(req.user.branch_id); }
      { const [fr, fp] = await tcl.limit(req.user.id); if (fr) { w.push(fr); p.push(...fp); } }
      const rows = await db.query(`SELECT c.*, b.name branch_name, (SELECT COUNT(*) FROM students s WHERE s.class_id=c.id AND s.status='active') students
        FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE ${w.join(' AND ')} ORDER BY c.active DESC, c.class_type, c.name`, p);
      const branches = await db.query('SELECT * FROM branches ORDER BY name');
      res.render('admin/classes', { title: 'Classes', rows, branches, f });
    } catch (e) { next(e); }
  });

  router.get('/classes/new', can('classes.manage'), async (req, res) => {
    const branches = await db.query('SELECT * FROM branches WHERE active=1 ORDER BY name');
    res.render('admin/class-form', { title: 'New class', c: { class_type: 'physical', due_day: res.locals.S.default_due_day, active: 1 }, branches, exempt: 0 });
  });
  router.get('/classes/:id/edit', can('classes.manage'), async (req, res) => {
    const c = await db.one('SELECT * FROM classes WHERE id=?', [req.params.id]);
    if (!c) return res.redirect('/admin/classes');
    const branches = await db.query('SELECT * FROM branches ORDER BY name');
    const [{ n: exempt }] = await db.query('SELECT COUNT(*) n FROM students WHERE class_id=? AND admission_exempt_class=?', [c.id, c.id]);
    res.render('admin/class-form', { title: 'Edit class', c, branches, exempt });
  });

  router.post('/classes/save', can('classes.manage'), uploads.banner.single('cover'), async (req, res) => {
    const b = req.body;
    try {
      if (!b.name) throw new Error('Class name is required');
      const type = b.class_type === 'online' ? 'online' : 'physical';
      if (type === 'physical' && !b.branch_id) throw new Error('Select a branch for a physical class');
      const data = {
        name: b.name.trim(), class_type: type, branch_id: type === 'physical' ? Number(b.branch_id) : null,
        monthly_fee: Number(b.monthly_fee) || 0, course_fee: Number(b.course_fee) || 0,
        due_day: Math.min(28, Math.max(1, Number(b.due_day) || Number(res.locals.S.default_due_day) || 10)),
        schedule: b.schedule || null, teacher: b.teacher || null, description: b.description || null, active: b.active === '0' ? 0 : 1,
      };
      // Admission fee
      const old = b.id ? await db.one('SELECT * FROM classes WHERE id=?', [b.id]) : null;
      data.admission_enabled = b.admission_enabled === '1' ? 1 : 0;
      data.admission_fee = data.admission_enabled ? Math.max(0, Number(b.admission_fee) || 0) : (old ? old.admission_fee : 0);
      if (data.admission_enabled && !data.admission_fee) throw new Error('Enter the admission fee amount (or untick "Enable admission fee")');
      if (data.admission_enabled && (!old || !old.admission_enabled)) data.admission_from = todayLK(); // "enabled on" date
      if (req.file) data.cover = url('banners', req.file);
      let id = Number(b.id);
      if (id) await db.update('classes', data, 'id=?', [id]); else id = await db.insert('classes', data);
      if (old && data.admission_enabled) {
        if (b.admission_existing === '1') await db.query('UPDATE students SET admission_exempt_class=NULL WHERE admission_exempt_class=?', [id]);
        else if (!old.admission_enabled) await db.query('UPDATE students SET admission_exempt_class=? WHERE class_id=?', [id, id]); // students already here don't pay
      }
      req.flash('success', 'Class saved');
      res.redirect('/admin/classes/' + id);
    } catch (e) { req.flash('error', e.message); res.redirect(b.id ? `/admin/classes/${b.id}/edit` : '/admin/classes/new'); }
  });

  router.post('/classes/:id/delete', can('classes.manage'), async (req, res) => {
    { const o = await db.one('SELECT * FROM classes WHERE id=?', [req.params.id]); if (o) await require('../../services/audit').log(req, 'delete', 'class', o.id, `Deleted / deactivated class ${o.name}`, o); }
    const [r] = await db.query('SELECT COUNT(*) n FROM payments WHERE class_id=?', [req.params.id]);
    if (r.n > 0) { await db.query('UPDATE classes SET active=0 WHERE id=?', [req.params.id]); req.flash('success', 'Class has payment history, so it was deactivated instead of deleted.'); }
    else { await db.query('UPDATE students SET class_id=NULL, class_start=NULL, class_joined=NULL WHERE class_id=?', [req.params.id]); await db.query('DELETE FROM classes WHERE id=?', [req.params.id]); req.flash('success', 'Class deleted'); }
    res.redirect('/admin/classes');
  });

  router.post('/classes/apply-due-day', can('settings.manage'), async (req, res) => {
    const d = Math.min(28, Math.max(1, Number(req.body.due_day) || 10));
    await db.query('UPDATE classes SET due_day=?', [d]);
    req.flash('success', `Due day ${d} applied to all classes`);
    res.redirect('/admin/settings?tab=fees');
  });

  router.get('/classes/:id', can('classes.manage', 'content.manage', 'classes.zoom'), async (req, res, next) => {
    try {
      const c = await db.one('SELECT c.*, b.name branch_name FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE c.id=?', [req.params.id]);
      if (!c) return res.redirect('/admin/classes');
      const cur = currentMonth();
      const students = await db.query(`SELECT s.*, (SELECT p.status FROM payments p WHERE p.student_id=s.id AND p.class_id=s.class_id AND p.month=? AND (p.status='approved' OR (p.status='pending' AND p.method<>'online')) ORDER BY p.status='approved' DESC LIMIT 1) cur_status, (SELECT 1 FROM absent_months am WHERE am.student_id=s.id AND am.month=? LIMIT 1) cur_absent
        FROM students s WHERE s.class_id=? ORDER BY s.student_id`, [cur, cur, c.id]);
      // students who can be assigned: same type/branch, without class
      const candidates = await db.query(`SELECT id, student_id, name FROM students WHERE status='active' AND class_id IS NULL AND class_type=? ${c.class_type === 'physical' ? 'AND branch_id=' + Number(c.branch_id) : ''} ORDER BY student_id LIMIT 500`, [c.class_type]);
      const scheduled = await db.query(`SELECT u.*, s.student_id sid, s.name, t.name to_name FROM class_upgrades u JOIN students s ON s.id=u.student_id JOIN classes t ON t.id=u.to_class WHERE u.from_class=? AND u.status='scheduled' ORDER BY u.effective_date, s.student_id`, [c.id]);
      const former = await db.query(`SELECT h.*, s.student_id sid, s.name, t.name to_name FROM student_class_history h JOIN students s ON s.id=h.student_id LEFT JOIN classes t ON t.id=h.moved_to WHERE h.class_id=? ORDER BY h.id DESC LIMIT 100`, [c.id]);
      const zmonths = [cur, nextMonth(cur)];
      const zrows = await db.query('SELECT month, zoom_link, zoom_meeting_id, zoom_passcode FROM class_months WHERE class_id=? AND month IN (?,?)', [c.id, zmonths[0], zmonths[1]]);
      const zoomBy = {}; zrows.forEach(z => { zoomBy[z.month] = z; });
      res.render('admin/class-view', { title: c.name, c, students, candidates, cur, scheduled, former, zmonths, zoomBy });
    } catch (e) { next(e); }
  });

  // Teachers: update ONLY the Zoom class link (no other class settings)
  router.post('/classes/:id/zoom', can('classes.zoom', 'classes.manage'), async (req, res) => {
    const id = Number(req.params.id);
    try {
      const c = await db.one('SELECT id, name, branch_id, class_type FROM classes WHERE id=?', [id]);
      if (!c) throw new Error('Class not found');
      if (req.user.branch_id && c.class_type === 'physical' && c.branch_id !== req.user.branch_id) throw new Error('This class belongs to another branch');
      const ym = /^\d{4}-\d{2}$/.test(req.body.month || '') ? req.body.month : currentMonth();
      const link = (req.body.zoom_link || '').trim();
      if (link && !/^https?:\/\//i.test(link)) throw new Error('The Zoom link must start with https://');
      await db.query(`INSERT INTO class_months (class_id, month, zoom_link, zoom_meeting_id, zoom_passcode) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE zoom_link=VALUES(zoom_link), zoom_meeting_id=VALUES(zoom_meeting_id), zoom_passcode=VALUES(zoom_passcode)`,
        [id, ym, link || null, (req.body.zoom_meeting_id || '').trim().slice(0, 40) || null, (req.body.zoom_passcode || '').trim().slice(0, 40) || null]);
      req.flash('success', link ? 'Zoom link saved' : 'Zoom link removed');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/classes/' + id);
  });

  router.post('/classes/:id/assign', can('classes.manage'), async (req, res) => {
    const ids = [].concat(req.body.student_ids || []).map(Number).filter(Boolean);
    const joined = /^\d{4}-\d{2}-\d{2}$/.test(req.body.joined || '') ? req.body.joined : todayLK();
    const c = await db.one('SELECT * FROM classes WHERE id=?', [req.params.id]);
    const ft = req.user.perms.includes('students.fee') && ['full', 'half', 'free', 'custom'].includes(req.body.fee_type) ? req.body.fee_type : null;
    const fc = ft === 'custom' ? Math.max(0, Number(req.body.fee_custom) || 0) : null;
    for (const id of ids) {
      if (ft) await db.query('UPDATE students SET fee_type=?, fee_custom=? WHERE id=?', [ft, fc, id]);
      await db.query('UPDATE students SET class_id=?, class_start=?, class_joined=?, admission_exempt_class=NULL, course_exempt_class=NULL WHERE id=?', [req.params.id, joined.slice(0, 7), joined, id]);
      notify.broadcast({ title: 'Class assigned', body: `You have been added to ${c.name}.`, audience: 'student', target_id: id, category: 'class', link: '/portal/class' }).catch(() => {});
    }
    req.flash('success', `${ids.length} student(s) assigned`);
    res.redirect('/admin/classes/' + req.params.id);
  });

  router.post('/classes/:id/unassign/:sid', can('classes.manage'), async (req, res) => {
    await db.query('UPDATE students SET class_id=NULL, class_start=NULL, class_joined=NULL WHERE id=? AND class_id=?', [req.params.sid, req.params.id]);
    req.flash('success', 'Student removed from class');
    res.redirect('/admin/classes/' + req.params.id);
  });
};
