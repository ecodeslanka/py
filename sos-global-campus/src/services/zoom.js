// Zoom Server-to-Server OAuth app: create meetings from the admin panel
const settings = require('./settings');

async function token() {
  const s = await settings.all();
  if (!s.zoom_account_id || !s.zoom_client_id || !s.zoom_client_secret) throw new Error('Zoom API settings are not configured');
  if (s.zoom_token && Number(s.zoom_token_exp) > Date.now() + 60000) return s.zoom_token;
  const basic = Buffer.from(`${s.zoom_client_id}:${s.zoom_client_secret}`).toString('base64');
  const r = await fetch(`https://zoom.us/oauth/token?grant_type=account_credentials&account_id=${encodeURIComponent(s.zoom_account_id)}`, {
    method: 'POST', headers: { Authorization: 'Basic ' + basic },
  });
  const j = await r.json().catch(() => ({}));
  if (!j.access_token) throw new Error('Zoom auth failed: ' + (j.reason || j.error || r.status));
  await settings.set({ zoom_token: j.access_token, zoom_token_exp: String(Date.now() + (j.expires_in || 3600) * 1000) });
  return j.access_token;
}

/**
 * Create a meeting. If startTime is empty a recurring "no fixed time" meeting (type 3)
 * is created — ideal for one common link for the whole month.
 */
async function createMeeting({ topic, startTime, duration = 60, agenda = '' }) {
  const tk = await token();
  const body = {
    topic: topic.slice(0, 200), agenda: agenda.slice(0, 2000), timezone: 'Asia/Colombo',
    settings: { join_before_host: false, waiting_room: true, mute_upon_entry: true, auto_recording: 'cloud' },
  };
  if (startTime) { body.type = 2; body.start_time = startTime.length === 16 ? startTime + ':00' : startTime; body.duration = Number(duration) || 60; }
  else { body.type = 3; }
  const r = await fetch('https://api.zoom.us/v2/users/me/meetings', {
    method: 'POST', headers: { Authorization: 'Bearer ' + tk, 'Content-Type': 'application/json' }, body: JSON.stringify(body),
  });
  const j = await r.json().catch(() => ({}));
  if (!j.join_url) throw new Error('Zoom: ' + (j.message || r.status));
  return { join_url: j.join_url, id: String(j.id), password: j.password || '' };
}

module.exports = { createMeeting };
