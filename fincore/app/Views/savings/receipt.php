<?php
$title = ['deposit' => t('sav.deposit_receipt'), 'withdrawal' => t('sav.withdrawal_receipt'), 'loan_deduction' => t('sav.loan_receipt'), 'reversal' => t('sav.reversal_receipt')][$t['txn_type']] ?? t('sav.deposit_receipt');
$from = $t['txn_type'] === 'withdrawal' ? t('sav.paid_to') : t('receipt.received_from');
?>
<div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-3">
 <div><div class="fw-bold fs-5 text-navy"><?= e($tenant['name']) ?></div><div class="small text-muted"><?= e($tenant['legal_name']) ?> <?= $tenant['registration_no'] ? '· Reg. ' . e($tenant['registration_no']) : '' ?></div>
  <div class="small"><?= e($branch['name'] ?? '') ?> · <?= e(($branch['address'] ?? '') ?: $tenant['address']) ?> · <?= e(($branch['phone'] ?? '') ?: $tenant['phone']) ?></div></div>
 <img class="doc-logo" src="<?= asset('img/logo-word-t.png') ?>" alt="FINCORE">
</div>
<div class="d-flex justify-content-between"><h2><?= e($title) ?></h2><div class="text-end"><div class="fw-bold"><?= e(t('receipt.no')) ?>: <?= e($t['txn_no']) ?></div><div><?= e(t('common.date')) ?>: <?= e($t['txn_date']) ?></div></div></div>
<?php if ($t['is_reversed']): ?><div class="alert alert-danger py-1 text-center fw-bold">REVERSED</div><?php endif; ?>
<table class="table table-sm table-borderless mt-2"><tbody>
 <tr><th style="width:40%"><?= e($from) ?></th><td><?= e($c['full_name']) ?> (<?= e($c['customer_no']) ?>)<?= $c['nic'] ? ' · ' . e($c['nic']) : '' ?></td></tr>
 <tr><th><?= e(t('sav.account')) ?></th><td class="fw-semibold"><?= e($a['account_no']) ?></td></tr>
 <?php if ($loanNo): ?><tr><th><?= e(t('sav.from_loan')) ?></th><td><?= e($loanNo) ?></td></tr><?php endif; ?>
 <tr><th><?= e(t('common.amount')) ?></th><td class="fs-5 fw-bold"><?= config('currency') ?> <?= money($t['amount']) ?></td></tr>
 <tr><th><?= e(t('receipt.method')) ?></th><td><?= e(ucwords(str_replace('_', ' ', (string)$t['method']))) ?> <?= $t['reference'] ? '· ' . e($t['reference']) : '' ?></td></tr>
 <tr><th><?= e(t('sav.balance')) ?></th><td class="fw-bold"><?= config('currency') ?> <?= money($t['balance_after']) ?></td></tr>
 <?php if ($t['notes'] && !$loanNo): ?><tr><th><?= e(t('common.notes') !== 'common.notes' ? t('common.notes') : 'Note') ?></th><td><?= e($t['notes']) ?></td></tr><?php endif; ?>
 <tr><th><?= e(t('receipt.received_by')) ?></th><td><?= e($receiver) ?></td></tr>
</tbody></table>
<div class="row mt-4 small"><div class="col-6">.............................<br>Cashier signature</div><div class="col-6 text-end">.............................<br>Customer signature</div></div>
<p class="text-center small text-muted mt-3"><?= e($footer) ?><br>Computer generated receipt · <?= e($tenant['name']) ?> · Powered by FINCORE</p>
