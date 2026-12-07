const speaking = require('../../services/speaking');
const gemini = require('../../services/gemini');
const storage = require('../../services/storage');
const config = require('../../config');
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

module.exports = (router, can) => {
  router.get('/speaking', can('speaking.test'), (req, res) => {
    res.render('admin/speaking', { title: 'Speaking test (AI trial)', active: 'speaking', LEVELS: speaking.LEVELS });
  });

  // Standard scripted test (instant, no AI)
  router.get('/speaking/script', can('speaking.test'), (req, res) => {
    try { res.json({ ok: true, ...speaking.script(String(req.query.level || '')) }); } catch (e) { res.json({ ok: false, error: e.message }); }
  });

  // One examiner / sample-student step. Body: { who:'examiner'|'student', level, part, history, opening, timeUp, nextPart, name, strength }
  router.post('/speaking/step', can('speaking.test'), async (req, res) => {
    try {
      const b = req.body || {};
      const level = String(b.level || ''), part = Number(b.part) || 0;
      const history = Array.isArray(b.history) ? b.history.slice(-30).map(m => ({ role: m.role === 'examiner' ? 'examiner' : 'student', text: String(m.text || '').slice(0, 1500) })) : [];
      const name = String(b.name || '').slice(0, 40) || null;
      if (b.who === 'student') return res.json({ ok: true, ...(await speaking.sampleStudent(level, part, history, { name: name || 'Nimali', strength: b.strength })) });
      res.json({ ok: true, ...(await speaking.examiner(level, part, history, { opening: !!b.opening, timeUp: !!b.timeUp, nextPart: !!b.nextPart, candidate: name })) });
    } catch (e) { res.json({ ok: false, error: e.message }); }
  });

  // Gemini voice. Results are cached (same text = same file), so scripted examiner lines are generated only once
  // and every later test plays them instantly. Identical requests in flight share one Gemini call.
  const inflight = new Map();
  router.post('/speaking/tts', can('speaking.test'), async (req, res) => {
    try {
      const text = String((req.body || {}).text || '').trim().slice(0, 900);
      if (!text) throw new Error('No text');
      const who = req.body.who === 'student' ? 'student' : 'examiner';
      const key = crypto.createHash('sha1').update(who + '|' + text).digest('hex').slice(0, 24);
      const name = `sp-${key}.mp3`;
      const local = path.join(config.uploadDir, 'speaking', name);
      if (!(await storage.active()) && fs.existsSync(local)) return res.json({ ok: true, url: `/uploads/speaking/${name}`, cached: true });
      const cacheKey = key + (await storage.active() ? 'r2' : 'l');
      if (!inflight.has(cacheKey)) {
        inflight.set(cacheKey, (async () => {
          const speaker = who === 'student' ? 'Girl student' : 'Examiner';
          const style = who === 'student' ? 'Speak as a young Sri Lankan English learner, naturally, at a moderate pace.' : 'Speak as a warm, clear, professional British Cambridge English examiner, at a natural moderate pace.';
          const r = await gemini.speak([{ speaker, text }], { style });
          const mp3 = await gemini.toMp3(r.pcm, r.rate, 32);
          return storage.save('speaking', name, mp3, config);
        })().finally(() => setTimeout(() => inflight.delete(cacheKey), 1000)));
      }
      res.json({ ok: true, url: await inflight.get(cacheKey) });
    } catch (e) { res.json({ ok: false, error: e.message }); }
  });

  router.post('/speaking/assess', can('speaking.test'), async (req, res) => {
    try {
      const b = req.body || {};
      const history = Array.isArray(b.history) ? b.history.slice(-80).map(m => ({ role: m.role === 'examiner' ? 'examiner' : 'student', text: String(m.text || '').slice(0, 1500) })) : [];
      res.json({ ok: true, result: await speaking.assess(String(b.level || ''), history, { name: String(b.name || '').slice(0, 40) }) });
    } catch (e) { res.json({ ok: false, error: e.message }); }
  });
};
