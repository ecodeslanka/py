const crypto = require('crypto');
const settings = require('./settings');

const COOKIE = 'de_session';
const MAX_AGE = 30 * 24 * 3600; // 30 days

let secret = null;
async function getSecret() {
  if (secret) return secret;
  if (process.env.SESSION_SECRET) return (secret = process.env.SESSION_SECRET);
  let s = await settings.get('session_secret');
  if (!s) {
    s = crypto.randomBytes(48).toString('hex');
    await settings.set({ session_secret: s });
  }
  return (secret = s);
}
function resetSecret() { secret = null; }

function parseCookies(req) {
  const out = {};
  (req.headers.cookie || '').split(';').forEach((p) => {
    const i = p.indexOf('=');
    if (i > 0) out[p.slice(0, i).trim()] = decodeURIComponent(p.slice(i + 1).trim());
  });
  return out;
}

async function sign(payload) {
  const data = Buffer.from(JSON.stringify(payload)).toString('base64url');
  const sig = crypto.createHmac('sha256', await getSecret()).update(data).digest('base64url');
  return `${data}.${sig}`;
}

async function verify(token) {
  if (!token || !token.includes('.')) return null;
  const [data, sig] = token.split('.');
  const expect = crypto.createHmac('sha256', await getSecret()).update(data).digest('base64url');
  const a = Buffer.from(sig || ''); const b = Buffer.from(expect);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  try {
    const p = JSON.parse(Buffer.from(data, 'base64url').toString());
    if (!p.exp || p.exp < Date.now()) return null;
    const pv = (await settings.get('password_version')) || '0';
    if (String(p.pv || '0') !== String(pv)) return null;
    return p;
  } catch { return null; }
}

function hashPassword(pw) {
  const salt = crypto.randomBytes(16).toString('hex');
  const hash = crypto.scryptSync(pw, salt, 64).toString('hex');
  return `scrypt$${salt}$${hash}`;
}

function checkHash(pw, stored) {
  const [, salt, hash] = String(stored).split('$');
  if (!salt || !hash) return false;
  const h = crypto.scryptSync(pw, salt, 64);
  const s = Buffer.from(hash, 'hex');
  return s.length === h.length && crypto.timingSafeEqual(h, s);
}

async function checkLogin(username, password) {
  const s = await settings.getAll();
  const user = s.admin_username || process.env.ADMIN_USERNAME || 'admin';
  if (String(username || '').trim().toLowerCase() !== user.toLowerCase()) return false;
  if (s.admin_password_hash) return checkHash(String(password || ''), s.admin_password_hash);
  const envPw = process.env.ADMIN_PASSWORD || 'admin123';
  const a = Buffer.from(String(password || '')); const b = Buffer.from(envPw);
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

async function setCookie(req, res, username) {
  const pv = (await settings.get('password_version')) || '0';
  const token = await sign({ u: username, pv, exp: Date.now() + MAX_AGE * 1000 });
  const secure = req.secure ? '; Secure' : '';
  res.setHeader('Set-Cookie', `${COOKIE}=${token}; Path=/; HttpOnly; SameSite=Lax; Max-Age=${MAX_AGE}${secure}`);
}

function clearCookie(res) {
  res.setHeader('Set-Cookie', `${COOKIE}=; Path=/; HttpOnly; SameSite=Lax; Max-Age=0`);
}

async function requireAuth(req, res, next) {
  try {
    const p = await verify(parseCookies(req)[COOKIE]);
    if (!p) return res.status(401).json({ error: 'Please sign in' });
    req.user = p.u;
    next();
  } catch (e) { next(e); }
}

async function currentUser(req) {
  const p = await verify(parseCookies(req)[COOKIE]);
  return p ? p.u : null;
}

module.exports = {
  requireAuth, currentUser, checkLogin, setCookie, clearCookie, hashPassword, checkHash, resetSecret,
};
