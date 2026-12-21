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
    var rh = $('#rtHeld'); if (rh) rh.textContent = '(deposit held: ' + fmt(d.held) + (d.nic ? ', NIC held' : '') + ')';
    $('#rentalModal').showModal();
  });
  // ---- Rental deposit receive / return modal
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-deposit]');
    if (!b) return;
    var d = JSON.parse(b.getAttribute('data-deposit'));
    $('#dpItem').value = d.id; $('#dpType').value = d.type; $('#dpAmount').value = (+d.amount).toFixed(2);
    if (d.type === 'deposit_returned') $('#dpAmount').max = (+d.amount).toFixed(2); else $('#dpAmount').removeAttribute('max');
    $('#dpTitle').textContent = d.type === 'deposit_returned' ? 'Return deposit' : 'Receive deposit';
    $('#dpDesc').textContent = d.desc;
    $('#depositModal').showModal();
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

  // ================= Invoice builder (new + edit) =================
  var cfg = window.TM_INV;
  if (!cfg) return;
  var form = $('#invoiceForm'), linesEl = $('#lines'), matsEl = $('#mats');
  var type = cfg.type, tailoring = ['SO', 'SUB', 'FF'].indexOf(type) >= 0, rent = type === 'RO', editing = cfg.mode === 'edit';
  var lineSeq = 0, matSeq = 0, paySeq = 0;
  var catalogKey = tailoring ? 'tailoring' : (rent ? 'rentout' : (type === 'RM' ? 'readymade' : 'materials'));
  var catalog = cfg.catalog[catalogKey] || [];
  var byId = function (list, id) { for (var i = 0; i < list.length; i++) if (String(list[i].id) === String(id)) return list[i]; return null; };
  var attr = function (v) { return v == null ? '' : esc(v); };
  var options = function (list, withStock, unit, sel) {
    return '<option value="">Select...</option>' + list.map(function (x) {
      var extra = withStock ? ' &middot; stock ' + (+x.stock) + (unit && x.unit ? ' ' + esc(x.unit) : '') : '';
      return '<option value="' + x.id + '"' + (String(sel) === String(x.id) ? ' selected' : '') + '>' + esc(x.name) + (x.code ? ' [' + esc(x.code) + ']' : '') + extra + '</option>';
    }).join('');
  };
  var workerOpts = function () { return '<option value="">-</option>' + cfg.workers.map(function (w) { return '<option value="' + w.id + '">' + esc(w.name) + '</option>'; }).join(''); };
  var hv = function (id) { var el = $(id); return el ? el.value : ''; };

  function matRow(prefix, i, m) {
    m = m || {};
    return '<div class="row" data-mat>' + (m.id ? '<input type="hidden" name="' + prefix + '[' + i + '][id]" value="' + m.id + '">' : '') +
      '<select class="input input-sm" name="' + prefix + '[' + i + '][material_id]" data-mat-select style="flex:3">' + options(cfg.catalog.materials, true, true, m.material_id) + '</select>' +
      '<input class="input input-sm" type="number" step="0.001" min="0" name="' + prefix + '[' + i + '][qty]" placeholder="Qty" data-mat-qty style="flex:1" value="' + attr(m.qty) + '">' +
      '<input class="input input-sm" type="number" step="0.01" min="0" name="' + prefix + '[' + i + '][unit_price]" placeholder="Price" data-mat-price style="flex:1" value="' + (m.unit_price != null ? (+m.unit_price).toFixed(2) : '') + '">' +
      '<button type="button" class="btn btn-sm btn-icon btn-danger" data-remove-mat title="Remove">&times;</button></div>';
  }

  function field(cls, label, inner, req) { return '<div class="field ' + cls + '"><label' + (req ? ' class="req"' : '') + '>' + label + '</label>' + inner + '</div>'; }

  function addLine(d) {
    d = d || {};
    var i = lineSeq++, n = 'items[' + i + ']', locked = !!d.locked;
    var head = '<b>Item ' + (linesEl.children.length + 1) + '</b>';
    if (d.status_name) head += ' <span class="badge" style="background:' + esc(d.status_color || '#64748b') + ';color:#fff">' + esc(d.status_name) + '</span>';
    if (d.rental_status) head += ' <span class="badge badge-info">' + esc(d.rental_status) + '</span>';
    var canRemove = !(d.settled > 0);
    var html = '<div class="line" data-line>' + (d.item_id ? '<input type="hidden" name="' + n + '[item_id]" value="' + d.item_id + '">' : '') +
      '<div class="line-head"><span>' + head + '</span><span class="line-tools">' +
      (rent ? '<button type="button" class="btn btn-sm" data-cal title="Booking calendar">' + 'Calendar</button>' : '') +
      '<button type="button" class="btn btn-sm btn-icon btn-danger" data-remove-line title="' + (canRemove ? 'Remove' : 'Has tailor/cutter payments; cannot be removed') + '"' + (canRemove ? '' : ' disabled') + '>&times;</button></span></div>' +
      '<div class="form-grid">';
    var unitLbl = rent ? 'Rent' : 'Price';
    html += field('col-6', 'Item', '<select name="' + n + '[ref_id]" data-item-select' + (locked ? ' disabled' : '') + '>' + options(catalog, type === 'RM' || type === 'MAT', type === 'MAT', d.ref_id) + '</select>' + (locked ? '<input type="hidden" name="' + n + '[ref_id]" value="' + d.ref_id + '">' : ''), !tailoring);
    if (!rent) html += field('col-2 col-sm-6', 'Qty', '<input type="number" step="' + (type === 'MAT' ? '0.001' : '1') + '" min="0" name="' + n + '[qty]" value="' + (d.qty != null ? +d.qty : 1) + '" data-qty>');
    else html += '<input type="hidden" name="' + n + '[qty]" value="1" data-qty>';
    html += field(rent ? 'col-3 col-sm-6' : 'col-2 col-sm-6', unitLbl, '<input type="number" step="0.01" min="0" name="' + n + '[unit_price]" value="' + (d.unit_price != null ? (+d.unit_price).toFixed(2) : '0') + '" data-price' + (locked ? ' readonly' : '') + '>');
    html += field(rent ? 'col-3' : 'col-2', 'Amount', '<input value="0.00" data-amount readonly tabindex="-1">');
    if (tailoring) {
      html += field('col-6', 'Description (optional)', '<input name="' + n + '[description]" placeholder="Override name / custom item" value="' + attr(d.description) + '">') +
        field('col-3 col-sm-6', 'Delivery date', '<input type="date" name="' + n + '[item_date]" data-item-date value="' + attr(d.item_date) + '">') +
        field('col-3 col-sm-6', 'Fit-on date', '<input type="date" name="' + n + '[fit_date]" data-fit-date value="' + attr(d.fit_date) + '">');
      if (d.item_id) {
        html += '<div class="field col-12"><div class="hint">Tailor: <b>' + esc(d.tailor_name || '-') + '</b> &middot; Cutter: <b>' + esc(d.cutter_name || '-') + '</b> &middot; assignments and amounts change with the item status on the invoice page.</div></div>';
      } else {
        html += field('col-3 col-sm-6', 'Tailor', '<select name="' + n + '[tailor_id]">' + workerOpts() + '</select>') +
          field('col-3 col-sm-6', 'Cutter', '<select name="' + n + '[cutter_id]">' + workerOpts() + '</select>');
      }
      html += field(d.item_id ? 'col-12' : 'col-6', 'Item notes / style', '<input name="' + n + '[notes]" placeholder="Style, collar, pocket, special instructions..." value="' + attr(d.notes) + '">') +
        '<div class="col-12"><div class="meas-grid" data-meas style="display:none"></div></div>' +
        '<div class="col-12 sub-lines"><div data-mats></div><button type="button" class="btn btn-sm btn-link" data-add-item-mat style="margin-top:6px">+ Add fabric / material for this item</button></div>';
    } else if (rent) {
      var ro = locked ? ' readonly' : '';
      html += field('col-3 col-sm-6', 'Rent date', '<input type="date" name="' + n + '[rent_from]" data-rent-from value="' + attr(d.rent_from) + '"' + ro + '>', true) +
        field('col-3 col-sm-6', 'Return date', '<input type="date" name="' + n + '[rent_to]" data-rent-to value="' + attr(d.rent_to) + '"' + ro + '>', true) +
        field('col-3 col-sm-6', 'Fit-on date', '<input type="date" name="' + n + '[fit_date]" data-fit-date value="' + attr(d.fit_date) + '">') +
        field('col-3 col-sm-6', 'Deposit', '<input type="number" step="0.01" min="0" name="' + n + '[deposit]" value="' + (d.deposit != null ? (+d.deposit).toFixed(2) : '0') + '" data-deposit' + ro + '>') +
        field('col-12', 'Item notes', '<input name="' + n + '[notes]" value="' + attr(d.notes) + '">') +
        '<div class="col-12"><div class="avail" data-avail></div></div>';
    } else {
      html += '<div class="field col-12"><div class="hint" data-stock-hint></div></div>';
    }
    html += '</div></div>';
    linesEl.insertAdjacentHTML('beforeend', html);
    var line = linesEl.lastElementChild;
    line.setAttribute('data-index', i);
    if (d.item_id) { $$('[data-rent-from],[data-rent-to],[data-item-date],[data-fit-date]', line).forEach(function (x) { x.dataset.auto = '0'; }); }
    else {
      // Newly added lines inherit the common dates.
      if (rent) {
        if (hv('#hdrRentFrom')) $('[data-rent-from]', line).value = hv('#hdrRentFrom');
        if (hv('#hdrRentTo')) $('[data-rent-to]', line).value = hv('#hdrRentTo');
        if (hv('#hdrDeposit') !== '') $('[data-deposit]', line).value = num(hv('#hdrDeposit')).toFixed(2);
      }
      if (tailoring && hv('#hdrDelivery')) $('[data-item-date]', line).value = hv('#hdrDelivery');
      var fd = $('[data-fit-date]', line); if (fd && hv('#hdrFit')) fd.value = hv('#hdrFit');
    }
    if (tailoring) {
      buildMeas(line, d.ref_id, d.m);
      (d.mats || []).forEach(function (m) { $('[data-mats]', line).insertAdjacentHTML('beforeend', matRow(n + '[mats]', matSeq++, m)); });
    }
    if (!d.item_id && !d.ref_id) $('[data-item-select]', line).focus();
    stockHint(line);
    if (rent) checkAvail(line);
    renumber(); recalc();
    return line;
  }

  function buildMeas(line, refId, values) {
    var mg = $('[data-meas]', line); if (!mg) return;
    var idx = line.getAttribute('data-index'), it = byId(catalog, refId), names = [], vals = values || {};
    (it && it.measurements ? it.measurements : []).forEach(function (m) { if (names.indexOf(m) < 0) names.push(m); });
    Object.keys(vals).forEach(function (m) { if (names.indexOf(m) < 0) names.push(m); });
    if (!names.length) { mg.innerHTML = ''; mg.style.display = 'none'; return; }
    var keep = {}; $$('input', mg).forEach(function (x) { keep[x.dataset.m] = x.value; });
    mg.innerHTML = names.map(function (m) {
      var v = vals[m] != null ? vals[m] : (keep[m] || '');
      return '<div><label>' + esc(m) + '</label><input class="input input-sm" data-m="' + esc(m) + '" name="items[' + idx + '][m][' + esc(m) + ']" value="' + esc(v) + '"></div>';
    }).join('');
    mg.style.display = '';
  }

  function stockHint(line) {
    var hint = $('[data-stock-hint]', line); if (!hint) return;
    var it = byId(catalog, $('[data-item-select]', line).value);
    hint.textContent = it ? 'Available stock at this branch: ' + (+it.stock) + (it.unit ? ' ' + it.unit : '') + (editing ? ' (excluding the quantity already on this invoice)' : '') : '';
  }

  var availTimer = {};
  function checkAvail(line) {
    var out = $('[data-avail]', line); if (!out) return;
    var id = $('[data-item-select]', line).value, f = $('[data-rent-from]', line).value, t = $('[data-rent-to]', line).value;
    if (!id || !f || !t) { out.className = 'avail'; out.textContent = ''; return; }
    if (t < f) { out.className = 'avail bad'; out.textContent = 'Return date is before the rent date.'; return; }
    var key = line.getAttribute('data-index'); clearTimeout(availTimer[key]);
    availTimer[key] = setTimeout(function () {
      var ex = $('[name$="[item_id]"]', line);
      fetch(cfg.urls.check + '&item_id=' + id + '&from=' + f + '&to=' + t + (ex ? '&exclude=' + ex.value : ''), { headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.json(); }).then(function (j) {
          if (!j || j.ok === undefined) return;
          if (!j.ok) { out.className = 'avail bad'; out.textContent = 'Not available: ' + j.blocking + ' stitched/delivered booking(s) overlap these dates.'; }
          else { out.className = 'avail ok'; out.textContent = 'Available' + (j.reserved ? ' - ' + j.reserved + ' other reservation(s) overlap (reserved bookings may coexist).' : ' for these dates.'); }
        }).catch(function () {});
    }, 250);
  }

  function renumber() { $$('[data-line]', linesEl).forEach(function (l, k) { $('.line-head b', l).textContent = 'Item ' + (k + 1); }); }

  function recalc() {
    var items = 0, mats = 0, dep = 0;
    $$('[data-line]', linesEl).forEach(function (l) {
      var a = Math.round(num($('[data-qty]', l).value) * num($('[data-price]', l).value) * 100) / 100;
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
    if ($('#tBalance')) $('#tBalance').textContent = fmt(total - (cfg.paid || 0));
    form.dataset.total = total;
    payTotals();
  }

  linesEl.addEventListener('change', function (e) {
    var t = e.target, line = t.closest('[data-line]');
    if (!line) return;
    if (t.matches('[data-item-select]')) {
      var it = byId(catalog, t.value);
      $('[data-price]', line).value = it ? (+it.price).toFixed(2) : '0';
      var dep = $('[data-deposit]', line); if (dep && it && hv('#hdrDeposit') === '') dep.value = (+it.deposit).toFixed(2);
      stockHint(line);
      if (tailoring) buildMeas(line, t.value, null);
    }
    if (t.matches('[data-rent-from],[data-rent-to],[data-item-date],[data-fit-date]')) t.dataset.auto = '0';
    if (t.matches('[data-mat-select]')) { var m = byId(cfg.catalog.materials, t.value); $('[data-mat-price]', t.closest('[data-mat]')).value = m ? (+m.price).toFixed(2) : ''; }
    if (rent && t.matches('[data-item-select],[data-rent-from],[data-rent-to]')) checkAvail(line);
    recalc();
  });
  linesEl.addEventListener('input', recalc);
  linesEl.addEventListener('click', function (e) {
    var line = e.target.closest('[data-line]');
    if (!line) return;
    if (e.target.closest('[data-remove-line]')) {
      if ($('[name$="[item_id]"]', line) && !window.confirm('Remove this item from the invoice? Its stock, materials and booking are reversed when you save.')) return;
      line.remove(); renumber(); recalc();
    }
    if (e.target.closest('[data-add-item-mat]')) { $('[data-mats]', line).insertAdjacentHTML('beforeend', matRow('items[' + line.getAttribute('data-index') + '][mats]', matSeq++)); }
    if (e.target.closest('[data-remove-mat]')) { e.target.closest('[data-mat]').remove(); recalc(); }
    if (e.target.closest('[data-cal]')) openCalendar(line);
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
  $('#addLine').addEventListener('click', function () { addLine(); });
  ['#discValue', '#discType'].forEach(function (s) { var el = $(s); if (el) { el.addEventListener('input', recalc); el.addEventListener('change', recalc); } });

  // Common values -> lines that have not been changed individually.
  [['#hdrRentFrom', '[data-rent-from]'], ['#hdrRentTo', '[data-rent-to]'], ['#hdrDelivery', '[data-item-date]'], ['#hdrFit', '[data-fit-date]']].forEach(function (p) {
    var el = $(p[0]); if (!el) return;
    el.addEventListener('change', function () {
      $$(p[1], linesEl).forEach(function (i) { if (!i.readOnly && (!i.value || i.dataset.auto !== '0')) i.value = el.value; });
      if (rent) $$('[data-line]', linesEl).forEach(checkAvail);
    });
  });
  var ad = $('#applyDeposit');
  if (ad) ad.addEventListener('click', function () {
    var v = hv('#hdrDeposit'); if (v === '') { $('#hdrDeposit').focus(); return; }
    $$('[data-deposit]', linesEl).forEach(function (i) { if (!i.readOnly) i.value = num(v).toFixed(2); });
    recalc();
  });

  // ---- Save dialog with the payment grid
  var saveModal = $('#saveModal'), payRows = $('#payRows');
  function payRow(amount) {
    var i = paySeq++, n = 'payments[' + i + ']';
    var opts = Object.keys(cfg.methods).map(function (k) { return '<option value="' + k + '">' + esc(cfg.methods[k]) + '</option>'; }).join('');
    payRows.insertAdjacentHTML('beforeend', '<tr data-pay>' +
      '<td data-label="Method"><select class="input input-sm" name="' + n + '[method]">' + opts + '</select></td>' +
      '<td data-label="Date"><input class="input input-sm" type="date" name="' + n + '[paid_at]" value="' + cfg.today + '" max="' + cfg.today + '"></td>' +
      '<td data-label="Amount" class="num"><input class="input input-sm num" type="number" step="0.01" min="0" name="' + n + '[amount]" value="' + (amount ? amount.toFixed(2) : '') + '" data-pay-amt></td>' +
      '<td data-label="Reference"><input class="input input-sm" name="' + n + '[reference]" placeholder="Card / cheque / transfer ref"></td>' +
      '<td class="act"><button type="button" class="btn btn-sm btn-icon btn-danger" data-remove-pay title="Remove">&times;</button></td></tr>');
    payTotals();
  }
  function payTotals() {
    if (!payRows) return;
    var total = num(form.dataset.total), paid = 0;
    $$('[data-pay-amt]', payRows).forEach(function (x) { paid += num(x.value); });
    paid = Math.round(paid * 100) / 100;
    $('#sTotal').textContent = fmt(total); $('#sPaid').textContent = fmt(paid); $('#sBalance').textContent = fmt(total - paid);
    var err = $('#payErr');
    if (paid > total + 0.001) { err.textContent = 'Payments (' + fmt(paid) + ') cannot be more than the invoice total (' + fmt(total) + ').'; err.style.display = ''; }
    else err.style.display = 'none';
    return paid;
  }
  if (saveModal) {
    $('#openSave').addEventListener('click', function () {
      if (!validate()) return;
      if (!$$('[data-pay]', payRows).length) payRow(0);
      payTotals(); saveModal.showModal();
      var first = $('[data-pay-amt]', payRows); if (first) first.focus();
    });
    $('#addPay').addEventListener('click', function () { payRow(0); });
    $('#payFull').addEventListener('click', function () {
      var total = num(form.dataset.total), paid = 0, rows = $$('[data-pay-amt]', payRows), empty = null;
      rows.forEach(function (x) { if (!num(x.value) && !empty) empty = x; else paid += num(x.value); });
      var rest = Math.max(0, Math.round((total - paid) * 100) / 100);
      if (empty) empty.value = rest.toFixed(2); else payRow(rest);
      payTotals();
    });
    payRows.addEventListener('input', payTotals);
    payRows.addEventListener('click', function (e) { if (e.target.closest('[data-remove-pay]')) { e.target.closest('[data-pay]').remove(); payTotals(); } });
  }

  function validate() {
    if (!$$('[data-line]', linesEl).length && !(matsEl && $$('[data-mat]', matsEl).length)) { alert('Add at least one item.'); return false; }
    var cid = $('#customerId').value;
    if (['RM', 'MAT'].indexOf(type) < 0 && (!cid || cid === '0')) { alert('Please select or add a customer.'); $('#custSearch') && $('#custPicker').style.display !== 'none' && $('#custSearch').focus(); return false; }
    var bad = null;
    $$('[data-line]', linesEl).forEach(function (l, k) {
      if (bad) return;
      var sel = $('[data-item-select]', l), desc = $('[name$="[description]"]', l);
      if (!sel.value && !(desc && desc.value.trim())) bad = 'Item ' + (k + 1) + ': select an item.';
      if (rent) {
        var f = $('[data-rent-from]', l).value, t = $('[data-rent-to]', l).value;
        if (!f || !t) bad = 'Item ' + (k + 1) + ': rent and return dates are required.';
        else if (t < f) bad = 'Item ' + (k + 1) + ': the return date is before the rent date.';
      }
    });
    if (bad) { alert(bad); return false; }
    if (editing && num(form.dataset.total) < (cfg.paid || 0) - 0.001) { alert('The new total is lower than the amount already paid (' + fmt(cfg.paid) + '). Reverse a payment first.'); return false; }
    return true;
  }
  form.addEventListener('submit', function (e) {
    if (!validate()) { e.preventDefault(); return; }
    if (payRows && payTotals() > num(form.dataset.total) + 0.001) { e.preventDefault(); }
  });

  // ---- Year booking calendar for a rental line
  var calModal = $('#calModal'), calLine = null, calYear = 0, calPick = null;
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function iso(y, m, d) { return y + '-' + ('0' + (m + 1)).slice(-2) + '-' + ('0' + d).slice(-2); }
  function openCalendar(line) {
    var id = $('[data-item-select]', line).value;
    if (!id) { alert('Select the rental item first.'); return; }
    calLine = line; calPick = null;
    var f = $('[data-rent-from]', line).value;
    calYear = f ? +f.slice(0, 4) : +cfg.today.slice(0, 4);
    loadCalendar(); calModal.showModal();
  }
  function loadCalendar() {
    var id = $('[data-item-select]', calLine).value, ex = $('[name$="[item_id]"]', calLine);
    $('#calYear').textContent = calYear; $('#calGrid').innerHTML = '<p class="muted">Loading...</p>';
    fetch(cfg.urls.calendar + '&item_id=' + id + '&year=' + calYear, { headers: { 'X-Requested-With': 'fetch' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { $('#calGrid').innerHTML = '<p class="muted">' + esc(j.error || 'Could not load bookings.') + '</p>'; return; }
      var own = ex ? +ex.value : 0, days = {};
      var rank = { returned: 1, reserved: 2, stitched: 3, delivered: 4 };
      j.bookings.forEach(function (b) {
        if (b.id === own) return;
        var d = new Date(b.from + 'T00:00:00'), end = new Date(b.to + 'T00:00:00');
        while (d <= end) {
          var k = iso(d.getFullYear(), d.getMonth(), d.getDate());
          if (!days[k] || rank[b.status] > rank[days[k].status]) days[k] = b;
          d.setDate(d.getDate() + 1);
        }
      });
      $('#calTitle').textContent = 'Bookings - ' + j.item;
      renderYear(days);
      var list = j.bookings.filter(function (b) { return b.id !== own; });
      $('#calList').innerHTML = list.length ? '<table class="table"><thead><tr><th>Invoice</th><th>Customer</th><th>Period</th><th>Status</th></tr></thead><tbody>' + list.map(function (b) {
        return '<tr><td>' + esc(b.invoice) + '</td><td>' + esc(b.customer) + '</td><td class="nowrap">' + esc(b.from) + ' &rarr; ' + esc(b.to) + '</td><td><span class="cal-dot st-' + esc(b.status) + '"></span>' + esc(b.status) + '</td></tr>';
      }).join('') + '</tbody></table>' : '<p class="muted">No other bookings for this item in ' + calYear + '.</p>';
    });
  }
  function renderYear(days) {
    var f = $('[data-rent-from]', calLine).value, t = $('[data-rent-to]', calLine).value, html = '';
    for (var m = 0; m < 12; m++) {
      var first = new Date(calYear, m, 1).getDay(), count = new Date(calYear, m + 1, 0).getDate();
      html += '<div class="cal-month"><div class="cal-mname">' + MONTHS[m] + '</div><div class="cal-days"><i>S</i><i>M</i><i>T</i><i>W</i><i>T</i><i>F</i><i>S</i>';
      for (var b = 0; b < first; b++) html += '<span></span>';
      for (var d = 1; d <= count; d++) {
        var k = iso(calYear, m, d), bk = days[k], cls = bk ? 'st-' + bk.status : '';
        if (f && t && k >= f && k <= t) cls += ' pick';
        if (k === cfg.today) cls += ' today';
        html += '<button type="button" class="' + cls + '" data-day="' + k + '" title="' + (bk ? esc(bk.invoice + ' - ' + bk.customer + ' (' + bk.status + ')') : k) + '">' + d + '</button>';
      }
      html += '</div></div>';
    }
    $('#calGrid').innerHTML = html;
    $('#calGrid').dataset.days = JSON.stringify(days);
  }
  if (calModal) {
    $('#calPrev').addEventListener('click', function () { calYear--; loadCalendar(); });
    $('#calNext').addEventListener('click', function () { calYear++; loadCalendar(); });
    $('#calGrid').addEventListener('click', function (e) {
      var b = e.target.closest('[data-day]'); if (!b || !calLine) return;
      var fIn = $('[data-rent-from]', calLine), tIn = $('[data-rent-to]', calLine);
      if (fIn.readOnly) return;
      var k = b.getAttribute('data-day');
      if (!calPick) { calPick = k; fIn.value = k; tIn.value = k; $('#calHint').textContent = 'Rent date ' + k + ' set. Click the return date.'; }
      else { if (k < calPick) { fIn.value = k; tIn.value = calPick; } else tIn.value = k; calPick = null; $('#calHint').textContent = 'Period set: ' + fIn.value + ' to ' + tIn.value + '. Click a day to start again.'; }
      fIn.dataset.auto = '0'; tIn.dataset.auto = '0';
      renderYear(JSON.parse($('#calGrid').dataset.days || '{}'));
      checkAvail(calLine); recalc();
    });
  }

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

  if (cfg.lines && cfg.lines.length) cfg.lines.forEach(function (d) { addLine(d); }); else addLine();
  if (matsEl && cfg.mats) cfg.mats.forEach(function (m) { matsEl.insertAdjacentHTML('beforeend', matRow('materials', matSeq++, m)); });
  recalc();
})();
