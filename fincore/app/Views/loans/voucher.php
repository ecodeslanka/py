<?php include __DIR__ . '/doc_header.php'; ?>
<h2>Disbursement Voucher</h2>
<table class="table table-sm table-bordered"><tbody>
 <tr><th>Voucher / txn</th><td><?= e($t['txn_no'] ?? '') ?></td><th>Date</th><td><?= e($l['disbursed_on']) ?></td></tr>
 <tr><th>Borrower</th><td><?= e($l['full_name']) ?> (<?= e($l['customer_no']) ?>)</td><th>NIC</th><td><?= e($l['nic']) ?></td></tr>
 <tr><th>Loan</th><td><?= e($l['loan_no']) ?></td><th>Application</th><td><?= e($l['application_no']) ?></td></tr>
 <tr><th>Gross approved amount</th><td class="num"><?= money($l['principal']) ?></td><th>Deductions (fees)</th><td class="num"><?= money($l['upfront_fees']) ?></td></tr>
 <?php if ((float)($l['savings_deduction'] ?? 0) > 0): $sacc = \App\Core\DB::value('SELECT account_no FROM savings_accounts WHERE id = ?', [$l['savings_account_id']]); ?>
 <tr><th>Deductions (compulsory savings)</th><td class="num"><?= money($l['savings_deduction']) ?></td><th>Credited to savings account</th><td><?= e($sacc) ?></td></tr>
 <?php endif; ?>
 <tr><th>Net amount released</th><td class="num fw-bold"><?= money($l['net_disbursed']) ?></td><th>Method</th><td><?= e($l['disbursement_method']) ?> <?= e($l['disbursement_ref']) ?></td></tr>
 <?php if (!empty($l['topup_of_loan_id'])): $old = \App\Core\DB::value('SELECT loan_no FROM loans WHERE id = ?', [$l['topup_of_loan_id']]); ?>
 <tr><th>Less: settlement of loan <?= e($old) ?> (top-up)</th><td class="num"><?= money($l['topup_payoff']) ?></td><th>Cash paid to customer</th><td class="num fw-bold"><?= money(\App\Core\Money::fromCents(\App\Core\Money::toCents($l['net_disbursed']) - \App\Core\Money::toCents($l['topup_payoff']))) ?></td></tr>
 <?php endif; ?>
 <tr><th>Source account</th><td><?= e($t['account_name'] ?? '') ?></td><th>Authorised by</th><td><?= e($by) ?></td></tr>
</tbody></table>
<div class="row mt-5 small text-center"><div class="col">.......................<br>Prepared by</div><div class="col">.......................<br>Approved by</div><div class="col">.......................<br>Received by (borrower)</div></div>
