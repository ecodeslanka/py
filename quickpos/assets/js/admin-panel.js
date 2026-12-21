/* Super admin panel (platform owner): shops, subscriptions, SMS, admins */
'use strict';

const App = {
  token: Local.get('admin_token', null),
  admin: Local.get('admin', null),
  shop: { currency: 'Rs.' },
  routes: [],
  logout(expired = false) {
    if (!expired) api('admin/logout').catch(() => {});
    this.token = null; this.admin = null; Local.del('admin_token'); Local.del('admin');
    if (expired) toast('Session expired. Please log in again.', 'err');
    location.hash = '#/login';
  },
  route(pattern, fn, opt = {}) {
    const keys = [];
    const re = new RegExp('^' + pattern.replace(/:(\w+)/g, (_, k) => { keys.push(k); return '([^/]+)'; }) + '$');
    this.routes.push({ re, keys, fn, opt });
  },
  async go() {
    const path = (location.hash || '#/').slice(1).split('?')[0] || '/';
    $$('.ov').forEach((o) => o.remove());
    let match = null; const params = {};
    for (const r of this.routes) { const m = path.match(r.re); if (m) { match = r; r.keys.forEach((k, i) => { params[k] = decodeURIComponent(m[i + 1]); }); break; } }
    if (!match) { location.hash = this.token ? '#/dash' : '#/login'; return; }
    if (match.opt.auth !== false && !this.token) { location.hash = '#/login'; return; }
    if (match.opt.auth !== false && this.admin?.must_change && path !== '/password') { location.hash = '#/password'; return; }
    const root = $('#app');
    if (match.opt.auth === false) root.innerHTML = '<div id="page"></div>';
    else {
      const nav = [['/dash', 'home', 'Dashboard'], ['/shops', 'store', 'Shops'], ['/sms', 'phone', 'SMS'], ['/admins', 'shield', 'Admins'], ['/activity', 'log', 'Activity']];
      root.innerHTML = `<header class="topbar"><h1>${ic('shield').replace('<svg', '<svg style="width:22px;height:22px;vertical-align:-4px;margin-right:6px"')}Super Admin</h1>
          <span class="badge-sa">PLATFORM</span><button class="ib" id="me" title="Account">${ic('user')}</button></header>
        ${this.admin?.must_change ? '' : `<nav class="anav">${nav.map(([h, i, t]) => `<a href="#${h}" class="${path.startsWith(h.replace(/s$/, '')) ? 'on' : ''}">${ic(i)}${t}</a>`).join('')}</nav>`}
        <main id="page" class="page"></main>`;
      $('#me').onclick = () => {
        const s = sheet(`<h2>${esc(this.admin?.name || '')}</h2><p class="muted">@${esc(this.admin?.username || '')}</p>
          <a class="btn ghost block" href="#/password" data-close>${ic('settings')} Change password</a>
          <button class="btn white block mt" id="lo">${ic('logout')} Log out</button>`);
        $('#lo', s.el).onclick = () => { s.close(); this.logout(); };
      };
    }
    window.scrollTo(0, 0);
    try { await match.fn($('#page'), params); }
    catch (e) {
      if (e.status === 428) { this.admin = { ...(this.admin || {}), must_change: true }; Local.set('admin', this.admin); location.hash = '#/password'; return; }
      $('#page').innerHTML = `<div class="empty">${esc(e.message)}<br><br><button class="btn sm" onclick="App.go()">Retry</button></div>`;
    }
  },
};

const shopState = (s) => (+s.is_verified === 0 ? 'unverified' : s.status === 'suspended' ? 'suspended' : s.expires_at && s.expires_at < today() ? 'expired' : 'active');
const stBadge = (s) => { const k = shopState(s); return `<span class="st ${k}">${k}</span>`; };
const sbox = (k, v, cls = '') => `<div class="stat"><div class="k">${k}</div><div class="v ${cls}">${v}</div></div>`;
const PLANS = ['trial', 'basic', 'standard', 'premium', 'lifetime'];

/* ---------- login & password ---------- */
App.route('/login', (el) => {
  if (App.token) { location.hash = '#/dash'; return; }
  el.innerHTML = `<div class="auth" style="max-width:440px;margin:0 auto"><div class="logo">${ic('shield')}</div>
    <h2>Super Admin</h2><p class="lead">Platform owner panel</p>
    <form class="card" id="lf"><div class="f"><label>Username</label><input class="in" id="u" autocomplete="username" required></div>
      <div class="f"><label>Password</label><input class="in" id="p" type="password" autocomplete="current-password" required></div>
      <button class="btn block" id="lb">Log in</button></form>
    <p class="center small muted">Shop users log in at the <a href="./">main app</a>.</p></div>`;
  $('#u').focus();
  $('#lf').onsubmit = async (e) => {
    e.preventDefault();
    $('#lb').disabled = true;
    try {
      const r = await api('admin/login', { username: $('#u').value.trim(), password: $('#p').value });
      App.token = r.token; App.admin = r.admin; Local.set('admin_token', r.token); Local.set('admin', r.admin);
      location.hash = r.admin.must_change ? '#/password' : '#/dash';
    } catch (er) { toast(er.message, 'err'); } finally { $('#lb').disabled = false; }
  };
}, { auth: false });

App.route('/password', (el) => {
  const forced = App.admin?.must_change;
  el.innerHTML = `<div style="max-width:480px;margin:0 auto">
    ${forced ? `<div class="warnbox"><b>Change the default password.</b><br>You are using the default login. Set your own password (min 8 characters) before using the panel.</div>` : ''}
    <div class="card"><h3>Change password</h3>
      <div class="f"><label>Current password</label><input class="in" id="c" type="password"></div>
      <div class="f"><label>New password</label><input class="in" id="n" type="password" autocomplete="new-password"></div>
      <div class="f"><label>Re-enter new password</label><input class="in" id="r" type="password" autocomplete="new-password"></div>
      <button class="btn block" id="ok">${ic('check')} Save password</button></div></div>`;
  $('#ok').onclick = async () => {
    try {
      const r = await api('admin/change-password', { current_password: $('#c').value, password: $('#n').value, password_confirm: $('#r').value });
      App.admin = r.admin; Local.set('admin', r.admin);
      toast('Password changed', 'ok'); location.hash = '#/dash';
    } catch (e) { toast(e.message, 'err'); }
  };
});

/* ---------- dashboard ---------- */
App.route('/dash', async (el) => {
  el.innerHTML = loader();
  const d = await api('admin/dashboard');
  const s = d.shops;
  const max = Math.max(1, ...d.signups.map((x) => x.n));
  el.innerHTML = `<div class="hero"><div class="k">Platform sales this month (all shops)</div><div class="v">${money(d.sales_month.total)}</div>
      <div class="row"><div>Bills<b>${d.sales_month.bills}</b></div><div>Today<b>${fmt(d.sales_today.total)}</b></div><div>Shops selling today<b>${s.active_today}</b></div></div></div>
    <div class="agrid">
      <a href="#/shops">${sbox('Total shops', s.total)}</a><a href="#/shops?f=active">${sbox('Active', s.active, 'green')}</a>
      <a href="#/shops?f=unverified">${sbox('Not verified', s.total - s.verified, 'muted')}</a><a href="#/shops?f=suspended">${sbox('Suspended', s.suspended, s.suspended ? 'red' : '')}</a>
      <a href="#/shops?f=expiring">${sbox('Expiring in 7 days', s.expiring, s.expiring ? 'red' : '')}</a><a href="#/shops?f=expired">${sbox('Expired', s.expired)}</a>
      ${sbox('New this month', s.new_month)}${sbox('Active users', d.users)}${sbox('Items (all shops)', d.items)}
      <a href="#/sms">${sbox('SMS sent (month)', d.sms.sent_month + (d.sms.failed_month ? ` <small class="red">${d.sms.failed_month} failed</small>` : ''))}</a></div>
    ${d.sms.mode === 'off' ? `<div class="warnbox">SMS is <b>off</b> (development mode). Set your Dialog eSMS login in <code>config.local.php</code> so shops receive their OTP.</div>` : ''}
    <div class="cols"><div class="card"><h3>New shops – last 14 days</h3><div class="bars">${d.signups.map((x) => `<div><span>${x.n || ''}</span><i style="height:${Math.max(3, x.n / max * 85)}%"></i>${x.date.slice(8)}</div>`).join('')}</div></div>
      <div class="card"><h3>Latest shops</h3><table class="t">${d.recent.map((r) => `<tr class="click" onclick="location.hash='#/shop/${r.id}'"><td><b>${esc(r.name)}</b><div class="small muted">0${esc(r.mobile)}</div></td><td class="n">${stBadge(r)}</td></tr>`).join('') || '<tr><td class="muted">No shops yet</td></tr>'}</table></div></div>`;
});

/* ---------- shops ---------- */
App.route('/shops', (el) => {
  let filter = new URLSearchParams(location.hash.split('?')[1] || '').get('f') || '';
  const F = [['', 'All'], ['active', 'Active'], ['unverified', 'Not verified'], ['suspended', 'Suspended'], ['expiring', 'Expiring'], ['expired', 'Expired']];
  el.innerHTML = `<input class="in" id="q" placeholder="Search shop name, mobile or address">
    <div class="chips mt">${F.map(([k, n]) => `<button class="chip" data-f="${k}">${n}</button>`).join('')}</div>
    <div class="card scroll-x" id="out">${loader()}</div>`;
  const load = async () => {
    $$('[data-f]').forEach((c) => c.classList.toggle('on', c.dataset.f === filter));
    const d = await api('admin/shops', { search: $('#q').value.trim(), filter });
    $('#out').innerHTML = `<table class="t"><tr><th>Shop</th><th>Status</th><th>Plan / expiry</th><th class="n">Users</th><th class="n">Items</th><th class="n">Month sales</th><th>Last sale</th><th>Joined</th></tr>
      ${d.shops.map((s) => `<tr class="click" data-id="${s.id}"><td><b>${esc(s.name)}</b><div class="small muted">0${esc(s.mobile)} · ${esc(s.address)}</div></td><td>${stBadge(s)}</td>
        <td>${esc(s.plan)}<div class="small ${s.expires_at && s.expires_at < today() ? 'red' : 'muted'}">${s.expires_at ? 'till ' + esc(s.expires_at) : 'no expiry'}</div></td>
        <td class="n">${s.users}</td><td class="n">${s.items}</td><td class="n">${fmt(s.month_sales)}</td><td class="small">${dt(s.last_sale) || '–'}</td><td class="small">${esc(String(s.created_at).slice(0, 10))}</td></tr>`).join('')}</table>
      ${d.shops.length ? '' : '<div class="empty">No shops found</div>'}`;
    $$('tr[data-id]').forEach((tr) => tr.onclick = () => { location.hash = '#/shop/' + tr.dataset.id; });
  };
  $('#q').oninput = debounce(load, 300);
  $$('[data-f]').forEach((c) => c.onclick = () => { filter = c.dataset.f; load(); });
  load();
});

App.route('/shop/:id', async (el, { id }) => {
  el.innerHTML = loader();
  const s = (await api('admin/shop', { id })).shop;
  const st = s.stats;
  el.innerHTML = `<a href="#/shops" class="small">${ic('back').replace('<svg', '<svg style="width:16px;height:16px;vertical-align:-3px"')} All shops</a>
    <div class="hero mt"><div class="k">${stBadge(s)} &nbsp;Plan: ${esc(s.plan)} ${s.expires_at ? '· expires ' + esc(s.expires_at) : '· no expiry'}</div>
      <div class="v" style="font-size:26px">${esc(s.name)}</div><div class="k">0${esc(s.mobile)} · ${esc(s.address)} · joined ${esc(String(s.created_at).slice(0, 10))}</div></div>
    <div class="agrid">${sbox('Sales today', fmt(st.sales_today))}${sbox('Sales this month', fmt(st.sales_month))}${sbox('All time sales', fmt(st.sales_all))}
      ${sbox('Bills', st.bills_total)}${sbox('Items', st.items)}${sbox('Customers', st.customers)}${sbox('GRNs', st.grns)}${sbox('Last sale', `<span style="font-size:14px">${dt(st.last_sale) || '–'}</span>`)}</div>
    <div class="cols">
      <div class="card"><h3>Subscription & status</h3>
        <div class="inrow"><div class="f"><label>Status</label><select class="in" id="s-status"><option value="active">Active</option><option value="suspended" ${s.status === 'suspended' ? 'selected' : ''}>Suspended (blocks login)</option></select></div>
          <div class="f"><label>Plan</label><select class="in" id="s-plan">${[...new Set([...PLANS, s.plan])].map((p) => `<option ${p === s.plan ? 'selected' : ''}>${esc(p)}</option>`).join('')}</select></div></div>
        <div class="f"><label>Expiry date (blank = never)</label><div class="inrow"><input class="in" type="date" id="s-exp" value="${esc(s.expires_at || '')}">
          <button class="btn ghost sm" data-add="30" style="flex:0 0 auto">+1 month</button><button class="btn ghost sm" data-add="365" style="flex:0 0 auto">+1 year</button></div></div>
        <label class="switch"><span>Mobile verified</span><input type="checkbox" id="s-ver" ${+s.is_verified ? 'checked' : ''}></label>
        <div class="f"><label>Admin note (private)</label><input class="in" id="s-note" value="${esc(s.admin_note || '')}" placeholder="e.g. paid by bank 2026-12-01"></div>
        <button class="btn block" id="s-save">${ic('check')} Save</button></div>
      <div><div class="card"><h3>Users</h3><table class="t">${s.users.map((u) => `<tr><td><b>${esc(u.name)}</b> ${u.role === 'owner' ? '<span class="tag">owner</span>' : ''} ${+u.active ? '' : '<span class="tag out">disabled</span>'}
          <div class="small muted">0${esc(u.mobile)}</div></td><td class="n small muted">seen ${dt(u.last_seen) || 'never'}</td></tr>`).join('')}</table>
          <button class="btn ghost block mt" id="s-reset">${ic('shield')} Reset owner password</button></div>
        <div class="card"><h3>Danger zone</h3><p class="small muted">Deletes the shop and ALL its items, bills, customers and users permanently.</p>
          <button class="btn red block" id="s-del">${ic('trash')} Delete shop</button></div></div></div>
    <div class="card"><h3>Admin history</h3><table class="t">${s.log.map((l) => `<tr><td class="small">${dt(l.created_at)}</td><td><b>${esc(l.action)}</b><div class="small muted">${esc(l.details)}</div></td><td class="n small">${esc(l.username || '')}</td></tr>`).join('') || '<tr><td class="muted">No admin changes</td></tr>'}</table></div>`;
  $$('[data-add]').forEach((b) => b.onclick = () => {
    const base = $('#s-exp').value && $('#s-exp').value > today() ? $('#s-exp').value : today();
    const x = new Date(base + 'T00:00:00');
    if (+b.dataset.add === 365) x.setFullYear(x.getFullYear() + 1); else x.setMonth(x.getMonth() + 1);
    $('#s-exp').value = new Date(x - x.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  });
  $('#s-save').onclick = async () => {
    if ($('#s-status').value === 'suspended' && s.status !== 'suspended' && !(await confirmBox('Suspend this shop?', 'All users are logged out and cannot use the app until you activate it again.', 'Suspend', true))) return;
    try {
      await api('admin/shop-update', { id, status: $('#s-status').value, plan: $('#s-plan').value, expires_at: $('#s-exp').value, is_verified: $('#s-ver').checked ? 1 : 0, admin_note: $('#s-note').value });
      toast('Shop updated', 'ok'); App.go();
    } catch (e) { toast(e.message, 'err'); }
  };
  $('#s-reset').onclick = () => {
    const pw = Math.random().toString(36).slice(2, 10);
    const sh = sheet(`<h2>Reset owner password</h2><p class="muted">${esc(s.name)} · 0${esc(s.mobile)}</p>
      <div class="f"><label>New password</label><input class="in" id="rp" value="${pw}"></div>
      <label class="switch"><span>Send the new password to the owner by SMS</span><input type="checkbox" id="rs" checked></label>
      <button class="btn block" id="rok">Reset password</button>`);
    $('#rok', sh.el).onclick = async () => {
      try {
        const r = await api('admin/reset-owner-password', { id, password: $('#rp', sh.el).value, send_sms: $('#rs', sh.el).checked ? 1 : 0 });
        sh.close(); toast(r.sms_sent ? 'Password reset and sent by SMS' : 'Password reset (tell the owner the new password)', 'ok');
      } catch (e) { toast(e.message, 'err'); }
    };
  };
  $('#s-del').onclick = async () => {
    const name = await promptBox('Delete shop permanently', { label: `Type the shop name "${s.name}" to confirm`, okText: 'Delete forever' });
    if (name === null) return;
    try { await api('admin/shop-delete', { id, confirm_name: name }); toast('Shop deleted', 'ok'); location.hash = '#/shops'; } catch (e) { toast(e.message, 'err'); }
  };
});

/* ---------- SMS ---------- */
App.route('/sms', async (el) => {
  el.innerHTML = loader();
  const d = await api('admin/sms-log');
  el.innerHTML = `<div class="cols"><div class="card"><h3>Dialog eSMS</h3>
      <p>Mode: <b>${esc(d.mode)}</b>${d.mask ? ' · Mask: <b>' + esc(d.mask) + '</b>' : ''}</p>
      <p class="small muted">Change SMS settings in <code>config.local.php</code> (mode api = username/password, url = esmsqk key, off = no SMS).</p></div>
    <div class="card"><h3>Send test SMS</h3><div class="f"><input class="in" id="tm" type="tel" placeholder="07X XXX XXXX"></div>
      <div class="f"><input class="in" id="tt" placeholder="Message (optional)"></div><button class="btn block" id="ts">${ic('phone')} Send test</button><div id="tr" class="mono mt"></div></div></div>
    <div class="card scroll-x"><h3>SMS log (last 200)</h3><table class="t"><tr><th>Time</th><th>Mobile</th><th>Message</th><th>Status</th><th>Gateway reply</th></tr>
      ${d.rows.map((r) => `<tr><td class="small">${dt(r.created_at)}</td><td>0${esc(r.mobile)}</td><td class="small">${esc(r.message)}</td>
        <td><span class="st ${r.status === 'success' ? 'active' : r.status === 'failed' ? 'suspended' : 'expired'}">${esc(r.status)}</span></td><td class="mono">${esc(r.response || '')}</td></tr>`).join('')}</table>
      ${d.rows.length ? '' : '<div class="empty">No SMS sent yet</div>'}</div>`;
  $('#ts').onclick = async () => {
    try {
      const r = await api('admin/sms-test', { mobile: $('#tm').value, message: $('#tt').value });
      $('#tr').textContent = (r.sent ? '✔ Sent. ' : '✖ ' + r.status + '. ') + (r.response || '');
      toast(r.sent ? 'SMS sent' : 'SMS not sent', r.sent ? 'ok' : 'err');
    } catch (e) { toast(e.message, 'err'); }
  };
});

/* ---------- admins ---------- */
App.route('/admins', async (el) => {
  el.innerHTML = loader();
  const d = await api('admin/admins');
  el.innerHTML = `<button class="btn" id="add">${ic('plus')} Add admin</button>
    <div class="card mt scroll-x"><table class="t"><tr><th>Name</th><th>Username</th><th>Status</th><th>Last login</th></tr>
      ${d.admins.map((a, i) => `<tr class="click" data-i="${i}"><td><b>${esc(a.name)}</b></td><td>${esc(a.username)}</td>
        <td>${+a.active ? '<span class="st active">active</span>' : '<span class="st suspended">disabled</span>'} ${+a.must_change ? '<span class="st unverified">must change pw</span>' : ''}</td>
        <td class="small">${dt(a.last_login) || 'never'}</td></tr>`).join('')}</table></div>`;
  const form = (a = { active: 1 }) => {
    const s = sheet(`<h2>${a.id ? 'Edit admin' : 'New admin'}</h2>
      <div class="f"><label>Name</label><input class="in" id="an" value="${esc(a.name || '')}"></div>
      <div class="f"><label>Username</label><input class="in" id="au" value="${esc(a.username || '')}" autocapitalize="off"></div>
      <div class="f"><label>${a.id ? 'New password (blank = keep)' : 'Password'} – min 8, must be changed at first login</label><input class="in" id="ap" type="text" autocomplete="off"></div>
      ${a.id ? `<label class="switch"><span>Active</span><input type="checkbox" id="aa" ${+a.active ? 'checked' : ''}></label>` : ''}
      <button class="btn block" id="aok">Save</button>`);
    $('#aok', s.el).onclick = async () => {
      try {
        await api('admin/admin-save', { id: a.id || 0, name: $('#an', s.el).value, username: $('#au', s.el).value, password: $('#ap', s.el).value, active: $('#aa', s.el) ? ($('#aa', s.el).checked ? 1 : 0) : 1 });
        s.close(); toast('Saved', 'ok'); App.go();
      } catch (e) { toast(e.message, 'err'); }
    };
  };
  $('#add').onclick = () => form();
  $$('tr[data-i]').forEach((tr) => tr.onclick = () => form(d.admins[+tr.dataset.i]));
});

App.route('/activity', async (el) => {
  el.innerHTML = loader();
  const d = await api('admin/activity');
  el.innerHTML = `<div class="card scroll-x"><h3>Admin activity</h3><table class="t"><tr><th>Time</th><th>Admin</th><th>Action</th><th>Shop</th><th>Details</th><th>IP</th></tr>
    ${d.rows.map((r) => `<tr><td class="small">${dt(r.created_at)}</td><td>${esc(r.username || '–')}</td><td><b class="${r.action === 'login_failed' ? 'red' : ''}">${esc(r.action)}</b></td>
      <td>${r.shop_id ? `<a href="#/shop/${r.shop_id}">${esc(r.shop_name || '#' + r.shop_id)}</a>` : ''}</td><td class="small">${esc(r.details)}</td><td class="small muted">${esc(r.ip)}</td></tr>`).join('')}</table></div>`;
});

window.addEventListener('hashchange', () => App.go());
document.addEventListener('DOMContentLoaded', () => App.go());
