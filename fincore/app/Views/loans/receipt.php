<?php use App\Core\Money; ?>
<?php include __DIR__ . '/doc_header.php'; ?>
<div class="d-flex justify-content-between"><h2><?= e(t('receipt.title')) ?><?= $t['txn_type'] === 'settlement' ? ' – Final settlement' : '' ?></h2><div class="text-end"><div class="fw-bold"><?= e(t('receipt.no')) ?>: <?= e($t['txn_no']) ?></div><div><?= e(t('common.date')) ?>: <?= e($t['txn_date']) ?></div></div></div>
<?php if ($t['is_reversed']): ?><div class="alert alert-danger py-1 text-center fw-bold">REVERSED</div><?php endif; ?>
<table class="table table-sm table-borderless mt-2"><tbody>
 <tr><th style="width:40%"><?= e(t('receipt.received_from')) ?></th><td><?= e($l['full_name']) ?> (<?= e($l['customer_no']) ?>)</td></tr>
 <tr><th><?= e(t('common.loan')) ?></th><td><?= e($l['loan_no']) ?> · <?= e($l['product_name']) ?></td></tr>
 <tr><th><?= e(t('common.amount')) ?></th><td class="fs-5 fw-bold"><?= config('currency') ?> <?= money($t['amount']) ?></td></tr>
 <tr><th><?= e(t('receipt.method')) ?></th><td><?= e(ucwords(str_replace('_', ' ', (string)$t['method']))) ?> <?= $t['reference'] ? '· ' . e($t['reference']) : '' ?></td></tr>
</tbody></table>
<h6><?= e(t('receipt.allocation')) ?></h6>
<table class="table table-sm table-bordered"><thead><tr><th><?= e(t('common.penalty')) ?></th><th><?= e(t('common.fees')) ?></th><th><?= e(t('common.interest')) ?></th><th><?= e(t('common.principal')) ?></th><?php if ((float)$t['charge'] != 0): ?><th>Settlement charge</th><?php endif; ?></tr></thead>
<tbody><tr><td class="num"><?= money($t['penalty']) ?></td><td class="num"><?= money($t['fee']) ?></td><td class="num"><?= money($t['interest']) ?></td><td class="num"><?= money($t['principal']) ?></td><?php if ((float)$t['charge'] != 0): ?><td class="num"><?= money($t['charge']) ?></td><?php endif; ?></tr></tbody></table>
<table class="table table-sm table-borderless"><tbody>
 <tr><th style="width:40%"><?= e(t('receipt.remaining')) ?></th><td class="fw-bold"><?= config('currency') ?> <?= money($t['balance_after']) ?></td></tr>
 <tr><th><?= e(t('receipt.received_by')) ?></th><td><?= e($receiver) ?></td></tr>
</tbody></table>
<div class="row mt-4 small"><div class="col-6">.............................<br>Cashier signature</div><div class="col-6 text-end">.............................<br>Customer signature</div></div>
<p class="text-center small text-muted mt-3"><?= e($footer) ?><br>Computer generated receipt · <?= e($tenant['name']) ?> · Powered by FINCORE</p>
