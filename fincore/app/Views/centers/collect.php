<?php use App\Core\Money; $T = $sheet['totals']; $cashOpts = []; foreach ($cashAccounts as $a) { $cashOpts[$a['id']] = $a['code'] . ' · ' . $a['name']; } ?>
<div class="fc-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
 <div><h1><i class="bi bi-collection"></i> <?= e($c['name']) ?></h1><span class="fc-sub"><?= e($c['code']) ?> · <?= e($c['village']) ?> · Center collection for <?= e($date) ?></span></div>
 <div class="d-flex gap-1"><a class="btn btn-sm btn-light" href="<?= url('centers/collect') ?>"><i class="bi bi-arrow-left-right"></i> Change center</a><a class="btn btn-sm btn-light" href="<?= url('centers/view', ['id' => $c['id']]) ?>">Center details</a></div>
</div>
<?php if (!$T['loans']): ?>
 <div class="alert alert-info">This center has no active loans to collect. Add members and disburse loans first.</div>
<?php else: ?>
<form method="post" id="ccForm" autocomplete="off"><?= csrf_field() ?><?= idempotency_field() ?><input type="hidden" name="center_id" value="<?= (int)$c['id'] ?>">
<div class="card mb-3"><div class="card-body row g-2 align-items-end">
 <div class="col-6 col-md-2"><label class="form-label">Date</label><input class="form-control" type="date" name="date" value="<?= e($date) ?>" max="<?= e(today()) ?>" onchange="location='<?= url('centers/collect', ['id' => $c['id']]) ?>&date='+this.value"></div>
 <div class="col-6 col-md-3"><label class="form-label">Cash account</label><select class="form-select" name="cash_account_id"><?= options($cashOpts) ?></select></div>
 <div class="col-md-3"><label class="form-label">Note</label><input class="form-control" name="note" maxlength="255" placeholder="Optional"></div>
 <div class="col-md-4 d-flex gap-1 flex-wrap">
  <button type="button" class="btn btn-outline-success" id="fillDue"><i class="bi bi-magic"></i> Fill all due</button>
  <button type="button" class="btn btn-outline-secondary" id="clearAll"><i class="bi bi-eraser"></i> Clear</button>
 </div>
</div></div>
<?php foreach ($sheet['groups'] as $g): ?>
<div class="card mb-3"><div class="card-header d-flex justify-content-between"><strong><?= e(trim($g['code'] . ' · ' . $g['name'], ' ·')) ?></strong><span class="small">Due <?= money($g['suggested']) ?> · Group total <strong class="grp-total" data-g="<?= (int)$g['id'] ?>">0.00</strong></span></div>
<div class="table-wrap"><table class="table table-sm align-middle mb-0"><thead><tr><th style="width:36px" title="Present"><i class="bi bi-person-check"></i></th><th>Member</th><th>Loan</th><th class="num">Arrears</th><th class="num">Due now</th><th class="num">Next</th><th class="num">Paid today</th><th class="num" style="width:150px">Collect</th></tr></thead><tbody>
<?php foreach ($g['rows'] as $r): ?>
 <tr class="<?= $r['arrears'] > 0 ? 'table-warning' : '' ?>">
  <td><input class="form-check-input" type="checkbox" name="present[<?= (int)$r['customer_id'] ?>]" value="1" checked></td>
  <td><?= e($r['name']) ?><div class="small text-muted"><?= e($r['customer_no']) ?> · <?= e($r['mobile']) ?></div></td>
  <td><a href="<?= url('loans/view', ['id' => $r['loan_id']]) ?>" target="_blank"><?= e($r['loan_no']) ?></a><?= $r['days_overdue'] ? ' <span class="badge bg-danger">' . (int)$r['days_overdue'] . 'd</span>' : '' ?></td>
  <td class="num <?= $r['arrears'] ? 'text-danger' : '' ?>"><?= money($r['arrears']) ?></td>
  <td class="num"><?= money($r['due_now']) ?></td>
  <td class="num small"><?= $r['next_due'] ? e($r['next_due']) . '<br>' . money($r['next_due_amount']) : '' ?></td>
  <td class="num text-success"><?= $r['collected'] ? money($r['collected']) : '' ?></td>
  <td><input class="form-control form-control-sm text-end amt" inputmode="decimal" name="amount[<?= (int)$r['loan_id'] ?>]" data-g="<?= (int)$g['id'] ?>" data-due="<?= e(Money::fromCents($r['suggested'])) ?>" data-max="<?= e(Money::fromCents($r['outstanding'])) ?>" value="<?= $r['suggested'] && !$r['collected'] ? e(Money::fromCents($r['suggested'])) : '' ?>"></td>
 </tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endforeach; ?>
<div class="card position-sticky bottom-0 shadow" style="z-index:5"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
 <div>Expected <strong><?= money($T['suggested']) ?></strong></div>
 <div>Members paying <strong id="cnt">0</strong></div>
 <div class="fs-5">Total <strong id="grand">0.00</strong></div>
 <button class="btn btn-success btn-lg ms-auto" id="postBtn"><i class="bi bi-check2-circle"></i> Post center collection</button>
</div></div>
</form>
<?php endif; ?>
<?php push_script(<<<'JS'
<script>
(() => {
  const f = document.getElementById('ccForm'); if (!f) return;
  const amts = [...f.querySelectorAll('.amt')];
  const num = v => { const n = parseFloat(String(v).replace(/,/g, '')); return isNaN(n) ? 0 : n; };
  const fmt = n => n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  function recalc() {
    let t = 0, c = 0; const g = {};
    amts.forEach(i => { const v = num(i.value); i.classList.toggle('is-invalid', v < 0 || v > num(i.dataset.max)); if (v > 0) { t += v; c++; g[i.dataset.g] = (g[i.dataset.g] || 0) + v; } });
    document.getElementById('grand').textContent = fmt(t); document.getElementById('cnt').textContent = c;
    document.querySelectorAll('.grp-total').forEach(el => el.textContent = fmt(g[el.dataset.g] || 0));
    return [t, c];
  }
  amts.forEach(i => { i.addEventListener('input', recalc); i.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const n = amts[amts.indexOf(i) + 1]; if (n) { n.focus(); n.select(); } } }); });
  document.getElementById('fillDue').onclick = () => { amts.forEach(i => { if (num(i.dataset.due) > 0) i.value = i.dataset.due; }); recalc(); };
  document.getElementById('clearAll').onclick = () => { amts.forEach(i => i.value = ''); recalc(); };
  f.addEventListener('submit', e => {
    const [t, c] = recalc();
    if (f.querySelector('.is-invalid')) { e.preventDefault(); alert('An amount is more than the loan outstanding.'); return; }
    if (!c) { e.preventDefault(); alert('Enter at least one amount.'); return; }
    if (!confirm('Post ' + c + ' payment(s) totalling ' + fmt(t) + '?')) { e.preventDefault(); return; }
    document.getElementById('postBtn').disabled = true;
  });
  recalc();
})();
</script>
JS); ?>
