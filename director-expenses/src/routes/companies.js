const router = require('express').Router();
const db = require('../db');
const r2 = require('../r2');
const { ah, HttpError, cleanName, toId } = require('../util');

router.get('/', ah(async (req, res) => {
  const rows = await db.query(`
    SELECT c.id, c.name, c.created_at,
      COUNT(e.id) AS expense_count,
      COALESCE(SUM(e.amount),0) AS total,
      COALESCE(SUM(CASE WHEN e.expense_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01') THEN e.amount END),0) AS month_total,
      MAX(e.expense_date) AS last_date
    FROM companies c LEFT JOIN expenses e ON e.company_id = c.id
    GROUP BY c.id ORDER BY c.name`);
  res.json(rows);
}));

router.get('/:id', ah(async (req, res) => {
  const [row] = await db.query('SELECT * FROM companies WHERE id = ?', [toId(req.params.id)]);
  if (!row) throw new HttpError(404, 'Company not found');
  res.json(row);
}));

router.post('/', ah(async (req, res) => {
  const name = cleanName(req.body.name);
  const r = await db.query('INSERT INTO companies (name) VALUES (?)', [name]);
  res.status(201).json({ id: r.insertId, name });
}));

router.put('/:id', ah(async (req, res) => {
  const id = toId(req.params.id);
  const name = cleanName(req.body.name);
  const r = await db.query('UPDATE companies SET name = ? WHERE id = ?', [name, id]);
  if (!r.affectedRows) throw new HttpError(404, 'Company not found');
  res.json({ id, name });
}));

router.delete('/:id', ah(async (req, res) => {
  const id = toId(req.params.id);
  const files = await db.query(
    'SELECT a.storage_key FROM attachments a JOIN expenses e ON e.id = a.expense_id WHERE e.company_id = ?', [id]);
  const r = await db.query('DELETE FROM companies WHERE id = ?', [id]);
  if (!r.affectedRows) throw new HttpError(404, 'Company not found');
  r2.removeMany(files.map((f) => f.storage_key));
  res.json({ ok: true });
}));

module.exports = router;
