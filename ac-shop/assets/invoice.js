/* Invoice / quotation editor — modal based
 * State: lines[], pays[], customer. Hidden inputs are generated on submit. */
(function () {
  const D = window.INV, $ = s => document.querySelector(s), $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = n => (Math.round((+n || 0) * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const itemById = id => D.items.find(i => i.id === +id);
  const unitTxt = (c, u) => c + ' ' + (c == 1 ? u.replace(/s$/, '') : u).replace(/^./, x => x.toUpperCase());
  const ICON = {
    edit: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
    trash: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 15h10l1-15"/></svg>',
    shield: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/></svg>',
    wrench: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>',
  };

  const lines = (D.lines || []).map(l => ({ ...l, warr: l.warr || [], plan: l.plan || [], serials: l.serials || [] }));
  const pays = (D.pays || []).slice();
  let customer = D.customer || null;

  /* ================= modal helpers ================= */
  function openModal(id) {
    const m = document.getElementById(id);
    m.classList.add('open'); m.setAttribute('aria-hidden', 'false'); document.body.classList.add('modal-open');
    setTimeout(() => { const f = m.querySelector('[autofocus], .modal-search input, .modal-b input:not([type=hidden]):not([type=checkbox]):not([type=radio])'); if (f && window.innerWidth > 700) f.focus(); }, 60);
  }
  function closeModal(id) {
    const m = typeof id === 'string' ? document.getElementById(id) : id;
    m.classList.remove('open'); m.setAttribute('aria-hidden', 'true');
    if (!$('.modal.open')) document.body.classList.remove('modal-open');
  }
  $$('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-close]')) closeModal(m); });
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { const m = $$('.modal.open').pop(); if (m) closeModal(m); } });

  /* ================= customer ================= */
  function renderCustomer() {
    $('#customer_id').value = customer ? customer.id : '';
    $('#cust-box').innerHTML = customer
      ? `<div class="cust-card"><span class="avatar">${esc(customer.name[0] || '?').toUpperCase()}</span>
           <div class="grow"><b>${esc(customer.name)}</b><small>${esc(customer.mobile || 'No mobile')}${customer.address ? ' · ' + esc(customer.address) : ''}</small>${customer.remark ? `<small>${esc(customer.remark)}</small>` : ''}</div>
           <button type="button" class="btn sm ghost" id="cust-edit" title="Edit">${ICON.edit}</button>
           <button type="button" class="btn sm ghost danger" id="cust-remove" title="Remove">${ICON.trash}</button></div>`
      : `<div class="cust-card empty-c"><span class="avatar" style="background:var(--grey-soft);color:var(--ink-3)">?</span><div class="grow"><b>Walk-in customer</b><small>Select an existing customer or create a new one</small></div></div>`;
    if (customer) {
      $('#cust-edit').onclick = () => openCustomer('new', customer);
      $('#cust-remove').onclick = () => { customer = null; renderCustomer(); };
    }
  }
  function custTab(t) {
    $$('#m-cust [data-ctab]').forEach(a => a.classList.toggle('on', a.dataset.ctab === t));
    $$('#m-cust [data-cpane]').forEach(p => p.hidden = p.dataset.cpane !== t);
  }
  function openCustomer(tab, c) {
    custTab(tab);
    $('#cf-err').textContent = '';
    $('#cf-id').value = c ? c.id : '';
    $('#cf-name').value = c ? c.name || '' : ''; $('#cf-mobile').value = c ? c.mobile || '' : '';
    $('#cf-address').value = c ? c.address || '' : ''; $('#cf-remark').value = c ? c.remark || '' : '';
    $('#cf-save').textContent = c ? 'Update customer' : 'Save customer';
    if (tab === 'search') { $('#cust-q').value = ''; searchCustomers(''); }
    openModal('m-cust');
    setTimeout(() => (tab === 'search' ? $('#cust-q') : $('#cf-name')).focus(), 80);
  }
  $$('[data-cust-open]').forEach(b => b.onclick = () => openCustomer(b.dataset.custOpen, null));
  $$('#m-cust [data-ctab]').forEach(a => a.onclick = e => { e.preventDefault(); custTab(a.dataset.ctab); if (a.dataset.ctab === 'new' && !$('#cf-id').value) $('#cf-name').value = $('#cust-q').value.replace(/^\d+$/, ''); });
  let ct;
  async function searchCustomers(q) {
    const r = await fetch(window.APP_BASE + '/api/customers?q=' + encodeURIComponent(q), { credentials: 'same-origin' });
    const list = await r.json();
    $('#cust-results').innerHTML = list.length
      ? list.map(c => `<button type="button" class="pick" data-c='${esc(JSON.stringify(c))}'><span class="avatar">${esc((c.name || '?')[0]).toUpperCase()}</span><span class="grow"><b>${esc(c.name)}</b><small>${esc(c.mobile || '')} ${esc(c.address || '')}</small></span></button>`).join('')
      : `<div class="empty" style="padding:20px">No customer found.<br><button type="button" class="btn sm mt" id="cust-new-from-search">+ Create “${esc(q)}”</button></div>`;
    const nb = $('#cust-new-from-search');
    if (nb) nb.onclick = () => { custTab('new'); if (/^[\d +]+$/.test(q)) $('#cf-mobile').value = q; else $('#cf-name').value = q; $('#cf-name').focus(); };
  }
  $('#cust-q').addEventListener('input', e => { clearTimeout(ct); ct = setTimeout(() => searchCustomers(e.target.value.trim()), 200); });
  $('#cust-results').addEventListener('click', e => { const b = e.target.closest('[data-c]'); if (b) { customer = JSON.parse(b.dataset.c); renderCustomer(); closeModal('m-cust'); } });
  $('#cf-save').onclick = async () => {
    const fd = new FormData();
    fd.append('_csrf', window.CSRF); fd.append('id', $('#cf-id').value);
    fd.append('name', $('#cf-name').value.trim()); fd.append('mobile', $('#cf-mobile').value.trim());
    fd.append('address', $('#cf-address').value.trim()); fd.append('remark', $('#cf-remark').value.trim());
    if (!$('#cf-name').value.trim()) { $('#cf-err').textContent = 'Customer name is required.'; $('#cf-name').focus(); return; }
    $('#cf-save').disabled = true;
    try {
      const r = await fetch(window.APP_BASE + '/api/customer-save', { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      if (j.error) { $('#cf-err').textContent = j.error; return; }
      customer = j; renderCustomer(); closeModal('m-cust');
    } catch (err) { $('#cf-err').textContent = 'Could not save — check your connection.'; }
    finally { $('#cf-save').disabled = false; }
  };

  /* ================= item picker ================= */
  let pickType = 0;
  const tchips = $('#pick-types');
  if (tchips) {
    tchips.innerHTML = '<a href="#" data-t="0" class="on">All</a>' + (D.types || []).map(t => `<a href="#" data-t="${t.id}">${esc(t.name)}</a>`).join('');
    tchips.addEventListener('click', e => { const a = e.target.closest('[data-t]'); if (!a) return; e.preventDefault(); pickType = +a.dataset.t; $$('#pick-types a').forEach(x => x.classList.toggle('on', x === a)); renderPick(); });
  }
  function renderPick() {
    const q = $('#pick-q').value.trim().toLowerCase();
    const tf = pickType;
    const list = D.items.filter(i => (!tf || i.type === tf) && (!q || i.name.toLowerCase().includes(q) || i.code.toLowerCase().includes(q) || i.serials.some(s => s.toLowerCase() === q))).slice(0, 80);
    $('#pick-list').innerHTML = list.length ? list.map(i => `
      <button type="button" class="pick" data-id="${i.id}">
        <span class="grow"><b>${esc(i.name)}</b><small>${esc(i.code)}${i.warranties.length ? ' · ' + i.warranties.length + ' warrant' + (i.warranties.length > 1 ? 'ies' : 'y') : ''}${i.plan.length ? ' · ' + i.plan.length + ' services' : ''}</small></span>
        <span class="tr"><b>${fmt(i.price)}</b>${i.service ? '<small>service</small>' : `<small class="${i.stock <= 0 ? 'text-red' : ''}">stock ${i.stock}${i.unit ? ' ' + esc(i.unit) : ''}</small>`}</span></button>`).join('')
      : '<div class="empty">No item found. Use “Custom item”.</div>';
  }
  $('#btn-add-item').onclick = () => { $('#pick-q').value = ''; renderPick(); openModal('m-pick'); };
  $('#pick-q').addEventListener('input', renderPick);
  $('#pick-q').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const f = $('#pick-list [data-id]'); if (f) f.click(); } });
  $('#pick-list').addEventListener('click', e => {
    const b = e.target.closest('[data-id]'); if (!b) return;
    closeModal('m-pick');
    pickItem(itemById(b.dataset.id), $('#pick-q').value.trim().toLowerCase());
  });
  function customLine(name) { openLine(-1, { item_id: 0, item_code: '', name: name || '', description: '', qty: 1, unit_price: 0, cost_price: 0, discount_type: 'amount', discount_value: 0, serials: [], warr: [], plan: [] }); }
  function pickItem(it, q) {
    const scanned = it.serials.find(s => s.toLowerCase() === q);
    openLine(-1, {
      item_id: it.id, item_code: it.code, name: it.name, description: it.desc, qty: 1, unit_price: it.price, cost_price: it.cost, unit: it.unit || '',
      discount_type: 'amount', discount_value: 0, serials: scanned ? [scanned] : [],
      warr: it.warranties.map(wid => { const w = D.warranties.find(x => x.id === wid); return w ? { wid: w.id, name: w.name, count: w.count, unit: w.unit } : null; }).filter(Boolean),
      plan: JSON.parse(JSON.stringify(it.plan)),
    });
  }
  $('#pick-custom').onclick = () => { closeModal('m-pick'); customLine($('#pick-q').value.trim()); };

  /* ---- desktop quick add: search box with dropdown in the Items header ---- */
  const qa = $('#qa-q'), qaList = $('#qa-list');
  if (qa) {
    let qaItems = [];
    const qaClose = () => qaList.classList.toggle('open', false);
    const qaRender = () => {
      const q = qa.value.trim().toLowerCase();
      if (!q) { qaClose(); return; }
      const words = q.split(/\s+/);
      qaItems = D.items.filter(i => words.every(w => (i.name + ' ' + i.code).toLowerCase().includes(w)) || i.serials.some(s => s.toLowerCase() === q)).slice(0, 12);
      qaList.innerHTML = qaItems.map((i, k) => `<li data-k="${k}" class="${k === 0 ? 'act' : ''}"><span class="t"><b>${esc(i.name)}</b><small>${esc(i.code)}${i.serials.some(s => s.toLowerCase() === q) ? ' · serial ' + esc(q.toUpperCase()) : ''}</small></span>
        <span class="r"><b>${fmt(i.price)}</b><small class="${!i.service && i.stock <= 0 ? 'text-red' : ''}">${i.service ? 'service' : 'stock ' + i.stock + (i.unit ? ' ' + esc(i.unit) : '')}</small></span></li>`).join('')
        + `<li data-k="custom" class="qa-custom ${qaItems.length ? '' : 'act'}">+ Custom item “${esc(qa.value.trim())}”</li>`;
      qaList.classList.toggle('open', true);
    };
    const qaPick = k => {
      const q = qa.value.trim();
      qaClose(); qa.value = '';
      if (k === 'custom') customLine(q); else pickItem(qaItems[k], q.toLowerCase());
    };
    qa.addEventListener('input', qaRender);
    qa.addEventListener('keydown', e => {
      const lis = $$('#qa-list li');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (!lis.length) return;
        let i = lis.findIndex(x => x.classList.contains('act'));
        i = e.key === 'ArrowDown' ? Math.min(i + 1, lis.length - 1) : Math.max(i - 1, 0);
        lis.forEach((x, j) => x.classList.toggle('act', j === i)); lis[i].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter') {
        e.preventDefault(); const a = $('#qa-list li.act'); if (a && qa.value.trim()) qaPick(a.dataset.k === 'custom' ? 'custom' : +a.dataset.k);
      } else if (e.key === 'Escape') { qaClose(); }
    });
    qaList.addEventListener('mousedown', e => e.preventDefault());
    qaList.addEventListener('click', e => { const li = e.target.closest('li'); if (li) qaPick(li.dataset.k === 'custom' ? 'custom' : +li.dataset.k); });
    qa.addEventListener('blur', () => setTimeout(qaClose, 120));
    qa.addEventListener('focus', () => { if (qa.value.trim()) qaRender(); });
  }

  /* ================= document type (Unit + Service, Repair, New AC ...) & printed terms ================= */
  const termsEl = $('#doc_terms'), validEl = document.querySelector('[name=valid_days]');
  let termsEdited = !!D.termsEdited, lastAuto = '';
  const kindNow = () => (document.querySelector('[name=doc_kind]:checked') || {}).value;
  function fillTerms() {
    const k = D.kinds && D.kinds[kindNow()]; if (!k) return;
    $('#kind-title').innerHTML = 'Printed as <b>' + esc(k.title) + '</b>';
    if (!termsEl || (termsEdited && termsEl.value.trim() !== '')) return;
    lastAuto = k.terms.split('{validity_days}').join(validEl ? (validEl.value || '14') : '14');
    termsEl.value = lastAuto;
  }
  if (termsEl) {
    termsEl.addEventListener('input', () => { termsEdited = termsEl.value !== lastAuto; });
    $$('[name=doc_kind]').forEach(r => r.addEventListener('change', () => { if (termsEl.value === lastAuto || !termsEl.value.trim()) termsEdited = false; fillTerms(); }));
    if (validEl) validEl.addEventListener('input', () => { if (!termsEdited) fillTerms(); });
    if (termsEdited && !termsEl.value.trim()) termsEdited = false;
    fillTerms();
  }

  /* ================= line modal ================= */
  let editIdx = -1, draft = null;
  const warrSel = $('#ml-warr-add');
  warrSel.innerHTML = '<option value="">+ Add warranty type…</option>' + D.warranties.map(w => `<option value="${w.id}">${esc(w.name)} (${unitTxt(w.count, w.unit)})</option>`).join('');

  function lineCalc(l) {
    const g = (+l.qty || 0) * (+l.unit_price || 0), dv = +l.discount_value || 0;
    const d = l.discount_type === 'percent' ? g * Math.min(dv, 100) / 100 : Math.min(dv, g);
    return { gross: g, disc: d, total: g - d };
  }
  function openLine(idx, data) {
    editIdx = idx;
    draft = JSON.parse(JSON.stringify(data));
    const it = draft.item_id ? itemById(draft.item_id) : null;
    $('#ml-title').textContent = it ? it.name : 'Custom item';
    $('#ml-sub').textContent = it ? (it.service ? `${it.code} · service item (no stock)` : `${it.code} · stock ${it.stock}${it.unit ? ' ' + it.unit : ''}${it.serial ? ' · serial tracked' : ''}`) : 'Not linked to stock';
    $('#ml-serial-wrap').style.display = it && it.service ? 'none' : '';
    $('#ml-name').value = draft.name; $('#ml-desc').value = draft.description || '';
    $('#ml-qty').value = draft.qty; $('#ml-price').value = draft.unit_price;
    $('#ml-dv').value = draft.discount_value || 0; $('#ml-dt').value = draft.discount_type || 'amount';
    // serials
    const box = $('#ml-serials');
    if (it && it.serial) {
      const picked = new Set(draft.serials);
      const inList = it.serials || [];   // in-stock serials (+ the ones already on this invoice)
      box.style.display = '';
      box.innerHTML = inList.length ? inList.map(s => `<label><input type="checkbox" value="${esc(s)}" ${picked.has(s) ? 'checked' : ''}> ${esc(s)}</label>`).join('') : '<span class="muted">No serial numbers in stock</span>';
      $('#ml-sertext').value = draft.serials.filter(s => !inList.includes(s)).join(', ');
      $('#ml-sertext-l').innerHTML = 'Other serial nos <span class="opt">(comma separated, optional)</span>';
    } else {
      box.style.display = 'none'; box.innerHTML = '';
      $('#ml-sertext').value = draft.serials.join(', ');
      $('#ml-sertext-l').innerHTML = 'Serial nos <span class="opt">(comma separated, optional)</span>';
    }
    renderWarr(); renderPlan(); updAmount();
    $('#ml-save').textContent = idx < 0 ? 'Add to ' + D.type : 'Update item';
    openModal('m-line');
    // stock item: jump to qty; custom item without a name: name first
    if (window.innerWidth > 700) setTimeout(() => { const f = draft.name ? $('#ml-qty') : $('#ml-name'); f.focus(); if (f.select) f.select(); }, 90);
  }
  // Enter in a single-line field of the item modal = Add / Update
  $('#m-line').addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('input:not([type=checkbox]):not([type=radio])') && !e.target.closest('#ml-warr, #ml-plan')) { e.preventDefault(); $('#ml-save').click(); }
  });
  function updAmount() {
    const c = lineCalc({ qty: $('#ml-qty').value, unit_price: $('#ml-price').value, discount_value: $('#ml-dv').value, discount_type: $('#ml-dt').value });
    $('#ml-amount').innerHTML = window.CURRENCY + ' ' + fmt(c.total) + (c.disc > 0 ? ` <small class="muted">(−${fmt(c.disc)})</small>` : '');
  }
  ['#ml-qty', '#ml-price', '#ml-dv'].forEach(s => $(s).addEventListener('input', updAmount));
  $('#ml-dt').addEventListener('change', updAmount);
  $('#ml-serials').addEventListener('change', () => { const n = $$('#ml-serials input:checked').length; if (n > 0) { $('#ml-qty').value = n; updAmount(); } });

  // warranties — 3 quick options (Compressor / Unit / PCB-Inverter) + custom; periods editable below
  const WQ = [
    { k: 'pcb', label: 'PCB / Inverter', re: /pcb|inverter|board/i, name: 'PCB / Inverter warranty', count: 2, unit: 'years' },
    { k: 'comp', label: 'Compressor', re: /compressor/i, name: 'Compressor warranty', count: 5, unit: 'years' },
    { k: 'unit', label: 'Unit', re: /unit|general/i, name: 'Unit warranty', count: 1, unit: 'years' },
  ];
  const wqKind = name => (WQ.find(q => q.re.test(name || '')) || {}).k;
  WQ.forEach(q => { const t = D.warranties.find(w => q.re.test(w.name) && wqKind(w.name) === q.k); if (t) { q.wid = t.id; q.name = t.name; q.count = t.count; q.unit = t.unit; } });
  function renderWQ() {
    const on = new Set(draft.warr.map(w => wqKind(w.name)));
    $('#ml-wq').innerHTML = ['comp', 'unit', 'pcb'].map(k => { const q = WQ.find(x => x.k === k);
      return `<button type="button" class="wq-b ${on.has(k) ? 'on' : ''}" data-k="${k}"><span class="wq-tick">${on.has(k) ? '✓' : '+'}</span><b>${q.label}</b><small>${unitTxt(q.count, q.unit)}</small></button>`; }).join('')
      + `<button type="button" class="wq-b custom" data-k="custom"><span class="wq-tick">+</span><b>Custom</b><small>any name / period</small></button>`;
  }
  $('#ml-wq').addEventListener('click', e => {
    const b = e.target.closest('.wq-b'); if (!b) return;
    if (b.dataset.k === 'custom') { $('#ml-warr-custom').click(); return; }
    const q = WQ.find(x => x.k === b.dataset.k), i = draft.warr.findIndex(w => wqKind(w.name) === q.k);
    if (i >= 0) draft.warr.splice(i, 1); else draft.warr.push({ wid: q.wid || null, name: q.name, count: q.count, unit: q.unit });
    renderWarr();
  });
  function renderWarr() {
    renderWQ();
    const box = $('#ml-warr');
    box.innerHTML = draft.warr.length ? draft.warr.map((w, i) => `
      <div class="warr-row" data-i="${i}">
        <input type="text" class="w-name" value="${esc(w.name)}" placeholder="Warranty name">
        <input type="number" class="w-count" min="1" value="${w.count}">
        <select class="w-unit">${['days', 'weeks', 'months', 'years'].map(u => `<option value="${u}" ${w.unit === u ? 'selected' : ''}>${u[0].toUpperCase() + u.slice(1)}</option>`).join('')}</select>
        <button type="button" class="btn sm ghost danger w-rm" title="Remove">${ICON.trash}</button>
      </div>`).join('') : '<div class="muted" style="padding:6px 0 10px">No warranty on this item.</div>';
  }
  $('#ml-warr').addEventListener('input', e => {
    const r = e.target.closest('.warr-row'); if (!r) return;
    const w = draft.warr[+r.dataset.i];
    if (e.target.matches('.w-name')) { w.name = e.target.value; renderWQ(); }
    if (e.target.matches('.w-count')) w.count = Math.max(1, +e.target.value || 1);
  });
  $('#ml-warr').addEventListener('change', e => { const r = e.target.closest('.warr-row'); if (r && e.target.matches('.w-unit')) draft.warr[+r.dataset.i].unit = e.target.value; });
  $('#ml-warr').addEventListener('click', e => { const b = e.target.closest('.w-rm'); if (b) { draft.warr.splice(+b.closest('.warr-row').dataset.i, 1); renderWarr(); } });
  warrSel.addEventListener('change', () => {
    const w = D.warranties.find(x => x.id === +warrSel.value);
    if (w) draft.warr.push({ wid: w.id, name: w.name, count: w.count, unit: w.unit });
    warrSel.value = ''; renderWarr();
  });
  $('#ml-warr-custom').onclick = () => { draft.warr.push({ wid: null, name: '', count: 1, unit: 'years' }); renderWarr(); const n = $$('#ml-warr .w-name').pop(); if (n) n.focus(); };

  // service plan
  function renderPlan() {
    $('#ml-plan').innerHTML = draft.plan.length ? draft.plan.map((p, i) => `
      <div class="svc" data-i="${i}"><input type="text" class="p-l" value="${esc(p.label)}" placeholder="Label"><input type="number" class="p-m" min="1" value="${p.months || ''}" placeholder="Months"><label class="check"><input type="checkbox" class="p-f" ${p.free !== false ? 'checked' : ''}> Free</label><button type="button" class="btn sm ghost danger p-rm">${ICON.trash}</button></div>`).join('')
      : '<div class="muted" style="padding:6px 0 10px">No service plan.</div>';
  }
  $('#ml-plan').addEventListener('input', e => {
    const r = e.target.closest('.svc'); if (!r) return; const p = draft.plan[+r.dataset.i];
    if (e.target.matches('.p-l')) p.label = e.target.value;
    if (e.target.matches('.p-m')) p.months = +e.target.value || 0;
  });
  $('#ml-plan').addEventListener('change', e => { const r = e.target.closest('.svc'); if (r && e.target.matches('.p-f')) draft.plan[+r.dataset.i].free = e.target.checked; });
  $('#ml-plan').addEventListener('click', e => { const b = e.target.closest('.p-rm'); if (b) { draft.plan.splice(+b.closest('.svc').dataset.i, 1); renderPlan(); } });
  $('#ml-p-add').onclick = () => { const last = draft.plan[draft.plan.length - 1]; draft.plan.push({ label: 'Service ' + (draft.plan.length + 1), months: last ? last.months + 3 : 3, free: true }); renderPlan(); };
  $('#ml-p-clear').onclick = () => { draft.plan = []; renderPlan(); };
  $('#ml-g-go').onclick = () => {
    const ev = +$('#ml-g-every').value || 0, c = +$('#ml-g-count').value || 0;
    draft.plan = []; for (let k = 1; k <= c; k++) draft.plan.push({ label: 'Service ' + k, months: ev * k, free: true }); renderPlan();
  };

  $('#ml-save').onclick = () => {
    const name = $('#ml-name').value.trim(), qty = +$('#ml-qty').value || 0;
    if (!name) { $('#ml-name').focus(); $('#ml-name').classList.add('err'); return; }
    if (qty <= 0) { $('#ml-qty').focus(); $('#ml-qty').classList.add('err'); return; }
    const it = draft.item_id ? itemById(draft.item_id) : null;
    const checked = $$('#ml-serials input:checked').map(i => i.value);
    const extra = $('#ml-sertext').value.split(/[,;\n]+/).map(s => s.trim()).filter(Boolean);
    if (it && it.serial && D.type === 'invoice' && checked.length && checked.length !== qty) {
      alert(`Qty is ${qty} but ${checked.length} serial number(s) are ticked. They must match.`); return;
    }
    const bad = draft.warr.find(w => !w.name.trim());
    if (bad) { alert('Enter a name for each warranty, or remove the empty one.'); return; }
    Object.assign(draft, {
      name, description: $('#ml-desc').value.trim(), qty, unit_price: +$('#ml-price').value || 0,
      discount_value: +$('#ml-dv').value || 0, discount_type: $('#ml-dt').value,
      serials: Array.from(new Set([...checked, ...extra])), plan: draft.plan.filter(p => p.months > 0),
    });
    if (editIdx < 0) lines.push(draft); else lines[editIdx] = draft;
    closeModal('m-line'); renderLines(); if (qa && window.innerWidth > 1023) setTimeout(() => qa.focus(), 120);
  };
  $$('#m-line input').forEach(i => i.addEventListener('input', () => i.classList.remove('err')));

  /* ================= lines table ================= */
  function renderLines() {
    const box = $('#lines-box');
    if (!lines.length) {
      box.innerHTML = `<div class="empty"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="opacity:.5;margin:0 auto 8px;display:block"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>No items yet.<br><button type="button" class="btn primary mt" id="empty-add">+ Add item</button></div>`;
      $('#empty-add').onclick = () => $('#btn-add-item').click();
    } else {
      box.innerHTML = `<div class="table-wrap"><table class="tbl cards inv-lines"><thead><tr><th style="width:34px">#</th><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Discount</th><th class="num">Amount</th><th></th></tr></thead><tbody>` +
        lines.map((l, i) => {
          const c = lineCalc(l);
          return `<tr>
            <td data-l="#" class="only-d-cell">${i + 1}</td>
            <td class="t-main"><b>${esc(l.name)}</b>${l.item_code ? `<small>${esc(l.item_code)}${l.item_id ? '' : ''}</small>` : '<small>Custom item</small>'}
              ${l.description ? `<small>${esc(l.description)}</small>` : ''}
              ${l.serials.length ? `<small>S/N: <b>${esc(l.serials.join(', '))}</b></small>` : ''}
              <div class="tags">${l.warr.map(w => `<span class="tag blue">${ICON.shield} ${esc(w.name)} · ${unitTxt(w.count, w.unit)}</span>`).join('')}
              ${l.plan.length ? `<span class="tag green">${ICON.wrench} ${l.plan.length} service${l.plan.length > 1 ? 's' : ''}: ${l.plan.map(p => p.months + 'm').join(', ')}</span>` : ''}</div></td>
            <td data-l="Qty" class="num">${+l.qty}${l.unit ? ' <small>' + esc(l.unit) + '</small>' : ''}</td>
            <td data-l="Price" class="num">${fmt(l.unit_price)}</td>
            <td data-l="Discount" class="num"><span>${c.disc > 0 ? fmt(c.disc) + (l.discount_type === 'percent' ? ` <small>(${+l.discount_value}%)</small>` : '') : '-'}</span></td>
            <td data-l="Amount" class="num b">${fmt(c.total)}</td>
            <td class="acts"><button type="button" class="btn sm" data-edit="${i}" title="Edit item, warranties &amp; services">${ICON.edit}<span class="only-m-inline">Edit</span></button> <button type="button" class="btn sm ghost danger" data-del="${i}" title="Remove">${ICON.trash}</button></td>
          </tr>`;
        }).join('') + '</tbody></table></div>';
    }
    $('#line-count').textContent = lines.length ? '(' + lines.length + ')' : '';
    recalc();
  }
  $('#lines-box').addEventListener('click', e => {
    const ed = e.target.closest('[data-edit]'), del = e.target.closest('[data-del]');
    if (ed) openLine(+ed.dataset.edit, lines[+ed.dataset.edit]);
    if (del && confirm('Remove “' + lines[+del.dataset.del].name + '”?')) { lines.splice(+del.dataset.del, 1); renderLines(); }
  });

  /* ================= payments ================= */
  const payBox = $('#pays-box');
  let payIdx = -1;
  const refLabel = { cash: 'Reference', card: 'Card / approval no', bank: 'Bank & transfer reference', cheque: 'Cheque no & bank' };
  function payMethod() { const r = $('#m-pay input[name=mp_method]:checked'); return r ? r.value : 'cash'; }
  function updPayMethod() { const m = payMethod(); $('#mp-chq-w').style.display = m === 'cheque' ? '' : 'none'; $('#mp-ref-l').textContent = refLabel[m]; }
  function openPay(idx) {
    payIdx = idx;
    const p = idx >= 0 ? pays[idx] : { method: 'cash', amount: Math.max(0, lastTotal - paidSum()).toFixed(2), paid_date: D.today, reference: '', cheque_date: '', remark: '' };
    $$('#m-pay input[name=mp_method]').forEach(r => r.checked = r.value === p.method);
    $('#mp-amount').value = p.amount; $('#mp-date').value = p.paid_date || D.today;
    $('#mp-ref').value = p.reference || ''; $('#mp-chq').value = p.cheque_date || ''; $('#mp-remark').value = p.remark || '';
    $('#mp-title').textContent = idx >= 0 ? 'Edit payment' : 'Add payment';
    const other = paidSum() - (idx >= 0 ? +pays[idx].amount : 0);
    $('#mp-bal').textContent = 'Balance to pay: ' + fmt(lastTotal - other);
    updPayMethod(); openModal('m-pay');
  }
  function renderPays() {
    if (!payBox) return;
    payBox.innerHTML = pays.length
      ? `<table class="tbl cards"><thead><tr><th>Method</th><th>Date</th><th>Reference / remark</th><th class="num">Amount</th><th></th></tr></thead><tbody>` +
        pays.map((p, i) => `<tr><td class="t-main"><b>${esc(D.methods[p.method])}</b></td><td data-l="Date">${esc(p.paid_date || '')}</td>
          <td data-l="Reference">${esc(p.reference || '')}${p.cheque_date ? ` <small>(chq ${esc(p.cheque_date)})</small>` : ''}${p.remark ? `<br><small>${esc(p.remark)}</small>` : ''}</td>
          <td data-l="Amount" class="num b">${fmt(p.amount)}</td>
          <td class="acts"><button type="button" class="btn sm" data-pedit="${i}">${ICON.edit}</button> <button type="button" class="btn sm ghost danger" data-pdel="${i}">${ICON.trash}</button></td></tr>`).join('') + '</tbody></table>'
      : '<div class="empty" style="padding:22px">No payments added. Use “Add payment” for cash, card, bank transfer or cheque.</div>';
    recalc();
  }
  if (payBox) {
    $('#btn-add-pay').onclick = () => openPay(-1);
    $$('#m-pay input[name=mp_method]').forEach(r => r.addEventListener('change', updPayMethod));
    payBox.addEventListener('click', e => {
      const ed = e.target.closest('[data-pedit]'), del = e.target.closest('[data-pdel]');
      if (ed) openPay(+ed.dataset.pedit);
      if (del && confirm('Remove this payment?')) { pays.splice(+del.dataset.pdel, 1); renderPays(); }
    });
    $('#mp-save').onclick = () => {
      const amt = +$('#mp-amount').value || 0;
      if (!amt) { $('#mp-amount').focus(); $('#mp-amount').classList.add('err'); return; }
      const p = { method: payMethod(), amount: amt, paid_date: $('#mp-date').value || D.today, reference: $('#mp-ref').value.trim(), cheque_date: payMethod() === 'cheque' ? $('#mp-chq').value : '', remark: $('#mp-remark').value.trim() };
      if (payIdx < 0) pays.push(p); else pays[payIdx] = p;
      closeModal('m-pay'); renderPays();
    };
  }

  /* ================= totals ================= */
  let lastTotal = 0;
  const paidSum = () => pays.reduce((a, p) => a + (+p.amount || 0), 0);
  function recalc() {
    let sub = 0, ld = 0;
    lines.forEach(l => { const c = lineCalc(l); sub += c.gross; ld += c.disc; });
    const net = sub - ld, dv = +$('#disc_value').value || 0, dt = $('#disc_type').value;
    const da = dt === 'percent' ? net * Math.min(dv, 100) / 100 : Math.min(dv, net);
    lastTotal = Math.round((net - da) * 100) / 100;
    $('#t-sub').textContent = fmt(sub);
    $('#t-ldisc').textContent = '-' + fmt(ld);
    $('#t-disc').textContent = '-' + fmt(da);
    $('#t-total').textContent = window.CURRENCY + ' ' + fmt(lastTotal);
    $('#bar-total').textContent = window.CURRENCY + ' ' + fmt(lastTotal);
    if (payBox) {
      const pd = paidSum();
      $('#t-paid').textContent = fmt(pd);
      const b = $('#t-bal'); b.textContent = fmt(lastTotal - pd); b.className = lastTotal - pd > 0.001 ? 'text-red' : 'text-green';
    }
  }
  $('#disc_value').addEventListener('input', recalc);
  $('#disc_type').addEventListener('change', recalc);

  /* ================= submit: build hidden inputs ================= */
  $('#invform').addEventListener('submit', e => {
    if (!lines.length) { e.preventDefault(); alert('Add at least one item.'); $('#btn-add-item').click(); return; }
    const h = $('#hidden-lines'); h.innerHTML = '';
    const add = (name, value) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = name; i.value = value ?? ''; h.appendChild(i); };
    lines.forEach((l, i) => {
      const it = l.item_id ? itemById(l.item_id) : null;
      const inStock = it && it.serial ? l.serials.filter(s => it.serials.includes(s)) : [];
      const other = l.serials.filter(s => !inStock.includes(s));
      add(`line[${i}][item_id]`, l.item_id || 0); add(`line[${i}][item_code]`, l.item_code || '');
      add(`line[${i}][name]`, l.name); add(`line[${i}][description]`, l.description || '');
      add(`line[${i}][qty]`, l.qty); add(`line[${i}][unit_price]`, l.unit_price); add(`line[${i}][cost_price]`, l.cost_price || 0); add(`line[${i}][unit]`, l.unit || (it ? it.unit : '') || '');
      add(`line[${i}][discount_value]`, l.discount_value || 0); add(`line[${i}][discount_type]`, l.discount_type || 'amount');
      inStock.forEach(s => add(`line[${i}][serials][]`, s));
      add(`line[${i}][serial_text]`, other.join(', '));
      add(`line[${i}][warr]`, JSON.stringify(l.warr));
      add(`line[${i}][plan]`, JSON.stringify(l.plan));
    });
    pays.forEach((p, i) => Object.entries(p).forEach(([k, v]) => add(`pay[${i}][${k}]`, v)));
  });

  /* ================= items from a job ================= */
  const jobInput = $('#job_id');
  function lineFromJobItem(ji) {
    const it = ji.item_id ? itemById(ji.item_id) : null;
    return {
      item_id: it ? it.id : 0, item_code: it ? it.code : '', name: ji.name, description: ji.description || '', qty: ji.qty, unit_price: ji.unit_price,
      cost_price: it ? it.cost : 0, unit: it ? it.unit : '', discount_type: 'amount', discount_value: 0, serials: [],
      warr: it ? it.warranties.map(wid => { const w = D.warranties.find(x => x.id === wid); return w ? { wid: w.id, name: w.name, count: w.count, unit: w.unit } : null; }).filter(Boolean) : [],
      plan: it ? JSON.parse(JSON.stringify(it.plan)) : [],
    };
  }
  function renderJobChip() {
    const box = $('#job-chip'); if (!box || !jobInput) return;
    const j = (D.jobs || []).find(x => x.id === +jobInput.value);
    box.innerHTML = j ? `<div class="job-chip"><span><b>${esc(j.no)}</b> · ${esc(j.title)}${j.tp ? ' · ' + esc(j.tp) : ''}</span><button type="button" class="btn sm ghost" id="job-unlink">Unlink</button></div>` : '';
    const u = $('#job-unlink'); if (u) u.onclick = () => { jobInput.value = ''; renderJobChip(); };
  }
  function applyJob(j, addItems) {
    if (!j) return;
    if (jobInput) jobInput.value = j.id;
    if (addItems) j.items.forEach(ji => lines.push(lineFromJobItem(ji)));
    if (!customer && j.customer) { customer = j.customer; renderCustomer(); }
    renderLines(); renderJobChip();
  }
  const jobBtn = $('#btn-from-job');
  if (jobBtn) {
    const renderJobs = () => {
      const q = $('#job-q').value.trim().toLowerCase();
      const list = (D.jobs || []).filter(j => !q || (j.no + ' ' + j.title + ' ' + (j.customer ? j.customer.name : '') + ' ' + j.tp).toLowerCase().includes(q));
      $('#job-list').innerHTML = list.length ? list.map(j => `<button type="button" class="pick" data-job="${j.id}"><span class="grow"><b>${esc(j.no)} · ${esc(j.title)}</b><small>${esc(j.customer ? j.customer.name : 'No customer')}${j.tp ? ' · ' + esc(j.tp) : ''} · ${j.items.length} item(s)</small></span></button>`).join('') : '<div class="empty">No open jobs.</div>';
    };
    jobBtn.onclick = () => { $('#job-q').value = ''; renderJobs(); openModal('m-job'); };
    $('#job-q').addEventListener('input', renderJobs);
    $('#job-list').addEventListener('click', e => { const b = e.target.closest('[data-job]'); if (!b) return; closeModal('m-job'); applyJob((D.jobs || []).find(x => x.id === +b.dataset.job), true); });
  }
  if (D.startJob) applyJob((D.jobs || []).find(x => x.id === D.startJob), !lines.length);
  renderJobChip();

  renderCustomer(); renderLines(); renderPays();
})();
