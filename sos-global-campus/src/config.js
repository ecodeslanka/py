// Loads configuration from environment variables (recommended on Hostinger)
// or from config/config.json written by the web installer.
const fs = require('fs');
const path = require('path');
require('dotenv').config({ path: path.join(__dirname, '..', '.env') });

const ROOT = path.join(__dirname, '..');
const CONFIG_FILE = path.join(ROOT, 'config', 'config.json');

function readFileConfig() {
  try { return JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8')); } catch { return {}; }
}

function load() {
  const f = readFileConfig();
  const env = process.env;
  return {
    root: ROOT,
    port: Number(env.PORT || 3000),
    baseUrl: (env.APP_URL || f.appUrl || '').replace(/\/$/, ''),
    sessionSecret: env.SESSION_SECRET || f.sessionSecret || 'change-me-sos-campus',
    uploadDir: env.UPLOAD_DIR || f.uploadDir || path.join(ROOT, 'uploads'),
    db: {
      host: env.DB_HOST || (f.db && f.db.host) || '',
      port: Number(env.DB_PORT || (f.db && f.db.port) || 3306),
      user: env.DB_USER || (f.db && f.db.user) || '',
      password: env.DB_PASSWORD || env.DB_PASS || (f.db && f.db.password) || '',
      database: env.DB_NAME || (f.db && f.db.database) || '',
    },
    installed: !!(env.DB_HOST || (f.db && f.db.host)),
  };
}

const config = load();
config.reload = () => Object.assign(config, load());
config.CONFIG_FILE = CONFIG_FILE;
module.exports = config;
