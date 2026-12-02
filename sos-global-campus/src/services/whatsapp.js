// WhatsApp sender.
// Providers: ECODES WA API (https://ecodes.online, WasenderAPI-compatible), Meta Cloud API, or a custom HTTP gateway.
// All messages go through a database queue and are sent ONE AT A TIME with a gap and a daily limit,
// following ECODES' "keep your number safe" rules (no bursts, no bulk to strangers).
const settings = require('./settings');
const db = require('../db');
const { normalizeMobile, fill, todayLK } = require('../helpers');

async function log(to, message, ok, response) {
  try { await db.insert('message_log', { channel: 'whatsapp', recipient: to, message, ok: ok ? 1 : 0, response: String(response || '').slice(0, 2000) }); } catch {}
}

function ecodesBase(s) { return (s.wa_ecodes_base || 'https://ecodes.online').replace(/\/$/, ''); }

/** Call the provider right now. Returns {ok, message} */
async function deliver(local, message, imageUrl) {
  const s = await settings.all();
  const intl = '94' + local;
  let ok = false, resp = '';
  try {
    if (s.wa_provider === 'ecodes') {
      if (!s.wa_ecodes_key) throw new Error('ECODES API key not set');
      const post = async (body) => {
        const r = await fetch(`${ecodesBase(s)}/api/send-message`, {
          method: 'POST', headers: { Authorization: 'Bearer ' + s.wa_ecodes_key, 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify(body),
        });
        const t = await r.text(); let j = {}; try { j = JSON.parse(t); } catch {}
        return { ok: r.ok && j.success !== false && !!j.success, text: t, j };
      };
      let r = await post(imageUrl ? { to: '0' + local, text: message, imageUrl } : { to: '0' + local, text: message });
      if (!r.ok && imageUrl) r = await post({ to: '0' + local, text: message + '\n' + imageUrl }); // fallback: text + link
      ok = r.ok; resp = r.text;
    } else if (s.wa_provider === 'custom') {
      if (!s.wa_custom_url) throw new Error('Custom WhatsApp URL not set');
      const vars = { to: intl, to_local: '0' + local, message: encodeURIComponent(message), message_raw: message };
      const url = fill(s.wa_custom_url, vars);
      let r;
      if ((s.wa_custom_method || 'GET').toUpperCase() === 'POST') {
        const body = fill(s.wa_custom_body || '{"to":"{to}","message":"{message_json}"}', { ...vars, message, message_json: JSON.stringify(message).slice(1, -1) });
        r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body });
      } else r = await fetch(url);
      resp = await r.text(); ok = r.ok;
    } else {
      if (!s.wa_phone_id || !s.wa_token) throw new Error('WhatsApp Cloud API phone ID / token not set');
      const body = imageUrl
        ? { messaging_product: 'whatsapp', to: intl, type: 'image', image: { link: imageUrl, caption: message } }
        : { messaging_product: 'whatsapp', to: intl, type: 'text', text: { preview_url: true, body: message } };
      const r = await fetch(`https://graph.facebook.com/v20.0/${s.wa_phone_id}/messages`, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: 'Bearer ' + s.wa_token }, body: JSON.stringify(body),
      });
      resp = await r.text(); ok = r.ok;
    }
  } catch (e) { resp = e.message; ok = false; }
  await log('0' + local, message, ok, resp);
  return { ok, message: ok ? 'Sent' : String(resp).slice(0, 200) };
}

/**
 * Queue a WhatsApp message. priority: 1 = personal (receipts, registration), 5 = announcements.
 * opts.now = send immediately (used only for the Settings test button).
 */
async function send(number, message, opts = {}) {
  const s = await settings.all();
  if (s.wa_enabled !== '1' && !opts.force) return { ok: false, message: 'WhatsApp disabled' };
  const local = normalizeMobile(number);
  if (!/^7\d{8}$/.test(local)) return { ok: false, message: 'Invalid WhatsApp number' };
  if (opts.now) return deliver(local, message, opts.image || null);
  await db.insert('wa_queue', { recipient: local, message: String(message).slice(0, 4000), image_url: opts.image || null, priority: opts.priority || 5 });
  kick();
  return { ok: true, queued: true, message: 'Queued' };
}

// ---------- Queue worker: one message at a time ----------
let lastSentAt = 0, busy = false, timer = null;

async function sentToday() {
  const [r] = await db.query("SELECT COUNT(*) n FROM wa_queue WHERE status='sent' AND DATE(sent_at)=?", [todayLK()]);
  return Number(r.n);
}

async function tick() {
  if (busy) return;
  busy = true;
  try {
    const s = await settings.all();
    if (s.wa_enabled !== '1') return;
    const gap = Math.max(3, Number(s.wa_gap_sec) || 10) * 1000;
    if (Date.now() - lastSentAt < gap) return;
    const limit = Math.max(1, Number(s.wa_daily_limit) || 50);
    if (await sentToday() >= limit) return; // continue tomorrow
    const job = await db.one("SELECT * FROM wa_queue WHERE status='queued' ORDER BY priority, id LIMIT 1");
    if (!job) return;
    lastSentAt = Date.now();
    const r = await deliver(job.recipient, job.message, job.image_url);
    if (r.ok) await db.query("UPDATE wa_queue SET status='sent', sent_at=NOW(), attempts=attempts+1 WHERE id=?", [job.id]);
    else await db.query("UPDATE wa_queue SET attempts=attempts+1, last_error=?, status=IF(attempts+1>=3,'failed','queued') WHERE id=?", [r.message.slice(0, 250), job.id]);
  } catch (e) { console.error('[SOS] WhatsApp queue:', e.message); }
  finally { busy = false; }
}

function kick() { setTimeout(tick, 200); }
function startWorker() { if (!timer) { timer = setInterval(tick, 3000); timer.unref && timer.unref(); } }

async function queueStats() {
  const [r] = await db.query("SELECT SUM(status='queued') queued, SUM(status='failed') failed, SUM(status='sent' AND DATE(sent_at)=CURDATE()) today FROM wa_queue");
  return { queued: Number(r.queued || 0), failed: Number(r.failed || 0), today: Number(r.today || 0) };
}

/** ECODES: connection status + today's usage */
async function ecodesStatus() {
  const s = await settings.all();
  const h = { Authorization: 'Bearer ' + s.wa_ecodes_key, Accept: 'application/json' };
  const st = await fetch(`${ecodesBase(s)}/api/status`, { headers: h }).then(r => r.text()).catch(e => e.message);
  const us = await fetch(`${ecodesBase(s)}/api/usage`, { headers: h }).then(r => r.text()).catch(e => e.message);
  return { status: st.slice(0, 300), usage: us.slice(0, 300) };
}

module.exports = { send, startWorker, queueStats, ecodesStatus };
