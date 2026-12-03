const router = require('express').Router();
const db = require('../db');
const { ah, HttpError, cleanName, toId } = require('../util');

const cleanIcon = (v) => (String(v || '').trim() || '📁').slice(0, 16);
const cleanColor = (v) => (/^#[0-9a-fA-F]{6}$/.test(v || '') ? v : '#2563eb');

router.get('/', ah(async (req, res) => {
  res.json(await db.query(`
    SELECT c.*, (SELECT COUNT(*) FROM expenses e WHERE e.category_id = c.id) AS expense_count
    FROM categories c ORDER BY c.is_default DESC, c.sort_order, c.name`));
}));

router.post('/', ah(async (req, res) => {
  const name = cleanName(req.body.name, 100);
  const [{ m }] = await db.query('SELECT COALESCE(MAX(sort_order),0)+1 AS m FROM categories');
  const r = await db.query('INSERT INTO categories (name, icon, color, sort_order) VALUES (?,?,?,?)',
    [name, cleanIcon(req.body.icon), cleanColor(req.body.color), m]);
  if (req.body.is_default) await setDefault(r.insertId);
  res.status(201).json({ id: r.insertId });
}));

router.put('/:id', ah(async (req, res) => {
  const id = toId(req.params.id);
  const r = await db.query('UPDATE categories SET name = ?, icon = ?, color = ? WHERE id = ?',
    [cleanName(req.body.name, 100), cleanIcon(req.body.icon), cleanColor(req.body.color), id]);
  if (!r.affectedRows) throw new HttpError(404, 'Category not found');
  if (req.body.is_default) await setDefault(id);
  res.json({ ok: true });
}));

router.post('/:id/default', ah(async (req, res) => {
  await setDefault(toId(req.params.id));
  res.json({ ok: true });
}));

router.delete('/:id', ah(async (req, res) => {
  const id = toId(req.params.id);
  const [cat] = await db.query('SELECT is_default FROM categories WHERE id = ?', [id]);
  if (!cat) throw new HttpError(404, 'Category not found');
  const [{ n }] = await db.query('SELECT COUNT(*) AS n FROM categories');
  if (n <= 1) throw new HttpError(400, 'You need at least one category');
  await db.query('DELETE FROM categories WHERE id = ?', [id]);
  if (cat.is_default) {
    const [first] = await db.query('SELECT id FROM categories ORDER BY sort_order, id LIMIT 1');
    if (first) await setDefault(first.id);
  }
  res.json({ ok: true });
}));

async function setDefault(id) {
  await db.query('UPDATE categories SET is_default = (id = ?)', [id]);
}

module.exports = router;
