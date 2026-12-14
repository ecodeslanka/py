const router = require('express').Router();
const db = require('../db');
const r2 = require('../r2');
const { ah, HttpError, toId } = require('../util');

async function own(req) {
  const [a] = await db.query('SELECT * FROM pm_attachments WHERE id = ? AND user_id = ?', [toId(req.params.id), req.user.id]);
  if (!a) throw new HttpError(404, 'File not found');
  return a;
}

// Opens the file (redirect to Cloudflare R2)
router.get('/:id/file', ah(async (req, res) => {
  const a = await own(req);
  res.set('Cache-Control', 'private, max-age=1800');
  res.redirect(302, await r2.urlFor(a.storage_key, 3600, a.file_name));
}));

// Shareable link
router.get('/:id/link', ah(async (req, res) => {
  const a = await own(req);
  const cfg = await r2.config();
  res.json({ url: await r2.urlFor(a.storage_key, 604800, a.file_name), permanent: !!cfg.publicUrl });
}));

router.delete('/:id', ah(async (req, res) => {
  const a = await own(req);
  await db.query('DELETE FROM pm_attachments WHERE id = ?', [a.id]);
  r2.removeMany([a.storage_key]);
  res.json({ ok: true });
}));

module.exports = router;
