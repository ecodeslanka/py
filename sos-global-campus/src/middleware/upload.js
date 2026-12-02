const multer = require('multer');
const path = require('path');
const fs = require('fs');
const crypto = require('crypto');
const config = require('../config');
const storage = require('../services/storage');

const IMG = /\.(jpe?g|png|webp|gif)$/i;
const DOC = /\.(pdf|docx?|pptx?|xlsx?|txt|jpe?g|png|webp|zip)$/i;

function make(sub, allow, maxMb) {
  const dir = path.join(config.uploadDir, sub);
  try { fs.mkdirSync(dir, { recursive: true }); } catch (e) { console.error('[SOS] cannot create', dir, e.message); }
  const m = multer({
    storage: multer.diskStorage({
      destination: (req, file, cb) => cb(null, dir),
      filename: (req, file, cb) => cb(null, Date.now().toString(36) + '-' + crypto.randomBytes(4).toString('hex') + path.extname(file.originalname).toLowerCase()),
    }),
    limits: { fileSize: maxMb * 1024 * 1024 },
    fileFilter: (req, file, cb) => cb(null, allow.test(file.originalname)),
  });
  // After multer has saved the file(s) locally, move them to Cloudflare R2 when that option is on.
  const wrap = (mw) => (req, res, next) => mw(req, res, async (err) => {
    if (err) return next(err);
    try {
      if (await storage.active()) {
        const files = [].concat(req.file || [], Array.isArray(req.files) ? req.files : Object.values(req.files || {}).flat());
        for (const f of files) await storage.pushMulterFile(sub, f);
      }
      next();
    } catch (e) { next(e); }
  });
  return { single: (n) => wrap(m.single(n)), array: (n, c) => wrap(m.array(n, c)), fields: (f) => wrap(m.fields(f)) };
}

const uploads = {
  photo: make('students', IMG, 3),
  slip: make('slips', /\.(jpe?g|png|webp|pdf)$/i, 6),
  doc: make('docs', DOC, 25),
  banner: make('banners', IMG, 5),
  brand: make('brand', IMG, 3),
  // practice test parts: listening audio + picture
  practice: make('practice', /\.(mp3|m4a|aac|ogg|oga|wav|webm|jpe?g|png|webp|gif)$/i, 40),
};
const url = (sub, file) => (file ? (file.cdn || `/uploads/${sub}/${file.filename}`) : null);

module.exports = { uploads, url };
