const {
  S3Client, PutObjectCommand, GetObjectCommand, DeleteObjectsCommand, HeadBucketCommand,
} = require('@aws-sdk/client-s3');
const { getSignedUrl } = require('@aws-sdk/s3-request-presigner');
const settings = require('./settings');
const { HttpError } = require('./util');

let cached = { sig: '', client: null };

async function config() {
  const s = await settings.getAll();
  return {
    accountId: (s.r2_account_id || '').trim(),
    accessKeyId: (s.r2_access_key_id || '').trim(),
    secretAccessKey: (s.r2_secret_access_key || '').trim(),
    bucket: (s.r2_bucket || '').trim(),
    publicUrl: (s.r2_public_url || '').trim().replace(/\/+$/, ''),
  };
}

function isConfigured(c) {
  return !!(c.accountId && c.accessKeyId && c.secretAccessKey && c.bucket);
}

function makeClient(c) {
  return new S3Client({
    region: 'auto',
    endpoint: process.env.R2_ENDPOINT || `https://${c.accountId}.r2.cloudflarestorage.com`,
    forcePathStyle: !!process.env.R2_ENDPOINT,
    credentials: { accessKeyId: c.accessKeyId, secretAccessKey: c.secretAccessKey },
    requestChecksumCalculation: 'WHEN_REQUIRED',
    responseChecksumValidation: 'WHEN_REQUIRED',
  });
}

async function client() {
  const c = await config();
  if (!isConfigured(c)) {
    throw new HttpError(400, 'Cloud storage is not set up. Go to Settings → Cloud Storage (R2).');
  }
  const sig = [c.accountId, c.accessKeyId, c.secretAccessKey].join('|');
  if (cached.sig !== sig) cached = { sig, client: makeClient(c) };
  return { s3: cached.client, cfg: c };
}

async function upload(key, body, contentType) {
  const { s3, cfg } = await client();
  await s3.send(new PutObjectCommand({
    Bucket: cfg.bucket, Key: key, Body: body, ContentType: contentType,
    CacheControl: 'public, max-age=31536000, immutable',
  }));
}

async function getBuffer(key) {
  const { s3, cfg } = await client();
  const res = await s3.send(new GetObjectCommand({ Bucket: cfg.bucket, Key: key }));
  const bytes = await res.Body.transformToByteArray();
  return Buffer.from(bytes);
}

async function removeMany(keys) {
  keys = keys.filter(Boolean);
  if (!keys.length) return;
  try {
    const { s3, cfg } = await client();
    for (let i = 0; i < keys.length; i += 1000) {
      await s3.send(new DeleteObjectsCommand({
        Bucket: cfg.bucket,
        Delete: { Objects: keys.slice(i, i + 1000).map((Key) => ({ Key })), Quiet: true },
      }));
    }
  } catch (e) {
    console.warn('[r2] delete failed:', e.message);
  }
}

/** Public URL when a public bucket/custom domain is set, otherwise a signed URL. */
async function urlFor(key, expiresIn = 3600, fileName) {
  const c = await config();
  if (c.publicUrl) return c.publicUrl + '/' + key.split('/').map(encodeURIComponent).join('/');
  const { s3, cfg } = await client();
  const params = { Bucket: cfg.bucket, Key: key };
  if (fileName) params.ResponseContentDisposition = `inline; filename="${fileName.replace(/["\\\r\n]/g, '')}"`;
  return getSignedUrl(s3, new GetObjectCommand(params), { expiresIn: Math.min(expiresIn, 604800) });
}

async function test(c) {
  if (!isConfigured(c)) throw new HttpError(400, 'Fill Account ID, Access Key, Secret and Bucket');
  const s3 = makeClient(c);
  await s3.send(new HeadBucketCommand({ Bucket: c.bucket }));
  const key = `_healthcheck/${Date.now()}.txt`;
  await s3.send(new PutObjectCommand({ Bucket: c.bucket, Key: key, Body: 'ok', ContentType: 'text/plain' }));
  await s3.send(new DeleteObjectsCommand({ Bucket: c.bucket, Delete: { Objects: [{ Key: key }] } }));
  return true;
}

module.exports = { config, isConfigured, upload, getBuffer, removeMany, urlFor, test };
