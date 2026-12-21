/* GRN: receive stock with scanner, new prices create new batches */
'use strict';

App.route('/grn', async (el) => {
  const from = dshift(today(), -30), to = today();
  el.innerHTML = `<a class="btn block" href="#/grn/new">${ic('plus')} New GRN (receive stock)</a><div class="sec">Last 30 days</div><div class="list" id="gl">${loader()}</div>`;
  try {
    const r = await api('grn/list', { from, to });
    $('#gl').innerHTML = r.grns.map((g) => `<a class="li" href="#/grn/view/${g.id}"><div class="av c-green">${ic('truck')}</div>
      <div class="grow"><div class="t">${esc(g.grn_no)} · ${esc(g.supplier_name || 'No supplier')}</div><div class="s">${dt(g.created_at)} · ${g.lines_count} items${g.supplier_invoice ? ' · Inv ' + esc(g.supplier_invoice) : ''}</div></div>
      <div class="r">${fmt(g.total)}</div></a>`).join('') || '<div class="empty">No GRNs yet</div>';
  } catch (e) { $('#gl').innerHTML = `<div class="empty">${esc(e.message)}</div>`; }
}, { title: 'GRN', perm: 'grn', back: true });

App.route('/grn/view/:id', async (el, { id }) => {
  el.innerHTML = loader();
  const g = (await api('grn/get', { id })).grn;
  App.setTitle(g.grn_no);
  el.innerHTML = `<div class="card"><div class="row"><div class="grow"><b>${esc(g.supplier_name || 'No supplier')}</b><div class="small muted">${dt(g.created_at)}${g.supplier_invoice ? ' · Invoice ' + esc(g.supplier_invoice) : ''}</div></div>
    <div class="right"><div class="small muted">Total</div><b style="font-size:20px">${fmt(g.total)}</b></div></div>${g.note ? `<p class="small">${esc(g.note)}</p>` : ''}</div>
    <div class="list">${g.lines.map((l) => `<div class="li"><div class="grow"><div class="t">${esc(l.name)}</div>
      <div class="s">${esc(l.code)} · Batch ${esc(l.batch_no || '')} · Cost ${fmt(l.cost_price)} · Sell ${fmt(l.our_price)}</div></div>
      <div class="r">${fq(l.qty)}<div class="small muted">${fmt(l.line_total)}</div></div></div>`).join('')}</div>`;
}, { title: 'GRN', perm: 'grn', back: true });

App.route('/grn/new', async (el) => {
  const draft = Local.get('grn_draft', { supplier_id: '', supplier_invoice: '', note: '', lines: [] });
  let camOn = Local.get('grn_cam', true);
  let ctl = null;
  let suppliers = [];
  try { suppliers = (await api('suppliers/list')).suppliers; } catch (e) { toast('GRN needs internet to save', 'err'); }
  el.innerHTML = `
    <div class="card"><div class="inrow"><div class="f mb0"><label>Supplier</label><select class="in" id="g-sup"><option value="">— none —</option>
        ${suppliers.map((s) => `<option value="${s.id}" ${+draft.supplier_id === +s.id ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}<option value="new">＋ Add supplier…</option></select></div>
      <div class="f mb0"><label>Supplier invoice no</label><input class="in" id="g-inv" value="${esc(draft.supplier_invoice)}"></div></div></div>
    <div class="scanbox ${camOn ? '' : 'hide'}" id="sb" style="border-radius:18px;margin-bottom:10px"><div class="ctrl"><button class="ib" id="torch">${ic('torch')}</button></div><div class="msg">Starting camera…</div></div>
    <div class="inrow"><div class="ingrp"><input class="in" id="g-q" placeholder="Scan / type code or name"><button class="ib" id="g-go">${ic('search')}</button></div>
      <button class="ib" id="g-cam" style="height:48px;width:48px">${ic('camera')}</button></div>
    <div id="g-sugg" class="list mt" hidden></div>
    <div class="sec" id="g-head"></div><div id="g-lines"></div>
    <div class="f"><label>Note</label><input class="in" id="g-note" value="${esc(draft.note)}"></div>
    <button class="btn green block" id="g-save">${ic('check')} Save GRN &amp; update stock</button>`;
  const save = () => {
    draft.supplier_id = $('#g-sup').value === 'new' ? '' : $('#g-sup').value;
    draft.supplier_invoice = $('#g-inv').value; draft.note = $('#g-note').value;
    Local.set('grn_draft', draft);
  };
  const draw = () => {
    const tot = draft.lines.reduce((a, l) => a + num(l.qty) * num(l.cost_price), 0);
    $('#g-head').textContent = `${draft.lines.length} items · total cost ${fmt(tot)}`;
    $('#g-lines').innerHTML = draft.lines.map((l, i) => `<div class="card" style="padding:10px 12px">
      <div class="row"><div class="grow"><b>${esc(l.name)}</b><div class="small muted">${esc(l.code)} · stock ${fq(l.stock)}</div></div><button class="ib" data-rm="${i}">${ic('trash')}</button></div>
      <div class="grid4 mt" style="gap:6px">
        <div><label class="small muted">Qty</label><input class="in" data-i="${i}" data-k="qty" type="number" inputmode="decimal" value="${l.qty}"></div>
        <div><label class="small muted">Cost</label><input class="in" data-i="${i}" data-k="cost_price" type="number" inputmode="decimal" value="${l.cost_price}"></div>
        <div><label class="small muted">Label</label><input class="in" data-i="${i}" data-k="sell_price" type="number" inputmode="decimal" value="${l.sell_price}"></div>
        <div><label class="small muted">Our</label><input class="in" data-i="${i}" data-k="our_price" type="number" inputmode="decimal" value="${l.our_price}"></div></div>
      ${(num(l.cost_price) !== num(l.old_cost) || num(l.our_price) !== num(l.old_our)) ? `<div class="small mt"><span class="tag warn">New price → new batch</span> was cost ${fmt(l.old_cost)} / sell ${fmt(l.old_our)}</div>` : ''}
    </div>`).join('') || '<div class="empty">Scan items to receive</div>';
  };
  const add = (it) => {
    const ex = draft.lines.find((l) => l.item_id === it.id);
    if (ex) { ex.qty = r2(num(ex.qty) + 1); const i = draft.lines.indexOf(ex); draft.lines.splice(i, 1); draft.lines.unshift(ex); }
    else draft.lines.unshift({ item_id: it.id, code: it.code, name: it.name, stock: it.stock_qty, qty: 1,
      cost_price: num(it.cost_price), sell_price: num(it.sell_price), our_price: num(it.our_price), old_cost: num(it.cost_price), old_our: num(it.our_price) });
    save(); draw();
    setTimeout(() => { const q = $('#g-lines input[data-k="qty"]'); if (q && !camOn) q.select(); }, 50);
  };
  const onCode = async (code) => {
    if (!code) return;
    const it = Store.findByCode(code);
    if (it) { beep(); ctl && ctl.pause(900); return add(it); }
    const list = Store.search(code, 15);
    if (list.length && !/^\d{6,}$/.test(code)) {
      $('#g-sugg').hidden = false;
      $('#g-sugg').innerHTML = list.map((i) => `<div class="li" data-id="${i.id}"><div class="grow"><div class="t">${esc(i.name)}</div><div class="s">${esc(i.code)}</div></div></div>`).join('');
      return;
    }
    beep(false); ctl && ctl.pause(99999);
    if (App.can('items') && await confirmBox('New item', `Code ${code} not found. Create it now?`, 'Create item')) {
      const n = await ItemForm.open({ code });
      if (n) add(n);
    }
    ctl && ctl.pause(500);
  };
  $('#g-sugg').onclick = (e) => { const li = e.target.closest('.li'); if (li) { add(Store.items.get(+li.dataset.id)); $('#g-sugg').hidden = true; $('#g-q').value = ''; } };
  $('#g-q').addEventListener('keydown', (e) => { if (e.key === 'Enter') { onCode(e.target.value.trim()); e.target.value = ''; } });
  $('#g-go').onclick = () => { onCode($('#g-q').value.trim()); $('#g-q').value = ''; };
  $('#g-lines').addEventListener('input', (e) => { const t = e.target; if (t.dataset.k) { draft.lines[+t.dataset.i][t.dataset.k] = t.value; save(); } });
  $('#g-lines').addEventListener('change', () => draw());
  $('#g-lines').addEventListener('click', (e) => { const b = e.target.closest('[data-rm]'); if (b) { draft.lines.splice(+b.dataset.rm, 1); save(); draw(); } });
  ['#g-inv', '#g-note'].forEach((s) => $(s).oninput = save);
  $('#g-sup').onchange = async () => {
    if ($('#g-sup').value !== 'new') return save();
    const name = await promptBox('New supplier', { label: 'Supplier name' });
    if (!name) { $('#g-sup').value = ''; return; }
    try {
      const r = await api('suppliers/save', { name });
      $('#g-sup').insertAdjacentHTML('afterbegin', `<option value="${r.supplier.id}">${esc(r.supplier.name)}</option>`);
      $('#g-sup').value = r.supplier.id; save();
    } catch (e) { toast(e.message, 'err'); }
  };
  const startCam = async () => { ctl = await Scanner.start($('#sb'), onCode); };
  $('#g-cam').onclick = async () => { camOn = !camOn; Local.set('grn_cam', camOn); $('#sb').classList.toggle('hide', !camOn); if (camOn) startCam(); else { await Scanner.stop(); ctl = null; } };
  $('#torch').onclick = () => ctl && ctl.torch();
  if (camOn) startCam();
  $('#g-save').onclick = async () => {
    save();
    if (!draft.lines.length) return toast('Add items first', 'err');
    if (!(await confirmBox('Save GRN?', `${draft.lines.length} items will be added to stock.`, 'Save'))) return;
    try {
      const r = await api('grn/create', { supplier_id: draft.supplier_id, supplier_invoice: draft.supplier_invoice, note: draft.note,
        lines: draft.lines.map((l) => ({ item_id: l.item_id, qty: l.qty, cost_price: l.cost_price, sell_price: l.sell_price, our_price: l.our_price })) });
      Local.del('grn_draft');
      toast(`${r.grn.grn_no} saved`, 'ok');
      Store.pull(false).catch(() => {});
      location.hash = '#/grn/view/' + r.grn.id;
    } catch (e) { toast(e instanceof NetError ? 'No internet. GRN draft is kept – save when online.' : e.message, 'err'); }
  };
  draw();
}, { title: 'New GRN', perm: 'grn', back: true, nav: false });
