// Unified notifier: in-app notification + web push + SMS / WhatsApp / Email
const db = require('../db');
const settings = require('./settings');
const sms = require('./sms');
const wa = require('./whatsapp');
const email = require('./email');
const push = require('./push');
const { fill, absUrl } = require('../helpers');
const config = require('../config');

function baseUrl(s) { return ((s && s.app_url) || config.baseUrl || '').replace(/\/$/, ''); }

function audienceWhere(audience, targetId) {
  switch (audience) {
    case 'online': return ["status='active' AND class_type='online'", []];
    case 'physical': return ["status='active' AND class_type='physical'", []];
    case 'branch': return ["status='active' AND branch_id=?", [targetId]];
    case 'class': return ["status='active' AND class_id=?", [targetId]];
    case 'student': return ['id=?', [targetId]];
    case 'staff': return ['1=0', []];
    default: return ["status='active'", []];
  }
}

async function recipients(audience, targetId) {
  const [w, p] = audienceWhere(audience, targetId);
  return db.query(`SELECT id, student_id, name, mobile, whatsapp, email FROM students WHERE ${w}`, p);
}

/**
 * Create a notification visible in portals and push it.
 * n: {title, body, image, link, audience, target_id, category, sent_by}
 * channels: {sms:bool, whatsapp:bool}
 */
async function broadcast(n, channels = {}) {
  const id = await db.insert('notifications', {
    title: n.title, body: n.body || null, image: n.image || null, link: n.link || null,
    audience: n.audience || 'all', target_id: n.target_id || null, category: n.category || 'announcement', sent_by: n.sent_by || null,
  });
  const s = await settings.all();
  const url = n.link || '/portal/notifications?id=' + id;
  const payload = { title: n.title, body: (n.body || '').slice(0, 180), image: n.image ? absUrl(n.image, baseUrl(s)) : undefined, url, tag: 'n' + id, icon: '/img/icon-192.png' };
  let pushed = 0, smsRes = null, waCount = 0;
  if (n.audience === 'staff') {
    const users = await db.query('SELECT id FROM users WHERE active=1');
    pushed = await push.toUsers(users.map(u => u.id), { ...payload, url: n.link || '/admin' });
  } else {
    const list = await recipients(n.audience, n.target_id);
    pushed = await push.toStudents(list.map(x => x.id), payload);
    const text = `${n.title}\n${n.body || ''}`.trim().slice(0, 600);
    if (channels.sms && list.length) smsRes = await sms.send(list.map(x => x.mobile), text);
    if (channels.whatsapp) {
      for (const x of list) {
        // personal greeting (ECODES tip: personal, not copy-paste); queued one-by-one with a gap
        const personal = `Hi ${String(x.name || '').split(' ')[0]},\n${text}\n\n- ${s.institute_name}`;
        const r = await wa.send(x.whatsapp || x.mobile, personal, { image: n.image ? absUrl(n.image, baseUrl(s)) : null, priority: 5 });
        if (r.ok) waCount++;
      }
    }
    return { id, recipients: list.length, pushed, sms: smsRes, whatsapp: waCount };
  }
  return { id, pushed };
}

/** Personal event to one student: event in register|payment|reject|attendance */
async function studentEvent(event, student, vars, inApp, opts = {}) {
  const s = await settings.all();
  const v = { institute: s.institute_name, support: s.support_mobile, name: student.name, student_id: student.student_id, ...vars };
  const text = fill(s['tpl_' + event], v);
  const out = {};
  if (!opts.skipPhone && s[`ev_${event}_sms`] === '1') out.sms = await sms.send(student.mobile, text);
  if (!opts.skipPhone && s[`ev_${event}_wa`] === '1' && (student.whatsapp || student.mobile)) out.wa = await wa.send(student.whatsapp || student.mobile, text, { priority: 1 });
  if (s[`ev_${event}_email`] === '1' && student.email) {
    out.email = await email.send(student.email, inApp ? inApp.title : s.institute_name, `<p style="font-size:15px;line-height:1.6">${text.replace(/\n/g, '<br>')}</p>${vars.receipt_url ? `<p><a href="${vars.receipt_url}" style="display:inline-block;background:#5B868D;color:#fff;padding:10px 18px;border-radius:12px;text-decoration:none">View receipt</a></p>` : ''}`);
  }
  if (inApp) {
    await broadcast({ ...inApp, audience: 'student', target_id: student.id, category: inApp.category || event });
  }
  return out;
}

/** Send a plain text to a mobile by SMS and WhatsApp together. Never throws. */
async function sendBoth(mobile, whatsapp, text) {
  const out = {};
  if (mobile) out.sms = await sms.send(mobile, text).catch(e => ({ ok: false, message: e.message }));
  if (whatsapp || mobile) out.wa = await wa.send(whatsapp || mobile, text, { priority: 1 }).catch(e => ({ ok: false, message: e.message }));
  return out;
}

/** Push alert to staff who hold a permission (e.g. new slip to approve) */
async function staffAlert(permission, payload, branchId) {
  const users = await db.query('SELECT u.id, u.branch_id, r.permissions FROM users u JOIN roles r ON r.id=u.role_id WHERE u.active=1');
  const ids = users.filter(u => {
    let p = []; try { p = JSON.parse(u.permissions); } catch {}
    return p.includes(permission) && (!u.branch_id || !branchId || u.branch_id === branchId);
  }).map(u => u.id);
  await push.toUsers(ids, { icon: '/img/icon-192.png', ...payload });
}

module.exports = { sendBoth, broadcast, studentEvent, staffAlert, recipients, baseUrl };
