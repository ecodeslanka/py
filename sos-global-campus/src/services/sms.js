// Dialog e-SMS (https://e-sms.dialog.lk) — implements API v1.7
//  - api mode: POST /api/v1/login -> token (12h), POST /api/v1/sms with msisdn[], transaction_id
//  - url mode: GET /api/v1/message-via-url/create/url-campaign?esmsqk=KEY&list=..&source_address=..&message=..
const settings = require('./settings');
const db = require('../db');
const { normalizeMobile } = require('../helpers');

const BASE = 'https://e-sms.dialog.lk/api/v1';
const URL_ERRORS = {
  2001: 'Error occurred during campaign creation', 2002: 'Bad request', 2003: 'Empty number list',
  2004: 'Empty message body', 2005: 'Invalid number list format', 2006: 'Not eligible to send messages via GET (ask Dialog to enable)',
  2007: 'Invalid key (esmsqk)', 2008: 'Not enough money in the wallet',
};

async function log(to, message, ok, response) {
  try { await db.insert('message_log', { channel: 'sms', recipient: String(to).slice(0, 200), message, ok: ok ? 1 : 0, response: String(response || '').slice(0, 2000) }); } catch {}
}

async function login(s, force = false) {
  const now = Date.now();
  if (!force && s.sms_token && Number(s.sms_token_exp) > now + 60000) return s.sms_token;
  const r = await fetch(`${BASE}/login`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username: s.sms_username, password: s.sms_password }),
  });
  const j = await r.json().catch(() => ({}));
  if (j.status !== 'success' || !j.token) throw new Error('Dialog login failed: ' + (j.comment || r.status) + (j.errCode ? ` (code ${j.errCode})` : ''));
  const exp = now + (Number(j.expiration || 43200) * 1000);
  await settings.set({ sms_token: j.token, sms_token_exp: String(exp) });
  return j.token;
}

function txId() {
  // unique integer up to 19 digits
  return String(Date.now()) + String(Math.floor(Math.random() * 1e5)).padStart(5, '0');
}

/**
 * Send SMS to one or many numbers. Returns {ok, message}
 */
async function send(numbers, message, opts = {}) {
  const s = await settings.all();
  const list = [...new Set((Array.isArray(numbers) ? numbers : [numbers]).map(normalizeMobile).filter(n => /^7\d{8}$/.test(n)))];
  if (!list.length) return { ok: false, message: 'No valid mobile numbers' };
  if (s.sms_enabled !== '1' && !opts.force) { return { ok: false, message: 'SMS disabled in settings' }; }
  try {
    if (s.sms_mode === 'url') {
      if (!s.sms_url_key) throw new Error('SMS URL key (esmsqk) not set');
      const results = [];
      // GET requests — send in chunks to keep URLs short
      for (let i = 0; i < list.length; i += 100) {
        const chunk = list.slice(i, i + 100);
        const q = new URLSearchParams({ esmsqk: s.sms_url_key, list: chunk.join(','), message });
        if (s.sms_mask) q.set('source_address', s.sms_mask);
        const r = await fetch(`${BASE}/message-via-url/create/url-campaign?${q}`);
        const t = (await r.text()).trim();
        results.push(t);
        if (t !== '1') throw new Error(URL_ERRORS[t] || ('Dialog error ' + t));
      }
      await log(list.join(','), message, true, results.join(','));
      return { ok: true, message: 'Sent' };
    }
    if (!s.sms_username || !s.sms_password) throw new Error('Dialog username/password not set');
    let token = await login(s);
    const doSend = async (tk) => {
      const body = { msisdn: list.map(m => ({ mobile: m })), message, transaction_id: txId() };
      if (s.sms_mask) body.sourceAddress = s.sms_mask.slice(0, 11);
      const r = await fetch(`${BASE}/sms`, { method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: 'Bearer ' + tk }, body: JSON.stringify(body) });
      return r.json().catch(() => ({ status: 'failed', comment: 'Bad response ' + r.status }));
    };
    let j = await doSend(token);
    if (j.status !== 'success' && String(j.errCode) === '100') { // invalid/expired token
      token = await login(s, true);
      j = await doSend(token);
    }
    const ok = j.status === 'success';
    await log(list.join(','), message, ok, JSON.stringify(j));
    return { ok, message: j.comment || (ok ? 'Sent' : 'Failed'), data: j.data };
  } catch (e) {
    await log(list.join(','), message, false, e.message);
    return { ok: false, message: e.message };
  }
}

module.exports = { send };
