const router = require('express').Router();
const auth = require('../auth');
const settings = require('../settings');
const { ah, HttpError } = require('../util');

const attempts = new Map(); // ip -> {n, until}

router.post('/login', ah(async (req, res) => {
  const ip = req.ip;
  const a = attempts.get(ip) || { n: 0, until: 0 };
  if (a.until > Date.now()) throw new HttpError(429, 'Too many attempts. Try again in a few minutes.');
  const { username, password } = req.body || {};
  if (!(await auth.checkLogin(username, password))) {
    a.n += 1;
    if (a.n >= 8) { a.until = Date.now() + 5 * 60 * 1000; a.n = 0; }
    attempts.set(ip, a);
    throw new HttpError(401, 'Wrong username or password');
  }
  attempts.delete(ip);
  await auth.setCookie(req, res, String(username).trim());
  res.json({ ok: true, user: String(username).trim() });
}));

router.post('/logout', (req, res) => { auth.clearCookie(res); res.json({ ok: true }); });

router.get('/me', ah(async (req, res) => {
  const u = await auth.currentUser(req);
  if (!u) return res.status(401).json({ error: 'Please sign in' });
  res.json({ user: u });
}));

router.post('/password', auth.requireAuth, ah(async (req, res) => {
  const { current, next: nextPw, username } = req.body || {};
  if (!(await auth.checkLogin(req.user, current))) throw new HttpError(400, 'Current password is wrong');
  if (!nextPw || String(nextPw).length < 6) throw new HttpError(400, 'New password must be at least 6 characters');
  const pv = String(Number((await settings.get('password_version')) || 0) + 1);
  const values = { admin_password_hash: auth.hashPassword(String(nextPw)), password_version: pv };
  const newUser = String(username || '').trim();
  if (newUser) values.admin_username = newUser.slice(0, 60);
  await settings.set(values);
  await auth.setCookie(req, res, newUser || req.user);
  res.json({ ok: true });
}));

module.exports = router;
