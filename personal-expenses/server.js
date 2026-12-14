require('dotenv').config();
const path = require('path');
const express = require('express');
const compression = require('compression');
const db = require('./src/db');
const auth = require('./src/auth');

const app = express();
app.disable('x-powered-by');
app.set('trust proxy', 1);
app.use(compression());
app.use(express.json({ limit: '200kb' }));

const PUBLIC = path.join(__dirname, 'public');
app.use(express.static(PUBLIC, { index: false, maxAge: '7d', setHeaders: (res, p) => {
  if (/sw\.js$|manifest/.test(p)) res.setHeader('Cache-Control', 'no-cache');
} }));

app.get('/api/health', (req, res) => res.json({ ok: true, db: db.isReady(), dbError: db.lastError()?.message || null }));
app.use('/api', (req, res, next) => {
  if (db.isReady()) return next();
  res.status(503).json({ error: 'Database not connected: ' + (db.lastError()?.message || 'starting up...') });
});
app.use('/api/auth', require('./src/routes/auth'));
app.use('/api', auth.requireAuth);
app.use('/api/me', require('./src/routes/me'));
app.use('/api/categories', require('./src/routes/categories'));
app.use('/api/transactions', require('./src/routes/transactions'));
app.use('/api/attachments', require('./src/routes/attachments'));
app.use('/api/storage', require('./src/routes/storage'));
app.use('/api', (req, res) => res.status(404).json({ error: 'Not found' }));

// eslint-disable-next-line no-unused-vars
app.use((err, req, res, next) => {
  let status = err.status || (err.type === 'entity.parse.failed' ? 400 : 500);
  if (err.name === 'MulterError') { status = 400; err.message = err.code === 'LIMIT_FILE_SIZE' ? 'File is larger than 25 MB' : err.message; }
  if (status >= 500) console.error(err);
  if (res.headersSent) return res.end();
  res.status(status).json({ error: status >= 500 ? 'Server error' : err.message });
});

app.get('*', (req, res) => { res.setHeader('Cache-Control', 'no-cache'); res.sendFile(path.join(PUBLIC, 'index.html')); });

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => console.log(`Personal Expenses running on port ${PORT}`));
db.init();
