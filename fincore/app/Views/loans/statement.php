<?php use App\Core\Money; $settle = get('settlement') && $l['status'] === 'settled'; ?>
<?php include __DIR__ . '/doc_header.php'; ?>
<?php if ($settle): ?>
 <h2>Loan Settlement Letter</h2><p><?= date('Y-m-d') ?></p>
 <p><?= e($l['full_name']) ?><br><?= e($l['perm_address']) ?></p>
 <p>This is to confirm that loan <strong><?= e($l['loan_no']) ?></strong> (<?= e($l['product_name']) ?>) granted on <?= e($l['disbursed_on']) ?> for <?= config('currency') ?> <?= money($l['principal']) ?> has been fully settled on <strong><?= e($l['settled_on']) ?></strong>, and no amount is outstanding under this facility.</p>
 <p>Any collateral held in respect of this facility may be released as per our procedures.</p>
 <p class="mt-5">.................................<br>Authorised officer<br><?= e($tenant['name']) ?></p>
<?php else: ?>
<h2>Customer Loan Statement</h2>
<div class="row small mb-2"><div class="col-6"><strong><?= e($l['full_name']) ?></strong> (<?= e($l['customer_no']) ?>)<br><?= e($l['nic']) ?> · <?= e($l['mobile']) ?><br><?= e($l['perm_address']) ?></div>
<div class="col-6 text-end">Loan <strong><?= e($l['loan_no']) ?></strong> · <?= e($l['product_name']) ?><br>Disbursed <?= e($l['disbursed_on']) ?> · <?= money($l['principal']) ?><br><?= (int)$l['term'] ?> × <?= e(frequency_label($l['frequency'])) ?> @ <?= (float)$l['interest_rate'] ?>% · Statement date <?= today() ?></div></div>
<table class="table table-sm table-bordered small"><thead><tr><th>Date</th><th>Ref</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead><tbody>
<?php foreach ($txns as $t): if ($t['txn_type'] === 'writeoff') continue; $isD = $t['txn_type'] === 'disbursement'; ?>
 <tr><td><?= e($t['txn_date']) ?></td><td><?= e($t['txn_no']) ?></td><td><?= e(ucfirst($t['txn_type'])) ?><?= $t['is_reversed'] ? ' (reversed)' : '' ?></td><td class="num"><?= $isD ? money($t['principal']) : (Money::toCents($t['amount']) < 0 ? money(-Money::toCents($t['amount'])) : '') ?></td><td class="num"><?= !$isD && Money::toCents($t['amount']) > 0 ? money($t['amount']) : '' ?></td><td class="num"><?= $t['balance_after'] !== null ? money($t['balance_after']) : '' ?></td></tr>
<?php endforeach; ?></tbody></table>
<div class="row g-2 small"><div class="col-3">Principal outstanding<br><strong><?= money($pos['principal']) ?></strong></div><div class="col-3">Interest & fees due<br><strong><?= money($pos['interest'] + $pos['fee']) ?></strong></div><div class="col-3">Penalties<br><strong><?= money($pos['penalty']) ?></strong></div><div class="col-3">Arrears<br><strong class="text-danger"><?= money($pos['arrears']) ?></strong></div></div>
<p class="small text-muted mt-3">Balances shown are the total contractual amount outstanding (principal, interest, fees and penalties). Please contact your branch for a settlement quotation.</p>
<?php endif; ?>
