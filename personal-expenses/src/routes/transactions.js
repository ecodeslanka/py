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
const files = upload.array('files', MAX_FILES);

function safeName(name) {
  const base = path.basename(String(name || 'file')).replace(/[^\w.\- ()]+/g, '_').slice(-120);
  return base || 'file';
}

async function storeFiles(userId, txId, date, list) {
  if (!list || !list.length) return;
  const [y, m] = date.split('-');
  const rows = await Promise.all(list.map(async (f) => {
    const name = safeName(Buffer.from(f.originalname, 'latin1').toString('utf8'));
    const ext = (path.extname(name) || (f.mimetype === 'application/pdf' ? '.pdf' : '.jpg')).toLowerCase();
    const key = `personal/u${userId}/${y}/${m}/t${txId}-${crypto.randomBytes(8).toString('hex')}${ext}`;
    await r2.upload(key, f.buffer, f.mimetype);
    return [userId, txId, key, name, f.mimetype, f.size];
  }));
  await db.query('INSERT INTO pm_attachments (user_id, transaction_id, storage_key, file_name, mime_type, size_bytes) VALUES ?', [rows]);
}

async function loadTx(id, userId) {
  const [row] = await db.query(`${SELECT_ONE} WHERE t.id = ? AND t.user_id = ?`, [id, userId]);
  if (!row) throw new HttpError(404, 'Record not found');
  row.attachments = await db.query('SELECT id, file_name, mime_type, size_bytes FROM pm_attachments WHERE transaction_id = ? ORDER BY id', [id]);
  return row;
}

async function parse(req) {
  const b = req.body || {};
  const type = ['expense', 'income'].includes(b.type) ? b.type : null;
  if (!type) throw new HttpError(400, 'Choose expense or income');
  const amount = Number(String(b.amount ?? '').replace(/,/g, ''));
  if (!Number.isFinite(amount) || amount <= 0 || amount > 999999999999) throw new HttpError(400, 'Enter a valid amount');
  if (!isDate(b.tx_date)) throw new HttpError(400, 'Select a valid date');
  let categoryId = null;
  if (b.category_id) {
    categoryId = toId(b.category_id);
    const [c] = await db.query('SELECT type FROM pm_categories WHERE id = ? AND user_id = ?', [categoryId, req.user.id]);
    if (!c) throw new HttpError(400, 'Category not found');
    if (c.type !== type) throw new HttpError(400, 'Category does not match the type');
  }
  return { type, amount: Math.round(amount * 100) / 100, date: b.tx_date, categoryId, note: String(b.note || '').trim().slice(0, 500) };
}

const SELECT_ONE = `SELECT t.id, t.type, t.amount, t.tx_date, t.note, t.category_id,
    c.name AS category_name, c.icon AS category_icon, c.color AS category_color
  FROM pm_transactions t LEFT JOIN pm_categories c ON c.id = t.category_id`;
const SELECT = SELECT_ONE.replace(' FROM pm_transactions', `,
    (SELECT COUNT(*) FROM pm_attachments a WHERE a.transaction_id = t.id) AS file_count
  FROM pm_transactions`);

router.get('/', ah(async (req, res) => {
  const where = ['t.user_id = ?']; const params = [req.user.id];
  if (isDate(req.query.from)) { where.push('t.tx_date >= ?'); params.push(req.query.from); }
  if (isDate(req.query.to)) { where.push('t.tx_date <= ?'); params.push(req.query.to); }
  if (['expense', 'income'].includes(req.query.type)) { where.push('t.type = ?'); params.push(req.query.type); }
  if (req.query.category_id === 'none') where.push('t.category_id IS NULL');
  else if (req.query.category_id) { where.push('t.category_id = ?'); params.push(toId(req.query.category_id)); }
  if (req.query.q) { where.push('t.note LIKE ?'); params.push(`%${String(req.query.q).slice(0, 100)}%`); }
  const items = await db.query(`${SELECT} WHERE ${where.join(' AND ')} ORDER BY t.tx_date DESC, t.id DESC LIMIT 3000`, params);
  let expense = 0; let income = 0;
  for (const i of items) { if (i.type === 'expense') expense += Number(i.amount); else income += Number(i.amount); }
  const r2 = (n) => Math.round(n * 100) / 100;
  res.json({ items, expense: r2(expense), income: r2(income), balance: r2(income - expense) });
}));

router.get('/:id(\\d+)', ah(async (req, res) => {
  res.json(await loadTx(toId(req.params.id), req.user.id));
}));

router.post('/', files, ah(async (req, res) => {
  const t = await parse(req);
  if (req.files?.length && !r2.isConfigured(await r2.config())) {
    throw new HttpError(400, 'Cloud storage is not set up yet, so files cannot be uploaded (Me → Cloud storage).');
  }
  const r = await db.query('INSERT INTO pm_transactions (user_id, type, category_id, amount, tx_date, note) VALUES (?,?,?,?,?,?)',
    [req.user.id, t.type, t.categoryId, t.amount, t.date, t.note]);
  try {
    await storeFiles(req.user.id, r.insertId, t.date, req.files);
  } catch (err) {
    await db.query('DELETE FROM pm_transactions WHERE id = ?', [r.insertId]);
    throw new HttpError(502, 'Upload failed: ' + err.message);
  }
  res.status(201).json(await loadTx(r.insertId, req.user.id));
}));

router.put('/:id(\\d+)', files, ah(async (req, res) => {
  const id = toId(req.params.id);
  const t = await parse(req);
  const r = await db.query('UPDATE pm_transactions SET type = ?, category_id = ?, amount = ?, tx_date = ?, note = ? WHERE id = ? AND user_id = ?',
    [t.type, t.categoryId, t.amount, t.date, t.note, id, req.user.id]);
  if (!r.affectedRows) throw new HttpError(404, 'Record not found');
  let remove = [];
  try { remove = JSON.parse(req.body.remove_ids || '[]').map(Number).filter(Number.isInteger); } catch { /* ignore */ }
  if (remove.length) {
    const rows = await db.query('SELECT id, storage_key FROM pm_attachments WHERE transaction_id = ? AND user_id = ? AND id IN (?)', [id, req.user.id, remove]);
    if (rows.length) {
      await db.query('DELETE FROM pm_attachments WHERE id IN (?)', [rows.map((x) => x.id)]);
      r2.removeMany(rows.map((x) => x.storage_key));
    }
  }
  if (req.files?.length) {
    try { await storeFiles(req.user.id, id, t.date, req.files); } catch (err) {
      throw new HttpError(502, 'Saved, but file upload failed: ' + err.message);
    }
  }
  res.json(await loadTx(id, req.user.id));
}));

router.delete('/:id(\\d+)', ah(async (req, res) => {
  const id = toId(req.params.id);
  const filesToGo = await db.query('SELECT storage_key FROM pm_attachments WHERE transaction_id = ? AND user_id = ?', [id, req.user.id]);
  const r = await db.query('DELETE FROM pm_transactions WHERE id = ? AND user_id = ?', [id, req.user.id]);
  if (!r.affectedRows) throw new HttpError(404, 'Record not found');
  r2.removeMany(filesToGo.map((f) => f.storage_key));
  res.json({ ok: true });
}));

// Totals per category for the charts page
router.get('/stats', ah(async (req, res) => {
  const where = ['t.user_id = ?']; const params = [req.user.id];
  if (isDate(req.query.from)) { where.push('t.tx_date >= ?'); params.push(req.query.from); }
  if (isDate(req.query.to)) { where.push('t.tx_date <= ?'); params.push(req.query.to); }
  const rows = await db.query(`
    SELECT t.type, t.category_id, c.name, c.icon, c.color, SUM(t.amount) AS total, COUNT(*) AS count
    FROM pm_transactions t LEFT JOIN pm_categories c ON c.id = t.category_id
    WHERE ${where.join(' AND ')}
    GROUP BY t.type, t.category_id, c.name, c.icon, c.color
    ORDER BY total DESC`, params);
  const out = { expense: { total: 0, categories: [] }, income: { total: 0, categories: [] } };
  for (const r of rows) {
    const g = out[r.type];
    g.total += Number(r.total);
    g.categories.push({
      id: r.category_id, name: r.name || 'Uncategorized', icon: r.icon || 'grid', color: r.color || '#9e9e9e',
      total: Math.round(Number(r.total) * 100) / 100, count: Number(r.count),
    });
  }
  out.expense.total = Math.round(out.expense.total * 100) / 100;
  out.income.total = Math.round(out.income.total * 100) / 100;
  res.json(out);
}));

module.exports = router;
