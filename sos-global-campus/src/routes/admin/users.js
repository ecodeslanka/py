const bcrypt = require('bcryptjs');
const db = require('../../db');
const { PERMISSIONS, normalizeMobile, isValidLKMobile } = require('../../helpers');
const settings = require('../../services/settings');
const notify = require('../../services/notify');

async function saveClasses(uid, v) {
  const ids = [].concat(v || []).map(Number).filter(Boolean);
  await db.query('DELETE FROM teacher_classes WHERE user_id=?', [uid]);
  for (const c of new Set(ids)) await db.query('INSERT IGNORE INTO teacher_classes (user_id, class_id) VALUES (?,?)', [uid, c]);
}

module.exports = (router, can) => {
  router.get('/users', can('users.manage'), async (req, res, next) => {
    try {
      const users = await db.query('SELECT u.*, r.name role_name, b.name branch_name FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id ORDER BY u.id');
      const roles = await db.query('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id=r.id AND u.username NOT LIKE \'%\\\\_del%\') users FROM roles r ORDER BY r.id');
      roles.forEach(r => { try { r.perms = JSON.parse(r.permissions); } catch { r.perms = []; } });
      const branches = await db.query('SELECT * FROM branches ORDER BY name');
      const classes = await db.query('SELECT c.id, c.name, c.class_type, b.name branch_name FROM classes c LEFT JOIN branches b ON b.id=c.branch_id WHERE c.active=1 ORDER BY c.class_type, c.name');
      const tc = await db.query('SELECT user_id, class_id FROM teacher_classes');
      const assignedBy = {}; tc.forEach(r => { (assignedBy[r.user_id] = assignedBy[r.user_id] || []).push(r.class_id); });
      res.render('admin/users', { title: 'Users & roles', users, roles, branches, classes, assignedBy, PERMISSIONS });
    } catch (e) { next(e); }
  });

  router.post('/users/save', can('users.manage'), async (req, res) => {
    const b = req.body;
    try {
      if (!b.name || !b.username) throw new Error('Name and username are required');
      const dup = await db.one('SELECT id FROM users WHERE username=? AND id<>?', [b.username.trim(), Number(b.id) || 0]);
      if (dup) throw new Error('Username already exists');
      const data = { name: b.name.trim(), username: b.username.trim(), role_id: Number(b.role_id), branch_id: Number(b.branch_id) || null, mobile: b.mobile || null, whatsapp: null, email: b.email || null, active: b.active === '0' ? 0 : 1 };
      const wa = (b.whatsapp || '').trim() ? normalizeMobile(b.whatsapp) : '';
      if (wa && !isValidLKMobile(wa)) throw new Error('Enter a valid WhatsApp number (07XXXXXXXX) or leave it empty');
      data.whatsapp = wa || null;
      if (b.password) { if (b.password.length < 6) throw new Error('Password must be at least 6 characters'); data.password_hash = await bcrypt.hash(b.password, 10); }
      if (Number(b.id) === req.user.id) { data.active = 1; }
      let uid = Number(b.id) || 0;
      if (b.id) await db.update('users', data, 'id=?', [b.id]);
      else {
        if (!b.password) throw new Error('Password is required');
        uid = await db.insert('users', data);
        await saveClasses(uid, b.class_ids);
        if (b.inform === '1') {
          const s = await settings.all();
          const text = `Welcome to ${s.institute_name}, ${data.name}!\nYour staff login:\nUsername: ${data.username}\nPassword: ${b.password}\nLogin: ${notify.baseUrl(s)}/login\nPlease change your password after logging in.`;
          const to = data.mobile || data.whatsapp;
          if (to || data.whatsapp) notify.sendBoth(data.mobile, data.whatsapp, text).catch(() => {});
          req.flash('success', 'User saved. Login details sent by SMS & WhatsApp.');
          return res.redirect('/admin/users');
        }
      }
      await saveClasses(uid, b.class_ids);
      req.flash('success', 'User saved');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/users');
  });

  router.post('/users/:id/delete', can('users.manage'), async (req, res) => {
    if (Number(req.params.id) === req.user.id) { req.flash('error', 'You cannot delete yourself'); return res.redirect('/admin/users'); }
    await require('../../services/audit').log(req, 'delete', 'user', req.params.id, 'Removed staff user #' + req.params.id, null);
    await db.query('UPDATE users SET active=0, username=CONCAT(username, \'_del\', id) WHERE id=?', [req.params.id]);
    req.flash('success', 'User removed');
    res.redirect('/admin/users');
  });

  router.post('/roles/save', can('users.manage'), async (req, res) => {
    const b = req.body;
    try {
      if (!b.name) throw new Error('Role name is required');
      const perms = [].concat(b.perms || []).filter(p => PERMISSIONS[p]);
      if (b.id) {
        const r = await db.one('SELECT * FROM roles WHERE id=?', [b.id]);
        if (r.is_system) throw new Error('The Super Admin role cannot be changed');
        await db.update('roles', { name: b.name.trim(), permissions: JSON.stringify(perms) }, 'id=?', [b.id]);
      } else await db.insert('roles', { name: b.name.trim(), permissions: JSON.stringify(perms) });
      req.flash('success', 'Role saved');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/users#roles');
  });

  router.post('/roles/:id/delete', can('users.manage'), async (req, res) => {
    const r = await db.one('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id=r.id AND u.active=1) n FROM roles r WHERE id=?', [req.params.id]);
    if (!r || r.is_system || r.n > 0) req.flash('error', 'Role is in use or protected');
    else { await db.query('DELETE FROM roles WHERE id=?', [r.id]); req.flash('success', 'Role deleted'); }
    res.redirect('/admin/users#roles');
  });

  // Own account
  router.get('/account', async (req, res) => res.render('admin/account', { title: 'My account' }));
  router.post('/account', async (req, res) => {
    try {
      const u = await db.one('SELECT * FROM users WHERE id=?', [req.user.id]);
      if (!(await bcrypt.compare(req.body.current || '', u.password_hash))) throw new Error('Current password is incorrect');
      if ((req.body.password || '').length < 6 || req.body.password !== req.body.password2) throw new Error('New password must be 6+ characters and match');
      await db.update('users', { password_hash: await bcrypt.hash(req.body.password, 10) }, 'id=?', [u.id]);
      req.flash('success', 'Password changed');
    } catch (e) { req.flash('error', e.message); }
    res.redirect('/admin/account');
  });
};
