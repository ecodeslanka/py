/* Items: list, create/edit (with barcode scan + Sinhala name), item detail, price change, stock adjustment */
'use strict';

const ItemForm = {
  /** Open create/edit sheet. Resolves with the saved item (or null). */
  open(pre = {}) {
    return new Promise(async (res) => {
      const edit = !!pre.id;
      const cats = await api('items/categories').then((r) => r.categories).catch(() => []);
      let done = false;
      const showCost = App.can('profit') || App.can('grn') || App.can('price_change');
      const pricesLocked = edit && !App.can('price_change');
      const s = sheet(`<h2><button class="ib" data-close>${ic('back')}</button>${edit ? 'Edit item' : 'New item'}</h2>
        <div class="card">
          <div class="f"><label>Item code / Barcode</label><div class="inrow"><input class="in" id="i-code" value="${esc(pre.code || '')}" placeholder="Scan or type (blank = auto)">
            <button class="ib" id="i-scan" style="height:48px;width:48px">${ic('scan')}</button></div></div>
          <div class="f"><label>Item name</label><input class="in" id="i-name" value="${esc(pre.name || '')}" placeholder="e.g. Anchor Milk Powder 400g" ${pre.code && !edit ? 'autofocus' : ''}></div>
          <div class="f"><label>Sinhala name (සිංහල නම)</label><input class="in si" id="i-name_si" value="${esc(pre.name_si || '')}" placeholder="උදා: ඇන්කර් කිරිපිටි 400g"></div>
          <div class="inrow"><div class="f"><label>Category</label><input class="in" id="i-category" list="i-cats" value="${esc(pre.category || '')}"></div>
            <div class="f"><label>Unit</label><select class="in" id="i-unit">${['pcs', 'kg', 'g', 'l', 'ml', 'm', 'pack', 'box', 'dozen'].map((u) => `<option ${pre.unit === u ? 'selected' : ''}>${u}</option>`).join('')}</select></div></div>
          <datalist id="i-cats">${cats.map((c) => `<option value="${esc(c)}">`).join('')}</datalist>
        </div>
        <div class="card">
          <h3>Prices ${pricesLocked ? '<span class="tag warn">no permission to change</span>' : ''}</h3>
          <div class="inrow">
            ${showCost ? `<div class="f"><label>Cost price</label><input class="in" id="i-cost_price" type="number" inputmode="decimal" value="${pre.cost_price ?? ''}" ${pricesLocked ? 'disabled' : ''}></div>` : ''}
            <div class="f"><label>Selling price (label)</label><input class="in" id="i-sell_price" type="number" inputmode="decimal" value="${pre.sell_price ?? ''}" ${pricesLocked ? 'disabled' : ''}></div></div>
          <div class="inrow"><div class="f"><label>Our price (bill price)</label><input class="in" id="i-our_price" type="number" inputmode="decimal" value="${pre.our_price ?? ''}" placeholder="= selling price" ${pricesLocked ? 'disabled' : ''}></div>
            <div class="f"><label>Reorder level</label><input class="in" id="i-reorder_level" type="number" inputmode="decimal" value="${pre.reorder_level ? fq(pre.reorder_level) : ''}"></div></div>
          <p class="small muted mb0" id="i-margin"></p>
          ${edit ? '' : `<div class="f mt"><label>Opening stock qty</label><input class="in" id="i-opening_qty" type="number" inputmode="decimal" placeholder="0"></div>`}
        </div>
        <button class="btn block" id="i-save">${ic('check')} Save item</button>
        ${edit ? `<button class="btn red block mt" id="i-del">${ic('trash')} Delete item</button>` : ''}`, { full: true, onClose: () => { if (!done) res(null); } });

      const v = (k) => { const x = $('#i-' + k, s.el); return x ? x.value.trim() : undefined; };
      const margin = () => {
        const c = num(v('cost_price')), o = num(v('our_price') || v('sell_price'));
        $('#i-margin', s.el).textContent = c && o ? `Profit per unit: ${fmt(o - c)} (${((o - c) / o * 100).toFixed(1)}%)` : '';
      };
      ['cost_price', 'sell_price', 'our_price'].forEach((k) => { const x = $('#i-' + k, s.el); if (x) x.oninput = margin; });
      margin();
      $('#i-scan', s.el).onclick = async () => { const c = await Scanner.scanOnce('Scan item barcode'); if (c) { $('#i-code', s.el).value = c; $('#i-name', s.el).focus(); } };
      $('#i-save', s.el).onclick = async () => {
        const d = { id: pre.id || 0 };
        ['code', 'name', 'name_si', 'category', 'unit', 'cost_price', 'sell_price', 'our_price', 'reorder_level', 'opening_qty'].forEach((k) => { if (v(k) !== undefined) d[k] = v(k); });
        if (!d.name) return toast('Enter item name', 'err');
        if (d.sell_price === '' && !pricesLocked) return toast('Enter selling price', 'err');
        if (d.cost_price === undefined) d.cost_price = pre.cost_price ?? 0;
        try {
          const r = await api('items/save', d);
          await Store.putItem(r.item);
          toast('Item saved', 'ok');
          done = true; s.close(); res(r.item);
        } catch (e) { toast(e instanceof NetError ? 'Creating items needs internet' : e.message, 'err'); }
      };
      if ($('#i-del', s.el)) $('#i-del', s.el).onclick = async () => {
        if (!(await confirmBox('Delete item?', pre.name, 'Delete', true))) return;
        try { await api('items/delete', { id: pre.id }); await Store.putItem({ ...pre, active: 0 }); done = true; s.close(); res(null); location.hash = '#/items'; } catch (e) { toast(e.message, 'err'); }
      };
    });
  },
};

App.route('/items', (el) => {
  let filter = 'all';
  el.innerHTML = `<div class="inrow"><div class="ingrp"><input class="in" id="iq" placeholder="Search items (${Store.items.size})"><button class="ib" id="isc">${ic('scan')}</button></div></div>
    <div class="chips mt"><button class="chip on" data-f="all">All</button><button class="chip" data-f="low">Low stock</button><button class="chip" data-f="neg">Negative</button></div>
    <div class="list" id="il"></div>
    ${App.can('items') ? `<button class="btn" id="iadd" style="position:fixed;right:18px;bottom:calc(84px + var(--safe-b));border-radius:50%;width:58px;height:58px;padding:0">${ic('plus')}</button>` : ''}`;
  App.actions(`<button class="ib" onclick="Store.pull(true).then(()=>App.go()).catch(e=>toast(e.message,'err'))">${ic('sync')}</button>`);
  const draw = () => {
    const q = $('#iq').value.trim();
    let list = q ? Store.search(q, 300) : [...Store.items.values()].sort((a, b) => a.name.localeCompare(b.name));
    if (filter === 'low') list = list.filter((i) => num(i.stock_qty) <= num(i.reorder_level));
    if (filter === 'neg') list = list.filter((i) => num(i.stock_qty) < 0);
    $('#il').innerHTML = list.slice(0, 300).map((it) => `<div class="li" data-id="${it.id}"><div class="av">${esc((it.name[0] || '?').toUpperCase())}</div>
      <div class="grow"><div class="t">${esc(it.name)}</div><div class="s">${esc(it.code)}${it.name_si ? ' · <span class="si">' + esc(it.name_si) + '</span>' : ''}</div></div>
      <div class="r">${fmt(it.our_price)}<div class="small ${num(it.stock_qty) <= num(it.reorder_level) ? 'red' : 'muted'}">${fq(it.stock_qty)} ${esc(it.unit)}</div></div></div>`).join('')
      || `<div class="empty">${Store.items.size ? 'No items found' : 'No items yet. Tap + to add your first item.'}</div>`;
  };
  $('#iq').oninput = debounce(draw, 150);
  $('#isc').onclick = async () => {
    const c = await Scanner.scanOnce();
    if (!c) return;
    const it = Store.findByCode(c);
    if (it) location.hash = '#/item/' + it.id;
    else if (App.can('items') && await confirmBox('Item not found', `Create item with code ${c}?`, 'Create')) { const n = await ItemForm.open({ code: c }); if (n) location.hash = '#/item/' + n.id; }
  };
  $$('.chip').forEach((c) => c.onclick = () => { filter = c.dataset.f; $$('.chip').forEach((x) => x.classList.toggle('on', x === c)); draw(); });
  $('#il').onclick = (e) => { const li = e.target.closest('.li[data-id]'); if (li) location.hash = '#/item/' + li.dataset.id; };
  if ($('#iadd')) $('#iadd').onclick = async () => { const n = await ItemForm.open({}); if (n) draw(); };
  draw();
}, { title: 'Items' });

App.route('/item/:id', async (el, { id }) => {
  el.innerHTML = loader();
  let it;
  try { it = (await api('items/get', { id })).item; await Store.putItem({ ...it, batches: it.batches }); }
  catch (e) { it = Store.items.get(+id); if (!it) throw e; toast('Offline – showing saved data'); }
  App.setTitle(it.name);
  const showCost = it.cost_price !== undefined;
  el.innerHTML = `<div class="hero"><div class="k">${esc(it.code)} · ${esc(it.category || 'No category')}</div>
      <div class="v" style="font-size:22px">${esc(it.name)}</div>${it.name_si ? `<div class="si" style="font-size:17px;opacity:.9">${esc(it.name_si)}</div>` : ''}
      <div class="row"><div>Stock<b>${fq(it.stock_qty)} ${esc(it.unit)}</b></div><div>Our price<b>${fmt(it.our_price)}</b></div><div>Label<b>${fmt(it.sell_price)}</b></div>${showCost ? `<div>Cost<b>${fmt(it.cost_price)}</b></div>` : ''}</div></div>
    <div class="grid4">
      ${App.can('items') ? `<button class="tile" id="d-edit"><span class="av">${ic('edit')}</span>Edit</button>` : ''}
      ${App.can('price_change') ? `<button class="tile" id="d-price"><span class="av c-amber">${ic('tag')}</span>Price</button>` : ''}
      ${App.can('stock_adjust') ? `<button class="tile" id="d-adj"><span class="av c-blue">${ic('layers')}</span>Adjust</button>` : ''}
      <button class="tile" onclick="location.hash='#/report/stocklog?item=${it.id}'"><span class="av c-teal">${ic('log')}</span>Stock log</button></div>
    <div class="sec">Batches (price wise stock)</div>
    <div class="list">${(it.batches || []).map((b) => `<div class="li"><div class="av c-blue">${esc(b.batch_no.replace('B', ''))}</div>
      <div class="grow"><div class="t">Batch ${esc(b.batch_no)} · ${fmt(b.our_price)}</div><div class="s">Label ${fmt(b.sell_price)}${b.cost_price !== undefined ? ' · Cost ' + fmt(b.cost_price) : ''}${b.expiry_date ? ' · Exp ' + esc(b.expiry_date) : ''}</div></div>
      <div class="r ${num(b.qty) < 0 ? 'red' : ''}">${fq(b.qty)}</div></div>`).join('') || '<div class="empty">No batches</div>'}</div>
    <div class="sec">Price history</div><div class="list" id="ph"><div class="empty">…</div></div>`;
  const on = (sel, fn) => { const x = $(sel); if (x) x.onclick = fn; };
  on('#d-edit', async () => { if (await ItemForm.open(it)) App.go(); });
  on('#d-price', async () => { if (await priceChange(it)) App.go(); });
  on('#d-adj', async () => { if (await stockAdjust(it)) App.go(); });
  api('items/price-history', { id }).then((r) => {
    $('#ph').innerHTML = r.rows.map((p) => `<div class="li"><div class="grow"><div class="t">${fmt(p.old_our)} → ${fmt(p.new_our)}</div>
      <div class="s">Label ${fmt(p.old_sell)} → ${fmt(p.new_sell)}${p.new_cost !== undefined ? ' · Cost ' + fmt(p.old_cost) + ' → ' + fmt(p.new_cost) : ''}</div></div>
      <div class="r small muted">${dt(p.created_at)}<br>${esc(p.user_name || '')}</div></div>`).join('') || '<div class="empty">No price changes</div>';
  }).catch(() => { $('#ph').innerHTML = '<div class="empty">Not available offline</div>'; });
}, { title: 'Item', back: true });

/* ---------- price change sheet ---------- */
function priceChange(it) {
  return new Promise((res) => {
    let done = false;
    const s = sheet(`<h2>${ic('tag')} Change price</h2><p class="muted">${esc(it.name)} · ${esc(it.code)} · stock ${fq(it.stock_qty)}</p>
      <div class="inrow">${it.cost_price !== undefined ? `<div class="f"><label>Cost price</label><input class="in" id="pc-cost" type="number" inputmode="decimal" value="${it.cost_price}"></div>` : ''}
        <div class="f"><label>Label price</label><input class="in" id="pc-sell" type="number" inputmode="decimal" value="${it.sell_price}"></div>
        <div class="f"><label>Our price</label><input class="in" id="pc-our" type="number" inputmode="decimal" value="${it.our_price}" autofocus></div></div>
      <label class="switch"><span>Apply new selling price to existing stock</span><input type="checkbox" id="pc-apply" checked></label>
      <button class="btn block" id="pc-ok">${ic('check')} Update price</button>`, { onClose: () => { if (!done) res(null); } });
    $('#pc-ok', s.el).onclick = async () => {
      try {
        const d = { id: it.id, sell_price: $('#pc-sell', s.el).value, our_price: $('#pc-our', s.el).value, apply_to_stock: $('#pc-apply', s.el).checked ? 1 : 0 };
        if ($('#pc-cost', s.el)) d.cost_price = $('#pc-cost', s.el).value;
        const r = await api('items/price-change', d);
        await Store.putItem(r.item);
        toast('Price updated', 'ok'); done = true; s.close(); res(r.item);
      } catch (e) { toast(e.message, 'err'); }
    };
  });
}

/* ---------- stock adjustment sheet ---------- */
const ADJ = { ADJ_IN: ['Add stock', 'in'], RETURN_IN: ['Customer return', 'in'], ADJ_OUT: ['Remove stock', 'out'], DAMAGE: ['Damaged', 'out'], EXPIRED: ['Expired', 'out'], OWN_USE: ['Own use', 'out'] };
function stockAdjust(it) {
  return new Promise((res) => {
    let done = false, type = 'ADJ_IN';
    const s = sheet(`<h2>${ic('layers')} Stock adjustment</h2><p class="muted">${esc(it.name)} · current stock <b>${fq(it.stock_qty)}</b></p>
      <div class="chips">${Object.entries(ADJ).map(([k, [n, d]]) => `<button class="chip ${k === type ? 'on' : ''}" data-t="${k}">${d === 'in' ? '＋' : '－'} ${n}</button>`).join('')}</div>
      ${(it.batches || []).length > 1 ? `<div class="f"><label>Batch</label><select class="in" id="sa-batch"><option value="">Auto</option>${it.batches.map((b) => `<option value="${b.id}">${esc(b.batch_no)} · ${fmt(b.our_price)} · qty ${fq(b.qty)}</option>`).join('')}</select></div>` : ''}
      <div class="f"><label>Quantity</label><input class="in" id="sa-qty" type="number" inputmode="decimal" autofocus></div>
      <div class="f"><label>Description / reason</label><input class="in" id="sa-desc" placeholder="e.g. Stock count correction"></div>
      <button class="btn block" id="sa-ok">${ic('check')} Save</button>`, { onClose: () => { if (!done) res(null); } });
    $$('.chip', s.el).forEach((c) => c.onclick = () => { type = c.dataset.t; $$('.chip', s.el).forEach((x) => x.classList.toggle('on', x === c)); });
    $('#sa-ok', s.el).onclick = async () => {
      try {
        const r = await api('items/adjust', { item_id: it.id, type, qty: $('#sa-qty', s.el).value, description: $('#sa-desc', s.el).value, batch_id: $('#sa-batch', s.el)?.value || 0 });
        await Store.putItem(r.item);
        toast('Stock updated', 'ok'); done = true; s.close(); res(r.item);
      } catch (e) { toast(e.message, 'err'); }
    };
  });
}

/* ---------- quick scan tools: price change & stock check ---------- */
function scanTool(el, { title, onItem }) {
  let ctl;
  el.innerHTML = `<div class="scanbox" id="sb" style="border-radius:18px"><div class="ctrl"><button class="ib" id="torch">${ic('torch')}</button></div><div class="msg">Starting camera…</div></div>
    <div class="ingrp mt"><input class="in" id="tq" placeholder="Or type code / name and press enter"><button class="ib" id="tgo">${ic('search')}</button></div>
    <div class="list mt" id="tl"></div>`;
  App.setTitle(title);
  const handle = async (code) => {
    const it = Store.findByCode(code);
    if (!it) {
      const list = Store.search(code, 20);
      if (!list.length) { beep(false); return toast('Item not found: ' + code, 'err'); }
      $('#tl').innerHTML = list.map((i) => `<div class="li" data-id="${i.id}"><div class="grow"><div class="t">${esc(i.name)}</div><div class="s">${esc(i.code)}</div></div><div class="r">${fmt(i.our_price)}</div></div>`).join('');
      return;
    }
    beep(); ctl && ctl.pause(99999);
    await onItem(it);
    ctl && ctl.pause(600);
  };
  $('#tl').onclick = (e) => { const li = e.target.closest('.li'); if (li) onItem(Store.items.get(+li.dataset.id)); };
  $('#tq').addEventListener('keydown', (e) => { if (e.key === 'Enter') { handle(e.target.value.trim()); e.target.value = ''; } });
  $('#tgo').onclick = () => { handle($('#tq').value.trim()); $('#tq').value = ''; };
  Scanner.start($('#sb'), handle).then((c) => { ctl = c; });
  $('#torch').onclick = () => ctl && ctl.torch();
}

App.route('/price', (el) => scanTool(el, { title: 'Scan & change price', onItem: (it) => priceChange(it) }), { perm: 'price_change', back: true });
App.route('/stock-check', (el) => scanTool(el, {
  title: 'Scan & adjust stock',
  onItem: (it) => App.can('stock_adjust') ? stockAdjust(it) : (location.hash = '#/item/' + it.id),
}), { back: true });
