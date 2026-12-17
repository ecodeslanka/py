// Classes assigned to a staff user. Empty list = no restriction (everything in their branch).
const db = require('../db');
async function assigned(userId) {
  const rows = await db.query('SELECT class_id FROM teacher_classes WHERE user_id=?', [userId]);
  return rows.map(r => r.class_id);
}
/** SQL fragment + params limiting class alias `c` to the user's assigned classes (empty fragment when unrestricted) */
async function limit(userId, alias = 'c') {
  const ids = await assigned(userId);
  return ids.length ? [`${alias}.id IN (${ids.map(() => '?').join(',')})`, ids] : [null, []];
}
module.exports = { assigned, limit };
