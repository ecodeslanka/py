/* QuickPOS core library: helpers, API client, IndexedDB, UI widgets */
'use strict';

const BASE = new URL('.', document.baseURI).pathname; // works in a sub folder too
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const num = (v) => { const n = parseFloat(v); return isFinite(n) ? n : 0; };
const r2 = (v) => Math.round((num(v) + Number.EPSILON) * 100) / 100;
const fmt = (v) => num(v).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const fq = (v) => { const n = num(v); return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/0+$/, '').replace(/\.$/, ''); };
const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const dshift = (d, days) => { const x = new Date(d + 'T00:00:00'); x.setDate(x.getDate() + days); return new Date(x - x.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
const nowSql = () => { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 19).replace('T', ' '); };
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'x' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12));
const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
const money = (v) => (App.shop?.currency || 'Rs.') + ' ' + fmt(v);
const dt = (s) => (s ? String(s).slice(0, 16).replace('T', ' ') : '');

/* ---------- icons (inline SVG, stroke style) ---------- */
const ICONS = {
  home: 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
  scan: 'M3 7V4h3M21 7V4h-3M3 17v3h3M21 17v3h-3M7 8v8M10 8v8M13 8v8M17 8v8',
  box: 'M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8',
  chart: 'M4 20V10M10 20V4M16 20v-7M22 20H2',
  menu: 'M4 6h16M4 12h16M4 18h16',
  plus: 'M12 5v14M5 12h14', minus: 'M5 12h14', x: 'M6 6l12 12M18 6L6 18', check: 'M5 13l4 4L19 7',
  back: 'M15 18l-6-6 6-6', right: 'M9 18l6-6-6-6', search: 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3',
  camera: 'M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
  truck: 'M1 3h15v13H1zM16 8h4l3 3v5h-7M5.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM18.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
  tag: 'M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8zM7 7h.01',
  users: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
  user: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
  wallet: 'M21 12V7H5a2 2 0 0 1 0-4h14v4M3 5v14a2 2 0 0 0 2 2h16v-5M18 12a2 2 0 0 0 0 4h4v-4z',
  printer: 'M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z',
  settings: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z',
  receipt: 'M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7L16 1l-3 2-3-2-3 2zM8 7h8M8 11h8M8 15h5',
  log: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8M10 9H8',
  money: 'M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6',
  card: 'M1 4h22v16H1zM1 10h22', bank: 'M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3',
  qr: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM20 14v.01M14 20h.01M17 17h4v4',
  clock: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 6v6l4 2',
  logout: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
  sync: 'M23 4v6h-6M1 20v-6h6M3.5 9a9 9 0 0 1 14.8-3.4L23 10M1 14l4.6 4.4A9 9 0 0 0 20.5 15',
  trash: 'M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6',
  edit: 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z',
  bolt: 'M13 2L3 14h9l-1 8 10-12h-9z', eye: 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', shield: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',
  cloud: 'M18 10h-1.3A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z', bt: 'M7 7l10 10-5 5V2l5 5L7 17',
  phone: 'M5 2h14v20H5zM12 18h.01', store: 'M3 9l1-5h16l1 5M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0zM5 13v8h14v-8',
  torch: 'M18 6l-6 6M6 2h12v4l-3 4v12H9V10L6 6z', share: 'M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8M16 6l-4-4-4 4M12 2v13',
  void: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM4.9 4.9l14.2 14.2', keyboard: 'M2 6h20v12H2zM6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10',
  layers: 'M12 2l10 5-10 5L2 7zM2 17l10 5 10-5M2 12l10 5 10-5', percent: 'M19 5L5 19M6.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM17.5 20a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
};
const ic = (n, cls = '') => `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${ICONS[n] || ''}"/></svg>`;

/* ---------- UI widgets ---------- */
function toast(msg, type = '') {
  $$('.toast').forEach((t) => t.remove());
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), type === 'err' ? 4000 : 2400);
}

/** Bottom sheet. Returns {el, close}. onClose called when dismissed. */
function sheet(html, { full = false, onClose } = {}) {
  const ov = document.createElement('div');
  ov.className = 'ov';
  ov.innerHTML = `<div class="sheet ${full ? 'full' : ''}"><div class="grab"></div>${html}</div>`;
  document.body.appendChild(ov);
  const close = () => { if (!ov.isConnected) return; ov.remove(); onClose && onClose(); };
  ov.addEventListener('click', (e) => { if (e.target === ov) close(); });
  $$('[data-close]', ov).forEach((b) => b.addEventListener('click', close));
  const first = $('input[autofocus]', ov);
  if (first) setTimeout(() => first.focus(), 250);
  return { el: ov.firstElementChild, close };
}

function confirmBox(title, msg = '', okText = 'Yes', danger = false) {
  return new Promise((res) => {
    let done = false;
    const s = sheet(`<h2>${esc(title)}</h2>${msg ? `<p class="muted">${esc(msg)}</p>` : ''}
      <div class="inrow mt"><button class="btn ghost" data-close>Cancel</button><button class="btn ${danger ? 'red' : ''}" id="cb-ok">${esc(okText)}</button></div>`,
      { onClose: () => { if (!done) res(false); } });
    $('#cb-ok', s.el).onclick = () => { done = true; s.close(); res(true); };
  });
}

function promptBox(title, { value = '', type = 'text', label = '', placeholder = '', okText = 'OK', inputmode = '' } = {}) {
  return new Promise((res) => {
    let done = false;
    const s = sheet(`<h2>${esc(title)}</h2><div class="f">${label ? `<label>${esc(label)}</label>` : ''}
      <input class="in" id="pb-in" type="${type}" ${inputmode ? `inputmode="${inputmode}"` : ''} value="${esc(value)}" placeholder="${esc(placeholder)}" autofocus></div>
      <div class="inrow"><button class="btn ghost" data-close>Cancel</button><button class="btn" id="pb-ok">${esc(okText)}</button></div>`,
      { onClose: () => { if (!done) res(null); } });
    const inp = $('#pb-in', s.el);
    setTimeout(() => inp.select(), 260);
    const ok = () => { done = true; const v = inp.value; s.close(); res(v); };
    $('#pb-ok', s.el).onclick = ok;
    inp.addEventListener('keydown', (e) => e.key === 'Enter' && ok());
  });
}

const loader = () => '<div class="loader"><div class="spin"></div></div>';

function beep(ok = true) {
  try {
    const ctx = beep.ctx || (beep.ctx = new (window.AudioContext || window.webkitAudioContext)());
    const o = ctx.createOscillator(), g = ctx.createGain();
    o.type = 'square'; o.frequency.value = ok ? 1800 : 320;
    g.gain.value = 0.08;
    o.connect(g); g.connect(ctx.destination);
    o.start(); o.stop(ctx.currentTime + (ok ? 0.08 : 0.25));
  } catch (e) { /* ignore */ }
  if (navigator.vibrate) navigator.vibrate(ok ? 40 : [80, 50, 80]);
}

/* ---------- API ---------- */
class NetError extends Error {}
async function api(route, data = null, { timeout = 15000 } = {}) {
  const ctrl = new AbortController();
  const t = setTimeout(() => ctrl.abort(), timeout);
  let res;
  try {
    res = await fetch(BASE + 'api/' + route, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', ...(App.token ? { Authorization: 'Bearer ' + App.token } : {}) },
      body: JSON.stringify(data || {}),
      signal: ctrl.signal,
    });
  } catch (e) {
    throw new NetError('No internet connection');
  } finally { clearTimeout(t); }
  let j;
  try { j = await res.json(); } catch (e) { throw new NetError('Server not reachable (' + res.status + ')'); }
  if (res.status === 401 && App.token && !route.startsWith('auth/')) { App.logout(true); }
  if (!j.ok) { const err = new Error(j.error || 'Error'); err.status = res.status; err.data = j; throw err; }
  return j;
}

/* ---------- IndexedDB (tiny wrapper) ---------- */
const DB = {
  _db: null,
  open() {
    if (this._db) return Promise.resolve(this._db);
    return new Promise((res, rej) => {
      const r = indexedDB.open('quickpos', 2);
      r.onupgradeneeded = () => {
        const d = r.result;
        for (const [n, k] of [['kv', 'k'], ['items', 'id'], ['customers', 'key'], ['outbox', 'uuid'], ['bills', 'uuid']]) {
          if (!d.objectStoreNames.contains(n)) d.createObjectStore(n, { keyPath: k });
        }
      };
      r.onsuccess = () => { this._db = r.result; res(this._db); };
      r.onerror = () => rej(r.error);
    });
  },
  async tx(store, mode, fn) {
    const d = await this.open();
    return new Promise((res, rej) => {
      const t = d.transaction(store, mode);
      const s = t.objectStore(store);
      let out;
      Promise.resolve(fn(s)).then((v) => { out = v; });
      t.oncomplete = () => res(out);
      t.onerror = () => rej(t.error);
    });
  },
  req: (r) => new Promise((res, rej) => { r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error); }),
  get(store, key) { return this.tx(store, 'readonly', (s) => this.req(s.get(key))); },
  all(store) { return this.tx(store, 'readonly', (s) => this.req(s.getAll())); },
  put(store, v) { return this.tx(store, 'readwrite', (s) => { s.put(v); }); },
  putMany(store, arr, clear = false) { return this.tx(store, 'readwrite', (s) => { if (clear) s.clear(); arr.forEach((v) => s.put(v)); }); },
  del(store, key) { return this.tx(store, 'readwrite', (s) => { s.delete(key); }); },
  clear(store) { return this.tx(store, 'readwrite', (s) => { s.clear(); }); },
  async getKV(k, def = null) { const r = await this.get('kv', k); return r ? r.v : def; },
  setKV(k, v) { return this.put('kv', { k, v }); },
};

/* ---------- local settings (per device) ---------- */
const Local = {
  get(k, def) { try { const v = localStorage.getItem('qp_' + k); return v === null ? def : JSON.parse(v); } catch (e) { return def; } },
  set(k, v) { localStorage.setItem('qp_' + k, JSON.stringify(v)); },
  del(k) { localStorage.removeItem('qp_' + k); },
};
