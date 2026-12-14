const router = require('express').Router();
const db = require('../db');
const { ah, HttpError, toId } = require('../util');

const TYPES = ['expense', 'income'];
const clean = (b) => {
  const name = String(b.name || '').trim().replace(/\s+/g, ' ').slice(0, 60);
  if (!name) throw new HttpError(400, 'Enter a category name');
  const icon = /^[a-z0-9-]{1,30}$/.test(b.icon || '') ? b.icon : 'wallet';
  const color = /^#[0-9a-fA-F]{6}$/.test(b.color || '') ? b.color : '#f4736b';
  return { name, icon, color };
};

router.get('/', ah(async (req, res) => {
  res.json(await db.query(`
    SELECT c.id, c.type, c.name, c.icon, c.color,
      (SELECT COUNT(*) FROM pm_transactions t WHERE t.category_id = c.id) AS tx_count
    FROM pm_categories c WHERE c.user_id = ? ORDER BY c.type, c.sort_order, c.id`, [req.user.id]));
}));

router.post('/', ah(async (req, res) => {
  const type = TYPES.includes(req.body.type) ? req.body.type : null;
  if (!type) throw new HttpError(400, 'Choose expense or income');
  const c = clean(req.body);
  const [{ m }] = await db.query('SELECT COALESCE(MAX(sort_order),0)+1 AS m FROM pm_categories WHERE user_id = ?', [req.user.id]);
  const r = await db.query('INSERT INTO pm_categories (user_id, type, name, icon, color, sort_order) VALUES (?,?,?,?,?,?)',
    [req.user.id, type, c.name, c.icon, c.color, m]);
  res.status(201).json({ id: r.insertId, type, ...c });
}));

router.put('/:id', ah(async (req, res) => {
  const c = clean(req.body);
  const r = await db.query('UPDATE pm_categories SET name = ?, icon = ?, color = ? WHERE id = ? AND user_id = ?',
    [c.name, c.icon, c.color, toId(req.params.id), req.user.id]);
  if (!r.affectedRows) throw new HttpError(404, 'Category not found');
  res.json({ ok: true });
}));

router.delete('/:id', ah(async (req, res) => {
  const r = await db.query('DELETE FROM pm_categories WHERE id = ? AND user_id = ?', [toId(req.params.id), req.user.id]);
  if (!r.affectedRows) throw new HttpError(404, 'Category not found');
  res.json({ ok: true });
}));

module.exports = router;
