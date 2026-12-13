const router = require('express').Router();
const settings = require('../settings');
const r2 = require('../r2');
const { ah, HttpError } = require('../util');

const SCAN_MODES = ['color', 'bw', 'original'];
const mask = (v) => (v ? '•'.repeat(8) + String(v).slice(-4) : '');

router.get('/', ah(async (req, res) => {
  const s = await settings.getAll();
  const c = await r2.config();
  res.json({
    currency: s.currency || 'LKR',
    scan_auto: s.scan_auto !== '0',
    scan_review: s.scan_review !== '0',
    scan_mode: SCAN_MODES.includes(s.scan_mode) ? s.scan_mode : 'color',
    username: req.user,
    r2: {
      account_id: c.accountId,
      access_key_id: c.accessKeyId,
      secret_access_key: mask(c.secretAccessKey),
      has_secret: !!c.secretAccessKey,
      bucket: c.bucket,
      public_url: c.publicUrl,
      configured: r2.isConfigured(c),
    },
  });
}));

router.put('/', ah(async (req, res) => {
  const b = req.body || {};
  const values = {};
  if (b.currency !== undefined) values.currency = String(b.currency).trim().slice(0, 10);
  if (b.scan_auto !== undefined) values.scan_auto = b.scan_auto ? '1' : '0';
  if (b.scan_review !== undefined) values.scan_review = b.scan_review ? '1' : '0';
  if (b.scan_mode !== undefined && SCAN_MODES.includes(b.scan_mode)) values.scan_mode = b.scan_mode;
  await settings.set(values);
  res.json({ ok: true });
}));

function r2FromBody(b, current) {
  const secret = String(b.secret_access_key || '').trim();
  return {
    accountId: String(b.account_id || '').trim(),
    accessKeyId: String(b.access_key_id || '').trim(),
    secretAccessKey: secret && !secret.startsWith('•') ? secret : current.secretAccessKey,
    bucket: String(b.bucket || '').trim(),
    publicUrl: String(b.public_url || '').trim().replace(/\/+$/, ''),
  };
}

router.put('/r2', ah(async (req, res) => {
  const c = r2FromBody(req.body || {}, await r2.config());
  if (c.publicUrl && !/^https?:\/\//i.test(c.publicUrl)) throw new HttpError(400, 'Public URL must start with https://');
  await settings.set({
    r2_account_id: c.accountId,
    r2_access_key_id: c.accessKeyId,
    r2_secret_access_key: c.secretAccessKey,
    r2_bucket: c.bucket,
    r2_public_url: c.publicUrl,
  });
  res.json({ ok: true });
}));

router.post('/r2/test', ah(async (req, res) => {
  const c = r2FromBody(req.body || {}, await r2.config());
  try {
    await r2.test(c);
  } catch (e) {
    if (e.status) throw e;
    throw new HttpError(400, 'Connection failed: ' + (e.name && e.name !== 'Error' ? e.name + ' - ' : '') + e.message);
  }
  res.json({ ok: true, message: 'Connected! Upload & delete test passed.' });
}));

module.exports = router;
