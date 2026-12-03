require('dotenv').config();
const path = require('path');
const express = require('express');
const compression = require('compression');
const multer = require('multer');
const db = require('./src/db');
const auth = require('./src/auth');

const app = express();
app.disable('x-powered-by');
app.set('trust proxy', 1);
app.use(compression());
app.use(express.json({ limit: '1mb' }));

const PUBLIC = path.join(__dirname, 'public');
app.use(express.static(PUBLIC, { index: false, maxAge: '7d', setHeaders: (res, p) => {
  if (/sw\.js$|manifest/.test(p)) res.setHeader('Cache-Control', 'no-cache');
} }));

app.get('/api/health', (req, res) => {
  res.json({ ok: true, db: db.isReady(), dbError: db.lastError()?.message || null });
});

// Block API calls until the database is ready (with a clear message)
app.use('/api', (req, res, next) => {
  if (db.isReady()) return next();
  res.status(503).json({ error: 'Database not connected: ' + (db.lastError()?.message || 'starting up...') });
});

app.use('/api/auth', require('./src/routes/auth'));
app.use('/api', auth.requireAuth);
app.use('/api/companies', require('./src/routes/companies'));
app.use('/api/categories', require('./src/routes/categories'));
app.use('/api/settings', require('./src/routes/settings'));
app.use('/api/reports', require('./src/routes/reports'));
app.use('/api', require('./src/routes/expenses'));
app.use('/api', (req, res) => res.status(404).json({ error: 'Not found' }));

// eslint-disable-next-line no-unused-vars
app.use((err, req, res, next) => {
  let status = err.status || 500;
  let message = err.message || 'Server error';
  if (err instanceof multer.MulterError) {
    status = 400;
    if (err.code === 'LIMIT_FILE_SIZE') message = 'A file is too large (max 25 MB)';
    if (err.code === 'LIMIT_FILE_COUNT') message = 'Too many files at once';
  }
  if (status >= 500) console.error(err);
  if (res.headersSent) return res.end();
  res.status(status).json({ error: message });
});

// SPA fallback
app.get('*', (req, res) => {
  res.setHeader('Cache-Control', 'no-cache');
  res.sendFile(path.join(PUBLIC, 'index.html'));
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => console.log(`Director Expenses running on port ${PORT}`));
db.init();
