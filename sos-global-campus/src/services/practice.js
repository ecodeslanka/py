/**
 * Online practice tests (Cambridge / IELTS style).
 * Question types:
 *   mcq     – choose one option              options: ["..",".."]   answer: index
 *   tf      – True / False / Not given         options: 3 labels      answer: index
 *   gap     – type the word(s)                 answer: ["accepted", "also ok"]
 *   match   – pick from the part's shared list (e.g. headings A–H)     answer: index in list
 *   writing – free text, marked by a teacher   options: { min_words }
 */
const db = require('../db');

const TYPES = { mcq: 'Multiple choice', tf: 'True / False / Not given', gap: 'Fill the gap (typed)', match: 'Matching (shared list)', writing: 'Writing (teacher marks)' };
const TF_STYLES = { tf: ['True', 'False', 'Not given'], yn: ['Yes', 'No', 'Not given'], tf2: ['True', 'False'], yn2: ['Yes', 'No'] };

function j(v, d) { if (v == null || v === '') return d; try { return JSON.parse(v); } catch { return d; } }
function norm(s) {
  return String(s == null ? '' : s).toLowerCase().replace(/[‘’‛`´]/g, "'").replace(/[“”]/g, '"')
    .replace(/\s+/g, ' ').trim().replace(/^["']+|["'.,;:!?]+$/g, '').trim();
}
const letter = (i) => String.fromCharCode(65 + i);
const lines = (t) => String(t || '').split(/\r?\n/).map(x => x.trim()).filter(Boolean);

function prepQuestion(q, section) {
  q.opts = j(q.options, q.qtype === 'writing' ? {} : []);
  q.ans = j(q.answer, q.qtype === 'gap' ? [] : null);
  q.points = Number(q.points) || 0;
  if (q.qtype === 'match') q.choices = lines(section && section.options);
  else if (q.qtype === 'mcq' || q.qtype === 'tf') q.choices = Array.isArray(q.opts) ? q.opts : [];
  else q.choices = [];
  q.optImgs = j(q.option_images, []); q.optPrompts = j(q.option_prompts, []);
  q.hasOptPics = (q.qtype === 'mcq' || q.qtype === 'tf') && q.choices.length > 0 && q.choices.every((c, i) => q.optImgs[i]);
  return q;
}

/** Correct answer as text (for review screens) */
function answerText(q) {
  if (q.qtype === 'gap') return (q.ans || []).join(' / ');
  if (q.qtype === 'writing') return '';
  if (q.ans == null || !q.choices[q.ans]) return '';
  return (q.qtype === 'match' ? letter(q.ans) + ' — ' : '') + q.choices[q.ans];
}
function givenText(q, v) {
  if (v == null || v === '') return '';
  if (q.qtype === 'gap' || q.qtype === 'writing') return String(v);
  const i = Number(v);
  return q.choices[i] != null ? (q.qtype === 'match' ? letter(i) + ' — ' : '') + q.choices[i] : '';
}

async function load(examId, { withKey = true } = {}) {
  const exam = await db.one('SELECT * FROM practice_exams WHERE id=?', [examId]);
  if (!exam) return null;
  exam.sections = await db.query('SELECT * FROM practice_sections WHERE exam_id=? ORDER BY sort, id', [exam.id]);
  const qs = await db.query('SELECT * FROM practice_questions WHERE exam_id=? ORDER BY sort, id', [exam.id]);
  let n = 0; exam.questions = []; exam.maxScore = 0;
  for (const s of exam.sections) {
    s.choices = lines(s.options);
    s.questions = qs.filter(q => q.section_id === s.id).map(q => prepQuestion(q, s));
    for (const q of s.questions) { q.no = ++n; exam.questions.push(q); exam.maxScore += q.points; if (!withKey) { delete q.ans; delete q.answer; delete q.explanation; delete q.optPrompts; delete q.option_prompts; } }
  }
  exam.classIds = (await db.query('SELECT class_id FROM practice_exam_classes WHERE exam_id=?', [exam.id])).map(r => r.class_id);
  return exam;
}

/** Mark answers. marks = { qid: { points, feedback } } set by a teacher (writing / overrides) */
function grade(exam, answers = {}, marks = {}) {
  let score = 0, needsMarking = false; const per = {};
  for (const q of exam.questions) {
    const v = answers[q.id];
    const has = v != null && String(v).trim() !== '';
    let correct = null, pts = 0;
    if (q.qtype === 'writing') {
      if (marks[q.id] && marks[q.id].points != null) pts = Math.min(q.points, Math.max(0, Number(marks[q.id].points) || 0));
      else if (has) needsMarking = true;
    } else if (q.qtype === 'gap') {
      correct = has && (q.ans || []).some(a => norm(a) === norm(v));
      pts = correct ? q.points : 0;
    } else {
      correct = has && q.ans != null && Number(v) === Number(q.ans);
      pts = correct ? q.points : 0;
    }
    if (marks[q.id] && marks[q.id].points != null && q.qtype !== 'writing') pts = Math.min(q.points, Math.max(0, Number(marks[q.id].points) || 0));
    score += pts;
    per[q.id] = { correct, points: pts, max: q.points, answered: has, marked: !!(marks[q.id] && marks[q.id].points != null), feedback: marks[q.id] && marks[q.id].feedback || '' };
  }
  return { score: Math.round(score * 100) / 100, max: exam.maxScore, needsMarking, per };
}

/** Is the test open for this student right now? (does not check attempts) */
function eligible(exam, student, led, now) {
  if (!exam.published) return { ok: false, why: 'Not published' };
  if (exam.opens_at && String(exam.opens_at) > now) return { ok: false, why: 'Opens ' + String(exam.opens_at).slice(0, 16), soon: true };
  if (exam.closes_at && String(exam.closes_at) < now) return { ok: false, why: 'Closed', closed: true };
  if (exam.audience === 'online' && student.class_type !== 'online') return { ok: false, hidden: true };
  if (exam.audience === 'physical' && student.class_type !== 'physical') return { ok: false, hidden: true };
  if (exam.audience === 'classes' && !(student.class_id && exam.classIds.includes(student.class_id))) return { ok: false, hidden: true };
  if (exam.require_paid && !(led && led.access && led.access.has(now.slice(0, 7)))) return { ok: false, why: 'Pay this month\'s class fee to unlock', locked: true };
  return { ok: true };
}

/** Exams this student can see (with eligibility + attempts) */
async function forStudent(student, led, now) {
  const rows = await db.query(`SELECT e.* FROM practice_exams e WHERE e.published=1 AND (e.audience IN ('all', ?) OR EXISTS (SELECT 1 FROM practice_exam_classes x WHERE x.exam_id=e.id AND x.class_id=?)
      OR EXISTS (SELECT 1 FROM practice_attempts a WHERE a.exam_id=e.id AND a.student_id=?)) ORDER BY COALESCE(e.opens_at, e.created_at) DESC, e.id DESC`, [student.class_type, student.class_id || 0, student.id]);
  const out = [];
  for (const e of rows) {
    e.classIds = (await db.query('SELECT class_id FROM practice_exam_classes WHERE exam_id=?', [e.id])).map(r => r.class_id);
    e.el = eligible(e, student, led, now);
    e.attempts = await db.query('SELECT id, started_at, submitted_at, score, max_score, needs_marking, deadline FROM practice_attempts WHERE exam_id=? AND student_id=? ORDER BY id DESC', [e.id, student.id]);
    if (e.el.hidden && !e.attempts.length) continue;
    e.qcount = (await db.one('SELECT COUNT(*) n FROM practice_questions WHERE exam_id=?', [e.id])).n;
    e.done = e.attempts.filter(a => a.submitted_at);
    e.open = e.attempts.find(a => !a.submitted_at) || null;
    e.left = e.max_attempts ? Math.max(0, e.max_attempts - e.done.length) : null;
    e.best = e.done.reduce((b, a) => (a.max_score > 0 && (!b || a.score / a.max_score > b.score / b.max_score) ? a : b), null);
    out.push(e);
  }
  return out;
}

function canSeeAnswers(exam, now) {
  if (exam.show_answers === 'never') return false;
  if (exam.show_answers === 'after_close') return !!(exam.closes_at && String(exam.closes_at) < now);
  return true;
}

/** Parse the quick "paste questions" format into question rows */
function parseBulk(text) {
  const blocks = String(text || '').replace(/\r/g, '').split(/\n\s*\n/).map(b => b.trim()).filter(Boolean);
  const out = [];
  for (const b of blocks) {
    const ls = b.split('\n').map(x => x.trim()).filter(Boolean);
    const q = { qtype: 'mcq', prompt: '', options: [], answer: null, points: 1, explanation: null };
    const promptLines = [];
    for (const l of ls) {
      let m;
      if ((m = /^(\*)?\s*\(?([a-hA-H])[).]\s+(.+)$/.exec(l)) && promptLines.length) { if (m[1]) q.answer = q.options.length; q.options.push(m[3].trim()); continue; }
      if ((m = /^(\*)?\s*[-•]\s+(.+)$/.exec(l)) && promptLines.length) { if (m[1]) q.answer = q.options.length; q.options.push(m[2].trim()); continue; }
      if ((m = /^answers?\s*[:=]\s*(.+)$/i.exec(l))) { q.qtype = 'gap'; q.answer = m[1].split('|').map(x => x.trim()).filter(Boolean); continue; }
      if ((m = /^(?:tf|t\/f|true\/false)\s*[:=]\s*(.+)$/i.exec(l))) { q.qtype = 'tf'; q.options = TF_STYLES.tf; const v = m[1].trim().toLowerCase(); q.answer = v.startsWith('t') ? 0 : v.startsWith('f') ? 1 : 2; continue; }
      if ((m = /^(?:yn|y\/n|yes\/no)\s*[:=]\s*(.+)$/i.exec(l))) { q.qtype = 'tf'; q.options = TF_STYLES.yn; const v = m[1].trim().toLowerCase(); q.answer = v.startsWith('y') ? 0 : v.startsWith('n') && !v.startsWith('not') ? 1 : 2; continue; }
      if ((m = /^match\s*[:=]\s*([a-z])\b/i.exec(l))) { q.qtype = 'match'; q.answer = m[1].toUpperCase().charCodeAt(0) - 65; continue; }
      if (promptLines.length && (m = /^writing\b\s*(?:[:=]\s*(\d+))?/i.exec(l))) { q.qtype = 'writing'; q.options = { min_words: Number(m[1]) || 0 }; continue; }
      if ((m = /^points?\s*[:=]\s*([\d.]+)/i.exec(l))) { q.points = Number(m[1]) || 1; continue; }
      if ((m = /^(?:explanation|why|note)\s*[:=]\s*(.+)$/i.exec(l))) { q.explanation = m[1]; continue; }
      promptLines.push(l);
    }
    q.prompt = promptLines.join('\n').replace(/^\s*(?:q\s*)?\d{1,3}[.)]\s+/i, '');
    if (q.qtype === 'writing' && q.points === 1) q.points = 10;
    if (q.qtype === 'mcq' && q.options.length < 2) throw new Error(`Question "${q.prompt.slice(0, 40)}" needs at least 2 options (a) b) ...) or an "answer:" line`);
    if (q.qtype === 'mcq' && q.answer == null) throw new Error(`Mark the correct option with * in "${q.prompt.slice(0, 40)}"`);
    out.push(q);
  }
  return out;
}

module.exports = { TYPES, TF_STYLES, load, grade, eligible, forStudent, canSeeAnswers, parseBulk, answerText, givenText, letter, norm, lines, prepQuestion };
