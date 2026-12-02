// Web Push (works like mobile app push notifications once the portal is installed / allowed)
const webpush = require('web-push');
const settings = require('./settings');
const db = require('../db');

async function keys() {
  const s = await settings.all();
  if (s.vapid_public && s.vapid_private) return { publicKey: s.vapid_public, privateKey: s.vapid_private, email: s.email };
  const k = webpush.generateVAPIDKeys();
  await settings.set({ vapid_public: k.publicKey, vapid_private: k.privateKey });
  return { ...k, email: s.email };
}

async function publicKey() { return (await keys()).publicKey; }

async function subscribe(ownerType, ownerId, sub) {
  if (!sub || !sub.endpoint || !sub.keys) throw new Error('Bad subscription');
  await db.query(
    `INSERT INTO push_subscriptions (owner_type, owner_id, endpoint, p256dh, auth) VALUES (?,?,?,?,?)
     ON DUPLICATE KEY UPDATE owner_type=VALUES(owner_type), owner_id=VALUES(owner_id), p256dh=VALUES(p256dh), auth=VALUES(auth)`,
    [ownerType, ownerId, sub.endpoint, sub.keys.p256dh, sub.keys.auth]);
}

/** payload: {title, body, image, url, tag} ; targets: rows of push_subscriptions */
async function sendTo(subs, payload) {
  if (!subs.length) return 0;
  const k = await keys();
  const mail = (k.email && k.email.includes('@')) ? 'mailto:' + k.email : 'mailto:admin@example.com';
  webpush.setVapidDetails(mail, k.publicKey, k.privateKey);
  let sent = 0;
  const data = JSON.stringify(payload);
  await Promise.all(subs.map(async (s) => {
    try {
      await webpush.sendNotification({ endpoint: s.endpoint, keys: { p256dh: s.p256dh, auth: s.auth } }, data, { TTL: 86400 });
      sent++;
    } catch (e) {
      if (e.statusCode === 404 || e.statusCode === 410) await db.query('DELETE FROM push_subscriptions WHERE id=?', [s.id]);
    }
  }));
  return sent;
}

async function toStudents(studentIds, payload) {
  if (!studentIds.length) return 0;
  const subs = await db.query(`SELECT * FROM push_subscriptions WHERE owner_type='student' AND owner_id IN (?)`, [studentIds]);
  return sendTo(subs, payload);
}
async function toUsers(userIds, payload) {
  if (!userIds.length) return 0;
  const subs = await db.query(`SELECT * FROM push_subscriptions WHERE owner_type='user' AND owner_id IN (?)`, [userIds]);
  return sendTo(subs, payload);
}

module.exports = { keys, publicKey, subscribe, toStudents, toUsers };
