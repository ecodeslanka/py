const db = require('../../db');
const P = require('../../services/practice');
const notify = require('../../services/notify');
const { uploads, url } = require('../../middleware/upload');
const { fmtDateTime } = require('../../helpers');

function csv(res, name, headers, rows) {
  const esc = (v) => `"${String(v == null ? '' : v).replace(/"/g, '""')}"`;
  const out = [headers.map(esc).join(',')].concat(rows.map(r => r.map(esc).join(','))).join('\r\n');
  res.set('Content-Disposition', `attachment; filename="${name}.csv"`).type('text/csv').send('﻿' + out);
}
const dt = (v) => { const s = String(v || '').replace('T', ' ').trim(); return /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/.test(s) ? s.slice(0, 16) + ':00' : null; };
const nowLK = () => { const d = new Date(Date.now() + 5.5 * 3600e3); return d.toISOString().slice(0, 19).replace('T', ' '); };

/** Build a question row from the editor form */
function questionFromForm(b, section) {
  const qtype = Object.keys(P.TYPES).includes(b.qtype) ? b.qtype : 'mcq';
  const q = { qtype, prompt: String(b.prompt || '').trim() || null, points: Math.max(0, Number(b.points) || (qtype === 'writing' ? 10 : 1)), explanation: String(b.explanation || '').trim() || null, options: null, answer: null };
  if (qtype === 'mcq') {
    const ls = P.lines(b.options_text); const opts = []; let ans = null;
    ls.forEach(l => { const m = /^\*\s*(.+)$/.exec(l); if (m) { ans = opts.length; opts.push(m[1]); } else opts.push(l); });
    if (opts.length < 2) throw new Error('Add at least 2 options (one per line)');
    if (ans == null) throw new Error('Mark the correct option with * at the start of its line');
    q.options = JSON.stringify(opts); q.answer = JSON.stringify(ans);
  } else if (qtype === 'tf') {
    const style = P.TF_STYLES[b.tf_style] ? b.tf_style : 'tf';
    const opts = P.TF_STYLES[style]; const ans = Math.min(opts.length - 1, Math.max(0, Number(b.tf_answer) || 0));
    q.options = JSON.stringify(opts); q.answer = JSON.stringify(ans);
  } else if (qtype === 'gap') {
    const acc = String(b.accepted || '').split('|').map(x => x.trim()).filter(Boolean);
    if (!acc.length) throw new Error('Enter the accepted answer(s) — separate alternatives with |');
    q.answer = JSON.stringify(acc);
  } else if (qtype === 'match') {
    const choices = P.lines(section.options);
    if (!choices.length) throw new Error('This part has no shared list yet — edit the part and add the list (one per line), e.g. headings A–H');
    const i = String(b.match_answer || '').trim().toUpperCase().charCodeAt(0) - 65;
    if (!(i >= 0 && i < choices.length)) throw new Error(`Correct answer must be a letter A–${P.letter(choices.length - 1)}`);
    q.answer = JSON.stringify(i);
  } else if (qtype === 'writing') {
    q.options = JSON.stringify({ min_words: Math.max(0, Number(b.min_words) || 0) });
  }
  return q;
}

/** Values to pre-fill the editor when editing a question */
function questionFill(q) {
  const f = { id: String(q.id), section_id: String(q.section_id), qtype: q.qtype, prompt: q.prompt || '', points: String(Number(q.points)), explanation: q.explanation || '', options_text: '', tf_style: 'tf', tf_answer: '0', accepted: '', match_answer: '', min_words: '' };
  if (q.qtype === 'mcq') f.options_text = (q.choices || []).map((o, i) => (i === q.ans ? '*' : '') + o).join('\n');
  if (q.qtype === 'tf') { const style = Object.keys(P.TF_STYLES).find(k => JSON.stringify(P.TF_STYLES[k]) === JSON.stringify(q.choices)) || 'tf'; f.tf_style = style; f.tf_answer = String(q.ans || 0); }
  if (q.qtype === 'gap') f.accepted = (q.ans || []).join(' | ');
  if (q.qtype === 'match') f.match_answer = q.ans != null ? P.letter(q.ans) : '';
  if (q.qtype === 'writing') f.min_words = String((q.opts && q.opts.min_words) || '');
  return f;
}

async function renumber(table, where, params) {
  const rows = await db.query(`SELECT id FROM ${table} WHERE ${where} ORDER BY sort, id`, params);
  for (let i = 0; i < rows.length; i++) await db.query(`UPDATE ${table} SET sort=? WHERE id=?`, [(i + 1) * 10, rows[i].id]);
  return rows.map(r => r.id);
}
async function move(table, where, params, id, dir) {
  const ids = await renumber(table, where, params);
  const i = ids.indexOf(Number(id)); const j = dir === 'up' ? i - 1 : i + 1;
  if (i < 0 || j < 0 || j >= ids.length) return;
  await db.query(`UPDATE ${table} SET sort=? WHERE id=?`, [(j + 1) * 10, ids[i]]);
  await db.query(`UPDATE ${table} SET sort=? WHERE id=?`, [(i + 1) * 10, ids[j]]);
}

async function createSample(userId) {
  const id = await db.insert('practice_exams', { title: 'Sample practice test – B2 level', category: 'B2 First style', description: 'A short sample with every question type. Edit or delete it, or duplicate it as a starting point.', time_limit: 30, max_attempts: 0, pass_pct: 60, show_answers: 'after_submit', audience: 'all', published: 0, created_by: userId });
  const sec = async (sort, data, qs) => {
    const sid = await db.insert('practice_sections', { exam_id: id, sort, ...data });
    let n = 0; for (const q of qs) await db.insert('practice_questions', { exam_id: id, section_id: sid, sort: (++n) * 10, points: 1, ...q, options: q.options ? JSON.stringify(q.options) : null, answer: q.answer != null ? JSON.stringify(q.answer) : null });
  };
  const mc = (prompt, options, answer, explanation) => ({ qtype: 'mcq', prompt, options, answer, explanation });
  await sec(10, { title: 'Part 1 – Multiple-choice cloze', instructions: 'Read the text and choose the answer (A, B, C or D) which best fits each gap.',
    passage: 'Last spring, the residents of Maple Street decided to (1) ____ an empty plot of land into a community garden. At first, only a handful of neighbours (2) ____ part, but within weeks the project had (3) ____ the attention of the whole street.\n\nToday the garden is (4) ____ with vegetables, flowers and a small pond.' }, [
    mc('1', ['make', 'turn', 'get', 'put'], 1, 'We "turn something into something else".'),
    mc('2', ['took', 'had', 'gave', 'did'], 0, '"Take part" means to join an activity.'),
    mc('3', ['caught', 'taken', 'held', 'kept'], 0, '"Catch someone\'s attention" is a fixed phrase.'),
    mc('4', ['full', 'crowded', 'packed', 'plenty'], 2, '"Packed with" = very full of. "Full" needs "of".'),
  ]);
  await sec(20, { title: 'Part 2 – Open cloze', instructions: 'Write ONE word in each gap.', passage: 'My grandmother has lived in the same village (5) ____ she was born. She says she has never wanted to live anywhere (6) ____, because everyone there knows (7) ____ other.' }, [
    { qtype: 'gap', prompt: '5', answer: ['since'] }, { qtype: 'gap', prompt: '6', answer: ['else'] }, { qtype: 'gap', prompt: '7', answer: ['each'], explanation: '"Each other" = one another.' },
  ]);
  await sec(30, { title: 'Part 3 – Word formation', instructions: 'Use the word in CAPITALS to form a word that fits the gap.' }, [
    { qtype: 'gap', prompt: 'The museum offers free ____ to students on Mondays. (ADMIT)', answer: ['admission'] },
    { qtype: 'gap', prompt: 'She spoke ____ about her year abroad. (ENTHUSIASM)', answer: ['enthusiastically'] },
    { qtype: 'gap', prompt: 'The results of the experiment were completely ____. (EXPECT)', answer: ['unexpected'] },
  ]);
  const tf = (prompt, answer) => ({ qtype: 'tf', prompt, options: P.TF_STYLES.tf, answer });
  await sec(40, { title: 'Part 4 – Reading: True / False / Not given', instructions: 'Read the text. Are the statements True, False or Not given?',
    passage: 'The Riverside Library opened in 1998 and moved to its current building in 2015. It now lends e-books as well as printed books, and its reading room is open until 9 p.m. on weekdays. Membership is free for anyone living in the district.' }, [
    tf('The library has always been in the same building.', 1), tf('People who live in the district do not pay to join.', 0), tf('It is the largest library in the district.', 2),
  ]);
  await sec(50, { title: 'Part 5 – Matching headings', instructions: 'Choose the best heading (A–E) for each paragraph. There is one extra heading.', options: 'A surprising discovery\nPlanning ahead\nToo much choice\nSaving money\nA change of routine' }, [
    { qtype: 'match', prompt: 'Before the trip, Maya made a list of everything she would need and booked her train tickets two months early.', answer: 1 },
    { qtype: 'match', prompt: 'Instead of buying lunch every day, she started bringing food from home and put the difference into a jar.', answer: 3 },
    { qtype: 'match', prompt: 'While cleaning the attic, she found letters her grandfather had written sixty years ago.', answer: 0 },
  ]);
  await sec(60, { title: 'Part 6 – Writing', instructions: 'Write your answer in 140–190 words.' }, [
    { qtype: 'writing', prompt: 'Your teacher has asked you to write an essay:\n**Is it better to study alone or in a group?**\nGive your opinion and reasons.', options: { min_words: 140 }, points: 10 },
  ]);
  return id;
}

module.exports = (router, can) => {
  const bwS = (req) => req.user.branch_id ? ` AND s.branch_id=${Number(req.user.branch_id)}` : '';

  router.get('/practice', can('exams.manage'), async (req, res, next) => {
    try {
      const f = req.query; const w = ['1=1']; const p = [];
      if (f.q) { w.push('(e.title LIKE ? OR e.category LIKE ?)'); p.push(`%${f.q}%`, `%${f.q}%`); }
      if (f.class) { w.push("(e.audience='all' OR EXISTS (SELECT 1 FROM practice_exam_classes x WHERE x.exam_id=e.id AND x.class_id=?))"); p.push(f.class); }
      if (f.state === 'draft') w.push('e.published=0');
      if (f.state === 'published') w.push('e.published=1');
      const rows = await db.query(`SELECT e.*, (SELECT COUNT(*) FROM practice_questions q WHERE q.exam_id=e.id) qn, (SELECT COALESCE(SUM(q.points),0) FROM practice_questions q WHERE q.exam_id=e.id) pts,
          (SELECT COUNT(*) FROM practice_attempts a WHERE a.exam_id=e.id AND a.submitted_at IS NOT NULL) attempts,
          (SELECT AVG(a.score/NULLIF(a.max_score,0))*100 FROM practice_attempts a WHERE a.exam_id=e.id AND a.submitted_at IS NOT NULL) avg_pct,
          (SELECT COUNT(*) FROM practice_attempts a WHERE a.exam_id=e.id AND a.needs_marking=1) to_mark,
          (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') FROM practice_exam_classes x JOIN classes c ON c.id=x.class_id WHERE x.exam_id=e.id) class_names
        FROM practice_exams e WHERE ${w.join(' AND ')} ORDER BY e.id DESC`, p);
      const classes = await db.query('SELECT id, name FROM classes WHERE active=1 ORDER BY name');
      res.render('admin/practice-list', { title: 'Practice tests', rows, classes, f, active: 'practice' });
    } catch (e) { next(e); }
  });

  router.post('/practice/sample', can('exams.manage'), async (req, res) => {
    const id = await createSample(req.user.id);
    req.flash('success', 'Sample test created (not published). Look through it, change anything, then publish.');
    res.redirect('/admin/practice/' + id);
  });

  async function formCtx() {
    const classes = await db.query("SELECT c.id, c.name, c.class_type, b.name branch_name FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE c.active=1 ORDER BY c.class_type, c.name");
    return { classes };
  }
  router.get('/practice/new', can('exams.manage'), async (req, res) => {
    res.render('admin/practice-form', { title: 'New practice test', e: { time_limit: 60, max_attempts: 0, show_answers: 'after_submit', audience: 'classes', classIds: req.query.class ? [Number(req.query.class)] : [] }, ...(await formCtx()), active: 'practice' });
  });
  router.get('/practice/:id/edit', can('exams.manage'), async (req, res) => {
    const e = await P.load(req.params.id);
    if (!e) return res.redirect('/admin/practice');
    res.render('admin/practice-form', { title: 'Test settings', e, ...(await formCtx()), active: 'practice' });
  });

  router.post('/practice/save', can('exams.manage'), async (req, res) => {
    const b = req.body;
    try {
      const title = String(b.title || '').trim();
      if (!title) throw new Error('Test name is required');
      const audience = ['all', 'online', 'physical', 'classes'].includes(b.audience) ? b.audience : 'classes';
      const classIds = [].concat(b.class_ids || []).map(Number).filter(Boolean);
      if (audience === 'classes' && !classIds.length) throw new Error('Choose at least one class (or assign to all students)');
      const data = {
        title: title.slice(0, 200), category: String(b.category || '').trim().slice(0, 80) || null, description: String(b.description || '').trim() || null,
        time_limit: Math.max(0, Math.min(600, Number(b.time_limit) || 0)), max_attempts: Math.max(0, Number(b.max_attempts) || 0),
        pass_pct: b.pass_pct === '' || b.pass_pct == null ? null : Math.min(100, Math.max(0, Number(b.pass_pct) || 0)),
        show_answers: ['after_submit', 'after_close', 'never'].includes(b.show_answers) ? b.show_answers : 'after_submit',
        opens_at: dt(b.opens_at), closes_at: dt(b.closes_at), audience, require_paid: b.require_paid === '1' ? 1 : 0,
      };
      if (data.opens_at && data.closes_at && data.closes_at <= data.opens_at) throw new Error('"Closes" must be after "Opens"');
      let id = Number(b.id);
      if (id) await db.update('practice_exams', data, 'id=?', [id]);
      else { data.created_by = req.user.id; id = await db.insert('practice_exams', data); }
      await db.query('DELETE FROM practice_exam_classes WHERE exam_id=?', [id]);
      if (audience === 'classes') for (const c of classIds) await db.query('INSERT IGNORE INTO practice_exam_classes (exam_id, class_id) VALUES (?,?)', [id, c]);
      req.flash('success', b.id ? 'Settings saved' : 'Test created — now add parts and questions');
      res.redirect('/admin/practice/' + id);
    } catch (e) { req.flash('error', e.message); res.redirect(b.id ? `/admin/practice/${b.id}/edit` : '/admin/practice/new'); }
  });

  // Builder
  router.get('/practice/:id', can('exams.manage'), async (req, res, next) => {
    try {
      const e = await P.load(req.params.id);
      if (!e) return res.redirect('/admin/practice');
      const classNames = e.classIds.length ? (await db.query(`SELECT name FROM classes WHERE id IN (${e.classIds.map(() => '?').join(',')}) ORDER BY name`, e.classIds)).map(r => r.name) : [];
      const [{ n: attempts }] = await db.query('SELECT COUNT(*) n FROM practice_attempts WHERE exam_id=?', [e.id]);
      e.sections.forEach(s => s.questions.forEach(q => { q.fill = questionFill(q); q.answerText = P.answerText(q); }));
      const bulk = req.session.bulkText || null; delete req.session.bulkText;
      const missingPics = await require('../../services/aigen').missingPictures(e.id);
      res.render('admin/practice-builder', { title: e.title, e, classNames, attempts, TYPES: P.TYPES, bulk, missingPics, active: 'practice' });
    } catch (err) { next(err); }
  });

  router.post('/practice/:id/publish', can('exams.manage'), async (req, res) => {
    try {
      const e = await P.load(req.params.id);
      if (!e) throw new Error('Test not found');
      if (!e.published && !e.questions.length) throw new Error('Add at least one question before publishing');
      await db.query('UPDATE practice_exams SET published=? WHERE id=?', [e.published ? 0 : 1, e.id]);
      if (!e.published && req.body.notify === '1') {
        const n = { title: 'New practice test 📝', body: `${e.title} is ready${e.closes_at ? ' — open until ' + fmtDateTime(e.closes_at) : ''}.`, category: 'class', link: '/portal/practice' };
        if (e.audience === 'classes') for (const c of e.classIds) await notify.broadcast({ ...n, audience: 'class', target_id: c }).catch(() => {});
        else await notify.broadcast({ ...n, audience: e.audience }).catch(() => {});
      }
      req.flash('success', e.published ? 'Test hidden from students' : 'Test published — students can see it now');
    } catch (err) { req.flash('error', err.message); }
    res.redirect('/admin/practice/' + req.params.id);
  });

  router.post('/practice/:id/duplicate', can('exams.manage'), async (req, res) => {
    const e = await db.one('SELECT * FROM practice_exams WHERE id=?', [req.params.id]);
    if (!e) return res.redirect('/admin/practice');
    const { id, created_at, updated_at, ...copy } = e;
    const nid = await db.insert('practice_exams', { ...copy, title: (e.title + ' (copy)').slice(0, 200), published: 0, created_by: req.user.id });
    await db.query('INSERT INTO practice_exam_classes (exam_id, class_id) SELECT ?, class_id FROM practice_exam_classes WHERE exam_id=?', [nid, e.id]);
    for (const s of await db.query('SELECT * FROM practice_sections WHERE exam_id=? ORDER BY sort, id', [e.id])) {
      const { id: sid, ...sc } = s;
      const nsid = await db.insert('practice_sections', { ...sc, exam_id: nid });
      await db.query(`INSERT INTO practice_questions (exam_id, section_id, sort, qtype, prompt, options, answer, points, explanation, image, image_prompt, option_images, option_prompts)
        SELECT ?, ?, sort, qtype, prompt, options, answer, points, explanation, image, image_prompt, option_images, option_prompts FROM practice_questions WHERE section_id=?`, [nid, nsid, sid]);
    }
    req.flash('success', 'Copy created (not published)');
    res.redirect('/admin/practice/' + nid);
  });

  router.post('/practice/:id/delete', can('exams.manage'), async (req, res) => {
    for (const t of ['practice_attempts', 'practice_questions', 'practice_sections', 'practice_exam_classes']) await db.query(`DELETE FROM ${t} WHERE exam_id=?`, [req.params.id]);
    await db.query('DELETE FROM practice_exams WHERE id=?', [req.params.id]);
    req.flash('success', 'Test deleted');
    res.redirect('/admin/practice');
  });

  // Parts (sections)
  router.post('/practice/:id/sections/save', can('exams.manage'), uploads.practice.fields([{ name: 'audio_file', maxCount: 1 }, { name: 'image_file', maxCount: 1 }]), async (req, res) => {
    const b = req.body;
    try {
      const title = String(b.title || '').trim();
      if (!title) throw new Error('Part title is required (e.g. "Part 1 – Reading")');
      const data = { title: title.slice(0, 200), instructions: String(b.instructions || '').trim() || null, passage: String(b.passage || '').trim() || null, options: String(b.options || '').trim() || null,
        audio: String(b.audio || '').trim() || null, image: String(b.image || '').trim() || null };
      const f = req.files || {};
      if (b.transcript !== undefined) {
        const turns = String(b.transcript || '').split(/\r?\n/).map(l => l.trim()).filter(Boolean).map(l => { const m = /^([^:]{1,40}):\s*(.+)$/.exec(l); return m ? { speaker: m[1].trim(), text: m[2].trim() } : { speaker: 'Narrator', text: l }; });
        data.transcript = turns.length ? JSON.stringify(turns) : null;
      }
      if (b.play_limit !== undefined) data.play_limit = Math.max(0, Math.min(9, Number(b.play_limit) || 0));
      if (f.audio_file && f.audio_file[0]) data.audio = url('practice', f.audio_file[0]);
      if (f.image_file && f.image_file[0]) data.image = url('practice', f.image_file[0]);
      if (Number(b.id)) await db.update('practice_sections', data, 'id=? AND exam_id=?', [b.id, req.params.id]);
      else {
        const [{ m }] = await db.query('SELECT COALESCE(MAX(sort),0) m FROM practice_sections WHERE exam_id=?', [req.params.id]);
        await db.insert('practice_sections', { ...data, exam_id: Number(req.params.id), sort: m + 10 });
      }
      req.flash('success', 'Part saved');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/practice/' + req.params.id + (b.id ? '#s' + b.id : '#end'));
  });
  router.post('/practice/sections/:sid/delete', can('exams.manage'), async (req, res) => {
    const s = await db.one('SELECT * FROM practice_sections WHERE id=?', [req.params.sid]);
    if (s) { await db.query('DELETE FROM practice_questions WHERE section_id=?', [s.id]); await db.query('DELETE FROM practice_sections WHERE id=?', [s.id]); req.flash('success', 'Part deleted'); }
    res.redirect('/admin/practice/' + (s ? s.exam_id : ''));
  });
  router.post('/practice/sections/:sid/move', can('exams.manage'), async (req, res) => {
    const s = await db.one('SELECT * FROM practice_sections WHERE id=?', [req.params.sid]);
    if (s) await move('practice_sections', 'exam_id=?', [s.exam_id], s.id, req.body.dir);
    res.redirect('/admin/practice/' + (s ? s.exam_id + '#s' + s.id : ''));
  });
  router.post('/practice/sections/:sid/bulk', can('exams.manage'), async (req, res) => {
    const s = await db.one('SELECT * FROM practice_sections WHERE id=?', [req.params.sid]);
    if (!s) return res.redirect('/admin/practice');
    try {
      const qs = P.parseBulk(req.body.text);
      if (!qs.length) throw new Error('Nothing to add — paste at least one question');
      const choices = P.lines(s.options);
      for (const q of qs) if (q.qtype === 'match' && !(q.answer >= 0 && q.answer < choices.length)) throw new Error(`"match:" answer is outside this part's list (${choices.length} item(s))`);
      let [{ m }] = await db.query('SELECT COALESCE(MAX(sort),0) m FROM practice_questions WHERE section_id=?', [s.id]);
      for (const q of qs) {
        m += 10;
        await db.insert('practice_questions', { exam_id: s.exam_id, section_id: s.id, sort: m, qtype: q.qtype, prompt: q.prompt || null, points: q.points,
          options: q.qtype === 'mcq' || q.qtype === 'tf' || q.qtype === 'writing' ? JSON.stringify(q.options) : null, answer: q.answer == null ? null : JSON.stringify(q.answer), explanation: q.explanation || null });
      }
      req.flash('success', `${qs.length} question(s) added`);
    } catch (e) { req.flash('error', e.message); req.session.bulkText = { sid: s.id, text: String(req.body.text || '').slice(0, 20000) }; }
    res.redirect('/admin/practice/' + s.exam_id + '#s' + s.id);
  });

  // Questions
  router.post('/practice/:id/questions/save', can('exams.manage'), async (req, res) => {
    const b = req.body;
    try {
      const s = await db.one('SELECT * FROM practice_sections WHERE id=? AND exam_id=?', [b.section_id, req.params.id]);
      if (!s) throw new Error('Choose a part');
      const q = questionFromForm(b, s);
      if (Number(b.id)) await db.update('practice_questions', { ...q, section_id: s.id }, 'id=? AND exam_id=?', [b.id, req.params.id]);
      else {
        const [{ m }] = await db.query('SELECT COALESCE(MAX(sort),0) m FROM practice_questions WHERE section_id=?', [s.id]);
        await db.insert('practice_questions', { ...q, exam_id: Number(req.params.id), section_id: s.id, sort: m + 10 });
      }
      req.flash('success', 'Question saved');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/practice/' + req.params.id + '#s' + (b.section_id || ''));
  });
  router.post('/practice/questions/:qid/delete', can('exams.manage'), async (req, res) => {
    const q = await db.one('SELECT * FROM practice_questions WHERE id=?', [req.params.qid]);
    if (q) await db.query('DELETE FROM practice_questions WHERE id=?', [q.id]);
    res.redirect('/admin/practice/' + (q ? q.exam_id + '#s' + q.section_id : ''));
  });
  router.post('/practice/questions/:qid/move', can('exams.manage'), async (req, res) => {
    const q = await db.one('SELECT * FROM practice_questions WHERE id=?', [req.params.qid]);
    if (q) await move('practice_questions', 'section_id=?', [q.section_id], q.id, req.body.dir);
    res.redirect('/admin/practice/' + (q ? q.exam_id + '#s' + q.section_id : ''));
  });

  // Preview as a student (nothing is saved)
  router.get('/practice/:id/preview', can('exams.manage'), async (req, res) => {
    const e = await P.load(req.params.id, { withKey: false });
    if (!e) return res.redirect('/admin/practice');
    res.render('practice/take', { title: e.title, e, attempt: null, answers: {}, preview: true, deadline: e.time_limit ? Date.now() + e.time_limit * 60000 : null, layout: false });
  });
  router.post('/practice/:id/preview', can('exams.manage'), async (req, res) => {
    const e = await P.load(req.params.id);
    if (!e) return res.redirect('/admin/practice');
    let answers = {}; try { answers = JSON.parse(req.body.answers || '{}'); } catch {}
    const g = P.grade(e, answers, {});
    res.render('admin/practice-attempt', { title: 'Preview result', e, a: { id: 0, answers, score: g.score, max_score: g.max, preview: true }, g, P, st: null, active: 'practice' });
  });

  // Results
  router.get('/practice/:id/results', can('exams.manage'), async (req, res, next) => {
    try {
      const e = await P.load(req.params.id);
      if (!e) return res.redirect('/admin/practice');
      const rows = await db.query(`SELECT a.*, s.student_id sid, s.name, s.photo, c.name class_name FROM practice_attempts a JOIN students s ON s.id=a.student_id LEFT JOIN classes c ON c.id=s.class_id
        WHERE a.exam_id=? ${bwS(req)} ORDER BY a.submitted_at IS NULL, a.score/NULLIF(a.max_score,0) DESC, a.id`, [e.id]);
      const done = rows.filter(r => r.submitted_at);
      // per-question % correct
      const qstat = {}; e.questions.forEach(q => { qstat[q.id] = { ok: 0, n: 0 }; });
      for (const a of done) {
        const g = P.grade(e, JSON.parse(a.answers || '{}'), JSON.parse(a.marks || '{}'));
        for (const q of e.questions) { if (q.qtype === 'writing') continue; qstat[q.id].n++; if (g.per[q.id].correct) qstat[q.id].ok++; }
      }
      if (req.query.csv) {
        return csv(res, `practice_${e.id}`, ['Student ID', 'Name', 'Class', 'Started', 'Submitted', 'Score', 'Out of', '%', 'Needs marking'],
          done.map(a => [a.sid, a.name, a.class_name, a.started_at, a.submitted_at, a.score, a.max_score, a.max_score > 0 ? Math.round(a.score / a.max_score * 100) : '', a.needs_marking ? 'Yes' : '']));
      }
      const pcts = done.filter(a => a.max_score > 0).map(a => a.score / a.max_score * 100);
      const stats = { n: done.length, students: new Set(done.map(a => a.student_id)).size, inProgress: rows.length - done.length, avg: pcts.length ? Math.round(pcts.reduce((x, y) => x + y, 0) / pcts.length) : null,
        high: pcts.length ? Math.round(Math.max(...pcts)) : null, passed: e.pass_pct != null ? pcts.filter(p => p >= Number(e.pass_pct)).length : null, toMark: done.filter(a => a.needs_marking).length };
      res.render('admin/practice-results', { title: 'Results · ' + e.title, e, rows, stats, qstat, active: 'practice' });
    } catch (err) { next(err); }
  });

  router.get('/practice/attempts/:aid', can('exams.manage'), async (req, res, next) => {
    try {
      const a = await db.one('SELECT * FROM practice_attempts WHERE id=?', [req.params.aid]);
      if (!a) return res.redirect('/admin/practice');
      const st = await db.one('SELECT s.*, c.name class_name FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?', [a.student_id]);
      if (req.user.branch_id && st.branch_id && st.branch_id !== req.user.branch_id) return res.redirect('/admin/practice');
      const e = await P.load(a.exam_id);
      a.answers = JSON.parse(a.answers || '{}'); a.marks = JSON.parse(a.marks || '{}');
      const g = P.grade(e, a.answers, a.marks);
      res.render('admin/practice-attempt', { title: `${st.name} · ${e.title}`, e, a, g, P, st, active: 'practice' });
    } catch (err) { next(err); }
  });

  router.post('/practice/attempts/:aid/mark', can('exams.manage'), async (req, res) => {
    try {
      const a = await db.one('SELECT * FROM practice_attempts WHERE id=?', [req.params.aid]);
      if (!a || !a.submitted_at) throw new Error('Attempt not submitted');
      const e = await P.load(a.exam_id);
      const marks = JSON.parse(a.marks || '{}');
      for (const q of e.questions) {
        const v = req.body['pts_' + q.id];
        if (v === undefined) continue;
        const before = JSON.stringify([marks[q.id] && marks[q.id].points, marks[q.id] && marks[q.id].feedback || '']);
        if (String(v).trim() === '') { if (q.qtype === 'writing') delete marks[q.id]; else if (marks[q.id]) delete marks[q.id].points; }
        else marks[q.id] = { ...(marks[q.id] || {}), points: Math.min(q.points, Math.max(0, Number(v) || 0)) };
        const fb = String(req.body['fb_' + q.id] || '').replace(/\r\n/g, '\n').trim().slice(0, 4000);
        if (fb) marks[q.id] = { ...(marks[q.id] || {}), feedback: fb }; else if (marks[q.id]) delete marks[q.id].feedback;
        if (marks[q.id] && marks[q.id].points == null && !marks[q.id].feedback) delete marks[q.id];
        // a teacher who changes an AI mark or its feedback takes it over
        if (marks[q.id] && marks[q.id].ai && JSON.stringify([marks[q.id].points, marks[q.id].feedback || '']) !== before) delete marks[q.id].ai;
      }
      const g = P.grade(e, JSON.parse(a.answers || '{}'), marks);
      await db.update('practice_attempts', { marks: JSON.stringify(marks), score: g.score, max_score: g.max, needs_marking: g.needsMarking ? 1 : 0 }, 'id=?', [a.id]);
      if (!g.needsMarking && a.needs_marking) {
        await notify.broadcast({ title: 'Practice test marked ✔', body: `${e.title}: ${g.score} / ${g.max}`, audience: 'student', target_id: a.student_id, category: 'class', link: '/portal/practice/attempt/' + a.id }).catch(() => {});
      }
      req.flash('success', `Saved. Score ${g.score} / ${g.max}` + (g.needsMarking ? ' — some writing still needs marks' : ''));
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/practice/attempts/' + req.params.aid);
  });

  router.post('/practice/attempts/:aid/delete', can('exams.manage'), async (req, res) => {
    const a = await db.one('SELECT * FROM practice_attempts WHERE id=?', [req.params.aid]);
    if (a) await db.query('DELETE FROM practice_attempts WHERE id=?', [a.id]);
    req.flash('success', 'Attempt deleted — the student can take the test again');
    res.redirect('/admin/practice/' + (a ? a.exam_id + '/results' : ''));
  });
};
module.exports.nowLK = nowLK;
