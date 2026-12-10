<?php $uid = (int)\App\Core\Auth::id(); ?>
<div class="fc-page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
 <div><h1><?= e(t('menu.field')) ?></h1><span class="fc-sub" id="fStatus">Loading…</span></div>
 <div class="d-flex gap-1"><span class="badge align-self-center" id="fNet"></span>
  <button class="btn btn-sm btn-light" id="fRefresh"><i class="bi bi-arrow-repeat"></i> Refresh list</button>
  <button class="btn btn-sm btn-primary" id="fSync"><i class="bi bi-cloud-upload"></i> Sync <span class="badge bg-light text-dark" id="fQ">0</span></button></div>
</div>
<div class="row g-2 mb-2">
 <div class="col-4"><div class="kpi"><div class="kpi-label">Customers</div><div class="kpi-value" id="kCount">-</div></div></div>
 <div class="col-4"><div class="kpi k-orange"><div class="kpi-label">Due now</div><div class="kpi-value" id="kDue">-</div></div></div>
 <div class="col-4"><div class="kpi k-green"><div class="kpi-label">Collected today</div><div class="kpi-value" id="kCol">-</div></div></div>
</div>
<div class="d-flex gap-2 mb-2 d-none" id="fCenterBar"><select class="form-select" id="fCenter"><option value="">All customers</option></select><button class="btn btn-success text-nowrap d-none" id="fCenterCollect"><i class="bi bi-collection"></i> Collect center</button></div>
<div class="d-flex gap-2 mb-2"><input class="form-control" id="fSearch" placeholder="Search name, loan no, NIC, mobile"><select class="form-select" id="fFilter" style="max-width:150px"><option value="due">Due / arrears</option><option value="all">All</option></select></div>
<div id="fList"></div>

<div class="modal fade" id="fModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="fForm">
 <div class="modal-header py-2"><h6 class="modal-title" id="fmTitle"></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body">
  <div class="small mb-2" id="fmInfo"></div>
  <label class="form-label">Outcome</label>
  <select class="form-select mb-2" id="fmOutcome"><option value="paid">Paid</option><option value="partial">Partial payment</option><option value="promise">Promise to pay</option><option value="not_home">Not at home</option><option value="refused">Refused</option><option value="other">Other</option></select>
  <div id="fmPay"><label class="form-label">Amount received (cash)</label><input class="form-control form-control-lg fw-bold mb-2" id="fmAmount" inputmode="decimal"></div>
  <div id="fmPtp" class="row g-2 d-none"><div class="col-6"><label class="form-label">Promise date</label><input class="form-control" type="date" id="fmPtpDate"></div><div class="col-6"><label class="form-label">Promised amount</label><input class="form-control" id="fmPtpAmt" inputmode="decimal"></div></div>
  <label class="form-label mt-2">Note</label><input class="form-control" id="fmNote" maxlength="200">
  <div class="form-text">Saved on this device first and synced automatically when online. Each entry is applied once, even if sync is retried.</div>
 </div>
 <div class="modal-footer py-2"><button class="btn btn-success w-100" id="fmSave">Save</button></div></form></div></div></div>
<div class="modal fade" id="cModal" tabindex="-1"><div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content"><form id="cForm">
 <div class="modal-header py-2"><h6 class="modal-title" id="cmTitle">Center collection</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body p-2">
  <div class="d-flex gap-2 mb-2"><button type="button" class="btn btn-sm btn-outline-success" id="cmFill">Fill all due</button><button type="button" class="btn btn-sm btn-outline-secondary" id="cmClear">Clear</button></div>
  <div id="cmRows"></div>
  <div class="form-text">Each member's payment is saved on this device and synced as one center collection batch. Leave blank for members who did not pay; tick "absent" to record a not-at-home visit.</div>
 </div>
 <div class="modal-footer py-2 d-flex justify-content-between"><div>Total <strong id="cmTotal">0.00</strong> · <span id="cmCount">0</span> paying</div><button class="btn btn-success" id="cmSave">Save all</button></div></form></div></div></div>
<?php ob_start(); ?>
<script>
(function () {
  const UID = <?= $uid ?>, DKEY = 'fc_field_data_' + UID, QKEY = 'fc_field_queue_' + UID;
  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const m = window.fcMoney;
  let data = JSON.parse(localStorage.getItem(DKEY) || 'null');
  let queue = JSON.parse(localStorage.getItem(QKEY) || '[]');
  let current = null, syncing = false;
  const device = localStorage.getItem('fc_device') || (() => { const d = 'dev-' + Math.random().toString(36).slice(2, 10); localStorage.setItem('fc_device', d); return d; })();
  const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); }));
  const save = () => { localStorage.setItem(QKEY, JSON.stringify(queue)); render(); };
  const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);

  function render() {
    $('fNet').className = 'badge align-self-center ' + (navigator.onLine ? 'bg-success' : 'bg-secondary');
    $('fNet').textContent = navigator.onLine ? 'Online' : 'Offline';
    const pending = queue.filter((q) => q.state !== 'done');
    $('fQ').textContent = pending.length;
    if (!data) { $('fStatus').textContent = navigator.onLine ? 'Loading…' : 'Offline and no saved list on this device.'; $('fList').innerHTML = ''; return; }
    $('fStatus').textContent = data.officer + ' · list saved ' + new Date(data.generated_at).toLocaleString();
    const centers = data.centers || [], sel = $('fCenter');
    $('fCenterBar').classList.toggle('d-none', !centers.length);
    if (sel.options.length !== centers.length + 1) {
      const keep = sel.value || localStorage.getItem('fc_field_center') || '';
      const DAYS = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
      sel.innerHTML = '<option value="">All customers</option>' + centers.map((c) => '<option value="' + c.id + '">' + esc(c.name) + (c.meeting_day ? ' · ' + DAYS[c.meeting_day] + ' ' + esc(c.meeting_time || '') : '') + '</option>').join('');
      if (centers.some((c) => String(c.id) === keep)) sel.value = keep;
    }
    $('fCenterCollect').classList.toggle('d-none', !sel.value || data.can_pay === false);
    const q = $('fSearch').value.toLowerCase(), f = $('fFilter').value;
    const queuedAmt = {};
    pending.forEach((x) => { if (x.type === 'payment') queuedAmt[x.loan_id] = (queuedAmt[x.loan_id] || 0) + Number(x.amount); });
    let due = 0, colQ = 0;
    const ctr = $('fCenter').value;
    const list = data.loans.filter((l) => {
      if (ctr && String(l.center_id) !== ctr) return false;
      due += Number(l.due_now);
      if (f === 'due' && Number(l.due_now) <= 0) return false;
      return !q || [l.name, l.loan_no, l.nic, l.mobile, l.customer_no].join(' ').toLowerCase().includes(q);
    });
    pending.forEach((x) => { if (x.type === 'payment') colQ += Number(x.amount); });
    $('kCount').textContent = data.loans.length; $('kDue').textContent = m(due); $('kCol').textContent = m(Number(data.collected_today) + colQ);
    $('fList').innerHTML = list.map((l) => '<div class="field-card"><div class="d-flex justify-content-between"><div><div class="fw-semibold">' + esc(l.name) + '</div><div class="small text-muted">' + esc(l.loan_no) + ' · ' + esc(l.customer_no) + (l.group ? ' · ' + esc(l.group) : '') + ' · <a href="tel:' + esc(l.mobile) + '">' + esc(l.mobile) + '</a></div><div class="small">' + esc(l.address) + '</div></div>' +
      '<div class="text-end"><div class="amt">' + m(l.due_now) + '</div>' + (Number(l.arrears) > 0 ? '<div class="small text-danger">Arrears ' + m(l.arrears) + ' · ' + l.days_overdue + 'd</div>' : '<div class="small text-muted">Next ' + esc(l.next_due || '-') + '</div>') +
      (queuedAmt[l.id] ? '<div class="small text-success">Queued ' + m(queuedAmt[l.id]) + '</div>' : '') + '</div></div>' +
      '<button class="btn btn-sm btn-success w-100 mt-2" data-loan="' + l.id + '"><i class="bi bi-cash"></i> Collect / record visit</button></div>').join('') || '<div class="text-muted p-3">No customers match.</div>';
    const recent = queue.slice(-15).reverse();
    if (recent.length) $('fList').innerHTML += '<h6 class="mt-3">This device</h6>' + recent.map((x) => '<div class="small border-bottom py-1 d-flex justify-content-between"><span>' + esc(x.loan_no) + ' · ' + esc(x.outcome) + (x.type === 'payment' ? ' · ' + m(x.amount) : '') + '</span><span class="' + (x.state === 'done' ? 'text-success' : x.state === 'failed' ? 'text-danger' : 'text-muted') + '">' + (x.state === 'done' ? (x.receipt_no || 'synced') : x.state === 'failed' ? esc(x.error) : 'waiting to sync') + '</span></div>').join('');
  }

  async function load() {
    if (!navigator.onLine) return render();
    try {
      const r = await fetch('index.php?r=api/field_data', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (r.status === 401) { $('fStatus').textContent = 'Session expired - please log in again. Queued entries are kept on this device.'; return; }
      const j = await r.json();
      if (j.ok) { data = j; window.FC.csrf = j.csrf; localStorage.setItem(DKEY, JSON.stringify(j)); }
    } catch (e) { /* offline: keep cached list */ }
    render();
  }

  async function sync() {
    const items = queue.filter((q) => q.state === 'pending');
    if (syncing || !items.length || !navigator.onLine) return render();
    syncing = true; $('fSync').disabled = true;
    try {
      const r = await fetch('index.php?r=api/sync', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.FC.csrf, Accept: 'application/json' }, body: JSON.stringify({ device_id: device, items }) });
      const j = await r.json();
      if (j.ok) {
        j.results.forEach((res) => {
          const it = queue.find((q) => q.client_uuid === res.client_uuid); if (!it) return;
          if (res.status === 'failed') { it.state = 'failed'; it.error = res.error; } else { it.state = 'done'; it.receipt_no = res.receipt_no; }
        });
        queue = queue.filter((q) => q.state !== 'done' || Date.now() - q.created < 86400000 * 2);
        save(); await load();
      } else { $('fStatus').textContent = 'Sync failed: ' + (j.error || r.status) + '. Entries remain queued.'; }
    } catch (e) { $('fStatus').textContent = 'Could not reach the server. Entries remain queued.'; }
    syncing = false; $('fSync').disabled = false; render();
  }

  const modal = new bootstrap.Modal($('fModal'));
  $('fList').addEventListener('click', (e) => {
    const b = e.target.closest('[data-loan]'); if (!b) return;
    current = data.loans.find((l) => l.id === Number(b.dataset.loan));
    $('fmTitle').textContent = current.name + ' · ' + current.loan_no;
    $('fmInfo').innerHTML = 'Due now <b>' + m(current.due_now) + '</b> · arrears ' + m(current.arrears) + ' · outstanding ' + m(current.outstanding);
    $('fmOutcome').value = 'paid'; $('fmAmount').value = Number(current.due_now) > 0 ? current.due_now : current.next_due_amount; $('fmNote').value = ''; $('fmPtpDate').value = ''; $('fmPtpAmt').value = '';
    toggle(); modal.show();
  });
  function toggle() { const o = $('fmOutcome').value; $('fmPay').classList.toggle('d-none', !['paid', 'partial'].includes(o)); $('fmPtp').classList.toggle('d-none', o !== 'promise'); }
  $('fmOutcome').addEventListener('change', toggle);
  $('fForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const o = $('fmOutcome').value, pay = ['paid', 'partial'].includes(o);
    const amt = Number($('fmAmount').value);
    if (pay && !(amt > 0)) { alert('Enter the amount received.'); return; }
    if (pay && amt > Number(current.outstanding)) { alert('Amount exceeds the outstanding balance.'); return; }
    if (o === 'promise' && !$('fmPtpDate').value) { alert('Enter the promised payment date.'); return; }
    const item = { client_uuid: uuid(), type: pay ? 'payment' : 'visit', loan_id: current.id, loan_no: current.loan_no, amount: pay ? amt.toFixed(2) : null, outcome: o, date: today(), note: $('fmNote').value,
      ptp_date: $('fmPtpDate').value || null, ptp_amount: $('fmPtpAmt').value || null, created: Date.now(), state: 'pending' };
    const fin = () => { queue.push(item); save(); modal.hide(); sync(); };
    if (navigator.geolocation) navigator.geolocation.getCurrentPosition((p) => { item.lat = p.coords.latitude.toFixed(7); item.lng = p.coords.longitude.toFixed(7); fin(); }, fin, { timeout: 3000, maximumAge: 60000 }); else fin();
  });
  // ---- Center (group) collection: one screen for every member of the center ----
  const cModal = new bootstrap.Modal($('cModal'));
  let cRows = [];
  $('fCenter').addEventListener('change', () => { localStorage.setItem('fc_field_center', $('fCenter').value); render(); });
  $('fCenterCollect').addEventListener('click', () => {
    const cid = $('fCenter').value, c = (data.centers || []).find((x) => String(x.id) === cid); if (!c) return;
    cRows = data.loans.filter((l) => String(l.center_id) === cid);
    $('cmTitle').textContent = c.name + ' · ' + cRows.length + ' loans';
    let grp = null;
    $('cmRows').innerHTML = cRows.map((l, i) => {
      // Same rule as the cashier screen: what is due now, else the next installment if it falls within this meeting week.
      const weekAhead = new Date(Date.now() + 6 * 86400000 - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      const sug = Number(l.due_now) > 0 ? l.due_now : (l.next_due && l.next_due <= weekAhead ? l.next_due_amount : '');
      const head = l.group !== grp ? '<div class="fw-semibold small bg-light px-2 py-1 mt-2">' + esc((grp = l.group) || 'No group') + '</div>' : '';
      return head + '<div class="d-flex align-items-center gap-2 border-bottom py-1"><div class="flex-grow-1"><div>' + esc(l.name) + '</div><div class="small text-muted">' + esc(l.loan_no) + ' · due ' + m(l.due_now) + (Number(l.arrears) > 0 ? ' · <span class="text-danger">arr ' + m(l.arrears) + '</span>' : '') + '</div></div>' +
        '<label class="small text-muted"><input type="checkbox" class="form-check-input cm-abs" data-i="' + i + '"> absent</label>' +
        '<input class="form-control form-control-sm text-end cm-amt" style="width:110px" inputmode="decimal" data-i="' + i + '" data-due="' + esc(sug) + '" value="' + esc(sug) + '"></div>';
    }).join('') || '<div class="text-muted p-2">No active loans in this center.</div>';
    cTotal(); cModal.show();
  });
  function cTotal() { let t = 0, n = 0; document.querySelectorAll('.cm-amt').forEach((i) => { const v = Number(i.value); if (v > 0) { t += v; n++; } }); $('cmTotal').textContent = m(t); $('cmCount').textContent = n; }
  $('cmRows').addEventListener('input', cTotal);
  $('cmRows').addEventListener('change', (e) => { if (e.target.classList.contains('cm-abs')) { const a = document.querySelector('.cm-amt[data-i="' + e.target.dataset.i + '"]'); if (e.target.checked) a.value = ''; a.disabled = e.target.checked; cTotal(); } });
  $('cmFill').addEventListener('click', () => { document.querySelectorAll('.cm-amt:not(:disabled)').forEach((i) => { i.value = i.dataset.due; }); cTotal(); });
  $('cmClear').addEventListener('click', () => { document.querySelectorAll('.cm-amt').forEach((i) => { i.value = ''; }); cTotal(); });
  $('cForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const batch = uuid(), items = [];
    for (const i of document.querySelectorAll('.cm-amt')) {
      const l = cRows[Number(i.dataset.i)], v = Number(i.value), absent = document.querySelector('.cm-abs[data-i="' + i.dataset.i + '"]').checked;
      if (i.value !== '' && !(v > 0)) { alert('Invalid amount for ' + l.name); return; }
      if (v > Number(l.outstanding)) { alert('Amount for ' + l.name + ' exceeds the outstanding balance.'); return; }
      if (v > 0) items.push({ client_uuid: uuid(), type: 'payment', loan_id: l.id, loan_no: l.loan_no, amount: v.toFixed(2), outcome: 'paid', date: today(), note: 'Center collection', center_batch: batch, created: Date.now(), state: 'pending' });
      else if (absent) items.push({ client_uuid: uuid(), type: 'visit', loan_id: l.id, loan_no: l.loan_no, amount: null, outcome: 'not_home', date: today(), note: 'Absent at center meeting', created: Date.now(), state: 'pending' });
    }
    if (!items.length) { alert('Enter at least one amount.'); return; }
    const total = items.reduce((a, x) => a + Number(x.amount || 0), 0);
    if (!confirm('Save ' + items.filter((x) => x.type === 'payment').length + ' payment(s) totalling ' + m(total) + '?')) return;
    queue.push(...items); save(); cModal.hide(); sync();
  });

  $('fSearch').addEventListener('input', render); $('fFilter').addEventListener('change', render);
  $('fRefresh').addEventListener('click', load); $('fSync').addEventListener('click', () => { queue.forEach((q) => { if (q.state === 'failed') q.state = 'pending'; }); save(); sync(); });
  window.addEventListener('online', () => { render(); sync(); }); window.addEventListener('offline', render);
  setInterval(sync, 60000);
  render(); load().then(sync);
})();
</script>
<?php push_script(ob_get_clean()); ?>
