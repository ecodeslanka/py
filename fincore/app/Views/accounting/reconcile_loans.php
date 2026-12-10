<?php use App\Core\Money; ?>
<div class="fc-page-head"><h1>Loan sub-ledger reconciliation</h1><span class="fc-sub">Checks that loan records and the general ledger agree</span></div>
<div class="row g-2 mb-3">
 <div class="col-md-4"><div class="kpi"><div class="kpi-label">GL loan portfolio (1100)</div><div class="kpi-value"><?= money($gl) ?></div></div></div>
 <div class="col-md-4"><div class="kpi"><div class="kpi-label">Sub-ledger principal outstanding</div><div class="kpi-value"><?= money($sub) ?></div></div></div>
 <div class="col-md-4"><div class="kpi <?= $gl === $sub ? 'k-green' : 'k-red' ?>"><div class="kpi-label">Difference</div><div class="kpi-value"><?= money($gl - $sub) ?></div><div class="kpi-sub"><?= $gl === $sub ? 'Reconciled' : 'Investigate' ?></div></div></div>
</div>
<div class="row g-3"><div class="col-lg-6"><div class="card"><div class="card-header">Daily receipts vs cash/bank postings (30 days)</div><div class="table-wrap"><table class="table table-sm"><thead><tr><th>Date</th><th class="num">Loan receipts</th><th class="num">Cash/bank GL</th><th></th></tr></thead><tbody>
<?php foreach ($receipts as $r): $ok = Money::toCents($r['sub']) === Money::toCents($r['gl']); ?><tr><td><?= e($r['d']) ?></td><td class="num"><?= money($r['sub']) ?></td><td class="num"><?= money($r['gl']) ?></td><td><?= $ok ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-exclamation-triangle text-danger"></i>' ?></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
<div class="col-lg-6"><div class="card mb-3"><div class="card-header">Loan transactions without a journal</div><div class="card-body small"><?php if (!$txnsNoJournal): ?><span class="text-success">None</span><?php endif; ?><?php foreach ($txnsNoJournal as $t): ?><div><a href="<?= url('loans/view', ['id' => $t['loan_id'], 'tab' => 'txns']) ?>"><?= e($t['loan_no']) ?></a> <?= e($t['txn_no'] . ' ' . $t['txn_type'] . ' ' . $t['txn_date']) ?> <?= money($t['amount']) ?></div><?php endforeach; ?></div></div>
<div class="card"><div class="card-header">Unbalanced journals</div><div class="card-body small"><?php if (!$unbalanced): ?><span class="text-success">None</span><?php endif; ?><?php foreach ($unbalanced as $j): ?><div><?= e($j['journal_no']) ?> Dr <?= money($j['dr']) ?> / Cr <?= money($j['cr']) ?></div><?php endforeach; ?></div></div></div></div>
