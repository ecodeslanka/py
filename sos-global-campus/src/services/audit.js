// Activity / deletion log: who did what, with a copy of the data that was removed. Never throws.
const db = require('../db');
async function log(req, action, entity, entityId, summary, data) {
  try {
    const u = (req && req.user) || {};
    await db.insert('audit_log', {
      user_id: u.id || null, user_name: u.name || null, action: String(action).slice(0, 40), entity: String(entity).slice(0, 40),
      entity_id: entityId == null ? null : Number(entityId) || null, summary: String(summary || '').slice(0, 300),
      data: data == null ? null : JSON.stringify(data).slice(0, 60000), ip: req && req.ip ? String(req.ip).slice(0, 60) : null,
    });
  } catch (e) { console.error('[SOS] audit:', e.message); }
}
module.exports = { log };
