/* Line editor used by GRN and Job forms.
 * <div data-lines data-mode="grn|job"> … <template> one row with __i__ … </template> <div data-rows></div> <button data-add-line> </div>
 * Each row: select[data-item] (options carry data-price, data-cost, data-unit, data-serial, data-service),
 * input[data-qty], input[data-rate], [data-amount], [data-serial-wrap], input[data-name] (job: free text name). */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const fmt = n => (Math.round((+n || 0) * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  $$('[data-lines]').forEach(box => {
    const tpl = $('template', box);
    const rows = $('[data-rows]', box);
    const mode = box.dataset.mode || 'grn';
    const form = box.closest('form');
    let n = 0;

    function recalc() {
      let sub = 0;
      $$('.line-row', rows).forEach(r => {
        const a = (parseFloat($('[data-qty]', r).value) || 0) * (parseFloat($('[data-rate]', r).value) || 0);
        $('[data-amount]', r).textContent = fmt(a);
        sub += a;
      });
      const disc = form && form.querySelector('[name=discount]') ? (parseFloat(form.querySelector('[name=discount]').value) || 0) : 0;
      $$('[data-sub]').forEach(x => x.textContent = fmt(sub));
      $$('[data-total]').forEach(x => x.textContent = fmt(sub - disc));
      $$('[data-empty-lines]').forEach(x => x.style.display = $$('.line-row', rows).length ? 'none' : '');
    }

    function sync(r, fill) {
      const sel = $('[data-item]', r);
      const o = sel.selectedOptions[0];
      const has = o && o.value;
      const serial = has && o.dataset.oserial === '1';
      const sw = $('[data-serial-wrap]', r);
      if (sw) sw.style.display = serial ? '' : 'none';
      const qty = $('[data-qty]', r);
      if (mode === 'grn') qty.readOnly = serial;
      const u = $('[data-unit]', r); if (u) u.textContent = has ? (o.dataset.ounit || '') : '';
      const nm = $('[data-name]', r);
      if (nm && fill && has) nm.value = o.dataset.oname || o.textContent.trim();
      if (fill && has) $('[data-rate]', r).value = mode === 'grn' ? (o.dataset.ocost || 0) : (o.dataset.oprice || 0);
      const st = $('[data-stockinfo]', r);
      if (st) st.textContent = has ? (o.dataset.oservice === '1' ? 'Service item' : 'In stock: ' + (o.dataset.ostock || 0) + ' ' + (o.dataset.ounit || '')) : '';
    }

    function add(data) {
      const html = tpl.innerHTML.replace(/__i__/g, 'n' + (n++));
      const wrap = document.createElement('div');
      wrap.innerHTML = html.trim();
      const r = wrap.firstElementChild;
      rows.appendChild(r);
      if (data) {
        if (data.item_id) $('[data-item]', r).value = data.item_id;
        if ($('[data-name]', r) && data.name) $('[data-name]', r).value = data.name;
        if ($('[data-desc]', r) && data.description) $('[data-desc]', r).value = data.description;
        if (data.qty) $('[data-qty]', r).value = data.qty;
        if (data.rate !== undefined) $('[data-rate]', r).value = data.rate;
        if ($('[data-serials]', r) && data.serials) $('[data-serials]', r).value = data.serials;
      }
      sync(r, !data);
      recalc();
      return r;
    }

    rows.addEventListener('change', e => {
      const r = e.target.closest('.line-row'); if (!r) return;
      if (e.target.matches('[data-item]')) { sync(r, true); recalc(); }
    });
    rows.addEventListener('input', e => {
      const r = e.target.closest('.line-row'); if (!r) return;
      if (e.target.matches('[data-serials]') && mode === 'grn') {
        const c = e.target.value.split(/[\n,;]+/).map(s => s.trim()).filter(Boolean).length;
        $('[data-qty]', r).value = c;
      }
      recalc();
    });
    rows.addEventListener('click', e => {
      const b = e.target.closest('[data-remove]'); if (!b) return;
      b.closest('.line-row').remove(); recalc();
    });
    $$('[data-add-line]', box).forEach(b => b.addEventListener('click', () => { const r = add(); const s = $('[data-item]', r); if (s) s.focus(); }));
    if (form) form.addEventListener('input', e => { if (e.target.name === 'discount') recalc(); });

    // quick filter for the item selects
    const qf = $('[data-item-filter]', box);
    if (qf) qf.addEventListener('input', () => {
      const q = qf.value.trim().toLowerCase();
      $$('[data-item] option', rows).forEach(o => { if (o.value) o.hidden = q && !o.textContent.toLowerCase().includes(q); });
    });

    let init = [];
    try { init = JSON.parse(box.dataset.init || '[]'); } catch (e) { init = []; }
    if (init.length) init.forEach(d => add(d)); else if (box.dataset.start !== '0') add();
    recalc();
  });

  // pay-now toggle on GRN form
  const pn = $('[data-paynow]');
  if (pn) { const t = () => $$('[data-paynow-box]').forEach(x => x.style.display = pn.checked ? '' : 'none'); pn.addEventListener('change', t); t(); }
})();
