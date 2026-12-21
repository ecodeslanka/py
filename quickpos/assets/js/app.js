/* App shell: session, router, navigation, sync scheduling */
'use strict';

const App = {
  token: Local.get('token', null),
  user: Local.get('user', null),
  shop: Local.get('shop', null),
  perms: [],
  allPerms: Local.get('all_perms', {}),
  routes: [],
  cleanup: null,

  can(p) { return this.user && (this.user.role === 'owner' || (this.user.perms || []).includes(p)); },

  setSession(r) {
    this.token = r.token || this.token;
    this.user = r.user; this.shop = r.shop; this.allPerms = r.all_permissions || this.allPerms;
    Local.set('token', this.token); Local.set('user', this.user); Local.set('shop', this.shop); Local.set('all_perms', this.allPerms);
  },

  async logout(expired = false) {
    if (!expired) { try { await api('auth/logout'); } catch (e) { /* offline */ } }
    const pending = (await Store.pending()).length;
    if (pending && !expired && !(await confirmBox('Unsynced bills', `${pending} offline bill(s) are not synced yet. They stay on this phone and sync after you log in again.`, 'Log out'))) return;
    this.token = null; this.user = null;
    Local.del('token'); Local.del('user');
    if (expired) toast('Session expired. Please log in again.', 'err');
    location.hash = '#/login';
  },

  /* ---- router ---- */
  route(pattern, fn, opt = {}) {
    const keys = [];
    const re = new RegExp('^' + pattern.replace(/:(\w+)/g, (_, k) => { keys.push(k); return '([^/]+)'; }) + '$');
    this.routes.push({ re, keys, fn, opt });
  },

  async go() {
    const path = (location.hash || '#/').slice(1) || '/';
    if (this.cleanup) { try { await this.cleanup(); } catch (e) { /* ignore */ } this.cleanup = null; }
    await Scanner.stop();
    $$('.ov').forEach((o) => o.remove());
    let match = null, params = {};
    for (const r of this.routes) {
      const m = path.split('?')[0].match(r.re);
      if (m) { match = r; r.keys.forEach((k, i) => { params[k] = decodeURIComponent(m[i + 1]); }); break; }
    }
    if (!match) { location.hash = this.token ? '#/home' : '#/welcome'; return; }
    const o = match.opt;
    if (o.auth !== false && !this.token) { location.hash = '#/welcome'; return; }
    if (o.auth === false && this.token && o.guestOnly) { location.hash = '#/home'; return; }
    if (o.perm && !this.can(o.perm)) { toast('You do not have permission for this screen', 'err'); location.hash = '#/home'; return; }
    const root = $('#app');
    if (o.auth === false) {
      root.innerHTML = '<div id="page"></div>';
    } else {
      root.innerHTML = `<header class="topbar">
          ${o.back ? `<button class="ib" onclick="history.length > 1 ? history.back() : (location.hash='#/home')">${ic('back')}</button>` : ''}
          <h1 id="title">${esc(o.title || this.shop?.name || 'QuickPOS')}</h1>
          <span class="net ${navigator.onLine ? '' : 'off'}" id="net" onclick="location.hash='#/sync'">${navigator.onLine ? 'Online' : 'Offline'}<b id="obadge"></b></span>
          <span id="tb-actions"></span>
        </header>
        <main id="page" class="page ${o.nav === false ? 'no-nav' : ''} ${o.cls || ''}"></main>
        ${o.nav === false ? '' : this.navHtml(path)}`;
      this.updateBadge();
    }
    window.scrollTo(0, 0);
    try {
      const r = await match.fn($('#page'), params);
      if (typeof r === 'function') this.cleanup = r;
    } catch (e) {
      console.error(e);
      $('#page').innerHTML = `<div class="empty">${esc(e.message || 'Something went wrong')}<br><br><button class="btn sm" onclick="App.go()">Retry</button></div>`;
    }
  },

  navHtml(path) {
    const a = (h, i, t, extra = '') => `<a href="#${h}" class="${path.startsWith(h) ? 'on' : ''} ${extra}">${extra ? `<span class="c">${ic(i)}</span>` : ic(i)}${extra ? '' : t}</a>`;
    return `<nav class="bnav">${a('/home', 'home', 'Home')}${a('/items', 'box', 'Items')}${this.can('billing') ? a('/pos', 'scan', 'Bill', 'fab') : ''}${a('/reports', 'chart', 'Reports')}${a('/more', 'menu', 'More')}</nav>`;
  },

  setTitle(t) { const el = $('#title'); if (el) el.textContent = t; },
  actions(html) { const el = $('#tb-actions'); if (el) el.innerHTML = html; return el; },

  async updateBadge() {
    const b = $('#obadge');
    if (!b) return;
    const n = (await Store.pending()).length;
    b.textContent = n ? ' · ' + n : '';
  },

  async init() {
    await DB.open();
    await Store.load();
    window.addEventListener('hashchange', () => this.go());
    const net = () => {
      const el = $('#net');
      if (el) { el.classList.toggle('off', !navigator.onLine); el.firstChild.textContent = navigator.onLine ? 'Online' : 'Offline'; }
      if (navigator.onLine) Store.flush();
    };
    window.addEventListener('online', net);
    window.addEventListener('offline', net);
    setInterval(() => Store.flush(), 60000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) Store.flush(); });
    if ('serviceWorker' in navigator) navigator.serviceWorker.register(BASE + 'sw.js').catch(() => {});
    await this.go();
    if (this.token) {
      if (!Store.items.size) Store.pull(true).catch(() => {}); else Store.flush();
      api('auth/me').then((r) => this.setSession(r)).catch(() => {});
    }
  },
};

document.addEventListener('DOMContentLoaded', () => App.init());
