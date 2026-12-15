/* FINCORE shared UI behaviour */
(function () {
  const t = document.getElementById('fcToggle');
  const s = document.getElementById('fcSidebar');
  if (t && s) {
    t.addEventListener('click', () => s.classList.toggle('show'));
    document.addEventListener('click', (e) => {
      if (s.classList.contains('show') && !s.contains(e.target) && !t.contains(e.target)) s.classList.remove('show');
    });
  }

  // Keep dates, times and reference numbers (2026-12-10, LN-000036, CUS-000012) on one line in tables
  const oneLine = /^(\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?|[A-Z]{2,5}-\d{3,}|\d{1,2}:\d{2}(:\d{2})?)$/;
  document.querySelectorAll('.table td, .table td > a, .table td > span').forEach((el) => {
    if (el.children.length === 0 && oneLine.test(el.textContent.trim())) el.classList.add('nowrap');
  });

  // Confirmation prompts
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    if (el.tagName !== 'FORM') el.addEventListener('click', (e) => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
    else el.addEventListener('submit', (e) => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
  });

  // Prevent double submit on any form marked data-once (payments, disbursements)
  document.querySelectorAll('form[data-once]').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      if (f.dataset.submitted) { e.preventDefault(); return; }
      f.dataset.submitted = '1';
      f.querySelectorAll('button[type=submit],button:not([type])').forEach((b) => { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing…'; });
    });
  });

  // Register service worker (PWA)
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('sw.js').catch(() => {}));
  }
})();

window.fcMoney = function (n) {
  return Number(n || 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

window.fcPost = async function (url, data) {
  const body = new URLSearchParams(data);
  body.append('_csrf', window.FC.csrf);
  const r = await fetch(url, { method: 'POST', body, headers: { 'X-CSRF-Token': window.FC.csrf, 'Accept': 'application/json' }, credentials: 'same-origin' });
  return r.json();
};

/* Render a calculated schedule (from applications/preview) into a container */
window.fcRenderSchedule = function (el, calc) {
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const m = window.fcMoney;
  let h = '<div class="row g-2 mb-2">' +
    [['Instalment', m(calc.instalment)], ['Total interest', m(calc.total_interest)], ['Total fees', m(calc.total_fees) + (calc.upfront_fees > 0 ? ' (upfront ' + m(calc.upfront_fees) + ')' : '')],
     ...(Number(calc.savings_deduction) > 0 ? [['Compulsory savings', m(calc.savings_deduction)]] : []),
     ['Net disbursed', m(calc.net_disbursed)], ['Total payable', m(calc.total_payable)], ['Effective annual rate', calc.effective_annual_rate + '%']]
      .map(([k, v]) => '<div class="col-6 col-md-4"><div class="kpi"><div class="kpi-label">' + k + '</div><div class="kpi-value" style="font-size:16px">' + v + '</div></div></div>').join('') + '</div>';
  h += '<div class="small text-muted mb-1">Indicative schedule (estimate) · first due ' + esc(calc.first_due_date) + ' · maturity ' + esc(calc.maturity_date) + ' · contractual values are fixed at disbursement.</div>';
  h += '<div class="table-wrap" style="max-height:360px;overflow:auto"><table class="table table-sm table-hover"><thead><tr><th>#</th><th>Due date</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Fees</th><th class="num">Total due</th><th class="num">' + (calc.balance_basis === 'total' ? 'Balance payable' : 'Principal balance') + '</th></tr></thead><tbody>';
  calc.schedule.forEach((r) => { h += '<tr><td>' + r.inst_no + '</td><td>' + esc(r.due_date) + '</td><td class="num">' + m(r.principal) + '</td><td class="num">' + m(r.interest) + '</td><td class="num">' + m(r.fee) + '</td><td class="num fw-semibold">' + m(r.total) + '</td><td class="num">' + m(r.balance) + '</td></tr>'; });
  h += '</tbody></table></div>';
  el.innerHTML = h;
};
