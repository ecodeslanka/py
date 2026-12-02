// Cloudflare R2 storage (S3 compatible). Zero dependencies: requests are signed with AWS SigV4.
// When "Use Cloudflare storage" is OFF (default) files stay in the local /uploads folder.
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const settings = require('./settings');

const MIME = { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp', gif: 'image/gif', pdf: 'application/pdf',
  mp3: 'audio/mpeg', m4a: 'audio/mp4', aac: 'audio/aac', ogg: 'audio/ogg', oga: 'audio/ogg', wav: 'audio/wav', webm: 'audio/webm',
  txt: 'text/plain', zip: 'application/zip', doc: 'application/msword', docx: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  xls: 'application/vnd.ms-excel', xlsx: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  ppt: 'application/vnd.ms-powerpoint', pptx: 'application/vnd.openxmlformats-officedocument.presentationml.presentation' };

const sha = (d) => crypto.createHash('sha256').update(d).digest('hex');
const hmac = (k, d) => crypto.createHmac('sha256', k).update(d).digest();

async function cfg() {
  const S = await settings.all();
  const c = {
    enabled: S.r2_enabled === '1',
    account: (S.r2_account_id || '').trim(),
    key: (S.r2_access_key || '').trim(),
    secret: (S.r2_secret_key || '').trim(),
    bucket: (S.r2_bucket || '').trim(),
    publicUrl: (S.r2_public_url || '').trim().replace(/\/+$/, ''),
  };
  c.ready = !!(c.account && c.key && c.secret && c.bucket && c.publicUrl);
  return c;
}
/** true only when switched on AND fully configured */
async function active() { const c = await cfg(); return c.enabled && c.ready; }

function sign(c, method, key, body, contentType) {
  const host = `${c.account}.r2.cloudflarestorage.com`;
  const uri = '/' + [c.bucket, ...key.split('/')].map(encodeURIComponent).join('/');
  const now = new Date();
  const amz = now.toISOString().replace(/[:-]|\.\d{3}/g, '');
  const date = amz.slice(0, 8);
  const payloadHash = body ? sha(body) : sha('');
  const headers = { host, 'x-amz-content-sha256': payloadHash, 'x-amz-date': amz };
  if (contentType) headers['content-type'] = contentType;
  const names = Object.keys(headers).sort();
  const canonical = [method, uri, '', names.map((n) => `${n}:${headers[n]}\n`).join(''), names.join(';'), payloadHash].join('\n');
  const scope = `${date}/auto/s3/aws4_request`;
  const sts = ['AWS4-HMAC-SHA256', amz, scope, sha(canonical)].join('\n');
  const kSign = hmac(hmac(hmac(hmac('AWS4' + c.secret, date), 'auto'), 's3'), 'aws4_request');
  headers.authorization = `AWS4-HMAC-SHA256 Credential=${c.key}/${scope}, SignedHeaders=${names.join(';')}, Signature=${crypto.createHmac('sha256', kSign).update(sts).digest('hex')}`;
  return { url: `https://${host}${uri}`, headers };
}

async function request(c, method, key, body, contentType) {
  const s = sign(c, method, key, body, contentType);
  const r = await fetch(s.url, { method, headers: s.headers, body: body || undefined });
  if (!r.ok) {
    const t = (await r.text().catch(() => '')).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200);
    throw new Error(`Cloudflare R2 ${r.status}: ${t || r.statusText}`);
  }
  return r;
}

const mimeOf = (name) => MIME[path.extname(name).slice(1).toLowerCase()] || 'application/octet-stream';
const publicUrl = (c, key) => `${c.publicUrl}/${key.split('/').map(encodeURIComponent).join('/')}`;

/** Upload a buffer. Returns the public URL. */
async function putBuffer(key, buf, contentType) {
  const c = await cfg();
  await request(c, 'PUT', key, buf, contentType || mimeOf(key));
  return publicUrl(c, key);
}

/**
 * Save a file buffer: Cloudflare when active, otherwise the local uploads folder.
 * Returns the URL to store in the database.
 */
async function save(sub, name, buf, config) {
  if (await active()) return putBuffer(`uploads/${sub}/${name}`, buf);
  const dir = path.join(config.uploadDir, sub); fs.mkdirSync(dir, { recursive: true });
  fs.writeFileSync(path.join(dir, name), buf);
  return `/uploads/${sub}/${name}`;
}

/** Move a multer disk file (req.file) to Cloudflare; sets file.cdn. No-op when storage is off. */
async function pushMulterFile(sub, file) {
  if (!file || !file.path) return;
  const buf = fs.readFileSync(file.path);
  file.cdn = await putBuffer(`uploads/${sub}/${file.filename}`, buf, file.mimetype && file.mimetype !== 'application/octet-stream' ? file.mimetype : undefined);
  try { fs.unlinkSync(file.path); } catch (e) { /* ignore */ }
}

/** Connection test: write + delete a tiny object. */
async function test() {
  const c = await cfg();
  if (!c.ready) throw new Error('Fill in Account ID, Access key, Secret key, Bucket and Public URL first');
  const key = `uploads/_test-${Date.now()}.txt`;
  await request(c, 'PUT', key, Buffer.from('ok'), 'text/plain');
  await request(c, 'DELETE', key).catch(() => {});
  return `Connected to bucket “${c.bucket}”. Files will be linked as ${c.publicUrl}/uploads/…`;
}

module.exports = { cfg, active, putBuffer, save, pushMulterFile, test };
