const db = require('../../db');
const { token } = require('../../helpers');
const notify = require('../../services/notify');

// Registration links: students who register through a link are marked as "shareable income"
// (when the link says so) and can be pre-set to a branch / class.
module.exports = (router, can) => {
  router.get('/reg-links', can('students.manage'), async (req, res, next) => {
    try {
      const bw = req.user.branch_id ? ' WHERE (l.branch_id=' + Number(req.user.branch_id) + ' OR l.branch_id IS NULL)' : '';
      const rows = await db.query(`SELECT l.*, b.name branch_name, c.name class_name, u.name staff,
          (SELECT COUNT(*) FROM students s WHERE s.reg_link_id=l.id) students
        FROM reg_links l LEFT JOIN branches b ON b.id=l.branch_id LEFT JOIN classes c ON c.id=l.class_id LEFT JOIN users u ON u.id=l.created_by${bw} ORDER BY l.active DESC, l.id DESC`);
      const branches = await db.query('SELECT * FROM branches WHERE active=1 ORDER BY name');
      const classes = await db.query('SELECT id, name, class_type, branch_id FROM classes WHERE active=1 ORDER BY name');
      res.render('admin/reg-links', { title: 'Registration links', rows, branches: req.user.branch_id ? branches.filter(b => b.id === req.user.branch_id) : branches, classes, base: notify.baseUrl(res.locals.S), active: 'students' });
    } catch (e) { next(e); }
  });

  router.post('/reg-links/save', can('students.manage'), async (req, res) => {
    const b = req.body;
    try {
      const label = String(b.label || '').trim();
      if (!label) throw new Error('Give the link a name (e.g. "Facebook ad – Jan" or "Partner school")');
      const data = { label: label.slice(0, 150), shareable: b.shareable === '1' ? 1 : 0, class_type: null, branch_id: null, class_id: null,
        max_uses: Number(b.max_uses) > 0 ? Number(b.max_uses) : null, expires_on: /^\d{4}-\d{2}-\d{2}$/.test(b.expires_on || '') ? b.expires_on : null };
      if (b.class_id) {
        const c = await db.one('SELECT * FROM classes WHERE id=?', [b.class_id]);
        if (!c) throw new Error('Class not found');
        data.class_id = c.id; data.class_type = c.class_type; data.branch_id = c.branch_id || null;
      } else {
        if (b.class_type === 'online' || b.class_type === 'physical') data.class_type = b.class_type;
        if (data.class_type !== 'online' && b.branch_id) { data.branch_id = Number(b.branch_id); data.class_type = 'physical'; }
      }
      if (req.user.branch_id && data.class_type !== 'online') { data.branch_id = req.user.branch_id; data.class_type = 'physical'; }
      if (Number(b.id)) { await db.update('reg_links', data, 'id=?', [b.id]); req.flash('success', 'Link updated'); }
      else { data.token = token(8); data.created_by = req.user.id; await db.insert('reg_links', data); req.flash('success', 'Registration link created — copy it and share it'); }
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/reg-links');
  });

  router.post('/reg-links/:id/toggle', can('students.manage'), async (req, res) => {
    await db.query('UPDATE reg_links SET active=1-active WHERE id=?', [req.params.id]);
    req.flash('success', 'Link updated');
    res.redirect('/admin/reg-links');
  });

  router.post('/reg-links/:id/delete', can('students.manage'), async (req, res) => {
    const [r] = await db.query('SELECT COUNT(*) n FROM students WHERE reg_link_id=?', [req.params.id]);
    if (r.n > 0) { await db.query('UPDATE reg_links SET active=0 WHERE id=?', [req.params.id]); req.flash('success', 'Students registered through this link, so it was turned off instead of deleted.'); }
    else { await db.query('DELETE FROM reg_links WHERE id=?', [req.params.id]); req.flash('success', 'Link deleted'); }
    res.redirect('/admin/reg-links');
  });
};
