const db = require('../../db');
module.exports = (router, can) => {
  router.get('/audit', can('audit.view'), async (req, res, next) => {
    try {
      const w = ['1=1']; const p = [];
      if (req.query.entity) { w.push('entity=?'); p.push(req.query.entity); }
      if (req.query.action) { w.push('action=?'); p.push(req.query.action); }
      if (req.query.q) { w.push('(summary LIKE ? OR user_name LIKE ?)'); p.push('%' + req.query.q + '%', '%' + req.query.q + '%'); }
      const rows = await db.query(`SELECT id, user_name, action, entity, entity_id, summary, created_at, ip, (data IS NOT NULL) has_data FROM audit_log WHERE ${w.join(' AND ')} ORDER BY id DESC LIMIT 300`, p);
      const open = req.query.open ? await db.one('SELECT * FROM audit_log WHERE id=?', [req.query.open]) : null;
      let pretty = null; if (open && open.data) { try { pretty = JSON.stringify(JSON.parse(open.data), null, 2); } catch { pretty = open.data; } }
      res.render('admin/audit', { title: 'Activity log', rows, f: req.query, open, pretty });
    } catch (e) { next(e); }
  });
};
