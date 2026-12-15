/* FINCORE Field - phone app for field officers.
 *
 * Works without internet: the officer signs in online once; after that the app opens and
 * signs in on the phone itself (the password is checked against a PBKDF2 hash kept on the
 * phone). Customers, loans and centers are kept in the phone's database (IndexedDB).
 * Collections, visits, new customers, GPS pins and photos wait in a queue and are sent to
 * FINCORE when the phone is online. Each entry has its own id, so sending it twice never
 * creates a second receipt or customer.
 */
(() => {
  'use strict';
  const API = window.FCF.api;
  const VERSION = window.FCF.version;
  const T = window.FCF_I18N;
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); }));
  const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  const addDays = (n) => new Date(Date.now() + n * 86400000 - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  const num = (v) => { const n = Number(String(v ?? '').replace(/,/g, '')); return Number.isFinite(n) ? n : 0; };
  const money = (v) => 'Rs. ' + num(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const money0 = (v) => num(v).toLocaleString('en-US', { maximumFractionDigits: 0 });
  const initials = (n) => String(n || '?').trim().split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
  const avColor = (s) => ['#1B3A6B', '#0F766E', '#7C3AED', '#B45309', '#BE123C', '#0369A1', '#4D7C0F'][[...String(s)].reduce((a, c) => a + c.charCodeAt(0), 0) % 7];
  const DAYS = { en: ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], si: ['', 'සඳු', 'අඟහ', 'බදා', 'බ්‍රහ', 'සිකු', 'සෙන', 'ඉරි'], ta: ['', 'திங்', 'செவ்', 'புத', 'வியா', 'வெள்', 'சனி', 'ஞாயி'] };
  const isoDow = () => { const d = new Date().getDay(); return d === 0 ? 7 : d; };

  // ------------------------------------------------------------------ translations
  let LANG = 'en';
  const t = (k, vars) => {
    let s = (T[LANG] && T[LANG][k]) ?? T.en[k] ?? k;
    if (vars) for (const [a, b] of Object.entries(vars)) s = s.replaceAll('{' + a + '}', b);
    return s;
  };

  // ------------------------------------------------------------------ phone database (IndexedDB)
  const IDB = {
    db: null,
    open() {
      return new Promise((res, rej) => {
        const r = indexedDB.open('fincore-field', 1);
        r.onupgradeneeded = () => { const d = r.result; d.createObjectStore('kv'); d.createObjectStore('queue', { keyPath: 'client_uuid' }); };
        r.onsuccess = () => { this.db = r.result; res(); };
        r.onerror = () => rej(r.error);
      });
    },
    tx(store, mode, fn) {
      return new Promise((res, rej) => {
        const tx = this.db.transaction(store, mode); const st = tx.objectStore(store); let out;
        const r = fn(st); if (r) r.onsuccess = () => { out = r.result; };
        tx.oncomplete = () => res(out); tx.onerror = () => rej(tx.error); tx.onabort = () => rej(tx.error);
      });
    },
    get(k) { return this.tx('kv', 'readonly', (s) => s.get(k)); },
    set(k, v) { return this.tx('kv', 'readwrite', (s) => s.put(v, k)); },
    del(k) { return this.tx('kv', 'readwrite', (s) => s.delete(k)); },
    qAll() { return this.tx('queue', 'readonly', (s) => s.getAll()); },
    qPut(it) { return this.tx('queue', 'readwrite', (s) => s.put(it)); },
    qDel(id) { return this.tx('queue', 'readwrite', (s) => s.delete(id)); },
  };

  // ------------------------------------------------------------------ state
  const S = {
    acc: null,          // signed-in account {username, uid, name, token, hash, salt, at}
    data: null,         // last data from the server
    queue: [],          // this user's entries
    online: navigator.onLine,
    syncing: false, loading: false,
    lastSync: null, syncError: null, authError: null, readonly: false,
    pos: null,          // last GPS position {lat,lng,acc,at}
    device: null, update: false, installEvt: null,
    view: 'home', param: null,
    print: null,        // receipt printer settings for this phone
    f: { collect: 'due', mine: true, cust: 'mine', q: '', cq: '', sort: 'route', mapMine: true },
  };

  // ------------------------------------------------------------------ helpers
  let toastTimer;
  function toast(msg, kind) {
    const el = $('#toast'); el.textContent = msg; el.className = 'toast show' + (kind ? ' ' + kind : '');
    clearTimeout(toastTimer); toastTimer = setTimeout(() => { el.className = 'toast'; }, 3200);
  }
  function busy(on) { let b = $('#pbar'); if (!b) { b = document.createElement('div'); b.id = 'pbar'; b.className = 'pbar'; document.body.appendChild(b); } b.classList.toggle('on', !!on); }

  async function api(action, opts = {}) {
    const headers = { Accept: 'application/json' };
    if (opts.body) headers['Content-Type'] = 'application/json';
    if (S.acc && S.acc.token && !opts.noAuth) headers['X-FC-Token'] = S.acc.token;
    const ctl = new AbortController(); const timer = setTimeout(() => ctl.abort(), opts.timeout || 30000);
    try {
      const r = await fetch(API + action + (opts.query || ''), { method: opts.body ? 'POST' : 'GET', headers, body: opts.body ? JSON.stringify(opts.body) : undefined, credentials: 'omit', cache: 'no-store', signal: ctl.signal });
      let j = null; try { j = await r.json(); } catch (e) { j = { ok: false, error: 'HTTP ' + r.status }; }
      j.status = r.status;
      return j;
    } finally { clearTimeout(timer); }
  }

  // PBKDF2 hash of the password for offline sign-in (needs HTTPS or localhost).
  const b64 = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf)));
  async function pwHash(password, saltB64) {
    if (!(crypto && crypto.subtle)) return null;
    const salt = Uint8Array.from(atob(saltB64), (c) => c.charCodeAt(0));
    const key = await crypto.subtle.importKey('raw', new TextEncoder().encode(password), 'PBKDF2', false, ['deriveBits']);
    return b64(await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations: 120000 }, key, 256));
  }

  function getPos(timeout = 8000, high = true) {
    return new Promise((res) => {
      if (!navigator.geolocation) return res(null);
      navigator.geolocation.getCurrentPosition((p) => { S.pos = { lat: p.coords.latitude, lng: p.coords.longitude, acc: Math.round(p.coords.accuracy), at: Date.now() }; res(S.pos); },
        () => res(null), { enableHighAccuracy: high, timeout, maximumAge: 30000 });
    });
  }
  function dist(a, b) {
    const R = 6371000, r = (x) => x * Math.PI / 180;
    const dl = r(b.lat - a.lat), dn = r(b.lng - a.lng);
    const h = Math.sin(dl / 2) ** 2 + Math.cos(r(a.lat)) * Math.cos(r(b.lat)) * Math.sin(dn / 2) ** 2;
    return 2 * R * Math.asin(Math.min(1, Math.sqrt(h)));
  }
  const fmtDist = (m) => (m < 1000 ? Math.round(m) + ' m' : (m / 1000).toFixed(m < 10000 ? 1 : 0) + ' km');
  const dirUrl = (c) => (c.lat != null ? 'https://www.google.com/maps/dir/?api=1&destination=' + c.lat + ',' + c.lng : 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent((c.address || '') + (c.district ? ', ' + c.district : '') + ', Sri Lanka'));
  const telUrl = (m) => 'tel:' + String(m || '').replace(/[^\d+]/g, '');
  const waUrl = (m) => { let d = String(m || '').replace(/\D/g, ''); if (d.startsWith('0')) d = '94' + d.slice(1); return 'https://wa.me/' + d; };
  const ago = (ms) => { if (!ms) return t('never'); const s = Math.round((Date.now() - ms) / 1000); if (s < 60) return t('just_now'); if (s < 3600) return t('min_ago', { n: Math.round(s / 60) }); if (s < 86400) return t('hr_ago', { n: Math.round(s / 3600) }); return t('day_ago', { n: Math.round(s / 86400) }); };

  // NIC (Sri Lanka): old 9 digits + V/X, new 12 digits. Day-of-year > 500 = female.
  function nicParse(v) {
    const n = String(v || '').replace(/\s+/g, '').toUpperCase(); let y, d, m;
    if ((m = n.match(/^(\d{2})(\d{3})\d{4}[VX]$/))) { y = 1900 + +m[1]; d = +m[2]; } else if ((m = n.match(/^(\d{4})(\d{3})\d{5}$/))) { y = +m[1]; d = +m[2]; if (y < 1900 || y > new Date().getFullYear()) return null; } else return null;
    let g = 'male'; if (d > 500) { g = 'female'; d -= 500; } if (d < 1 || d > 366) return null;
    const dt = new Date(Date.UTC(2000, 0, 1) + (d - 1) * 86400000); let mo = dt.getUTCMonth() + 1, da = dt.getUTCDate();
    if (mo === 2 && da === 29 && !((y % 4 === 0 && y % 100 !== 0) || y % 400 === 0)) da = 28;
    return { dob: y + '-' + String(mo).padStart(2, '0') + '-' + String(da).padStart(2, '0'), gender: g };
  }

  async function compress(file, max = 1280, q = 0.72) {
    const url = URL.createObjectURL(file);
    try {
      const img = await new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = url; });
      const k = Math.min(1, max / Math.max(img.width, img.height));
      const c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      return c.toDataURL('image/jpeg', q);
    } finally { URL.revokeObjectURL(url); }
  }

  // ------------------------------------------------------------------ data views (server data + entries not yet in it)
  const genAt = () => (S.data ? Date.parse(S.data.generated_at) : 0);
  /** Entry not yet reflected in the downloaded data. */
  const unreflected = (q) => q.state !== 'done' || (q.done_at || 0) > genAt();
  const pendingCount = () => S.queue.filter((q) => q.state === 'pending' || q.state === 'failed').length;
  const failedCount = () => S.queue.filter((q) => q.state === 'failed').length;

  function customers() {
    const list = (S.data ? S.data.customers : []).map((c) => ({ ...c }));
    const byId = new Map(list.map((c) => [c.id, c]));
    for (const q of S.queue) {
      if (q.type === 'customer' && unreflected(q)) {
        const realId = q.result && q.result.customer_id;
        if (realId && byId.has(realId)) continue;
        const d = q.customer;
        const c = { id: realId || 'q:' + q.client_uuid, no: (q.result && q.result.customer_no) || t('new_customer_short'), name: d.full_name, nic: d.nic, mobile: d.mobile, address: d.curr_address, district: d.district,
          branch_id: +d.branch_id || null, center_id: +d.center_id || null, group_id: +d.group_id || null, lat: d.lat != null && d.lat !== '' ? +d.lat : null, lng: d.lng != null && d.lng !== '' ? +d.lng : null, photo: false, mine: true, queued: q.state !== 'done', failed: q.state === 'failed', qid: q.client_uuid };
        list.unshift(c); byId.set(c.id, c);
      }
    }
    for (const q of S.queue) {
      if (q.type === 'location' && unreflected(q)) {
        const c = byId.get(q.customer_id) || byId.get('q:' + q.customer_ref);
        if (c) { c.lat = +q.lat; c.lng = +q.lng; c.pinQueued = q.state !== 'done'; }
      }
    }
    return list;
  }
  const custMap = () => new Map(customers().map((c) => [String(c.id), c]));
  const savingsOn = () => !!(S.data && S.data.settings && S.data.settings.savings);
  /** Savings account of a customer (downloaded list) with deposits still waiting on this phone added. */
  function savingsOf(c) {
    const a = (S.data && S.data.savings ? S.data.savings : []).find((x) => x.customer_id === c.id) || null;
    const mine = (q) => q.type === 'savings' && unreflected(q) && (a && q.account_id ? q.account_id === a.id : (q.customer_id === c.id || ('q:' + q.customer_ref) === String(c.id)));
    const queued = S.queue.filter(mine).reduce((s, q) => s + num(q.amount), 0);
    return { acc: a, queued, balance: (a ? num(a.balance) : 0) + queued };
  }

  function loans() {
    const queued = {};
    for (const q of S.queue) if (q.type === 'payment' && unreflected(q)) queued[q.loan_id] = (queued[q.loan_id] || 0) + num(q.amount);
    return (S.data ? S.data.loans : []).map((l) => ({ ...l, queued: queued[l.id] || 0 }));
  }
  function collectedToday() {
    let s = num(S.data && S.data.collected_today);
    for (const q of S.queue) if (q.type === 'payment' && q.date === today() && unreflected(q)) s += num(q.amount);
    return s;
  }

  // ------------------------------------------------------------------ queue + sync
  async function loadQueue() { S.queue = (await IDB.qAll()).filter((q) => q.uid === S.acc.uid).sort((a, b) => a.created - b.created); }
  async function enqueue(items) {
    for (const it of items) { Object.assign(it, { uid: S.acc.uid, created: it.created || Date.now(), state: 'pending', tries: 0 }); await IDB.qPut(it); }
    await loadQueue(); render(); sync();
  }

  let syncTimer = null;
  async function sync(manual) {
    if (S.syncing) { S.again = true; return; }
    if (!S.acc) return;
    if (!navigator.onLine) { S.online = false; if (manual) toast(t('offline_saved')); render(); return; }
    if (manual) S.queue.forEach((q) => { if (q.state === 'failed' && q.retryable) q.state = 'pending'; });
    const ids = new Set(S.queue.filter((q) => q.state === 'pending').map((q) => q.client_uuid));
    const todo = S.queue.filter((q) => q.state === 'pending' && !(q.customer_ref && !ids.has(q.customer_ref) && S.queue.some((p) => p.client_uuid === q.customer_ref && p.state !== 'done')));
    if (!todo.length) { if (manual) await refresh(true); return; }
    S.again = false;
    S.syncing = true; S.syncError = null; render(); busy(true);
    let changed = false, stop = false;
    try {
      // customers first, then pins/photos, then collections; photos in small batches
      const order = { customer: 0, location: 1, photo: 2, payment: 3, visit: 3, savings: 3 };
      todo.sort((a, b) => (order[a.type] - order[b.type]) || (a.created - b.created));
      while (todo.length && !stop) {
        const batch = []; let size = 0;
        while (todo.length && batch.length < 25) {
          const n = todo[0].type === 'photo' ? (todo[0].data || '').length : 600;
          if (batch.length && size + n > 1500000) break;
          batch.push(todo.shift()); size += n;
        }
        const send = batch.map((q) => { const o = { ...q }; delete o.uid; delete o.state; delete o.tries; delete o.error; delete o.result; delete o.created; delete o.done_at; delete o.retryable; delete o.preview; delete o.rc; return o; });
        let j;
        try { j = await api('sync', { body: { device_id: S.device, items: send }, timeout: 60000 }); } catch (e) { S.syncError = 'offline'; break; }
        if (j.status === 401 && j.code === 'auth') { S.authError = j.error; stop = true; break; }
        if (j.status === 403) { S.readonly = j.code === 'readonly'; S.syncError = j.error; stop = true; break; }
        if (!j.ok) { S.syncError = j.error || ('HTTP ' + j.status); break; }
        S.readonly = false;
        for (const res of j.results) {
          const it = batch.find((q) => q.client_uuid === res.client_uuid); if (!it) continue;
          it.tries = (it.tries || 0) + 1;
          if (res.status === 'synced' || res.status === 'duplicate') {
            it.state = 'done'; it.done_at = Date.now(); it.error = null; it.result = res; delete it.data; changed = true;
          } else if (res.status === 'retry') {
            it.state = 'pending'; it.error = res.error;
          } else {
            it.state = 'failed'; it.error = res.error || 'Error'; it.retryable = /Server error|later|again/i.test(it.error);
          }
          await IDB.qPut(it);
        }
      }
      S.lastSync = Date.now(); await IDB.set('lastSync_' + S.acc.uid, S.lastSync);
    } finally {
      S.syncing = false; busy(false);
    }
    // old finished entries are removed after 3 days
    for (const q of S.queue) if (q.state === 'done' && Date.now() - (q.done_at || 0) > 3 * 86400000) await IDB.qDel(q.client_uuid);
    await loadQueue();
    if (changed) await refresh(true); else render();
    if ((S.again || (changed && S.queue.some((q) => q.state === 'pending'))) && !stop && !S.syncError) { clearTimeout(syncTimer); syncTimer = setTimeout(() => sync(), 1500); }
  }

  /** Download customers, loans and centers for offline use. */
  async function refresh(quiet) {
    if (!navigator.onLine || !S.acc || S.loading) { render(); return; }
    S.loading = true; if (!quiet) busy(true);
    try {
      const j = await api('data', { timeout: 45000 });
      if (j.status === 401 && j.code === 'auth') { S.authError = j.error; }
      else if (j.ok) {
        S.data = j; S.authError = null; await IDB.set('data_' + S.acc.uid, j);
        if (S.print && !S.print.chosen) S.print.auto = !!(j.settings && j.settings.auto_print);
        if (j.user) { S.acc.name = j.user.name; S.acc.user = j.user; await saveAccount(); }
        if (!quiet) toast(t('list_updated'), 'ok');
      } else if (!quiet) toast(j.error || t('err_server'), 'err');
    } catch (e) { if (!quiet) toast(t('offline_list'), 'err'); }
    S.loading = false; busy(false); render();
  }

  // ------------------------------------------------------------------ accounts + sign-in
  async function accounts() { return (await IDB.get('accounts')) || {}; }
  async function saveAccount() { const a = await accounts(); a[S.acc.username] = S.acc; await IDB.set('accounts', a); }

  async function signIn(username, password, totp) {
    username = username.trim();
    const accs = await accounts(); const known = accs[username];
    let online = navigator.onLine, j = null;
    if (online) {
      try {
        j = await api('login', { noAuth: true, timeout: 20000, body: { username, password, totp: totp || undefined, device_id: S.device, device_name: navigator.userAgent.slice(0, 110), old_token: known && known.token } });
      } catch (e) { online = false; }
    }
    if (online && j && (j.status >= 500 || j.status === 0)) online = false;
    if (online && j) {
      if (!j.ok) return j;
      const salt = b64(crypto.getRandomValues(new Uint8Array(16)));
      S.acc = { username, uid: j.user.id, name: j.user.name, user: j.user, token: j.token, salt, hash: await pwHash(password, salt), at: Date.now() };
      S.authError = null;
      await saveAccount();
    } else {
      // no internet: check the password against the hash saved on this phone at the last online sign-in
      if (!known || !known.hash) return { ok: false, error: t(known ? 'offline_no_hash' : 'offline_first') };
      if (Date.now() - (known.at || 0) > 30 * 86400000) return { ok: false, error: t('offline_too_old') };
      const h = await pwHash(password, known.salt);
      if (h !== known.hash) return { ok: false, error: t('bad_password') };
      S.acc = known;
    }
    await IDB.set('current', username);
    await IDB.set('unlocked', { username, until: Date.now() + 12 * 3600000 });
    return { ok: true };
  }

  async function lock() { const u = S.acc ? S.acc.username : ''; await IDB.del('unlocked'); S.acc = null; S.data = null; S.queue = []; history.replaceState(null, '', '#home'); showLogin(u); }
  async function signOutFull() {
    if (pendingCount() && !confirm(t('confirm_clear_pending', { n: pendingCount() }))) return;
    if (!confirm(t('confirm_signout'))) return;
    try { if (navigator.onLine) await api('logout', { body: {} }); } catch (e) { /* offline: token expires on its own */ }
    for (const q of S.queue) await IDB.qDel(q.client_uuid);
    await IDB.del('data_' + S.acc.uid); const a = await accounts(); delete a[S.acc.username]; await IDB.set('accounts', a);
    await IDB.del('current'); await lock();
  }

  async function enter() {
    S.data = (await IDB.get('data_' + S.acc.uid)) || null;
    S.lastSync = (await IDB.get('lastSync_' + S.acc.uid)) || null;
    LANG = (await IDB.get('lang')) || (S.acc.user && S.acc.user.language) || 'en';
    await loadQueue();
    await loadPrint();
    $('#app').hidden = false; buildShell(); route();
    if (navigator.onLine) { await refresh(!!S.data); sync(); ping(); }
  }

  async function ping() {
    try { const j = await api('ping', { timeout: 10000 }); if (j.status === 401 && j.code === 'auth') { S.authError = j.error; render(); } else if (j.ok && j.version && j.version !== VERSION) { S.update = j.version; autoUpdate(); } } catch (e) { /* offline */ }
  }
  /** A new version is on the server: reload into it by itself when the officer is not in the middle of something. Entries stay on the phone. */
  async function autoUpdate() {
    if (!S.update || SH || S.syncing || !navigator.onLine) return;
    const ae = document.activeElement; if (ae && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)) return;
    if (sessionStorage.getItem('fcf_upd') === S.update) return; // tried once already for this version
    sessionStorage.setItem('fcf_upd', S.update);
    try { const r = navigator.serviceWorker && await navigator.serviceWorker.getRegistration(); if (r) await r.update(); } catch (e) { /* ignore */ }
    toast(t('updating'));
    setTimeout(() => location.reload(), 600);
  }

  function showLogin(prefill, msg) {
    $('#app').hidden = false;
    document.body.className = 'l-' + LANG;
    $('#app').innerHTML = `<div class="login">
      <div class="brand"><div class="logo"><img src="../assets/img/logo-word-t.png" alt="FINCORE"></div><h1>FINCORE Field</h1><p>${esc(t('tagline'))}</p></div>
      <form class="panel" id="lf" autocomplete="on">
        ${msg ? `<div class="banner warn"><i class="fa-solid fa-circle-info"></i><div>${esc(msg)}</div></div>` : ''}
        <div class="field"><label>${t('username')}</label><div class="iconinp"><i class="fa-solid fa-user"></i><input class="inp" name="u" autocomplete="username" autocapitalize="none" required value="${esc(prefill || '')}"></div></div>
        <div class="field"><label>${t('password')}</label><div class="iconinp"><i class="fa-solid fa-lock"></i><input class="inp" name="p" type="password" autocomplete="current-password" required></div></div>
        <div class="field" id="totpf" hidden><label>${t('totp')}</label><div class="iconinp"><i class="fa-solid fa-shield-halved"></i><input class="inp" name="c" inputmode="numeric" maxlength="6" autocomplete="one-time-code"></div></div>
        <div class="hint err" id="lerr"></div>
        <button class="btn pri block mt" id="lbtn"><i class="fa-solid fa-right-to-bracket"></i> ${t('sign_in')}</button>
        <div class="hint mt" style="text-align:center"><i class="fa-solid ${navigator.onLine ? 'fa-wifi t-green' : 'fa-plane t-amber'}"></i> ${t(navigator.onLine ? 'login_online' : 'login_offline')}</div>
      </form>
      <div class="langs">${['en', 'si', 'ta'].map((l) => `<button type="button" data-l="${l}" class="${l === LANG ? 'on' : ''}">${{ en: 'English', si: 'සිංහල', ta: 'தமிழ்' }[l]}</button>`).join('')}</div>
      <div class="foot">FINCORE Field · v${esc(VERSION)}</div></div>`;
    $$('.langs button').forEach((b) => b.onclick = async () => { LANG = b.dataset.l; await IDB.set('lang', LANG); showLogin($('[name=u]').value, msg); });
    $('#lf').onsubmit = async (e) => {
      e.preventDefault(); const f = e.target; $('#lbtn').disabled = true; $('#lerr').textContent = '';
      const r = await signIn(f.u.value, f.p.value, f.c.value);
      $('#lbtn').disabled = false;
      if (r.needs_totp) { $('#totpf').hidden = false; f.c.focus(); }
      if (!r.ok) { $('#lerr').textContent = r.error || t('err_server'); return; }
      await enter();
    };
    if (prefill) $('[name=p]').focus();
  }

  // ------------------------------------------------------------------ shell + router
  function buildShell() {
    document.body.className = 'l-' + LANG;
    $('#app').innerHTML = `<header class="top" id="top"></header><main class="view" id="view"></main>
      <button class="fab" id="fab" hidden><i class="fa-solid fa-user-plus"></i></button>
      <nav class="nav" id="nav"></nav>`;
    $('#fab').onclick = () => openRegister();
  }
  function go(view, param) { location.hash = '#' + view + (param != null ? '/' + param : ''); }
  function route() {
    const [v, p] = location.hash.replace(/^#/, '').split('/');
    S.view = ['home', 'collect', 'customers', 'cust', 'map', 'sync', 'centers'].includes(v) ? v : 'home';
    S.param = p ? decodeURIComponent(p) : null;
    S.fresh = true; render(); window.scrollTo(0, 0);
  }

  function render() {
    if (!S.acc || !$('#view')) return;
    S.online = navigator.onLine;
    const titles = { home: 'FINCORE Field', collect: t('nav_collect'), customers: t('nav_customers'), cust: t('customer'), map: t('nav_map'), sync: t('nav_sync'), centers: t('centers') };
    const sub = ['cust', 'centers'].includes(S.view);
    const pend = pendingCount();
    $('#top').innerHTML = `${sub ? '<button class="back" id="back"><i class="fa-solid fa-arrow-left"></i></button>' : ''}
      ${S.view === 'home' ? '<img src="../assets/img/icon-192.png" alt="" style="width:30px;height:30px;border-radius:8px">' : ''}
      <h2>${esc(titles[S.view])}</h2>
      <span class="net ${S.online ? 'on' : 'off'}"><i class="fa-solid ${S.online ? 'fa-wifi' : 'fa-plane'}"></i>${t(S.online ? 'online' : 'offline')}</span>
      <button class="iconbtn" id="syncbtn" aria-label="${t('sync_now')}"><i class="fa-solid fa-rotate ${S.syncing ? 'fa-spin' : ''}"></i>${pend ? `<span class="dot">${pend}</span>` : ''}</button>`;
    if (sub) $('#back').onclick = () => history.length > 1 ? history.back() : go('home');
    $('#syncbtn').onclick = () => sync(true);
    const navs = [['home', 'fa-house', 'nav_home'], ['collect', 'fa-hand-holding-dollar', 'nav_collect'], ['customers', 'fa-users', 'nav_customers'], ['map', 'fa-map-location-dot', 'nav_map'], ['sync', 'fa-cloud-arrow-up', 'nav_sync']];
    const act = S.view === 'cust' ? 'customers' : S.view === 'centers' ? 'collect' : S.view;
    $('#nav').innerHTML = navs.filter(([v]) => v !== 'collect' || can('collect')).map(([v, ic, k]) => `<a href="#${v}" class="${act === v ? 'on' : ''}"><i class="fa-solid ${ic}"></i>${t(k)}${v === 'sync' && pend ? `<span class="dot">${pend}</span>` : ''}</a>`).join('');
    $('#fab').hidden = !(can('register') && ['home', 'customers'].includes(S.view));
    if (!S.fresh && ((S.view === 'map' && MAP) || (document.activeElement && $('#view').contains(document.activeElement) && document.activeElement.matches('input,select,textarea')))) return;
    S.fresh = false;
    const V = { home: vHome, collect: vCollect, customers: vCustomers, cust: vCustomer, map: vMap, sync: vSync, centers: vCenters }[S.view];
    if (S.view !== 'map') destroyMap();
    V($('#view'));
  }
  const can = (k) => !!(S.acc && S.acc.user && S.acc.user.can && S.acc.user.can[k]);

  function banners() {
    let h = '';
    if (S.authError) h += `<div class="banner err"><i class="fa-solid fa-key"></i><div><b>${t('signin_again')}</b><br>${esc(S.authError)}</div><button class="btn xs pri" data-act="relogin">${t('sign_in')}</button></div>`;
    if (S.readonly) h += `<div class="banner warn"><i class="fa-solid fa-lock"></i><div>${t('readonly')}</div></div>`;
    if (!S.data) h += `<div class="banner warn"><i class="fa-solid fa-cloud-arrow-down"></i><div>${t(S.online ? 'no_data_online' : 'no_data_offline')}</div></div>`;
    else if (Date.now() - genAt() > 86400000) h += `<div class="banner warn"><i class="fa-solid fa-clock"></i><div>${t('data_old', { t: ago(genAt()) })}</div>${S.online ? `<button class="btn xs" data-act="refresh">${t('refresh')}</button>` : ''}</div>`;
    if (failedCount()) h += `<div class="banner err"><i class="fa-solid fa-triangle-exclamation"></i><div>${t('failed_n', { n: failedCount() })}</div><a class="btn xs red" href="#sync">${t('view')}</a></div>`;
    return h;
  }

  // ------------------------------------------------------------------ views
  function vHome(el) {
    const L = loans(), C = new Map(customers().map((c) => [c.id, c]));
    const mineL = L.filter((l) => { const c = C.get(l.customer_id); return c && c.mine; });
    const due = mineL.reduce((a, l) => a + Math.max(0, num(l.due_now) - l.queued), 0);
    const dueN = mineL.filter((l) => num(l.due_now) - l.queued > 0.005).length;
    const hr = new Date().getHours();
    const centersToday = (S.data ? S.data.centers : []).filter((c) => c.meeting_day === isoDow());
    const pend = pendingCount();
    el.innerHTML = banners() + `
      <div class="hero"><div class="hi">${t(hr < 12 ? 'good_morning' : hr < 17 ? 'good_afternoon' : 'good_evening')}</div>
        <div class="nm">${esc(S.acc.name)}</div>
        <div class="stats">
          <div class="stat"><div class="k">${t('to_collect')}</div><div class="v num">${money0(due)}</div></div>
          <div class="stat"><div class="k">${t('collected')}</div><div class="v num">${money0(collectedToday())}</div></div>
          <div class="stat"><div class="k">${t('customers_due')}</div><div class="v num">${dueN}</div></div>
        </div></div>
      <div class="qa">
        ${can('collect') ? `<a href="#collect"><i class="fa-solid fa-hand-holding-dollar c1"></i>${t('nav_collect')}</a><a href="#centers"><i class="fa-solid fa-people-group c4"></i>${t('center_collection')}</a>` : ''}
        ${can('register') ? `<a href="#" data-act="register"><i class="fa-solid fa-user-plus c3"></i>${t('register')}</a>` : ''}
        <a href="#map"><i class="fa-solid fa-location-dot c2"></i>${t('nearby')}</a>
        ${can('collect') ? '' : `<a href="#customers"><i class="fa-solid fa-users c5"></i>${t('nav_customers')}</a>`}
      </div>
      <div class="card"><div class="sync">
        <div class="ic ${S.syncError || failedCount() ? 'err' : pend ? 'wait' : ''}"><i class="fa-solid ${pend ? 'fa-cloud-arrow-up' : 'fa-circle-check'}"></i></div>
        <div class="grow"><div class="b">${pend ? t('pending_n', { n: pend }) : t('all_synced')}</div>
          <div class="small muted">${t('last_sync')}: ${ago(S.lastSync)} · ${t('list_from')}: ${S.data ? ago(genAt()) : '-'}</div>
          ${S.syncError && S.syncError !== 'offline' ? `<div class="small t-red">${esc(S.syncError)}</div>` : ''}</div>
        <button class="btn sm ${pend ? 'or' : ''}" data-act="sync" ${S.syncing ? 'disabled' : ''}><i class="fa-solid fa-rotate ${S.syncing ? 'fa-spin' : ''}"></i></button>
      </div></div>
      ${centersToday.length ? `<div class="sec">${t('meetings_today')}</div>` + centersToday.map((c) => `<a class="item" href="#" data-act="center" data-id="${c.id}"><div class="av" style="background:#7C3AED"><i class="fa-solid fa-people-group"></i></div><div class="grow"><div class="t1 ell">${esc(c.name)}</div><div class="t2">${esc(c.code)} · ${esc(c.meeting_time || '')} · ${t('members_n', { n: L.filter((l) => (C.get(l.customer_id) || {}).center_id === c.id).length })}</div></div><i class="fa-solid fa-chevron-right muted"></i></a>`).join('') : ''}
      ${S.installEvt ? `<div class="card row"><i class="fa-solid fa-mobile-screen-button t-blue" style="font-size:22px"></i><div class="grow small">${t('install_hint')}</div><button class="btn sm pri" data-act="install">${t('install')}</button></div>` : ''}`;
  }

  function loanRow(l, c, extra = '') {
    const d = Math.max(0, num(l.due_now) - l.queued);
    return `<div class="item" data-act="collect" data-loan="${l.id}" role="button">
      <div class="av" style="background:${avColor(c.name)}">${esc(initials(c.name))}</div>
      <div class="grow"><div class="t1 ell">${esc(c.name)}</div>
        <div class="t2 ell">${esc(l.loan_no)}${c.address ? ' · ' + esc(c.address) : ''}</div>
        <div class="row" style="gap:5px;margin-top:3px;flex-wrap:wrap">${num(l.arrears) > 0 ? `<span class="badge red">${t('arrears')} ${money0(l.arrears)} · ${l.days_overdue}d</span>` : l.next_due ? `<span class="badge">${t('next')} ${esc(l.next_due)}</span>` : ''}${l.queued ? `<span class="badge green"><i class="fa-solid fa-check"></i> ${money0(l.queued)}</span>` : ''}${extra}</div></div>
      <div class="amt num ${d > 0 ? '' : 'muted'}">${money0(d)}<div class="tiny muted" style="font-weight:500">${t('due')}</div></div></div>`;
  }

  function vCollect(el) {
    const C = new Map(customers().map((c) => [c.id, c]));
    let L = loans().map((l) => ({ l, c: C.get(l.customer_id) })).filter((x) => x.c);
    const f = S.f, q = f.q.toLowerCase();
    if (f.mine) L = L.filter((x) => x.c.mine);
    if (f.collect === 'due') L = L.filter((x) => num(x.l.due_now) - x.l.queued > 0.005);
    if (f.collect === 'arrears') L = L.filter((x) => num(x.l.arrears) > 0);
    if (q) L = L.filter((x) => [x.c.name, x.l.loan_no, x.c.nic, x.c.mobile, x.c.no, x.c.address].join(' ').toLowerCase().includes(q));
    if (f.sort === 'near' && S.pos) L.forEach((x) => { x.d = x.c.lat != null ? dist(S.pos, x.c) : 1e9; });
    L.sort((a, b) => f.sort === 'near' && S.pos ? a.d - b.d : f.sort === 'amount' ? num(b.l.due_now) - num(a.l.due_now) : ((a.c.seq ?? 1e6) - (b.c.seq ?? 1e6)) || a.c.name.localeCompare(b.c.name));
    const total = L.reduce((a, x) => a + Math.max(0, num(x.l.due_now) - x.l.queued), 0);
    el.innerHTML = banners() + `<div class="search"><div class="iconinp"><i class="fa-solid fa-magnifying-glass"></i><input class="inp" id="q" placeholder="${t('search_loans')}" value="${esc(f.q)}" type="search"></div>
      <div class="chips">${[['due', 'filter_due'], ['arrears', 'filter_arrears'], ['all', 'filter_all']].map(([v, k]) => `<button class="chip ${f.collect === v ? 'on' : ''}" data-f="collect" data-v="${v}">${t(k)}</button>`).join('')}
        <button class="chip ${f.mine ? 'on' : ''}" data-f="mine"><i class="fa-solid fa-user"></i> ${t('mine')}</button>
        <button class="chip ${f.sort === 'near' ? 'on' : ''}" data-f="sort" data-v="near"><i class="fa-solid fa-location-crosshairs"></i> ${t('nearest')}</button>
        <button class="chip ${f.sort === 'amount' ? 'on' : ''}" data-f="sort" data-v="amount"><i class="fa-solid fa-arrow-down-wide-short"></i> ${t('amount')}</button>
        <a class="chip" href="#centers"><i class="fa-solid fa-people-group"></i> ${t('centers')}</a></div></div>
      <div class="row between small muted" style="margin:0 2px 8px"><span>${t('n_loans', { n: L.length })}</span><span class="b num">${money(total)}</span></div>
      ${L.slice(0, 300).map((x) => loanRow(x.l, x.c, x.d != null && x.d < 1e9 ? `<span class="badge blue"><i class="fa-solid fa-location-arrow"></i> ${fmtDist(x.d)}</span>` : '')).join('') || `<div class="empty"><i class="fa-solid fa-mug-hot"></i>${t(S.data ? 'nothing_due' : 'no_data_short')}</div>`}`;
    bindSearch('q', (v) => { S.f.q = v; vCollect(el); });
  }

  function bindSearch(id, fn) {
    const i = $('#' + id); if (!i) return; let tm;
    i.oninput = () => { clearTimeout(tm); tm = setTimeout(() => { const pos = i.selectionStart; fn(i.value); const n = $('#' + id); n.focus(); try { n.setSelectionRange(pos, pos); } catch (e) { /* */ } }, 180); };
  }

  function vCustomers(el) {
    const f = S.f, q = f.cq.toLowerCase().trim();
    let list = customers();
    if (f.cust === 'mine') list = list.filter((c) => c.mine);
    if (f.cust === 'nopin') list = list.filter((c) => c.lat == null);
    if (f.cust === 'new') list = list.filter((c) => String(c.id).startsWith('q:') || c.queued);
    if (q) { const qd = q.replace(/\s+/g, ''); list = list.filter((c) => [c.name, c.no, c.nic, c.mobile, c.address].join(' ').toLowerCase().includes(q) || (c.nic || '').toLowerCase() === qd || (c.mobile || '').replace(/\D/g, '').includes(qd.replace(/\D/g, '') || '@')); }
    const LC = {}; loans().forEach((l) => { LC[l.customer_id] = (LC[l.customer_id] || 0) + 1; });
    el.innerHTML = banners() + `<div class="search"><div class="iconinp"><i class="fa-solid fa-magnifying-glass"></i><input class="inp" id="cq" placeholder="${t('search_customers')}" value="${esc(f.cq)}" type="search"></div>
      <div class="chips">${[['mine', 'mine'], ['all', 'filter_all'], ['nopin', 'no_location'], ['new', 'new_reg']].map(([v, k]) => `<button class="chip ${f.cust === v ? 'on' : ''}" data-f="cust" data-v="${v}">${t(k)}</button>`).join('')}</div></div>
      <div class="small muted" style="margin:0 2px 8px">${t('n_customers', { n: list.length })}</div>
      ${list.slice(0, 300).map((c) => `<a class="item" href="#cust/${encodeURIComponent(c.id)}"><div class="av" style="background:${avColor(c.name)}">${esc(initials(c.name))}</div>
        <div class="grow"><div class="t1 ell">${esc(c.name)}</div><div class="t2 ell">${esc(c.no)}${c.nic ? ' · ' + esc(c.nic) : ''}${c.mobile ? ' · ' + esc(c.mobile) : ''}</div>
        <div class="row" style="gap:5px;margin-top:3px;flex-wrap:wrap">${c.failed ? `<span class="badge red">${t('sync_failed')}</span>` : c.queued ? `<span class="badge amber"><i class="fa-solid fa-clock"></i> ${t('waiting_sync')}</span>` : ''}${c.lat != null ? `<span class="badge blue"><i class="fa-solid fa-location-dot"></i></span>` : ''}${LC[c.id] ? `<span class="badge">${t('loans_n', { n: LC[c.id] })}</span>` : ''}${c.blacklisted ? `<span class="badge red">${t('blacklisted')}</span>` : ''}</div></div>
        <i class="fa-solid fa-chevron-right muted"></i></a>`).join('') || `<div class="empty"><i class="fa-solid fa-user-slash"></i>${t('no_match')}${can('register') && q ? `<div class="mt"><button class="btn pri sm" data-act="register">${t('register')}</button></div>` : ''}</div>`}`;
    bindSearch('cq', (v) => { S.f.cq = v; vCustomers(el); });
  }

  function vCustomer(el) {
    const c = custMap().get(S.param);
    if (!c) {
      const q = S.param && S.param.startsWith('q:') ? S.queue.find((x) => x.client_uuid === S.param.slice(2)) : null;
      if (q && q.result && q.result.customer_id && custMap().has(String(q.result.customer_id))) { location.replace('#cust/' + q.result.customer_id); return; }
      el.innerHTML = `<div class="empty"><i class="fa-solid fa-user-slash"></i>${t('not_found')}</div>`; return;
    }
    const L = loans().filter((l) => l.customer_id === c.id);
    const ctr = c.center_id && S.data ? S.data.centers.find((x) => x.id === c.center_id) : null;
    const grp = c.group_id && S.data ? S.data.groups.find((x) => x.id === c.group_id) : null;
    const qi = c.qid ? S.queue.find((q) => q.client_uuid === c.qid) : null;
    const hasPos = c.lat != null;
    el.innerHTML = `${qi && qi.state === 'failed' ? `<div class="banner err"><i class="fa-solid fa-triangle-exclamation"></i><div><b>${t('sync_failed')}</b><br>${esc(qi.error)}</div><button class="btn xs pri" data-act="fixcust" data-id="${qi.client_uuid}">${t('fix')}</button></div>` : qi && qi.state !== 'done' ? `<div class="banner warn"><i class="fa-solid fa-clock"></i><div>${t('cust_waiting')}</div></div>` : ''}
      <div class="card row" style="align-items:flex-start"><div class="av lg" style="background:${avColor(c.name)}">${esc(initials(c.name))}</div>
        <div class="grow"><div style="font-size:18px;font-weight:700;line-height:1.25">${esc(c.name)}</div><div class="small muted">${esc(c.no)}</div>
        <div class="row" style="gap:5px;margin-top:6px;flex-wrap:wrap">${c.mine ? `<span class="badge navy">${t('mine')}</span>` : ''}${hasPos ? `<span class="badge blue"><i class="fa-solid fa-location-dot"></i> ${t('located')}</span>` : `<span class="badge amber"><i class="fa-solid fa-location-pin-lock"></i> ${t('no_location')}</span>`}${c.blacklisted ? `<span class="badge red">${t('blacklisted')}</span>` : ''}</div></div></div>
      <div class="acts">
        <a href="${telUrl(c.mobile)}" class="${c.mobile ? '' : 'dis'}"><i class="fa-solid fa-phone t-green"></i>${t('call')}</a>
        <a href="${waUrl(c.mobile)}" target="_blank" rel="noopener" class="${c.mobile ? '' : 'dis'}"><i class="fa-brands fa-whatsapp t-green"></i>WhatsApp</a>
        <a href="${dirUrl(c)}" target="_blank" rel="noopener"><i class="fa-solid fa-diamond-turn-right t-blue"></i>${t('directions')}</a>
        <button data-act="pin" data-id="${esc(c.id)}" class="${can('locate') ? '' : 'dis'}"><i class="fa-solid fa-location-crosshairs t-amber"></i>${t(hasPos ? 'move_pin' : 'set_location')}</button>
      </div>
      ${hasPos ? `<div class="minimap" id="mini"></div><div class="small muted mb"><i class="fa-solid fa-location-dot"></i> ${c.lat.toFixed(5)}, ${c.lng.toFixed(5)}${S.pos ? ' · ' + t('away', { d: fmtDist(dist(S.pos, c)) }) : ''}${c.pinQueued ? ' · ' + t('waiting_sync') : ''}</div>` : ''}
      ${savingsOn() ? (() => { const sv = savingsOf(c); return `<div class="sec">${t('savings')}</div><div class="card row" id="savCard"><i class="fa-solid fa-piggy-bank t-green" style="font-size:24px;width:34px;text-align:center"></i>
        <div class="grow"><div class="b">${sv.acc ? esc(sv.acc.no) : t('sav_none')}</div><div class="small muted">${t('sav_balance')}${sv.queued ? ' · ' + t('waiting_sync') : ''}</div><b class="t-green num" style="white-space:nowrap">${money(sv.balance)}</b></div>
        ${can('save') ? `<button class="btn sm ok" data-act="sdeposit" data-id="${esc(c.id)}"><i class="fa-solid fa-plus"></i> ${t('sav_deposit')}</button>` : ''}</div>`; })() : ''}
      ${L.length ? `<div class="sec">${t('loans')}</div>` + L.map((l) => loanRow(l, c)).join('') : ''}
      <div class="card"><dl class="kv">
        <dt>${t('nic')}</dt><dd>${esc(c.nic || '-')}</dd><dt>${t('mobile')}</dt><dd>${esc(c.mobile || '-')}</dd>
        <dt>${t('address')}</dt><dd>${esc(c.address || '-')}</dd>${c.district ? `<dt>${t('district')}</dt><dd>${esc(c.district)}</dd>` : ''}
        ${ctr ? `<dt>${t('center')}</dt><dd>${esc(ctr.name)}</dd>` : ''}${grp ? `<dt>${t('group')}</dt><dd>${esc(grp.name)}</dd>` : ''}
      </dl></div>
      ${can('photos') ? `<div class="sec">${t('photos')}</div><div class="photos">${[['photo', 'fa-user', 'ph_customer'], ['nic_front', 'fa-id-card', 'ph_nic_front'], ['nic_back', 'fa-id-card-clip', 'ph_nic_back']].map(([k, ic, lab]) => { const qp = S.queue.find((q) => q.type === 'photo' && q.doc_type === k && (q.customer_id === c.id || ('q:' + q.customer_ref) === String(c.id)) && q.state !== 'done'); return `<label class="ph ${qp ? 'has' : ''}" ${qp && qp.preview ? `style="background-image:url(${qp.preview})"` : ''}><i class="fa-solid ${ic}"></i>${t(lab)}<input type="file" accept="image/*" capture="environment" data-photo="${k}" data-id="${esc(c.id)}"></label>`; }).join('')}</div><div class="hint">${t('photo_hint')}</div>` : ''}`;
    if (hasPos) setTimeout(() => miniMap('mini', c), 30);
    $$('[data-photo]', el).forEach((inp) => inp.onchange = () => addPhoto(c, inp.dataset.photo, inp.files[0]));
  }

  async function addPhoto(c, type, file) {
    if (!file) return;
    try {
      const data = await compress(file);
      const prev = await compress(file, 240, 0.6);
      const it = { client_uuid: uuid(), type: 'photo', doc_type: type, data, preview: prev };
      if (String(c.id).startsWith('q:')) it.customer_ref = c.qid; else it.customer_id = c.id;
      await enqueue([it]); toast(t('photo_saved'), 'ok');
    } catch (e) { toast(t('photo_error'), 'err'); }
  }

  // --- center collection
  function vCenters(el) {
    const C = new Map(customers().map((c) => [c.id, c])); const L = loans();
    const centers = (S.data ? S.data.centers : []).map((c) => ({ ...c, n: L.filter((l) => (C.get(l.customer_id) || {}).center_id === c.id).length }))
      .filter((c) => c.n).sort((a, b) => ((a.meeting_day === isoDow()) ? 0 : 1) - ((b.meeting_day === isoDow()) ? 0 : 1) || (b.mine - a.mine) || a.name.localeCompare(b.name));
    el.innerHTML = banners() + (centers.map((c) => `<a class="item" href="#" data-act="center" data-id="${c.id}"><div class="av" style="background:${c.meeting_day === isoDow() ? 'var(--orange)' : '#7C3AED'}"><i class="fa-solid fa-people-group"></i></div>
      <div class="grow"><div class="t1 ell">${esc(c.name)}</div><div class="t2">${esc(c.code)}${c.meeting_day ? ' · ' + DAYS[LANG][c.meeting_day] + ' ' + esc(c.meeting_time || '') : ''} · ${t('members_n', { n: c.n })}</div>
      ${c.meeting_day === isoDow() ? `<span class="badge amber">${t('today')}</span>` : ''}${c.mine ? ` <span class="badge navy">${t('mine')}</span>` : ''}</div><i class="fa-solid fa-chevron-right muted"></i></a>`).join('') || `<div class="empty"><i class="fa-solid fa-people-group"></i>${t('no_centers')}</div>`);
  }

  function centerSheet(cid) {
    const ctr = (S.data ? S.data.centers : []).find((c) => c.id === cid);
    if (!ctr) return;
    const C = new Map(customers().map((c) => [c.id, c]));
    const groups = new Map((S.data.groups || []).map((g) => [g.id, g]));
    const rows = loans().map((l) => ({ l, c: C.get(l.customer_id) })).filter((x) => x.c && x.c.center_id === cid)
      .sort((a, b) => String((groups.get(a.c.group_id) || {}).code || 'zz').localeCompare(String((groups.get(b.c.group_id) || {}).code || 'zz')) || a.c.name.localeCompare(b.c.name));
    const wk = addDays(6);
    const sug = (l) => { const d = num(l.due_now) - l.queued; if (d > 0.005) return d.toFixed(2); if (l.queued) return ''; return l.next_due && l.next_due <= wk ? num(l.next_due_amount).toFixed(2) : ''; };
    let g = null;
    const body = rows.map((x, i) => {
      const gid = x.c.group_id || 0; const head = gid !== g ? `<div class="grp">${esc((groups.get(gid) || {}).name || t('no_group'))}</div>` : ''; g = gid;
      return head + `<div class="member"><div class="grow"><div class="b ell">${esc(x.c.name)}</div><div class="tiny muted">${esc(x.l.loan_no)} · ${t('due')} ${money0(Math.max(0, num(x.l.due_now) - x.l.queued))}${num(x.l.arrears) > 0 ? ` · <span class="t-red">${t('arrears')} ${money0(x.l.arrears)}</span>` : ''}${x.l.queued ? ` · <span class="t-green">✓ ${money0(x.l.queued)}</span>` : ''}</div></div>
        <label class="tiny muted" style="display:flex;flex-direction:column;align-items:center"><input type="checkbox" class="abs" data-i="${i}" style="width:18px;height:18px">${t('absent')}</label>
        <input class="inp num amt" inputmode="decimal" data-i="${i}" data-sug="${sug(x.l)}" value="${sug(x.l)}"></div>`;
    }).join('');
    sheet({
      title: ctr.name, full: true,
      body: `<div class="info">${esc(ctr.code)}${ctr.meeting_day ? ' · ' + DAYS[LANG][ctr.meeting_day] + ' ' + esc(ctr.meeting_time || '') : ''} · ${t('members_n', { n: rows.length })}</div>
        <div class="row mb"><button class="btn sm ghost" data-c="fill"><i class="fa-solid fa-wand-magic-sparkles"></i> ${t('fill_due')}</button><button class="btn sm ghost" data-c="clear"><i class="fa-solid fa-eraser"></i> ${t('clear')}</button></div>
        ${body || `<div class="empty">${t('no_members')}</div>`}<div class="hint mt">${t('center_hint')}</div>`,
      foot: `<div class="grow"><div class="tiny muted">${t('total')} · <span id="cn">0</span> ${t('paying')}</div><div class="b num" id="ct" style="font-size:18px">0.00</div></div><button class="btn ok" id="csave" ${can('pay') ? '' : 'disabled'}><i class="fa-solid fa-check"></i> ${t('save_all')}</button>`,
      init: (sh) => {
        const tot = () => { let s = 0, n = 0; $$('.amt', sh).forEach((i) => { const v = num(i.value); if (v > 0) { s += v; n++; } }); $('#ct', sh).textContent = money(s); $('#cn', sh).textContent = n; };
        sh.addEventListener('input', tot); tot();
        sh.addEventListener('change', (e) => { if (e.target.classList.contains('abs')) { const a = $(`.amt[data-i="${e.target.dataset.i}"]`, sh); if (e.target.checked) a.value = ''; a.disabled = e.target.checked; tot(); } });
        $('[data-c=fill]', sh).onclick = () => { $$('.amt:not(:disabled)', sh).forEach((i) => { i.value = i.dataset.sug; }); tot(); };
        $('[data-c=clear]', sh).onclick = () => { $$('.amt', sh).forEach((i) => { i.value = ''; }); tot(); };
        $('#csave', sh).onclick = async () => {
          const batch = uuid(), items = [];
          for (const i of $$('.amt', sh)) {
            const x = rows[+i.dataset.i], v = num(i.value), absent = $(`.abs[data-i="${i.dataset.i}"]`, sh).checked;
            if (i.value.trim() !== '' && !(v > 0)) { toast(t('bad_amount_for', { n: x.c.name }), 'err'); i.focus(); return; }
            if (v > num(x.l.outstanding) + 0.005) { toast(t('over_outstanding_for', { n: x.c.name }), 'err'); i.focus(); return; }
            if (v > 0) items.push({ client_uuid: uuid(), type: 'payment', loan_id: x.l.id, loan_no: x.l.loan_no, name: x.c.name, amount: v.toFixed(2), outcome: 'paid', date: today(), note: 'Center collection', center_batch: batch, rc: rcSnap(x.l, x.c, v), created: Date.now() });
            else if (absent) items.push({ client_uuid: uuid(), type: 'visit', loan_id: x.l.id, loan_no: x.l.loan_no, name: x.c.name, amount: null, outcome: 'not_home', date: today(), note: 'Absent at center meeting' });
          }
          if (!items.length) { toast(t('enter_one'), 'err'); return; }
          const pays = items.filter((x) => x.type === 'payment'); const total = pays.reduce((a, x) => a + num(x.amount), 0);
          if (!confirm(t('confirm_center', { n: pays.length, t: money(total) }))) return;
          if (S.print && S.print.auto) printReceipts(pays);
          const p = S.pos && Date.now() - S.pos.at < 300000 ? S.pos : await getPos(3000, false);
          if (p) items.forEach((x) => { x.lat = p.lat.toFixed(7); x.lng = p.lng.toFixed(7); });
          closeSheet(); await enqueue(items); toast(t('saved_n', { n: items.length }), 'ok');
        };
      },
    });
  }

  // --- receipt printing (print.js)
  async function loadPrint() {
    const saved = await IDB.get('print');
    const companyAuto = !!(S.data && S.data.settings && S.data.settings.auto_print);
    S.print = Object.assign({ auto: companyAuto, method: window.FCP && FCP.BT.supported ? 'bt' : 'system', paper: 58, font: 'normal', copies: 1, header: true }, saved || {});
    if (window.FCP && ((S.print.method === 'bt' && !FCP.BT.supported) || (S.print.method === 'rawbt' && FCP.isIOS))) S.print.method = 'system';
    if (!saved || !saved.chosen) S.print.auto = companyAuto;
    if (S.print.method === 'bt' && S.print.auto && window.FCP) FCP.BT.connect(false).then(() => render()).catch(() => {});
  }
  async function savePrint(patch) { Object.assign(S.print, patch, { chosen: true }); await IDB.set('print', S.print); render(); }
  /** What the receipt needs, kept with the entry so it can be printed again later (also offline). */
  function rcSnap(l, c, amt) {
    const ctr = c.center_id && S.data ? (S.data.centers || []).find((x) => x.id === c.center_id) : null;
    const bal = Math.max(0, num(l.outstanding) - l.queued - amt);
    const arr = Math.max(0, num(l.arrears) - amt);
    const still = Math.max(0, num(l.due_now) - l.queued - amt);
    return { customer_no: c.no || '', center: ctr ? ctr.name : '', balance: bal, arrears: arr, still_due: still,
      next_due: bal > 0.005 && still < 0.005 && l.next_due && l.next_due > today() ? l.next_due + ' ' + money(l.next_due_amount) : '' };
  }
  function receiptOf(q, reprint) {
    const rc = q.rc || {}; const st = (S.data && S.data.settings && S.data.settings.receipt) || {};
    const d = new Date(q.created || Date.now()); const pad = (x) => String(x).padStart(2, '0');
    return { company: st.company || (S.acc.user && S.acc.user.company) || '', address: st.address || '', phone: st.phone || '', footer: st.footer || '',
      receipt_no: q.result && q.result.receipt_no ? q.result.receipt_no : '', ref: 'FC-' + q.client_uuid.slice(0, 8).toUpperCase(),
      date: q.date || today(), time: pad(d.getHours()) + ':' + pad(d.getMinutes()),
      customer: q.name || '', customer_no: rc.customer_no || '', loan_no: q.loan_no || '', center: rc.center || '',
      amount: money(q.amount), balance: rc.balance != null ? money(rc.balance) : '', arrears: rc.arrears > 0.005 ? money(rc.arrears) : '', still_due: rc.still_due > 0.005 ? money(rc.still_due) : '', next_due: rc.next_due || '',
      officer: S.acc.name || S.acc.username, note: q.outcome === 'partial' ? 'Part payment' : '', reprint: !!reprint,
      ...(q.type === 'savings' ? { title: 'SAVINGS DEPOSIT', loan_no: '', acct_no: (q.result && q.result.account_no) || q.account_no || 'New account', paid_label: 'DEPOSIT', balance_label: 'Savings balance',
        balance: q.result && q.result.balance != null ? money(q.result.balance) : (rc.balance != null ? money(rc.balance) : ''), arrears: '', still_due: '', next_due: '' } : {}) };
  }
  async function printReceipts(qs, reprint) {
    if (!window.FCP || !qs.length) return;
    try {
      await FCP.print(qs.map((q) => receiptOf(q, reprint)), S.print);
      if (S.print.method === 'bt') toast(t('printed'), 'ok');
    } catch (e) {
      const m = e && e.message;
      toast(m === 'nobt' ? t('print_nobt') : m === 'nochar' ? t('print_nochar') : (e && e.name === 'NotFoundError') ? t('print_cancelled') : t('print_failed'), 'err');
    }
    render();
  }
  function printCard() {
    const P = S.print || {}; const bt = window.FCP && FCP.BT;
    const chip = (k, v, label) => `<button class="chip ${String(P[k]) === String(v) ? 'on' : ''}" data-act="pset" data-k="${k}" data-v="${v}">${label}</button>`;
    return `<div class="sec">${t('printer')}</div><div class="card">
      <label class="switch-row"><span class="grow"><b>${t('auto_print')}</b><span class="tiny muted" style="display:block">${t('auto_print_hint')}</span></span><input type="checkbox" id="pauto" ${P.auto ? 'checked' : ''}></label>
      <div class="field mt"><label>${t('printer_type')}</label><div class="chips" style="margin:0;flex-wrap:wrap">${bt && bt.supported ? chip('method', 'bt', '<i class="fa-brands fa-bluetooth-b"></i> ' + t('p_bt')) : ''}${window.FCP && FCP.isIOS ? '' : chip('method', 'rawbt', t('p_rawbt'))}${chip('method', 'system', '<i class="fa-solid fa-print"></i> ' + t('p_system'))}</div></div>
      ${P.method === 'bt' ? `<div class="info small">${!bt || !bt.supported ? `<span class="t-red">${t('print_nobt')}</span>` : bt.connected ? `<i class="fa-solid fa-circle-check t-green"></i> ${t('p_connected', { n: esc(bt.name) })}` : bt.name ? `<i class="fa-solid fa-plug-circle-xmark muted"></i> ${t('p_saved', { n: esc(bt.name) })}` : t('p_none')}</div>
        <div class="row wrapbtns mb">${bt && bt.supported ? `<button class="btn sm pri" data-act="pconnect"><i class="fa-brands fa-bluetooth-b"></i> ${bt.connected ? t('p_change') : t('p_connect')}</button>` : ''}${bt && bt.name ? `<button class="btn sm" data-act="pforget">${t('p_forget')}</button>` : ''}</div>` : ''}
      ${P.method === 'rawbt' ? `<div class="hint mb">${t('p_rawbt_hint')}</div>` : ''}${P.method === 'system' ? `<div class="hint mb">${t('p_system_hint')}${bt && bt.supported ? '' : ' ' + t('p_browser_hint')}</div>` : ''}
      <div class="field"><label>${t('paper')}</label><div class="chips" style="margin:0;flex-wrap:wrap">${chip('paper', 80, '80 mm')}${chip('paper', 58, '58 mm')}${chip('paper', 48, '48 mm')}</div></div>
      <div class="field"><label>${t('text_size')}</label><div class="chips" style="margin:0;flex-wrap:wrap">${chip('font', 'small', t('fs_small'))}${chip('font', 'normal', t('fs_normal'))}${chip('font', 'large', t('fs_large'))}</div>
        <div class="tiny muted mt">${t('p_cols', { n: window.FCP ? FCP.cols(P) : 32 })}</div></div>
      <div class="field"><label>${t('copies')}</label><div class="chips" style="margin:0;flex-wrap:wrap">${chip('copies', 1, '1')}${chip('copies', 2, '2')}</div></div>
      <button class="btn sm" data-act="ptest"><i class="fa-solid fa-print"></i> ${t('p_test')}</button>
      <div class="hint mt">${t('p_font_hint')}</div></div>`;
  }

  // --- collect one loan
  function collectSheet(loanId) {
    const l = loans().find((x) => x.id === loanId); if (!l) return;
    const c = custMap().get(String(l.customer_id)) || { name: '' };
    const due = Math.max(0, num(l.due_now) - l.queued);
    const outs = [['paid', 'fa-circle-check', 'o_paid'], ['partial', 'fa-circle-half-stroke', 'o_partial'], ['promise', 'fa-handshake', 'o_promise'], ['not_home', 'fa-house-circle-xmark', 'o_not_home'], ['refused', 'fa-ban', 'o_refused'], ['other', 'fa-ellipsis', 'o_other']];
    const payOk = can('pay');
    sheet({
      title: c.name + ' · ' + l.loan_no,
      body: `<div class="info"><div class="row between"><span>${t('due_now')}</span><b class="num">${money(due)}</b></div><div class="row between"><span>${t('arrears')}</span><span class="num ${num(l.arrears) > 0 ? 't-red' : ''}">${money(l.arrears)}</span></div><div class="row between"><span>${t('outstanding')}</span><span class="num">${money(l.outstanding)}</span></div>${l.queued ? `<div class="row between t-green"><span>${t('already_saved')}</span><b class="num">${money(l.queued)}</b></div>` : ''}</div>
        <div class="seg" id="oseg">${outs.map(([v, ic, k]) => `<button type="button" data-o="${v}" class="${v === (payOk ? 'paid' : 'not_home') ? 'on' : ''}" ${!payOk && ['paid', 'partial'].includes(v) ? 'disabled' : ''}><i class="fa-solid ${ic}"></i>${t(k)}</button>`).join('')}</div>
        <div id="payf" class="field"><label>${t('amount_received')}</label><input class="inp lg num" id="amt" inputmode="decimal" value="${due > 0 ? due.toFixed(2) : num(l.next_due_amount).toFixed(2)}">
          <div class="chips">${[[due, 'due'], [num(l.next_due_amount), 'installment'], [num(l.arrears), 'arrears']].filter(([v]) => v > 0).map(([v, k]) => `<button type="button" class="chip" data-amt="${v.toFixed(2)}">${t(k)} ${money0(v)}</button>`).join('')}</div></div>
        <div id="ptpf" class="grid2" hidden><div class="field"><label>${t('promise_date')}</label><input class="inp" type="date" id="pdate" min="${today()}" value="${addDays(7)}"></div><div class="field"><label>${t('promise_amount')}</label><input class="inp num" id="pamt" inputmode="decimal" value="${due > 0 ? due.toFixed(2) : ''}"></div></div>
        <div class="field"><label>${t('note')}</label><input class="inp" id="note" maxlength="200" placeholder="${t('note_ph')}"></div>
        <div class="hint"><i class="fa-solid fa-shield-halved"></i> ${t('collect_hint')}</div>`,
      foot: `<button class="btn ok block" id="csave"><i class="fa-solid fa-floppy-disk"></i> ${t('save')}</button>`,
      init: (sh) => {
        let o = payOk ? 'paid' : 'not_home';
        const upd = () => { $('#payf', sh).hidden = !['paid', 'partial'].includes(o); $('#ptpf', sh).hidden = o !== 'promise'; };
        $$('#oseg button', sh).forEach((b) => b.onclick = () => { o = b.dataset.o; $$('#oseg button', sh).forEach((x) => x.classList.toggle('on', x === b)); upd(); });
        $$('[data-amt]', sh).forEach((b) => b.onclick = () => { $('#amt', sh).value = b.dataset.amt; });
        upd();
        $('#csave', sh).onclick = async () => {
          const pay = ['paid', 'partial'].includes(o); const amt = num($('#amt', sh).value);
          if (pay && !(amt > 0)) { toast(t('enter_amount'), 'err'); $('#amt', sh).focus(); return; }
          if (pay && amt > num(l.outstanding) + 0.005) { toast(t('over_outstanding'), 'err'); return; }
          if (o === 'promise' && !$('#pdate', sh).value) { toast(t('enter_promise_date'), 'err'); return; }
          $('#csave', sh).disabled = true;
          const it = { client_uuid: uuid(), type: pay ? 'payment' : 'visit', loan_id: l.id, loan_no: l.loan_no, name: c.name, amount: pay ? amt.toFixed(2) : null, outcome: o, date: today(), note: $('#note', sh).value.trim(),
            ptp_date: o === 'promise' ? $('#pdate', sh).value : null, ptp_amount: o === 'promise' ? ($('#pamt', sh).value || null) : null };
          if (pay) { it.rc = rcSnap(l, c, amt); it.created = Date.now(); if (S.print && S.print.auto) printReceipts([it]); }
          const p = S.pos && Date.now() - S.pos.at < 120000 ? S.pos : await getPos(3000, false);
          if (p) { it.lat = p.lat.toFixed(7); it.lng = p.lng.toFixed(7); }
          closeSheet(); await enqueue([it]);
          toast(pay ? t('payment_saved', { a: money(amt) }) : t('visit_saved'), 'ok');
        };
      },
    });
  }

  // --- savings deposit
  function savingsSheet(c) {
    const sv = savingsOf(c);
    sheet({
      title: t('sav_deposit') + ' · ' + c.name,
      body: `<div class="info"><div class="row between"><span>${t('sav_account')}</span><b>${sv.acc ? esc(sv.acc.no) : t('sav_new')}</b></div><div class="row between"><span>${t('sav_balance')}</span><span class="num">${money(sv.balance)}</span></div></div>
        <div class="field"><label>${t('sav_amount')}</label><input class="inp lg num" id="samt" inputmode="decimal" placeholder="0.00"></div>
        <div class="chips">${[100, 200, 500, 1000, 2000].map((v) => `<button type="button" class="chip" data-amt="${v}">${money0(v)}</button>`).join('')}</div>
        <div class="field"><label>${t('note')}</label><input class="inp" id="snote" maxlength="200"></div>
        <div class="hint"><i class="fa-solid fa-shield-halved"></i> ${t('collect_hint')}</div>`,
      foot: `<button class="btn ok block" id="ssave"><i class="fa-solid fa-floppy-disk"></i> ${t('save')}</button>`,
      init: (sh) => {
        $$('[data-amt]', sh).forEach((b) => b.onclick = () => { $('#samt', sh).value = b.dataset.amt; });
        $('#ssave', sh).onclick = async () => {
          const amt = num($('#samt', sh).value);
          if (!(amt > 0)) { toast(t('enter_amount'), 'err'); $('#samt', sh).focus(); return; }
          $('#ssave', sh).disabled = true;
          const it = { client_uuid: uuid(), type: 'savings', name: c.name, account_no: sv.acc ? sv.acc.no : '', amount: amt.toFixed(2), date: today(), note: $('#snote', sh).value.trim(), created: Date.now(),
            rc: { customer_no: c.no || '', balance: sv.balance + amt } };
          if (sv.acc) it.account_id = sv.acc.id; else if (String(c.id).startsWith('q:')) it.customer_ref = c.qid; else it.customer_id = c.id;
          if (S.print && S.print.auto) printReceipts([it]);
          closeSheet(); await enqueue([it]);
          toast(t('sav_saved', { a: money(amt) }), 'ok');
        };
      },
    });
  }

  // --- set the customer's location
  function pinSheet(c) {
    let best = null, watch = null, map = null, mk = null;
    sheet({
      title: t('set_location') + ' · ' + c.name,
      body: `<div class="gps" id="gbox"><div class="ic"><i class="fa-solid fa-satellite-dish fa-beat-fade" id="gic"></i></div><div class="grow"><div class="b" id="gtxt">${t('gps_finding')}</div><div class="small muted" id="gsub">${t('gps_stand')}</div></div></div>
        <div class="minimap" id="pmap" style="height:220px"></div><div class="hint">${t('pin_hint')}</div>`,
      foot: `<button class="btn ok block" id="psave" disabled><i class="fa-solid fa-location-dot"></i> ${t('save_location')}</button>`,
      onClose: () => { if (watch != null) navigator.geolocation.clearWatch(watch); },
      init: (sh) => {
        if (!navigator.geolocation) { $('#gtxt', sh).textContent = t('gps_none'); return; }
        watch = navigator.geolocation.watchPosition((p) => {
          const pos = { lat: p.coords.latitude, lng: p.coords.longitude, acc: Math.round(p.coords.accuracy), at: Date.now() };
          S.pos = pos; if (!best || pos.acc <= best.acc) best = pos;
          $('#gbox', sh).classList.toggle('ok', best.acc <= 50);
          $('#gic', sh).className = 'fa-solid ' + (best.acc <= 50 ? 'fa-location-dot' : 'fa-satellite-dish fa-beat-fade');
          $('#gtxt', sh).textContent = t('gps_acc', { m: best.acc });
          $('#gsub', sh).textContent = best.acc <= 25 ? t('gps_good') : best.acc <= 100 ? t('gps_ok') : t('gps_weak');
          $('#psave', sh).disabled = false;
          if (window.L) {
            if (!map) { map = L.map($('#pmap', sh), { zoomControl: false, attributionControl: false }).setView([best.lat, best.lng], 17); tiles(map); }
            if (!mk) mk = L.marker([best.lat, best.lng]).addTo(map); else mk.setLatLng([best.lat, best.lng]);
            map.setView([best.lat, best.lng]);
          }
        }, (e) => { $('#gtxt', sh).textContent = e.code === 1 ? t('gps_denied') : t('gps_none'); $('#gic', sh).className = 'fa-solid fa-triangle-exclamation t-red'; }, { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 });
        $('#psave', sh).onclick = async () => {
          if (!best) return;
          if (best.acc > 150 && !confirm(t('gps_confirm_weak', { m: best.acc }))) return;
          const it = { client_uuid: uuid(), type: 'location', lat: best.lat.toFixed(7), lng: best.lng.toFixed(7), acc: best.acc, name: c.name };
          if (String(c.id).startsWith('q:')) it.customer_ref = c.qid; else it.customer_id = c.id;
          closeSheet(); await enqueue([it]); toast(t('location_saved'), 'ok');
        };
      },
    });
  }

  // --- register a new customer
  function openRegister(prev) {
    const d = prev ? prev.customer : {};
    const ctrs = S.data ? S.data.centers : [];
    const brs = S.data ? S.data.branches : [];
    const dists = S.data ? S.data.districts : [];
    const strict = S.data && S.data.settings && S.data.settings.nic_validation === 'strict';
    let gps = d.lat != null ? { lat: +d.lat, lng: +d.lng, acc: +d.acc || 0 } : null, watch = null;
    const photos = {};
    sheet({
      title: prev ? t('fix_customer') : t('register_title'), full: true,
      body: `${prev && prev.error ? `<div class="banner err"><i class="fa-solid fa-triangle-exclamation"></i><div>${esc(prev.error)}</div></div>` : ''}
        <form id="rf" autocomplete="off">
        <div class="sec" style="margin-top:0">${t('personal')}</div>
        <div class="field"><label>${t('full_name')} <span class="req">*</span></label><input class="inp" name="full_name" required value="${esc(d.full_name || '')}" autocapitalize="words"></div>
        <div class="field"><label>${t('nic')} <span class="req">*</span></label><input class="inp" name="nic" value="${esc(d.nic || '')}" autocapitalize="characters" placeholder="199012345678 / 901234567V"><div class="hint" id="nichint"></div></div>
        <label class="chk" id="nicov" hidden><input type="checkbox" name="nic_override" ${d.nic_override ? 'checked' : ''}><span>${t('nic_override')}</span></label>
        <label class="chk" id="dupov" hidden><input type="checkbox" name="dup_override" ${d.dup_override ? 'checked' : ''}><span>${t('dup_override')}</span></label>
        <div class="grid2"><div class="field"><label>${t('dob')}</label><input class="inp" type="date" name="dob" value="${esc(d.dob || '')}"></div>
          <div class="field"><label>${t('gender')}</label><select class="inp" name="gender"><option value=""></option>${['male', 'female'].map((g) => `<option value="${g}" ${d.gender === g ? 'selected' : ''}>${t(g)}</option>`).join('')}</select></div></div>
        <div class="grid2"><div class="field"><label>${t('mobile')} <span class="req">*</span></label><input class="inp" name="mobile" type="tel" inputmode="tel" required value="${esc(d.mobile || '')}" placeholder="07XXXXXXXX"></div>
          <div class="field"><label>${t('mobile2')}</label><input class="inp" name="mobile2" type="tel" inputmode="tel" value="${esc(d.mobile2 || '')}"></div></div>
        <div class="field"><label>${t('sms_language')}</label><select class="inp" name="language">${[['en', 'English'], ['si', 'සිංහල'], ['ta', 'தமிழ்']].map(([v, n]) => `<option value="${v}" ${(d.language || LANG) === v ? 'selected' : ''}>${n}</option>`).join('')}</select></div>
        <div class="sec">${t('address_location')}</div>
        <div class="field"><label>${t('address')} <span class="req">*</span></label><textarea class="inp" name="curr_address" rows="2" required>${esc(d.curr_address || '')}</textarea></div>
        <div class="grid2"><div class="field"><label>${t('district')}</label><select class="inp" name="district"><option value=""></option>${dists.map((x) => `<option ${d.district === x ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select></div>
          <div class="field"><label>${t('gn_division')}</label><input class="inp" name="gn_division" value="${esc(d.gn_division || '')}"></div></div>
        <div class="gps" id="rgps"><div class="ic"><i class="fa-solid fa-location-crosshairs" id="rgic"></i></div><div class="grow"><div class="b" id="rgtxt">${t('gps_capture')}</div><div class="small muted" id="rgsub">${t('gps_at_home')}</div></div><button type="button" class="btn sm" id="rgbtn">${t('capture')}</button></div>
        <div class="sec">${t('work_center')}</div>
        <div class="grid2"><div class="field"><label>${t('occupation')}</label><input class="inp" name="occupation" value="${esc(d.occupation || '')}"></div>
          <div class="field"><label>${t('monthly_income')}</label><input class="inp num" name="monthly_income" inputmode="decimal" value="${esc(d.monthly_income || '')}"></div></div>
        ${brs.length > 1 ? `<div class="field"><label>${t('branch')}</label><select class="inp" name="branch_id">${brs.map((b) => `<option value="${b.id}" ${+d.branch_id === b.id ? 'selected' : ''}>${esc(b.name)}</option>`).join('')}</select></div>` : `<input type="hidden" name="branch_id" value="${brs[0] ? brs[0].id : ''}">`}
        <div class="grid2"><div class="field"><label>${t('center')}</label><select class="inp" name="center_id"><option value="">-</option>${ctrs.map((c) => `<option value="${c.id}" data-b="${c.branch_id}" ${+d.center_id === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select></div>
          <div class="field"><label>${t('group')}</label><select class="inp" name="group_id"><option value="">-</option></select></div></div>
        ${prev ? '' : `<div class="sec">${t('photos')}</div><div class="photos">${[['photo', 'fa-user', 'ph_customer'], ['nic_front', 'fa-id-card', 'ph_nic_front'], ['nic_back', 'fa-id-card-clip', 'ph_nic_back']].map(([k, ic, lab]) => `<label class="ph" data-ph="${k}"><i class="fa-solid ${ic}"></i>${t(lab)}<input type="file" accept="image/*" capture="environment" data-k="${k}"></label>`).join('')}</div>`}
        <div class="hint">${t('register_hint')}</div></form>`,
      foot: `<button class="btn ok block" id="rsave"><i class="fa-solid fa-user-check"></i> ${t(prev ? 'save_retry' : 'save_customer')}</button>`,
      onClose: () => { if (watch != null) navigator.geolocation.clearWatch(watch); },
      init: (sh) => {
        const f = $('#rf', sh);
        const fillGroups = () => { const cid = +f.center_id.value; f.group_id.innerHTML = '<option value="">-</option>' + (S.data ? S.data.groups : []).filter((g) => g.center_id === cid).map((g) => `<option value="${g.id}" ${+d.group_id === g.id ? 'selected' : ''}>${esc(g.name)}</option>`).join(''); };
        f.center_id.onchange = () => { const o = f.center_id.selectedOptions[0]; if (o && o.dataset.b && f.branch_id.tagName === 'SELECT') f.branch_id.value = o.dataset.b; fillGroups(); };
        fillGroups();
        const showGps = () => {
          if (!gps) return;
          $('#rgps', sh).classList.add('ok'); $('#rgic', sh).className = 'fa-solid fa-location-dot';
          $('#rgtxt', sh).textContent = t('gps_saved_acc', { m: gps.acc }); $('#rgsub', sh).textContent = gps.lat.toFixed(5) + ', ' + gps.lng.toFixed(5); $('#rgbtn', sh).textContent = t('again');
        };
        showGps();
        $('#rgbtn', sh).onclick = () => {
          if (!navigator.geolocation) { toast(t('gps_none'), 'err'); return; }
          if (watch != null) navigator.geolocation.clearWatch(watch);
          gps = null; $('#rgtxt', sh).textContent = t('gps_finding'); $('#rgic', sh).className = 'fa-solid fa-satellite-dish fa-beat-fade';
          const started = Date.now();
          watch = navigator.geolocation.watchPosition((p) => {
            const pos = { lat: p.coords.latitude, lng: p.coords.longitude, acc: Math.round(p.coords.accuracy) };
            S.pos = { ...pos, at: Date.now() };
            if (!gps || pos.acc <= gps.acc) gps = pos;
            showGps();
            if (gps.acc <= 20 || Date.now() - started > 25000) { navigator.geolocation.clearWatch(watch); watch = null; }
          }, (e) => { $('#rgtxt', sh).textContent = e.code === 1 ? t('gps_denied') : t('gps_none'); $('#rgic', sh).className = 'fa-solid fa-triangle-exclamation t-red'; }, { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 });
        };
        if (!gps && !prev) $('#rgbtn', sh).click();
        // NIC: format, date of birth and gender, duplicates on this phone and (online) in FINCORE
        let dupTimer;
        const nicCheck = () => {
          const v = f.nic.value.replace(/\s+/g, '').toUpperCase(); const h = $('#nichint', sh);
          $('#dupov', sh).hidden = true; $('#nicov', sh).hidden = true; f.nic.classList.remove('bad');
          if (!v) { h.textContent = ''; return; }
          const p = nicParse(v);
          if (p) { h.className = 'hint ok'; h.textContent = t('nic_ok', { d: p.dob, g: t(p.gender) }); if (!f.dob.value || f.dob.dataset.auto) { f.dob.value = p.dob; f.dob.dataset.auto = 1; } if (!f.gender.value || f.gender.dataset.auto) { f.gender.value = p.gender; f.gender.dataset.auto = 1; } }
          else { h.className = 'hint err'; h.textContent = t('nic_bad'); f.nic.classList.add('bad'); if (strict) $('#nicov', sh).hidden = false; }
          const local = customers().find((c) => (c.nic || '').toUpperCase() === v && !(prev && c.qid === prev.client_uuid));
          if (local) { h.className = 'hint err'; h.textContent = t('nic_dup', { c: local.no + ' ' + local.name }); $('#dupov', sh).hidden = false; return; }
          clearTimeout(dupTimer);
          if (navigator.onLine && p) dupTimer = setTimeout(async () => { try { const j = await api('nic', { query: '&nic=' + encodeURIComponent(v), timeout: 8000 }); if (j.ok && j.duplicate) { h.className = 'hint err'; h.textContent = t('nic_dup', { c: j.duplicate.customer_no + ' ' + j.duplicate.full_name }); $('#dupov', sh).hidden = false; } } catch (e) { /* offline */ } }, 500);
        };
        f.nic.oninput = nicCheck; f.dob.oninput = () => { delete f.dob.dataset.auto; }; f.gender.onchange = () => { delete f.gender.dataset.auto; };
        if (d.nic) nicCheck();
        $$('[data-k]', sh).forEach((inp) => inp.onchange = async () => {
          const file = inp.files[0]; if (!file) return;
          try { photos[inp.dataset.k] = await compress(file); const ph = inp.closest('.ph'); ph.classList.add('has'); ph.style.backgroundImage = `url(${await compress(file, 240, 0.6)})`; photos[inp.dataset.k + '_p'] = ph.style.backgroundImage.slice(5, -2); } catch (e) { toast(t('photo_error'), 'err'); }
        });
        $('#rsave', sh).onclick = async () => {
          const v = Object.fromEntries(new FormData(f).entries());
          v.nic = (v.nic || '').replace(/\s+/g, '').toUpperCase(); v.mobile = (v.mobile || '').replace(/[\s-]/g, '');
          const err = [];
          if (!v.full_name.trim()) err.push(t('need_name'));
          if (!/^(?:\+?94|0)?7\d{8}$/.test(v.mobile)) err.push(t('need_mobile'));
          if (!v.nic) err.push(t('need_nic'));
          else if (!nicParse(v.nic) && strict && !v.nic_override) err.push(t('nic_bad'));
          if (!$('#dupov', sh).hidden && !v.dup_override) err.push(t('need_dup_tick'));
          if (!v.curr_address.trim()) err.push(t('need_address'));
          if (v.monthly_income && !(num(v.monthly_income) >= 0)) err.push(t('bad_income'));
          if (err.length) { toast(err[0], 'err'); return; }
          if (!gps && !confirm(t('no_gps_confirm'))) return;
          const cust = { ...v, nic_override: v.nic_override ? 1 : 0, dup_override: v.dup_override ? 1 : 0 };
          if (gps) Object.assign(cust, { lat: gps.lat.toFixed(7), lng: gps.lng.toFixed(7), acc: gps.acc });
          const id = prev ? prev.client_uuid : uuid();
          const items = [{ client_uuid: id, type: 'customer', customer: cust, name: cust.full_name }];
          for (const k of ['photo', 'nic_front', 'nic_back']) if (photos[k]) items.push({ client_uuid: uuid(), type: 'photo', customer_ref: id, doc_type: k, data: photos[k], preview: photos[k + '_p'], name: cust.full_name });
          if (prev) { await IDB.qDel(prev.client_uuid); }
          closeThen(async () => { await enqueue(items); toast(t('customer_saved'), 'ok'); go('cust', 'q:' + id); });
        };
      },
    });
  }

  // --- map
  let MAP = null;
  function tiles(map) { L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map); }
  function destroyMap() { if (MAP) { MAP.remove(); MAP = null; } }
  function miniMap(id, c) {
    const el = document.getElementById(id); if (!el || !window.L || el._leaflet_id) return;
    const m = L.map(el, { zoomControl: false, attributionControl: false, dragging: false, scrollWheelZoom: false, doubleClickZoom: false, touchZoom: false }).setView([c.lat, c.lng], 16);
    tiles(m); L.marker([c.lat, c.lng]).addTo(m);
    if (S.pos) L.marker([S.pos.lat, S.pos.lng], { icon: L.divIcon({ className: '', html: '<div class="me-dot"></div>', iconSize: [16, 16] }) }).addTo(m);
    m.on('click', () => window.open(dirUrl(c), '_blank'));
  }
  function vMap(el) {
    const f = S.f; const LBy = {}; loans().forEach((l) => { (LBy[l.customer_id] = LBy[l.customer_id] || []).push(l); });
    const pts = customers().filter((c) => c.lat != null && (!f.mapMine || c.mine));
    const near = S.pos ? pts.map((c) => ({ c, d: dist(S.pos, c) })).sort((a, b) => a.d - b.d).slice(0, 30) : [];
    const noPin = customers().filter((c) => c.lat == null && c.mine).length;
    el.innerHTML = `<div class="chips" style="margin:0 0 10px"><button class="chip ${f.mapMine ? 'on' : ''}" data-f="mapMine">${t('mine')}</button><button class="chip ${!f.mapMine ? 'on' : ''}" data-f="mapAll">${t('filter_all')}</button><button class="chip" data-act="locate"><i class="fa-solid fa-location-crosshairs"></i> ${t('my_location')}</button></div>
      <div class="mapbox" id="map">${!window.L ? `<div class="off">${t('map_unavailable')}</div>` : !S.online ? `<div class="off" style="background:rgba(241,245,249,.55);align-items:flex-end;padding-bottom:12px">${t('map_offline')}</div>` : ''}</div>
      ${noPin ? `<div class="banner info"><i class="fa-solid fa-location-pin-lock"></i><div>${t('no_pin_n', { n: noPin })}</div><button class="btn xs" data-act="nopin">${t('view')}</button></div>` : ''}
      <div class="sec">${t('nearest_customers')}</div>
      ${!S.pos ? `<div class="card row"><i class="fa-solid fa-location-crosshairs t-blue"></i><div class="grow small">${t('need_my_location')}</div><button class="btn sm pri" data-act="locate">${t('find_me')}</button></div>` : ''}
      ${near.map(({ c, d }) => { const ls = LBy[c.id] || []; const due = ls.reduce((a, l) => a + Math.max(0, num(l.due_now) - l.queued), 0); return `<div class="item"><a href="#cust/${encodeURIComponent(c.id)}" class="av" style="background:${avColor(c.name)}">${esc(initials(c.name))}</a>
        <a href="#cust/${encodeURIComponent(c.id)}" class="grow" style="color:inherit"><div class="t1 ell">${esc(c.name)}</div><div class="t2 ell"><i class="fa-solid fa-location-arrow"></i> ${fmtDist(d)}${due > 0 ? ` · <span class="t-amber b">${t('due')} ${money0(due)}</span>` : ''}</div></a>
        <a class="btn sm" href="${dirUrl(c)}" target="_blank" rel="noopener"><i class="fa-solid fa-diamond-turn-right"></i></a></div>`; }).join('')}`;
    if (!window.L) return;
    destroyMap();
    MAP = L.map('map', { zoomControl: true }).setView(S.pos ? [S.pos.lat, S.pos.lng] : pts[0] ? [pts[0].lat, pts[0].lng] : [7.8731, 80.7718], S.pos || pts[0] ? 14 : 7);
    tiles(MAP);
    const bounds = [];
    for (const c of pts) {
      const ls = LBy[c.id] || []; const due = ls.reduce((a, l) => a + Math.max(0, num(l.due_now) - l.queued), 0); const arr = ls.some((l) => num(l.arrears) > 0);
      const icon = L.divIcon({ className: '', html: `<div class="pin ${arr ? 'arr' : due > 0 ? 'due' : ''}"><span>${esc(initials(c.name))}</span></div>`, iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -28] });
      L.marker([c.lat, c.lng], { icon }).addTo(MAP).bindPopup(`<b>${esc(c.name)}</b><br>${esc(c.no)}${due > 0 ? `<br>${t('due')} <b>${money(due)}</b>` : ''}<br><a href="#cust/${encodeURIComponent(c.id)}">${t('open')}</a> · <a href="${dirUrl(c)}" target="_blank" rel="noopener">${t('directions')}</a>`);
      bounds.push([c.lat, c.lng]);
    }
    if (S.pos) { L.marker([S.pos.lat, S.pos.lng], { icon: L.divIcon({ className: '', html: '<div class="me-dot"></div>', iconSize: [16, 16] }), zIndexOffset: 1000 }).addTo(MAP); bounds.push([S.pos.lat, S.pos.lng]); }
    if (bounds.length > 1 && !S.pos) MAP.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
  }

  // --- sync + settings
  function vSync(el) {
    const icons = { payment: 'fa-money-bill-wave', visit: 'fa-person-walking', customer: 'fa-user-plus', location: 'fa-location-dot', photo: 'fa-camera', savings: 'fa-piggy-bank' };
    const label = (q) => ({ savings: t('q_savings', { a: money(q.amount) }), payment: t('q_payment', { a: money(q.amount) }), visit: t('o_' + q.outcome) || q.outcome, customer: t('q_customer'), location: t('q_location'), photo: t('q_photo') }[q.type]);
    const items = [...S.queue].reverse();
    const pend = pendingCount();
    el.innerHTML = banners() + `<div class="card"><div class="sync">
        <div class="ic ${S.syncError && S.syncError !== 'offline' || failedCount() ? 'err' : pend ? 'wait' : ''}"><i class="fa-solid ${pend ? 'fa-cloud-arrow-up' : 'fa-circle-check'}"></i></div>
        <div class="grow"><div class="b">${pend ? t('pending_n', { n: pend }) : t('all_synced')}</div><div class="small muted">${t('last_sync')}: ${ago(S.lastSync)}</div>
        ${S.syncError ? `<div class="small ${S.syncError === 'offline' ? 'muted' : 't-red'}">${esc(S.syncError === 'offline' ? t('server_unreachable') : S.syncError)}</div>` : ''}</div></div>
        <div class="row mt wrapbtns"><button class="btn pri grow" data-act="sync" ${S.syncing || !S.online ? 'disabled' : ''}><i class="fa-solid fa-rotate ${S.syncing ? 'fa-spin' : ''}"></i> ${t('sync_now')}</button><button class="btn" data-act="refresh" ${!S.online ? 'disabled' : ''}><i class="fa-solid fa-cloud-arrow-down"></i> ${t('refresh')}</button></div>
        ${!S.online ? `<div class="hint mt"><i class="fa-solid fa-plane"></i> ${t('offline_auto')}</div>` : ''}</div>
      <div class="sec">${t('entries_phone')}</div>
      <div class="card" style="padding:4px 14px">${items.map((q) => `<div class="q"><div class="ic ${q.state}"><i class="fa-solid ${icons[q.type]}"></i></div>
        <div class="grow"><div class="b ell">${esc(q.name || q.loan_no || '')}</div><div class="small">${esc(label(q))}${q.loan_no ? ' · ' + esc(q.loan_no) : ''}</div>
          <div class="tiny ${q.state === 'failed' ? 't-red' : q.state === 'done' ? 't-green' : 'muted'}">${q.state === 'done' ? '<i class="fa-solid fa-check"></i> ' + esc((q.result && (q.result.receipt_no || q.result.customer_no)) || t('synced')) : q.state === 'failed' ? esc(q.error) : (q.error ? esc(q.error) : t('waiting_sync'))} · ${new Date(q.created).toLocaleString()}</div>
          ${(q.type === 'payment' || q.type === 'savings') && q.state !== 'failed' ? `<button class="btn xs" style="margin-top:6px" data-act="reprint" data-id="${q.client_uuid}"><i class="fa-solid fa-print"></i> ${t('print_receipt')}</button>` : ''}
          ${q.state === 'failed' ? `<div class="row" style="gap:6px;margin-top:6px">${q.type === 'customer' ? `<button class="btn xs pri" data-act="fixcust" data-id="${q.client_uuid}">${t('fix')}</button>` : `<button class="btn xs" data-act="retry" data-id="${q.client_uuid}">${t('retry')}</button>`}<button class="btn xs red" data-act="delq" data-id="${q.client_uuid}">${t('delete')}</button></div>` : ''}</div></div>`).join('') || `<div class="empty" style="padding:24px"><i class="fa-solid fa-inbox"></i>${t('no_entries')}</div>`}</div>
      ${printCard()}
      <div class="sec">${t('settings')}</div>
      <div class="card">
        <div class="field"><label>${t('language')}</label><div class="chips" style="margin:0">${[['en', 'English'], ['si', 'සිංහල'], ['ta', 'தமிழ்']].map(([l, n]) => `<button class="chip ${LANG === l ? 'on' : ''}" data-act="lang" data-l="${l}">${n}</button>`).join('')}</div></div>
        <dl class="kv small"><dt>${t('signed_in_as')}</dt><dd>${esc(S.acc.name)} (${esc(S.acc.username)})</dd>${S.acc.user ? `<dt>${t('company')}</dt><dd>${esc(S.acc.user.company)}</dd><dt>${t('role')}</dt><dd>${esc(S.acc.user.role || '')}</dd>` : ''}
          <dt>${t('saved_list')}</dt><dd>${S.data ? t('n_customers', { n: S.data.customers.length }) + ', ' + t('n_loans', { n: S.data.loans.length }) : '-'}</dd><dt>${t('version')}</dt><dd>${esc(VERSION)}</dd></dl>
        <div class="row mt" style="flex-wrap:wrap">${S.installEvt ? `<button class="btn sm pri" data-act="install"><i class="fa-solid fa-download"></i> ${t('install')}</button>` : ''}
          <button class="btn sm" data-act="lock"><i class="fa-solid fa-lock"></i> ${t('lock')}</button><button class="btn sm red" data-act="signout"><i class="fa-solid fa-right-from-bracket"></i> ${t('signout_clear')}</button></div>
        <div class="hint mt">${t('lock_hint')}</div></div>`;
  }

  // ------------------------------------------------------------------ bottom sheets
  let SH = null, afterBack = null;
  function sheet(o) {
    closeSheet(true);
    if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
    const bg = document.createElement('div'); bg.className = 'sheet-bg';
    const sh = document.createElement('div'); sh.className = 'sheet' + (o.full ? ' full' : '');
    sh.innerHTML = `<div class="hd"><h4>${esc(o.title)}</h4><button class="x" aria-label="close"><i class="fa-solid fa-xmark"></i></button></div><div class="bd">${o.body}</div>${o.foot ? `<div class="ft">${o.foot}</div>` : ''}`;
    document.body.append(bg, sh); document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => { bg.classList.add('show'); sh.classList.add('show'); });
    SH = { bg, sh, o };
    history.pushState({ sheet: 1 }, '');
    bg.onclick = () => history.back(); $('.x', sh).onclick = () => history.back();
    if (o.init) o.init(sh);
  }
  /** Close the panel, then run fn (e.g. open another page) once the browser has gone back. */
  function closeThen(fn) { if (SH && history.state && history.state.sheet) { afterBack = fn; closeSheet(); } else { closeSheet(true); fn(); } }
  function closeSheet(silent) {
    if (!SH) return;
    const { bg, sh, o } = SH; SH = null;
    bg.classList.remove('show'); sh.classList.remove('show'); setTimeout(() => { bg.remove(); sh.remove(); if (S.update) setTimeout(autoUpdate, 1500); }, 260);
    document.body.style.overflow = '';
    if (o.onClose) o.onClose();
    if (!silent && history.state && history.state.sheet) history.back();
  }
  window.addEventListener('popstate', () => {
    if (SH) closeSheet(true);
    if (afterBack) { const f = afterBack; afterBack = null; setTimeout(f, 0); }
  });

  // ------------------------------------------------------------------ events
  document.addEventListener('click', async (e) => {
    const a = e.target.closest('[data-act],[data-f]'); if (!a || !S.acc) return;
    if (a.dataset.f) {
      const f = a.dataset.f, v = a.dataset.v;
      if (f === 'mine') S.f.mine = !S.f.mine; else if (f === 'mapMine') S.f.mapMine = true; else if (f === 'mapAll') S.f.mapMine = false;
      else if (f === 'sort') { S.f.sort = S.f.sort === v ? 'route' : v; if (v === 'near' && S.f.sort === 'near' && !S.pos) { toast(t('gps_finding')); await getPos(); } }
      else S.f[f] = v;
      S.fresh = true; render(); return;
    }
    const act = a.dataset.act;
    if (act !== 'pin' && act !== 'fixcust' && a.tagName === 'A' && a.getAttribute('href') === '#') e.preventDefault();
    switch (act) {
      case 'collect': collectSheet(+a.dataset.loan); break;
      case 'sdeposit': { const c = custMap().get(a.dataset.id); if (c) savingsSheet(c); break; }
      case 'center': e.preventDefault(); centerSheet(+a.dataset.id); break;
      case 'register': e.preventDefault(); openRegister(); break;
      case 'sync': sync(true); break;
      case 'refresh': refresh(); break;
      case 'reload': if (navigator.serviceWorker && navigator.serviceWorker.controller) { const r = await navigator.serviceWorker.getRegistration(); if (r) await r.update(); } location.reload(); break;
      case 'relogin': { const u = S.acc.username; S.acc = null; showLogin(u, t('signin_again')); break; }
      case 'pin': { const c = custMap().get(a.dataset.id); if (c) pinSheet(c); break; }
      case 'fixcust': { const q = S.queue.find((x) => x.client_uuid === a.dataset.id); if (q) openRegister(q); break; }
      case 'retry': { const q = S.queue.find((x) => x.client_uuid === a.dataset.id); if (q) { q.state = 'pending'; q.error = null; await IDB.qPut(q); await loadQueue(); sync(true); } break; }
      case 'delq': { const q = S.queue.find((x) => x.client_uuid === a.dataset.id); if (q && confirm(t('confirm_delete'))) { await IDB.qDel(q.client_uuid); if (q.type === 'customer') for (const x of S.queue.filter((y) => y.customer_ref === q.client_uuid)) await IDB.qDel(x.client_uuid); await loadQueue(); render(); } break; }
      case 'lang': LANG = a.dataset.l; await IDB.set('lang', LANG); buildShell(); S.fresh = true; render(); break;
      case 'lock': lock(); break;
      case 'signout': signOutFull(); break;
      case 'install': if (S.installEvt) { S.installEvt.prompt(); S.installEvt = null; render(); } break;
      case 'locate': toast(t('gps_finding')); if (await getPos(15000)) { S.fresh = true; render(); } else toast(t('gps_none'), 'err'); break;
      case 'nopin': S.f.cust = 'nopin'; go('customers'); break;
      case 'pset': { const k = a.dataset.k; let v = a.dataset.v; if (k === 'paper' || k === 'copies') v = +v; await savePrint({ [k]: v }); break; }
      case 'pconnect': try { await FCP.BT.connect(true); toast(t('p_connected', { n: FCP.BT.name }), 'ok'); } catch (err) { toast(err && err.name === 'NotFoundError' ? t('print_cancelled') : err && err.message === 'nochar' ? t('print_nochar') : t('print_failed'), 'err'); } render(); break;
      case 'pforget': FCP.BT.forget(); render(); break;
      case 'ptest': printReceipts([{ client_uuid: 'test0000', type: 'payment', name: 'Test Customer', loan_no: 'LN-TEST', amount: '1234.50', date: today(), created: Date.now(), outcome: 'paid', rc: { customer_no: 'C-0001', balance: 25000, arrears: 0, next_due: addDays(7) + ' ' + money(1234.5) } }]); break;
      case 'reprint': { const q = S.queue.find((x) => x.client_uuid === a.dataset.id); if (q) printReceipts([q], true); break; }
      default: break;
    }
  });

  document.addEventListener('change', (e) => { if (e.target && e.target.id === 'pauto' && S.acc) savePrint({ auto: e.target.checked }); });
  window.addEventListener('hashchange', () => { if (S.acc) { route(); if (S.update) autoUpdate(); } });
  window.addEventListener('online', () => { S.online = true; render(); if (S.acc) { sync(); if (!S.data || Date.now() - genAt() > 600000) refresh(true); } });
  window.addEventListener('offline', () => { S.online = false; render(); });
  document.addEventListener('visibilitychange', () => { if (!document.hidden && S.acc && navigator.onLine) { if (S.update) autoUpdate(); else ping(); sync(); if (Date.now() - genAt() > 600000) refresh(true); } });
  window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); S.installEvt = e; render(); });
  setInterval(() => { if (S.acc && navigator.onLine) { sync(); if (Date.now() - genAt() > 900000) refresh(true); } }, 60000);
  setInterval(() => { if (S.acc && navigator.onLine && !S.update) ping(); }, 900000);

  // ------------------------------------------------------------------ start
  (async () => {
    if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js?v=' + encodeURIComponent(VERSION)).catch(() => {});
    if (navigator.storage && navigator.storage.persist) navigator.storage.persist().catch(() => {});
    try { await IDB.open(); } catch (e) { $('#splash').innerHTML = '<p style="padding:20px;font-family:sans-serif">This browser cannot store data. Please use Chrome.</p>'; return; }
    S.device = (await IDB.get('device')) || ('dev-' + uuid().slice(0, 13)); await IDB.set('device', S.device);
    LANG = (await IDB.get('lang')) || 'en';
    const cur = await IDB.get('current'); const un = await IDB.get('unlocked'); const accs = await accounts();
    $('#splash').remove();
    if (cur && accs[cur] && un && un.username === cur && un.until > Date.now()) { S.acc = accs[cur]; await enter(); }
    else showLogin(cur || '');
  })();
})();
