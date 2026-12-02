const db = require('../../db');
const notify = require('../../services/notify');
const { grade, fmtDate } = require('../../helpers');

function csv(res, name, headers, rows) {
  const esc = (v) => `"${String(v == null ? '' : v).replace(/"/g, '""')}"`;
  const out = [headers.map(esc).join(',')].concat(rows.map(r => r.map(esc).join(','))).join('\r\n');
  res.set('Content-Disposition', `attachment; filename="${name}.csv"`).type('text/csv').send('﻿' + out);
}

/** Rank, %, grade and stats for one exam's marks */
function results(exam, rows) {
  const max = Number(exam.max_marks) || 100;
  const pass = exam.pass_marks != null ? Number(exam.pass_marks) : null;
  const scored = rows.filter(r => r.marks != null && !r.absent).map(r => Number(r.marks));
  for (const r of rows) {
    if (r.marks == null || r.absent) { r.pct = null; r.grade = r.absent ? 'AB' : ''; r.rank = null; r.passed = null; continue; }
    r.pct = Math.round(Number(r.marks) / max * 1000) / 10;
    r.grade = grade(r.pct);
    r.rank = scored.filter(m => m > Number(r.marks)).length + 1;
    r.passed = pass != null ? Number(r.marks) >= pass : null;
  }
  const stats = {
    entered: rows.filter(r => r.marks != null || r.absent).length, total: rows.length, sat: scored.length,
    absent: rows.filter(r => r.absent).length,
    avg: scored.length ? Math.round(scored.reduce((a, b) => a + b, 0) / scored.length * 10) / 10 : null,
    high: scored.length ? Math.max(...scored) : null, low: scored.length ? Math.min(...scored) : null,
    passed: pass != null ? scored.filter(m => m >= pass).length : null,
    grades: ['A', 'B', 'C', 'S', 'F'].map(g => [g, rows.filter(r => r.grade === g).length]),
  };
  return stats;
}

module.exports = (router, can) => {
  const classScope = (req) => req.user.branch_id ? ` AND (c.branch_id=${Number(req.user.branch_id)} OR c.class_type='online')` : '';

  async function loadExam(req) {
    const e = await db.one(`SELECT e.*, c.name class_name, c.class_type, c.branch_id, b.name branch_name FROM exams e JOIN classes c ON c.id=e.class_id LEFT JOIN branches b ON b.id=c.branch_id
      WHERE e.id=? ${classScope(req)}`, [req.params.id]);
    return e;
  }

  router.get('/exams', can('exams.manage'), async (req, res, next) => {
    try {
      const f = req.query; const w = ['1=1']; const p = [];
      if (f.class) { w.push('e.class_id=?'); p.push(f.class); }
      if (f.q) { w.push('e.name LIKE ?'); p.push(`%${f.q.trim()}%`); }
      if (f.state === 'draft') w.push('e.published=0');
      if (f.state === 'published') w.push('e.published=1');
      const rows = await db.query(`SELECT e.*, c.name class_name, b.name branch_name,
          (SELECT COUNT(*) FROM students s WHERE s.class_id=e.class_id AND s.status='active') class_size,
          (SELECT COUNT(*) FROM exam_marks m WHERE m.exam_id=e.id AND (m.marks IS NOT NULL OR m.absent=1)) entered,
          (SELECT AVG(m.marks) FROM exam_marks m WHERE m.exam_id=e.id AND m.marks IS NOT NULL AND m.absent=0) avg_marks
        FROM exams e JOIN classes c ON c.id=e.class_id LEFT JOIN branches b ON b.id=c.branch_id
        WHERE ${w.join(' AND ')} ${classScope(req)} ORDER BY e.exam_date IS NULL, e.exam_date DESC, e.id DESC LIMIT 300`, p);
      const classes = await db.query(`SELECT c.id, c.name FROM classes c WHERE c.active=1 ${classScope(req)} ORDER BY c.name`);
      res.render('admin/exams', { title: 'Exams', rows, classes, f });
    } catch (e) { next(e); }
  });

  router.get('/exams/new', can('exams.manage'), async (req, res) => {
    const classes = await db.query(`SELECT c.id, c.name FROM classes c WHERE c.active=1 ${classScope(req)} ORDER BY c.name`);
    res.render('admin/exam-form', { title: 'New exam', e: { class_id: Number(req.query.class) || null, max_marks: 100, exam_date: '' }, classes });
  });

  router.get('/exams/:id/edit', can('exams.manage'), async (req, res) => {
    const e = await loadExam(req);
    if (!e) return res.redirect('/admin/exams');
    const classes = await db.query(`SELECT c.id, c.name FROM classes c WHERE (c.active=1 OR c.id=?) ${classScope(req)} ORDER BY c.name`, [e.class_id]);
    res.render('admin/exam-form', { title: 'Edit exam', e, classes });
  });

  router.post('/exams/save', can('exams.manage'), async (req, res) => {
    const b = req.body;
    try {
      const name = String(b.name || '').trim();
      if (!name) throw new Error('Exam name is required');
      const cls = await db.one(`SELECT c.* FROM classes c WHERE c.id=? ${classScope(req)}`, [b.class_id]);
      if (!cls) throw new Error('Select a class');
      const max = Number(b.max_marks);
      if (!(max > 0)) throw new Error('Maximum marks must be more than 0');
      const pass = b.pass_marks === '' || b.pass_marks == null ? null : Number(b.pass_marks);
      if (pass != null && (isNaN(pass) || pass < 0 || pass > max)) throw new Error('Pass marks must be between 0 and the maximum marks');
      const data = { name: name.slice(0, 200), class_id: cls.id, exam_date: /^\d{4}-\d{2}-\d{2}$/.test(b.exam_date || '') ? b.exam_date : null, max_marks: max, pass_marks: pass, description: (b.description || '').trim() || null };
      let id = Number(b.id);
      if (id) {
        const old = await db.one('SELECT * FROM exams WHERE id=?', [id]);
        if (old && old.class_id !== cls.id) {
          const [{ n }] = await db.query('SELECT COUNT(*) n FROM exam_marks WHERE exam_id=?', [id]);
          if (n) throw new Error('Marks are already entered for this exam, so its class cannot be changed');
        }
        await db.update('exams', data, 'id=?', [id]);
        req.flash('success', 'Exam saved');
      } else {
        data.created_by = req.user.id; id = await db.insert('exams', data);
        req.flash('success', 'Exam created — now enter the marks');
      }
      res.redirect('/admin/exams/' + id);
    } catch (e) { req.flash('error', e.message); res.redirect(b.id ? `/admin/exams/${b.id}/edit` : '/admin/exams/new'); }
  });

  // Marks entry sheet + results
  router.get('/exams/:id', can('exams.manage'), async (req, res, next) => {
    try {
      const e = await loadExam(req);
      if (!e) return res.redirect('/admin/exams');
      // students now in the class, plus anyone who already has marks (e.g. moved class later)
      const rows = await db.query(`SELECT s.id, s.student_id, s.name, s.photo, s.status, s.class_id, m.marks, m.absent, m.remark
        FROM students s LEFT JOIN exam_marks m ON m.student_id=s.id AND m.exam_id=?
        WHERE (s.class_id=? AND s.status='active') OR m.exam_id IS NOT NULL ORDER BY s.student_id`, [e.id, e.class_id]);
      rows.forEach(r => { r.absent = !!r.absent; if (r.marks != null) r.marks = Number(r.marks); });
      const stats = results(e, rows);
      if (req.query.csv) {
        return csv(res, `exam_${e.id}_${e.name.replace(/[^\w]+/g, '_')}`, ['Student ID', 'Name', 'Marks', 'Out of', '%', 'Grade', 'Rank', 'Result', 'Remark'],
          rows.slice().sort((a, b) => (a.rank || 9999) - (b.rank || 9999)).map(r => [r.student_id, r.name, r.absent ? 'AB' : r.marks, e.max_marks, r.pct, r.grade, r.rank, r.passed == null ? '' : r.passed ? 'Pass' : 'Fail', r.remark]));
      }
      res.render('admin/exam-view', { title: e.name, e, rows, stats, sort: req.query.sort || 'id', active: 'exams' });
    } catch (err) { next(err); }
  });

  router.post('/exams/:id/marks', can('exams.manage'), async (req, res) => {
    try {
      const e = await loadExam(req);
      if (!e) throw new Error('Exam not found');
      const max = Number(e.max_marks);
      // fields are m_<studentId>, ab_<studentId>, rm_<studentId> (flat names so ids are never re-indexed)
      const body = req.body || {}; const marks = {}, absent = {}, remark = {};
      for (const [k, v] of Object.entries(body)) {
        const mm = /^(m|ab|rm)_(\d+)$/.exec(k); if (!mm) continue;
        ({ m: marks, ab: absent, rm: remark })[mm[1]][mm[2]] = Array.isArray(v) ? v[v.length - 1] : v;
      }
      const ids = [...new Set([...Object.keys(marks), ...Object.keys(absent), ...Object.keys(remark)])].map(Number).filter(Boolean);
      // only students of this class or who already have a row
      const allowed = new Set((await db.query('SELECT id FROM students WHERE class_id=? UNION SELECT student_id FROM exam_marks WHERE exam_id=?', [e.class_id, e.id])).map(r => r.id));
      let saved = 0; const bad = [];
      for (const sid of ids) {
        if (!allowed.has(sid)) continue;
        const raw = String(marks[sid] ?? '').trim();
        const ab = absent[sid] === '1' || /^ab$/i.test(raw);
        let m = null;
        if (!ab && raw !== '') {
          m = Number(raw);
          if (isNaN(m) || m < 0 || m > max) { bad.push(sid); continue; }
        }
        const rm = String(remark[sid] || '').trim().slice(0, 255) || null;
        if (m == null && !ab && !rm) { await db.query('DELETE FROM exam_marks WHERE exam_id=? AND student_id=?', [e.id, sid]); continue; }
        await db.query(`INSERT INTO exam_marks (exam_id, student_id, marks, absent, remark, updated_by) VALUES (?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE marks=VALUES(marks), absent=VALUES(absent), remark=VALUES(remark), updated_by=VALUES(updated_by)`, [e.id, sid, ab ? null : m, ab ? 1 : 0, rm, req.user.id]);
        saved++;
      }
      if (bad.length) req.flash('error', `${saved} saved. ${bad.length} mark(s) were not saved — marks must be between 0 and ${max}.`);
      else req.flash('success', `Marks saved for ${saved} student(s)` + (e.published ? '' : '. Publish the exam when you want students to see their results.'));
    } catch (err) { req.flash('error', err.message); }
    res.redirect('/admin/exams/' + req.params.id);
  });

  router.post('/exams/:id/publish', can('exams.manage'), async (req, res) => {
    try {
      const e = await loadExam(req);
      if (!e) throw new Error('Exam not found');
      const on = e.published ? 0 : 1;
      await db.query('UPDATE exams SET published=? WHERE id=?', [on, e.id]);
      if (on && req.body.notify === '1') {
        await notify.broadcast({ title: 'Exam results released 📝', body: `${e.name}${e.exam_date ? ' (' + fmtDate(e.exam_date) + ')' : ''} — your marks are now available.`, audience: 'class', target_id: e.class_id, category: 'class', link: '/portal/exams' }).catch(() => {});
      }
      req.flash('success', on ? 'Results published — students can see them in their portal' : 'Results hidden from students');
    } catch (err) { req.flash('error', err.message); }
    res.redirect('/admin/exams/' + req.params.id);
  });

  router.post('/exams/:id/delete', can('exams.manage'), async (req, res) => {
    const e = await loadExam(req);
    if (e) { await db.query('DELETE FROM exam_marks WHERE exam_id=?', [e.id]); await db.query('DELETE FROM exams WHERE id=?', [e.id]); req.flash('success', 'Exam deleted'); }
    res.redirect('/admin/exams');
  });
};
module.exports.results = results;
