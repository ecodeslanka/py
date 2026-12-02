const nodemailer = require('nodemailer');
const settings = require('./settings');
const db = require('../db');

async function send(to, subject, html, opts = {}) {
  const s = await settings.all();
  if (!to) return { ok: false, message: 'No email' };
  if (s.mail_enabled !== '1' && !opts.force) return { ok: false, message: 'Email disabled' };
  try {
    const t = nodemailer.createTransport({
      host: s.mail_host, port: Number(s.mail_port || 465), secure: s.mail_secure === '1',
      auth: { user: s.mail_user, pass: s.mail_pass },
    });
    await t.sendMail({ from: s.mail_from || `${s.institute_name} <${s.mail_user}>`, to, subject, html: wrap(s, subject, html) });
    await db.insert('message_log', { channel: 'email', recipient: to, message: subject, ok: 1, response: 'sent' });
    return { ok: true, message: 'Sent' };
  } catch (e) {
    try { await db.insert('message_log', { channel: 'email', recipient: to, message: subject, ok: 0, response: e.message }); } catch {}
    return { ok: false, message: e.message };
  }
}

function wrap(s, title, inner) {
  return `<div style="background:#F5F2EA;padding:24px;font-family:Arial,sans-serif;color:#1E2B2E">
  <div style="max-width:560px;margin:auto;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #E4DFD3">
    <div style="background:#5B868D;padding:18px 24px;color:#fff;font-size:18px;font-weight:bold">${s.institute_name}</div>
    <div style="padding:24px"><h2 style="margin:0 0 12px;color:#2B464B;font-family:Georgia,serif">${title}</h2>${inner}</div>
    <div style="padding:14px 24px;background:#EEF4F4;font-size:12px;color:#4D5D60">${s.address || ''} · ${s.support_mobile || ''} · ${s.website || ''}</div>
  </div></div>`;
}

module.exports = { send };
