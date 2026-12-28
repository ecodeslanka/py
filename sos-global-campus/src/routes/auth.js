const express = require('express');
const bcrypt = require('bcryptjs');
const db = require('../db');
const settings = require('../services/settings');
const studentsSvc = require('../services/students');
const notify = require('../services/notify');
const sms = require('../services/sms');
const { normalizeMobile, isValidLKMobile, currentMonth, todayLK, fill } = require('../helpers');

const router = express.Router();

// simple in-memory rate limit for login/otp
const hits = new Map();
function limited(key, max = 10, winMs = 10 * 60 * 1000) {
  const now = Date.now();
  const arr = (hits.get(key) || []).filter(t => now - t < winMs);
  arr.push(now); hits.set(key, arr);
  return arr.length > max;
}

router.get('/login', (req, res) => {
  if (req.user) return res.redirect('/admin');
  if (req.student) return res.redirect('/portal');
  res.render('auth/login', { title: 'Login', next: req.query.next || '', error: null, username: '' });
});

router.post('/login', async (req, res, next) => {
  try {
    const username = String(req.body.username || '').trim();
    const password = String(req.body.password || '');
    const nxt = String(req.body.next || '');
    const fail = (error) => res.render('auth/login', { title: 'Login', next: nxt, error, username });
    if (limited('login:' + req.ip, 15)) return fail('Too many attempts. Please wait a few minutes.');
    const u = await db.one('SELECT * FROM users WHERE username=? AND active=1', [username]);
    if (u && await bcrypt.compare(password, u.password_hash)) {
      req.session.regenerate(() => { req.session.userId = u.id; req.session.onboard = 1; res.redirect(nxt.startsWith('/admin') || nxt.startsWith('/cashier') ? nxt : '/admin'); });
      return;
    }
    const s = await db.one('SELECT * FROM students WHERE student_id=? AND status=\'active\'', [username.toUpperCase()]);
    if (s && await bcrypt.compare(password, s.pin_hash)) {
      req.session.regenerate(() => { req.session.studentId = s.id; req.session.onboard = 1; res.redirect(nxt.startsWith('/portal') ? nxt : '/portal'); });
      return;
    }
    fail('Incorrect Student ID / username or PIN / password.');
  } catch (e) { next(e); }
});

router.get('/logout', (req, res) => { req.session.destroy(() => res.redirect('/login')); });

// ---------- Student self registration ----------
// Online self-registration can be switched off in Settings → General
async function regOpen(req, res) {
  const s = await settings.all();
  if (s.reg_enabled === '1') return true;
  res.status(403).render('error', { title: 'Registration closed', message: s.reg_closed_msg, code: 403 });
  return false;
}

router.get('/register', async (req, res, next) => {
  try {
    if (!(await regOpen(req, res))) return;
    const branches = await db.query('SELECT id, name, code FROM branches WHERE active=1 ORDER BY name');
    res.render('auth/register', { title: 'Student Registration', branches, error: null, v: {}, link: null });
  } catch (e) { next(e); }
});

async function createStudent(v, opts = {}) {
  const name = String(v.name || '').trim();
  const mobile = normalizeMobile(v.mobile);
  const whatsapp = normalizeMobile(v.whatsapp || v.mobile);
  const parentMobile = normalizeMobile(v.parent_mobile);
  const classType = v.class_type === 'online' ? 'online' : 'physical';
  const branchId = classType === 'physical' ? Number(v.branch_id) || null : null;
  if (name.length < 3) throw new Error('Please enter the student full name');
  if (!isValidLKMobile(mobile)) throw new Error('Enter a valid Sri Lankan mobile number (07XXXXXXXX)');
  if (v.whatsapp && !isValidLKMobile(whatsapp)) throw new Error('Enter a valid Sri Lankan WhatsApp number');
  if (v.parent_mobile && !isValidLKMobile(parentMobile)) throw new Error('Enter a valid parent mobile number');
  if (classType === 'physical' && !branchId) throw new Error('Please select your branch');
  if (!opts.admin && v.agree !== '1') throw new Error('Please agree to the Terms & Conditions and Privacy Policy to register');
  if (!opts.admin || v.pin) {
    if (!/^\d{6}$/.test(String(v.pin || ''))) throw new Error('Login PIN must be exactly 6 digits');
    if (!opts.admin && v.pin !== v.pin2) throw new Error('PINs do not match');
  }
  const pin = v.pin || String(Math.floor(100000 + Math.random() * 900000));
  const prefix = await studentsSvc.prefixFor(classType, branchId);
  const studentId = await studentsSvc.nextStudentId(prefix);
  const id = await db.insert('students', {
    student_id: studentId, name, mobile, whatsapp: whatsapp || null, email: (v.email || '').trim() || null,
    class_type: classType, branch_id: branchId, parent_name: (v.parent_name || '').trim() || null, parent_mobile: parentMobile || null,
    pin_hash: await bcrypt.hash(pin, 10), photo: opts.photo || null, card_token: studentsSvc.newCardToken(),
    class_id: opts.class_id || null, class_start: opts.class_id ? (opts.class_joined ? opts.class_joined.slice(0, 7) : currentMonth()) : null,
    class_joined: opts.class_id ? (opts.class_joined || todayLK()) : null,
    shareable: opts.shareable ? 1 : 0, reg_link_id: opts.reg_link_id || null,
    ...(!opts.admin ? { consent_at: new Date(), consent_version: require('../services/legal').POLICY_VERSION, consent_by: 'self' } : opts.consent ? { consent_at: new Date(), consent_version: require('../services/legal').POLICY_VERSION, consent_by: 'office' } : {}),
  });
  const st = await studentsSvc.getFull(id);
  const s = await settings.all();
  const base = notify.baseUrl(s);
  notify.studentEvent('register', st, { card_url: `${base}/card/${st.card_token}`, pin: opts.admin ? pin : '' }, {
    title: `Welcome to ${s.institute_name}! 🎉`, body: `Your Student ID is ${studentId}. Select your class and you're ready to go.`, link: '/portal/class', category: 'welcome',
  }, { skipPhone: !!(opts.admin && opts.inform) }).catch(() => {});
  if (opts.admin && opts.inform) {
    // office ticked "inform student": send ID + PIN + login link by SMS and WhatsApp
    const text = `Welcome to ${s.institute_name}!\nStudent ID: ${studentId}\nPIN: ${pin}\nLogin: ${base}/login\nID card: ${base}/card/${st.card_token}`;
    notify.sendBoth(mobile, whatsapp, text).catch(() => {});
  }
  notify.staffAlert('students.view', { title: 'New student registered', body: `${studentId} — ${name}`, url: '/admin/students/' + id }, branchId).catch(() => {});
  return { id, studentId, pin, student: st };
}

router.post('/register', async (req, res, next) => {
  try { if (!(await regOpen(req, res))) return; } catch (e) { return next(e); }
  const branches = await db.query('SELECT id, name, code FROM branches WHERE active=1 ORDER BY name').catch(() => []);
  try {
    if (limited('reg:' + req.ip, 8, 60 * 60 * 1000)) throw new Error('Too many registrations from this device. Try later.');
    const r = await createStudent(req.body);
    req.session.regenerate(() => {
      req.session.studentId = r.id;
      req.session.justRegistered = true;
      req.session.onboard = 1;
      res.redirect('/portal/welcome');
    });
  } catch (e) {
    res.render('auth/register', { title: 'Student Registration', branches, error: e.message, v: req.body, link: null });
  }
});

// ---------- Registration through a link made by the office ----------
async function loadLink(tok) {
  const l = await db.one(`SELECT l.*, b.name branch_name, c.name class_name FROM reg_links l LEFT JOIN branches b ON b.id=l.branch_id LEFT JOIN classes c ON c.id=l.class_id
    WHERE l.token=?`, [String(tok || '')]);
  if (!l || !l.active) return { error: 'This registration link is not active. Please contact the office.' };
  if (l.expires_on && String(l.expires_on).slice(0, 10) < todayLK()) return { error: 'This registration link has expired. Please contact the office.' };
  if (l.max_uses && l.uses >= l.max_uses) return { error: 'This registration link has reached its limit. Please contact the office.' };
  return { link: l };
}

router.get('/r/:token', async (req, res, next) => {
  try {
    const { link, error } = await loadLink(req.params.token);
    if (!link) return res.status(404).render('error', { title: 'Registration link', message: error, code: 404 });
    const branches = await db.query('SELECT id, name, code FROM branches WHERE active=1 ORDER BY name');
    res.render('auth/register', { title: 'Student Registration', branches, error: null, v: { class_type: link.class_type || 'physical', branch_id: link.branch_id }, link });
  } catch (e) { next(e); }
});

router.post('/r/:token', async (req, res, next) => {
  const branches = await db.query('SELECT id, name, code FROM branches WHERE active=1 ORDER BY name').catch(() => []);
  const { link, error } = await loadLink(req.params.token).catch(e => ({ error: e.message }));
  if (!link) return res.status(404).render('error', { title: 'Registration link', message: error, code: 404 });
  try {
    if (limited('reg:' + req.ip, 8, 60 * 60 * 1000)) throw new Error('Too many registrations from this device. Try later.');
    const v = { ...req.body };
    if (link.class_type) v.class_type = link.class_type;
    if (link.branch_id) v.branch_id = link.branch_id;
    let classId = null;
    if (link.class_id) { const c = await db.one('SELECT id FROM classes WHERE id=? AND active=1', [link.class_id]); if (c) classId = c.id; }
    const r = await createStudent(v, { shareable: !!link.shareable, reg_link_id: link.id, class_id: classId });
    await db.query('UPDATE reg_links SET uses=uses+1 WHERE id=?', [link.id]);
    req.session.regenerate(() => {
      req.session.studentId = r.id; req.session.justRegistered = true; req.session.onboard = 1;
      res.redirect('/portal/welcome');
    });
  } catch (e) {
    res.render('auth/register', { title: 'Student Registration', branches, error: e.message, v: { ...req.body, class_type: link.class_type || req.body.class_type, branch_id: link.branch_id || req.body.branch_id }, link });
  }
});

// ---------- Forgot PIN (SMS OTP) ----------
router.get('/forgot', (req, res) => res.render('auth/forgot', { title: 'Reset PIN', step: 1, error: null, info: null, sid: '' }));

router.post('/forgot', async (req, res, next) => {
  try {
    const sid = String(req.body.student_id || '').trim().toUpperCase();
    const render = (o) => res.render('auth/forgot', { title: 'Reset PIN', sid, error: null, info: null, ...o });
    if (req.body.step === '1') {
      if (limited('otp:' + req.ip, 5, 30 * 60 * 1000)) return render({ step: 1, error: 'Too many requests. Try again later.' });
      const st = await db.one('SELECT * FROM students WHERE student_id=? AND status=\'active\'', [sid]);
      if (!st || normalizeMobile(req.body.mobile) !== st.mobile) return render({ step: 1, error: 'Student ID and mobile number do not match our records.' });
      const code = String(Math.floor(100000 + Math.random() * 900000));
      await db.query('INSERT INTO otps (student_id, code, expires_at) VALUES (?,?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))', [st.id, code]);
      const s = await settings.all();
      const r = await sms.send(st.mobile, fill(s.tpl_otp, { institute: s.institute_name, code }), { force: true });
      return render({ step: 2, info: r.ok ? `We sent a 6-digit code to 0${st.mobile.slice(0, 2)}*****${st.mobile.slice(-2)}.` : 'Could not send SMS right now. Please contact the office. (' + r.message + ')' });
    }
    // step 2: verify + new PIN
    const st = await db.one('SELECT * FROM students WHERE student_id=?', [sid]);
    if (!st) return render({ step: 1, error: 'Unknown Student ID' });
    const otp = await db.one('SELECT * FROM otps WHERE student_id=? AND code=? AND used=0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1', [st.id, String(req.body.code || '').trim()]);
    if (!otp) return render({ step: 2, error: 'Invalid or expired code.' });
    if (!/^\d{6}$/.test(req.body.pin || '') || req.body.pin !== req.body.pin2) return render({ step: 2, error: 'New PIN must be 6 digits and both entries must match.' });
    await db.query('UPDATE otps SET used=1 WHERE id=?', [otp.id]);
    await db.query('UPDATE students SET pin_hash=? WHERE id=?', [await bcrypt.hash(req.body.pin, 10), st.id]);
    req.session.regenerate(() => { req.session.studentId = st.id; req.session.onboard = 1; res.redirect('/portal?reset=1'); });
  } catch (e) { next(e); }
});

router.createStudent = createStudent;
module.exports = router;
