const crypto = require('crypto');
const path = require('path');
const multer = require('multer');
const router = require('express').Router();
const db = require('../db');
const r2 = require('../r2');
const { ah, HttpError, isDate, toId } = require('../util');

const MAX_FILES = 15;
const upload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: 25 * 1024 * 1024, files: MAX_FILES },
  fileFilter: (req, file, cb) => {
    const ok = /^image\//.test(file.mimetype) || file.mimetype === 'application/pdf';
    cb(ok ? null : new HttpError(400, `Only images or PDF allowed (${file.originalname})`), ok);
  },
});

function parseExpense(body) {
  const amount = Number(String(body.amount ?? '').replace(/,/g, ''));
  if (!Number.isFinite(amount) || amount < 0) throw new HttpError(400, 'Enter a valid amount');
  if (amount > 999999999999) throw new HttpError(400, 'Amount is too large');
  const date = isDate(body.expense_date) ? body.expense_date : null;
  if (!date) throw new HttpError(400, 'Select a valid date');
  const categoryId = body.category_id ? toId(body.category_id) : null;
  const description = String(body.description ?? '').trim().slice(0, 5000);
  return { amount: Math.round(amount * 100) / 100, date, categoryId, description };
}

function safeName(name) {
  const base = path.basename(String(name || 'file')).replace(/[^\w.\- ()]+/g, '_').slice(-120);
  return base || 'file';
}

async function storeFiles(expenseId, companyId, date, files) {
  if (!files || !files.length) return [];
  const [y, m] = date.split('-');
  const saved = await Promise.all(files.map(async (f) => {
    const name = safeName(Buffer.from(f.originalname, 'latin1').toString('utf8'));
    const ext = (path.extname(name) || (f.mimetype === 'application/pdf' ? '.pdf' : '.jpg')).toLowerCase();
    const key = `expenses/c${companyId}/${y}/${m}/e${expenseId}-${crypto.randomBytes(6).toString('hex')}${ext}`;
    await r2.upload(key, f.buffer, f.mimetype);
    return [expenseId, key, name, f.mimetype, f.size];
  }));
  await db.query(
    'INSERT INTO attachments (expense_id, storage_key, file_name, mime_type, size_bytes) VALUES ?', [saved]);
  return saved;
}

async function loadExpense(id) {
  const [exp] = await db.query(`
    SELECT e.*, c.name AS category_name, c.icon AS category_icon, c.color AS category_color, co.name AS company_name
    FROM expenses e
    LEFT JOIN categories c ON c.id = e.category_id
    JOIN companies co ON co.id = e.company_id
    WHERE e.id = ?`, [id]);
  if (!exp) throw new HttpError(404, 'Expense not found');
  exp.attachments = await db.query(
    'SELECT id, file_name, mime_type, size_bytes, created_at FROM attachments WHERE expense_id = ? ORDER BY id', [id]);
  return exp;
}

// ---- list for a company ----
router.get('/companies/:cid/expenses', ah(async (req, res) => {
  const cid = toId(req.params.cid);
  const where = ['e.company_id = ?'];
  const params = [cid];
  if (isDate(req.query.from)) { where.push('e.expense_date >= ?'); params.push(req.query.from); }
  if (isDate(req.query.to)) { where.push('e.expense_date <= ?'); params.push(req.query.to); }
  if (req.query.category_id) { where.push('e.category_id = ?'); params.push(toId(req.query.category_id)); }
  if (req.query.q) { where.push('e.description LIKE ?'); params.push(`%${String(req.query.q).slice(0, 100)}%`); }
  const rows = await db.query(`
    SELECT e.id, e.expense_date, e.amount, e.description, e.category_id,
      c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
      (SELECT COUNT(*) FROM attachments a WHERE a.expense_id = e.id) AS file_count,
      (SELECT a.id FROM attachments a WHERE a.expense_id = e.id AND a.mime_type LIKE 'image/%' ORDER BY a.id LIMIT 1) AS thumb_id
    FROM expenses e LEFT JOIN categories c ON c.id = e.category_id
    WHERE ${where.join(' AND ')}
    ORDER BY e.expense_date DESC, e.id DESC
    LIMIT 2000`, params);
  const total = rows.reduce((s, r) => s + Number(r.amount), 0);
  res.json({ items: rows, total: Math.round(total * 100) / 100, count: rows.length });
}));

router.get('/expenses/:id', ah(async (req, res) => {
  res.json(await loadExpense(toId(req.params.id)));
}));

// ---- create ----
router.post('/companies/:cid/expenses', upload.array('files', MAX_FILES), ah(async (req, res) => {
  const cid = toId(req.params.cid);
  const [co] = await db.query('SELECT id FROM companies WHERE id = ?', [cid]);
  if (!co) throw new HttpError(404, 'Company not found');
  const e = parseExpense(req.body);
  if (req.files?.length && !r2.isConfigured(await r2.config())) {
    throw new HttpError(400, 'Cloud storage is not set up. Go to Settings → Cloud Storage (R2) to upload files.');
  }
  const r = await db.query(
    'INSERT INTO expenses (company_id, category_id, expense_date, amount, description) VALUES (?,?,?,?,?)',
    [cid, e.categoryId, e.date, e.amount, e.description]);
  try {
    await storeFiles(r.insertId, cid, e.date, req.files);
  } catch (err) {
    await db.query('DELETE FROM expenses WHERE id = ?', [r.insertId]);
    throw new HttpError(502, 'Upload failed: ' + err.message);
  }
  res.status(201).json(await loadExpense(r.insertId));
}));

// ---- update ----
router.put('/expenses/:id', upload.array('files', MAX_FILES), ah(async (req, res) => {
  const id = toId(req.params.id);
  const [old] = await db.query('SELECT company_id FROM expenses WHERE id = ?', [id]);
  if (!old) throw new HttpError(404, 'Expense not found');
  const e = parseExpense(req.body);
  await db.query('UPDATE expenses SET category_id = ?, expense_date = ?, amount = ?, description = ? WHERE id = ?',
    [e.categoryId, e.date, e.amount, e.description, id]);

  let remove = [];
  try { remove = JSON.parse(req.body.remove_ids || '[]').map(Number).filter(Number.isInteger); } catch { /* ignore */ }
  if (remove.length) {
    const rows = await db.query('SELECT id, storage_key FROM attachments WHERE expense_id = ? AND id IN (?)', [id, remove]);
    if (rows.length) {
      await db.query('DELETE FROM attachments WHERE id IN (?)', [rows.map((r) => r.id)]);
      r2.removeMany(rows.map((r) => r.storage_key));
    }
  }
  if (req.files?.length) {
    try { await storeFiles(id, old.company_id, e.date, req.files); } catch (err) {
      throw new HttpError(502, 'Saved, but file upload failed: ' + err.message);
    }
  }
  res.json(await loadExpense(id));
}));

router.delete('/expenses/:id', ah(async (req, res) => {
  const id = toId(req.params.id);
  const files = await db.query('SELECT storage_key FROM attachments WHERE expense_id = ?', [id]);
  const r = await db.query('DELETE FROM expenses WHERE id = ?', [id]);
  if (!r.affectedRows) throw new HttpError(404, 'Expense not found');
  r2.removeMany(files.map((f) => f.storage_key));
  res.json({ ok: true });
}));

// ---- attachments ----
async function getAttachment(id) {
  const [a] = await db.query('SELECT * FROM attachments WHERE id = ?', [toId(id)]);
  if (!a) throw new HttpError(404, 'File not found');
  return a;
}

router.get('/attachments/:id/file', ah(async (req, res) => {
  const a = await getAttachment(req.params.id);
  res.set('Cache-Control', 'private, max-age=1800');
  res.redirect(302, await r2.urlFor(a.storage_key, 3600, a.file_name));
}));

router.get('/attachments/:id/link', ah(async (req, res) => {
  const a = await getAttachment(req.params.id);
  const cfg = await r2.config();
  res.json({
    url: await r2.urlFor(a.storage_key, 604800, a.file_name),
    permanent: !!cfg.publicUrl,
    expires_in_days: cfg.publicUrl ? null : 7,
  });
}));

router.delete('/attachments/:id', ah(async (req, res) => {
  const a = await getAttachment(req.params.id);
  await db.query('DELETE FROM attachments WHERE id = ?', [a.id]);
  r2.removeMany([a.storage_key]);
  res.json({ ok: true });
}));

module.exports = router;
