/**
 * SOS Global Campus — Student, Class, Payment & Notification system
 * Node.js + Express + MySQL. Entry file for Hostinger Node.js Web App.
 */
const path = require('path');
const fs = require('fs');
const express = require('express');
const session = require('express-session');
const config = require('./config');
const helpers = require('./helpers');

const app = express();
app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('view cache', true); // compile each template once (otherwise every page is re-read and re-compiled)
app.set('views', path.join(__dirname, '..', 'views'));
app.disable('x-powered-by');

// gzip pages and assets when the optional "compression" package is installed (smaller, faster downloads)
try { app.use(require('compression')({ threshold: 1024 })); } catch (e) { /* run `npm install` to enable */ }
// log slow requests so slowness can be traced from the host's log
app.use((req, res, next) => { const t = Date.now(); res.on('finish', () => { const ms = Date.now() - t; if (ms > 1500 && !/^\/(uploads|vendor|css|js|img)/.test(req.path)) console.warn(`[SOS] slow ${req.method} ${req.path} ${ms} ms`); }); next(); });
app.use(express.urlencoded({ extended: true, limit: '8mb' }));
app.use(express.json({ limit: '8mb' }));
app.use((req, res, next) => { if (!req.body) req.body = {}; next(); }); // Express 5: empty forms
app.use(express.static(path.join(__dirname, '..', 'public'), {
  maxAge: '7d', index: false,
  setHeaders: (res, file) => {
    // the service worker and offline page must always be fresh so app updates reach installed phones
    if (/[\\/](sw\.js|offline\.html)$/.test(file)) { res.setHeader('Cache-Control', 'no-cache, max-age=0'); res.setHeader('Service-Worker-Allowed', '/'); }
  },
}));
// Every page / API answer is personal: never let Hostinger's CDN, the browser or the app cache it
app.use((req, res, next) => { res.setHeader('Cache-Control', 'private, no-store, max-age=0'); res.setHeader('Vary', 'Cookie'); next(); });
// Upload folder (falls back to ./uploads if UPLOAD_DIR is not writable)
try { fs.mkdirSync(config.uploadDir, { recursive: true }); fs.accessSync(config.uploadDir, fs.constants.W_OK); }
catch (e) {
  console.error('[SOS] UPLOAD_DIR not usable (' + e.message + '), using ./uploads');
  config.uploadDir = path.join(config.root, 'uploads'); fs.mkdirSync(config.uploadDir, { recursive: true });
}
app.use('/uploads', express.static(config.uploadDir, { maxAge: '30d' }));

// Detect the public URL on first request when APP_URL is not set
app.use((req, res, next) => {
  if (!config.baseUrl) config.baseUrl = `${req.protocol}://${req.get('host')}`;
  next();
});

// ---------- Installer (runs until DB is configured) ----------
const installer = require('./routes/install');
app.use('/install', installer.router);

let bootstrapped = false;
let sessionMw = null;
let hasAdmin = false;

async function bootstrap() {
  if (bootstrapped) return;
  // Check the database first so a wrong password gives a clear message (not a crash)
  const db = require('./db');
  try { await db.query('SELECT 1'); }
  catch (e) { db.resetPool(); throw new Error(`Cannot connect to MySQL (${e.code || ''} ${e.message}). Check DB_HOST, DB_NAME, DB_USER and DB_PASSWORD.`); }
  const MySQLStore = require('express-mysql-session')(session);
  const store = new MySQLStore({ ...config.db, createDatabaseTable: true, clearExpired: true, checkExpirationInterval: 15 * 60 * 1000, expiration: 30 * 24 * 3600 * 1000 });
  sessionMw = session({
    name: 'sosgc.sid', secret: config.sessionSecret, store, resave: false, saveUninitialized: false,
    cookie: { maxAge: 30 * 24 * 3600 * 1000, sameSite: 'lax', httpOnly: true },
  });
  await store.onReady();
  await installer.ensureSchema(); // lightweight migrations for upgrades
  require('./services/whatsapp').startWorker();
  require('./services/upgrade').startScheduler();
  require('./services/aigen').start().catch(e => console.error('[SOS] AI queue:', e.message));
  bootstrapped = true;
}

app.use(async (req, res, next) => {
  if (!config.installed) {
    if (req.path.startsWith('/install')) return next();
    return res.redirect('/install');
  }
  try {
    await bootstrap();
    if (!hasAdmin) {
      hasAdmin = await installer.isInstalled();
      if (!hasAdmin && !req.path.startsWith('/install')) return res.redirect('/install');
    }
  } catch (e) {
    console.error('[SOS] bootstrap:', e.message);
    return res.status(500).send(`<meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;background:#FCFBF7;color:#1E2B2E;padding:24px;max-width:760px;margin:auto"><h2 style="color:#2B464B">Database connection failed</h2><pre style="white-space:pre-wrap;background:#fff;border:1px solid #E4DFD3;border-radius:12px;padding:14px">${String(e.message).replace(/</g, '&lt;')}</pre><p>Fix the database environment variables in hPanel (or delete them and use the <a href="/install">installer</a>), then redeploy. This page retries on every refresh.</p></body>`);
  }
  sessionMw(req, res, next);
});

// Common template locals
const settings = require('./services/settings');
const { loadIdentity } = require('./middleware/auth');
app.use(async (req, res, next) => {
  try {
    res.locals.S = await settings.all();
    res.locals.h = helpers;
    res.locals.path = req.path;
    res.locals.flash = req.session.flash || null; delete req.session.flash;
    // show the install / notifications guide once after each login
    res.locals.onboard = false;
    if (req.session.onboard && req.method === 'GET' && /^\/(portal|admin|cashier)/.test(req.path)) { res.locals.onboard = true; delete req.session.onboard; }
    req.flash = (type, msg) => { req.session.flash = { type, msg }; };
    res.locals.baseUrl = config.baseUrl;
    next();
  } catch (e) { next(e); }
});
app.use(loadIdentity);

// ---------- Routes ----------
app.use('/', require('./routes/auth'));
app.use('/', require('./routes/public'));
app.use('/api', require('./routes/api'));
app.use('/portal', require('./routes/portal'));
app.use('/cashier', require('./routes/cashier'));
app.use('/admin', require('./routes/admin'));

app.get('/', (req, res) => {
  if (req.user) return res.redirect('/admin');
  if (req.student) return res.redirect('/portal');
  res.redirect('/login');
});

app.use((req, res) => res.status(404).render('error', { title: 'Not found', message: 'The page you are looking for does not exist.', code: 404 }));
app.use((err, req, res, next) => {
  console.error(err);
  if (req.xhr || (req.headers.accept || '').includes('json')) return res.status(500).json({ ok: false, error: err.message });
  res.status(500).render('error', { title: 'Something went wrong', message: err.message, code: 500 });
});

const server = app.listen(config.port, () => console.log(`SOS Global Campus running on port ${config.port}`));
server.on('error', (e) => console.error('[SOS] listen error:', e.message));
module.exports = app;
