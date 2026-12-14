// Cloudflare R2 settings. Everyone can see whether storage is ready;
// only the owner (the first account registered) can view or change the keys.
const router = require('express').Router();
const db = require('../db');
const settings = require('../settings');
const r2 = require('../r2');
const { ah, HttpError } = require('../util');

async function isOwner(user) {
  if (process.env.OWNER_MOBILE) return user.mobile === String(process.env.OWNER_MOBILE).replace(/[^\d+]/g, '');
  const [first] = await db.query('SELECT MIN(id) AS id FROM pm_users');
  return first && first.id === user.id;
}
async function ownerOnly(req) {
  if (!(await isOwner(req.user))) throw new HttpError(403, 'Only the app owner can change cloud storage');
}
const mask = (v) => (v ? '•'.repeat(8) + String(v).slice(-4) : '');

router.get('/', ah(async (req, res) => {
  const c = await r2.config();
  const owner = await isOwner(req.user);
  const out = { configured: r2.isConfigured(c), owner };
  if (owner) {
    Object.assign(out, {
      account_id: c.accountId, access_key_id: c.accessKeyId, secret_access_key: mask(c.secretAccessKey),
      bucket: c.bucket, public_url: c.publicUrl,
    });
  }
  res.json(out);
}));

function fromBody(b, current) {
  const secret = String(b.secret_access_key || '').trim();
  return {
    accountId: String(b.account_id || '').trim(),
    accessKeyId: String(b.access_key_id || '').trim(),
    secretAccessKey: secret && !secret.startsWith('•') ? secret : current.secretAccessKey,
    bucket: String(b.bucket || '').trim(),
    publicUrl: String(b.public_url || '').trim().replace(/\/+$/, ''),
  };
}

router.put('/', ah(async (req, res) => {
  await ownerOnly(req);
  const c = fromBody(req.body || {}, await r2.config());
  if (c.publicUrl && !/^https?:\/\//i.test(c.publicUrl)) throw new HttpError(400, 'Public URL must start with https://');
  await settings.set({
    r2_account_id: c.accountId, r2_access_key_id: c.accessKeyId, r2_secret_access_key: c.secretAccessKey,
    r2_bucket: c.bucket, r2_public_url: c.publicUrl,
  });
  res.json({ ok: true });
}));

router.post('/test', ah(async (req, res) => {
  await ownerOnly(req);
  const c = fromBody(req.body || {}, await r2.config());
  try { await r2.test(c); } catch (e) {
    if (e.status) throw e;
    throw new HttpError(400, 'Connection failed: ' + (e.name && e.name !== 'Error' ? e.name + ' - ' : '') + e.message);
  }
  res.json({ ok: true, message: 'Connected! Upload & delete test passed.' });
}));

module.exports = router;
