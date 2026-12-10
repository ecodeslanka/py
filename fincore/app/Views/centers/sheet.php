<?php use App\Controllers\CenterController; $T = $sheet['totals']; ?>
<div class="d-flex justify-content-between border-bottom pb-2 mb-2"><div><div class="fw-bold fs-5"><?= e($tenant['name'] ?? '') ?></div><div class="fw-semibold">Center meeting &amp; collection sheet</div></div><img class="doc-logo" src="<?= asset('img/logo-word-t.png') ?>" alt="FINCORE"></div>
<table class="table table-sm table-borderless small mb-2"><tr><th>Center</th><td><?= e($c['code']) ?> · <?= e($c['name']) ?> (<?= e($c['village']) ?>)</td><th>Date</th><td><?= e($date) ?> · <?= e(CenterController::DAYS[(int)date('N', strtotime($date))]) ?></td></tr>
<tr><th>Branch</th><td><?= e($c['branch_name']) ?></td><th>Officer</th><td><?= e($c['officer_name']) ?></td></tr></table>
<table class="table table-sm table-bordered small"><thead><tr><th>#</th><th>Member</th><th>Loan</th><th class="num">Arrears</th><th class="num">Due</th><th class="num">Balance</th><th>Present</th><th style="width:90px">Paid</th><th style="width:90px">Sign</th></tr></thead><tbody>
<?php $i = 0; foreach ($sheet['groups'] as $g): ?>
 <tr class="table-light"><td colspan="9" class="fw-semibold"><?= e(trim($g['code'] . ' · ' . $g['name'], ' ·')) ?></td></tr>
 <?php foreach ($g['rows'] as $r): ?><tr><td><?= ++$i ?></td><td><?= e($r['name']) ?><br><span class="text-muted"><?= e($r['customer_no']) ?></span></td><td><?= e($r['loan_no']) ?></td><td class="num"><?= money($r['arrears']) ?></td><td class="num"><?= money($r['suggested']) ?></td><td class="num"><?= money($r['outstanding']) ?></td><td></td><td></td><td></td></tr><?php endforeach; ?>
<?php endforeach; ?>
<?php if (!$i): ?><tr><td colspan="9" class="text-muted">No active loans in this center.</td></tr><?php endif; ?>
</tbody><tfoot><tr class="fw-bold"><td colspan="3">Total (<?= (int)$T['loans'] ?> loans)</td><td class="num"><?= money($T['arrears']) ?></td><td class="num"><?= money($T['suggested']) ?></td><td class="num"><?= money($T['outstanding']) ?></td><td colspan="3"></td></tr></tfoot></table>
<div class="row mt-4 small"><div class="col-4">.......................<br>Field officer</div><div class="col-4 text-center">.......................<br>Center leader</div><div class="col-4 text-end">.......................<br>Branch manager</div></div>
