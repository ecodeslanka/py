<?php $active = array_filter($txns, fn($t) => !$t['is_reversed']); ?>
<?php if (!$print): ?>
<div class="fc-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
 <div><h1>Center collection <?= e($b['batch_no']) ?></h1><span class="fc-sub"><?= e($c['name']) ?> · <?= e($b['collection_date']) ?> · <?= e($b['collector']) ?> · <?= e(ucfirst($b['source'])) ?></span></div>
 <div class="d-flex gap-1"><a class="btn btn-sm btn-light" target="_blank" href="<?= url('centers/batch', ['id' => $b['id'], 'print' => 1]) ?>"><i class="bi bi-printer"></i> Print summary</a>
 <?php if (can('centers.collect') && can('payments.create')): ?><a class="btn btn-sm btn-success" href="<?= url('centers/collect') ?>"><i class="bi bi-collection"></i> Next center</a><?php endif; ?>
 <a class="btn btn-sm btn-light" href="<?= url('centers/view', ['id' => $c['id']]) ?>">Center</a></div>
</div>
<?php else: ?>
<div class="d-flex justify-content-between border-bottom pb-2 mb-3"><div><div class="fw-bold fs-5"><?= e($tenant['name'] ?? '') ?></div><div>Center collection summary</div></div><img class="doc-logo" src="<?= asset('img/logo-word-t.png') ?>" alt="FINCORE"></div>
<table class="table table-sm table-borderless"><tr><th>Batch</th><td><?= e($b['batch_no']) ?></td><th>Date</th><td><?= e($b['collection_date']) ?></td></tr><tr><th>Center</th><td><?= e($c['code']) ?> · <?= e($c['name']) ?></td><th>Collected by</th><td><?= e($b['collector']) ?></td></tr></table>
<?php endif; ?>
<div class="row g-2 mb-3 <?= $print ? 'd-none' : '' ?>">
 <div class="col-6 col-md-3"><div class="kpi k-green"><div class="kpi-label">Total collected</div><div class="kpi-value"><?= money($b['total_amount']) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Receipts</div><div class="kpi-value"><?= count($active) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Attendance</div><div class="kpi-value"><?= $b['attendance'] !== null ? (int)$b['attendance'] : '—' ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi <?= $b['failed_count'] ? 'k-red' : '' ?>"><div class="kpi-label">Not posted</div><div class="kpi-value"><?= (int)$b['failed_count'] ?></div></div></div>
</div>
<div class="card"><div class="table-wrap"><table class="table table-sm mb-0"><thead><tr><th>Group</th><th>Member</th><th>Loan</th><th>Receipt</th><th class="num">Amount</th><?php if ($print): ?><th>Signature</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($txns as $t): ?><tr class="<?= $t['is_reversed'] ? 'text-decoration-line-through text-muted' : '' ?>"><td><?= e($t['group_name']) ?></td><td><?= e($t['full_name']) ?> <span class="small text-muted"><?= e($t['customer_no']) ?></span></td><td><?= e($t['loan_no']) ?></td>
 <td><?php if ($print): ?><?= e($t['txn_no']) ?><?php else: ?><a href="<?= url('loans/receipt', ['id' => $t['id']]) ?>" target="_blank"><?= e($t['txn_no']) ?></a><?php endif; ?><?= $t['is_reversed'] ? ' (reversed)' : '' ?></td><td class="num"><?= money($t['amount']) ?></td><?php if ($print): ?><td style="width:120px"></td><?php endif; ?></tr><?php endforeach; ?>
<?php if (!$txns): ?><tr><td colspan="6" class="text-muted">No receipts in this batch.</td></tr><?php endif; ?>
</tbody><tfoot><tr class="fw-bold"><td colspan="4">Total</td><td class="num"><?= money($b['total_amount']) ?></td><?php if ($print): ?><td></td><?php endif; ?></tr></tfoot></table></div></div>
<?php if ($b['note']): ?><p class="small mt-2">Note: <?= e($b['note']) ?></p><?php endif; ?>
<?php if ($print): ?><div class="row mt-5 small"><div class="col-4">.......................<br>Collected by</div><div class="col-4 text-center">.......................<br>Center leader</div><div class="col-4 text-end">.......................<br>Cashier / verified</div></div><?php endif; ?>
