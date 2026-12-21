/* More menu, customers, expenses, shop settings, printer settings, users & permissions, sync */
'use strict';

App.route('/more', (el) => {
  const u = App.user || {};
  const m = [
    ['customers', '#/customers', 'users', 'Customers', 'Credit balances & payments', 'c-pink'],
    ['expenses', '#/expenses', 'wallet', 'Expenses', 'Record shop expenses', 'c-red'],
    ['grn', '#/grn', 'truck', 'GRN / Suppliers', 'Receive stock', 'c-green'],
    ['price_change', '#/price', 'tag', 'Scan & change price', 'Quick price update', 'c-amber'],
    [null, '#/stock-check', 'layers', 'Scan & stock check', 'Adjust, damage, return', 'c-blue'],
    [null, '#/printer', 'printer', 'Printer settings', 'Bluetooth 58mm / 80mm', ''],
    ['settings', '#/settings', 'store', 'Shop settings', 'Name, address, receipt', 'c-teal'],
    ['users', '#/users', 'shield', 'Users & permissions', 'Staff accounts', ''],
    [null, '#/sync', 'sync', 'Sync & offline data', 'Pending bills, refresh items', 'c-amber'],
    [null, '#/profile', 'user', 'My account', 'Change password', ''],
  ].filter(([p]) => !p || App.can(p));
  el.innerHTML = `<div class="card row"><div class="av" style="width:52px;height:52px;font-size:20px">${esc((u.name || '?')[0])}</div>
      <div class="grow"><b>${esc(u.name || '')}</b><div class="small muted">${esc(App.shop?.name || '')} · ${u.role === 'owner' ? 'Owner' : 'Staff'}</div></div></div>
    <div class="list">${m.map(([, h, i, t, s, c]) => `<a class="li" href="${h}"><div class="av ${c}">${ic(i)}</div><div class="grow"><div class="t">${t}</div><div class="s">${s}</div></div>${ic('right')}</a>`).join('')}</div>
    <button class="btn white block" id="lo">${ic('logout')} Log out</button>
    <p class="center small muted mt">QuickPOS Cloud · v1.0</p>`;
  $('#lo').onclick = () => App.logout();
}, { title: 'More' });

/* ---------------- customers ---------------- */
App.route('/customers', (el) => {
  let filter = hashQuery().get('f') || '';
  el.innerHTML = `<div class="inrow"><input class="in" id="cq" placeholder="Search customers"><button class="btn" id="cadd" style="flex:0 0 auto">${ic('plus')}</button></div>
    <div class="chips mt"><button class="chip" data-f="">All</button><button class="chip" data-f="credit">With credit due</button></div><div class="list" id="cl">${loader()}</div>`;
  const load = async () => {
    $$('.chip', el).forEach((c) => c.classList.toggle('on', c.dataset.f === filter));
    let list;
    try { list = (await api('customers/list', { search: $('#cq').value.trim(), filter })).customers; }
    catch (e) { list = [...Store.customers.values()]; }
    $('#cl').innerHTML = list.map((c) => `<a class="li" href="#/customer/${c.id}"><div class="av c-pink">${esc((c.name[0] || '?').toUpperCase())}</div>
      <div class="grow"><div class="t">${esc(c.name)}</div><div class="s">${esc(c.mobile || '')}</div></div>
      ${num(c.credit_balance) > 0 ? `<div class="r red">${fmt(c.credit_balance)}</div>` : ''}</a>`).join('') || '<div class="empty">No customers</div>';
  };
  $('#cq').oninput = debounce(load, 300);
  $$('.chip', el).forEach((c) => c.onclick = () => { filter = c.dataset.f; load(); });
  $('#cadd').onclick = async () => { if (await customerForm({})) load(); };
  load();
}, { title: 'Customers', perm: 'customers', back: true });

App.route('/customer/:id', async (el, { id }) => {
  el.innerHTML = loader();
  const c = (await api('customers/get', { id })).customer;
  App.setTitle(c.name);
  el.innerHTML = `<div class="hero" style="${num(c.credit_balance) > 0 ? 'background:linear-gradient(135deg,#ef4444,#f97316)' : ''}"><div class="k">${esc(c.mobile || '')} ${esc(c.address || '')}</div>
      <div class="k mt">Credit balance (owes you)</div><div class="v">${money(c.credit_balance)}</div></div>
    <div class="inrow"><button class="btn ghost" id="c-edit">${ic('edit')} Edit</button><button class="btn green" id="c-pay">${ic('money')} Receive payment</button></div>
    ${c.mobile ? `<a class="btn white block mt" href="tel:${esc(c.mobile)}">${ic('phone')} Call</a>` : ''}
    <div class="sec">Bills</div><div class="list">${c.sales.map((s) => `<a class="li" href="#/sale/${s.id}"><div class="grow"><div class="t">${esc(s.invoice_no)} ${s.status === 'void' ? '<span class="tag out">VOID</span>' : ''}</div><div class="s">${dt(s.sold_at)}</div></div>
      <div class="r">${fmt(s.total)}${+s.credit_amount ? `<div class="small red">credit ${fmt(s.credit_amount)}</div>` : ''}</div></a>`).join('') || '<div class="empty">No bills</div>'}</div>
    <div class="sec">Payments received</div><div class="list">${c.payments.map((p) => `<div class="li"><div class="grow"><div class="t">${esc(p.method.toUpperCase())}</div><div class="s">${dt(p.created_at)} ${esc(p.note)}</div></div><div class="r green">${fmt(p.amount)}</div></div>`).join('') || '<div class="empty">No payments</div>'}</div>`;
  $('#c-pay').onclick = () => {
    const s = sheet(`<h2>Receive payment</h2><p class="muted">${esc(c.name)} owes ${money(c.credit_balance)}</p>
      <div class="f"><label>Amount</label><input class="in" id="cp-amt" type="number" inputmode="decimal" value="${num(c.credit_balance) > 0 ? c.credit_balance : ''}" autofocus></div>
      <div class="f"><label>Method</label><select class="in" id="cp-m"><option value="cash">Cash</option><option value="card">Card</option><option value="bank">Bank</option><option value="qr">QR</option><option value="cheque">Cheque</option></select></div>
      <div class="f"><label>Note</label><input class="in" id="cp-note"></div><button class="btn green block" id="cp-ok">Save payment</button>`);
    $('#cp-ok', s.el).onclick = async () => {
      try { await api('customers/pay', { id, amount: $('#cp-amt', s.el).value, method: $('#cp-m', s.el).value, note: $('#cp-note', s.el).value }); s.close(); toast('Payment saved', 'ok'); Store.pull(false).catch(() => {}); App.go(); }
      catch (e) { toast(e.message, 'err'); }
    };
  };
  $('#c-edit').onclick = () => {
    const s = sheet(`<h2>Edit customer</h2><div class="f"><label>Name</label><input class="in" id="ce-n" value="${esc(c.name)}"></div>
      <div class="f"><label>Mobile</label><input class="in" id="ce-m" value="${esc(c.mobile)}" type="tel"></div><div class="f"><label>Address</label><input class="in" id="ce-a" value="${esc(c.address)}"></div>
      <button class="btn block" id="ce-ok">Save</button>`);
    $('#ce-ok', s.el).onclick = async () => {
      try { await api('customers/save', { id, name: $('#ce-n', s.el).value, mobile: $('#ce-m', s.el).value, address: $('#ce-a', s.el).value }); s.close(); App.go(); } catch (e) { toast(e.message, 'err'); }
    };
  };
}, { title: 'Customer', perm: 'customers', back: true });

/* ---------------- expenses ---------------- */
App.route('/expenses', (el) => {
  let range = [today(), today()];
  let cats = [];
  el.innerHTML = `<button class="btn block" id="e-add">${ic('plus')} Add expense</button><div id="rp" class="mt"></div><div id="out"></div>`;
  const form = (e = {}) => {
    const s = sheet(`<h2>${e.id ? 'Edit' : 'New'} expense</h2>
      <div class="f"><label>Category</label><div class="chips">${cats.map((c) => `<button class="chip ${c === (e.category || cats[0]) ? 'on' : ''}" data-c="${esc(c)}">${esc(c)}</button>`).join('')}</div>
        <input class="in" id="x-cat" value="${esc(e.category || cats[0] || 'Other')}"></div>
      <div class="inrow"><div class="f"><label>Amount</label><input class="in" id="x-amt" type="number" inputmode="decimal" value="${e.amount || ''}" autofocus></div>
        <div class="f"><label>Date</label><input class="in" id="x-date" type="date" value="${e.expense_date || today()}"></div></div>
      <div class="f"><label>Paid by</label><select class="in" id="x-m">${['cash', 'card', 'bank', 'cheque'].map((m) => `<option ${e.method === m ? 'selected' : ''}>${m}</option>`).join('')}</select></div>
      <div class="f"><label>Description</label><input class="in" id="x-desc" value="${esc(e.description || '')}"></div>
      <div class="inrow">${e.id ? `<button class="btn red" id="x-del">${ic('trash')}</button>` : ''}<button class="btn" id="x-ok">Save expense</button></div>`);
    $$('[data-c]', s.el).forEach((c) => c.onclick = () => { $('#x-cat', s.el).value = c.dataset.c; $$('[data-c]', s.el).forEach((x) => x.classList.toggle('on', x === c)); });
    $('#x-ok', s.el).onclick = async () => {
      try { await api('expenses/save', { id: e.id || 0, category: $('#x-cat', s.el).value, amount: $('#x-amt', s.el).value, expense_date: $('#x-date', s.el).value, method: $('#x-m', s.el).value, description: $('#x-desc', s.el).value }); s.close(); toast('Saved', 'ok'); load(); }
      catch (er) { toast(er.message, 'err'); }
    };
    if ($('#x-del', s.el)) $('#x-del', s.el).onclick = async () => { if (await confirmBox('Delete expense?', '', 'Delete', true)) { await api('expenses/delete', { id: e.id }); s.close(); load(); } };
  };
  let rows = [];
  const load = async () => {
    $('#out').innerHTML = loader();
    try {
      const d = await api('expenses/list', { from: range[0], to: range[1] });
      rows = d.expenses;
      $('#out').innerHTML = `<div class="hero" style="background:linear-gradient(135deg,#ef4444,#f97316)"><div class="k">Total expenses</div><div class="v">${money(d.total)}</div></div>
        ${d.by_category.length ? `<div class="card"><table class="t">${d.by_category.map((c) => `<tr><td>${esc(c.category)}</td><td class="n">${fmt(c.total)}</td></tr>`).join('')}</table></div>` : ''}
        <div class="list">${rows.map((x, i) => `<div class="li" data-i="${i}"><div class="av c-red">${ic('wallet')}</div><div class="grow"><div class="t">${esc(x.category)}</div>
          <div class="s">${esc(x.expense_date)} · ${esc(x.description || '')} · ${esc(x.method)}</div></div><div class="r">${fmt(x.amount)}</div></div>`).join('') || '<div class="empty">No expenses</div>'}</div>`;
      $$('#out .li[data-i]').forEach((li) => li.onclick = () => form(rows[+li.dataset.i]));
    } catch (e) { $('#out').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
  };
  api('expenses/categories').then((r) => { cats = r.categories; }).catch(() => { cats = ['Other']; });
  $('#e-add').onclick = () => form({});
  rangePicker($('#rp'), (f, t) => { range = [f, t]; load(); });
}, { title: 'Expenses', perm: 'expenses', back: true });

/* ---------------- shop settings ---------------- */
App.route('/settings', async (el) => {
  el.innerHTML = loader();
  const s = (await api('settings/get')).shop;
  const f = (k, label, type = 'text', extra = '') => `<div class="f"><label>${label}</label><input class="in" id="s-${k}" type="${type}" value="${esc(s[k] ?? '')}" ${extra}></div>`;
  const sw = (k, label) => `<label class="switch"><span>${label}</span><input type="checkbox" id="s-${k}" ${+s[k] ? 'checked' : ''}></label>`;
  el.innerHTML = `<div class="card"><h3>Shop details</h3>${f('name', 'Shop name')}
      <div class="f"><label>Address</label><textarea class="in" id="s-address" rows="2">${esc(s.address)}</textarea></div>
      <div class="f"><label>Registered mobile</label><input class="in" value="0${esc(s.mobile)}" disabled></div>${f('email', 'Email', 'email')}</div>
    <div class="card"><h3>Receipt</h3>${f('receipt_header', 'Receipt header (address / phone line)')}${f('receipt_footer', 'Receipt footer')}
      <div class="inrow">${f('currency', 'Currency')}${f('invoice_prefix', 'Bill no prefix')}</div>
      <div class="f"><label>Default paper size</label><div class="chips"><button class="chip ${+s.printer_width === 58 ? 'on' : ''}" data-w="58">58 mm</button><button class="chip ${+s.printer_width === 80 ? 'on' : ''}" data-w="80">80 mm</button></div></div>
      ${sw('print_sinhala', 'Print Sinhala item names on receipt')}</div>
    <div class="card"><h3>Stock</h3>${sw('allow_negative_stock', 'Allow billing when stock is zero (negative stock)')}</div>
    <button class="btn block" id="s-save">${ic('check')} Save settings</button>`;
  let width = +s.printer_width;
  $$('[data-w]').forEach((c) => c.onclick = () => { width = +c.dataset.w; $$('[data-w]').forEach((x) => x.classList.toggle('on', x === c)); });
  $('#s-save').onclick = async () => {
    const d = { printer_width: width };
    ['name', 'address', 'email', 'receipt_header', 'receipt_footer', 'currency', 'invoice_prefix'].forEach((k) => { d[k] = $('#s-' + k).value; });
    ['print_sinhala', 'allow_negative_stock'].forEach((k) => { d[k] = $('#s-' + k).checked ? 1 : 0; });
    try { const r = await api('settings/save', d); App.shop = r.shop; Local.set('shop', r.shop); toast('Settings saved', 'ok'); } catch (e) { toast(e.message, 'err'); }
  };
}, { title: 'Shop settings', perm: 'settings', back: true });

/* ---------------- printer ---------------- */
App.route('/printer', (el) => {
  const st = Printer.settings();
  const modes = [['ble', 'bt', 'Bluetooth (direct)', 'Chrome on Android · BLE thermal printers'], ['rawbt', 'printer', 'RawBT app', 'Classic Bluetooth / USB printers via the free RawBT app'], ['system', 'receipt', 'System print', 'Android print / PDF / Wi-Fi printers']];
  el.innerHTML = `<div class="card"><h3>Connection</h3><div class="list mb0" style="box-shadow:none">${modes.map(([k, i, t, s]) => `<div class="li" data-m="${k}"><div class="av ${st.mode === k ? '' : 'c-blue'}">${ic(i)}</div>
      <div class="grow"><div class="t">${t}</div><div class="s" style="white-space:normal">${s}</div></div>${st.mode === k ? ic('check', 'green') : ''}</div>`).join('')}</div></div>
    <div class="card" id="bt-card" ${st.mode === 'ble' ? '' : 'hidden'}><h3>Bluetooth printer</h3><p class="small muted" id="bt-name">Saved: ${esc(Local.get('bt_name', '') || 'none')}</p>
      <button class="btn ghost block" id="bt-pair">${ic('bt')} Search & connect printer</button></div>
    <div class="card"><h3>Paper size</h3><div class="chips"><button class="chip ${+st.width === 58 ? 'on' : ''}" data-w="58">58 mm (2 inch)</button><button class="chip ${+st.width === 80 ? 'on' : ''}" data-w="80">80 mm (3 inch)</button></div>
      <label class="switch"><span>Sinhala item names</span><input type="checkbox" id="p-si" ${st.sinhala ? 'checked' : ''}></label>
      <label class="switch"><span>Auto print after each bill</span><input type="checkbox" id="p-auto" ${st.auto ? 'checked' : ''}></label>
      <label class="switch"><span>Cut paper (printers with cutter)</span><input type="checkbox" id="p-cut" ${st.cut ? 'checked' : ''}></label>
      <div class="inrow"><div class="f"><label>Copies</label><input class="in" id="p-copies" type="number" min="1" max="3" value="${st.copies}"></div>
        <div class="f"><label>Feed lines</label><input class="in" id="p-feed" type="number" min="0" max="10" value="${st.feed}"></div></div>
      <div class="inrow"><div class="f"><label>BLE chunk (bytes)</label><input class="in" id="p-chunk" type="number" value="${st.chunk}"></div>
        <div class="f"><label>Delay (ms)</label><input class="in" id="p-delay" type="number" value="${st.delay}"></div></div>
      <p class="small muted">If prints come out broken, use chunk 100 and delay 20.</p></div>
    <div class="inrow"><button class="btn ghost" id="p-prev">${ic('receipt')} Preview</button><button class="btn" id="p-test">${ic('printer')} Test print</button></div>
    <p class="small muted mt">Tip: The receipt is printed as an image, so Sinhala names print correctly on any ESC/POS thermal printer.</p>`;
  const save = () => Printer.save({ sinhala: $('#p-si').checked, auto: $('#p-auto').checked, cut: $('#p-cut').checked, copies: +$('#p-copies').value || 1,
    feed: +$('#p-feed').value || 0, chunk: +$('#p-chunk').value || 180, delay: +$('#p-delay').value || 0 });
  $$('[data-m]').forEach((li) => li.onclick = () => { Printer.save({ mode: li.dataset.m }); App.go(); });
  $$('[data-w]').forEach((c) => c.onclick = () => { Printer.save({ width: +c.dataset.w }); $$('[data-w]').forEach((x) => x.classList.toggle('on', x === c)); });
  $$('input', el).forEach((i) => i.onchange = save);
  $('#bt-pair').onclick = async () => {
    try { await Printer.connect(true); $('#bt-name').textContent = 'Connected: ' + (Local.get('bt_name', '') || 'printer'); toast('Printer connected', 'ok'); }
    catch (e) { if (e.name !== 'NotFoundError') toast(e.message, 'err'); }
  };
  $('#p-test').onclick = () => { save(); Printer.print(Printer.testBill()); };
  $('#p-prev').onclick = () => { save(); previewReceipt(Printer.testBill()); };
}, { title: 'Printer', back: true });

/* ---------------- users & permissions ---------------- */
App.route('/users', async (el) => {
  el.innerHTML = loader();
  const d = await api('users/list');
  const P = d.all_permissions;
  el.innerHTML = `<button class="btn block" id="u-add">${ic('plus')} Add user</button><div class="list mt">${d.users.map((u, i) => `<div class="li" data-i="${i}">
      <div class="av ${u.role === 'owner' ? '' : 'c-blue'}">${esc((u.name[0] || '?').toUpperCase())}</div><div class="grow"><div class="t">${esc(u.name)} ${+u.active ? '' : '<span class="tag out">disabled</span>'}</div>
      <div class="s">0${esc(u.mobile)} · ${u.role === 'owner' ? 'Owner – all permissions' : u.permissions.length + ' permissions'}</div></div>${ic('right')}</div>`).join('')}</div>`;
  const PRESETS = { Cashier: ['billing'], Supervisor: ['billing', 'discount', 'void_sale', 'customers', 'reports', 'stock_adjust'], 'Store keeper': ['items', 'grn', 'price_change', 'stock_adjust', 'reports'], Manager: Object.keys(P).filter((k) => k !== 'users') };
  const form = (u = { permissions: ['billing'], active: 1 }) => {
    const owner = u.role === 'owner';
    const s = sheet(`<h2>${u.id ? 'Edit user' : 'New user'}</h2>
      <div class="f"><label>Name</label><input class="in" id="u-name" value="${esc(u.name || '')}"></div>
      <div class="f"><label>Mobile (login)</label><input class="in" id="u-mobile" type="tel" value="${u.mobile ? '0' + esc(u.mobile) : ''}" ${owner ? 'disabled' : ''}></div>
      <div class="f"><label>${u.id ? 'New password (leave blank to keep)' : 'Password'}</label><input class="in" id="u-pw" type="text" autocomplete="off"></div>
      ${owner ? '<p class="muted small">Owner has all permissions.</p>' : `
      <div class="f"><label>Quick role</label><div class="chips">${Object.keys(PRESETS).map((k) => `<button class="chip" data-pre="${k}">${k}</button>`).join('')}</div></div>
      <div class="card">${Object.entries(P).map(([k, n]) => `<label class="switch"><span>${esc(n)}</span><input type="checkbox" data-p="${k}" ${u.permissions.includes(k) ? 'checked' : ''}></label>`).join('')}</div>
      <label class="switch"><span>Account active</span><input type="checkbox" id="u-active" ${+u.active ? 'checked' : ''}></label>`}
      <button class="btn block" id="u-ok">Save user</button>
      ${u.id && !owner ? `<button class="btn red block mt" id="u-del">${ic('trash')} Remove user</button>` : ''}`, { full: true });
    $$('[data-pre]', s.el).forEach((b) => b.onclick = () => $$('[data-p]', s.el).forEach((c) => { c.checked = PRESETS[b.dataset.pre].includes(c.dataset.p); }));
    $('#u-ok', s.el).onclick = async () => {
      try {
        await api('users/save', { id: u.id || 0, name: $('#u-name', s.el).value, mobile: $('#u-mobile', s.el).value || u.mobile, password: $('#u-pw', s.el).value,
          permissions: $$('[data-p]', s.el).filter((c) => c.checked).map((c) => c.dataset.p), active: $('#u-active', s.el)?.checked ? 1 : (owner ? 1 : 0) });
        s.close(); toast('User saved', 'ok'); App.go();
      } catch (e) { toast(e.message, 'err'); }
    };
    if ($('#u-del', s.el)) $('#u-del', s.el).onclick = async () => { if (await confirmBox('Remove user?', u.name, 'Remove', true)) { await api('users/delete', { id: u.id }); s.close(); App.go(); } };
  };
  $('#u-add').onclick = () => form();
  $$('.li[data-i]').forEach((li) => li.onclick = () => form(d.users[+li.dataset.i]));
}, { title: 'Users & permissions', perm: 'users', back: true });

/* ---------------- sync ---------------- */
App.route('/sync', async (el) => {
  const pend = await Store.pending();
  const last = await DB.getKV('last_sync');
  el.innerHTML = `<div class="hero"><div class="k">${navigator.onLine ? 'Online' : 'Offline'} · last sync ${esc(last || 'never')}</div><div class="v">${pend.length} pending bill(s)</div>
      <div class="row"><div>Items on phone<b>${Store.items.size}</b></div><div>Customers<b>${Store.customers.size}</b></div></div></div>
    <div class="inrow"><button class="btn" id="y-now">${ic('sync')} Sync now</button><button class="btn ghost" id="y-full">Reload all items</button></div>
    <div class="sec">Pending offline bills</div>
    <div class="list">${pend.map((p) => `<div class="li" data-u="${p.uuid}"><div class="av c-amber">${ic('cloud')}</div><div class="grow"><div class="t">${esc(p.sold_at)} · ${p.lines.length} items</div>
      <div class="s ${p.last_error ? 'red' : ''}">${esc(p.last_error || 'Waiting for internet')}</div></div>${p.last_error ? `<button class="ib" data-del="${p.uuid}">${ic('trash')}</button>` : ''}</div>`).join('') || '<div class="empty">All bills are synced ✔</div>'}</div>
    <p class="small muted">Bills made without internet are saved on this phone and uploaded automatically when the connection is back.</p>`;
  $('#y-now').onclick = async () => { await Store.flush(); App.go(); };
  $('#y-full').onclick = async () => { try { await Store.pull(true); toast('Items reloaded', 'ok'); App.go(); } catch (e) { toast(e.message, 'err'); } };
  $$('[data-del]').forEach((b) => b.onclick = async () => {
    if (await confirmBox('Delete this offline bill?', 'It could not be synced. Deleting it removes it permanently.', 'Delete', true)) { await DB.del('outbox', b.dataset.del); App.go(); }
  });
}, { title: 'Sync', back: true });

App.route('/profile', (el) => {
  el.innerHTML = `<div class="card"><h3>Change password</h3>
    <div class="f"><label>Current password</label><input class="in" id="pf-c" type="password"></div>
    <div class="f"><label>New password</label><input class="in" id="pf-n" type="password"></div>
    <div class="f"><label>Re-enter new password</label><input class="in" id="pf-r" type="password"></div>
    <button class="btn block" id="pf-ok">Update password</button></div>`;
  $('#pf-ok').onclick = async () => {
    try { await api('auth/change-password', { current_password: $('#pf-c').value, password: $('#pf-n').value, password_confirm: $('#pf-r').value }); toast('Password updated', 'ok'); history.back(); }
    catch (e) { toast(e.message, 'err'); }
  };
}, { title: 'My account', back: true });
