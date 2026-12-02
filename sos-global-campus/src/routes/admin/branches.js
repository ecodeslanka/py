const db = require('../../db');
const { normalizeMobile } = require('../../helpers');

module.exports = (router, can) => {
  router.get('/branches', can('branches.manage'), async (req, res, next) => {
    try {
      const rows = await db.query(`SELECT b.*, (SELECT COUNT(*) FROM students s WHERE s.branch_id=b.id AND s.status='active') students,
        (SELECT COUNT(*) FROM classes c WHERE c.branch_id=b.id AND c.active=1) classes FROM branches b ORDER BY b.name`);
      res.render('admin/branches', { title: 'Branches', rows });
    } catch (e) { next(e); }
  });

  router.post('/branches/save', can('branches.manage'), async (req, res, next) => {
    try {
      const b = req.body;
      const code = String(b.code || '').trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
      if (!b.name || !code) throw new Error('Branch name and code are required');
      const data = { name: b.name.trim(), code, mobile: normalizeMobile(b.mobile) ? '0' + normalizeMobile(b.mobile) : null, address: b.address || null, map_url: b.map_url || null, active: b.active === '0' ? 0 : 1 };
      const dup = await db.one('SELECT id FROM branches WHERE code=? AND id<>?', [code, Number(b.id) || 0]);
      if (dup) throw new Error('Branch code already used');
      if (b.id) await db.update('branches', data, 'id=?', [b.id]); else await db.insert('branches', data);
      req.flash('success', 'Branch saved');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/branches');
  });

  router.post('/branches/:id/delete', can('branches.manage'), async (req, res) => {
    const [r] = await db.query('SELECT COUNT(*) n FROM students WHERE branch_id=?', [req.params.id]);
    if (r.n > 0) { req.flash('error', 'This branch has students. Deactivate it instead.'); return res.redirect('/admin/branches'); }
    await db.query('DELETE FROM branches WHERE id=?', [req.params.id]);
    req.flash('success', 'Branch deleted');
    res.redirect('/admin/branches');
  });
};
