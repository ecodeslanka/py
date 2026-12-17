// Assignments: teachers set work for classes / students / branches / everyone, students submit, teachers mark.
const db = require('../../db');
const notify = require('../../services/notify');
const { uploads, url } = require('../../middleware/upload');

const nowLK = () => new Date(Date.now() + 5.5 * 3600e3).toISOString().slice(0, 19).replace('T', ' ');
const dt = (v) => (/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/.test(v || '') ? String(v).slice(0, 16).replace('T', ' ') + ':00' : null);
const ids = (v) => [].concat(v || []).map(Number).filter(Boolean);

// SQL fragment that is true when student alias `s` is a target of assignment alias `a`
const TARGETED = `EXISTS (SELECT 1 FROM assignment_targets t WHERE t.assignment_id=a.id AND (t.type='all'
  OR (t.type='class' AND t.target_id=s.class_id) OR (t.type='student' AND t.target_id=s.id) OR (t.type='branch' AND t.target_id=s.branch_id)))`;

module.exports = (router, can) => {
  const viewAll = (req) => req.user.perms.includes('assignments.view_all');
  const mine = (req, a) => viewAll(req) || a.created_by === req.user.id;

  async function lookups(req) {
    const w = ['c.active=1']; const p = [];
    if (req.user.branch_id) { w.push("(c.branch_id=? OR c.class_type='online')"); p.push(req.user.branch_id); }
    { const [fr, fp] = await require('../../services/teacherClasses').limit(req.user.id); if (fr) { w.push(fr); p.push(...fp); } }
    return {
      classes: await db.query(`SELECT c.id, c.name FROM classes c WHERE ${w.join(' AND ')} ORDER BY c.name`, p),
      branches: await db.query('SELECT id, name FROM branches WHERE active=1 ORDER BY name'),
    };
  }
  async function targetsOf(id) {
    const rows = await db.query('SELECT * FROM assignment_targets WHERE assignment_id=?', [id]);
    const t = { all: false, classes: [], branches: [], students: [] };
    for (const r of rows) { if (r.type === 'all') t.all = true; else if (r.type === 'class') t.classes.push(r.target_id); else if (r.type === 'branch') t.branches.push(r.target_id); else if (r.type === 'student') t.students.push(r.target_id); }
    if (t.students.length) t.studentRows = await db.query(`SELECT id, student_id, name FROM students WHERE id IN (${t.students.map(() => '?').join(',')})`, t.students);
    return t;
  }

  router.get('/assignments', can('assignments.manage', 'assignments.view_all'), async (req, res, next) => {
    try {
      const w = ['1=1']; const p = [];
      if (!viewAll(req)) { w.push('a.created_by=?'); p.push(req.user.id); }
      const rows = await db.query(`SELECT a.*, u.name creator,
          (SELECT COUNT(*) FROM assignment_submissions x WHERE x.assignment_id=a.id) subs,
          (SELECT COUNT(*) FROM assignment_submissions x WHERE x.assignment_id=a.id AND x.status='submitted') toReview
        FROM assignments a JOIN users u ON u.id=a.created_by WHERE ${w.join(' AND ')} ORDER BY a.end_at DESC, a.id DESC LIMIT 300`, p);
      res.render('admin/assignments', { title: 'Assignments', active: 'assignments', rows, now: nowLK() });
    } catch (e) { next(e); }
  });

  router.get('/assignments/new', can('assignments.manage'), async (req, res, next) => {
    try {
      const l = await lookups(req);
      res.render('admin/assignment-form', { title: 'New assignment', active: 'assignments', a: {}, t: { all: false, classes: [], branches: [], students: [], studentRows: [] }, ...l });
    } catch (e) { next(e); }
  });
  router.get('/assignments/:id/edit', can('assignments.manage'), async (req, res, next) => {
    try {
      const a = await db.one('SELECT * FROM assignments WHERE id=?', [req.params.id]);
      if (!a || !mine(req, a)) return res.redirect('/admin/assignments');
      res.render('admin/assignment-form', { title: 'Edit assignment', active: 'assignments', a, t: await targetsOf(a.id), ...(await lookups(req)) });
    } catch (e) { next(e); }
  });

  router.post('/assignments/save', can('assignments.manage'), uploads.doc.single('file'), async (req, res) => {
    const b = req.body; const id = Number(b.id) || 0;
    try {
      const title = String(b.title || '').trim().slice(0, 200); if (!title) throw new Error('Enter a title');
      const start = dt(b.start_at), end = dt(b.end_at);
      if (!start || !end) throw new Error('Set the start and end date & time');
      if (end <= start) throw new Error('The end time must be after the start time');
      const classes = ids(b.classes), branches = ids(b.branches);
      const sids = String(b.student_ids || '').split(/[\s,;]+/).map(x => x.trim().toUpperCase()).filter(Boolean);
      const stuRows = sids.length ? await db.query(`SELECT id, student_id FROM students WHERE student_id IN (${sids.map(() => '?').join(',')})`, sids) : [];
      const missing = sids.filter(x => !stuRows.find(r => r.student_id === x));
      if (missing.length) throw new Error('Unknown student ID: ' + missing.slice(0, 5).join(', '));
      const everyone = b.everyone === '1';
      if (!everyone && !classes.length && !branches.length && !stuRows.length) throw new Error('Choose who gets this assignment: everyone, classes, branches or students');
      const data = {
        title, description: String(b.description || '').trim().slice(0, 5000) || null, start_at: start, end_at: end,
        max_marks: b.max_marks !== '' && !isNaN(Number(b.max_marks)) ? Number(b.max_marks) : null,
      };
      if (req.file) { data.file_path = url('docs', req.file); data.file_name = String(req.file.originalname || 'document').slice(0, 200); }
      let aid = id;
      if (id) {
        const old = await db.one('SELECT * FROM assignments WHERE id=?', [id]);
        if (!old || !mine(req, old)) throw new Error('Assignment not found');
        await db.update('assignments', data, 'id=?', [id]);
        await db.query('DELETE FROM assignment_targets WHERE assignment_id=?', [id]);
      } else { data.created_by = req.user.id; aid = await db.insert('assignments', data); }
      const tg = [];
      if (everyone) tg.push(['all', null]);
      classes.forEach(x => tg.push(['class', x])); branches.forEach(x => tg.push(['branch', x])); stuRows.forEach(r => tg.push(['student', r.id]));
      for (const [type, target_id] of tg) await db.insert('assignment_targets', { assignment_id: aid, type, target_id });
      if (!id && b.notify === '1') {
        const body = `${title} — open from ${start.slice(0, 16)}, due ${end.slice(0, 16)}`;
        const link = '/portal/assignments/' + aid;
        const sends = tg.map(([type, tid]) => ({ audience: type === 'all' ? 'all' : type === 'class' ? 'class' : type === 'branch' ? 'branch' : 'student', target_id: tid }));
        for (const s of sends) notify.broadcast({ title: 'New assignment', body, link, category: 'assignment', sent_by: req.user.id, ...s }, {}).catch(() => {});
      }
      req.flash('success', id ? 'Assignment saved' : 'Assignment created');
      res.redirect('/admin/assignments/' + aid);
    } catch (e) { req.flash('error', e.message); res.redirect(id ? `/admin/assignments/${id}/edit` : '/admin/assignments/new'); }
  });

  router.get('/assignments/:id', can('assignments.manage', 'assignments.view_all'), async (req, res, next) => {
    try {
      const a = await db.one('SELECT a.*, u.name creator FROM assignments a JOIN users u ON u.id=a.created_by WHERE a.id=?', [req.params.id]);
      if (!a || !mine(req, a)) return res.redirect('/admin/assignments');
      const subs = await db.query(`SELECT x.*, s.student_id sid, s.name sname, c.name class_name FROM assignment_submissions x JOIN students s ON s.id=x.student_id LEFT JOIN classes c ON c.id=s.class_id
        WHERE x.assignment_id=? ORDER BY (x.status='submitted') DESC, x.submitted_at DESC`, [a.id]);
      const waiting = await db.query(`SELECT s.student_id sid, s.name FROM students s JOIN assignments a ON a.id=? WHERE s.status='active' AND ${TARGETED}
        AND NOT EXISTS (SELECT 1 FROM assignment_submissions x WHERE x.assignment_id=a.id AND x.student_id=s.id) ORDER BY s.name LIMIT 500`, [a.id]);
      res.render('admin/assignment-view', { title: a.title, active: 'assignments', a, subs, waiting, t: await targetsOf(a.id), canEdit: req.user.perms.includes('assignments.manage'), now: nowLK() });
    } catch (e) { next(e); }
  });

  router.post('/assignments/:id/review/:sid', can('assignments.manage'), async (req, res) => {
    const id = Number(req.params.id);
    try {
      const a = await db.one('SELECT * FROM assignments WHERE id=?', [id]);
      if (!a || !mine(req, a)) throw new Error('Assignment not found');
      const sub = await db.one('SELECT * FROM assignment_submissions WHERE id=? AND assignment_id=?', [Number(req.params.sid), id]);
      if (!sub) throw new Error('Submission not found');
      let marks = req.body.marks === '' || req.body.marks == null ? null : Number(req.body.marks);
      if (marks != null && (isNaN(marks) || marks < 0 || (a.max_marks != null && marks > Number(a.max_marks)))) throw new Error('Marks must be between 0 and ' + (a.max_marks != null ? Number(a.max_marks) : 'the maximum'));
      const redo = req.body.action === 'redo';
      await db.update('assignment_submissions', { marks: redo ? null : marks, feedback: String(req.body.feedback || '').trim().slice(0, 3000) || null, status: redo ? 'redo' : 'reviewed', reviewed_by: req.user.id, reviewed_at: nowLK() }, 'id=?', [sub.id]);
      notify.broadcast({ title: redo ? 'Please resubmit your assignment' : 'Assignment marked', body: a.title + (!redo && marks != null ? ` — ${marks}${a.max_marks != null ? '/' + Number(a.max_marks) : ''}` : ''), link: '/portal/assignments/' + id, audience: 'student', target_id: sub.student_id, category: 'assignment', sent_by: req.user.id }, {}).catch(() => {});
      req.flash('success', redo ? 'Sent back to the student' : 'Review saved');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/assignments/' + id + '#s' + req.params.sid);
  });

  router.post('/assignments/:id/delete', can('assignments.manage'), async (req, res) => {
    try {
      const a = await db.one('SELECT * FROM assignments WHERE id=?', [req.params.id]);
      if (a && mine(req, a)) {
        await db.query('DELETE FROM assignment_submissions WHERE assignment_id=?', [a.id]); await db.query('DELETE FROM assignment_targets WHERE assignment_id=?', [a.id]); await db.query('DELETE FROM assignments WHERE id=?', [a.id]);
        req.flash('success', 'Assignment deleted');
      }
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/assignments');
  });
};
module.exports.TARGETED = TARGETED;
module.exports.nowLK = nowLK;
