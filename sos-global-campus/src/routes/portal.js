const express = require('express');
const bcrypt = require('bcryptjs');
const QRCode = require('qrcode');
const db = require('../db');
const { requireStudent } = require('../middleware/auth');
const { uploads, url } = require('../middleware/upload');
const studentsSvc = require('../services/students');
const notify = require('../services/notify');
const payhere = require('../services/payhere');
const api = require('./api');
const { results: examResults } = require('./admin/exams');
const { currentMonth, todayLK, monthLabel, money, isValidLKMobile, normalizeMobile, youtubeId, token } = require('../helpers');

const router = express.Router();
router.use(requireStudent);
router.use((req, res, next) => { res.locals.tab = req.path.split('/')[1] || 'home'; next(); });

async function ctx(req) {
  const st = await studentsSvc.getFull(req.student.id);
  const led = await studentsSvc.ledger(st);
  return { st, led };
}

// ---- Privacy: consent gate, my data, requests ----
const legalSvc = require('../services/legal');
router.use((req, res, next) => {
  if (req.student.consent_version === legalSvc.POLICY_VERSION) return next();
  if (['/consent', '/privacy'].includes(req.path) || req.path.startsWith('/privacy/')) return next();
  res.redirect('/portal/consent');
});
router.get('/consent', (req, res) => {
  if (req.student.consent_version === legalSvc.POLICY_VERSION) return res.redirect('/portal');
  res.render('portal/consent', { title: 'Privacy & terms' });
});
router.post('/consent', async (req, res, next) => {
  try {
    if (req.body.agree !== '1') { req.flash('error', 'Please tick the box to continue'); return res.redirect('/portal/consent'); }
    await db.update('students', { consent_at: new Date(), consent_version: legalSvc.POLICY_VERSION, consent_by: 'self' }, 'id=?', [req.student.id]);
    res.redirect('/portal');
  } catch (e) { next(e); }
});
router.get('/privacy', async (req, res, next) => {
  try {
    const reqs = await db.query('SELECT * FROM data_requests WHERE student_id=? ORDER BY id DESC LIMIT 20', [req.student.id]);
    res.render('portal/privacy', { title: 'Privacy & my data', reqs });
  } catch (e) { next(e); }
});
router.get('/privacy/export', async (req, res, next) => {
  try {
    const id = req.student.id;
    const st = await db.one('SELECT * FROM students WHERE id=?', [id]);
    delete st.pin_hash; delete st.card_token;
    const out = {
      exported_at: new Date().toISOString(), note: 'Your personal data held by ' + res.locals.S.institute_name,
      profile: st,
      payments: await db.query('SELECT id, class_id, pay_type, month, amount, method, status, receipt_no, note, created_at, approved_at FROM payments WHERE student_id=? ORDER BY id', [id]),
      attendance: await db.query('SELECT class_id, att_date, mode FROM attendance WHERE student_id=? ORDER BY att_date', [id]),
      exam_marks: await db.query('SELECT exam_id, marks, absent, remark FROM exam_marks WHERE student_id=?', [id]),
      class_history: await db.query('SELECT class_id, start_month, end_month, joined FROM student_class_history WHERE student_id=?', [id]),
      assignment_submissions: await db.query('SELECT assignment_id, answer, file_path, status, marks, feedback, submitted_at FROM assignment_submissions WHERE student_id=?', [id]).catch(() => []),
      privacy_requests: await db.query('SELECT type, details, status, response, created_at, closed_at FROM data_requests WHERE student_id=?', [id]),
    };
    res.setHeader('Content-Disposition', `attachment; filename="my-data-${st.student_id}.json"`);
    res.type('application/json').send(JSON.stringify(out, null, 2));
  } catch (e) { next(e); }
});
router.post('/privacy/request', async (req, res, next) => {
  try {
    const type = ['access', 'correction', 'erasure', 'withdraw', 'objection'].includes(req.body.type) ? req.body.type : null;
    if (!type) throw new Error('Choose what you want us to do');
    const open = await db.one("SELECT id FROM data_requests WHERE student_id=? AND type=? AND status='open'", [req.student.id, type]);
    if (open) throw new Error('You already have an open request of this kind');
    await db.insert('data_requests', { student_id: req.student.id, type, details: String(req.body.details || '').trim().slice(0, 2000) || null });
    notify.staffAlert('privacy.manage', { title: 'New privacy request', body: `${req.student.student_id} · ${type}`, url: '/admin/privacy' }).catch(() => {});
    req.flash('success', 'Request received. We will reply within 21 days.');
  } catch (e) { req.flash('error', e.message); }
  res.redirect('/portal/privacy');
});

// ---- Assignments ----
const { TARGETED, nowLK: nowSL } = require('./admin/assignments');
async function myAssignment(req, id) {
  return db.one(`SELECT a.*, x.id sub_id, x.answer, x.file_path sub_file, x.file_name sub_file_name, x.status sub_status, x.marks, x.feedback, x.submitted_at, x.reviewed_at
    FROM assignments a JOIN students s ON s.id=? LEFT JOIN assignment_submissions x ON x.assignment_id=a.id AND x.student_id=s.id
    WHERE a.id=? AND a.start_at<=? AND ${TARGETED}`, [req.student.id, Number(id), nowSL()]);
}
router.get('/assignments', async (req, res, next) => {
  try {
    const rows = await db.query(`SELECT a.id, a.title, a.start_at, a.end_at, a.max_marks, x.status sub_status, x.marks
      FROM assignments a JOIN students s ON s.id=? LEFT JOIN assignment_submissions x ON x.assignment_id=a.id AND x.student_id=s.id
      WHERE a.start_at<=? AND ${TARGETED} ORDER BY a.end_at DESC LIMIT 100`, [req.student.id, nowSL()]);
    res.render('portal/assignments', { title: 'Assignments', rows, now: nowSL() });
  } catch (e) { next(e); }
});
router.get('/assignments/:id', async (req, res, next) => {
  try {
    const a = await myAssignment(req, req.params.id); if (!a) return res.redirect('/portal/assignments');
    res.render('portal/assignment', { title: a.title, a, now: nowSL() });
  } catch (e) { next(e); }
});
router.post('/assignments/:id', uploads.doc.single('file'), async (req, res) => {
  const id = Number(req.params.id);
  try {
    const a = await myAssignment(req, id); if (!a) throw new Error('Assignment not found');
    if (a.end_at < nowSL()) throw new Error('This assignment is closed');
    if (a.sub_status === 'reviewed') throw new Error('Already marked by your teacher');
    const answer = String(req.body.answer || '').trim().slice(0, 5000) || null;
    if (!answer && !req.file && !a.sub_file) throw new Error('Add your answer or upload a file');
    const data = { answer, status: 'submitted', submitted_at: nowSL() };
    if (req.file) { data.file_path = url('docs', req.file); data.file_name = String(req.file.originalname || 'file').slice(0, 200); }
    if (a.sub_id) await db.update('assignment_submissions', data, 'id=?', [a.sub_id]);
    else await db.insert('assignment_submissions', { ...data, assignment_id: id, student_id: req.student.id });
    notify.staffAlert('assignments.manage', { title: 'Assignment submitted', body: `${req.student.name || req.student.student_id} · ${a.title}`, url: '/admin/assignments/' + id }).catch(() => {});
    req.flash('success', 'Submitted. Your teacher will review it.');
  } catch (e) { req.flash('error', e.message); }
  res.redirect('/portal/assignments/' + id);
});

router.get('/', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    const f = await api.feed(req, 8);
    const banners = f.rows.filter(n => n.image).slice(0, 5);
    const cur = currentMonth();
    const curItem = led.items.find(i => i.month === cur && !i.past);
    const [att] = await db.query('SELECT COUNT(*) n FROM attendance WHERE student_id=? AND month=?', [st.id, cur]);
    const sessions = st.class_id ? await db.query('SELECT * FROM class_sessions WHERE class_id=? AND month=? AND (session_at IS NULL OR session_at >= DATE_SUB(NOW(), INTERVAL 3 HOUR)) ORDER BY session_at LIMIT 3', [st.class_id, cur]) : [];
    const latestExam = await db.one(`SELECT e.id, e.name, e.max_marks, e.exam_date, m.marks, m.absent FROM exam_marks m JOIN exams e ON e.id=m.exam_id
      WHERE m.student_id=? AND e.published=1 ORDER BY e.exam_date DESC, e.id DESC LIMIT 1`, [st.id]);
    const pt = await require('../services/practice').forStudent(st, led, new Date(Date.now() + 5.5 * 3600e3).toISOString().slice(0, 19).replace('T', ' ')).catch(() => []);
    const practiceNew = pt.filter(e => e.el.ok && (e.open || !e.done.length));
    res.render('portal/home', { title: 'Home', st, led, latestExam, practiceNew, notes: f.rows, unread: f.unread, banners, curItem, attCount: att.n, sessions, cur, qr: await QRCode.toDataURL(st.student_id, { margin: 1, width: 220 }) });
  } catch (e) { next(e); }
});

router.get('/welcome', async (req, res, next) => {
  try {
    const st = await studentsSvc.getFull(req.student.id);
    res.render('portal/welcome', { title: 'Welcome', st, qr: await QRCode.toDataURL(st.student_id, { margin: 1, width: 300 }) });
  } catch (e) { next(e); }
});

router.get('/card', async (req, res) => res.redirect('/card/' + req.student.card_token));

// ---------- Class ----------
router.get('/class', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    if (!st.class_id) {
      const classes = st.class_type === 'physical'
        ? await db.query("SELECT * FROM classes WHERE active=1 AND class_type='physical' AND branch_id=? ORDER BY name", [st.branch_id])
        : await db.query("SELECT * FROM classes WHERE active=1 AND class_type='online' ORDER BY name");
      return res.render('portal/select-class', { title: 'Choose your class', st, classes });
    }
    const months = led.items.filter(i => i.type === 'monthly' && !i.past).slice().reverse();
    res.render('portal/class', { title: st.class_name, st, led, months });
  } catch (e) { next(e); }
});

router.post('/class/select', async (req, res, next) => {
  try {
    const st = req.student;
    if (st.class_id) return res.redirect('/portal/class');
    const c = await db.one('SELECT * FROM classes WHERE id=? AND active=1', [req.body.class_id]);
    if (!c || c.class_type !== st.class_type || (c.class_type === 'physical' && c.branch_id !== st.branch_id)) { req.flash('error', 'Please choose a valid class'); return res.redirect('/portal/class'); }
    await db.update('students', { class_id: c.id, class_start: currentMonth(), class_joined: todayLK(), admission_exempt_class: null, course_exempt_class: null }, 'id=?', [st.id]);
    req.flash('success', `You joined ${c.name}. Pay your fee to unlock the class.`);
    res.redirect('/portal/payments');
  } catch (e) { next(e); }
});

router.get('/class/:ym', async (req, res, next) => {
  try {
    const ym = req.params.ym;
    if (!/^\d{4}-\d{2}$/.test(ym)) return res.redirect('/portal/class');
    const { st, led } = await ctx(req);
    if (!st.class_id) return res.redirect('/portal/class');
    const item = led.items.find(i => i.month === ym && !i.past);
    const unlocked = !!item && led.access.has(ym);
    const cm = await db.one('SELECT * FROM class_months WHERE class_id=? AND month=?', [st.class_id, ym]);
    const sessions = await db.query('SELECT * FROM class_sessions WHERE class_id=? AND month=? ORDER BY session_at IS NULL, session_at', [st.class_id, ym]);
    const mats = await db.query('SELECT * FROM class_materials WHERE class_id=? AND month=? ORDER BY id DESC', [st.class_id, ym]);
    const att = await db.query('SELECT att_date FROM attendance WHERE student_id=? AND class_id=? AND month=?', [st.id, st.class_id, ym]);
    res.render('portal/month', { title: monthLabel(ym), st, ym, unlocked, item, cm, sessions, docs: mats.filter(m => m.kind === 'document'), recs: mats.filter(m => m.kind === 'recording'), att, payable: led.payable });
  } catch (e) { next(e); }
});

async function markOnline(st, sessionId, ym) {
  await db.query('INSERT IGNORE INTO attendance (student_id, class_id, session_id, att_date, month, mode) VALUES (?,?,?,?,?,?)',
    [st.id, st.class_id, sessionId || null, todayLK(), ym, 'online']);
}

// Join Zoom -> auto attendance
router.get('/join/:kind/:id', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    let link, ym, sid = null;
    if (req.params.kind === 'session') {
      const s = await db.one('SELECT * FROM class_sessions WHERE id=? AND class_id=?', [req.params.id, st.class_id]);
      if (!s) return res.redirect('/portal/class');
      link = s.zoom_link; ym = s.month; sid = s.id;
    } else {
      const cm = await db.one('SELECT * FROM class_months WHERE id=? AND class_id=?', [req.params.id, st.class_id]);
      if (!cm) return res.redirect('/portal/class');
      link = cm.zoom_link; ym = cm.month;
    }
    if (!led.access.has(ym)) { req.flash('error', `Please pay the ${monthLabel(ym)} fee to join this class.`); return res.redirect('/portal/payments'); }
    if (!link) { req.flash('error', 'The Zoom link is not available yet.'); return res.redirect('/portal/class/' + ym); }
    await markOnline(st, sid, ym);
    res.redirect(link);
  } catch (e) { next(e); }
});

router.get('/material/:id', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    const m = await db.one('SELECT * FROM class_materials WHERE id=? AND class_id=?', [req.params.id, st.class_id]);
    if (!m) return res.redirect('/portal/class');
    if (!led.access.has(m.month)) { req.flash('error', 'Pay the fee for ' + monthLabel(m.month) + ' to unlock this.'); return res.redirect('/portal/payments'); }
    const yt = youtubeId(m.url);
    if (m.kind === 'recording' && yt) return res.render('portal/player', { title: m.title, m, yt, st });
    res.redirect(m.file_path || m.url);
  } catch (e) { next(e); }
});

// ---------- Payments ----------
router.get('/payments', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    const history = await db.query(`SELECT p.*, c.name AS class_name FROM payments p JOIN classes c ON c.id=p.class_id WHERE p.student_id=? AND NOT (p.method='online' AND p.status<>'approved') ORDER BY p.id DESC LIMIT 60`, [st.id]);
    if (req.query.paid) res.locals.flash = { type: 'success', msg: 'Thank you! Your online payment is being confirmed. You will get a notification shortly.' };
    res.render('portal/payments', { title: 'Payments', st, led, history });
  } catch (e) { next(e); }
});

async function payableItem(req) {
  const { st, led } = await ctx(req);
  if (!led.payable) throw new Error('You have no payments due right now.');
  if (req.body.key && req.body.key !== led.payable.key) throw new Error('Please pay your oldest due first: ' + led.payable.label);
  return { st, led, item: led.payable };
}

router.post('/pay/slip', uploads.slip.single('slip'), async (req, res, next) => {
  try {
    const { st, led, item } = await payableItem(req);
    if (!req.file) throw new Error('Please attach a clear photo or PDF of the bank slip.');
    const id = await db.insert('payments', {
      student_id: st.id, class_id: item.classId, pay_type: item.type, month: item.month, amount: item.amount, method: 'slip',
      slip_path: url('slips', req.file), status: 'pending', note: (req.body.note || '').slice(0, 250) || null, created_by: null,
    });
    notify.staffAlert('payments.approve', { title: 'New payment slip', body: `${st.student_id} · ${item.label} · LKR ${money(item.amount)}`, url: '/admin/payments?status=pending' }, st.branch_id).catch(() => {});
    req.flash('success', 'Slip uploaded! We will notify you once it is approved.');
    res.redirect('/portal/payments');
  } catch (e) { req.flash('error', e.message); res.redirect('/portal/payments'); }
});

router.post('/pay/online', async (req, res, next) => {
  try {
    const S = res.locals.S;
    if (S.payhere_enabled !== '1') throw new Error('Online payments are not enabled yet.');
    const { st, item } = await payableItem(req);
    const orderRef = 'SOS' + Date.now().toString(36).toUpperCase() + token(2).toUpperCase();
    await db.insert('payments', { student_id: st.id, class_id: item.classId, pay_type: item.type, month: item.month, amount: item.amount, method: 'online', status: 'pending', order_ref: orderRef });
    const co = await payhere.checkout({ orderId: orderRef, amount: item.amount, items: `${item.past ? '' : st.class_name + ' - '}${item.label}`, student: st, baseUrl: notify.baseUrl(S) });
    res.render('portal/redirect-pay', { title: 'Redirecting…', co, layout: false });
  } catch (e) { req.flash('error', e.message); res.redirect('/portal/payments'); }
});

// ---------- Exam results ----------
router.get('/exams', async (req, res, next) => {
  try {
    const st = req.student;
    const exams = await db.query(`SELECT e.*, c.name class_name, m.marks, m.absent, m.remark FROM exams e JOIN classes c ON c.id=e.class_id
      LEFT JOIN exam_marks m ON m.exam_id=e.id AND m.student_id=?
      WHERE e.published=1 AND (m.student_id IS NOT NULL OR e.class_id=?) ORDER BY e.exam_date IS NULL, e.exam_date DESC, e.id DESC LIMIT 60`, [st.id, st.class_id || 0]);
    if (exams.length) {
      const all = await db.query(`SELECT exam_id, student_id, marks, absent, remark FROM exam_marks WHERE exam_id IN (${exams.map(() => '?').join(',')})`, exams.map(e => e.id));
      for (const e of exams) {
        const rows = all.filter(r => r.exam_id === e.id).map(r => ({ ...r, marks: r.marks == null ? null : Number(r.marks), absent: !!r.absent }));
        e.stats = examResults(e, rows);
        const me = rows.find(r => r.student_id === st.id);
        e.me = me || null;
      }
    }
    res.render('portal/exams', { title: 'Exam results', exams });
  } catch (e) { next(e); }
});

// ---------- Practice tests ----------
const P = require('../services/practice');
const nowLK = () => new Date(Date.now() + 5.5 * 3600e3).toISOString().slice(0, 19).replace('T', ' ');
const lkMs = (v) => v ? Date.parse(String(v).replace(' ', 'T') + '+05:30') : null;
const toLK = (ms) => new Date(ms + 5.5 * 3600e3).toISOString().slice(0, 19).replace('T', ' ');

async function finalize(a, answers) {
  const e = await P.load(a.exam_id);
  const g = P.grade(e, answers || {}, JSON.parse(a.marks || '{}'));
  await db.query('UPDATE practice_attempts SET answers=?, submitted_at=NOW(), score=?, max_score=?, needs_marking=? WHERE id=? AND submitted_at IS NULL',
    [JSON.stringify(answers || {}), g.score, g.max, g.needsMarking ? 1 : 0, a.id]);
  if (g.needsMarking) {
    const job = await require('../services/aigen').maybeMark(a.id).catch(() => null);
    if (!job) notify.staffAlert('exams.manage', { title: 'Practice test to mark', body: e.title, url: '/admin/practice/attempts/' + a.id }).catch(() => {});
  }
}
function cleanAnswers(e, raw) {
  const out = {}; const src = raw && typeof raw === 'object' ? raw : {};
  for (const q of e.questions) { const v = src[q.id]; if (v != null && String(v).trim() !== '') out[q.id] = String(v).slice(0, q.qtype === 'writing' ? 20000 : 300); }
  return out;
}
async function myAttempt(req) {
  const a = await db.one('SELECT * FROM practice_attempts WHERE id=? AND student_id=?', [req.params.aid, req.student.id]);
  return a;
}

router.get('/practice', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    const exams = await P.forStudent(st, led, nowLK());
    res.render('portal/practice', { title: 'Practice tests', exams, now: nowLK() });
  } catch (e) { next(e); }
});

router.post('/practice/:id/start', async (req, res, next) => {
  try {
    const { st, led } = await ctx(req);
    const e = await P.load(req.params.id, { withKey: false });
    if (!e) throw new Error('Test not found');
    const open = await db.one('SELECT id FROM practice_attempts WHERE exam_id=? AND student_id=? AND submitted_at IS NULL', [e.id, st.id]);
    if (open) return res.redirect('/portal/practice/attempt/' + open.id);
    const el = P.eligible(e, st, led, nowLK());
    if (!el.ok) throw new Error(el.hidden ? 'This test is not for your class.' : el.why);
    if (!e.questions.length) throw new Error('This test has no questions yet.');
    const [{ n }] = await db.query('SELECT COUNT(*) n FROM practice_attempts WHERE exam_id=? AND student_id=?', [e.id, st.id]);
    if (e.max_attempts && n >= e.max_attempts) throw new Error('You have used all your attempts for this test.');
    let deadline = e.time_limit ? Date.now() + e.time_limit * 60000 : null;
    const close = lkMs(e.closes_at); if (close && (!deadline || close < deadline)) deadline = close;
    const id = await db.insert('practice_attempts', { exam_id: e.id, student_id: st.id, deadline: deadline ? toLK(deadline) : null, answers: '{}', max_score: e.maxScore });
    res.redirect('/portal/practice/attempt/' + id);
  } catch (e) { req.flash('error', e.message); res.redirect('/portal/practice'); }
});

router.get('/practice/attempt/:aid', async (req, res, next) => {
  try {
    let a = await myAttempt(req);
    if (!a) return res.redirect('/portal/practice');
    if (!a.submitted_at && a.deadline && lkMs(a.deadline) + 30000 < Date.now()) { await finalize(a, JSON.parse(a.answers || '{}')); a = await myAttempt(req); }
    if (!a.submitted_at) {
      const e = await P.load(a.exam_id, { withKey: false });
      return res.render('practice/take', { title: e.title, e, attempt: a, answers: JSON.parse(a.answers || '{}'), preview: false, deadline: lkMs(a.deadline) });
    }
    const e = await P.load(a.exam_id);
    a.answers = JSON.parse(a.answers || '{}'); a.marks = JSON.parse(a.marks || '{}');
    const g = P.grade(e, a.answers, a.marks);
    const showKey = P.canSeeAnswers(e, nowLK());
    const [{ n: used }] = await db.query('SELECT COUNT(*) n FROM practice_attempts WHERE exam_id=? AND student_id=?', [e.id, req.student.id]);
    res.render('portal/practice-result', { title: 'Result · ' + e.title, e, a, g, showKey, P, canRetry: (!e.max_attempts || used < e.max_attempts) && P.eligible(e, req.student, (await ctx(req)).led, nowLK()).ok });
  } catch (e) { next(e); }
});

router.post('/practice/attempt/:aid/save', async (req, res) => {
  try {
    const a = await myAttempt(req);
    if (!a) return res.json({ ok: false, error: 'Not found' });
    if (a.submitted_at) return res.json({ ok: false, closed: true, redirect: '/portal/practice/attempt/' + a.id });
    const e = await P.load(a.exam_id, { withKey: false });
    const ans = cleanAnswers(e, (req.body || {}).answers);
    if (a.deadline && lkMs(a.deadline) + 60000 < Date.now()) { await finalize(a, JSON.parse(a.answers || '{}')); return res.json({ ok: false, closed: true, redirect: '/portal/practice/attempt/' + a.id }); }
    await db.query('UPDATE practice_attempts SET answers=? WHERE id=? AND submitted_at IS NULL', [JSON.stringify(ans), a.id]);
    res.json({ ok: true });
  } catch (e) { res.json({ ok: false, error: e.message }); }
});

router.post('/practice/attempt/:aid/submit', async (req, res, next) => {
  try {
    const a = await myAttempt(req);
    if (!a) return res.redirect('/portal/practice');
    if (!a.submitted_at) {
      const e = await P.load(a.exam_id, { withKey: false });
      let posted = null; try { posted = JSON.parse(req.body.answers || 'null'); } catch {}
      // answers sent after the time is over (plus 2 minutes for slow connections) are not accepted; the last autosave counts
      const late = a.deadline && lkMs(a.deadline) + 120000 < Date.now();
      await finalize(a, posted && !late ? cleanAnswers(e, posted) : JSON.parse(a.answers || '{}'));
      req.flash('success', req.body.auto ? 'Time is up — your test was submitted.' : 'Test submitted!');
    }
    res.redirect('/portal/practice/attempt/' + a.id);
  } catch (e) { next(e); }
});

// ---------- Notifications ----------
router.get('/notifications', async (req, res, next) => {
  try {
    const f = await api.feed(req, 60);
    res.render('portal/notifications', { title: 'Notifications', items: f.rows, focus: Number(req.query.id) || 0 });
  } catch (e) { next(e); }
});

router.get('/attendance', async (req, res, next) => {
  try {
    const rows = await db.query('SELECT a.*, c.name AS class_name FROM attendance a JOIN classes c ON c.id=a.class_id WHERE a.student_id=? ORDER BY a.att_date DESC LIMIT 120', [req.student.id]);
    res.render('portal/attendance', { title: 'Attendance', rows });
  } catch (e) { next(e); }
});

// ---------- Profile ----------
router.get('/profile', async (req, res, next) => {
  try { res.render('portal/profile', { title: 'My profile', st: await studentsSvc.getFull(req.student.id) }); } catch (e) { next(e); }
});

router.post('/profile', uploads.photo.single('photo'), async (req, res, next) => {
  try {
    const st = req.student; const b = req.body; const upd = {};
    if (b.email !== undefined) upd.email = b.email.trim() || null;
    if (b.whatsapp) { if (!isValidLKMobile(b.whatsapp)) throw new Error('Invalid WhatsApp number'); upd.whatsapp = normalizeMobile(b.whatsapp); }
    if (req.file) upd.photo = url('students', req.file);
    if (b.new_pin) {
      if (!(await bcrypt.compare(b.cur_pin || '', st.pin_hash))) throw new Error('Current PIN is incorrect');
      if (!/^\d{6}$/.test(b.new_pin) || b.new_pin !== b.new_pin2) throw new Error('New PIN must be 6 digits and match');
      upd.pin_hash = await bcrypt.hash(b.new_pin, 10);
    }
    if (Object.keys(upd).length) await db.update('students', upd, 'id=?', [st.id]);
    req.flash('success', 'Profile updated');
    res.redirect('/portal/profile');
  } catch (e) { req.flash('error', e.message); res.redirect('/portal/profile'); }
});

module.exports = router;
