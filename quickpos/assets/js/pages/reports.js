/* Dashboard, reports (sales, profit, stock log, stock balance), bill history */
'use strict';

const hashQuery = () => new URLSearchParams((location.hash.split('?')[1] || ''));

/** Date range chips. Calls onChange(from, to). */
function rangePicker(box, onChange, initial = 'today') {
  const m0 = today().slice(0, 8) + '01';
  const lm = dshift(m0, -1);
  const R = {
    today: ['Today', today(), today()], yday: ['Yesterday', dshift(today(), -1), dshift(today(), -1)],
    d7: ['7 days', dshift(today(), -6), today()], month: ['This month', m0, today()], lmonth: ['Last month', lm.slice(0, 8) + '01', lm],
  };
  box.innerHTML = `<div class="chips">${Object.entries(R).map(([k, [n]]) => `<button class="chip ${k === initial ? 'on' : ''}" data-r="${k}">${n}</button>`).join('')}<button class="chip" data-r="custom">Custom</button></div>
    <div class="inrow" id="rp-custom" hidden><input class="in" type="date" id="rp-from"><input class="in" type="date" id="rp-to"></div>`;
  const fire = (k) => {
    $$('.chip', box).forEach((c) => c.classList.toggle('on', c.dataset.r === k));
    $('#rp-custom', box).hidden = k !== 'custom';
    if (k === 'custom') { $('#rp-from', box).value ||= today(); $('#rp-to', box).value ||= today(); return onChange($('#rp-from', box).value, $('#rp-to', box).value); }
    onChange(R[k][1], R[k][2]);
  };
  $$('.chip', box).forEach((c) => c.onclick = () => fire(c.dataset.r));
  ['#rp-from', '#rp-to'].forEach((s) => $(s, box).onchange = () => onChange($('#rp-from', box).value, $('#rp-to', box).value));
  fire(initial);
}

const statBox = (k, v, cls = '') => `<div class="stat"><div class="k">${k}</div><div class="v ${cls}">${v}</div></div>`;

App.route('/home', async (el) => {
  const u = App.user || {};
  const tiles = [
    ['billing', '#/pos', 'scan', 'New bill', ''], ['grn', '#/grn/new', 'truck', 'GRN', 'c-green'], ['items', '#/items', 'box', 'Items', 'c-blue'],
    ['price_change', '#/price', 'tag', 'Price change', 'c-amber'], ['customers', '#/customers', 'users', 'Customers', 'c-pink'], ['expenses', '#/expenses', 'wallet', 'Expenses', 'c-red'],
    ['reports', '#/report/stocklog', 'log', 'Stock log', 'c-teal'], ['billing', '#/sales', 'receipt', 'Bills', ''],
  ].filter(([p]) => App.can(p));
  el.innerHTML = `<div class="hero"><div class="k">Hi ${esc(u.name || '')} 👋 · Today's sales</div><div class="v" id="h-sales">${money(0)}</div>
      <div class="row"><div>Bills<b id="h-bills">–</b></div>${App.can('profit') ? '<div>Profit<b id="h-profit">–</b></div><div>Expenses<b id="h-exp">–</b></div>' : ''}</div></div>
    <div class="grid4">${tiles.map(([, h, i, n, c]) => `<a class="tile" href="${h}"><span class="av ${c}">${ic(i)}</span>${n}</a>`).join('')}</div>
    <div class="grid2 mt" id="h-stats"></div>
    <div class="card"><h3>Last 7 days</h3><div class="bars" id="h-chart"></div></div>
    <div id="h-pending"></div>`;
  const pend = (await Store.pending()).length;
  if (pend) $('#h-pending').innerHTML = `<a class="card row" href="#/sync" style="color:inherit"><div class="av c-amber">${ic('sync')}</div><div class="grow"><b>${pend} offline bill(s)</b><div class="small muted">Waiting to sync</div></div>${ic('right')}</a>`;
  try {
    const d = await api('reports/dashboard');
    $('#h-sales').textContent = money(d.today.sales);
    $('#h-bills').textContent = d.today.bills;
    if ($('#h-profit')) { $('#h-profit').textContent = fmt(d.today.profit); $('#h-exp').textContent = fmt(d.today.expenses); }
    $('#h-stats').innerHTML = statBox('This month sales', fmt(d.month.sales))
      + (d.month.profit !== undefined ? statBox('Month net profit', fmt(d.month.net), d.month.net < 0 ? 'red' : 'green') : statBox('Items', d.items))
      + `<a href="#/report/balance?f=low" style="color:inherit">${statBox('Low stock items', d.low_stock, d.low_stock ? 'red' : '')}</a>`
      + `<a href="#/customers?f=credit" style="color:inherit">${statBox('Customer credit due', fmt(d.credit_due))}</a>`;
    const max = Math.max(1, ...d.chart.map((c) => c.total));
    $('#h-chart').innerHTML = d.chart.map((c) => `<div><span>${c.total ? fmt(c.total).replace(/\.\d+$/, '') : ''}</span><i style="height:${Math.max(3, c.total / max * 80)}%"></i>${new Date(c.date + 'T00:00').toLocaleDateString('en', { weekday: 'short' })}</div>`).join('');
  } catch (e) {
    $('#h-stats').innerHTML = `<div class="card" style="grid-column:1/-1">${e instanceof NetError ? 'You are offline. Billing still works – bills sync when online.' : esc(e.message)}</div>`;
  }
});

App.route('/reports', (el) => {
  const r = [
    ['reports', '#/report/sales', 'chart', 'Sales report', 'Daily sales, payment types, top items', ''],
    ['profit', '#/report/profit', 'money', 'Profit report', 'Revenue − cost − expenses = net profit', 'c-green'],
    ['reports', '#/report/stocklog', 'log', 'Stock log', 'Every stock in / out with description', 'c-teal'],
    ['reports', '#/report/balance', 'layers', 'Stock balance & value', 'Current stock, low stock, valuation', 'c-blue'],
    ['expenses', '#/expenses', 'wallet', 'Expenses', 'Expense list by category', 'c-red'],
    ['billing', '#/sales', 'receipt', 'Bill history', 'View, reprint or void bills', ''],
    ['grn', '#/grn', 'truck', 'GRN history', 'Goods received notes', 'c-amber'],
  ].filter(([p]) => App.can(p));
  el.innerHTML = `<div class="list">${r.map(([, h, i, t, s, c]) => `<a class="li" href="${h}"><div class="av ${c}">${ic(i)}</div><div class="grow"><div class="t">${t}</div><div class="s">${s}</div></div>${ic('right')}</a>`).join('')}</div>`;
}, { title: 'Reports' });

App.route('/report/sales', (el) => {
  el.innerHTML = '<div id="rp"></div><div id="out"></div>';
  rangePicker($('#rp'), async (from, to) => {
    $('#out').innerHTML = loader();
    try {
      const d = await api('reports/sales', { from, to });
      const s = d.summary;
      $('#out').innerHTML = `<div class="hero"><div class="k">${from} → ${to}</div><div class="v">${money(s.total)}</div>
          <div class="row"><div>Bills<b>${s.bills}</b></div><div>Discounts<b>${fmt(s.discount)}</b></div><div>Avg bill<b>${fmt(s.bills ? s.total / s.bills : 0)}</b></div></div></div>
        <div class="grid2">${statBox('Credit collected', fmt(d.credit_collected))}${statBox('Void bills', d.void_count, d.void_count ? 'red' : '')}</div>
        <div class="card"><h3>By payment type</h3><table class="t">${d.by_payment.map((p) => `<tr><td>${esc(p.method.toUpperCase())}</td><td class="n">${p.bills} bills</td><td class="n bold">${fmt(p.total)}</td></tr>`).join('') || '<tr><td>No sales</td></tr>'}</table></div>
        <div class="card"><h3>Daily</h3><table class="t"><tr><th>Date</th><th class="n">Bills</th><th class="n">Total</th></tr>${d.by_day.map((r) => `<tr><td>${r.d}</td><td class="n">${r.bills}</td><td class="n">${fmt(r.total)}</td></tr>`).join('')}</table></div>
        <div class="card"><h3>Top items</h3><table class="t"><tr><th>Item</th><th class="n">Qty</th><th class="n">Sales</th></tr>${d.top_items.map((r) => `<tr><td>${esc(r.name)}</td><td class="n">${fq(r.qty)}</td><td class="n">${fmt(r.total)}</td></tr>`).join('')}</table></div>
        <div class="card"><h3>By cashier</h3><table class="t">${d.by_cashier.map((r) => `<tr><td>${esc(r.name)}</td><td class="n">${r.bills}</td><td class="n">${fmt(r.total)}</td></tr>`).join('')}</table></div>`;
    } catch (e) { $('#out').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
  });
}, { title: 'Sales report', perm: 'reports', back: true });

App.route('/report/profit', (el) => {
  el.innerHTML = '<div id="rp"></div><div id="out"></div>';
  rangePicker($('#rp'), async (from, to) => {
    $('#out').innerHTML = loader();
    try {
      const d = await api('reports/profit', { from, to });
      $('#out').innerHTML = `<div class="hero" style="${d.net_profit < 0 ? 'background:linear-gradient(135deg,#ef4444,#f97316)' : 'background:linear-gradient(135deg,#059669,#10b981)'}">
          <div class="k">Net profit · ${from} → ${to}</div><div class="v">${money(d.net_profit)}</div>
          <div class="row"><div>Gross profit<b>${fmt(d.gross_profit)}</b></div><div>Margin<b>${d.margin}%</b></div><div>Bills<b>${d.bills}</b></div></div></div>
        <div class="card"><table class="t">
          <tr><td>Sales revenue</td><td class="n">${fmt(d.revenue)}</td></tr>
          <tr><td>− Cost of goods sold</td><td class="n">${fmt(d.cost)}</td></tr>
          <tr><td class="bold">= Gross profit</td><td class="n bold">${fmt(d.gross_profit)}</td></tr>
          <tr><td>− Expenses</td><td class="n">${fmt(d.expenses)}</td></tr>
          <tr><td class="bold">= Net profit</td><td class="n bold ${d.net_profit < 0 ? 'red' : 'green'}">${fmt(d.net_profit)}</td></tr>
          <tr><td class="muted">(Discounts given)</td><td class="n muted">${fmt(d.discount)}</td></tr></table></div>
        <div class="card scroll-x"><h3>Daily profit</h3><table class="t"><tr><th>Date</th><th class="n">Sales</th><th class="n">Gross</th><th class="n">Exp.</th><th class="n">Net</th></tr>
          ${d.by_day.map((r) => `<tr><td>${r.d.slice(5)}</td><td class="n">${fmt(r.revenue)}</td><td class="n">${fmt(r.gross)}</td><td class="n">${fmt(r.expenses)}</td><td class="n ${r.net < 0 ? 'red' : ''}">${fmt(r.net)}</td></tr>`).join('')}</table></div>
        <div class="card scroll-x"><h3>Most profitable items</h3><table class="t"><tr><th>Item</th><th class="n">Qty</th><th class="n">Sales</th><th class="n">Profit</th></tr>
          ${d.by_item.map((r) => `<tr><td>${esc(r.name)}</td><td class="n">${fq(r.qty)}</td><td class="n">${fmt(r.revenue)}</td><td class="n ${r.profit < 0 ? 'red' : ''}">${fmt(r.profit)}</td></tr>`).join('')}</table></div>
        <div class="card"><h3>Expenses by category</h3><table class="t">${d.expense_by_category.map((r) => `<tr><td>${esc(r.category)}</td><td class="n">${fmt(r.total)}</td></tr>`).join('') || '<tr><td class="muted">No expenses</td></tr>'}</table></div>`;
    } catch (e) { $('#out').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
  }, 'month');
}, { title: 'Profit report', perm: 'profit', back: true });

const LOG_TYPES = { OPENING: 'Opening', GRN: 'GRN', SALE: 'Sale', SALE_VOID: 'Void', RETURN_IN: 'Return', ADJ_IN: 'Adjust +', ADJ_OUT: 'Adjust −', DAMAGE: 'Damage', EXPIRED: 'Expired', OWN_USE: 'Own use' };
App.route('/report/stocklog', (el) => {
  const qs = hashQuery();
  let itemId = qs.get('item') || '', type = '', range = [today(), today()];
  const it = itemId ? Store.items.get(+itemId) : null;
  el.innerHTML = `<div class="inrow"><div class="ingrp"><input class="in" id="sl-item" placeholder="All items (search / scan)" value="${esc(it ? it.name : '')}"><button class="ib" id="sl-scan">${ic('scan')}</button></div>
      ${itemId ? `<button class="ib" id="sl-clear" style="height:48px;width:48px">${ic('x')}</button>` : ''}</div>
    <div id="sl-sugg" class="list mt" hidden></div>
    <div class="chips mt"><button class="chip on" data-t="">All types</button>${Object.entries(LOG_TYPES).map(([k, n]) => `<button class="chip" data-t="${k}">${n}</button>`).join('')}</div>
    <div id="rp"></div><div id="out"></div>`;
  const load = async () => {
    $('#out').innerHTML = loader();
    try {
      const d = await api('reports/stock-log', { from: range[0], to: range[1], item_id: itemId, type });
      $('#out').innerHTML = `<div class="card scroll-x"><h3>Summary</h3><table class="t"><tr><th>Type</th><th class="n">In</th><th class="n">Out</th></tr>
          ${d.summary.map((s) => `<tr><td>${LOG_TYPES[s.type] || s.type}</td><td class="n green">${+s.qty_in ? fq(s.qty_in) : ''}</td><td class="n red">${+s.qty_out ? fq(s.qty_out) : ''}</td></tr>`).join('') || '<tr><td class="muted">No movements</td></tr>'}
          ${d.opening !== null ? `<tr><td class="bold">Opening balance</td><td class="n bold" colspan="2">${fq(d.opening)}</td></tr>` : ''}</table></div>
        <div class="list">${d.rows.map((r) => `<div class="li"><div class="av ${+r.qty_in ? 'c-green' : 'c-red'}">${+r.qty_in ? '＋' : '－'}</div>
          <div class="grow"><div class="t">${itemId ? '' : esc(r.name) + ' · '}<span class="tag ${+r.qty_in ? 'in' : 'out'}">${LOG_TYPES[r.type] || r.type}</span></div>
            <div class="s">${esc(r.description)}${r.batch_no ? ' · ' + esc(r.batch_no) : ''}</div><div class="s">${dt(r.created_at)} · ${esc(r.user_name || '')}</div></div>
          <div class="r"><span class="${+r.qty_in ? 'green' : 'red'}">${+r.qty_in ? '+' + fq(r.qty_in) : '−' + fq(r.qty_out)}</span><div class="small muted">bal ${fq(r.balance)}</div></div></div>`).join('') || '<div class="empty">No stock movements</div>'}</div>`;
    } catch (e) { $('#out').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
  };
  const pick = (i) => { itemId = i ? i.id : ''; $('#sl-item').value = i ? i.name : ''; $('#sl-sugg').hidden = true; load(); };
  $('#sl-item').oninput = debounce(() => {
    const v = $('#sl-item').value.trim();
    if (!v) return pick(null);
    const list = Store.search(v, 15);
    $('#sl-sugg').hidden = !list.length;
    $('#sl-sugg').innerHTML = list.map((i) => `<div class="li" data-id="${i.id}"><div class="grow"><div class="t">${esc(i.name)}</div><div class="s">${esc(i.code)}</div></div></div>`).join('');
  }, 200);
  $('#sl-sugg').onclick = (e) => { const li = e.target.closest('.li'); if (li) pick(Store.items.get(+li.dataset.id)); };
  $('#sl-scan').onclick = async () => { const c = await Scanner.scanOnce(); const i = c && Store.findByCode(c); if (i) pick(i); else if (c) toast('Item not found', 'err'); };
  if ($('#sl-clear')) $('#sl-clear').onclick = () => { location.hash = '#/report/stocklog'; };
  $$('[data-t]', el).forEach((c) => c.onclick = () => { type = c.dataset.t; $$('[data-t]', el).forEach((x) => x.classList.toggle('on', x === c)); load(); });
  rangePicker($('#rp'), (f, t) => { range = [f, t]; load(); }, itemId ? 'month' : 'today');
}, { title: 'Stock log', back: true });

App.route('/report/balance', async (el) => {
  let filter = hashQuery().get('f') || '';
  el.innerHTML = `<div class="chips"><button class="chip" data-f="">All</button><button class="chip" data-f="low">Low stock</button><button class="chip" data-f="negative">Negative</button></div><div id="out"></div>`;
  const load = async () => {
    $$('.chip', el).forEach((c) => c.classList.toggle('on', c.dataset.f === filter));
    $('#out').innerHTML = loader();
    try {
      const d = await api('reports/stock-balance', { filter });
      $('#out').innerHTML = `<div class="grid2">${statBox('Stock value (sell)', fmt(d.total_sell_value))}${d.total_cost_value !== undefined ? statBox('Stock value (cost)', fmt(d.total_cost_value)) : statBox('Items', d.items.length)}</div>
        <div class="list">${d.items.map((i) => `<a class="li" href="#/item/${i.id}"><div class="grow"><div class="t">${esc(i.name)}</div><div class="s">${esc(i.code)} · reorder ${fq(i.reorder_level)}${i.cost_value !== undefined ? ' · cost value ' + fmt(i.cost_value) : ''}</div></div>
          <div class="r ${num(i.stock_qty) <= num(i.reorder_level) ? 'red' : ''}">${fq(i.stock_qty)} ${esc(i.unit)}<div class="small muted">${fmt(i.sell_value)}</div></div></a>`).join('') || '<div class="empty">No items</div>'}</div>`;
    } catch (e) { $('#out').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
  };
  $$('.chip', el).forEach((c) => c.onclick = () => { filter = c.dataset.f; load(); });
  load();
}, { title: 'Stock balance', back: true });

/* ---------------- bill history ---------------- */
App.route('/sales', (el) => {
  el.innerHTML = `<input class="in" id="sq" placeholder="Search bill no / customer"><div id="rp" class="mt"></div><div id="local"></div><div class="list" id="out"></div>`;
  let range = [today(), today()];
  const load = async () => {
    $('#out').innerHTML = loader();
    const pend = await Store.pending();
    $('#local').innerHTML = pend.length ? `<div class="sec">Offline – not synced (${pend.length})</div><div class="list">${(await Promise.all(pend.map((p) => DB.get('bills', p.uuid)))).filter(Boolean).map((b) =>
      `<div class="li" data-local="${b.uuid}"><div class="av c-amber">${ic('cloud')}</div><div class="grow"><div class="t">${esc(b.temp_no)}</div><div class="s">${dt(b.sold_at)}</div></div><div class="r">${fmt(b.total)}</div></div>`).join('')}</div>` : '';
    try {
      const d = await api('sales/list', { from: range[0], to: range[1], search: $('#sq').value.trim() });
      $('#out').innerHTML = d.sales.map((s) => `<a class="li" href="#/sale/${s.id}"><div class="av ${s.status === 'void' ? 'c-red' : ''}">${ic('receipt')}</div>
        <div class="grow"><div class="t">${esc(s.invoice_no)} ${s.status === 'void' ? '<span class="tag out">VOID</span>' : ''}${+s.offline ? ' <span class="tag warn">offline</span>' : ''}</div>
        <div class="s">${dt(s.sold_at)} · ${esc(s.customer_name || 'Walk-in')} · ${esc(s.cashier || '')}</div></div>
        <div class="r">${fmt(s.total)}${+s.credit_amount ? `<div class="small red">credit ${fmt(s.credit_amount)}</div>` : ''}</div></a>`).join('') || '<div class="empty">No bills</div>';
    } catch (e) { $('#out').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
  };
  $('#local').onclick = async (e) => { const li = e.target.closest('[data-local]'); if (li) previewReceipt(await DB.get('bills', li.dataset.local)); };
  $('#sq').oninput = debounce(load, 300);
  rangePicker($('#rp'), (f, t) => { range = [f, t]; load(); });
}, { title: 'Bills', perm: 'billing', back: true });

App.route('/sale/:id', async (el, { id }) => {
  el.innerHTML = loader();
  const s = (await api('sales/get', { id })).sale;
  App.setTitle(s.invoice_no);
  const bill = { ...s, lines: s.lines };
  el.innerHTML = `<div class="card"><div class="row"><div class="grow"><b style="font-size:18px">${esc(s.invoice_no)}</b> ${s.status === 'void' ? '<span class="tag out">VOID</span>' : ''}
      <div class="small muted">${dt(s.sold_at)} · ${esc(s.cashier || '')}</div><div class="small">${esc(s.customer_name || 'Walk-in customer')}</div></div>
      <div class="right"><div class="small muted">Total</div><b style="font-size:22px">${fmt(s.total)}</b></div></div></div>
    <div class="list">${s.lines.map((l) => `<div class="li"><div class="grow"><div class="t">${esc(l.name)}</div><div class="s">${fq(l.qty)} × ${fmt(l.price)}${l.cost_price !== undefined ? ' · cost ' + fmt(l.cost_price) : ''}</div></div><div class="r">${fmt(l.line_total)}</div></div>`).join('')}</div>
    <div class="card"><table class="t"><tr><td>Sub total</td><td class="n">${fmt(s.subtotal)}</td></tr><tr><td>Discount</td><td class="n">${fmt(s.discount)}</td></tr>
      ${s.payments.map((p) => `<tr><td>${esc(p.method.toUpperCase())} ${esc(p.reference || '')}</td><td class="n">${fmt(p.amount)}</td></tr>`).join('')}
      ${+s.change_amount ? `<tr><td>Change given</td><td class="n">${fmt(s.change_amount)}</td></tr>` : ''}
      ${s.cost_total !== undefined ? `<tr><td class="muted">Profit</td><td class="n green">${fmt(s.total - s.cost_total)}</td></tr>` : ''}</table></div>
    <div class="inrow"><button class="btn ghost" id="s-share">${ic('share')} Share</button><button class="btn" id="s-print">${ic('printer')} Reprint</button></div>
    ${App.can('void_sale') && s.status !== 'void' ? `<button class="btn red block mt" id="s-void">${ic('void')} Void bill</button>` : ''}`;
  $('#s-print').onclick = () => Printer.print(bill);
  $('#s-share').onclick = () => Printer.share(bill);
  if ($('#s-void')) $('#s-void').onclick = async () => {
    const reason = await promptBox('Void bill ' + s.invoice_no, { label: 'Reason', placeholder: 'e.g. Wrong bill', okText: 'Void bill' });
    if (reason === null) return;
    try { await api('sales/void', { id, reason }); toast('Bill voided, stock returned', 'ok'); Store.pull(false).catch(() => {}); App.go(); } catch (e) { toast(e.message, 'err'); }
  };
}, { title: 'Bill', back: true });
