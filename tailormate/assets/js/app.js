/* TailorMate UI scripts - Powered by ECODES IT SOLUTIONS */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var csrf = ($('meta[name="csrf-token"]') || {}).content || '';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var num = function (v) { var n = parseFloat(v); return isNaN(n) ? 0 : n; };
  var fmt = function (n) { return num(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

  // ---- Navigation
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-nav-toggle]')) document.body.classList.toggle('nav-open');
    if (e.target.closest('[data-nav-close]')) document.body.classList.remove('nav-open');
    // close dropdowns when clicking outside
    $$('details.dropdown[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });

  // ---- Dialogs
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) { var d = document.getElementById(o.getAttribute('data-open')); if (d && d.showModal) d.showModal(); }
    var c = e.target.closest('[data-close]');
    if (c) { var dlg = c.closest('dialog'); if (dlg) dlg.close(); }
  });

  // ---- Confirm + double-submit protection
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    var b = f.querySelector('[data-once]');
    if (b) { setTimeout(function () { b.disabled = true; b.textContent = 'Please wait...'; }, 0); }
    if (f.id === 'invoiceForm') { $$('button[name=after]', f).forEach(function (x) { setTimeout(function () { x.disabled = true; }, 0); }); }
  }, true);

  // ---- Production status modal
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-status-item]');
    if (!b) return;
    var d = JSON.parse(b.getAttribute('data-status-item'));
    $('#stItem').value = d.id; $('#stDesc').textContent = d.desc;
    $('#stStatus').value = d.status || ''; $('#stTailor').value = d.tailor || ''; $('#stCutter').value = d.cutter || '';
    $('#stTamt').value = num(d.tamt) > 0 ? d.tamt : ''; $('#stCamt').value = num(d.camt) > 0 ? d.camt : '';
    $('#statusModal').showModal();
  });
  // ---- Rental modal
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rental-item]');
    if (!b) return;
    var d = JSON.parse(b.getAttribute('data-rental-item'));
    $$('.rtItem').forEach(function (i) { i.value = d.id; });
    $('#rtDesc').textContent = d.desc; $('#rtStatus').value = d.status;
    $('#rtHeld').textContent = '(deposit held: ' + fmt(d.held) + (d.nic ? ', NIC held' : '') + ')';
    $('#rentalModal').showModal();
  });
  // ---- Payment reversal modal
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-reverse]');
    if (!b) return;
    $('#reversePid').value = b.getAttribute('data-reverse');
    $('#reverseAmt').textContent = b.getAttribute('data-amount');
    $('#reverseModal').showModal();
  });

  // ---- Ask for a reason (cancel / reverse buttons)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ask-reason]');
    if (!b) return;
    e.preventDefault();
    var r = window.prompt('Please enter a reason:');
    if (r === null) return;
    if (!r.trim()) { alert('A reason is required.'); return; }
    b.form.querySelector('[name=reason]').value = r.trim();
    b.disabled = true;
    b.form.submit();
  });

  // ---- NIC -> birthday
  $$('[data-nic]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var bd = $('[data-birthday]', inp.form);
      if (!bd || !inp.value) return;
      fetch((window.TM_NIC_URL || '?r=customers/nic') + '&nic=' + encodeURIComponent(inp.value), { headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.json(); }).then(function (j) { if (j.valid && j.birthday && !bd.value) bd.value = j.birthday; });
    });
  });

  // ---- Check all
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.matches('[data-check-all]')) {
      $$(t.getAttribute('data-check-all')).forEach(function (c) { if (!c.disabled) c.checked = t.checked; });
    }
    if (t.matches('[data-check-all], .settle-cb')) {
      var total = 0, count = 0;
      $$('.settle-cb:checked').forEach(function (c) { total += num(c.getAttribute('data-amount')); count++; });
      var out = $('#settleTotal'); if (out) out.textContent = fmt(total) + ' (' + count + ' item' + (count === 1 ? '' : 's') + ')';
    }
  });

  // ---- Login slides
  var slides = $$('[data-slides] .slide');
  if (slides.length > 1) {
    var si = 0;
    setInterval(function () { slides[si].classList.remove('on'); si = (si + 1) % slides.length; slides[si].classList.add('on'); }, 5500);
  }

  // ================= Invoice builder =================
  var cfg = window.TM_INV;
  if (!cfg) return;
  var form = $('#invoiceForm'), linesEl = $('#lines'), matsEl = $('#mats');
  var type = cfg.type, tailoring = ['SO', 'SUB', 'FF'].indexOf(type) >= 0;
  var lineSeq = 0, matSeq = 0;
  var catalogKey = tailoring ? 'tailoring' : (type === 'RO' ? 'rentout' : (type === 'RM' ? 'readymade' : 'materials'));
  var catalog = cfg.catalog[catalogKey] || [];
  var byId = function (list, id) { for (var i = 0; i < list.length; i++) if (String(list[i].id) === String(id)) return list[i]; return null; };
  var options = function (list, withStock, unit) {
    return '<option value="">Select...</option>' + list.map(function (x) {
      var extra = withStock ? ' &middot; stock ' + (+x.stock) + (unit && x.unit ? ' ' + esc(x.unit) : '') : '';
      return '<option value="' + x.id + '">' + esc(x.name) + (x.code ? ' [' + esc(x.code) + ']' : '') + extra + '</option>';
    }).join('');
  };
  var workerOpts = function () { return '<option value="">-</option>' + cfg.workers.map(function (w) { return '<option value="' + w.id + '">' + esc(w.name) + '</option>'; }).join(''); };

  function matRow(prefix, i) {
    return '<div class="row" data-mat>' +
      '<select class="input input-sm" name="' + prefix + '[' + i + '][material_id]" data-mat-select style="flex:3">' + options(cfg.catalog.materials, true, true) + '</select>' +
      '<input class="input input-sm" type="number" step="0.001" min="0" name="' + prefix + '[' + i + '][qty]" placeholder="Qty" data-mat-qty style="flex:1">' +
      '<input class="input input-sm" type="number" step="0.01" min="0" name="' + prefix + '[' + i + '][unit_price]" placeholder="Price" data-mat-price style="flex:1">' +
      '<button type="button" class="btn btn-sm btn-icon btn-danger" data-remove-mat title="Remove">&times;</button></div>';
  }

  function addLine() {
    var i = lineSeq++;
    var n = 'items[' + i + ']';
    var html = '<div class="line" data-line>' +
      '<div class="line-head"><b>Item ' + (linesEl.children.length + 1) + '</b><button type="button" class="btn btn-sm btn-icon btn-danger" data-remove-line title="Remove">&times;</button></div>' +
      '<div class="form-grid">' +
      '<div class="field col-6"><label class="req">Item</label><select name="' + n + '[ref_id]" data-item-select>' + options(catalog, type === 'RM' || type === 'MAT', type === 'MAT') + '</select></div>' +
      '<div class="field col-2 col-sm-6"><label>Qty</label><input type="number" step="' + (type === 'MAT' ? '0.001' : '1') + '" min="0" name="' + n + '[qty]" value="1" data-qty' + (type === 'RO' ? ' readonly' : '') + '></div>' +
      '<div class="field col-2 col-sm-6"><label>' + (type === 'RO' ? 'Rent' : 'Price') + '</label><input type="number" step="0.01" min="0" name="' + n + '[unit_price]" value="0" data-price></div>' +
      '<div class="field col-2"><label>Amount</label><input value="0.00" data-amount readonly tabindex="-1"></div>';
    if (tailoring) {
      html += '<div class="field col-4"><label>Description (optional)</label><input name="' + n + '[description]" placeholder="Override name / custom item"></div>' +
        '<div class="field col-2 col-sm-6"><label>Due date</label><input type="date" name="' + n + '[item_date]" data-item-date></div>' +
        '<div class="field col-3 col-sm-6"><label>Tailor</label><select name="' + n + '[tailor_id]">' + workerOpts() + '</select></div>' +
        '<div class="field col-3 col-sm-6"><label>Cutter</label><select name="' + n + '[cutter_id]">' + workerOpts() + '</select></div>' +
        '<div class="field col-12"><label>Item notes</label><input name="' + n + '[notes]" placeholder="Style, collar, pocket, special instructions..."></div>' +
        '<div class="col-12"><div class="meas-grid" data-meas style="display:none"></div></div>' +
        '<div class="col-12 sub-lines"><div data-mats></div><button type="button" class="btn btn-sm btn-link" data-add-item-mat style="margin-top:6px">+ Add fabric / material for this item</button></div>';
    } else if (type === 'RO') {
      html += '<div class="field col-4 col-sm-6"><label class="req">From</label><input type="date" name="' + n + '[rent_from]" data-rent-from></div>' +
        '<div class="field col-4 col-sm-6"><label class="req">To</label><input type="date" name="' + n + '[rent_to]" data-rent-to></div>' +
        '<div class="field col-4"><label>Deposit</label><input type="number" step="0.01" min="0" name="' + n + '[deposit]" value="0" data-deposit></div>';
    } else {
      html += '<div class="field col-12"><div class="hint" data-stock-hint></div></div>';
    }
    html += '</div></div>';
    linesEl.insertAdjacentHTML('beforeend', html);
    var line = linesEl.lastElementChild;
    line.setAttribute('data-index', i);
    if (type === 'RO') {
      var hf = $('#hdrRentFrom'), ht = $('#hdrRentTo');
      if (hf && hf.value) $('[data-rent-from]', line).value = hf.value;
      if (ht && ht.value) $('[data-rent-to]', line).value = ht.value;
    }
    if (tailoring) { var hd = $('#hdrDelivery'); if (hd && hd.value) $('[data-item-date]', line).value = hd.value; }
    $('[data-item-select]', line).focus();
    renumber(); recalc();
  }

  function renumber() { $$('[data-line]', linesEl).forEach(function (l, k) { $('.line-head b', l).textContent = 'Item ' + (k + 1); }); }

  function recalc() {
    var items = 0, mats = 0, dep = 0;
    $$('[data-line]', linesEl).forEach(function (l) {
      var a = num($('[data-qty]', l).value) * num($('[data-price]', l).value);
      $('[data-amount]', l).value = fmt(a); items += a;
      var d = $('[data-deposit]', l); if (d) dep += num(d.value);
      $$('[data-mat]', l).forEach(function (m) { mats += num($('[data-mat-qty]', m).value) * num($('[data-mat-price]', m).value); });
    });
    if (matsEl) $$('[data-mat]', matsEl).forEach(function (m) { mats += num($('[data-mat-qty]', m).value) * num($('[data-mat-price]', m).value); });
    var sub = items + mats;
    var dv = num($('#discValue').value), disc = $('#discType').value === 'percent' ? sub * Math.min(dv, 100) / 100 : dv;
    disc = Math.min(disc, sub);
    var total = Math.round((sub - disc) * 100) / 100;
    $('#tItems').textContent = fmt(items); $('#tMats').textContent = fmt(mats); $('#tDisc').textContent = '- ' + fmt(disc); $('#tTotal').textContent = fmt(total);
    if ($('#tDeposit')) $('#tDeposit').textContent = fmt(dep);
    var pay = $('#payAmount');
    if (pay) { pay.max = total; $('#tBalance').textContent = fmt(total - num(pay.value)); }
    form.dataset.total = total;
  }

  linesEl.addEventListener('change', function (e) {
    var t = e.target, line = t.closest('[data-line]');
    if (t.matches('[data-item-select]')) {
      var it = byId(catalog, t.value);
      $('[data-price]', line).value = it ? (+it.price).toFixed(2) : '0';
      var dep = $('[data-deposit]', line); if (dep && it) dep.value = (+it.deposit).toFixed(2);
      var hint = $('[data-stock-hint]', line); if (hint) hint.textContent = it ? 'Available stock at this branch: ' + (+it.stock) + (it.unit ? ' ' + it.unit : '') : '';
      var mg = $('[data-meas]', line);
      if (mg) {
        var idx = line.getAttribute('data-index');
        if (it && it.measurements && it.measurements.length) {
          mg.innerHTML = it.measurements.map(function (m) { return '<div><label>' + esc(m) + '</label><input class="input input-sm" name="items[' + idx + '][m][' + esc(m) + ']"></div>'; }).join('');
          mg.style.display = '';
        } else { mg.innerHTML = ''; mg.style.display = 'none'; }
      }
    }
    if (t.matches('[data-mat-select]')) { var m = byId(cfg.catalog.materials, t.value); var row = t.closest('[data-mat]'); $('[data-mat-price]', row).value = m ? (+m.price).toFixed(2) : ''; }
    recalc();
  });
  linesEl.addEventListener('input', recalc);
  linesEl.addEventListener('click', function (e) {
    var line = e.target.closest('[data-line]');
    if (e.target.closest('[data-remove-line]')) { line.remove(); renumber(); recalc(); }
    if (e.target.closest('[data-add-item-mat]')) { $('[data-mats]', line).insertAdjacentHTML('beforeend', matRow('items[' + line.getAttribute('data-index') + '][mats]', matSeq++)); }
    if (e.target.closest('[data-remove-mat]')) { e.target.closest('[data-mat]').remove(); recalc(); }
  });
  if (matsEl) {
    $('#addMat').addEventListener('click', function () { matsEl.insertAdjacentHTML('beforeend', matRow('materials', matSeq++)); });
    matsEl.addEventListener('change', function (e) {
      if (e.target.matches('[data-mat-select]')) { var m = byId(cfg.catalog.materials, e.target.value); $('[data-mat-price]', e.target.closest('[data-mat]')).value = m ? (+m.price).toFixed(2) : ''; }
      recalc();
    });
    matsEl.addEventListener('input', recalc);
    matsEl.addEventListener('click', function (e) { if (e.target.closest('[data-remove-mat]')) { e.target.closest('[data-mat]').remove(); recalc(); } });
  }
  $('#addLine').addEventListener('click', addLine);
  ['#discValue', '#discType', '#payAmount'].forEach(function (s) { var el = $(s); if (el) { el.addEventListener('input', recalc); el.addEventListener('change', recalc); } });
  var pf = $('#payFull'); if (pf) pf.addEventListener('click', function () { $('#payAmount').value = (+form.dataset.total || 0).toFixed(2); recalc(); });
  ['#hdrRentFrom', '#hdrRentTo'].forEach(function (s) {
    var el = $(s); if (!el) return;
    el.addEventListener('change', function () { $$(s === '#hdrRentFrom' ? '[data-rent-from]' : '[data-rent-to]').forEach(function (i) { if (!i.value || i.dataset.auto !== '0') i.value = el.value; }); });
  });
  var hd = $('#hdrDelivery');
  if (hd) hd.addEventListener('change', function () { $$('[data-item-date]').forEach(function (i) { if (!i.value) i.value = hd.value; }); });

  form.addEventListener('submit', function (e) {
    if (!$$('[data-line]', linesEl).length && !(matsEl && $$('[data-mat]', matsEl).length)) { e.preventDefault(); alert('Add at least one item.'); return; }
    var cid = $('#customerId').value;
    if (['RM', 'MAT'].indexOf(type) < 0 && (!cid || cid === '0')) { e.preventDefault(); alert('Please select or add a customer.'); $('#custSearch').focus(); return; }
    var pay = $('#payAmount');
    if (pay && num(pay.value) > num(form.dataset.total) + 0.001) { e.preventDefault(); alert('Payment cannot be more than the invoice total.'); }
  });

  // ---- Customer picker
  var search = $('#custSearch'), list = $('#custList'), timer;
  function pick(c) {
    $('#customerId').value = c.id; $('#custName').textContent = c.name; $('#custMeta').textContent = [c.mobile, c.nic].filter(Boolean).join(' · ');
    $('#custSelected').style.display = ''; $('#custPicker').style.display = 'none'; list.style.display = 'none';
  }
  if (search) {
    search.addEventListener('input', function () {
      clearTimeout(timer);
      var q = search.value.trim();
      if (q.length < 2) { list.style.display = 'none'; return; }
      timer = setTimeout(function () {
        fetch(cfg.urls.search + '&q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'fetch' } }).then(function (r) { return r.json(); }).then(function (rows) {
          list.innerHTML = rows.length ? rows.map(function (c) { return '<div data-c=\'' + esc(JSON.stringify(c)) + '\'><b>' + esc(c.name) + '</b> <small>' + esc(c.mobile || '') + ' ' + esc(c.nic || '') + '</small></div>'; }).join('')
            : '<div class="muted" style="cursor:default">No match. Use "New" to add this customer.</div>';
          list.style.display = 'block';
        });
      }, 220);
    });
    list.addEventListener('click', function (e) { var d = e.target.closest('[data-c]'); if (d) pick(JSON.parse(d.getAttribute('data-c'))); });
    $('#custClear').addEventListener('click', function () { $('#customerId').value = ''; $('#custSelected').style.display = 'none'; $('#custPicker').style.display = ''; search.value = ''; search.focus(); });
  }
  var nb = $('#custNewBtn'), modal = $('#custModal');
  if (nb && modal) {
    nb.addEventListener('click', function () {
      var f = $('#custForm'); f.reset(); $('#custErr').style.display = 'none';
      var q = search.value.trim(); if (/^[0-9+ ]{9,}$/.test(q)) f.mobile.value = q; else f.name.value = q;
      modal.showModal();
    });
    $('#custForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target); fd.append('_csrf', csrf);
      fetch(cfg.urls.quick, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } }).then(function (r) { return r.json(); }).then(function (j) {
        if (j.error) { var er = $('#custErr'); er.textContent = j.error; er.style.display = ''; return; }
        pick(j); modal.close();
      });
    });
  }

  addLine();
})();
