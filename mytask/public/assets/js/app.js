/* MyTask front-end helpers (no framework). */
(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const csrf = () => (document.querySelector('meta[name=csrf]') || {}).content || '';

  // App drawer (sidebar as a sheet on phones)
  const sheet = (open) => { const sb = $('.sidebar'); if (!sb) return; sb.classList.toggle('open', open); document.body.style.overflow = open ? 'hidden' : ''; };
  document.addEventListener('click', (e) => {
    if (e.target.closest('.menu-btn')) { e.preventDefault(); sheet(!$('.sidebar')?.classList.contains('open')); return; }
    if (e.target.closest('[data-sheet-close]')) { e.preventDefault(); sheet(false); }
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') sheet(false); });

  // Responsive tables: label each cell with its column header so phones can show rows as cards.
  function labelTables(root = document) {
    $$('table.table', root).forEach((t) => {
      const headRow = t.tHead ? t.tHead.rows[0] : (t.rows[0] && t.rows[0].querySelector('th') && !t.rows[0].querySelector('td') ? t.rows[0] : null);
      if (!headRow) return;
      const labels = Array.from(headRow.cells).map((c) => c.textContent.trim());
      const editor = t.closest('.rows-editor');
      if (!editor && !t.querySelector('input:not([type=hidden]):not([type=checkbox]), select, textarea')) t.classList.add('stacked');
      Array.from(t.rows).forEach((r) => { if (r === headRow) return; Array.from(r.cells).forEach((c, i) => { if (!c.hasAttribute('data-label') && c.tagName === 'TD') c.setAttribute('data-label', labels[i] || ''); }); });
      if (editor) $$('template', editor).forEach((tpl) => { const tr = tpl.content.querySelector('tr'); if (tr) Array.from(tr.cells).forEach((c, i) => c.setAttribute('data-label', labels[i] || '')); });
    });
  }
  window.addEventListener('DOMContentLoaded', () => labelTables());

  // Confirm dialogs: <button data-confirm="Are you sure?">
  document.addEventListener('submit', (e) => {
    const btn = e.submitter;
    const msg = (btn && btn.dataset.confirm) || e.target.dataset.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
  });

  // Copy buttons: <button data-copy="text">
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    e.preventDefault();
    navigator.clipboard.writeText(b.dataset.copy).then(() => { const t = b.textContent; b.textContent = 'Copied!'; setTimeout(() => (b.textContent = t), 1500); });
  });

  // Repeater rows editor: container .rows-editor with <template> and button[data-add-row]
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add-row]');
    if (add) {
      e.preventDefault();
      const ed = document.getElementById(add.dataset.addRow);
      const tpl = ed.querySelector('template');
      const idx = Date.now();
      const html = tpl.innerHTML.replace(/__i__/g, idx);
      ed.querySelector('.rows').insertAdjacentHTML('beforeend', html);
      return;
    }
    const rm = e.target.closest('[data-remove-row]');
    if (rm) { e.preventDefault(); rm.closest('.row-item').remove(); recalcQuote(); recalcBill(); }
  });

  // Quotation calculator
  function recalcQuote() {
    const form = $('#quote-form');
    if (!form) return;
    let sub = 0;
    $$('.row-item', form).forEach((r) => {
      const q = parseFloat($('[data-qty]', r)?.value || 0), p = parseFloat($('[data-price]', r)?.value || 0);
      const t = q * p; sub += t;
      const out = $('[data-line-total]', r); if (out) out.textContent = t.toFixed(2);
    });
    const disc = parseFloat(form.discount?.value || 0), travel = parseFloat(form.travel_fee?.value || 0), taxp = parseFloat(form.tax_pct?.value || 0);
    const tax = (sub - disc + travel) * taxp / 100;
    $('#q-sub').textContent = sub.toFixed(2); $('#q-tax').textContent = tax.toFixed(2); $('#q-total').textContent = (sub - disc + travel + tax).toFixed(2);
  }
  document.addEventListener('input', (e) => { if (e.target.closest('#quote-form')) recalcQuote(); if (e.target.closest('#bill-form')) recalcBill(); });

  // ---- Packages: shared helpers for the quotation & bill editors
  const pkgData = () => { try { return JSON.parse(($('#pkg-data') || {}).textContent || '{}'); } catch (x) { return {}; } };
  const money2 = (n) => (Math.round(n * 100) / 100).toFixed(2);
  function addLine(editorId, vals) {
    const ed = document.getElementById(editorId); if (!ed) return null;
    const html = ed.querySelector('template').innerHTML.replace(/__i__/g, Date.now() + Math.floor(Math.random() * 1000));
    ed.querySelector('.rows').insertAdjacentHTML('beforeend', html);
    const r = ed.querySelector('.rows').lastElementChild;
    for (const [sel, v] of Object.entries(vals)) { const el = r.querySelector(sel); if (el) el.value = v; }
    labelTables(ed.parentNode);
    return r;
  }
  function addonButtons(pkg, editorId, nameSel, priceSel, after) {
    const box = $('#addon-box'), wrap = $('#addon-buttons'); if (!box || !wrap) return;
    wrap.innerHTML = ''; box.hidden = !(pkg && pkg.addons && pkg.addons.length);
    (pkg ? pkg.addons : []).forEach((a) => {
      const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm';
      b.textContent = '+ ' + a.name + (a.price ? ' · ' + money2(a.price) : '');
      b.addEventListener('click', () => { const v = {}; v[nameSel] = a.name; v[priceSel] = a.price; addLine(editorId, v); after(); });
      wrap.appendChild(b);
    });
  }

  // Bill editor (booking): change package, add add-ons/services, live totals
  function recalcBill() {
    const f = $('#bill-form'); if (!f) return;
    let sub = 0;
    $$('.row-item', f).forEach((r) => { const t = (parseFloat($('[data-qty]', r)?.value) || 0) * (parseFloat($('[data-price]', r)?.value) || 0); sub += t; const o = $('[data-line-total]', r); if (o) o.textContent = money2(t); });
    const disc = Math.min(sub, parseFloat($('[data-discount]', f)?.value) || 0), travel = parseFloat($('[data-travel]', f)?.value) || 0, taxp = parseFloat(f.dataset.tax) || 0;
    const tax = Math.round((sub - disc + travel) * taxp) / 100, total = sub - disc + travel + tax;
    $('#b-sub').textContent = money2(sub); if ($('#b-tax')) $('#b-tax').textContent = money2(tax);
    $('#b-total').textContent = money2(total); $('#b-balance').textContent = money2(total - (parseFloat(f.dataset.paid) || 0));
  }
  window.addEventListener('DOMContentLoaded', () => {
    const f = $('#bill-form'); if (!f) return;
    const data = pkgData();
    const showAddons = () => { const sel = $('[data-pkg-pick]:checked', f); addonButtons(sel ? data[sel.value] : null, 'bill-items', '[data-name]', '[data-price]', recalcBill); };
    $$('[data-pkg-pick]', f).forEach((r) => r.addEventListener('change', () => {
      const p = data[r.value]; if (!p) return;
      const rows = $$('.row-item', f), ids = Object.keys(data);
      let line = rows.find((x) => ids.includes($('[data-svc]', x)?.value));
      if (!line) { line = addLine('bill-items', {}); const tb = line.parentNode; tb.insertBefore(line, tb.firstElementChild); }
      $('[data-svc]', line).value = p.id; $('[data-name]', line).value = p.name; $('[data-price]', line).value = p.price; $('[data-qty]', line).value = 1;
      showAddons(); recalcBill();
    }));
    $('#svc-add')?.addEventListener('change', (e) => { const o = e.target.selectedOptions[0]; if (!o || !o.value) return; addLine('bill-items', { '[data-svc]': o.value, '[data-name]': o.dataset.name, '[data-price]': o.dataset.price }); e.target.value = ''; recalcBill(); });
    showAddons(); recalcBill();
  });

  // Quotation editor: inserting a package fills the lines with the package + its deliverables note, and offers add-ons
  window.addEventListener('DOMContentLoaded', () => {
    const f = $('#quote-form'), sel = f && f.querySelector('select[name=service_id]'); if (!sel || !$('#pkg-data')) return;
    const data = pkgData();
    const refresh = () => addonButtons(data[sel.value], 'q-items', 'input[name$="[description]"]', '[data-price]', recalcQuote);
    sel.addEventListener('change', () => {
      const p = data[sel.value]; refresh(); if (!p) return;
      const rows = $$('.row-item', f);
      const blank = rows.find((r) => !$('input[name$="[description]"]', r).value.trim());
      const desc = p.name + (p.coverage ? ' – ' + p.coverage + 'h coverage' : '') + (p.deliverables.length ? ' (' + p.deliverables.join(', ') + ')' : '');
      const v = { 'input[name$="[description]"]': desc.slice(0, 250), '[data-qty]': 1, '[data-price]': p.price };
      if (blank) for (const [s, x] of Object.entries(v)) $(s, blank).value = x; else addLine('q-items', v);
      if (f.deposit_required && p.deposit_type === 'fixed') f.deposit_required.value = p.deposit_value;
      if (f.deposit_required && p.deposit_type === 'percent') f.deposit_required.value = money2(p.price * p.deposit_value / 100);
      if (f.terms && !f.terms.value.trim() && p.terms) f.terms.value = p.terms;
      recalcQuote();
    });
    refresh();
  });
  window.addEventListener('DOMContentLoaded', recalcQuote);

  // Slot picker (public booking & admin new booking)
  const picker = $('[data-slot-picker]');
  if (picker) {
    const endpoint = picker.dataset.endpoint;
    const form = picker.closest('form');
    const dateInput = $('[name=date]', form), timeInput = $('[name=time]', form), list = $('.slots', picker), msg = $('.slot-msg', picker);
    const load = () => {
      const services = $$('[name="service_ids[]"]:checked, select[name="service_ids[]"] option:checked', form).map((i) => i.value).filter(Boolean);
      const staff = ($('[name=staff_id]', form) || {}).value || '';
      timeInput.value = '';
      list.innerHTML = '';
      if (!services.length || !dateInput.value) { msg.textContent = 'Choose a service and date to see available times.'; return; }
      msg.textContent = 'Loading available times…';
      const qs = new URLSearchParams({ date: dateInput.value, staff_id: staff });
      services.forEach((s) => qs.append('service_ids[]', s));
      fetch(endpoint + '?' + qs.toString(), { headers: { Accept: 'application/json' } }).then((r) => r.json()).then((d) => {
        msg.textContent = d.message || (d.duration ? 'Duration: ' + d.duration + ' minutes' : '');
        (d.slots || []).forEach((s) => {
          const b = document.createElement('button');
          b.type = 'button'; b.textContent = s.label; b.dataset.time = s.time;
          b.onclick = () => { $$('button', list).forEach((x) => x.classList.remove('on')); b.classList.add('on'); timeInput.value = s.time; summary(); };
          list.appendChild(b);
        });
      }).catch(() => { msg.textContent = 'Could not load times. Please try again.'; });
    };
    const summary = () => {
      const box = $('#booking-summary'); if (!box) return;
      let total = 0, dur = 0, names = [];
      $$('[name="service_ids[]"]:checked', form).forEach((i) => { total += parseFloat(i.dataset.price || 0); dur += parseInt(i.dataset.duration || 0); names.push(i.dataset.name); });
      box.innerHTML = names.length ? '<strong>' + names.join(', ') + '</strong><br>' + dur + ' min' + (dateInput.value ? ' · ' + dateInput.value : '') + (timeInput.value ? ' at ' + timeInput.value : '') + '<br>Estimated: ' + (box.dataset.currency || '') + ' ' + total.toFixed(2) : 'Nothing selected yet.';
    };
    form.addEventListener('change', (e) => {
      if (e.target.name === 'service_ids[]' && e.target.type === 'radio') {/* single */}
      if (['service_ids[]', 'staff_id', 'date'].includes(e.target.name)) { load(); summary(); }
    });
    if (dateInput.value) load();
    summary();
  }

  // Booking type toggle (event vs appointment fields)
  const typeSel = $('[name=booking_type]');
  if (typeSel) {
    const sync = () => { const ev = ['event', 'multi_day'].includes(typeSel.value); $$('[data-event-only]').forEach((el) => (el.style.display = ev ? '' : 'none')); $$('[data-appt-only]').forEach((el) => (el.style.display = ev ? 'none' : '')); };
    typeSel.addEventListener('change', sync); sync();
  }

  // Public page CTA tracking
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-track]');
    if (!t || !window.MT_TRACK) return;
    const fd = new FormData(); fd.append('event', t.dataset.track); fd.append('page', window.MT_TRACK.page);
    navigator.sendBeacon && navigator.sendBeacon(window.MT_TRACK.url, fd);
  });

  // QR codes: <div class="qr-box" data-qr="url">
  window.addEventListener('DOMContentLoaded', () => {
    $$('[data-qr]').forEach((el) => {
      if (typeof qrcode === 'undefined') return;
      const qr = qrcode(0, 'M'); qr.addData(el.dataset.qr); qr.make();
      el.innerHTML = qr.createImgTag(6, 12);
      const img = el.querySelector('img'); img.alt = 'QR code';
      if (el.dataset.download) {
        const a = document.createElement('a'); a.href = img.src; a.download = el.dataset.download + '.gif'; a.textContent = 'Download QR'; a.className = 'btn btn-sm mt';
        el.appendChild(document.createElement('br')); el.appendChild(a);
      }
    });
  });

  // Star rating input
  $$('.star-input').forEach((box) => {
    const input = $('input', box);
    $$('span', box).forEach((s, i) => s.addEventListener('click', () => { input.value = i + 1; $$('span', box).forEach((x, j) => (x.textContent = j <= i ? '★' : '☆')); }));
  });
})();
