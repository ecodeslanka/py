/* =====================================================================
   Director Expenses — single page mobile app (vanilla JS, no build step)
   ===================================================================== */
'use strict';

/* ---------------- helpers ---------------- */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const S = { user: null, companies: [], categories: [], settings: { currency: 'LKR', r2: {} } };

const ICONS = {
  home: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
  chart: '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>',
  settings: '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  back: '<path d="m15 18-6-6 6-6"/>',
  more: '<circle cx="12" cy="5" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/><circle cx="12" cy="19" r="1.2" fill="currentColor"/>',
  edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
  trash: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/>',
  camera: '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
  image: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
  file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
  clip: '<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>',
  x: '<path d="M18 6 6 18M6 6l12 12"/>',
  link: '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
  moon: '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
  sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
  cloud: '<path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/>',
  tag: '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.2" fill="currentColor"/>',
  lock: '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
  logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
  building: '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
  sheet: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/>',
  download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
  search: '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
  check: '<path d="M20 6 9 17l-5-5"/>',
  calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  chev: '<path d="m9 18 6-6-6-6"/>',
  wallet: '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/>',
  external: '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
  coins: '<circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8M12 18V6"/>',
  star: '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
  alert: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
  user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
  crop: '<path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/>',
  rotate: '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
  scan: '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/>',
  receipt: '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 2 2V2l-2 2-3-2-3 2-3-2-3 2-3-2z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
};
const ic = (n, cls = '') => `<svg class="ic ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ICONS[n] || ''}</svg>`;

const LOGO = '<svg viewBox="0 0 64 64"><rect width="64" height="64" rx="18" fill="rgba(255,255,255,.16)"/><path d="M20 18h14a14 14 0 0 1 0 28H20z" fill="none" stroke="#fff" stroke-width="5" stroke-linejoin="round"/><path d="M27 32h13" stroke="#7dd3fc" stroke-width="5" stroke-linecap="round"/></svg>';

/* ---------------- formatting / dates ---------------- */
const num = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const money = (n) => `${S.settings.currency ? S.settings.currency + ' ' : ''}${num(n)}`;
const iso = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const today = () => iso(new Date());
const prettyDate = (s, opts = { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) => {
  if (!s) return '';
  const d = new Date(String(s).slice(0, 10) + 'T00:00:00');
  return isNaN(d) ? s : d.toLocaleDateString(undefined, opts);
};
function periodRange(p) {
  const d = new Date(); const y = d.getFullYear(); const m = d.getMonth();
  switch (p) {
    case 'today': return { from: today(), to: today() };
    case 'week': { const s = new Date(d); s.setDate(d.getDate() - ((d.getDay() + 6) % 7)); return { from: iso(s), to: today() }; }
    case 'month': return { from: iso(new Date(y, m, 1)), to: iso(new Date(y, m + 1, 0)) };
    case 'last': return { from: iso(new Date(y, m - 1, 1)), to: iso(new Date(y, m, 0)) };
    case 'year': return { from: iso(new Date(y, 0, 1)), to: iso(new Date(y, 11, 31)) };
    default: return { from: '', to: '' };
  }
}
const PERIODS = [['month', 'This month'], ['last', 'Last month'], ['week', 'This week'], ['year', 'This year'], ['all', 'All time'], ['custom', 'Custom']];
const initials = (name) => String(name).trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase() || '?';
const GRADS = [
  ['#1e40af', '#06b6d4'], ['#2563eb', '#7c3aed'], ['#0284c7', '#22d3ee'], ['#4f46e5', '#2563eb'],
  ['#0369a1', '#10b981'], ['#1d4ed8', '#ec4899'], ['#0e7490', '#3b82f6'], ['#7c3aed', '#06b6d4'],
];
const gradFor = (id) => { const g = GRADS[Number(id) % GRADS.length]; return `linear-gradient(135deg,${g[0]},${g[1]})`; };
const fileSize = (b) => (b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB');

/* ---------------- API ---------------- */
async function api(method, url, body) {
  const opt = { method, headers: {}, credentials: 'same-origin' };
  if (body instanceof FormData) opt.body = body;
  else if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
  let res;
  try { res = await fetch(url, opt); } catch { throw new Error('No internet connection'); }
  let data = null;
  try { data = await res.json(); } catch { /* not json */ }
  if (res.status === 401 && !url.startsWith('/api/auth/')) { showLogin(); throw new Error('Session expired, please sign in'); }
  if (!res.ok) throw new Error(data?.error || `Request failed (${res.status})`);
  return data;
}
function xhrUpload(method, url, fd, onProgress) {
  return new Promise((resolve, reject) => {
    const x = new XMLHttpRequest();
    x.open(method, url);
    x.upload.onprogress = (e) => e.lengthComputable && onProgress?.(e.loaded / e.total);
    x.onload = () => {
      let d = null; try { d = JSON.parse(x.responseText); } catch { /* ignore */ }
      if (x.status === 401) { showLogin(); return reject(new Error('Session expired')); }
      x.status >= 200 && x.status < 300 ? resolve(d) : reject(new Error(d?.error || `Upload failed (${x.status})`));
    };
    x.onerror = () => reject(new Error('Network error during upload'));
    x.send(fd);
  });
}

/* ---------------- UI primitives ---------------- */
function toast(msg, type = '') {
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `${type === 'ok' ? ic('check', 'sm') : type === 'err' ? ic('alert', 'sm') : ''}<span>${esc(msg)}</span>`;
  $('#toasts').append(el);
  setTimeout(() => { el.classList.add('out'); setTimeout(() => el.remove(), 260); }, type === 'err' ? 4000 : 2600);
}

const sheetStack = [];
const pendingCloses = [];
function openSheet(inner, { full = false, dialog = false, compact = false, onClose } = {}) {
  const wrap = document.createElement('div');
  wrap.className = `sheet-wrap${dialog ? ' dialog' : ''}`;
  wrap.innerHTML = `<div class="sheet-backdrop"></div><div class="sheet${full ? ' full' : ''}${dialog ? ' dialog' : ''}${compact ? ' compact' : ''}">${dialog ? '' : '<div class="sheet-handle"></div>'}${inner}</div>`;
  $('#sheets').append(wrap);
  requestAnimationFrame(() => requestAnimationFrame(() => wrap.classList.add('open')));
  const entry = { wrap, onClose };
  sheetStack.push(entry);
  history.pushState({ sheet: sheetStack.length }, '');
  $('.sheet-backdrop', wrap).addEventListener('click', () => closeSheet());
  $$('[data-close]', wrap).forEach((b) => b.addEventListener('click', () => closeSheet()));
  return $('.sheet', wrap);
}
function closeSheet() {
  return new Promise((resolve) => {
    if (!sheetStack.length) return resolve();
    pendingCloses.push(resolve);
    history.back();
  });
}
function removeTopSheet() {
  const e = sheetStack.pop();
  if (!e) return;
  e.wrap.classList.remove('open');
  setTimeout(() => e.wrap.remove(), 340);
  e.onClose?.();
}
window.addEventListener('popstate', () => {
  if (window.__scanEditor) { window.__scanEditor.close(); return; }
  if ($('.viewer')) { $('.viewer').remove(); return; }
  if (sheetStack.length) { removeTopSheet(); pendingCloses.shift()?.(); }
});
const sheetHead = (title) => `<div class="sheet-head"><h3>${esc(title)}</h3><button class="sheet-close" data-close aria-label="Close">${ic('x', 'sm')}</button></div>`;

function confirmDlg({ title, text = '', ok = 'Delete', danger = true, icon = 'trash' }) {
  return new Promise((resolve) => {
    let result = false;
    const el = openSheet(`
      <div class="dialog-ic ${danger ? '' : 'info'}">${ic(icon, 'lg')}</div>
      <h3>${esc(title)}</h3><p>${esc(text)}</p>
      <div class="btn-row"><button class="btn" data-close>Cancel</button>
      <button class="btn ${danger ? 'danger-solid' : 'primary'}" id="dlgOk">${esc(ok)}</button></div>`,
    { dialog: true, onClose: () => resolve(result) });
    $('#dlgOk', el).onclick = () => { result = true; closeSheet(); };
  });
}

function actionSheet(title, actions) {
  return new Promise((resolve) => {
    let chosen = null;
    const el = openSheet(`${sheetHead(title)}<div class="action-list">${actions.map((a, i) =>
      `<button class="action ${a.danger ? 'danger' : ''}" data-i="${i}">${ic(a.icon)}<span>${esc(a.label)}</span></button>`).join('')}</div>`,
    { onClose: () => setTimeout(() => resolve(chosen), 0) });
    $$('.action', el).forEach((b) => b.onclick = () => { chosen = actions[b.dataset.i].value; closeSheet(); });
  });
}

function btnLoading(btn, on, label) {
  if (on) { btn.dataset.label = btn.innerHTML; btn.disabled = true; btn.innerHTML = `<span class="spinner"></span>${label ? `<span>${esc(label)}</span>` : ''}`; }
  else { btn.disabled = false; if (btn.dataset.label) btn.innerHTML = btn.dataset.label; }
}

/* ---------------- theme ---------------- */
function theme() { return document.documentElement.getAttribute('data-theme') || 'light'; }
function setTheme(t) {
  document.documentElement.setAttribute('data-theme', t);
  try { localStorage.setItem('de-theme', t); } catch { /* ignore */ }
  $('meta[name="theme-color"]').setAttribute('content', t === 'dark' ? '#172554' : '#1d4ed8');
  $$('[data-theme-ic]').forEach((b) => { b.innerHTML = ic(t === 'dark' ? 'sun' : 'moon'); });
  const sw = $('#darkSwitch'); if (sw) sw.checked = t === 'dark';
}
const toggleTheme = () => setTheme(theme() === 'dark' ? 'light' : 'dark');

/* ---------------- shell / router ---------------- */
function shell() {
  $('#app').innerHTML = `<main id="view"></main>
    <nav class="tabbar">
      <a class="tab" href="#/" data-tab="home"><span class="tab-ic">${ic('home')}</span>Home</a>
      <a class="tab" href="#/reports" data-tab="reports"><span class="tab-ic">${ic('chart')}</span>Reports</a>
      <a class="tab" href="#/settings" data-tab="settings"><span class="tab-ic">${ic('settings')}</span>Settings</a>
    </nav>`;
}
const ROUTES = [
  [/^#?\/?$/, 'home', viewHome],
  [/^#\/company\/(\d+)$/, 'home', viewCompany],
  [/^#\/reports$/, 'reports', viewReports],
  [/^#\/settings$/, 'settings', viewSettings],
  [/^#\/categories$/, 'settings', viewCategories],
  [/^#\/storage$/, 'settings', viewStorage],
];
function route() {
  if (!S.user) return;
  if (!$('#view')) shell();
  const h = location.hash || '#/';
  for (const [re, tab, fn] of ROUTES) {
    const m = h.match(re);
    if (m) {
      $$('.tab').forEach((t) => t.classList.toggle('active', t.dataset.tab === tab));
      window.scrollTo(0, 0);
      fn(...m.slice(1));
      return;
    }
  }
  location.hash = '#/';
}
window.addEventListener('hashchange', route);
const view = (html) => { const v = $('#view'); v.innerHTML = `<div class="view">${html}</div>`; return v; };

/* ---------------- data loaders ---------------- */
async function loadCategories() { S.categories = await api('GET', '/api/categories'); return S.categories; }
async function loadSettings() { S.settings = await api('GET', '/api/settings'); return S.settings; }
const catById = (id) => S.categories.find((c) => c.id === Number(id));
const defaultCat = () => S.categories.find((c) => c.is_default) || S.categories[0];

/* =====================================================================
   LOGIN
   ===================================================================== */
function showLogin() {
  S.user = null;
  while (sheetStack.length) removeTopSheet();
  $('#app').innerHTML = `
    <div class="login">
      <div class="login-brand">
        <div class="logo">${LOGO}</div>
        <h1>Director<br>Expenses</h1>
        <p>Track every company expense, with receipts, in seconds.</p>
      </div>
      <form class="login-card" id="loginForm" autocomplete="on">
        <h2>Welcome back 👋</h2>
        <p class="muted">Sign in to continue</p>
        <div class="field input-icon">${ic('user', 'sm')}<input class="input" name="username" placeholder="Username" autocomplete="username" autocapitalize="none" required></div>
        <div class="field input-icon">${ic('lock', 'sm')}<input class="input" name="password" type="password" placeholder="Password" autocomplete="current-password" required></div>
        <button class="btn primary block" type="submit">Sign in</button>
      </form>
    </div>`;
  $('#loginForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = $('button[type=submit]', e.target);
    btnLoading(btn, true, 'Signing in…');
    try {
      const fd = new FormData(e.target);
      const r = await api('POST', '/api/auth/login', { username: fd.get('username'), password: fd.get('password') });
      S.user = r.user;
      await Promise.all([loadCategories(), loadSettings()]);
      shell(); route();
      toast('Signed in', 'ok');
    } catch (err) { toast(err.message, 'err'); btnLoading(btn, false); }
  };
}

/* =====================================================================
   HOME — companies
   ===================================================================== */
async function viewHome() {
  const hour = new Date().getHours();
  const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  const v = view(`
    <header class="hero">
      <div class="hero-top">
        <div><div class="hello">${greet} 👋</div><h1>Director Expenses</h1></div>
        <button class="glass-btn" data-theme-ic aria-label="Toggle theme">${ic(theme() === 'dark' ? 'sun' : 'moon')}</button>
      </div>
      <div class="hero-card">
        <div class="label">This month · all companies</div>
        <div class="big" id="monthTotal">…</div>
        <div class="stats"><span>${ic('building', 'xs')}<b id="coCount">0</b> companies</span><span>${ic('receipt', 'xs')}<b id="expCount">0</b> expenses</span></div>
      </div>
    </header>
    <section class="section">
      <div class="section-head"><h2>Companies</h2><button class="link-btn" id="addCo">${ic('plus', 'sm')}Add</button></div>
      <div class="list" id="coList">${'<div class="skel"></div>'.repeat(3)}</div>
    </section>`);
  $('[data-theme-ic]', v).onclick = toggleTheme;
  $('#addCo').onclick = () => companyForm();
  try {
    S.companies = await api('GET', '/api/companies');
    renderCompanies();
  } catch (e) {
    $('#coList').innerHTML = `<div class="empty"><div class="em-ic">⚠️</div><h3>Couldn't load</h3><p>${esc(e.message)}</p><button class="btn primary" onclick="route()">Retry</button></div>`;
  }
}

function renderCompanies() {
  const list = $('#coList'); if (!list) return;
  const month = S.companies.reduce((s, c) => s + Number(c.month_total), 0);
  const count = S.companies.reduce((s, c) => s + Number(c.expense_count), 0);
  $('#monthTotal').textContent = money(month);
  $('#coCount').textContent = S.companies.length;
  $('#expCount').textContent = count;
  if (!S.companies.length) {
    list.innerHTML = `<div class="empty"><div class="em-ic">🏢</div><h3>No companies yet</h3><p>Add your first company to start tracking expenses.</p>
      <button class="btn primary" id="emptyAdd">${ic('plus', 'sm')}Add company</button></div>`;
    $('#emptyAdd').onclick = () => companyForm();
    return;
  }
  list.innerHTML = S.companies.map((c, i) => `
    <div class="co-card" data-id="${c.id}" style="animation-delay:${i * 40}ms">
      <div class="avatar" style="background:${gradFor(c.id)}">${esc(initials(c.name))}</div>
      <div class="co-info"><div class="co-name">${esc(c.name)}</div>
        <div class="co-meta">${c.expense_count} expense${c.expense_count == 1 ? '' : 's'}${c.last_date ? ' · ' + prettyDate(c.last_date, { day: 'numeric', month: 'short' }) : ''}</div></div>
      <div class="co-amt"><b>${money(c.month_total)}</b><small>this month</small></div>
      <button class="icon-btn" data-more aria-label="More">${ic('more')}</button>
    </div>`).join('');
  $$('.co-card', list).forEach((el) => {
    el.onclick = (e) => {
      const co = S.companies.find((c) => c.id === Number(el.dataset.id));
      if (e.target.closest('[data-more]')) return companyActions(co);
      location.hash = `#/company/${co.id}`;
    };
  });
}

async function companyActions(co) {
  const a = await actionSheet(co.name, [
    { icon: 'receipt', label: 'Open expenses', value: 'open' },
    { icon: 'edit', label: 'Edit name', value: 'edit' },
    { icon: 'trash', label: 'Delete company', value: 'delete', danger: true },
  ]);
  if (a === 'open') location.hash = `#/company/${co.id}`;
  if (a === 'edit') companyForm(co);
  if (a === 'delete') deleteCompany(co);
}

function companyForm(co = null) {
  const el = openSheet(`${sheetHead(co ? 'Edit company' : 'New company')}
    <form id="coForm">
      <div class="field"><label>Company name</label>
        <div class="input-icon">${ic('building', 'sm')}<input class="input" name="name" maxlength="150" placeholder="e.g. ABC Holdings (Pvt) Ltd" value="${esc(co?.name || '')}" required></div></div>
      <button class="btn primary block" type="submit">${ic('check', 'sm')}${co ? 'Save changes' : 'Add company'}</button>
    </form>`);
  const input = $('input', el);
  setTimeout(() => input.focus(), 350);
  $('#coForm', el).onsubmit = async (e) => {
    e.preventDefault();
    const btn = $('button[type=submit]', el);
    btnLoading(btn, true);
    try {
      if (co) await api('PUT', `/api/companies/${co.id}`, { name: input.value });
      else await api('POST', '/api/companies', { name: input.value });
      await closeSheet();
      toast(co ? 'Company updated' : 'Company added', 'ok');
      route();
    } catch (err) { toast(err.message, 'err'); btnLoading(btn, false); }
  };
}

async function deleteCompany(co) {
  const ok = await confirmDlg({ title: `Delete "${co.name}"?`, text: 'All expenses and uploaded files of this company will be permanently deleted.' });
  if (!ok) return;
  try {
    await api('DELETE', `/api/companies/${co.id}`);
    toast('Company deleted', 'ok');
    if (location.hash.startsWith('#/company')) location.hash = '#/'; else route();
  } catch (e) { toast(e.message, 'err'); }
}

/* =====================================================================
   COMPANY — expenses list
   ===================================================================== */
const CV = { period: 'month', from: '', to: '', cat: '', q: '' };

async function viewCompany(id) {
  id = Number(id);
  let co = S.companies.find((c) => c.id === id);
  if (CV.companyId !== id) Object.assign(CV, { companyId: id, period: 'month', ...periodRange('month'), cat: '', q: '' });
  const v = view(`
    <header class="hero" style="padding-bottom:22px">
      <div class="hero-top">
        <button class="glass-btn" id="backBtn" aria-label="Back">${ic('back')}</button>
        <div style="flex:1;min-width:0"><div class="hello">Company</div><h1 id="coName" style="font-size:17px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(co?.name || '…')}</h1></div>
        <button class="glass-btn" id="coMore" aria-label="More">${ic('more')}</button>
      </div>
      <div class="hero-card">
        <div class="label" id="periodLabel">Total</div>
        <div class="big" id="periodTotal">…</div>
        <div class="stats"><span>${ic('receipt', 'xs')}<b id="periodCount">0</b> expenses</span></div>
      </div>
      <div class="chips" style="margin-top:14px;position:relative;z-index:1">
        ${PERIODS.map(([k, l]) => `<button class="chip ${CV.period === k ? 'sel' : ''}" data-p="${k}">${l}</button>`).join('')}
      </div>
      <div class="row2 ${CV.period === 'custom' ? '' : 'hidden'}" id="customRange" style="margin-top:12px;position:relative;z-index:1">
        <input type="date" class="input" id="cFrom" value="${CV.from}"><input type="date" class="input" id="cTo" value="${CV.to}">
      </div>
    </header>
    <section class="section" style="padding-top:12px">
      <div class="chips" id="catChips"></div>
      <div class="search input-icon">${ic('search', 'sm')}<input class="input" id="q" placeholder="Search description…" value="${esc(CV.q)}"></div>
      <div id="expList">${'<div class="skel sm" style="margin-bottom:8px"></div>'.repeat(4)}</div>
    </section>
    <button class="fab" id="fabExp">${ic('plus')}<span>Add Expense</span></button>`);

  $('#backBtn').onclick = () => { history.length > 1 ? history.back() : (location.hash = '#/'); };
  $('#fabExp').onclick = () => expenseForm(id);
  $('#coMore').onclick = async () => {
    co = co || await api('GET', `/api/companies/${id}`);
    const a = await actionSheet(co.name, [
      { icon: 'edit', label: 'Edit company name', value: 'edit' },
      { icon: 'chart', label: 'Reports for this company', value: 'report' },
      { icon: 'trash', label: 'Delete company', value: 'delete', danger: true },
    ]);
    if (a === 'edit') companyForm(co);
    if (a === 'delete') deleteCompany(co);
    if (a === 'report') { RV.company = String(id); location.hash = '#/reports'; }
  };
  $$('[data-p]', v).forEach((b) => b.onclick = () => {
    CV.period = b.dataset.p;
    $$('[data-p]', v).forEach((x) => x.classList.toggle('sel', x === b));
    $('#customRange').classList.toggle('hidden', CV.period !== 'custom');
    if (CV.period !== 'custom') Object.assign(CV, periodRange(CV.period));
    loadExpenses();
  });
  $('#cFrom').onchange = (e) => { CV.from = e.target.value; loadExpenses(); };
  $('#cTo').onchange = (e) => { CV.to = e.target.value; loadExpenses(); };
  let t; $('#q').oninput = (e) => { clearTimeout(t); t = setTimeout(() => { CV.q = e.target.value.trim(); loadExpenses(); }, 300); };

  renderCatChips();
  if (!co) {
    try { co = await api('GET', `/api/companies/${id}`); $('#coName').textContent = co.name; }
    catch (e) { toast(e.message, 'err'); location.hash = '#/'; return; }
  }
  loadExpenses();
}

function renderCatChips() {
  const box = $('#catChips'); if (!box) return;
  box.innerHTML = `<button class="chip ${!CV.cat ? 'sel' : ''}" data-c="">All</button>` +
    S.categories.map((c) => `<button class="chip ${String(CV.cat) === String(c.id) ? 'sel' : ''}" data-c="${c.id}">${esc(c.icon)} ${esc(c.name)}</button>`).join('');
  $$('[data-c]', box).forEach((b) => b.onclick = () => {
    CV.cat = b.dataset.c;
    $$('[data-c]', box).forEach((x) => x.classList.toggle('sel', x === b));
    loadExpenses();
  });
}

let loadSeq = 0;
async function loadExpenses() {
  const seq = ++loadSeq;
  const p = new URLSearchParams();
  if (CV.from) p.set('from', CV.from);
  if (CV.to) p.set('to', CV.to);
  if (CV.cat) p.set('category_id', CV.cat);
  if (CV.q) p.set('q', CV.q);
  const label = CV.period === 'custom'
    ? `${CV.from ? prettyDate(CV.from, { day: 'numeric', month: 'short' }) : 'Start'} – ${CV.to ? prettyDate(CV.to, { day: 'numeric', month: 'short' }) : 'Today'}`
    : PERIODS.find(([k]) => k === CV.period)?.[1];
  $('#periodLabel').textContent = label || 'Total';
  try {
    const r = await api('GET', `/api/companies/${CV.companyId}/expenses?${p}`);
    if (seq !== loadSeq || !$('#expList')) return;
    $('#periodTotal').textContent = money(r.total);
    $('#periodCount').textContent = r.count;
    renderExpenses(r.items);
  } catch (e) {
    if ($('#expList')) $('#expList').innerHTML = `<div class="empty"><div class="em-ic">⚠️</div><h3>Couldn't load expenses</h3><p>${esc(e.message)}</p></div>`;
  }
}

function renderExpenses(items) {
  const box = $('#expList');
  if (!items.length) {
    box.innerHTML = `<div class="empty"><div class="em-ic">🧾</div><h3>No expenses here</h3><p>Tap <b>Add Expense</b> to record one with its receipt.</p></div>`;
    return;
  }
  const groups = [];
  for (const it of items) {
    let g = groups[groups.length - 1];
    if (!g || g.date !== it.expense_date) groups.push(g = { date: it.expense_date, items: [], total: 0 });
    g.items.push(it); g.total += Number(it.amount);
  }
  box.innerHTML = groups.map((g) => `
    <div class="day-head"><span>${prettyDate(g.date)}</span><b>${money(g.total)}</b></div>
    ${g.items.map((it) => `
      <div class="swipe" data-id="${it.id}">
        <div class="swipe-actions"><button data-del>${ic('trash')}Delete</button></div>
        <div class="swipe-inner"><div class="exp-row">
          <div class="bubble" style="--c:${esc(it.category_color || '#94a3b8')}">${it.thumb_id
            ? `<img loading="lazy" src="/api/attachments/${it.thumb_id}/file" alt=""><span class="badge-emo">${esc(it.category_icon || '📦')}</span>`
            : esc(it.category_icon || '📦')}</div>
          <div class="exp-main">
            <div class="exp-title">${esc(it.description || it.category_name || 'Expense')}</div>
            <div class="exp-sub"><span>${esc(it.category_name || 'Uncategorized')}</span>${it.file_count ? `<span class="pill blue">${ic('clip', 'xs')}${it.file_count}</span>` : ''}</div>
          </div>
          <div class="exp-amt">${money(it.amount)}</div>
        </div></div>
      </div>`).join('')}`).join('');
  $$('.swipe', box).forEach((el) => {
    enableSwipe(el);
    $('.exp-row', el).onclick = () => {
      if (el.classList.contains('open')) { el.classList.remove('open'); return; }
      if (el.dataset.swiped) { delete el.dataset.swiped; return; }
      expenseDetail(Number(el.dataset.id));
    };
    $('[data-del]', el).onclick = async () => {
      if (await deleteExpense(Number(el.dataset.id))) { /* reloaded */ } else el.classList.remove('open');
    };
  });
}

function enableSwipe(el) {
  const inner = $('.swipe-inner', el);
  let sx = 0; let sy = 0; let dx = 0; let lock = null;
  el.addEventListener('touchstart', (e) => {
    $$('.swipe.open').forEach((o) => o !== el && o.classList.remove('open'));
    sx = e.touches[0].clientX; sy = e.touches[0].clientY; dx = 0; lock = null;
  }, { passive: true });
  el.addEventListener('touchmove', (e) => {
    const x = e.touches[0].clientX - sx; const y = e.touches[0].clientY - sy;
    if (lock === null && (Math.abs(x) > 8 || Math.abs(y) > 8)) lock = Math.abs(x) > Math.abs(y) ? 'x' : 'y';
    if (lock !== 'x') return;
    dx = x;
    const base = el.classList.contains('open') ? -88 : 0;
    inner.style.transition = 'none';
    inner.style.transform = `translateX(${Math.min(0, Math.max(-130, base + dx))}px)`;
  }, { passive: true });
  el.addEventListener('touchend', () => {
    if (lock !== 'x') return;
    const base = el.classList.contains('open') ? -88 : 0;
    inner.style.transition = ''; inner.style.transform = '';
    el.classList.toggle('open', base + dx < -44);
    el.dataset.swiped = '1';
    setTimeout(() => delete el.dataset.swiped, 350);
  });
}

async function deleteExpense(id) {
  const ok = await confirmDlg({ title: 'Delete this expense?', text: 'The expense and its uploaded receipts will be permanently removed.' });
  if (!ok) return false;
  try {
    await api('DELETE', `/api/expenses/${id}`);
    toast('Expense deleted', 'ok');
    loadExpenses();
    return true;
  } catch (e) { toast(e.message, 'err'); return false; }
}

/* ---------------- expense detail ---------------- */
async function expenseDetail(id) {
  const el = openSheet(`<div style="padding:40px 0;display:grid;place-items:center"><span class="spinner" style="color:var(--primary);width:30px;height:30px"></span></div>`);
  let e;
  try { e = await api('GET', `/api/expenses/${id}`); } catch (err) { toast(err.message, 'err'); closeSheet(); return; }
  el.innerHTML = `<div class="sheet-handle"></div>${sheetHead('Expense')}
    <div class="detail-top">
      <div class="bubble lg" style="--c:${esc(e.category_color || '#94a3b8')}">${esc(e.category_icon || '📦')}</div>
      <div><div class="muted" style="font-weight:600">${esc(e.category_name || 'Uncategorized')}</div><div class="detail-amount">${money(e.amount)}</div></div>
    </div>
    <div class="kv">
      <div><span>Date</span><b>${prettyDate(e.expense_date)}</b></div>
      <div><span>Company</span><b>${esc(e.company_name)}</b></div>
      ${e.description ? `<div><span>Description</span><b>${esc(e.description)}</b></div>` : ''}
    </div>
    ${e.attachments.length ? `<div class="label-sm">Receipts & documents (${e.attachments.length})</div>
      <div class="att-grid">${e.attachments.map(attTile).join('')}</div>` : '<div class="muted" style="margin-bottom:16px;font-size:14px">No receipts attached.</div>'}
    <div class="btn-row">
      <button class="btn danger" id="dDel">${ic('trash', 'sm')}Delete</button>
      <button class="btn primary" id="dEdit">${ic('edit', 'sm')}Edit</button>
    </div>`;
  $$('[data-close]', el).forEach((b) => b.onclick = () => closeSheet());
  $$('.att', el).forEach((t) => t.onclick = () => openAttachment(e.attachments.find((a) => a.id === Number(t.dataset.id)), e));
  $('#dEdit', el).onclick = async () => { await closeSheet(); expenseForm(e.company_id, e); };
  $('#dDel', el).onclick = async () => {
    const ok = await confirmDlg({ title: 'Delete this expense?', text: 'The expense and its receipts will be permanently removed.' });
    if (!ok) return;
    try { await api('DELETE', `/api/expenses/${e.id}`); await closeSheet(); toast('Expense deleted', 'ok'); loadExpenses(); }
    catch (err) { toast(err.message, 'err'); }
  };
}

const isImg = (a) => /^image\//.test(a.mime_type || a.type || '');
function attTile(a) {
  return `<button class="att" data-id="${a.id}">${isImg(a)
    ? `<img loading="lazy" src="/api/attachments/${a.id}/file" alt="${esc(a.file_name)}">`
    : `<span class="pdf-ic">${ic('file', 'lg')}</span><span class="att-name">${esc(a.file_name)}</span><span>${fileSize(a.size_bytes)}</span>`}</button>`;
}

async function shareLink(a) {
  try {
    const r = await api('GET', `/api/attachments/${a.id}/link`);
    if (navigator.share) {
      try { await navigator.share({ title: a.file_name, url: r.url }); return; } catch (e) { if (e.name === 'AbortError') return; }
    }
    await navigator.clipboard.writeText(r.url);
    toast(r.permanent ? 'Link copied' : 'Link copied (valid 7 days)', 'ok');
  } catch (e) { toast(e.message || 'Could not copy link', 'err'); }
}

function openAttachment(a, exp) {
  if (!isImg(a)) {
    const w = window.open(`/api/attachments/${a.id}/file`, '_blank');
    if (!w) location.href = `/api/attachments/${a.id}/file`;
    return;
  }
  const v = document.createElement('div');
  v.className = 'viewer';
  v.innerHTML = `<div class="viewer-bar">
      <button class="glass-btn" data-x aria-label="Close">${ic('x')}</button>
      <div class="grp">
        <button class="glass-btn" data-share aria-label="Share link">${ic('link')}</button>
        <a class="glass-btn" href="/api/attachments/${a.id}/file" target="_blank" rel="noopener" aria-label="Open original">${ic('external')}</a>
      </div></div>
    <div class="viewer-img"><img src="/api/attachments/${a.id}/file" alt=""></div>
    <div class="viewer-cap">${esc(a.file_name)} · ${fileSize(a.size_bytes)}${exp ? ` · ${money(exp.amount)}` : ''}</div>`;
  document.body.append(v);
  history.pushState({ viewer: 1 }, '');
  $('[data-x]', v).onclick = () => history.back();
  $('[data-share]', v).onclick = () => shareLink(a);
}

/* ---------------- expense form (add / edit) ---------------- */
async function compressImage(file, maxDim = 1600, quality = 0.78) {
  if (!/^image\/(jpeg|png|webp|heic|heif)/i.test(file.type) || file.size < 200 * 1024) return file;
  try {
    const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const s = Math.min(1, maxDim / Math.max(bmp.width, bmp.height));
    const w = Math.round(bmp.width * s); const h = Math.round(bmp.height * s);
    const c = document.createElement('canvas'); c.width = w; c.height = h;
    const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h); ctx.drawImage(bmp, 0, 0, w, h);
    bmp.close?.();
    const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', quality));
    if (!blob || blob.size >= file.size) return file;
    return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
  } catch { return file; }
}

function expenseForm(companyId, exp = null) {
  const files = []; // {file, url, src, scan, busy}
  const removeIds = new Set();
  let catId = exp ? exp.category_id : defaultCat()?.id;
  const el = openSheet(`${sheetHead(exp ? 'Edit expense' : 'Add expense')}
    <form id="expForm" class="exp-form" autocomplete="off">
      <div class="amount-box"><span class="cur">${esc(S.settings.currency || '')}</span>
        <input id="amt" inputmode="decimal" placeholder="0.00" value="${exp ? esc(Number(exp.amount).toFixed(2)) : ''}" aria-label="Amount"></div>
      <div class="row2">
        <div class="field"><label for="eCat">Category</label><select class="input" id="eCat"></select></div>
        <div class="field"><label for="eDate">Date</label><input type="date" class="input" id="eDate" value="${exp ? exp.expense_date : today()}" max="2100-12-31"></div>
      </div>
      <div class="field"><label for="eDesc">Description</label><textarea class="input" id="eDesc" rows="2" maxlength="5000" placeholder="What was this for?">${esc(exp?.description || '')}</textarea></div>
      <div class="field"><label>Receipts</label>
        <div class="upload-row">
          <button type="button" class="upload-btn" id="camBtn">${ic('camera', 'sm')}Camera</button>
          <button type="button" class="upload-btn" id="fileBtn">${ic('image', 'sm')}Gallery / PDF</button>
        </div>
        <input type="file" id="camInput" accept="image/*" capture="environment" hidden>
        <input type="file" id="fileInput" accept="image/*,application/pdf" multiple hidden>
        <div class="att-strip" id="attPrev"></div>
      </div>
      <div class="progress hidden" id="prog"><div class="track"><div class="bar"></div></div><div class="ptext">Uploading…</div></div>
      <div class="btn-row">
        ${exp ? '' : '<button type="button" class="btn" id="saveNew">Save & new</button>'}
        <button type="submit" class="btn primary" id="saveBtn">${ic('check', 'sm')}Save</button>
      </div>
    </form>`, { compact: true });

  const amt = $('#amt', el);
  if (!exp) setTimeout(() => amt.focus(), 380);
  amt.addEventListener('input', () => { amt.value = amt.value.replace(/[^\d.,]/g, '').replace(/,/g, ''); });

  const sel = $('#eCat', el);
  const drawCats = () => {
    sel.innerHTML = '<option value="">No category</option>'
      + S.categories.map((c) => `<option value="${c.id}">${esc(c.icon)} ${esc(c.name)}</option>`).join('')
      + '<option value="__new">➕ Add new category…</option>';
    sel.value = catId && catById(catId) ? String(catId) : '';
  };
  drawCats();
  sel.onchange = () => {
    if (sel.value !== '__new') { catId = sel.value ? Number(sel.value) : null; return; }
    drawCats();
    categoryForm(null, async (newId) => { await loadCategories(); if (newId) catId = newId; drawCats(); renderCatChips(); });
  };

  const prev = $('#attPrev', el);
  const setItemFile = (item, file) => { if (item.url) URL.revokeObjectURL(item.url); item.file = file; item.url = URL.createObjectURL(file); };
  const editItem = async (item) => {
    if (item.busy) return;
    const r = await scanEditor(item.src, item.scan || {});
    if (r) { setItemFile(item, r.file); item.scan = r.scan; drawPrev(); }
  };
  const drawPrev = () => {
    const existing = (exp?.attachments || []).filter((a) => !removeIds.has(a.id));
    prev.innerHTML = existing.map((a) => `<div class="att" data-old="${a.id}">${isImg(a) ? `<img src="/api/attachments/${a.id}/file" alt="">` : `<span class="pdf-ic">${ic('file', 'lg')}</span><span class="att-name">${esc(a.file_name)}</span>`}<button type="button" class="att-x" aria-label="Remove">${ic('x', 'xs')}</button></div>`).join('')
      + files.map((f, i) => `<div class="att" data-new="${i}">${f.url
        ? `<img src="${f.url}" alt="">${f.busy ? '<span class="att-busy"><span class="spinner"></span></span>' : ''}${f.scan && !f.busy ? '<span class="att-tag">Scan</span>' : ''}${f.busy ? '' : `<button type="button" class="att-edit" aria-label="Crop & scan">${ic('crop', 'xs')}</button>`}`
        : `<span class="pdf-ic">${ic('file', 'lg')}</span><span class="att-name">${esc(f.file.name)}</span><span>${fileSize(f.file.size)}</span>`}<span class="pill green att-new">New</span><button type="button" class="att-x" aria-label="Remove">${ic('x', 'xs')}</button></div>`).join('');
    $$('[data-old] .att-x', prev).forEach((b) => b.onclick = () => { removeIds.add(Number(b.parentElement.dataset.old)); drawPrev(); });
    $$('[data-new]', prev).forEach((t) => t.onclick = (e) => {
      const item = files[Number(t.dataset.new)];
      if (e.target.closest('.att-x')) { if (item.url) URL.revokeObjectURL(item.url); files.splice(files.indexOf(item), 1); drawPrev(); return; }
      if (item.url) editItem(item);
    });
  };
  drawPrev();
  const scannable = (f) => /^image\/(jpeg|jpg|png|webp|heic|heif)$/i.test(f.type);
  const autoScanItem = (item) => {
    item.busy = Scanner.auto(item.src, S.settings.scan_mode || 'color')
      .then((r) => { setItemFile(item, r.file); item.scan = { quad: r.quad, mode: r.mode, rot: 0 }; })
      .catch(() => {})
      .finally(() => { item.busy = null; if (prev.isConnected) drawPrev(); });
  };
  const addFiles = async (list) => {
    const added = [];
    for (const f of list) {
      if (!/^image\//.test(f.type) && f.type !== 'application/pdf') { toast(`${f.name}: only images or PDF`, 'err'); continue; }
      if (f.size > 25 * 1024 * 1024) { toast(`${f.name} is larger than 25 MB`, 'err'); continue; }
      const item = { file: f, src: f, url: /^image\//.test(f.type) ? URL.createObjectURL(f) : null, scan: null, busy: null };
      files.push(item);
      if (item.url && scannable(f)) added.push(item);
    }
    drawPrev();
    if (!added.length) return;
    if (S.settings.scan_review !== false) {
      // open the adjust screen for each new photo, one after another
      for (let i = 0; i < added.length; i++) {
        const item = added[i];
        if (!files.includes(item) || !prev.isConnected) continue;
        const r = await scanEditor(item.src, { step: added.length > 1 ? `${i + 1}/${added.length}` : '' });
        if (r) { setItemFile(item, r.file); item.scan = r.scan; drawPrev(); }
        else if (S.settings.scan_auto !== false) autoScanItem(item);
      }
      drawPrev();
    } else if (S.settings.scan_auto !== false) {
      added.forEach(autoScanItem);
      drawPrev();
      if (!S.scanHintShown) { S.scanHintShown = true; toast('Photo auto-scanned · tap it to adjust the crop', 'ok'); }
    }
  };
  $('#camBtn', el).onclick = () => $('#camInput', el).click();
  $('#fileBtn', el).onclick = () => $('#fileInput', el).click();
  $('#camInput', el).onchange = (e) => { addFiles(e.target.files); e.target.value = ''; };
  $('#fileInput', el).onchange = (e) => { addFiles(e.target.files); e.target.value = ''; };

  const prog = $('#prog', el);
  const setProg = (p, text) => { prog.classList.remove('hidden'); $('.bar', prog).style.width = `${Math.round(p * 100)}%`; $('.ptext', prog).textContent = text; };

  async function save(andNew) {
    const amount = Number(amt.value);
    if (!amt.value || !Number.isFinite(amount) || amount <= 0) { toast('Enter the amount', 'err'); amt.focus(); return; }
    const date = $('#eDate', el).value;
    if (!date) { toast('Select a date', 'err'); return; }
    const btn = andNew ? $('#saveNew', el) : $('#saveBtn', el);
    $$('.btn-row .btn', el).forEach((b) => { b.disabled = true; });
    btnLoading(btn, true, 'Saving…');
    try {
      const fd = new FormData();
      fd.set('amount', amount.toFixed(2));
      fd.set('expense_date', date);
      if (catId) fd.set('category_id', catId);
      fd.set('description', $('#eDesc', el).value.trim());
      if (removeIds.size) fd.set('remove_ids', JSON.stringify([...removeIds]));
      if (files.some((f) => f.busy)) { setProg(0, 'Scanning photos…'); await Promise.all(files.map((f) => f.busy)); }
      if (files.length) {
        setProg(0, 'Optimizing images…');
        const ready = await Promise.all(files.map((f) => compressImage(f.file)));
        ready.forEach((f) => fd.append('files', f, f.name));
        const total = ready.reduce((s, f) => s + f.size, 0);
        setProg(0, `Uploading ${files.length} file${files.length > 1 ? 's' : ''} (${fileSize(total)})…`);
      }
      const url = exp ? `/api/expenses/${exp.id}` : `/api/companies/${companyId}/expenses`;
      await xhrUpload(exp ? 'PUT' : 'POST', url, fd, (p) => files.length && setProg(p, p < 1 ? `Uploading… ${Math.round(p * 100)}%` : 'Saving to cloud…'));
      files.forEach((f) => f.url && URL.revokeObjectURL(f.url));
      toast(exp ? 'Expense updated' : 'Expense saved', 'ok');
      await closeSheet();
      if (location.hash === `#/company/${companyId}`) loadExpenses(); else location.hash = `#/company/${companyId}`;
      if (andNew) expenseForm(companyId);
    } catch (e) {
      toast(e.message, 'err');
      prog.classList.add('hidden');
      $$('.btn-row .btn', el).forEach((b) => { b.disabled = false; });
      btnLoading(btn, false);
    }
  }
  $('#expForm', el).onsubmit = (e) => { e.preventDefault(); save(false); };
  $('#saveNew', el)?.addEventListener('click', () => save(true));
}

/* ---------------- scan / crop editor ---------------- */
const SCAN_MODES = [['color', 'Colour scan'], ['bw', 'Black & white'], ['original', 'Original']];

function scanEditor(srcFile, state = {}) {
  return new Promise((resolve) => {
    const ed = document.createElement('div');
    ed.className = 'scan-editor';
    ed.innerHTML = `<div class="se-top"><button class="glass-btn" data-x aria-label="Cancel">${ic('x')}</button><div class="se-title">Loading…</div><span style="width:40px"></span></div>
      <div class="se-stage"><div class="se-wrap"></div><div class="se-busy"><span class="spinner"></span></div></div>
      <div class="se-hint"></div><div class="se-tools"></div><div class="se-bottom btn-row"></div>`;
    document.body.append(ed);
    history.pushState({ editor: 1 }, '');
    let result = null; let closed = false;
    const finish = (r) => { result = r; history.back(); };
    window.__scanEditor = { close: () => { if (closed) return; closed = true; window.removeEventListener('resize', onResize); ed.remove(); window.__scanEditor = null; resolve(result); } };
    $('[data-x]', ed).onclick = () => finish(null);

    const stage = $('.se-stage', ed); const wrap = $('.se-wrap', ed); const busyEl = $('.se-busy', ed);
    const busy = async (on) => { busyEl.classList.toggle('on', on); if (on) await sleep(40); };
    let work = null; let quad = null; let flat = null;
    let mode = state.mode || S.settings.scan_mode || 'color'; let rot = state.rot || 0; let scale = 1;
    const fit = (cw, ch) => {
      const s = Math.min((stage.clientWidth - 56) / cw, (stage.clientHeight - 56) / ch);
      wrap.style.width = `${cw * s}px`; wrap.style.height = `${ch * s}px`;
      return s;
    };

    let view = 'crop';
    function cropView() {
      view = 'crop';
      $('.se-title', ed).textContent = `Adjust photo${state.step ? ` (${state.step})` : ''}`;
      $('.se-hint', ed).textContent = 'Drag the corners or sides to fit the paper';
      wrap.innerHTML = '';
      $$('.se-loupe', stage).forEach((x) => x.remove());
      work.className = 'se-canvas'; wrap.append(work);
      const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('class', 'se-svg'); svg.setAttribute('viewBox', `0 0 ${work.width} ${work.height}`);
      wrap.append(svg);
      const dpr = Math.min(3, window.devicePixelRatio || 1); const L = 120;
      const loupe = document.createElement('canvas');
      loupe.className = 'se-loupe'; loupe.width = loupe.height = Math.round(L * dpr);
      stage.append(loupe);
      scale = fit(work.width, work.height);

      const W = work.width; const H = work.height;
      const mid = (i) => { const a = quad[i]; const b2 = quad[(i + 1) % 4]; return [(a[0] + b2[0]) / 2, (a[1] + b2[1]) / 2]; };
      let active = -1;
      const draw = () => {
        const k = 1 / scale;
        const pts = quad.map((pt) => pt.join(',')).join(' ');
        svg.innerHTML = `<path d="M0,0H${W}V${H}H0Z M${quad.map((pt) => pt.join(',')).join(' L')} Z" fill-rule="evenodd" fill="rgba(2,6,23,.55)"/>
          <polygon points="${pts}" fill="rgba(59,130,246,.08)" stroke="#60a5fa" stroke-width="${2 * k}"/>
          ${[0, 1, 2, 3].map((i) => { const m = mid(i); return `<circle cx="${m[0]}" cy="${m[1]}" r="${7 * k}" fill="${active === i + 4 ? '#2563eb' : '#fff'}" stroke="#2563eb" stroke-width="${2.5 * k}"/>`; }).join('')}
          ${quad.map((pt, i) => `<circle cx="${pt[0]}" cy="${pt[1]}" r="${(active === i ? 15 : 12) * k}" fill="${active === i ? 'rgba(37,99,235,.35)' : 'rgba(255,255,255,.95)'}" stroke="#2563eb" stroke-width="${3 * k}"/><circle cx="${pt[0]}" cy="${pt[1]}" r="${2 * k}" fill="#2563eb"/>`).join('')}`;
      };
      const showLoupe = (pt) => {
        const ctx = loupe.getContext('2d'); const Z = 2.5; const lp = L * dpr;
        const size = L / (scale * Z); // image px visible in the loupe
        const sx = pt[0] - size / 2; const sy = pt[1] - size / 2; const f = lp / size;
        ctx.fillStyle = '#0b1120'; ctx.fillRect(0, 0, lp, lp);
        const x0 = Math.max(0, sx); const y0 = Math.max(0, sy); const x1 = Math.min(W, sx + size); const y1 = Math.min(H, sy + size);
        if (x1 > x0 && y1 > y0) ctx.drawImage(work, x0, y0, x1 - x0, y1 - y0, (x0 - sx) * f, (y0 - sy) * f, (x1 - x0) * f, (y1 - y0) * f);
        ctx.strokeStyle = '#60a5fa'; ctx.lineWidth = 2 * dpr; ctx.beginPath();
        quad.forEach((q, i) => { const X = (q[0] - sx) * f; const Y = (q[1] - sy) * f; if (i) ctx.lineTo(X, Y); else ctx.moveTo(X, Y); });
        ctx.closePath(); ctx.stroke();
        ctx.strokeStyle = '#fff'; ctx.lineWidth = 1.5 * dpr; ctx.beginPath();
        ctx.moveTo(lp / 2 - 10 * dpr, lp / 2); ctx.lineTo(lp / 2 + 10 * dpr, lp / 2);
        ctx.moveTo(lp / 2, lp / 2 - 10 * dpr); ctx.lineTo(lp / 2, lp / 2 + 10 * dpr); ctx.stroke();
        // keep the loupe away from the finger
        const r = svg.getBoundingClientRect(); const sr = stage.getBoundingClientRect();
        const fx = r.left + pt[0] * scale - sr.left; const fy = r.top + pt[1] * scale - sr.top;
        const left = fx < sr.width / 2 ? sr.width - L - 12 : 12;
        loupe.style.left = `${left}px`; loupe.style.top = `${fy < L + 40 ? sr.height - L - 12 : 12}px`;
        loupe.classList.add('on');
      };
      draw();

      const toImg = (e) => {
        const r = svg.getBoundingClientRect();
        return [((e.clientX - r.left) / r.width) * W, ((e.clientY - r.top) / r.height) * H];
      };
      const clamp = (pt) => [Math.max(0, Math.min(W, pt[0])), Math.max(0, Math.min(H, pt[1]))];
      let start = null; let startQuad = null; let pid = null;
      const onDown = (e) => {
        if (pid !== null || e.target.closest('.se-loupe')) return;
        const pt = toImg(e);
        let bi = -1; let bd = Infinity;
        quad.forEach((q, i) => { const d = Math.hypot(q[0] - pt[0], q[1] - pt[1]) * scale; if (d < bd) { bd = d; bi = i; } });
        if (bd > 44) { // no corner close: try the sides
          bi = -1; bd = Infinity;
          for (let i = 0; i < 4; i++) { const m = mid(i); const d = Math.hypot(m[0] - pt[0], m[1] - pt[1]) * scale; if (d < bd) { bd = d; bi = i + 4; } }
          if (bd > 36) return;
        }
        active = bi; start = pt; startQuad = quad.map((q) => q.slice()); pid = e.pointerId;
        stage.setPointerCapture(e.pointerId); e.preventDefault();
        draw(); showLoupe(active < 4 ? quad[active] : mid(active - 4));
      };
      const onMove = (e) => {
        if (e.pointerId !== pid || active < 0) return;
        e.preventDefault();
        const pt = toImg(e); const dx = pt[0] - start[0]; const dy = pt[1] - start[1];
        const nq = startQuad.map((q) => q.slice());
        if (active < 4) nq[active] = clamp([startQuad[active][0] + dx, startQuad[active][1] + dy]);
        else {
          const i = active - 4; const j = (i + 1) % 4;
          // move the whole side, but stop at the photo edge
          let mx = dx; let my = dy;
          for (const k of [i, j]) {
            mx = Math.max(-startQuad[k][0], Math.min(W - startQuad[k][0], mx));
            my = Math.max(-startQuad[k][1], Math.min(H - startQuad[k][1], my));
          }
          nq[i] = [startQuad[i][0] + mx, startQuad[i][1] + my]; nq[j] = [startQuad[j][0] + mx, startQuad[j][1] + my];
        }
        if (!Scanner.convex(nq)) return; // never let the shape fold over itself
        quad = nq; flat = null; draw(); showLoupe(active < 4 ? quad[active] : mid(active - 4));
      };
      const onUp = (e) => {
        if (e.pointerId !== pid) return;
        pid = null; active = -1; loupe.classList.remove('on'); draw();
      };
      stage.onpointerdown = onDown; stage.onpointermove = onMove; stage.onpointerup = onUp; stage.onpointercancel = onUp;

      $('.se-tools', ed).innerHTML = `<button class="chip" data-auto>${ic('scan', 'xs')}Auto detect</button><button class="chip" data-full>${ic('image', 'xs')}Full photo</button>`;
      $('[data-auto]', ed).onclick = () => {
        const q = Scanner.detect(work);
        if (!q) toast('No document edges found, adjust the corners by hand', 'err');
        quad = q || Scanner.fullQuad(work); flat = null; draw();
      };
      $('[data-full]', ed).onclick = () => { quad = Scanner.fullQuad(work); flat = null; draw(); };
      $('.se-bottom', ed).innerHTML = `<button class="btn" data-cancel>Cancel</button><button class="btn primary" data-next>Next ${ic('chev', 'sm')}</button>`;
      $('[data-cancel]', ed).onclick = () => finish(null);
      $('[data-next]', ed).onclick = () => resultView();
    }
    const onResize = () => { if (view === 'crop' && work) cropView(); };
    window.addEventListener('resize', onResize);

    async function resultView() {
      view = 'result';
      stage.onpointerdown = stage.onpointermove = stage.onpointerup = stage.onpointercancel = null;
      $$('.se-loupe', stage).forEach((x) => x.remove());
      await busy(true);
      if (!flat) flat = Scanner.warp(work, Scanner.order(quad.map((p) => p.slice())));
      const out = Scanner.rotate(Scanner.enhance(flat, mode), rot);
      $('.se-title', ed).textContent = `Scan result${state.step ? ` (${state.step})` : ''}`;
      $('.se-hint', ed).textContent = 'Choose a style';
      wrap.innerHTML = ''; out.className = 'se-canvas'; wrap.append(out);
      fit(out.width, out.height);
      $('.se-tools', ed).innerHTML = SCAN_MODES.map(([k, l]) => `<button class="chip ${mode === k ? 'sel' : ''}" data-m="${k}">${l}</button>`).join('')
        + `<button class="chip" data-rot aria-label="Rotate">${ic('rotate', 'xs')}</button>`;
      $$('[data-m]', ed).forEach((b) => b.onclick = () => { mode = b.dataset.m; resultView(); });
      $('[data-rot]', ed).onclick = () => { rot = (rot + 1) % 4; resultView(); };
      $('.se-bottom', ed).innerHTML = `<button class="btn" data-back>${ic('crop', 'sm')}Crop</button><button class="btn primary" data-use>${ic('check', 'sm')}Use photo</button>`;
      $('[data-back]', ed).onclick = () => cropView();
      $('[data-use]', ed).onclick = async () => {
        await busy(true);
        try { finish({ file: await Scanner.toFile(out, srcFile.name), scan: { quad, mode, rot } }); }
        catch (e) { toast(e.message, 'err'); busy(false); }
      };
      busy(false);
    }

    (async () => {
      await busy(true);
      try {
        work = await Scanner.load(srcFile);
        quad = state.quad ? state.quad.map((p) => p.slice()) : (Scanner.detect(work) || Scanner.fullQuad(work));
        cropView();
      } catch (e) { toast(e.message, 'err'); finish(null); }
      busy(false);
    })();
  });
}

/* =====================================================================
   REPORTS
   ===================================================================== */
const RV = { company: 'all', category: 'all', period: 'month', ...periodRange('month'), images: true };

async function viewReports() {
  if (!S.companies.length) { try { S.companies = await api('GET', '/api/companies'); } catch { /* ignore */ } }
  const v = view(`
    <header class="hero" style="padding-bottom:64px">
      <div class="hero-top"><div><div class="hello">Export & analyse</div><h1>Reports</h1></div>
        <button class="glass-btn" data-theme-ic aria-label="Toggle theme">${ic(theme() === 'dark' ? 'sun' : 'moon')}</button></div>
    </header>
    <div class="overlap">
      <div class="card pad">
        <div class="field"><label>Company</label>
          <select class="input" id="rCo"><option value="all">All companies</option>${S.companies.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
        <div class="field"><label>Category</label>
          <select class="input" id="rCat"><option value="all">All categories</option>${S.categories.map((c) => `<option value="${c.id}">${esc(c.icon)} ${esc(c.name)}</option>`).join('')}</select></div>
        <div class="field"><label>Period</label>
          <div class="chips" style="margin:0 -16px 10px">${PERIODS.map(([k, l]) => `<button class="chip ${RV.period === k ? 'sel' : ''}" data-p="${k}">${l}</button>`).join('')}</div>
          <div class="row2"><input type="date" class="input" id="rFrom" value="${RV.from}" aria-label="From"><input type="date" class="input" id="rTo" value="${RV.to}" aria-label="To"></div>
        </div>
        <div class="item static" style="padding:6px 2px"><div class="it-main"><div class="it-title">Include receipt images in PDF</div><div class="it-sub">Adds every uploaded photo to the report</div></div>
          <label class="switch"><input type="checkbox" id="rImg" ${RV.images ? 'checked' : ''}><span></span></label></div>
      </div>
      <div class="card pad" style="margin-top:14px" id="rSummary"><div class="skel" style="height:120px"></div></div>
      <div class="btn-row" style="margin-top:14px">
        <button class="btn success" id="dlXlsx">${ic('sheet', 'sm')}Excel</button>
        <button class="btn primary" id="dlPdf">${ic('download', 'sm')}PDF Report</button>
      </div>
    </div>`);
  $('[data-theme-ic]', v).onclick = toggleTheme;
  const co = $('#rCo'); const cat = $('#rCat');
  co.value = S.companies.some((c) => String(c.id) === RV.company) ? RV.company : 'all';
  cat.value = S.categories.some((c) => String(c.id) === RV.category) ? RV.category : 'all';
  co.onchange = () => { RV.company = co.value; refresh(); };
  cat.onchange = () => { RV.category = cat.value; refresh(); };
  $('#rImg').onchange = (e) => { RV.images = e.target.checked; };
  $$('[data-p]', v).forEach((b) => b.onclick = () => {
    RV.period = b.dataset.p;
    $$('[data-p]', v).forEach((x) => x.classList.toggle('sel', x === b));
    if (RV.period !== 'custom') { Object.assign(RV, periodRange(RV.period)); $('#rFrom').value = RV.from; $('#rTo').value = RV.to; }
    refresh();
  });
  const custom = () => { RV.period = 'custom'; $$('[data-p]', v).forEach((x) => x.classList.toggle('sel', x.dataset.p === 'custom')); };
  $('#rFrom').onchange = (e) => { RV.from = e.target.value; custom(); refresh(); };
  $('#rTo').onchange = (e) => { RV.to = e.target.value; custom(); refresh(); };
  $('#dlXlsx').onclick = (e) => download('excel', e.currentTarget);
  $('#dlPdf').onclick = (e) => download('pdf', e.currentTarget);
  refresh();
}

const reportQuery = (extra = {}) => {
  const p = new URLSearchParams({ company_id: RV.company, category_id: RV.category, ...extra });
  if (RV.from) p.set('from', RV.from);
  if (RV.to) p.set('to', RV.to);
  return p.toString();
};

let sumSeq = 0;
async function refresh() {
  const seq = ++sumSeq;
  const box = $('#rSummary');
  try {
    const r = await api('GET', `/api/reports/summary?${reportQuery()}`);
    if (seq !== sumSeq || !$('#rSummary')) return;
    const max = Math.max(...r.byCategory.map((c) => c.total), 1);
    box.innerHTML = `
      <div class="stat-grid">
        <div class="stat main"><div class="s-l">Total spent</div><div class="s-v">${money(r.total)}</div></div>
        <div class="stat"><div class="s-l">Expenses</div><div class="s-v">${r.count}</div></div>
        <div class="stat"><div class="s-l">Files</div><div class="s-v">${r.files}</div></div>
        <div class="stat"><div class="s-l">Average</div><div class="s-v" style="font-size:14px">${num(r.count ? r.total / r.count : 0)}</div></div>
      </div>
      ${r.byCategory.length ? `<div class="label-sm">By category</div><div class="bars">${r.byCategory.map((c) => `
        <div class="bar-row"><div class="top"><span>${esc(c.name)} <span class="muted">· ${c.count}</span></span><b>${money(c.total)}</b></div>
        <div class="track"><div class="fill" style="width:0;background:${esc(c.color || '#2563eb')}" data-w="${(c.total / max) * 100}"></div></div></div>`).join('')}</div>`
    : '<div class="empty" style="padding:16px"><p>No expenses for this selection.</p></div>'}`;
    requestAnimationFrame(() => $$('.fill', box).forEach((f) => { f.style.width = f.dataset.w + '%'; }));
  } catch (e) { box.innerHTML = `<div class="muted">${esc(e.message)}</div>`; }
}

async function download(kind, btn) {
  btnLoading(btn, true, kind === 'pdf' ? 'Building PDF…' : 'Building…');
  try {
    const url = `/api/reports/${kind}?${reportQuery(kind === 'pdf' ? { images: RV.images ? '1' : '0' } : {})}`;
    const res = await fetch(url, { credentials: 'same-origin' });
    if (res.status === 401) { showLogin(); return; }
    if (!res.ok) { let m = 'Report failed'; try { m = (await res.json()).error; } catch { /* ignore */ } throw new Error(m); }
    const blob = await res.blob();
    const name = /filename="([^"]+)"/.exec(res.headers.get('Content-Disposition') || '')?.[1] || `report.${kind === 'pdf' ? 'pdf' : 'xlsx'}`;
    const file = new File([blob], name, { type: blob.type });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(file); a.download = name;
    document.body.append(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    toast(`${kind === 'pdf' ? 'PDF' : 'Excel'} report downloaded`, 'ok');
  } catch (e) { toast(e.message, 'err'); } finally { btnLoading(btn, false); }
}

/* =====================================================================
   SETTINGS
   ===================================================================== */
async function viewSettings() {
  const st = S.settings;
  const v = view(`
    <header class="hero" style="padding-bottom:30px">
      <div class="hero-top"><div><div class="hello">Signed in as ${esc(S.user)}</div><h1>Settings</h1></div>
        <button class="glass-btn" data-theme-ic aria-label="Toggle theme">${ic(theme() === 'dark' ? 'sun' : 'moon')}</button></div>
    </header>
    <section class="section">
      <div class="group-title" style="margin-top:4px">Appearance</div>
      <div class="group">
        <div class="item static"><div class="it-ic" style="--c:#6366f1">${ic('moon')}</div><div class="it-main"><div class="it-title">Dark mode</div><div class="it-sub">Easy on the eyes at night</div></div>
          <label class="switch"><input type="checkbox" id="darkSwitch" ${theme() === 'dark' ? 'checked' : ''}><span></span></label></div>
      </div>
      <div class="group-title">Expenses</div>
      <div class="group">
        <a class="item" href="#/categories"><div class="it-ic" style="--c:#f97316">${ic('tag')}</div><div class="it-main"><div class="it-title">Expense categories</div><div class="it-sub">${S.categories.length} categor${S.categories.length === 1 ? 'y' : 'ies'} · default: ${esc(defaultCat()?.name || 'none')}</div></div><span class="chev">${ic('chev', 'sm')}</span></a>
        <button class="item" id="curBtn"><div class="it-ic" style="--c:#10b981">${ic('coins')}</div><div class="it-main"><div class="it-title">Currency</div><div class="it-sub" id="curSub">${esc(st.currency || 'None')}</div></div><span class="chev">${ic('chev', 'sm')}</span></button>
      </div>
      <div class="group-title">Photo scanning</div>
      <div class="group">
        <div class="item static"><div class="it-ic" style="--c:#8b5cf6">${ic('scan')}</div><div class="it-main"><div class="it-title">Auto scan photos</div><div class="it-sub">Detect paper edges, crop & clean like a scanner</div></div>
          <label class="switch"><input type="checkbox" id="scanSwitch" ${st.scan_auto !== false ? 'checked' : ''}><span></span></label></div>
        <div class="item static"><div class="it-ic" style="--c:#f97316">${ic('crop')}</div><div class="it-main"><div class="it-title">Adjust after each photo</div><div class="it-sub">Open the crop screen right after taking or choosing a photo</div></div>
          <label class="switch"><input type="checkbox" id="reviewSwitch" ${st.scan_review !== false ? 'checked' : ''}><span></span></label></div>
        <button class="item" id="scanModeBtn"><div class="it-ic" style="--c:#0ea5e9">${ic('image')}</div><div class="it-main"><div class="it-title">Scan style</div><div class="it-sub" id="scanModeSub">${esc((SCAN_MODES.find(([k]) => k === (st.scan_mode || 'color')) || SCAN_MODES[0])[1])}</div></div><span class="chev">${ic('chev', 'sm')}</span></button>
      </div>
      <div class="group-title">Storage</div>
      <div class="group">
        <a class="item" href="#/storage"><div class="it-ic" style="--c:#f59e0b">${ic('cloud')}</div><div class="it-main"><div class="it-title">Cloud storage (R2)</div>
          <div class="it-sub"><span class="status-dot ${st.r2?.configured ? 'on' : ''}"></span> ${st.r2?.configured ? `Connected · ${esc(st.r2.bucket)}` : 'Not set up'}</div></div><span class="chev">${ic('chev', 'sm')}</span></a>
      </div>
      <div class="group-title">Account</div>
      <div class="group">
        <button class="item" id="pwBtn"><div class="it-ic">${ic('lock')}</div><div class="it-main"><div class="it-title">Change login</div><div class="it-sub">Username & password</div></div><span class="chev">${ic('chev', 'sm')}</span></button>
        <button class="item" id="logoutBtn"><div class="it-ic" style="--c:#ef4444">${ic('logout')}</div><div class="it-main"><div class="it-title" style="color:var(--danger)">Sign out</div></div></button>
      </div>
      <p class="muted" style="text-align:center;font-size:12.5px;margin:24px 0">Director Expenses v1.4.2</p>
    </section>`);
  $('[data-theme-ic]', v).onclick = toggleTheme;
  $('#darkSwitch').onchange = (e) => setTheme(e.target.checked ? 'dark' : 'light');
  $('#curBtn').onclick = currencyForm;
  $('#scanSwitch').onchange = async (e) => {
    try { await api('PUT', '/api/settings', { scan_auto: e.target.checked }); S.settings.scan_auto = e.target.checked; toast(e.target.checked ? 'Auto scan on' : 'Auto scan off', 'ok'); }
    catch (err) { e.target.checked = !e.target.checked; toast(err.message, 'err'); }
  };
  $('#reviewSwitch').onchange = async (e) => {
    try { await api('PUT', '/api/settings', { scan_review: e.target.checked }); S.settings.scan_review = e.target.checked; toast(e.target.checked ? 'Adjust screen will open after each photo' : 'Adjust screen off', 'ok'); }
    catch (err) { e.target.checked = !e.target.checked; toast(err.message, 'err'); }
  };
  $('#scanModeBtn').onclick = async () => {
    const m = await actionSheet('Scan style', [
      { icon: 'scan', label: 'Colour scan (clean white paper)', value: 'color' },
      { icon: 'receipt', label: 'Black & white (high contrast)', value: 'bw' },
      { icon: 'image', label: 'Original colours (crop only)', value: 'original' },
    ]);
    if (!m) return;
    try { await api('PUT', '/api/settings', { scan_mode: m }); S.settings.scan_mode = m; $('#scanModeSub').textContent = SCAN_MODES.find(([k]) => k === m)[1]; toast('Scan style saved', 'ok'); }
    catch (err) { toast(err.message, 'err'); }
  };
  $('#pwBtn').onclick = passwordForm;
  $('#logoutBtn').onclick = async () => {
    if (!(await confirmDlg({ title: 'Sign out?', text: 'You will need your password to sign in again.', ok: 'Sign out', icon: 'logout' }))) return;
    await api('POST', '/api/auth/logout').catch(() => {});
    showLogin();
  };
  loadSettings().then(() => {
    const s = $('#view .status-dot'); if (s) s.parentElement.innerHTML = `<span class="status-dot ${S.settings.r2?.configured ? 'on' : ''}"></span> ${S.settings.r2?.configured ? `Connected · ${esc(S.settings.r2.bucket)}` : 'Not set up'}`;
  }).catch(() => {});
}

function currencyForm() {
  const el = openSheet(`${sheetHead('Currency')}
    <form id="curForm"><div class="field"><label>Currency code / symbol</label><input class="input" name="c" maxlength="10" value="${esc(S.settings.currency || '')}" placeholder="LKR"></div>
    <div class="chips" style="margin:0 -16px 16px">${['LKR', 'Rs', 'USD', '$', 'EUR', 'GBP', 'INR', 'AED'].map((c) => `<button type="button" class="chip" data-v="${c}">${c}</button>`).join('')}</div>
    <button class="btn primary block">Save</button></form>`);
  $$('[data-v]', el).forEach((b) => b.onclick = () => { $('input', el).value = b.dataset.v; });
  $('#curForm', el).onsubmit = async (e) => {
    e.preventDefault();
    try {
      await api('PUT', '/api/settings', { currency: $('input', el).value });
      S.settings.currency = $('input', el).value.trim();
      await closeSheet(); toast('Currency saved', 'ok'); route();
    } catch (err) { toast(err.message, 'err'); }
  };
}

function passwordForm() {
  const el = openSheet(`${sheetHead('Change login')}
    <form id="pwForm">
      <div class="field"><label>Username</label><input class="input" name="username" value="${esc(S.user)}" autocapitalize="none" autocomplete="username"></div>
      <div class="field"><label>Current password</label><input class="input" type="password" name="current" required autocomplete="current-password"></div>
      <div class="field"><label>New password</label><input class="input" type="password" name="next" minlength="6" required autocomplete="new-password"></div>
      <button class="btn primary block">Update</button>
    </form>`);
  $('#pwForm', el).onsubmit = async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      await api('POST', '/api/auth/password', Object.fromEntries(fd));
      S.user = fd.get('username') || S.user;
      await closeSheet(); toast('Login updated', 'ok'); route();
    } catch (err) { toast(err.message, 'err'); }
  };
}

/* ---------------- categories ---------------- */
const EMOJIS = ['📦', '⛽', '🍽️', '✈️', '📎', '💡', '🏢', '👥', '🔧', '📱', '🎉', '🚗', '🚕', '🏨', '🛒', '💊', '🎓', '🧾', '💼', '🖥️', '📚', '🏗️', '🧹', '🎁', '☕', '🍔', '🚚', '🅿️', '💳', '🏦', '⚖️', '📣', '🛠️', '🧯', '🌐', '📷', '🎨', '🐾', '💰', '📁'];
const COLORS = ['#2563eb', '#0ea5e9', '#06b6d4', '#14b8a6', '#22c55e', '#eab308', '#f97316', '#ef4444', '#ec4899', '#8b5cf6', '#6366f1', '#64748b'];

async function viewCategories() {
  const v = view(`
    <div class="topbar"><button class="glass-btn" id="backBtn">${ic('back')}</button><h1>Expense categories</h1></div>
    <section class="section"><p class="muted" style="margin:0 0 12px;font-size:13.5px">The ⭐ default category is pre-selected when adding an expense.</p>
    <div class="group" id="catList"><div class="skel" style="border:0;border-radius:0"></div></div></section>
    <button class="fab" id="fabCat">${ic('plus')}<span>Category</span></button>`);
  $('#backBtn').onclick = () => { location.hash = '#/settings'; };
  $('#fabCat').onclick = () => categoryForm(null, () => viewCategories());
  await loadCategories().catch((e) => toast(e.message, 'err'));
  $('#catList', v).innerHTML = S.categories.map((c) => `
    <div class="item" data-id="${c.id}" style="cursor:pointer">
      <div class="bubble" style="--c:${esc(c.color)}">${esc(c.icon)}</div>
      <div class="it-main"><div class="it-title">${esc(c.name)} ${c.is_default ? '<span class="pill blue">⭐ Default</span>' : ''}</div><div class="it-sub">${c.expense_count} expense${c.expense_count == 1 ? '' : 's'}</div></div>
      <button class="icon-btn" data-more>${ic('more')}</button>
    </div>`).join('') || '<div class="empty"><div class="em-ic">🏷️</div><h3>No categories yet</h3><p>Tap <b>+ Category</b> to create your first one.</p></div>';
  $$('.item[data-id]', v).forEach((row) => row.onclick = async (e) => {
    const c = catById(row.dataset.id);
    if (!e.target.closest('[data-more]')) return categoryForm(c, () => viewCategories());
    const a = await actionSheet(`${c.icon} ${c.name}`, [
      { icon: 'edit', label: 'Edit', value: 'edit' },
      ...(c.is_default ? [] : [{ icon: 'star', label: 'Set as default', value: 'default' }]),
      { icon: 'trash', label: 'Delete', value: 'delete', danger: true },
    ]);
    if (a === 'edit') categoryForm(c, () => viewCategories());
    if (a === 'default') { await api('POST', `/api/categories/${c.id}/default`).catch((err) => toast(err.message, 'err')); toast(`${c.name} is now default`, 'ok'); viewCategories(); }
    if (a === 'delete') deleteCategory(c);
  });
}

async function deleteCategory(c) {
  const ok = await confirmDlg({ title: `Delete "${c.name}"?`, text: c.expense_count ? `${c.expense_count} expense(s) will become "Uncategorized".` : 'This category will be removed.' });
  if (!ok) return;
  try { await api('DELETE', `/api/categories/${c.id}`); toast('Category deleted', 'ok'); viewCategories(); }
  catch (e) { toast(e.message, 'err'); }
}

function categoryForm(cat, onSaved) {
  let icon = cat?.icon || '📁'; let color = cat?.color || COLORS[0];
  const el = openSheet(`${sheetHead(cat ? 'Edit category' : 'New category')}
    <form id="catForm">
      <div style="display:flex;justify-content:center;margin-bottom:16px"><div class="bubble lg" id="catPrev" style="--c:${color};width:72px;height:72px;font-size:34px">${esc(icon)}</div></div>
      <div class="field"><label>Name</label><input class="input" name="name" maxlength="100" value="${esc(cat?.name || '')}" placeholder="e.g. Fuel" required></div>
      <div class="field"><label>Icon</label><div class="emoji-grid">${EMOJIS.map((e) => `<button type="button" class="${e === icon ? 'sel' : ''}" data-e="${e}">${e}</button>`).join('')}</div></div>
      <div class="field"><label>Colour</label><div class="color-row">${COLORS.map((c) => `<button type="button" class="${c === color ? 'sel' : ''}" data-col="${c}" style="background:${c}" aria-label="${c}"></button>`).join('')}</div></div>
      <div class="item static" style="padding:6px 2px 16px"><div class="it-main"><div class="it-title">Default category</div><div class="it-sub">Pre-selected for new expenses</div></div>
        <label class="switch"><input type="checkbox" name="is_default" ${cat?.is_default ? 'checked' : ''}><span></span></label></div>
      <div class="btn-row">${cat ? `<button type="button" class="btn danger" id="catDel">${ic('trash', 'sm')}Delete</button>` : ''}<button class="btn primary">${ic('check', 'sm')}Save</button></div>
    </form>`);
  const prev = $('#catPrev', el);
  $$('[data-e]', el).forEach((b) => b.onclick = () => { icon = b.dataset.e; prev.textContent = icon; $$('[data-e]', el).forEach((x) => x.classList.toggle('sel', x === b)); });
  $$('[data-col]', el).forEach((b) => b.onclick = () => { color = b.dataset.col; prev.style.setProperty('--c', color); $$('[data-col]', el).forEach((x) => x.classList.toggle('sel', x === b)); });
  $('#catDel', el)?.addEventListener('click', async () => { await closeSheet(); deleteCategory(cat); });
  $('#catForm', el).onsubmit = async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const body = { name: fd.get('name'), icon, color, is_default: !!fd.get('is_default') };
    try {
      const r = cat ? await api('PUT', `/api/categories/${cat.id}`, body) : await api('POST', '/api/categories', body);
      await loadCategories();
      await closeSheet();
      toast(cat ? 'Category updated' : 'Category added', 'ok');
      onSaved?.(r?.id);
    } catch (err) { toast(err.message, 'err'); }
  };
}

/* ---------------- storage (R2) ---------------- */
async function viewStorage() {
  const v = view(`
    <div class="topbar"><button class="glass-btn" id="backBtn">${ic('back')}</button><h1>Cloud storage</h1></div>
    <section class="section"><div class="skel" style="height:300px"></div></section>`);
  $('#backBtn').onclick = () => { location.hash = '#/settings'; };
  try { await loadSettings(); } catch (e) { toast(e.message, 'err'); }
  const r = S.settings.r2 || {};
  $('.section', v).innerHTML = `
    <div class="card pad" style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
      <div class="it-ic" style="--c:#f59e0b;width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:color-mix(in srgb,#f59e0b 15%,transparent);color:#f59e0b">${ic('cloud')}</div>
      <div style="flex:1"><b>Cloudflare R2</b><div class="muted" style="font-size:13px"><span class="status-dot ${r.configured ? 'on' : ''}"></span> ${r.configured ? 'Connected' : 'Not configured'}</div></div>
    </div>
    <div class="info-box"><b>How to get these:</b><ol>
      <li>Cloudflare dashboard → <b>R2</b> → Create bucket.</li>
      <li>R2 → <b>Manage API tokens</b> → Create token with <i>Object Read & Write</i>.</li>
      <li>Copy the Account ID, Access Key ID and Secret here.</li>
      <li>Optional: enable the bucket's <b>Public access (r2.dev)</b> or a custom domain and paste its URL for permanent share links.</li></ol></div>
    <form class="card pad" id="r2Form" autocomplete="off">
      <div class="field"><label>Account ID</label><input class="input" name="account_id" value="${esc(r.account_id || '')}" placeholder="e.g. 3f2a…"></div>
      <div class="field"><label>Access Key ID</label><input class="input" name="access_key_id" value="${esc(r.access_key_id || '')}"></div>
      <div class="field"><label>Secret Access Key</label><input class="input" type="password" name="secret_access_key" placeholder="${r.has_secret ? 'Saved — leave empty to keep' : ''}"></div>
      <div class="field"><label>Bucket name</label><input class="input" name="bucket" value="${esc(r.bucket || '')}" placeholder="director-expenses"></div>
      <div class="field"><label>Public URL (optional)</label><input class="input" name="public_url" value="${esc(r.public_url || '')}" placeholder="https://pub-xxxx.r2.dev"></div>
      <div class="btn-row"><button type="button" class="btn" id="r2Test">${ic('link', 'sm')}Test</button><button class="btn primary">${ic('check', 'sm')}Save</button></div>
    </form>`;
  const form = $('#r2Form', v);
  const body = () => Object.fromEntries(new FormData(form));
  $('#r2Test', v).onclick = async (e) => {
    const b = e.currentTarget; btnLoading(b, true);
    try { const res = await api('POST', '/api/settings/r2/test', body()); toast(res.message, 'ok'); }
    catch (err) { toast(err.message, 'err'); } finally { btnLoading(b, false); }
  };
  form.onsubmit = async (e) => {
    e.preventDefault();
    const b = $('button.primary', form); btnLoading(b, true);
    try { await api('PUT', '/api/settings/r2', body()); toast('Storage settings saved', 'ok'); viewStorage(); }
    catch (err) { toast(err.message, 'err'); btnLoading(b, false); }
  };
}

/* =====================================================================
   BOOT
   ===================================================================== */
async function boot() {
  const started = Date.now();
  let ok = false;
  try {
    const me = await api('GET', '/api/auth/me');
    S.user = me.user;
    await Promise.all([loadCategories(), loadSettings()]);
    ok = true;
  } catch (e) {
    if (!/sign in|Session/i.test(e.message)) console.warn(e);
  }
  await sleep(Math.max(0, 1100 - (Date.now() - started)));
  if (ok) { shell(); route(); } else if (!S.user) showLogin();
  $('#splash').classList.add('out');
  setTimeout(() => $('#splash')?.remove(), 600);
}

if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
document.addEventListener('DOMContentLoaded', boot);
