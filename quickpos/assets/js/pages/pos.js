/* Billing screen: scanner first, quick qty change, multi payment, offline bills */
'use strict';

const Cart = {
  get() { return Local.get('cart', { lines: [], customer: null, discount: 0 }); },
  set(c) { Local.set('cart', c); },
  clear() { Local.del('cart'); },
  totals(c) {
    const sub = r2(c.lines.reduce((a, l) => a + r2(num(l.qty) * num(l.price)), 0));
    return { sub, disc: r2(c.discount), total: r2(sub - num(c.discount)), qty: c.lines.reduce((a, l) => a + num(l.qty), 0) };
  },
};

const PAY = [['cash', 'money', 'Cash'], ['card', 'card', 'Card'], ['bank', 'bank', 'Bank'], ['qr', 'qr', 'QR/LankaQR'], ['credit', 'clock', 'Credit']];

/** Choose a price/batch when the item has stock at more than one price. */
function choosePrice(it) {
  const opts = Store.priceOptions(it);
  if (opts.length <= 1) return Promise.resolve(opts[0]);
  return new Promise((res) => {
    let done = false;
    const s = sheet(`<h2>${esc(it.name)}</h2><p class="muted small">This item has stock at different prices. Choose one:</p>
      <div class="list">${opts.map((o, i) => `<div class="li" data-i="${i}"><div class="av c-blue">${ic('layers')}</div>
        <div class="grow"><div class="t">${money(o.our_price)}</div><div class="s">${o.batch_no ? 'Batch ' + esc(o.batch_no) + ' · ' : ''}Label ${fmt(o.sell_price)} · Stock ${fq(o.qty)}</div></div>${ic('right')}</div>`).join('')}</div>`,
      { onClose: () => { if (!done) res(null); } });
    $$('.li', s.el).forEach((li) => li.onclick = () => { done = true; s.close(); res(opts[+li.dataset.i]); });
  });
}

function selectCustomer(current) {
  return new Promise((res) => {
    let done = false;
    const s = sheet(`<h2>Customer</h2>
      <div class="inrow"><input class="in" id="cs-q" placeholder="Search name or mobile" autofocus><button class="ib" id="cs-new">${ic('plus')}</button></div>
      ${current ? '<button class="btn ghost block mt" id="cs-none">Remove customer (walk-in)</button>' : ''}
      <div class="list mt" id="cs-list"></div>`, { full: true, onClose: () => { if (!done) res(undefined); } });
    const pick = (c) => { done = true; s.close(); res(c); };
    const draw = () => {
      const q = $('#cs-q', s.el).value.trim().toLowerCase();
      const list = [...Store.customers.values()].filter((c) => !q || (c.name + ' ' + c.mobile).toLowerCase().includes(q)).slice(0, 60);
      $('#cs-list', s.el).innerHTML = list.map((c) => `<div class="li" data-k="${esc(c.key)}"><div class="av">${esc(c.name[0] || '?')}</div>
        <div class="grow"><div class="t">${esc(c.name)}</div><div class="s">${esc(c.mobile || '')}${c.pending ? ' · not synced' : ''}</div></div>
        ${num(c.credit_balance) > 0 ? `<span class="tag out">Due ${fmt(c.credit_balance)}</span>` : ''}</div>`).join('') || '<div class="empty">No customers</div>';
      $$('#cs-list .li', s.el).forEach((li) => li.onclick = () => pick(Store.customers.get(li.dataset.k)));
    };
    $('#cs-q', s.el).oninput = debounce(draw, 150);
    draw();
    if ($('#cs-none', s.el)) $('#cs-none', s.el).onclick = () => pick(null);
    $('#cs-new', s.el).onclick = async () => { const c = await customerForm({ name: $('#cs-q', s.el).value }); if (c) pick(c); };
  });
}

/** Create a customer (online, or offline with a uuid that syncs later). */
function customerForm(pre = {}) {
  return new Promise((res) => {
    let done = false;
    const s = sheet(`<h2>New customer</h2>
      <div class="f"><label>Name</label><input class="in" id="c-name" value="${esc(pre.name || '')}" autofocus></div>
      <div class="f"><label>Mobile</label><input class="in" id="c-mobile" type="tel" inputmode="tel" placeholder="07X XXX XXXX"></div>
      <div class="f"><label>Address</label><input class="in" id="c-address"></div>
      <button class="btn block" id="c-save">Save customer</button>`, { onClose: () => { if (!done) res(null); } });
    $('#c-save', s.el).onclick = async () => {
      const c = { name: $('#c-name', s.el).value.trim(), mobile: $('#c-mobile', s.el).value.trim(), address: $('#c-address', s.el).value.trim(), uuid: uuid() };
      if (!c.name) return toast('Enter customer name', 'err');
      let saved;
      try {
        const r = await api('customers/save', c);
        saved = await Store.addCustomer({ ...r.customer, id: +r.customer.id });
      } catch (e) {
        if (!(e instanceof NetError)) return toast(e.message, 'err');
        saved = await Store.addCustomer({ ...c, pending: true, credit_balance: 0 });
        toast('Saved offline. Will sync later.');
      }
      done = true; s.close(); res(saved);
    };
  });
}

App.route('/pos', (el) => {
  let cart = Cart.get();
  let camOn = Local.get('pos_cam', true);
  let ctl = null;
  el.innerHTML = `
    <div class="scanbox ${camOn ? '' : 'hide'}" id="sb"><div class="ctrl"><button class="ib" id="torch">${ic('torch')}</button></div><div class="msg">Starting camera…</div></div>
    <div class="posbar">
      <div class="ingrp" style="flex:1"><input class="in" id="q" placeholder="Scan / type code or name" autocomplete="off" enterkeyhint="go">
        <button class="ib" id="qbtn">${ic('search')}</button></div>
      <button class="ib" id="cam">${ic('camera')}</button>
      <button class="ib" id="cust">${ic('user')}</button>
    </div>
    <div id="sugg" class="suggest" hidden></div>
    <div class="cart" id="cart"></div>
    <div class="paybar"><div class="tot"><div class="k" id="cnt"></div><div class="v" id="tot"></div></div>
      <button class="btn green" id="pay">${ic('wallet')} Pay</button></div>`;
  el.classList.add('pos');
  App.actions(`<button class="ib" id="more">${ic('menu')}</button>`);
  App.setTitle('Billing');

  const save = () => Cart.set(cart);
  const draw = (flashIdx = -1) => {
    const t = Cart.totals(cart);
    $('#cart').innerHTML = (cart.customer ? `<div class="cl" style="background:var(--chip)"><div class="av">${ic('user')}</div><div class="grow"><div class="t">${esc(cart.customer.name)}</div>
        <div class="s">${esc(cart.customer.mobile || '')}${num(cart.customer.credit_balance) > 0 ? ' · Due ' + fmt(cart.customer.credit_balance) : ''}</div></div><button class="ib" id="rmcust">${ic('x')}</button></div>` : '')
      + (cart.lines.length ? cart.lines.map((l, i) => `<div class="cl ${i === flashIdx ? 'flash' : ''}" data-i="${i}">
        <div class="grow" data-edit="${i}"><div class="t">${esc(l.name)}</div>
          <div class="s">${l.name_si ? `<span class="si">${esc(l.name_si)}</span> · ` : ''}${fmt(l.price)}${num(l.sell_price) > num(l.price) ? ` <s>${fmt(l.sell_price)}</s>` : ''}</div></div>
        <div class="qty"><button data-m="${i}">−</button><span data-q="${i}">${fq(l.qty)}</span><button data-p="${i}">+</button></div>
        <div class="lt">${fmt(r2(l.qty * l.price))}</div></div>`).join('')
        : `<div class="empty">${ic('scan', 'muted').replace('<svg', '<svg style="width:54px;height:54px;opacity:.4"')}<br>Scan a barcode or search an item to start the bill</div>`);
    $('#tot').textContent = money(t.total);
    $('#cnt').textContent = `${cart.lines.length} items · qty ${fq(t.qty)}${t.disc ? ' · disc ' + fmt(t.disc) : ''}`;
    if ($('#rmcust')) $('#rmcust').onclick = () => { cart.customer = null; save(); draw(); };
  };

  const addItem = async (it, qty = 1) => {
    const opt = await choosePrice(it);
    if (!opt) return;
    const idx = cart.lines.findIndex((l) => l.item_id === it.id && (l.batch_id || null) === (opt.id || null) && num(l.price) === num(opt.our_price));
    let fi;
    if (idx >= 0) { cart.lines[idx].qty = r2(num(cart.lines[idx].qty) + qty); const [l] = cart.lines.splice(idx, 1); cart.lines.unshift(l); fi = 0; }
    else {
      cart.lines.unshift({ item_id: it.id, batch_id: opt.id ? +opt.id : null, code: it.code, name: it.name, name_si: it.name_si || '', unit: it.unit,
        qty, price: r2(opt.our_price), list_price: r2(opt.our_price), sell_price: r2(opt.sell_price), cost: num(opt.cost_price ?? it.cost_price) });
      fi = 0;
    }
    if (num(it.stock_qty) - qty < 0) toast(`Low stock: ${it.name} (${fq(it.stock_qty)})`);
    save(); draw(fi);
    $('#cart').scrollTop = 0;
  };

  const onCode = async (code) => {
    if (!code) return;
    const it = Store.findByCode(code);
    if (it) { beep(true); ctl && ctl.pause(900); await addItem(it); return; }
    beep(false);
    ctl && ctl.pause(3000);
    const list = Store.search(code, 20);
    if (list.length && !/^\d{6,}$/.test(code)) return showSugg(list);
    if (!App.can('items')) return toast(`Item not found: ${code}`, 'err');
    if (await confirmBox('Item not found', `No item with code "${code}". Create a new item now?`, 'Create item')) {
      const created = await ItemForm.open({ code });
      if (created) addItem(created);
    }
  };

  const showSugg = (list) => {
    const sg = $('#sugg');
    const top = $('.posbar').getBoundingClientRect().bottom + window.scrollY;
    sg.style.top = top + 'px';
    sg.hidden = !list.length;
    sg.innerHTML = list.map((it) => `<div class="li" data-id="${it.id}"><div class="grow"><div class="t">${esc(it.name)}</div>
      <div class="s">${esc(it.code)}${it.name_si ? ' · <span class="si">' + esc(it.name_si) + '</span>' : ''} · Stock ${fq(it.stock_qty)}</div></div><div class="r">${fmt(it.our_price)}</div></div>`).join('');
    $$('.li', sg).forEach((li) => li.onclick = () => { sg.hidden = true; $('#q').value = ''; addItem(Store.items.get(+li.dataset.id)); });
  };

  const q = $('#q');
  q.addEventListener('input', debounce(() => { const v = q.value.trim(); if (v.length < 2) { $('#sugg').hidden = true; return; } showSugg(Store.search(v, 25)); }, 180));
  q.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); const v = q.value.trim(); q.value = ''; $('#sugg').hidden = true; onCode(v); } });
  $('#qbtn').onclick = () => { const v = q.value.trim(); if (v) { q.value = ''; $('#sugg').hidden = true; onCode(v); } else q.focus(); };
  document.addEventListener('click', function hide(e) { if (!el.isConnected) return document.removeEventListener('click', hide); if (!e.target.closest('#sugg,#q')) $('#sugg').hidden = true; });

  const startCam = async () => { ctl = await Scanner.start($('#sb'), onCode, { continuous: true }); };
  $('#cam').onclick = async () => {
    camOn = !camOn; Local.set('pos_cam', camOn);
    $('#sb').classList.toggle('hide', !camOn);
    if (camOn) startCam(); else { await Scanner.stop(); ctl = null; }
  };
  $('#torch').onclick = () => ctl && ctl.torch();
  if (camOn) startCam();

  $('#cart').addEventListener('click', async (e) => {
    const t = e.target.closest('[data-m],[data-p],[data-q],[data-edit]');
    if (!t) return;
    if (t.dataset.p !== undefined) { const l = cart.lines[+t.dataset.p]; l.qty = r2(num(l.qty) + 1); }
    else if (t.dataset.m !== undefined) {
      const i = +t.dataset.m; const l = cart.lines[i];
      if (num(l.qty) <= 1) { if (await confirmBox('Remove item?', l.name, 'Remove', true)) cart.lines.splice(i, 1); }
      else l.qty = r2(num(l.qty) - 1);
    } else if (t.dataset.q !== undefined) {
      const l = cart.lines[+t.dataset.q];
      const v = await promptBox('Quantity', { value: fq(l.qty), type: 'number', inputmode: 'decimal', label: `${l.name} (${l.unit || 'pcs'})` });
      if (v === null) return;
      if (num(v) === 0) cart.lines.splice(+t.dataset.q, 1); else l.qty = r2(num(v) * 1000 / 1000);
    } else if (t.dataset.edit !== undefined) { return editLine(+t.dataset.edit); }
    save(); draw();
  });

  const editLine = (i) => {
    const l = cart.lines[i];
    const canPrice = App.can('discount');
    const s = sheet(`<h2>${esc(l.name)}</h2>${l.name_si ? `<p class="si muted">${esc(l.name_si)}</p>` : ''}
      <div class="inrow"><div class="f"><label>Quantity (${esc(l.unit || 'pcs')})</label><input class="in" id="e-qty" type="number" inputmode="decimal" value="${fq(l.qty)}"></div>
      <div class="f"><label>Unit price</label><input class="in" id="e-price" type="number" inputmode="decimal" value="${l.price}" ${canPrice ? '' : 'disabled'}></div></div>
      <p class="small muted">Label price ${fmt(l.sell_price)} · Our price ${fmt(l.list_price)} · Code ${esc(l.code)}</p>
      <div class="inrow"><button class="btn red" id="e-del">${ic('trash')} Remove</button><button class="btn" id="e-ok">Update</button></div>`);
    $('#e-ok', s.el).onclick = () => {
      const qv = num($('#e-qty', s.el).value);
      if (qv === 0) cart.lines.splice(i, 1); else { l.qty = r2(qv); if (canPrice) l.price = r2($('#e-price', s.el).value); }
      save(); draw(); s.close();
    };
    $('#e-del', s.el).onclick = () => { cart.lines.splice(i, 1); save(); draw(); s.close(); };
  };

  $('#cust').onclick = async () => { const c = await selectCustomer(cart.customer); if (c !== undefined) { cart.customer = c; save(); draw(); } };

  $('#more').onclick = () => {
    const held = Local.get('held', []);
    const s = sheet(`<h2>Bill options</h2><div class="list">
      ${App.can('discount') ? `<div class="li" id="o-disc"><div class="av c-amber">${ic('percent')}</div><div class="grow"><div class="t">Bill discount</div><div class="s">Current: ${fmt(cart.discount)}</div></div></div>` : ''}
      <div class="li" id="o-hold"><div class="av c-blue">${ic('clock')}</div><div class="grow"><div class="t">Hold this bill</div><div class="s">Park and start a new bill</div></div></div>
      <div class="li" id="o-held"><div class="av c-teal">${ic('layers')}</div><div class="grow"><div class="t">Held bills</div><div class="s">${held.length} waiting</div></div></div>
      <div class="li" id="o-hist"><div class="av">${ic('receipt')}</div><div class="grow"><div class="t">Recent bills / reprint</div></div></div>
      <div class="li" id="o-clear"><div class="av c-red">${ic('trash')}</div><div class="grow"><div class="t">Clear bill</div></div></div></div>`);
    const on = (id, fn) => { const x = $(id, s.el); if (x) x.onclick = () => { s.close(); fn(); }; };
    on('#o-disc', async () => {
      const t = Cart.totals(cart);
      const v = await promptBox('Bill discount', { value: cart.discount || '', type: 'text', inputmode: 'decimal', label: 'Amount, or percentage like 5%', placeholder: '0' });
      if (v === null) return;
      cart.discount = /%$/.test(v.trim()) ? r2(t.sub * num(v) / 100) : r2(v);
      if (cart.discount > t.sub) cart.discount = t.sub;
      save(); draw();
    });
    on('#o-hold', () => {
      if (!cart.lines.length) return toast('Bill is empty');
      held.push({ ...cart, at: nowSql() }); Local.set('held', held);
      cart = { lines: [], customer: null, discount: 0 }; save(); draw(); toast('Bill held', 'ok');
    });
    on('#o-held', () => {
      const s2 = sheet(`<h2>Held bills</h2><div class="list">${held.map((h, i) => `<div class="li" data-i="${i}"><div class="grow"><div class="t">${h.customer ? esc(h.customer.name) : 'Walk-in'} · ${h.lines.length} items</div>
        <div class="s">${esc(h.at)}</div></div><div class="r">${fmt(Cart.totals(h).total)}</div></div>`).join('') || '<div class="empty">No held bills</div>'}</div>`);
      $$('.li', s2.el).forEach((li) => li.onclick = () => {
        if (cart.lines.length) held.push({ ...cart, at: nowSql() });
        cart = held.splice(+li.dataset.i, 1)[0]; delete cart.at;
        Local.set('held', held); save(); draw(); s2.close();
      });
    });
    on('#o-hist', () => { location.hash = '#/sales'; });
    on('#o-clear', async () => { if (await confirmBox('Clear this bill?', '', 'Clear', true)) { cart = { lines: [], customer: null, discount: 0 }; save(); draw(); } });
  };

  $('#pay').onclick = () => {
    if (!cart.lines.length) return toast('Add items first', 'err');
    payment(cart, (done) => { cart = { lines: [], customer: null, discount: 0 }; Cart.set(cart); draw(); receipt(done); });
  };

  draw();
  setTimeout(() => !camOn && q.focus(), 300);
  return async () => { el.classList.remove('pos'); await Scanner.stop(); };
}, { title: 'Billing', perm: 'billing', nav: false, back: true });

/* ---------------- payment sheet ---------------- */
function payment(cart, onDone) {
  const t = Cart.totals(cart);
  let pays = [];
  let method = 'cash';
  const s = sheet(`<h2><button class="ib" data-close>${ic('back')}</button>Payment</h2>
    <div class="paytot"><div class="muted small">Total to pay</div><div class="v">${money(t.total)}</div>
      ${t.disc ? `<div class="small muted">Sub total ${fmt(t.sub)} − discount ${fmt(t.disc)}</div>` : ''}</div>
    <div class="pm">${PAY.map(([k, i, n]) => `<button data-m="${k}" class="${k === 'cash' ? 'on' : ''}">${ic(i)}${n}</button>`).join('')}</div>
    <div class="inrow"><input class="in" id="p-amt" type="number" inputmode="decimal" placeholder="Amount" style="font-size:22px;font-weight:800">
      <button class="btn" id="p-add" style="flex:0 0 auto">${ic('plus')}</button></div>
    <input class="in mt" id="p-ref" placeholder="Reference / card last 4 (optional)" hidden>
    <div class="quick" id="p-quick"></div>
    <div id="p-lines"></div>
    <div id="p-bal"></div>
    <div class="card row" id="p-cust" style="cursor:pointer;padding:10px 14px"><div class="av">${ic('user')}</div><div class="grow"><div class="t bold" id="p-cname"></div><div class="s small muted">Tap to change customer (needed for credit)</div></div></div>
    <button class="btn green block" id="p-done" style="padding:16px;font-size:17px">${ic('check')} Complete bill</button>`, { full: true });

  const paid = () => r2(pays.filter((p) => p.method !== 'credit').reduce((a, p) => a + num(p.amount), 0));
  const credit = () => r2(pays.filter((p) => p.method === 'credit').reduce((a, p) => a + num(p.amount), 0));
  const remaining = () => r2(t.total - paid() - credit());
  const draw = () => {
    $('#p-cname', s.el).textContent = cart.customer ? cart.customer.name : 'Walk-in customer';
    $('#p-lines', s.el).innerHTML = pays.map((p, i) => `<div class="payline"><span class="tag">${p.method.toUpperCase()}</span><span class="grow">${esc(p.reference || '')}</span>
      <b>${fmt(p.amount)}</b><button class="ib" data-rm="${i}" style="width:32px;height:32px">${ic('x')}</button></div>`).join('');
    const rem = remaining();
    $('#p-bal', s.el).innerHTML = rem > 0.009 ? `<div class="bal due"><span>Balance to pay</span><span>${fmt(rem)}</span></div>`
      : rem < -0.009 ? `<div class="bal chg"><span>Change to give</span><span>${fmt(-rem)}</span></div>`
      : `<div class="bal chg"><span>Fully paid</span><span>${ic('check').replace('<svg', '<svg style="width:18px;height:18px"')}</span></div>`;
    const r = Math.max(0, rem);
    const notes = [r, ...[100, 500, 1000, 5000].map((n) => Math.ceil((r || t.total) / n) * n)].filter((v, i, a) => v > 0 && a.indexOf(v) === i).slice(0, 4);
    $('#p-quick', s.el).innerHTML = notes.map((v, i) => `<button data-v="${v}">${i === 0 && v === r ? 'Exact' : fmt(v).replace('.00', '')}</button>`).join('');
    $('#p-amt', s.el).placeholder = r > 0 ? 'Amount (' + fmt(r) + ')' : 'Amount';
    $$('[data-rm]', s.el).forEach((b) => b.onclick = () => { pays.splice(+b.dataset.rm, 1); draw(); });
    $$('#p-quick button', s.el).forEach((b) => b.onclick = () => add(num(b.dataset.v)));
  };
  const add = (amt) => {
    amt = r2(amt || $('#p-amt', s.el).value || Math.max(0, remaining()));
    if (amt <= 0) return toast('Enter amount', 'err');
    if (method === 'credit' && !cart.customer) return toast('Select a customer for credit', 'err');
    if (method !== 'cash' && method !== 'credit' && amt > remaining() + 0.009) return toast('Only cash can be more than the balance', 'err');
    const same = pays.find((p) => p.method === method && !$('#p-ref', s.el).value);
    if (same && method === 'cash') same.amount = r2(num(same.amount) + amt);
    else pays.push({ method, amount: amt, reference: $('#p-ref', s.el).value.trim() });
    $('#p-amt', s.el).value = ''; $('#p-ref', s.el).value = '';
    draw();
  };
  $$('.pm button', s.el).forEach((b) => b.onclick = () => {
    method = b.dataset.m; $$('.pm button', s.el).forEach((x) => x.classList.toggle('on', x === b));
    $('#p-ref', s.el).hidden = !['card', 'bank', 'qr'].includes(method);
    if (method !== 'cash') $('#p-amt', s.el).value = Math.max(0, remaining()) || '';
    $('#p-amt', s.el).focus();
  });
  $('#p-add', s.el).onclick = () => add();
  $('#p-amt', s.el).addEventListener('keydown', (e) => e.key === 'Enter' && add());
  $('#p-cust', s.el).onclick = async () => { const c = await selectCustomer(cart.customer); if (c !== undefined) { cart.customer = c; Cart.set(cart); draw(); } };

  $('#p-done', s.el).onclick = async () => {
    let rem = remaining();
    if (!pays.length && rem > 0) { pays.push({ method: 'cash', amount: rem, reference: '' }); rem = 0; } // one tap: exact cash
    if (rem > 0.009) {
      if (!cart.customer) return toast('Bill not fully paid. Add payment or select a customer for credit.', 'err');
      if (!(await confirmBox('Add to credit?', `${money(rem)} will be added to ${cart.customer.name}'s credit balance.`, 'Yes, credit'))) return;
      pays.push({ method: 'credit', amount: rem, reference: '' });
    }
    const btn = $('#p-done', s.el); btn.disabled = true;
    try { onDone(await saveBill(cart, pays)); s.close(); } catch (e) { toast(e.message, 'err'); } finally { btn.disabled = false; }
  };
  draw();
}

/** Save the bill online; when there is no connection it is queued and printed with a temporary number. */
async function saveBill(cart, pays) {
  const t = Cart.totals(cart);
  const bill = {
    uuid: uuid(), sold_at: nowSql(), discount: t.disc,
    customer_id: cart.customer?.id ? +cart.customer.id : null, customer_uuid: cart.customer && !cart.customer.id ? cart.customer.uuid : null,
    lines: cart.lines.map((l) => ({ item_id: l.item_id, batch_id: l.batch_id, qty: num(l.qty), price: num(l.price) })),
    payments: pays.map((p) => ({ method: p.method, amount: p.amount, reference: p.reference })),
  };
  const nonCredit = r2(pays.filter((p) => p.method !== 'credit').reduce((a, p) => a + num(p.amount), 0));
  const change = Math.max(0, r2(nonCredit - t.total));
  const local = {
    uuid: bill.uuid, sold_at: bill.sold_at, cashier: App.user?.name, customer_name: cart.customer?.name || '', customer_id: bill.customer_id,
    lines: cart.lines.map((l) => ({ name: l.name, name_si: l.name_si, qty: l.qty, price: l.price, sell_price: l.sell_price, line_total: r2(l.qty * l.price) })),
    subtotal: t.sub, discount: t.disc, total: t.total, change_amount: change,
    payments: pays.map((p) => ({ ...p, amount: p.method === 'cash' ? r2(num(p.amount) - change) : p.amount })),
  };
  let offline = false;
  if (navigator.onLine) {
    try {
      const r = await api('sales/create', bill, { timeout: 9000 });
      local.invoice_no = r.sale.invoice_no; local.synced = true;
      if (r.full && r.full.customer_balance !== undefined) local.customer_balance = r.full.customer_balance;
    } catch (e) {
      if (!(e instanceof NetError)) throw e;
      offline = true;
    }
  } else offline = true;
  if (offline) {
    local.temp_no = 'T' + bill.uuid.replace(/-/g, '').slice(0, 6).toUpperCase();
    await Store.queue(bill);
  }
  await Store.applySale(bill.lines);
  await DB.put('bills', local);
  if (cart.customer && pays.some((p) => p.method === 'credit')) {
    cart.customer.credit_balance = r2(num(cart.customer.credit_balance) + pays.filter((p) => p.method === 'credit').reduce((a, p) => a + num(p.amount), 0));
    await Store.addCustomer(cart.customer);
  }
  return local;
}

/* ---------------- receipt / after bill ---------------- */
function receipt(bill) {
  const st = Printer.settings();
  const s = sheet(`<div class="center"><div class="success-ic">${ic('check')}</div>
      <h2 style="justify-content:center">Bill completed</h2>
      <div class="muted">${esc(bill.invoice_no || bill.temp_no)} ${bill.invoice_no ? '' : '<span class="tag warn">Offline – will sync</span>'}</div>
      <div style="font-size:30px;font-weight:800;margin:8px 0">${money(bill.total)}</div>
      ${num(bill.change_amount) > 0 ? `<div class="bal chg"><span>Change</span><span>${fmt(bill.change_amount)}</span></div>` : ''}</div>
    <div class="grid3 mt">
      <button class="tile" id="r-print"><span class="av">${ic('printer')}</span>Print</button>
      <button class="tile" id="r-share"><span class="av c-green">${ic('share')}</span>Share</button>
      <button class="tile" id="r-view"><span class="av c-blue">${ic('receipt')}</span>Preview</button></div>
    <button class="btn block mt" data-close>${ic('scan')} New bill</button>`);
  $('#r-print', s.el).onclick = () => Printer.print(bill);
  $('#r-share', s.el).onclick = () => Printer.share(bill);
  $('#r-view', s.el).onclick = () => previewReceipt(bill);
  if (st.auto) Printer.print(bill);
}

function previewReceipt(bill) {
  const c = Printer.render(bill);
  const s = sheet(`<h2><button class="ib" data-close>${ic('back')}</button>Receipt</h2><div class="receipt" style="max-width:${c.width / 1.3}px"></div>
    <div class="inrow mt"><button class="btn ghost" id="pv-share">${ic('share')} Share</button><button class="btn" id="pv-print">${ic('printer')} Print</button></div>`, { full: true });
  $('.receipt', s.el).appendChild(c);
  $('#pv-print', s.el).onclick = () => Printer.print(bill);
  $('#pv-share', s.el).onclick = () => Printer.share(bill);
}
