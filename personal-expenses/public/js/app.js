/* My Expenses — personal expense & income manager (vanilla JS SPA) */
(() => {
  'use strict';

  // ---------- helpers ----------
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const pad = (n) => String(n).padStart(2, '0');
  const ymd = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const parseYmd = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const dLabel = (s) => { const d = parseYmd(s); return `${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()}`; };

  // 178380 -> "178,380" ; 52578.09 -> "52,578.09"
  function num(n) {
    const v = Math.abs(Number(n) || 0);
    const whole = Math.round(v * 100) % 100 === 0;
    return v.toLocaleString('en-US', { minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: 2 });
  }
  const signed = (n, type) => (type === 'income' ? '+' : '-') + num(n);
  const balStr = (n) => (n < 0 ? '-' : '') + num(n);

  // ---------- icons (24px line icons) ----------
  const P = {
    back: '<path d="M19 12H5M11 18l-6-6 6-6"/>',
    left: '<path d="M15 18l-6-6 6-6"/>',
    right: '<path d="M9 18l6-6-6-6"/>',
    down: '<path d="M6 9l6 6 6-6"/>',
    up: '<path d="M18 15l-6-6-6 6"/>',
    caret: '<path d="M7 10l5 5 5-5z" fill="currentColor" stroke="none"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    x: '<path d="M18 6L6 18M6 6l12 12"/>',
    check: '<path d="M20 6L9 17l-5-5"/>',
    filter: '<path d="M4 5h16l-6 8v5l-4 2v-7z"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
    list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    pie: '<path d="M21 12A9 9 0 1 1 12 3v9z"/><path d="M15 3.5A9 9 0 0 1 20.5 9H15z"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    trash: '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>',
    edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
    lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    phone: '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
    moon: '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/>',
    tag: '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
    logout: '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
    cal: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    note: '<path d="M5 3h10l4 4v14H5z"/><path d="M9 12h6M9 16h4"/>',
    money: '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/>',
    eye: '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    // category icons
    wallet: '<path d="M3 7a2 2 0 0 1 2-2h12v4"/><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M16 14h2"/>',
    loan: '<path d="M6 2h9l4 4v16H6z"/><path d="M14 9.5c-.5-.7-1.3-1-2-1-1.2 0-2 .6-2 1.5 0 2.2 4 1.2 4 3.4 0 .9-.9 1.6-2 1.6-.9 0-1.7-.4-2.1-1M12 7.5v1M12 15v1"/>',
    game: '<rect x="2" y="7" width="20" height="11" rx="5"/><path d="M7 10.5v4M5 12.5h4M15.5 11.5h.01M18 13.5h.01"/>',
    drop: '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
    food: '<path d="M4 3v7a3 3 0 0 0 3 3v8M10 3v7a3 3 0 0 1-3 3M7 3v6M17 21V3c-2 1-3 4-3 8h3"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18.5 14.8c2 .7 3.5 2.4 3.5 5.2"/>',
    car: '<path d="M5 16V11l2-5h10l2 5v5M3 16h18v3H3z"/><circle cx="7.5" cy="13" r="1"/><circle cx="16.5" cy="13" r="1"/>',
    home: '<path d="M3 11l9-8 9 8M5 9.5V21h14V9.5M10 21v-6h4v6"/>',
    cart: '<path d="M3 4h2.5l2.5 11h11l2-8H6.5"/><circle cx="9" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/>',
    heart: '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
    book: '<path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4zM20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z"/>',
    gift: '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8c-2-4-6-4-6-1.5S10 8 12 8zM12 8c2-4 6-4 6-1.5S14 8 12 8z"/>',
    briefcase: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3M3 13h18"/>',
    chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    grid: '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
    plane: '<path d="M10 14l-7-3 1.5-1.5 8 1L17 6c1-1 3-1.5 3.5-1s0 2.5-1 3.5l-4.5 4.5 1 8L14.5 22l-3-7-3.5 3.5V21l-1.5 1-1-3.5L2 17.5 3 16h2.5z"/>',
    mobile: '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
    bolt: '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
    shirt: '<path d="M8 3l-5 3 2 5 3-1v11h8V10l3 1 2-5-5-3c-.5 1.5-2 2.5-4 2.5S8.5 4.5 8 3z"/>',
    coffee: '<path d="M4 8h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5zM17 10h1.5a2.5 2.5 0 0 1 0 5H17M8 2.5v2.5M12 2.5v2.5"/>',
    bus: '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M7 18v3M17 18v3"/><circle cx="8" cy="14.5" r="1"/><circle cx="16" cy="14.5" r="1"/>',
    film: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 3v18M17 3v18M3 8h4M3 12h4M3 16h4M17 8h4M17 12h4M17 16h4"/>',
    paw: '<circle cx="5.5" cy="10" r="2"/><circle cx="9.5" cy="5.5" r="2"/><circle cx="14.5" cy="5.5" r="2"/><circle cx="18.5" cy="10" r="2"/><path d="M12 11c-3 0-6 4.5-6 7 0 2 2 2.5 3 2.5s2-.5 3-.5 2 .5 3 .5 3-.5 3-2.5c0-2.5-3-7-6-7z"/>',
    baby: '<circle cx="12" cy="12" r="9"/><path d="M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 0 0 5 0"/>',
    tools: '<path d="M14.7 6.3a4 4 0 0 0 5 5L11 20a2 2 0 0 1-3-3l8.7-8.7a4 4 0 0 0-2-2z"/>',
    star: '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
    coins: '<ellipse cx="9" cy="7" rx="6" ry="3"/><path d="M3 7v5c0 1.7 2.7 3 6 3s6-1.3 6-3V7"/><path d="M9 15v2c0 1.7 2.7 3 6 3s6-1.3 6-3v-5c0-1.7-2.7-3-6-3"/>',
    bank: '<path d="M3 10l9-6 9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18"/>',
    wifi: '<path d="M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0M12 19.5h.01"/>',
    fuel: '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M3 21h12M4 10h10M14 8l3 2v8a1.5 1.5 0 0 0 3 0V8l-3-3"/>',
    pill: '<rect x="2" y="8.5" width="20" height="7" rx="3.5" transform="rotate(-45 12 12)"/><path d="M8.5 8.5l7 7"/>',
    dumbbell: '<path d="M6 7v10M18 7v10M3 9.5v5M21 9.5v5M6 12h12"/>',
    music: '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
    beauty: '<path d="M9 21h6M10 21V11h4v10M10 11l1-8h2l1 8"/>',
    repeat: '<path d="M17 2l4 4-4 4M3 12v-2a4 4 0 0 1 4-4h14M7 22l-4-4 4-4M21 12v2a4 4 0 0 1-4 4H3"/>',
    percent: '<path d="M19 5L5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
  };
  const ICON_CHOICES = ['wallet', 'food', 'coffee', 'cart', 'shirt', 'drop', 'bolt', 'wifi', 'mobile', 'home', 'car', 'bus', 'fuel', 'plane',
    'loan', 'bank', 'coins', 'percent', 'heart', 'pill', 'dumbbell', 'beauty', 'book', 'baby', 'users', 'paw', 'gift', 'game', 'film',
    'music', 'tools', 'briefcase', 'chart', 'repeat', 'star', 'grid'];
  const COLORS = ['#f4736b', '#ef6c8a', '#c77ddb', '#9575cd', '#7c9ee6', '#2196f3', '#4fc3f7', '#26a69a', '#5cb6a8', '#4caf50',
    '#9ccc65', '#f7b955', '#ff9800', '#a1887f', '#78909c'];
  const ic = (name, cls = '') => `<svg class="ic ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">${P[name] || P.grid}</svg>`;
  const cic = (icon, color, cls = '') => `<span class="cic ${cls}" style="background:${esc(color || '#9e9e9e')}">${ic(icon)}</span>`;

  // ---------- API ----------
  async function api(method, url, body) {
    const opt = { method, headers: {}, credentials: 'same-origin' };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    let res;
    try { res = await fetch('/api' + url, opt); } catch { throw new Error('No internet connection'); }
    let data = null;
    try { data = await res.json(); } catch { /* empty */ }
    if (res.status === 401 && !url.startsWith('/auth/')) { state.user = null; render(); throw new Error('Please sign in'); }
    if (!res.ok) throw new Error((data && data.error) || `Request failed (${res.status})`);
    return data;
  }

  // ---------- UI primitives ----------
  function toast(msg, kind = '') {
    const t = document.createElement('div');
    t.className = 'toast ' + kind; t.textContent = msg;
    $('#toasts').appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 2600);
  }

  const sheetStack = [];
  function openSheet(html, { dialog = false, onClose } = {}) {
    const w = document.createElement('div');
    w.className = 'sheet-wrap' + (dialog ? ' dialog' : '');
    w.innerHTML = `<div class="sheet-bg"></div><div class="sheet" role="dialog">${dialog ? '' : '<div class="grip"></div>'}${html}</div>`;
    $('#sheets').appendChild(w);
    requestAnimationFrame(() => requestAnimationFrame(() => w.classList.add('open')));
    const entry = { el: w, onClose, resolve: null };
    entry.done = new Promise((r) => { entry.resolve = r; });
    sheetStack.push(entry);
    history.pushState({ sheet: sheetStack.length }, '');
    w.querySelector('.sheet-bg').addEventListener('click', () => closeSheet());
    $$('[data-close]', w).forEach((b) => b.addEventListener('click', () => closeSheet()));
    return w;
  }
  function removeTop() {
    const e = sheetStack.pop();
    if (!e) return;
    e.el.classList.remove('open');
    setTimeout(() => e.el.remove(), 300);
    if (e.onClose) e.onClose();
    e.resolve();
  }
  function closeSheet() {
    if (!sheetStack.length) return Promise.resolve();
    const p = sheetStack[sheetStack.length - 1].done;
    history.back();
    return p;
  }
  window.addEventListener('popstate', () => { if (sheetStack.length) removeTop(); else route(); });

  function confirmDlg(title, msg, okText = 'Delete', danger = true) {
    return new Promise((resolve) => {
      let ok = false;
      const w = openSheet(`<h4>${esc(title)}</h4><p class="msg">${esc(msg)}</p>
        <div class="row-btns"><button class="btn" data-close>Cancel</button><button class="btn ${danger ? 'danger-solid' : 'primary'}" data-ok>${esc(okText)}</button></div>`,
      { dialog: true, onClose: () => resolve(ok) });
      $('[data-ok]', w).onclick = () => { ok = true; closeSheet(); };
    });
  }

  function busy(btn, on) {
    if (on) { btn.dataset.html = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>'; }
    else { btn.disabled = false; if (btn.dataset.html) btn.innerHTML = btn.dataset.html; }
  }

  // ---------- state ----------
  const now = new Date();
  const state = {
    user: null,
    cats: [],
    month: new Date(now.getFullYear(), now.getMonth(), 1),
    range: null, // {from, to, label, preset}
    chartOpen: { expense: false, income: false },
    catTab: 'expense',
  };
  const monthRange = (d) => ({ from: ymd(new Date(d.getFullYear(), d.getMonth(), 1)), to: ymd(new Date(d.getFullYear(), d.getMonth() + 1, 0)) });
  function presetRange(p) {
    const t = new Date(); const y = t.getFullYear(); const m = t.getMonth();
    switch (p) {
      case 'last_month': return { ...monthRange(new Date(y, m - 1, 1)), preset: p };
      case 'last7': return { from: ymd(new Date(y, m, t.getDate() - 6)), to: ymd(t), preset: p };
      case 'last30': return { from: ymd(new Date(y, m, t.getDate() - 29)), to: ymd(t), preset: p };
      case 'this_year': return { from: `${y}-01-01`, to: `${y}-12-31`, preset: p };
      case 'last_year': return { from: `${y - 1}-01-01`, to: `${y - 1}-12-31`, preset: p };
      default: return { ...monthRange(t), preset: 'this_month' };
    }
  }
  state.range = presetRange('this_month');

  async function loadCats() { state.cats = await api('GET', '/categories'); }
  const catsOf = (type) => state.cats.filter((c) => c.type === type);
  const cur = () => (state.user && state.user.currency) || '';

  // ---------- router ----------
  const app = $('#app');
  function render() {
    if (!state.user) return authView('login');
    route();
  }
  function route() {
    if (!state.user) return;
    const h = location.hash.replace(/^#\/?/, '') || 'records';
    const [page] = h.split('/');
    const views = { records: recordsView, charts: chartsView, me: meView, categories: categoriesView };
    (views[page] || recordsView)();
  }
  window.addEventListener('hashchange', () => { if (!sheetStack.length) route(); });
  const go = (h) => { if (location.hash !== '#/' + h) location.hash = '#/' + h; else route(); };

  function tabbar(active) {
    const t = (id, icon, label) => `<a class="tab ${active === id ? 'active' : ''}" href="#/${id}">${ic(icon)}<span>${label}</span></a>`;
    return `<nav class="tabbar">${t('records', 'list', 'Records')}${t('charts', 'pie', 'Charts')}${t('me', 'user', 'Me')}</nav>`;
  }

  // ---------- auth ----------
  function authView(mode) {
    const reg = mode === 'register';
    app.innerHTML = `<div class="auth view" style="padding-bottom:0">
      <div class="auth-top">
        <svg class="logo" viewBox="0 0 64 64"><circle cx="32" cy="32" r="30" fill="#fff"/><path d="M32 8a24 24 0 1 1-24 24h24z" fill="#2196f3"/><path d="M32 8v24H8A24 24 0 0 1 32 8z" fill="#f4736b"/></svg>
        <h1>My Expenses</h1><p>Track your money, every day</p>
      </div>
      <form class="card auth-card" novalidate>
        <h2>${reg ? 'Create account' : 'Sign in'}</h2>
        ${reg ? `<div class="field"><div class="input-ic">${ic('user', 'sm')}<input class="input" name="name" placeholder="Full name" autocomplete="name" maxlength="100"></div></div>` : ''}
        <div class="field"><div class="input-ic">${ic('phone', 'sm')}<input class="input" name="mobile" type="tel" inputmode="tel" placeholder="Mobile number" autocomplete="tel" maxlength="20"></div></div>
        <div class="field"><div class="input-ic">${ic('lock', 'sm')}<input class="input" name="password" type="password" placeholder="Password" autocomplete="${reg ? 'new-password' : 'current-password'}"></div></div>
        ${reg ? `<div class="field"><div class="input-ic">${ic('lock', 'sm')}<input class="input" name="confirm" type="password" placeholder="Re-enter password" autocomplete="new-password"></div></div>` : ''}
        <button class="btn primary block" type="submit">${reg ? 'Register' : 'Sign in'}</button>
        <div class="switch-link">${reg ? 'Already have an account?' : 'New here?'} <button type="button" data-sw>${reg ? 'Sign in' : 'Create account'}</button></div>
      </form></div>`;
    $('[data-sw]', app).onclick = () => authView(reg ? 'login' : 'register');
    const f = $('form', app);
    f.onsubmit = async (e) => {
      e.preventDefault();
      const b = Object.fromEntries(new FormData(f));
      if (reg) {
        if (!b.name.trim()) return toast('Enter your name', 'err');
        if (!b.mobile.trim()) return toast('Enter your mobile number', 'err');
        if (b.password.length < 6) return toast('Password must be at least 6 characters', 'err');
        if (b.password !== b.confirm) return toast('Passwords do not match', 'err');
      } else if (!b.mobile.trim() || !b.password) return toast('Enter mobile number and password', 'err');
      const btn = $('button[type=submit]', f); busy(btn, true);
      try {
        const r = await api('POST', reg ? '/auth/register' : '/auth/login', b);
        state.user = r.user;
        await loadCats();
        if (reg) toast(`Welcome, ${r.user.name}!`, 'ok');
        location.hash = '#/records'; route();
      } catch (err) { toast(err.message, 'err'); busy(btn, false); }
    };
  }

  // ---------- Records ----------
  async function recordsView() {
    const m = state.month;
    const { from, to } = monthRange(m);
    app.innerHTML = `<div class="view">
      <header class="appbar">
        <div class="appbar-row"><h1>My Expenses</h1><button class="ibtn" data-search aria-label="Search">${ic('search')}</button></div>
        <div class="month-nav"><button class="ibtn" data-prev aria-label="Previous month">${ic('left')}</button><span>${MONTHS[m.getMonth()]} ${m.getFullYear()}</span><button class="ibtn" data-next aria-label="Next month">${ic('right')}</button></div>
        <div class="summary"><div><div class="lbl">Expense</div><div class="val" data-e>…</div></div><div><div class="lbl">Income</div><div class="val" data-i>…</div></div><div><div class="lbl">Balance</div><div class="val" data-b>…</div></div></div>
      </header>
      <div class="wrap" data-list><div class="empty"><span class="spinner" style="display:inline-block;color:var(--blue)"></span></div></div>
    </div>
    <button class="fab" data-add aria-label="Add record">${ic('plus')}</button>${tabbar('records')}`;
    $('[data-prev]', app).onclick = () => { state.month = new Date(m.getFullYear(), m.getMonth() - 1, 1); recordsView(); };
    $('[data-next]', app).onclick = () => { state.month = new Date(m.getFullYear(), m.getMonth() + 1, 1); recordsView(); };
    $('[data-add]', app).onclick = () => txSheet();
    $('[data-search]', app).onclick = () => searchSheet();
    try {
      const r = await api('GET', `/transactions?from=${from}&to=${to}`);
      if (!app.contains($('[data-list]', app))) return;
      $('[data-e]', app).textContent = num(r.expense);
      $('[data-i]', app).textContent = num(r.income);
      $('[data-b]', app).textContent = balStr(r.balance);
      renderTxList($('[data-list]', app), r.items, true);
    } catch (e) { toast(e.message, 'err'); }
  }

  function txRow(t) {
    const name = t.category_name || 'Uncategorized';
    return `<button class="tx" data-tx="${t.id}">${cic(t.category_icon || 'grid', t.category_color || '#9e9e9e', 'sm')}
      <div class="tx-main"><div class="tx-name">${esc(name)}</div>${t.note ? `<div class="tx-note">${esc(t.note)}</div>` : ''}</div>
      <div class="tx-amt ${t.type === 'income' ? 'inc' : ''}">${signed(t.amount, t.type)}</div></button>`;
  }

  function renderTxList(box, items, emptyCta) {
    if (!items.length) {
      box.innerHTML = `<div class="empty"><div class="big">🧾</div><h3>No records</h3><div>${emptyCta ? 'Tap + to add an expense or income' : 'Nothing found'}</div></div>`;
      return;
    }
    const days = new Map();
    for (const t of items) { if (!days.has(t.tx_date)) days.set(t.tx_date, []); days.get(t.tx_date).push(t); }
    let html = '';
    for (const [d, list] of days) {
      const dt = parseYmd(d);
      let e = 0; let i = 0;
      list.forEach((t) => { if (t.type === 'expense') e += +t.amount; else i += +t.amount; });
      const tot = [e ? `Expense: ${num(e)}` : '', i ? `Income: ${num(i)}` : ''].filter(Boolean).join('  ');
      html += `<div class="card day"><div class="day-head"><span><b>${pad(dt.getDate())}</b>${MONTHS[dt.getMonth()]} ${dt.getFullYear()} · ${DAYS[dt.getDay()]}</span><span>${tot}</span></div>${list.map(txRow).join('')}</div>`;
    }
    box.innerHTML = html;
    const byId = new Map(items.map((t) => [String(t.id), t]));
    $$('[data-tx]', box).forEach((b) => { b.onclick = () => txSheet(byId.get(b.dataset.tx)); });
  }

  function refreshCurrent() { route(); }

  // ---------- Add / edit transaction sheet ----------
  function txSheet(tx, preset = {}) {
    const editing = !!tx;
    let type = tx ? tx.type : (preset.type || 'expense');
    let catId = tx ? tx.category_id : null;
    const w = openSheet(`<div class="sheet-head"><h3>${editing ? 'Edit record' : 'Add record'}</h3><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
      <div class="seg-ctl"><button data-type="expense">Expense</button><button data-type="income">Income</button></div>
      <div class="amount-in"><span>${esc(cur())}</span><input data-amt type="text" inputmode="decimal" placeholder="0" autocomplete="off" value="${tx ? esc(String(+tx.amount)) : ''}"></div>
      <div class="pick-grid" data-grid></div>
      <div class="row2" style="margin-top:14px">
        <div class="field"><label>Date</label><input class="input" type="date" data-date value="${tx ? tx.tx_date : ymd(new Date())}"></div>
        <div class="field"><label>Note</label><input class="input" data-note maxlength="500" placeholder="Optional" value="${tx ? esc(tx.note) : ''}"></div>
      </div>
      <div class="row-btns">${editing ? `<button class="btn danger" data-del>${ic('trash', 'sm')}Delete</button>` : ''}<button class="btn primary" data-save>${ic('check', 'sm')}Save</button></div>`);
    const amt = $('[data-amt]', w);
    function paint() {
      $$('[data-type]', w).forEach((b) => { b.classList.toggle('sel', b.dataset.type === type); b.classList.toggle('income', b.dataset.type === 'income'); });
      $('.amount-in', w).classList.toggle('income', type === 'income');
      const list = catsOf(type);
      if (!list.some((c) => c.id === catId)) catId = list.length ? list[0].id : null;
      $('[data-grid]', w).innerHTML = list.map((c) => `<button class="pick ${c.id === catId ? 'sel' : ''}" data-cat="${c.id}">${cic(c.icon, c.color)}<span>${esc(c.name)}</span></button>`).join('')
        + `<button class="pick" data-newcat><span class="cic" style="background:var(--input);color:var(--muted)">${ic('plus')}</span><span>Add</span></button>`;
      $$('[data-cat]', w).forEach((b) => { b.onclick = () => { catId = +b.dataset.cat; $$('[data-cat]', w).forEach((x) => x.classList.toggle('sel', x === b)); }; });
      $('[data-newcat]', w).onclick = async () => {
        const c = await catSheet(null, type);
        if (c) { catId = c.id; paint(); }
      };
    }
    $$('[data-type]', w).forEach((b) => { b.onclick = () => { type = b.dataset.type; paint(); }; });
    paint();
    if (!editing) setTimeout(() => amt.focus(), 320);
    amt.addEventListener('input', () => { amt.value = amt.value.replace(/[^0-9.,]/g, ''); });
    $('[data-save]', w).onclick = async (e) => {
      const btn = e.currentTarget;
      const amount = Number(amt.value.replace(/,/g, ''));
      if (!(amount > 0)) { amt.focus(); return toast('Enter an amount', 'err'); }
      const body = { type, amount, category_id: catId, tx_date: $('[data-date]', w).value, note: $('[data-note]', w).value };
      if (!body.tx_date) return toast('Select a date', 'err');
      busy(btn, true);
      try {
        await api(editing ? 'PUT' : 'POST', editing ? `/transactions/${tx.id}` : '/transactions', body);
        await closeSheet();
        toast(editing ? 'Updated' : 'Saved', 'ok');
        if (!editing) { const d = parseYmd(body.tx_date); if (location.hash.indexOf('charts') < 0 && location.hash.indexOf('me') < 0) state.month = new Date(d.getFullYear(), d.getMonth(), 1); }
        loadCats().catch(() => {});
        afterChange();
      } catch (err) { toast(err.message, 'err'); busy(btn, false); }
    };
    if (editing) {
      $('[data-del]', w).onclick = async () => {
        if (!(await confirmDlg('Delete record?', `${signed(tx.amount, tx.type)} · ${tx.category_name || 'Uncategorized'} will be removed.`))) return;
        try {
          await api('DELETE', `/transactions/${tx.id}`);
          await closeSheet();
          toast('Deleted');
          loadCats().catch(() => {});
          afterChange();
        } catch (err) { toast(err.message, 'err'); }
      };
    }
  }
  // re-render page and any open list sheet
  const changeHooks = new Set();
  function afterChange() { changeHooks.forEach((f) => f()); refreshCurrent(); }

  function searchSheet() {
    const w = openSheet(`<div class="sheet-head"><h3>Search notes</h3><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
      <div class="field"><div class="input-ic">${ic('search', 'sm')}<input class="input" data-q placeholder="Type to search…" autocomplete="off"></div></div>
      <div data-res style="min-height:40vh"></div>`, { onClose: () => changeHooks.delete(run) });
    const q = $('[data-q]', w); let timer;
    async function run() {
      const v = q.value.trim();
      if (!v) { $('[data-res]', w).innerHTML = '<div class="empty">Search by note text</div>'; return; }
      try { const r = await api('GET', `/transactions?q=${encodeURIComponent(v)}`); renderTxList($('[data-res]', w), r.items); } catch (e) { toast(e.message, 'err'); }
    }
    changeHooks.add(run);
    q.oninput = () => { clearTimeout(timer); timer = setTimeout(run, 250); };
    run(); setTimeout(() => q.focus(), 320);
  }

  // ---------- Charts ----------
  function rangeLabel(r) { return `${dLabel(r.from)} ~ ${dLabel(r.to)}`; }
  async function chartsView() {
    const r = state.range;
    app.innerHTML = `<div class="view">
      <header class="appbar"><div class="appbar-row"><h1>Charts</h1><button class="ibtn" data-filter aria-label="Filter">${ic('filter')}</button></div></header>
      <div class="wrap">
        <div class="card range-wrap"><button class="ibtn" data-rp aria-label="Previous">${ic('left', 'sm')}</button><button class="range" data-range>${esc(rangeLabel(r))} ${ic('caret', 'sm')}</button><button class="ibtn" data-rn aria-label="Next">${ic('right', 'sm')}</button></div>
        <div data-sec="expense"></div><div data-sec="income"></div>
      </div></div>
      <button class="fab" data-add aria-label="Add record">${ic('plus')}</button>${tabbar('charts')}`;
    $('[data-range]', app).onclick = rangeSheet;
    $('[data-filter]', app).onclick = rangeSheet;
    $('[data-add]', app).onclick = () => txSheet();
    $('[data-rp]', app).onclick = () => shiftRange(-1);
    $('[data-rn]', app).onclick = () => shiftRange(1);
    try {
      const s = await api('GET', `/transactions/stats?from=${r.from}&to=${r.to}`);
      if (!$('[data-sec]', app)) return;
      chartSection($('[data-sec="expense"]', app), 'expense', s.expense);
      chartSection($('[data-sec="income"]', app), 'income', s.income);
    } catch (e) { toast(e.message, 'err'); }
  }
  function shiftRange(dir) {
    const r = state.range;
    const f = parseYmd(r.from); const t = parseYmd(r.to);
    const isMonth = f.getDate() === 1 && new Date(t.getFullYear(), t.getMonth() + 1, 0).getDate() === t.getDate() && f.getMonth() === t.getMonth() && f.getFullYear() === t.getFullYear();
    const isYear = r.from.endsWith('-01-01') && r.to.endsWith('-12-31') && f.getFullYear() === t.getFullYear();
    if (isMonth) state.range = { ...monthRange(new Date(f.getFullYear(), f.getMonth() + dir, 1)), preset: 'custom' };
    else if (isYear) { const y = f.getFullYear() + dir; state.range = { from: `${y}-01-01`, to: `${y}-12-31`, preset: 'custom' }; }
    else {
      const days = Math.round((t - f) / 864e5) + 1;
      state.range = { from: ymd(new Date(f.getFullYear(), f.getMonth(), f.getDate() + dir * days)), to: ymd(new Date(t.getFullYear(), t.getMonth(), t.getDate() + dir * days)), preset: 'custom' };
    }
    chartsView();
  }
  function rangeSheet() {
    const opts = [['this_month', 'This month'], ['last_month', 'Last month'], ['last7', 'Last 7 days'], ['last30', 'Last 30 days'], ['this_year', 'This year'], ['last_year', 'Last year']];
    const r = state.range;
    const w = openSheet(`<div class="sheet-head"><h3>Date range</h3><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
      <div>${opts.map(([k, l]) => `<button class="opt ${r.preset === k ? 'sel' : ''}" data-p="${k}">${ic('cal', 'sm')}<span style="flex:1">${l}</span>${r.preset === k ? ic('check', 'sm') : ''}</button>`).join('')}</div>
      <div style="margin-top:10px;font-weight:500">Custom range</div>
      <div class="row2" style="margin-top:8px"><div class="field"><label>From</label><input class="input" type="date" data-f value="${r.from}"></div><div class="field"><label>To</label><input class="input" type="date" data-t value="${r.to}"></div></div>
      <button class="btn primary block" data-apply>Apply</button>`);
    $$('[data-p]', w).forEach((b) => { b.onclick = async () => { state.range = presetRange(b.dataset.p); await closeSheet(); chartsView(); }; });
    $('[data-apply]', w).onclick = async () => {
      let f = $('[data-f]', w).value; let t = $('[data-t]', w).value;
      if (!f || !t) return toast('Select both dates', 'err');
      if (f > t) [f, t] = [t, f];
      state.range = { from: f, to: t, preset: 'custom' };
      await closeSheet(); chartsView();
    };
  }

  function donutSvg(cats, total) {
    const R = 15.9155; // circumference = 100
    if (!total) return `<svg viewBox="0 0 42 42"><circle cx="21" cy="21" r="${R}" fill="none" stroke="var(--track)" stroke-width="6"/></svg>`;
    let off = 0; let segs = '';
    const gap = cats.length > 1 ? 0.35 : 0;
    for (const c of cats) {
      const pct = (c.total / total) * 100;
      const len = Math.max(pct - gap, 0.15);
      segs += `<circle class="seg" cx="21" cy="21" r="${R}" fill="none" stroke="${esc(c.color)}" stroke-width="6" stroke-dasharray="0 100" data-d="${len} ${100 - len}" stroke-dashoffset="${-off}"/>`;
      off += pct;
    }
    return `<svg viewBox="0 0 42 42"><circle cx="21" cy="21" r="${R}" fill="none" stroke="var(--track)" stroke-width="6"/>${segs}</svg>`;
  }
  const pctStr = (v) => `${(Math.round(v * 10) / 10).toFixed(1)}%`;

  function chartSection(box, type, data) {
    const title = type === 'expense' ? 'Expense' : 'Income';
    const sign = type === 'expense' ? '-' : '+';
    const total = data.total || 0;
    const cats = data.categories || [];
    if (!cats.length) {
      box.innerHTML = `<div class="card chart-card" style="margin-top:12px"><div class="chart-title">${title}</div><div class="empty-chart">No ${title.toLowerCase()} in this period</div></div>`;
      return;
    }
    const top = cats.slice(0, 5);
    const legend = top.map((c) => `<div><i style="background:${esc(c.color)}"></i>${esc(c.name)} ${pctStr((c.total / total) * 100)}</div>`).join('');
    const max = cats[0].total;
    const LIMIT = 6;
    const open = state.chartOpen[type];
    const rows = cats.map((c, i) => {
      const pct = (c.total / total) * 100;
      return `<button class="cat-row" data-c="${c.id == null ? 'none' : c.id}" ${!open && i >= LIMIT ? 'hidden' : ''}>${cic(c.icon, c.color)}
        <div class="cat-main"><div class="cat-top"><span class="cat-name">${esc(c.name)}</span><span class="cat-pct">${pctStr(pct)}</span><span class="cat-amt">${sign}${num(c.total)}</span></div>
        <div class="cat-bot"><div class="bar"><b style="width:0;background:${esc(c.color)}" data-w="${Math.max((c.total / max) * 100, 2)}"></b><i style="background:${esc(c.color)}"></i></div><span class="cat-count">${c.count}</span></div></div>
        <span class="chev">${ic('right', 'sm')}</span></button>`;
    }).join('');
    const more = cats.length > LIMIT ? `<button class="more-btn" data-more>${open ? 'Collapse' : 'Show more'} ${ic(open ? 'up' : 'down', 'sm')}</button>` : '';
    box.innerHTML = `<div class="card chart-card" style="margin-top:12px">
      <div class="chart-title">${title}</div>
      <div class="donut-row"><div class="donut">${donutSvg(cats, total)}<div class="donut-center"><div class="t">${title}</div><div class="v">${sign}${num(total)}</div></div></div><div class="legend">${legend}</div></div>
      <div data-rows>${rows}</div>${more}</div>`;
    requestAnimationFrame(() => requestAnimationFrame(() => {
      $$('.seg', box).forEach((s) => s.setAttribute('stroke-dasharray', s.dataset.d));
      $$('.bar b', box).forEach((b) => { b.style.width = b.dataset.w + '%'; });
    }));
    const m = $('[data-more]', box);
    if (m) m.onclick = () => { state.chartOpen[type] = !state.chartOpen[type]; chartSection(box, type, data); };
    $$('[data-c]', box).forEach((b) => {
      const c = cats.find((x) => String(x.id == null ? 'none' : x.id) === b.dataset.c);
      b.onclick = () => catTxSheet(type, c);
    });
  }

  function catTxSheet(type, c) {
    const r = state.range;
    const w = openSheet(`<div class="sheet-head"><div style="display:flex;align-items:center;gap:12px;min-width:0">${cic(c.icon, c.color, 'sm')}<div style="min-width:0"><h3 style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(c.name)}</h3><div class="muted" style="font-size:12.5px">${esc(rangeLabel(r))}</div></div></div><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
      <div data-tot style="font-size:20px;font-weight:700;margin:0 2px 12px" class="${type === 'income' ? 'inc' : ''}"></div>
      <div data-res style="margin:0 -4px"></div>`, { onClose: () => changeHooks.delete(load) });
    async function load() {
      try {
        const q = await api('GET', `/transactions?from=${r.from}&to=${r.to}&type=${type}&category_id=${c.id == null ? 'none' : c.id}`);
        $('[data-tot]', w).textContent = `${type === 'income' ? '+' : '-'}${num(type === 'income' ? q.income : q.expense)} · ${q.items.length} record${q.items.length === 1 ? '' : 's'}`;
        renderTxList($('[data-res]', w), q.items);
        $$('.card', w).forEach((x) => { x.style.boxShadow = 'none'; x.style.border = '1px solid var(--line)'; });
      } catch (e) { toast(e.message, 'err'); }
    }
    changeHooks.add(load);
    load();
  }

  // ---------- Me ----------
  function meView() {
    const u = state.user;
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    app.innerHTML = `<div class="view">
      <header class="appbar"><div class="appbar-row"><h1>Me</h1></div>
        <div class="profile"><div class="avatar">${esc((u.name || '?').trim().charAt(0).toUpperCase())}</div><div style="min-width:0"><div class="nm">${esc(u.name)}</div><div class="mb">${esc(u.mobile)}</div></div></div>
      </header>
      <div class="wrap">
        <div class="card list">
          <a class="item" href="#/categories">${cic('tag', '#2196f3', 'sm')}<div class="grow">Categories<div class="sub">Expense & income categories</div></div>${ic('right', 'sm')}</a>
          <button class="item" data-profile>${cic('user', '#5cb6a8', 'sm')}<div class="grow">Profile<div class="sub">Name & currency (${esc(u.currency || 'none')})</div></div>${ic('right', 'sm')}</button>
          <button class="item" data-pw>${cic('lock', '#f7b955', 'sm')}<div class="grow">Change password</div>${ic('right', 'sm')}</button>
          <label class="item">${cic('moon', '#7c9ee6', 'sm')}<div class="grow">Dark mode</div><span class="switch"><input type="checkbox" data-dark ${dark ? 'checked' : ''}><span></span></span></label>
        </div>
        <div class="card list" style="margin-top:12px"><button class="item" data-logout style="color:#e5534b">${cic('logout', '#e5534b', 'sm')}<div class="grow">Sign out</div></button></div>
        <p class="muted" style="text-align:center;font-size:12px;margin-top:18px">My Expenses v1.0.0</p>
      </div></div>${tabbar('me')}`;
    $('[data-dark]', app).onchange = (e) => {
      const d = e.target.checked;
      document.documentElement.setAttribute('data-theme', d ? 'dark' : 'light');
      try { localStorage.setItem('pm-theme', d ? 'dark' : 'light'); } catch { /* ignore */ }
      $('meta[name=theme-color]').setAttribute('content', d ? '#0f1115' : '#2196f3');
    };
    $('[data-profile]', app).onclick = profileSheet;
    $('[data-pw]', app).onclick = pwSheet;
    $('[data-logout]', app).onclick = async () => {
      if (!(await confirmDlg('Sign out?', 'You can sign in again with your mobile number and password.', 'Sign out'))) return;
      try { await api('POST', '/auth/logout'); } catch { /* ignore */ }
      state.user = null; state.cats = []; location.hash = ''; authView('login');
    };
  }

  function profileSheet() {
    const u = state.user;
    const w = openSheet(`<div class="sheet-head"><h3>Profile</h3><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
      <div class="field"><label>Name</label><input class="input" data-n maxlength="100" value="${esc(u.name)}"></div>
      <div class="field"><label>Mobile number</label><input class="input" value="${esc(u.mobile)}" disabled></div>
      <div class="field"><label>Currency label (e.g. LKR, Rs, $ — leave empty for none)</label><input class="input" data-c maxlength="10" value="${esc(u.currency)}"></div>
      <button class="btn primary block" data-save>Save</button>`);
    $('[data-save]', w).onclick = async (e) => {
      const btn = e.currentTarget; busy(btn, true);
      try {
        const r = await api('PUT', '/me', { name: $('[data-n]', w).value, currency: $('[data-c]', w).value });
        state.user = r.user; await closeSheet(); toast('Profile saved', 'ok'); route();
      } catch (err) { toast(err.message, 'err'); busy(btn, false); }
    };
  }

  function pwSheet() {
    const w = openSheet(`<div class="sheet-head"><h3>Change password</h3><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
      <div class="field"><input class="input" type="password" data-cur placeholder="Current password" autocomplete="current-password"></div>
      <div class="field"><input class="input" type="password" data-new placeholder="New password (min 6)" autocomplete="new-password"></div>
      <div class="field"><input class="input" type="password" data-cf placeholder="Re-enter new password" autocomplete="new-password"></div>
      <button class="btn primary block" data-save>Update password</button>`);
    $('[data-save]', w).onclick = async (e) => {
      const b = { current: $('[data-cur]', w).value, next: $('[data-new]', w).value, confirm: $('[data-cf]', w).value };
      if (b.next.length < 6) return toast('New password must be at least 6 characters', 'err');
      if (b.next !== b.confirm) return toast('Passwords do not match', 'err');
      const btn = e.currentTarget; busy(btn, true);
      try { await api('POST', '/me/password', b); await closeSheet(); toast('Password changed. Other devices are signed out.', 'ok'); } catch (err) { toast(err.message, 'err'); busy(btn, false); }
    };
  }

  // ---------- Categories ----------
  function categoriesView() {
    const type = state.catTab;
    const list = catsOf(type);
    app.innerHTML = `<div class="view">
      <header class="appbar" style="padding-bottom:0"><div class="appbar-row"><a class="ibtn" href="#/me" aria-label="Back">${ic('back')}</a><h1>Categories</h1><button class="ibtn" data-add aria-label="Add">${ic('plus')}</button></div>
        <div class="tabs2"><button data-t="expense" class="${type === 'expense' ? 'sel' : ''}">Expense</button><button data-t="income" class="${type === 'income' ? 'sel' : ''}">Income</button></div></header>
      <div class="wrap"><div class="card list">${list.length ? list.map((c) => `<button class="item" data-id="${c.id}">${cic(c.icon, c.color, 'sm')}<div class="grow">${esc(c.name)}<div class="sub">${c.tx_count} record${c.tx_count === 1 ? '' : 's'}</div></div>${ic('edit', 'sm')}</button>`).join('')
    : '<div class="empty">No categories yet</div>'}</div>
      <button class="btn primary block" data-add2 style="margin-top:14px">${ic('plus', 'sm')}Add ${type} category</button></div></div>${tabbar('me')}`;
    $$('[data-t]', app).forEach((b) => { b.onclick = () => { state.catTab = b.dataset.t; categoriesView(); }; });
    const add = async () => { if (await catSheet(null, type)) categoriesView(); };
    $('[data-add]', app).onclick = add; $('[data-add2]', app).onclick = add;
    $$('[data-id]', app).forEach((b) => { b.onclick = async () => { await catSheet(state.cats.find((c) => c.id === +b.dataset.id), type); categoriesView(); }; });
  }

  // returns the saved category (or null)
  function catSheet(cat, type) {
    return new Promise((resolve) => {
      let result = null;
      let icon = cat ? cat.icon : 'wallet';
      let color = cat ? cat.color : COLORS[state.cats.length % COLORS.length];
      const w = openSheet(`<div class="sheet-head"><h3>${cat ? 'Edit' : 'New'} ${type} category</h3><button class="ibtn" data-close aria-label="Close">${ic('x', 'sm')}</button></div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px"><span data-prev></span><input class="input" data-n maxlength="60" placeholder="Category name" value="${cat ? esc(cat.name) : ''}"></div>
        <div class="field"><label>Colour</label><div class="colors">${COLORS.map((c) => `<button data-col="${c}" style="background:${c}" aria-label="${c}"></button>`).join('')}</div></div>
        <div class="field"><label>Icon</label><div class="icon-grid">${ICON_CHOICES.map((i) => `<button data-ic="${i}" aria-label="${i}">${ic(i, 'sm')}</button>`).join('')}</div></div>
        <div class="row-btns">${cat ? `<button class="btn danger" data-del>${ic('trash', 'sm')}Delete</button>` : ''}<button class="btn primary" data-save>Save</button></div>`,
      { onClose: () => resolve(result) });
      function paint() {
        $('[data-prev]', w).innerHTML = cic(icon, color);
        $$('[data-col]', w).forEach((b) => b.classList.toggle('sel', b.dataset.col === color));
        $$('[data-ic]', w).forEach((b) => b.classList.toggle('sel', b.dataset.ic === icon));
      }
      $$('[data-col]', w).forEach((b) => { b.onclick = () => { color = b.dataset.col; paint(); }; });
      $$('[data-ic]', w).forEach((b) => { b.onclick = () => { icon = b.dataset.ic; paint(); }; });
      paint();
      if (!cat) setTimeout(() => $('[data-n]', w).focus(), 320);
      $('[data-save]', w).onclick = async (e) => {
        const name = $('[data-n]', w).value.trim();
        if (!name) return toast('Enter a category name', 'err');
        const btn = e.currentTarget; busy(btn, true);
        try {
          const saved = await api(cat ? 'PUT' : 'POST', cat ? `/categories/${cat.id}` : '/categories', { type, name, icon, color });
          await loadCats();
          result = state.cats.find((c) => c.id === (saved.id || (cat && cat.id))) || saved;
          toast('Category saved', 'ok');
          closeSheet();
        } catch (err) { toast(err.message, 'err'); busy(btn, false); }
      };
      if (cat) {
        $('[data-del]', w).onclick = async () => {
          const msg = cat.tx_count ? `${cat.tx_count} record${cat.tx_count === 1 ? '' : 's'} will become "Uncategorized". Records are not deleted.` : 'This category will be removed.';
          if (!(await confirmDlg(`Delete "${cat.name}"?`, msg))) return;
          try { await api('DELETE', `/categories/${cat.id}`); await loadCats(); toast('Category deleted'); result = null; closeSheet(); } catch (err) { toast(err.message, 'err'); }
        };
      }
    });
  }

  // ---------- boot ----------
  async function boot() {
    const started = Date.now();
    try {
      const r = await api('GET', '/auth/me').catch(async (e) => {
        if (/sign in/i.test(e.message)) return null;
        // server still starting (503) — retry a few times
        for (let i = 0; i < 5; i++) {
          await new Promise((res) => setTimeout(res, 1500));
          try { return await api('GET', '/auth/me'); } catch (e2) { if (/sign in/i.test(e2.message)) return null; }
        }
        throw e;
      });
      if (r) { state.user = r.user; await loadCats(); }
    } catch (e) { toast(e.message, 'err'); }
    const wait = Math.max(0, 600 - (Date.now() - started));
    setTimeout(() => { $('#splash').classList.add('out'); }, wait);
    if (document.documentElement.getAttribute('data-theme') === 'dark') $('meta[name=theme-color]').setAttribute('content', '#0f1115');
    render();
  }
  if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
  boot();
})();
