/**
 * AI test writer + AI writing marker (Gemini), run as background jobs.
 * Each part of a test is generated separately from its blueprint (examFormats.js), checked,
 * and saved. Listening scripts are turned into MP3 with Gemini speech when it is enabled;
 * otherwise the test page reads the script with the browser's voice.
 */
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const db = require('../db');
const config = require('../config');
const settings = require('./settings');
const gemini = require('./gemini');
const F = require('./examFormats');
const P = require('./practice');
const notify = require('./notify');
const storage = require('./storage');

const PAPER_ORDER = ['reading', 'writing', 'listening'];
const L = (i) => String.fromCharCode(65 + i);

// ---------------- prompts ----------------
function describeBlocks(spec) {
  return spec.blocks.map(b => {
    if (b.qtype === 'mcq') return `${b.count} × "mcq" with exactly ${b.options} options${b.note ? ' (' + b.note + ')' : ''}`;
    if (b.qtype === 'tf') return `${b.count} × "tf" (${b.style === 'yn' ? 'answers Y / N / NG' : b.style === 'yn2' ? 'answers Y / N only' : 'answers T / F / NG'})`;
    if (b.qtype === 'gap') return `${b.count} × "gap"${b.note ? ' (' + b.note + ')' : ''}`;
    if (b.qtype === 'match') return `${b.count} × "match" (answer = a letter of shared_options)${b.note ? ' (' + b.note + ')' : ''}`;
    if (b.qtype === 'writing') return `1 × "writing" (${b.writing.genre}, ${b.writing.min}–${b.writing.max} words)`;
    return '';
  }).join('; then ');
}

function sourceRules(spec) {
  if (spec.listening) return `Write NO passage. Write "transcript": an array of turns {"speaker": "...", "text": "..."} of about ${spec.words || 500} words in total — natural spoken English for the level (contractions, the odd hesitation), speakers: ${spec.speakers || 'as needed'}. Start with a Narrator turn that introduces the part; if there are several extracts, the Narrator introduces each one ("Question 3. You hear a woman talking about…"). Use short speaker names such as Narrator, Woman, Man, Girl, Boy, Interviewer, Speaker 1. Every answer must be clearly supported by what is said; wrong options should be mentioned too (good distractors). For gap answers, the exact words must appear in the script.`;
  if (spec.source === 'gapped') return `Write "passage" of about ${spec.words || 250} words containing the gaps written EXACTLY as [[1]], [[2]], [[3]] … in order (one per gap question, in the same order as the questions). Gap questions have "prompt": "" unless the note says otherwise.`;
  if (spec.source === 'sections') return `Write "passage" as sections. Each section starts on its own line with its letter and a short title, e.g. "A  Maria, nurse" then its text on the next lines. Separate sections with a blank line. About ${spec.words || 600} words in total.`;
  if (spec.source === 'short') return 'Write NO passage. Put each short text (notice, message, label…) at the start of its question prompt, then a new line, then the question.';
  if (spec.source === 'text') return `Write "passage" of about ${spec.words || 300} words. Use a blank line between paragraphs.`;
  return 'Write NO passage.';
}

function buildPrompt(level, paper, spec, ctx) {
  const total = F.partCount(spec);
  return [
    `You are a senior item writer for ${level.name} (CEFR ${level.cefr}) English exams. Write ONE ORIGINAL exam part. Do not copy or closely imitate any published past paper.`,
    `Candidates: ${level.audience}. Everything (vocabulary, grammar, text length, topics) must suit CEFR ${level.cefr}${ctx.difficulty === 'easier' ? ', slightly easier than the real exam' : ctx.difficulty === 'harder' ? ', slightly harder than the real exam' : ''}.`,
    `Paper: ${paper.name}. ${spec.title}.`,
    `Task design: ${spec.task}`,
    `Instructions candidates will see: "${spec.instructions}"`,
    ctx.topic ? `Topic / theme: ${ctx.topic}.` : `Choose a fresh, interesting, age-appropriate topic${ctx.used.length ? ' different from: ' + ctx.used.join('; ') : ''}.`,
    ctx.extra ? `Extra instructions from the teacher: ${ctx.extra}` : '',
    '',
    'Requirements:',
    `- Exactly ${total} questions, in this order: ${describeBlocks(spec)}.`,
    `- ${sourceRules(spec)}`,
    spec.pictures === 'section' ? `- "image_prompt": a detailed description of the ONE picture for this part, for an illustrator (who/what is where, colours, actions, clothes). Everything the questions need must be clearly visible; distractors may be visible too. No words or letters in the picture.${spec.title.match(/story/i) ? ' Draw it as a comic strip with 3 panels side by side.' : ''}` : '',
    spec.pictures === 'question' ? '- Every question has "image_prompt": a short description of its own picture (one clear object or scene, no words in the picture). Do NOT describe the picture inside "prompt".' : '',
    spec.pictures === 'options' ? '- Every mcq question is answered by choosing a PICTURE: give "option_image_prompts": one short picture description per option, in the same order as "options" (options stay as short labels such as "a red bike"). The pictures must look clearly different.' : '',
    spec.shared ? `- "shared_options": exactly ${spec.shared} items (they are labelled A, B, C… in this order). Matching answers are letters of this list.${spec.source === 'sections' ? ' The items must be the section labels exactly as in the passage (e.g. "A  Maria, nurse").' : ' Include the extra options that are not used.'} For gapped texts the items are the removed sentences/paragraphs in MIXED order.` : '- "shared_options": [] (empty).',
    '- Question formats:',
    '  mcq: {"type":"mcq","prompt":"…","options":["…","…"],"answer":<0-based index>,"explanation":"…"}',
    '  tf: {"type":"tf","prompt":"statement","answer":"T"|"F"|"NG" (or "Y"|"N"|"NG")}',
    '  gap: {"type":"gap","prompt":"sentence with ____ for the gap (or as the note says)","answers":["best answer","other acceptable answers…"],"explanation":"…"}',
    '  match: {"type":"match","prompt":"…","answer":"C","explanation":"…"}',
    '  writing: {"type":"writing","prompt":"the full task exactly as the candidate sees it (situation, reader, points to include; use **bold** for the question)","min_words":N,"max_words":M,"model_answer":"a model answer at the target level","marking_notes":"what a strong answer must do"}',
    '- Spread correct answers across positions/letters. Each question has exactly one correct answer. Keep explanations to one short sentence quoting the evidence.',
    '- Use British English spelling.',
    'Return ONLY this JSON: {"topic":"short topic name","context":"optional one-sentence context for candidates","passage":"…","transcript":[…],"shared_options":[…],"image_prompt":"… (only if asked)","questions":[…]}',
    '',
    `Part specification (JSON): ${JSON.stringify({ level: level.key, paper: ctx.paperKey, part: spec.key, source: spec.source || (spec.listening ? 'listening' : 'none'), shared: spec.shared || 0, pictures: spec.pictures || null, blocks: spec.blocks })}`,
  ].filter(x => x !== '').join('\n');
}

// ---------------- validation ----------------
function validate(spec, out) {
  const errs = [];
  const qs = Array.isArray(out.questions) ? out.questions : [];
  // labels like "A  Maria, nurse" or "B) …" -> the letter is added by the app, so drop it here
  const strip = spec.source === 'sections'
    ? (x) => x.replace(/^[A-Z](?:\s*[).:\u2013-]\s*|\s+)/, '')
    : (x) => x.replace(/^(?:[A-H]|[ivx]{1,4})\s*[).:\u2013-]\s+/, '');
  const shared = Array.isArray(out.shared_options) ? out.shared_options.map(x => strip(String(x).trim()).trim()).filter(Boolean) : [];
  const rows = []; let i = 0;
  for (const b of spec.blocks) {
    for (let k = 0; k < b.count; k++, i++) {
      const q = qs[i];
      if (!q) { errs.push(`question ${i + 1} missing`); continue; }
      const type = String(q.type || '').toLowerCase();
      if (type !== b.qtype) { errs.push(`question ${i + 1} should be "${b.qtype}" but is "${type}"`); continue; }
      const row = { qtype: b.qtype, prompt: String(q.prompt || '').trim() || null, points: b.points || (b.qtype === 'writing' ? (spec.blocks[0].points || 20) : 1), explanation: String(q.explanation || '').trim() || null, options: null, answer: null };
      if (b.qtype === 'writing') row.points = b.points || 20;
      if (b.qtype === 'mcq') {
        const opts = (q.options || []).map(x => String(x).replace(/^\s*[A-Da-d][).]\s+/, '').trim()).filter(Boolean);
        const a = Number(q.answer);
        if (opts.length !== b.options) errs.push(`question ${i + 1} needs ${b.options} options`);
        if (!(a >= 0 && a < opts.length)) errs.push(`question ${i + 1} answer index out of range`);
        row.options = JSON.stringify(opts); row.answer = JSON.stringify(a);
      } else if (b.qtype === 'tf') {
        const style = b.style === 'yn' ? 'yn' : b.style === 'yn2' ? 'yn2' : 'tf';
        const v = String(q.answer || '').trim().toUpperCase();
        const idx = /^(T|TRUE|Y|YES)$/.test(v) ? 0 : /^(F|FALSE|N|NO)$/.test(v) ? 1 : /^(NG|NOT GIVEN)$/.test(v) ? 2 : -1;
        if (idx < 0 || (style === 'yn2' && idx === 2)) errs.push(`question ${i + 1} has an invalid answer "${v}"`);
        row.options = JSON.stringify(P.TF_STYLES[style]); row.answer = JSON.stringify(Math.max(0, idx));
      } else if (b.qtype === 'gap') {
        const acc = [].concat(q.answers || q.answer || []).map(x => String(x).trim()).filter(Boolean);
        if (!acc.length) errs.push(`question ${i + 1} has no answer`);
        row.answer = JSON.stringify([...new Set(acc)].slice(0, 12));
      } else if (b.qtype === 'match') {
        const v = String(q.answer || '').trim().toUpperCase();
        const idx = /^[A-Z]$/.test(v) ? v.charCodeAt(0) - 65 : /^\d+$/.test(v) ? Number(v) : -1;
        if (!(idx >= 0 && idx < shared.length)) errs.push(`question ${i + 1} answer "${v}" is not in shared_options`);
        row.answer = JSON.stringify(idx);
      } else if (b.qtype === 'writing') {
        row.options = JSON.stringify({ min_words: Number(q.min_words) || b.writing.min, max_words: Number(q.max_words) || b.writing.max, genre: b.writing.genre, model_answer: String(q.model_answer || '').slice(0, 6000), marking_notes: String(q.marking_notes || '').slice(0, 2000) });
        if (!row.prompt) errs.push('writing task text missing');
      }
      if (spec.pictures === 'question') row.image_prompt = String(q.image_prompt || q.prompt || '').trim().slice(0, 1000) || null;
      if (spec.pictures === 'options' && b.qtype === 'mcq') {
        const ops = JSON.parse(row.options || '[]');
        const ip = Array.isArray(q.option_image_prompts) ? q.option_image_prompts.map(x => String(x || '').trim()) : [];
        row.option_prompts = JSON.stringify(ops.map((o, k) => (ip[k] || o).slice(0, 600)));
      }
      rows.push(row);
    }
  }
  if (spec.shared && shared.length !== spec.shared) errs.push(`shared_options must have ${spec.shared} items (has ${shared.length})`);
  const passage = String(out.passage || '').trim();
  if (spec.source === 'gapped') {
    const nGaps = (passage.match(/\[\[\d{1,3}\]\]/g) || []).length;
    const expect = spec.blocks.reduce((a, b) => a + (['gap', 'mcq', 'match'].includes(b.qtype) ? b.count : 0), 0);
    if (nGaps !== expect) errs.push(`passage must contain ${expect} gaps [[1]]…[[${expect}]] (found ${nGaps})`);
  } else if (['text', 'sections'].includes(spec.source) && passage.split(/\s+/).length < Math.min(40, (spec.words || 100) / 3)) errs.push('passage is too short');
  let transcript = null;
  if (spec.listening) {
    const t = Array.isArray(out.transcript) ? out.transcript : [];
    transcript = t.map(x => ({ speaker: String(x.speaker || 'Narrator').slice(0, 40), text: String(x.text || '').trim() })).filter(x => x.text);
    if (transcript.reduce((a, x) => a + x.text.split(/\s+/).length, 0) < 60) errs.push('transcript too short');
  }
  const imagePrompt = spec.pictures === 'section' ? (String(out.image_prompt || '').trim() || (passage ? passage.slice(0, 600) : '') || spec.task).slice(0, 2000) : null;
  return { errs, rows, shared, passage, transcript, imagePrompt, topic: String(out.topic || '').slice(0, 120), context: String(out.context || '').slice(0, 400) };
}

// ---------------- create tests ----------------
async function createTests(o, userId) {
  const level = F.byKey(o.level);
  if (!level) throw new Error('Choose a level');
  const papers = PAPER_ORDER.filter(k => level.papers[k] && (o.papers || []).includes(k));
  if (!papers.length) throw new Error('Choose at least one paper');
  const parts = (k) => level.papers[k].parts.filter(p => !o.parts || !o.parts[k] || o.parts[k].includes(p.key));
  const groups = o.combine ? [papers] : papers.map(p => [p]);
  const examIds = [];
  for (let n = 1; n <= Math.max(1, Math.min(3, Number(o.copies) || 1)); n++) {
    for (const g of groups) {
      const chosen = g.filter(k => parts(k).length);
      if (!chosen.length) continue;
      const paperName = chosen.map(k => level.papers[k].name).join(' + ');
      const minutes = chosen.reduce((a, k) => a + (parts(k).length === level.papers[k].parts.length ? level.papers[k].minutes : Math.ceil(level.papers[k].minutes * parts(k).length / level.papers[k].parts.length)), 0);
      const id = await db.insert('practice_exams', {
        title: `${level.name} – ${paperName}${o.topic ? ' · ' + o.topic.slice(0, 60) : ''}${o.copies > 1 ? ' (Test ' + n + ')' : ''}`.slice(0, 200),
        category: level.name, description: `AI-generated practice in the ${level.name} format.${chosen.includes('listening') ? ' You can play each recording twice.' : ''}`,
        time_limit: o.timed === false ? 0 : minutes, max_attempts: 0, pass_pct: level.group === 'IELTS' ? null : 60, show_answers: 'after_submit',
        audience: o.audience || 'classes', require_paid: o.require_paid ? 1 : 0, published: 0, created_by: userId,
        ai_level: level.key, ai_paper: chosen.join('+'), ai_meta: JSON.stringify({ topic: o.topic || '', extra: o.extra || '', difficulty: o.difficulty || 'exam', audio: o.audio !== false, images: o.images !== false }),
      });
      for (const c of o.classIds || []) await db.query('INSERT IGNORE INTO practice_exam_classes (exam_id, class_id) VALUES (?,?)', [id, c]);
      let sort = 0;
      for (const k of chosen) for (const p of parts(k)) {
        sort += 10;
        await db.insert('practice_sections', { exam_id: id, sort, title: (chosen.length > 1 ? level.papers[k].name + ' · ' : '') + p.title, instructions: p.instructions, play_limit: 2,
          ai_spec: JSON.stringify({ level: level.key, paper: k, part: p.key }), ai_status: 'pending' });
      }
      await queue('generate', { exam_id: id }, userId);
      examIds.push(id);
    }
  }
  return examIds;
}

async function regenerateSection(sectionId, userId, opts = {}) {
  const s = await db.one('SELECT * FROM practice_sections WHERE id=?', [sectionId]);
  if (!s || !s.ai_spec) throw new Error('This part was not made by AI');
  await db.query("UPDATE practice_sections SET ai_status=?, ai_error=NULL WHERE id=?", [opts.audioOnly ? 'audio' : 'pending', s.id]);
  return queue('generate', { exam_id: s.exam_id, section_id: s.id }, userId);
}

// ---------------- job queue ----------------
async function queue(kind, ref, userId) {
  const id = await db.insert('ai_jobs', { kind, exam_id: ref.exam_id || null, attempt_id: ref.attempt_id || null, section_id: ref.section_id || null, created_by: userId || null, log: '' });
  setImmediate(pump);
  return id;
}
async function log(job, line) {
  await db.query("UPDATE ai_jobs SET log=CONCAT(COALESCE(log,''), ?), step=? WHERE id=?", [`[${new Date().toISOString().slice(11, 19)}] ${line}\n`, line.slice(0, 250), job.id]);
}
let busy = false;
async function pump() {
  if (busy) return; busy = true;
  try {
    for (;;) {
      const job = await db.one("SELECT * FROM ai_jobs WHERE status='queued' ORDER BY id LIMIT 1");
      if (!job) break;
      await db.query("UPDATE ai_jobs SET status='running', error=NULL WHERE id=?", [job.id]);
      try {
        if (job.kind === 'mark') await runMark(job); else if (job.kind === 'images') await runImages(job); else await runGenerate(job);
        await db.query("UPDATE ai_jobs SET status='done', finished_at=NOW() WHERE id=?", [job.id]);
      } catch (e) {
        console.error('[SOS] AI job', job.id, e.message);
        await log(job, 'Stopped: ' + e.message).catch(() => {});
        await db.query("UPDATE ai_jobs SET status='failed', error=?, finished_at=NOW() WHERE id=?", [String(e.message).slice(0, 490), job.id]);
      }
    }
  } catch (e) { console.error('[SOS] AI queue', e.message); }
  busy = false;
}
async function start() {
  // jobs that were running when the app stopped start again (finished parts are kept)
  await db.query("UPDATE ai_jobs SET status='queued' WHERE status='running'").catch(() => {});
  setTimeout(pump, 3000);
}

async function runGenerate(job) {
  const S = await settings.all();
  const exam = await db.one('SELECT * FROM practice_exams WHERE id=?', [job.exam_id]);
  if (!exam) throw new Error('Test was deleted');
  const meta = JSON.parse(exam.ai_meta || '{}');
  const where = job.section_id ? 'id=?' : "exam_id=? AND ai_status IN ('pending','failed','audio')";
  const secs = await db.query(`SELECT * FROM practice_sections WHERE ${where} ORDER BY sort, id`, [job.section_id || exam.id]);
  const all = await db.query('SELECT id, ai_spec, ai_status FROM practice_sections WHERE exam_id=? ORDER BY sort, id', [exam.id]);
  await db.query('UPDATE ai_jobs SET total=?, done_steps=0 WHERE id=?', [secs.length, job.id]);
  const used = [];
  let done = 0, failed = 0;
  for (const s of secs) {
    const sp = JSON.parse(s.ai_spec || '{}');
    const level = F.byKey(sp.level); const paper = level && level.papers[sp.paper];
    const spec = paper && paper.parts.find(p => p.key === sp.part);
    if (!spec) { await db.query("UPDATE practice_sections SET ai_status='failed', ai_error='Unknown format' WHERE id=?", [s.id]); continue; }
    try {
      if (s.ai_status !== 'audio') {
        await db.query("UPDATE practice_sections SET ai_status='working' WHERE id=?", [s.id]);
        await log(job, `Writing ${s.title}…`);
        let prompt = buildPrompt(level, paper, spec, { topic: meta.topic, extra: [meta.extra, S.ai_extra].filter(Boolean).join(' '), difficulty: meta.difficulty, used, paperKey: sp.paper });
        let v = null;
        for (let attempt = 1; attempt <= 3; attempt++) {
          const out = await gemini.json(prompt);
          v = validate(spec, out);
          if (!v.errs.length) break;
          await log(job, `  check failed (${v.errs.slice(0, 3).join('; ')}) — asking again`);
          prompt = prompt + `\n\nYour previous answer had these problems: ${v.errs.join('; ')}. Fix them and return the complete JSON again.`;
        }
        if (v.errs.length) throw new Error('AI answer did not match the format: ' + v.errs.slice(0, 3).join('; '));
        if (v.topic) used.push(v.topic);
        await db.query('DELETE FROM practice_questions WHERE section_id=?', [s.id]);
        let n = 0;
        for (const r of v.rows) await db.insert('practice_questions', { ...r, exam_id: exam.id, section_id: s.id, sort: (++n) * 10 });
        await db.update('practice_sections', {
          instructions: [spec.instructions, v.context].filter(Boolean).join('\n'), passage: v.passage || null,
          options: v.shared.length ? v.shared.join('\n') : null, transcript: v.transcript ? JSON.stringify(v.transcript) : null,
          audio: null, image: null, image_prompt: v.imagePrompt, ai_status: 'done', ai_error: null,
        }, 'id=?', [s.id]);
        await log(job, `  ✓ ${v.rows.length} questions${v.topic ? ' · ' + v.topic : ''}`);
      }
      // pictures
      if (spec.pictures && meta.images !== false && S.ai_images_enabled === '1' && s.ai_status !== 'audio') {
        await sectionImages(s.id, { job, level, onlyMissing: true });
      }
      // listening audio
      if (spec.listening && meta.audio !== false && S.ai_tts_enabled === '1') {
        const sec = await db.one('SELECT transcript FROM practice_sections WHERE id=?', [s.id]);
        const turns = JSON.parse(sec.transcript || '[]');
        if (turns.length) {
          await db.query("UPDATE practice_sections SET ai_status='working' WHERE id=?", [s.id]);
          await log(job, `  recording audio (${turns.length} turns)…`);
          try {
            const r = await gemini.speak(turns, { onProgress: (a, b) => log(job, `    audio ${a}/${b}`).catch(() => {}) });
            const mp3 = await gemini.toMp3(r.pcm, r.rate);
            const name = `ai-${exam.id}-${s.id}-${crypto.randomBytes(4).toString('hex')}.mp3`;
            const audioUrl = await storage.save('practice', name, mp3, config);
            await db.update('practice_sections', { audio: audioUrl, ai_status: 'done' }, 'id=?', [s.id]);
            await log(job, `  ✓ audio ${Math.round(r.pcm.length / 2 / r.rate)} s, ${Math.round(mp3.length / 1024)} KB`);
          } catch (e) {
            await db.update('practice_sections', { ai_status: 'done', ai_error: 'Audio not made (browser voice is used): ' + String(e.message).slice(0, 300) }, 'id=?', [s.id]);
            await log(job, `  ! audio failed — the browser voice will read the script (${e.message})`);
          }
        }
      } else if (s.ai_status === 'audio') await db.query("UPDATE practice_sections SET ai_status='done' WHERE id=?", [s.id]);
      done++;
    } catch (e) {
      failed++;
      await db.query("UPDATE practice_sections SET ai_status='failed', ai_error=? WHERE id=?", [String(e.message).slice(0, 490), s.id]);
      await log(job, `  ✗ ${s.title}: ${e.message}`);
      if (/API key|401|403|PERMISSION|API_KEY/i.test(e.message)) throw e; // no point continuing
    }
    await db.query('UPDATE ai_jobs SET done_steps=done_steps+1 WHERE id=?', [job.id]);
  }
  if (failed) throw new Error(`${failed} part(s) could not be made — press Retry`);
  if (!job.section_id) await notify.staffAlert('exams.manage', { title: 'AI practice test ready ✨', body: exam.title, url: '/admin/practice/' + exam.id }).catch(() => {});
  void all;
}

// ---------------- pictures ----------------
function styleFor(level, S) {
  if (S.ai_image_style) return S.ai_image_style;
  if (level && level.group === 'Young Learners') return 'Simple, friendly, colourful flat cartoon illustration for a children\'s English exam: clear black outlines, plain white background, bright colours, no text, letters or numbers anywhere.';
  return 'Clean, clear illustration for an English exam paper: simple realistic style, neutral background, easy to recognise, no text, letters or numbers anywhere.';
}
async function saveImage(img, tag) {
  const name = `ai-img-${tag}-${crypto.randomBytes(4).toString('hex')}.${img.ext}`;
  return storage.save('practice', name, img.buf, config);
}
/** Draw one picture from a description. what: 'section' | 'question' | 'option' */
async function drawPicture(description, { level, what = 'question' } = {}) {
  const S = await settings.all();
  const lvl = typeof level === 'string' ? F.byKey(level) : level;
  const prompt = `${styleFor(lvl, S)}\n\nDraw: ${description}`;
  const img = await gemini.image(prompt, { aspect: what === 'option' ? '1:1' : what === 'section' && /comic|panel/i.test(description) ? '16:9' : '4:3' });
  return saveImage(img, what);
}
/** Make every picture a part needs (section picture, question pictures, option pictures) */
async function sectionImages(sectionId, { job, level, onlyMissing = true } = {}) {
  const s = await db.one('SELECT * FROM practice_sections WHERE id=?', [sectionId]);
  if (!s) return 0;
  const ex = await db.one('SELECT ai_level FROM practice_exams WHERE id=?', [s.exam_id]);
  const lvl = level || F.byKey(ex && ex.ai_level);
  let n = 0;
  const say = (t) => job ? log(job, t).catch(() => {}) : null;
  if (s.image_prompt && (!onlyMissing || !s.image)) {
    await say(`  drawing the picture for ${s.title}…`);
    try { const url = await drawPicture(s.image_prompt, { level: lvl, what: 'section' }); await db.update('practice_sections', { image: url }, 'id=?', [s.id]); n++; }
    catch (e) { await say('  ! picture failed: ' + e.message); }
  }
  const qs = await db.query('SELECT * FROM practice_questions WHERE section_id=? ORDER BY sort, id', [s.id]);
  for (const q of qs) {
    if (q.image_prompt && (!onlyMissing || !q.image)) {
      try { const url = await drawPicture(q.image_prompt, { level: lvl, what: 'question' }); await db.update('practice_questions', { image: url }, 'id=?', [q.id]); n++; await say(`  ✓ picture for a question`); }
      catch (e) { await say('  ! question picture failed: ' + e.message); }
    }
    let ops = []; try { ops = JSON.parse(q.option_prompts || '[]'); } catch {}
    if (ops.length) {
      let cur = []; try { cur = JSON.parse(q.option_images || '[]'); } catch {}
      for (let k = 0; k < ops.length; k++) {
        if (onlyMissing && cur[k]) continue;
        try { cur[k] = await drawPicture(ops[k], { level: lvl, what: 'option' }); n++; } catch (e) { await say('  ! option picture failed: ' + e.message); }
      }
      await db.update('practice_questions', { option_images: JSON.stringify(cur) }, 'id=?', [q.id]);
      await say(`  ✓ ${ops.length} picture options`);
    }
  }
  return n;
}
async function runImages(job) {
  const secs = job.section_id ? await db.query('SELECT id FROM practice_sections WHERE id=?', [job.section_id]) : await db.query('SELECT id FROM practice_sections WHERE exam_id=? ORDER BY sort, id', [job.exam_id]);
  await db.query('UPDATE ai_jobs SET total=? WHERE id=?', [secs.length, job.id]);
  let made = 0;
  for (const s of secs) { made += await sectionImages(s.id, { job, onlyMissing: true }); await db.query('UPDATE ai_jobs SET done_steps=done_steps+1 WHERE id=?', [job.id]); }
  await log(job, `Done — ${made} picture(s) made`);
}
/** How many pictures are still missing in a test (to show before creating them) */
async function missingPictures(examId) {
  const secs = await db.query('SELECT image, image_prompt FROM practice_sections WHERE exam_id=?', [examId]);
  const qs = await db.query('SELECT image, image_prompt, option_images, option_prompts FROM practice_questions WHERE exam_id=?', [examId]);
  let n = secs.filter(s => s.image_prompt && !s.image).length + qs.filter(q => q.image_prompt && !q.image).length;
  for (const q of qs) { let p = [], c = []; try { p = JSON.parse(q.option_prompts || '[]'); c = JSON.parse(q.option_images || '[]'); } catch {} n += p.filter((x, k) => !c[k]).length; }
  return n;
}

// ---------------- writing marking ----------------
function criteriaFor(levelKey) {
  if (/^ielts/.test(levelKey || '')) return { scale: 9, names: ['Task Achievement / Response', 'Coherence and Cohesion', 'Lexical Resource', 'Grammatical Range and Accuracy'] };
  return { scale: 5, names: ['Content', 'Communicative Achievement', 'Organisation', 'Language'] };
}
async function markOne(exam, section, q, text) {
  const level = F.byKey(exam.ai_level) || { name: exam.category || 'Cambridge English', cefr: 'B2', key: '' };
  const c = criteriaFor(level.key);
  const o = q.opts || {};
  const prompt = [
    `You are an experienced, fair ${level.name} (CEFR ${level.cefr}) writing examiner. Mark the candidate's answer with the ${c.scale === 9 ? 'IELTS band descriptors (0–9, half bands allowed)' : 'Cambridge English writing assessment scales (each criterion 0–5)'}.`,
    `Criteria: ${c.names.join(', ')}.`,
    section.passage ? `Input text the candidate was given:\n"""${section.passage}"""` : '',
    `Task:\n"""${q.prompt || ''}"""`,
    `Required length: ${o.min_words || '?'}–${o.max_words || '?'} words. Candidate wrote ${(String(text).match(/\S+/g) || []).length} words.`,
    o.marking_notes ? `Notes for markers: ${o.marking_notes}` : '',
    `Candidate answer:\n"""${String(text).slice(0, 12000)}"""`,
    `Return ONLY JSON: {"criteria":[{"name":"…","score":<number 0-${c.scale}>,"comment":"one sentence"}],"overall":"2–3 encouraging, specific sentences in simple English","corrections":[{"original":"…","better":"…","why":"…"}]  (at most 6, the most useful)}`,
    'If the answer is empty, off-topic or not English, give low scores and say why.',
  ].filter(Boolean).join('\n\n');
  const out = await gemini.json(prompt, { temperature: 0.2, maxTokens: 8192 });
  const crit = (out.criteria || []).slice(0, 4).map((x, i) => ({ name: String(x.name || c.names[i] || 'Criterion'), score: Math.max(0, Math.min(c.scale, Number(x.score) || 0)), comment: String(x.comment || '').slice(0, 300) }));
  if (!crit.length) throw new Error('No criteria in AI marking');
  const frac = crit.reduce((a, x) => a + x.score, 0) / (crit.length * c.scale);
  const points = Math.round(q.points * frac * 2) / 2;
  const corr = (out.corrections || []).slice(0, 6).map(x => `• "${String(x.original || '').slice(0, 120)}" → "${String(x.better || '').slice(0, 120)}"${x.why ? ' (' + String(x.why).slice(0, 120) + ')' : ''}`);
  const band = c.scale === 9 ? Math.round(crit.reduce((a, x) => a + x.score, 0) / crit.length * 2) / 2 : null;
  const feedback = [String(out.overall || '').trim(), crit.map(x => `${x.name}: ${x.score}/${c.scale}${x.comment ? ' — ' + x.comment : ''}`).join('\n'), corr.length ? 'Corrections:\n' + corr.join('\n') : ''].filter(Boolean).join('\n\n');
  return { points, feedback: (band != null ? `Estimated band ${band}\n\n` : '') + feedback, ai: true };
}
async function runMark(job) {
  const a = await db.one('SELECT * FROM practice_attempts WHERE id=?', [job.attempt_id]);
  if (!a || !a.submitted_at) return;
  const e = await P.load(a.exam_id);
  const exam = await db.one('SELECT * FROM practice_exams WHERE id=?', [a.exam_id]);
  const answers = JSON.parse(a.answers || '{}'); const marks = JSON.parse(a.marks || '{}');
  const todo = e.questions.filter(q => q.qtype === 'writing' && answers[q.id] && !(marks[q.id] && marks[q.id].points != null));
  await db.query('UPDATE ai_jobs SET total=? WHERE id=?', [todo.length, job.id]);
  for (const q of todo) {
    await log(job, `Marking question ${q.no}…`);
    const sec = e.sections.find(s => s.id === q.section_id) || {};
    marks[q.id] = await markOne(exam, sec, q, answers[q.id]);
    await db.query('UPDATE ai_jobs SET done_steps=done_steps+1 WHERE id=?', [job.id]);
  }
  const g = P.grade(e, answers, marks);
  await db.update('practice_attempts', { marks: JSON.stringify(marks), score: g.score, max_score: g.max, needs_marking: g.needsMarking ? 1 : 0 }, 'id=?', [a.id]);
  if (todo.length) await notify.broadcast({ title: 'Writing marked ✔', body: `${e.title}: ${g.score} / ${g.max}. Open it to read your feedback.`, audience: 'student', target_id: a.student_id, category: 'class', link: '/portal/practice/attempt/' + a.id }).catch(() => {});
}

async function maybeMark(attemptId) {
  const S = await settings.all();
  if (S.ai_enabled !== '1' || S.ai_mark_writing !== '1' || !S.gemini_api_key) return null;
  const a = await db.one('SELECT needs_marking FROM practice_attempts WHERE id=?', [attemptId]);
  if (!a || !a.needs_marking) return null;
  return queue('mark', { attempt_id: attemptId });
}

module.exports = { drawPicture, sectionImages, missingPictures, createTests, regenerateSection, queue, pump, start, maybeMark, markOne, buildPrompt, validate, PAPER_ORDER };
