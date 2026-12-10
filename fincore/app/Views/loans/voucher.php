<?php include __DIR__ . '/doc_header.php'; ?>
<h2>Disbursement Voucher</h2>
<table class="table table-sm table-bordered"><tbody>
 <tr><th>Voucher / txn</th><td><?= e($t['txn_no'] ?? '') ?></td><th>Date</th><td><?= e($l['disbursed_on']) ?></td></tr>
 <tr><th>Borrower</th><td><?= e($l['full_name']) ?> (<?= e($l['customer_no']) ?>)</td><th>NIC</th><td><?= e($l['nic']) ?></td></tr>
 <tr><th>Loan</th><td><?= e($l['loan_no']) ?></td><th>Application</th><td><?= e($l['application_no']) ?></td></tr>
 <tr><th>Gross approved amount</th><td class="num"><?= money($l['principal']) ?></td><th>Deductions (fees)</th><td class="num"><?= money($l['upfront_fees']) ?></td></tr>
 <tr><th>Net amount released</th><td class="num fw-bold"><?= money($l['net_disbursed']) ?></td><th>Method</th><td><?= e($l['disbursement_method']) ?> <?= e($l['disbursement_ref']) ?></td></tr>
 <tr><th>Source account</th><td><?= e($t['account_name'] ?? '') ?></td><th>Authorised by</th><td><?= e($by) ?></td></tr>
</tbody></table>
<div class="row mt-5 small text-center"><div class="col">.......................<br>Prepared by</div><div class="col">.......................<br>Approved by</div><div class="col">.......................<br>Received by (borrower)</div></div>
