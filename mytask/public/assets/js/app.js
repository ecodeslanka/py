/* MyTask front-end helpers (no framework). */
(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const csrf = () => (document.querySelector('meta[name=csrf]') || {}).content || '';

  // Mobile sidebar
  document.addEventListener('click', (e) => {
    if (e.target.closest('.menu-btn')) { $('.sidebar')?.classList.toggle('open'); return; }
    if ($('.sidebar.open') && !e.target.closest('.sidebar')) $('.sidebar').classList.remove('open');
  });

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
    if (rm) { e.preventDefault(); rm.closest('.row-item').remove(); recalcQuote(); }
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
  document.addEventListener('input', (e) => { if (e.target.closest('#quote-form')) recalcQuote(); });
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
