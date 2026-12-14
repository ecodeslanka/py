const router = require('express').Router();
const db = require('../db');
const auth = require('../auth');
const { ah, HttpError, cleanMobile } = require('../util');

const DEFAULT_CATEGORIES = [
  ['expense', 'Food', 'food', '#f7b955'],
  ['expense', 'Bills', 'drop', '#4fc3f7'],
  ['expense', 'Transport', 'car', '#c77ddb'],
  ['expense', 'Shopping', 'cart', '#f4736b'],
  ['expense', 'Entertainment', 'game', '#7c9ee6'],
  ['expense', 'Lease & Loans', 'loan', '#f4736b'],
  ['expense', 'Social', 'users', '#c77ddb'],
  ['expense', 'Health', 'heart', '#ef6c8a'],
  ['expense', 'Education', 'book', '#5cb6a8'],
  ['expense', 'Others', 'grid', '#f4736b'],
  ['income', 'Salary', 'briefcase', '#4caf50'],
  ['income', 'Business', 'chart', '#2196f3'],
  ['income', 'Gifts', 'gift', '#f7b955'],
  ['income', 'Others', 'grid', '#f4736b'],
];

const attempts = new Map();
function limit(req) {
  const a = attempts.get(req.ip) || { n: 0, until: 0 };
  if (a.until > Date.now()) throw new HttpError(429, 'Too many attempts. Try again in a few minutes.');
  return a;
}
function fail(req, a) {
  a.n += 1;
  if (a.n >= 8) { a.until = Date.now() + 5 * 60 * 1000; a.n = 0; }
  attempts.set(req.ip, a);
}
const publicUser = (u) => ({ id: u.id, name: u.name, mobile: u.mobile, currency: u.currency });

router.post('/register', ah(async (req, res) => {
  const a = limit(req);
  const { name, mobile, password, confirm } = req.body || {};
  const n = String(name || '').trim().replace(/\s+/g, ' ').slice(0, 100);
  if (!n) throw new HttpError(400, 'Enter your name');
  const m = cleanMobile(mobile);
  if (!password || String(password).length < 6) throw new HttpError(400, 'Password must be at least 6 characters');
  if (password !== confirm) throw new HttpError(400, 'Passwords do not match');
  const [exists] = await db.query('SELECT id FROM pm_users WHERE mobile = ?', [m]);
  if (exists) { fail(req, a); throw new HttpError(409, 'This mobile number is already registered. Please sign in.'); }
  const r = await db.query('INSERT INTO pm_users (name, mobile, password_hash) VALUES (?,?,?)', [n, m, auth.hashPassword(password)]);
  const rows = DEFAULT_CATEGORIES.map(([type, cname, icon, color], i) => [r.insertId, type, cname, icon, color, i]);
  await db.query('INSERT INTO pm_categories (user_id, type, name, icon, color, sort_order) VALUES ?', [rows]);
  const [u] = await db.query('SELECT * FROM pm_users WHERE id = ?', [r.insertId]);
  await auth.setCookie(req, res, u);
  res.status(201).json({ user: publicUser(u) });
}));

router.post('/login', ah(async (req, res) => {
  const a = limit(req);
  const { mobile, password } = req.body || {};
  let m; try { m = cleanMobile(mobile); } catch { m = ''; }
  const [u] = m ? await db.query('SELECT * FROM pm_users WHERE mobile = ?', [m]) : [];
  if (!u || !auth.checkPassword(password, u.password_hash)) { fail(req, a); throw new HttpError(401, 'Wrong mobile number or password'); }
  attempts.delete(req.ip);
  await auth.setCookie(req, res, u);
  res.json({ user: publicUser(u) });
}));

router.post('/logout', (req, res) => { auth.clearCookie(res); res.json({ ok: true }); });

router.get('/me', ah(async (req, res) => {
  const u = await auth.currentUser(req);
  if (!u) return res.status(401).json({ error: 'Please sign in' });
  res.json({ user: publicUser(u) });
}));

module.exports = router;
