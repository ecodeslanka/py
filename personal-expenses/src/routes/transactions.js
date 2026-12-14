const router = require('express').Router();
const db = require('../db');
const { ah, HttpError, isDate, toId } = require('../util');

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

const SELECT = `SELECT t.id, t.type, t.amount, t.tx_date, t.note, t.category_id,
    c.name AS category_name, c.icon AS category_icon, c.color AS category_color
  FROM pm_transactions t LEFT JOIN pm_categories c ON c.id = t.category_id`;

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

router.post('/', ah(async (req, res) => {
  const t = await parse(req);
  const r = await db.query('INSERT INTO pm_transactions (user_id, type, category_id, amount, tx_date, note) VALUES (?,?,?,?,?,?)',
    [req.user.id, t.type, t.categoryId, t.amount, t.date, t.note]);
  const [row] = await db.query(`${SELECT} WHERE t.id = ?`, [r.insertId]);
  res.status(201).json(row);
}));

router.put('/:id', ah(async (req, res) => {
  const id = toId(req.params.id);
  const t = await parse(req);
  const r = await db.query('UPDATE pm_transactions SET type = ?, category_id = ?, amount = ?, tx_date = ?, note = ? WHERE id = ? AND user_id = ?',
    [t.type, t.categoryId, t.amount, t.date, t.note, id, req.user.id]);
  if (!r.affectedRows) throw new HttpError(404, 'Record not found');
  const [row] = await db.query(`${SELECT} WHERE t.id = ?`, [id]);
  res.json(row);
}));

router.delete('/:id', ah(async (req, res) => {
  const r = await db.query('DELETE FROM pm_transactions WHERE id = ? AND user_id = ?', [toId(req.params.id), req.user.id]);
  if (!r.affectedRows) throw new HttpError(404, 'Record not found');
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
