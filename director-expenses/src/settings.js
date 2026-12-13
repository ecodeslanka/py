const db = require('./db');

const ENV_MAP = {
  r2_account_id: 'R2_ACCOUNT_ID',
  r2_access_key_id: 'R2_ACCESS_KEY_ID',
  r2_secret_access_key: 'R2_SECRET_ACCESS_KEY',
  r2_bucket: 'R2_BUCKET',
  r2_public_url: 'R2_PUBLIC_URL',
};

const DEFAULTS = { currency: 'LKR', scan_auto: '1', scan_review: '1', scan_mode: 'color' };

let cache = null;
let cacheAt = 0;

async function getAll() {
  if (cache && Date.now() - cacheAt < 30000) return cache;
  const rows = await db.query('SELECT skey, svalue FROM app_settings');
  const out = { ...DEFAULTS };
  for (const [k, env] of Object.entries(ENV_MAP)) if (process.env[env]) out[k] = process.env[env];
  for (const r of rows) if (r.svalue !== null && r.svalue !== '') out[r.skey] = r.svalue;
  cache = out;
  cacheAt = Date.now();
  return out;
}

async function get(key) {
  return (await getAll())[key];
}

async function set(values) {
  for (const [k, v] of Object.entries(values)) {
    await db.query(
      'INSERT INTO app_settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)',
      [k, v == null ? null : String(v)]
    );
  }
  cache = null;
}

module.exports = { getAll, get, set };
