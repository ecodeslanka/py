const router = require('express').Router();
const db = require('../db');
const auth = require('../auth');
const { ah, HttpError } = require('../util');

router.put('/', ah(async (req, res) => {
  const name = String(req.body.name ?? req.user.name).trim().replace(/\s+/g, ' ').slice(0, 100);
  if (!name) throw new HttpError(400, 'Enter your name');
  const currency = String(req.body.currency ?? req.user.currency).trim().slice(0, 10);
  await db.query('UPDATE pm_users SET name = ?, currency = ? WHERE id = ?', [name, currency, req.user.id]);
  res.json({ user: { ...req.user, name, currency, pw_version: undefined } });
}));

router.post('/password', ah(async (req, res) => {
  const { current, next, confirm } = req.body || {};
  const [u] = await db.query('SELECT * FROM pm_users WHERE id = ?', [req.user.id]);
  if (!auth.checkPassword(current, u.password_hash)) throw new HttpError(400, 'Current password is wrong');
  if (!next || String(next).length < 6) throw new HttpError(400, 'New password must be at least 6 characters');
  if (next !== confirm) throw new HttpError(400, 'Passwords do not match');
  await db.query('UPDATE pm_users SET password_hash = ?, pw_version = pw_version + 1 WHERE id = ?', [auth.hashPassword(next), u.id]);
  const [nu] = await db.query('SELECT * FROM pm_users WHERE id = ?', [u.id]);
  await auth.setCookie(req, res, nu); // keep this device signed in, sign out the others
  res.json({ ok: true });
}));

module.exports = router;
