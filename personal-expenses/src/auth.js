const crypto = require('crypto');
const db = require('./db');

const COOKIE = 'pm_session';
const MAX_AGE = 60 * 24 * 3600; // 60 days

let secret = null;
async function getSecret() {
  if (secret) return secret;
  if (process.env.SESSION_SECRET) return (secret = process.env.SESSION_SECRET);
  const [row] = await db.query("SELECT svalue FROM pm_settings WHERE skey = 'session_secret'");
  if (row?.svalue) return (secret = row.svalue);
  const s = crypto.randomBytes(48).toString('hex');
  await db.query("INSERT IGNORE INTO pm_settings (skey, svalue) VALUES ('session_secret', ?)", [s]);
  const [again] = await db.query("SELECT svalue FROM pm_settings WHERE skey = 'session_secret'");
  return (secret = again.svalue);
}

const hmac = async (data) => crypto.createHmac('sha256', await getSecret()).update(data).digest('base64url');

function hashPassword(pw) {
  const salt = crypto.randomBytes(16).toString('hex');
  return `scrypt$${salt}$${crypto.scryptSync(String(pw), salt, 64).toString('hex')}`;
}
function checkPassword(pw, stored) {
  const [, salt, hash] = String(stored || '').split('$');
  if (!salt || !hash) return false;
  const a = crypto.scryptSync(String(pw || ''), salt, 64); const b = Buffer.from(hash, 'hex');
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

async function setCookie(req, res, user) {
  const data = Buffer.from(JSON.stringify({ uid: user.id, pv: user.pw_version, exp: Date.now() + MAX_AGE * 1000 })).toString('base64url');
  const token = `${data}.${await hmac(data)}`;
  res.setHeader('Set-Cookie', `${COOKIE}=${token}; Path=/; HttpOnly; SameSite=Lax; Max-Age=${MAX_AGE}${req.secure ? '; Secure' : ''}`);
}
function clearCookie(res) { res.setHeader('Set-Cookie', `${COOKIE}=; Path=/; HttpOnly; SameSite=Lax; Max-Age=0`); }

function readCookie(req) {
  for (const part of (req.headers.cookie || '').split(';')) {
    const i = part.indexOf('=');
    if (i > 0 && part.slice(0, i).trim() === COOKIE) return decodeURIComponent(part.slice(i + 1).trim());
  }
  return null;
}

async function currentUser(req) {
  const token = readCookie(req);
  if (!token || !token.includes('.')) return null;
  const [data, sig] = token.split('.');
  const expect = await hmac(data);
  const a = Buffer.from(sig || ''); const b = Buffer.from(expect);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  let p; try { p = JSON.parse(Buffer.from(data, 'base64url').toString()); } catch { return null; }
  if (!p.exp || p.exp < Date.now()) return null;
  const [u] = await db.query('SELECT id, name, mobile, currency, pw_version FROM pm_users WHERE id = ?', [p.uid]);
  if (!u || u.pw_version !== p.pv) return null;
  return u;
}

async function requireAuth(req, res, next) {
  try {
    const u = await currentUser(req);
    if (!u) return res.status(401).json({ error: 'Please sign in' });
    req.user = u;
    next();
  } catch (e) { next(e); }
}

module.exports = { hashPassword, checkPassword, setCookie, clearCookie, currentUser, requireAuth };
