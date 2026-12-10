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
    const q = $('fSearch').value.toLowerCase(), f = $('fFilter').value;
    const queuedAmt = {};
    pending.forEach((x) => { if (x.type === 'payment') queuedAmt[x.loan_id] = (queuedAmt[x.loan_id] || 0) + Number(x.amount); });
    let due = 0, colQ = 0;
    const list = data.loans.filter((l) => {
      due += Number(l.due_now);
      if (f === 'due' && Number(l.due_now) <= 0) return false;
      return !q || [l.name, l.loan_no, l.nic, l.mobile, l.customer_no].join(' ').toLowerCase().includes(q);
    });
    pending.forEach((x) => { if (x.type === 'payment') colQ += Number(x.amount); });
    $('kCount').textContent = data.loans.length; $('kDue').textContent = m(due); $('kCol').textContent = m(Number(data.collected_today) + colQ);
    $('fList').innerHTML = list.map((l) => '<div class="field-card"><div class="d-flex justify-content-between"><div><div class="fw-semibold">' + esc(l.name) + '</div><div class="small text-muted">' + esc(l.loan_no) + ' · ' + esc(l.customer_no) + ' · <a href="tel:' + esc(l.mobile) + '">' + esc(l.mobile) + '</a></div><div class="small">' + esc(l.address) + '</div></div>' +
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
  $('fSearch').addEventListener('input', render); $('fFilter').addEventListener('change', render);
  $('fRefresh').addEventListener('click', load); $('fSync').addEventListener('click', () => { queue.forEach((q) => { if (q.state === 'failed') q.state = 'pending'; }); save(); sync(); });
  window.addEventListener('online', () => { render(); sync(); }); window.addEventListener('offline', render);
  setInterval(sync, 60000);
  render(); load().then(sync);
})();
</script>
<?php push_script(ob_get_clean()); ?>
