const db = require('../../db');
const F = require('../../services/examFormats');
const P = require('../../services/practice');
const gemini = require('../../services/gemini');
const aigen = require('../../services/aigen');
const settings = require('../../services/settings');
const { uploads, url } = require('../../middleware/upload');

module.exports = (router, can) => {
  // ----- settings checks -----
  router.post('/ai/test', can('settings.manage'), async (req, res) => {
    try {
      const S = await settings.all();
      const t0 = Date.now();
      const j = await gemini.json('Return JSON {"ok":true,"word":"<one English word that means very happy>"}', { temperature: 0.2, maxTokens: 512 });
      res.json({ ok: true, message: `Connected to ${S.gemini_model} in ${((Date.now() - t0) / 1000).toFixed(1)} s — sample answer: ${j.word || JSON.stringify(j)}` });
    } catch (e) { res.json({ ok: false, message: e.message }); }
  });
  router.post('/ai/models', can('settings.manage'), async (req, res) => {
    try { res.json({ ok: true, ...(await gemini.listModels()) }); } catch (e) { res.json({ ok: false, message: e.message }); }
  });
  router.post('/ai/voice', can('settings.manage'), async (req, res) => {
    try {
      const r = await gemini.speak([{ speaker: 'Narrator', text: 'Part one. You will hear two friends talking about a trip.' }, { speaker: 'Woman', text: 'So, did you enjoy the museum?' }, { speaker: 'Man', text: 'Yes, it was brilliant — especially the dinosaur room!' }]);
      res.type('audio/mpeg').send(await gemini.toMp3(r.pcm, r.rate));
    } catch (e) { res.status(400).type('text/plain').send(e.message); }
  });

  // ----- generator -----
  router.get('/practice/ai', can('exams.manage'), async (req, res, next) => {
    try {
      const S = res.locals.S;
      const classes = await db.query("SELECT c.id, c.name, c.class_type, b.name branch_name FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE c.active=1 ORDER BY c.class_type, c.name");
      const jobs = await db.query(`SELECT j.*, e.title FROM ai_jobs j LEFT JOIN practice_exams e ON e.id=j.exam_id WHERE j.kind='generate' ORDER BY j.id DESC LIMIT 12`);
      const levels = F.LEVELS.map(l => ({ key: l.key, name: l.name, cefr: l.cefr, group: l.group, audience: l.audience,
        papers: aigen.PAPER_ORDER.filter(k => l.papers[k]).map(k => ({ key: k, name: l.papers[k].name, minutes: l.papers[k].minutes, parts: l.papers[k].parts.map(p => ({ key: p.key, title: p.title, n: F.partCount(p), listening: !!p.listening, pics: p.pictures === 'section' ? 1 : p.pictures === 'question' ? F.partCount(p) : p.pictures === 'options' ? p.blocks.reduce((a, b) => a + (b.qtype === 'mcq' ? b.count * b.options : 0), 0) : 0 })) })) }));
      res.render('admin/practice-ai', { title: 'Create tests with AI', levels, classes, jobs, ready: S.ai_enabled === '1' && !!S.gemini_api_key, active: 'practice' });
    } catch (e) { next(e); }
  });

  router.post('/practice/ai', can('exams.manage'), async (req, res) => {
    const b = req.body;
    try {
      const S = res.locals.S;
      if (S.ai_enabled !== '1' || !S.gemini_api_key) throw new Error('Turn on AI and add the Gemini API key in Settings → AI (Gemini)');
      const level = F.byKey(b.level);
      if (!level) throw new Error('Choose a level');
      const papers = [].concat(b.papers || []);
      const parts = {};
      for (const k of papers) parts[k] = [].concat(b['parts_' + k] || []);
      for (const k of papers) if (!parts[k].length) throw new Error(`Tick at least one part of ${level.papers[k] ? level.papers[k].name : k}`);
      const audience = ['all', 'online', 'physical', 'classes'].includes(b.audience) ? b.audience : 'classes';
      const classIds = [].concat(b.class_ids || []).map(Number).filter(Boolean);
      const ids = await aigen.createTests({ level: b.level, papers, parts, combine: b.combine === '1', topic: String(b.topic || '').trim().slice(0, 120), extra: String(b.extra || '').trim().slice(0, 600),
        difficulty: ['easier', 'harder'].includes(b.difficulty) ? b.difficulty : 'exam', copies: Number(b.copies) || 1, audio: b.audio === '1', images: b.images === '1', timed: b.timed === '1', audience: audience === 'classes' && !classIds.length ? 'classes' : audience, classIds, require_paid: b.require_paid === '1' }, req.user.id);
      req.flash('success', `AI is writing ${ids.length} test(s). You can leave this page — they appear as drafts in Practice tests.`);
      res.redirect('/admin/practice/ai/progress?ids=' + ids.join(','));
    } catch (e) { req.flash('error', e.message); res.redirect('/admin/practice/ai'); }
  });

  router.get('/practice/ai/progress', can('exams.manage'), async (req, res) => {
    res.render('admin/practice-ai-progress', { title: 'AI is writing your tests', ids: String(req.query.ids || '').split(',').map(Number).filter(Boolean), active: 'practice' });
  });
  router.get('/practice/ai/status', can('exams.manage'), async (req, res) => {
    const ids = String(req.query.ids || '').split(',').map(Number).filter(Boolean).slice(0, 20);
    const out = [];
    for (const id of ids) {
      const e = await db.one('SELECT id, title, ai_level FROM practice_exams WHERE id=?', [id]);
      if (!e) continue;
      e.sections = await db.query('SELECT s.id, s.title, s.ai_status, s.ai_error, s.image, s.audio IS NOT NULL has_audio, s.transcript IS NOT NULL has_script, (SELECT COUNT(*) FROM practice_questions q WHERE q.section_id=s.id) qn FROM practice_sections s WHERE s.exam_id=? ORDER BY s.sort, s.id', [id]);
      for (const s of e.sections) {
        const qs = await db.query('SELECT image, option_images FROM practice_questions WHERE section_id=?', [s.id]);
        s.pics = (s.image ? 1 : 0) + qs.filter(q => q.image).length + qs.reduce((a, q) => { try { return a + JSON.parse(q.option_images || '[]').filter(Boolean).length; } catch { return a; } }, 0);
        delete s.image;
      }
      e.job = await db.one("SELECT id, kind, status, step, error, log, total, done_steps FROM ai_jobs WHERE exam_id=? AND kind IN ('generate','images') ORDER BY id DESC LIMIT 1", [id]);
      out.push(e);
    }
    res.json({ ok: true, exams: out });
  });

  router.post('/practice/:id/ai/retry', can('exams.manage'), async (req, res) => {
    const n = await db.query("UPDATE practice_sections SET ai_status='pending', ai_error=NULL WHERE exam_id=? AND ai_status IN ('failed','working','pending')", [req.params.id]);
    await aigen.queue('generate', { exam_id: Number(req.params.id) }, req.user.id);
    req.flash('success', `AI is retrying ${n.affectedRows} part(s)`);
    res.redirect('/admin/practice/ai/progress?ids=' + req.params.id);
  });
  router.post('/practice/sections/:sid/regenerate', can('exams.manage'), async (req, res) => {
    try {
      const s = await db.one('SELECT exam_id FROM practice_sections WHERE id=?', [req.params.sid]);
      await aigen.regenerateSection(req.params.sid, req.user.id, { audioOnly: req.body.audio_only === '1' });
      req.flash('success', req.body.audio_only === '1' ? 'Recording the audio again…' : 'AI is writing this part again (its questions will be replaced)…');
      return res.redirect('/admin/practice/ai/progress?ids=' + s.exam_id);
    } catch (e) { req.flash('error', e.message); res.redirect(req.get('referer') || '/admin/practice'); }
  });
  router.post('/practice/attempts/:aid/ai-mark', can('exams.manage'), async (req, res) => {
    const S = res.locals.S;
    if (S.ai_enabled !== '1' || !S.gemini_api_key) { req.flash('error', 'Turn on AI in Settings first'); return res.redirect('/admin/practice/attempts/' + req.params.aid); }
    const a = await db.one('SELECT * FROM practice_attempts WHERE id=?', [req.params.aid]);
    if (a) {
      const marks = JSON.parse(a.marks || '{}');
      for (const k of Object.keys(marks)) if (marks[k] && marks[k].ai) delete marks[k]; // re-mark AI marks only
      await db.update('practice_attempts', { marks: JSON.stringify(marks), needs_marking: 1 }, 'id=?', [a.id]);
      await aigen.queue('mark', { attempt_id: a.id }, req.user.id);
    }
    req.flash('success', 'AI is marking the writing — refresh in a minute');
    res.redirect('/admin/practice/attempts/' + req.params.aid);
  });

  // ----- pictures: one at a time (part / question / option) -----
  router.post('/practice/picture', can('exams.manage'), uploads.practice.single('file'), async (req, res) => {
    const b = req.body;
    try {
      const kind = ['section', 'question', 'option'].includes(b.kind) ? b.kind : null;
      if (!kind) throw new Error('Unknown picture');
      const row = kind === 'section' ? await db.one('SELECT * FROM practice_sections WHERE id=?', [b.id]) : await db.one('SELECT * FROM practice_questions WHERE id=?', [b.id]);
      if (!row) throw new Error('Not found');
      const exam = await db.one('SELECT ai_level FROM practice_exams WHERE id=?', [row.exam_id]);
      const opt = Number(b.opt);
      const prompt = String(b.prompt || '').trim().slice(0, 2000);
      let pic = null;
      if (b.action === 'ai') {
        const S = res.locals.S;
        if (S.ai_enabled !== '1' || !S.gemini_api_key) throw new Error('Turn on AI in Settings → AI (Gemini) first');
        if (!prompt) throw new Error('Describe the picture first');
        pic = await aigen.drawPicture(prompt, { level: exam && exam.ai_level, what: kind });
      } else if (b.action === 'upload') {
        if (!req.file) throw new Error('Choose an image file (jpg, png, webp, gif)');
        pic = url('practice', req.file);
      } else if (b.action !== 'remove') throw new Error('Unknown action');
      if (kind === 'section') await db.update('practice_sections', { image: pic, ...(prompt ? { image_prompt: prompt } : {}) }, 'id=?', [row.id]);
      else if (kind === 'question') await db.update('practice_questions', { image: pic, ...(prompt ? { image_prompt: prompt } : {}) }, 'id=?', [row.id]);
      else {
        let opts = []; try { opts = JSON.parse(row.options || '[]'); } catch {}
        if (!(opt >= 0 && opt < Math.max(opts.length, 1))) throw new Error('Unknown option');
        let imgs = [], prs = []; try { imgs = JSON.parse(row.option_images || '[]'); prs = JSON.parse(row.option_prompts || '[]'); } catch {}
        imgs[opt] = pic; if (prompt) prs[opt] = prompt;
        for (let k = 0; k < opts.length; k++) { if (imgs[k] === undefined) imgs[k] = null; if (prs[k] == null) prs[k] = opts[k]; }
        await db.update('practice_questions', { option_images: imgs.some(Boolean) ? JSON.stringify(imgs) : null, option_prompts: JSON.stringify(prs) }, 'id=?', [row.id]);
      }
      res.json({ ok: true, url: pic });
    } catch (e) { res.json({ ok: false, error: e.message }); }
  });

  // ----- pictures: all missing ones in a test, in the background -----
  router.post('/practice/:id/pictures', can('exams.manage'), async (req, res) => {
    const S = res.locals.S;
    if (S.ai_enabled !== '1' || !S.gemini_api_key) { req.flash('error', 'Turn on AI in Settings → AI (Gemini) first'); return res.redirect('/admin/practice/' + req.params.id); }
    const n = await aigen.missingPictures(req.params.id);
    if (!n) { req.flash('error', 'No pictures to make. Add a picture description first (🖼 buttons), then try again.'); return res.redirect('/admin/practice/' + req.params.id); }
    await aigen.queue('images', { exam_id: Number(req.params.id) }, req.user.id);
    req.flash('success', `AI is drawing ${n} picture(s)…`);
    res.redirect('/admin/practice/ai/progress?ids=' + req.params.id);
  });
  router.post('/ai/picture-test', can('settings.manage'), async (req, res) => {
    try { const u = await aigen.drawPicture('a smiling cartoon elephant reading a book under a tree', { level: 'starters', what: 'question' }); res.json({ ok: true, url: u }); }
    catch (e) { res.json({ ok: false, message: e.message }); }
  });

  // ----- print: question paper / answer key -----
  router.get('/practice/:id/print', can('exams.manage'), async (req, res) => {
    const e = await P.load(req.params.id);
    if (!e) return res.redirect('/admin/practice');
    e.sections.forEach(s => { try { s.turns = s.transcript ? JSON.parse(s.transcript) : null; } catch { s.turns = null; } });
    res.render('practice/print', { title: e.title, e, key: req.query.key === '1', P });
  });
};
