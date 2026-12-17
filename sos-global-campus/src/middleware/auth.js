const db = require('../db');

async function loadIdentity(req, res, next) {
  try {
    res.locals.user = null; res.locals.student = null; res.locals.perms = [];
    if (req.session.userId) {
      const u = await db.one(`SELECT u.*, r.name AS role_name, r.permissions, r.is_system, b.name AS branch_name FROM users u
        JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id WHERE u.id=? AND u.active=1`, [req.session.userId]);
      if (u) {
        try { u.perms = JSON.parse(u.permissions); } catch { u.perms = []; }
        if (u.is_system) u.perms = Object.keys(require('../helpers').PERMISSIONS);
        req.user = u; res.locals.user = u; res.locals.perms = u.perms;
      } else delete req.session.userId;
    } else if (req.session.studentId) {
      const s = await db.one(`SELECT s.*, b.name AS branch_name, c.name AS class_name FROM students s
        LEFT JOIN branches b ON b.id=s.branch_id LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=? AND s.status='active'`, [req.session.studentId]);
      if (s) { req.student = s; res.locals.student = s; } else delete req.session.studentId;
    }
    res.locals.can = (p) => !!(req.user && req.user.perms.includes(p));
    res.locals.canStats = !!(req.user && req.user.perms.includes('stats.view'));
    res.locals.canContact = !!(req.user && req.user.perms.includes('students.contact'));
    next();
  } catch (e) { next(e); }
}

function requireUser(req, res, next) {
  if (!req.user) return res.redirect(req.student ? '/portal' : '/login?next=' + encodeURIComponent(req.originalUrl));
  next();
}
function requireStudent(req, res, next) {
  if (!req.student) return res.redirect(req.user ? '/admin' : '/login?next=' + encodeURIComponent(req.originalUrl));
  next();
}
function can(...perms) {
  return (req, res, next) => {
    if (!req.user) return res.redirect(req.student ? '/portal' : '/login'); // students never see a 403
    if (perms.some(p => req.user.perms.includes(p))) return next();
    res.status(403).render('error', { title: 'No permission', message: 'Your staff role does not have permission to open this page. Ask the administrator to add it in Users & Roles.', code: 403 });
  };
}
/** Branch scoping: users tied to a branch only see that branch's data */
function branchScope(req, alias = 's') {
  if (req.user && req.user.branch_id) return [` AND ${alias}.branch_id = ${Number(req.user.branch_id)}`, req.user.branch_id];
  return ['', null];
}

module.exports = { loadIdentity, requireUser, requireStudent, can, branchScope };
