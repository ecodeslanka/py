<?php use App\Core\Money; ?>
<?php include __DIR__ . '/doc_header.php'; ?>
<h2 class="text-center">LOAN AGREEMENT</h2>
<p class="small">This agreement is made on <?= e($l['disbursed_on']) ?> between <strong><?= e($tenant['legal_name'] ?: $tenant['name']) ?></strong> ("the Lender") and <strong><?= e($l['full_name']) ?></strong>, NIC <?= e($l['nic']) ?>, of <?= e($l['perm_address']) ?> ("the Borrower").</p>
<table class="table table-sm table-bordered small"><tbody>
 <tr><th>Loan number</th><td><?= e($l['loan_no']) ?></td><th>Product</th><td><?= e($l['product_name']) ?> (v<?= (int)$l['version_no'] ?>)</td></tr>
 <tr><th>Loan amount</th><td><?= money($l['principal']) ?></td><th>Net amount released</th><td><?= money($l['net_disbursed']) ?></td></tr>
 <?php if ((float)($l['savings_deduction'] ?? 0) > 0): ?><tr><th>Compulsory savings</th><td colspan="3"><?= money($l['savings_deduction']) ?> held back from the loan amount and credited to the Borrower's savings account <?= e(\App\Core\DB::value('SELECT account_no FROM savings_accounts WHERE id = ?', [$l['savings_account_id']])) ?>. It remains the Borrower's money and does not change the interest or instalments.</td></tr><?php endif; ?>
 <tr><th>Interest</th><td><?= (float)$l['interest_rate'] ?>% <?= $l['rate_period'] === 'monthly' ? 'per month' : 'per annum' ?> (<?= e($l['interest_method']) ?>)</td><th>Total interest</th><td><?= money($l['total_interest']) ?></td></tr>
 <tr><th>Fees</th><td><?= money($l['total_fees']) ?> (upfront <?= money($l['upfront_fees']) ?>)</td><th>Total payable</th><td><strong><?= money($l['total_payable']) ?></strong></td></tr>
 <tr><th>Repayment</th><td><?= (int)$l['term'] ?> × <?= e(frequency_label($l['frequency'])) ?></td><th>First / final due</th><td><?= e($l['first_due_date']) ?> / <?= e($l['maturity_date']) ?></td></tr>
 <tr><th>Late payment</th><td colspan="3"><?= $l['penalty_type'] === 'percent_month' ? (float)$l['penalty_rate'] . '% per month on overdue principal and interest' : ($l['penalty_type'] === 'fixed_day' ? money($l['penalty_rate']) . ' per day overdue' : 'None') ?>, after <?= (int)$l['grace_days'] ?> grace day(s).</td></tr>
 <tr><th>Early settlement</th><td colspan="3">Permitted. Settlement charge <?= (float)$l['early_settlement_pct'] ?>% of outstanding principal; unearned future interest is waived.</td></tr>
</tbody></table>
<h6>Repayment schedule</h6>
<table class="table table-sm table-bordered small"><thead><tr><th>#</th><th>Due date</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Fees</th><th class="num">Instalment</th><th class="num"><?= \App\Services\LoanService::scheduleBasis($schedule) === 'total' ? 'Balance payable' : 'Principal balance' ?></th></tr></thead><tbody>
<?php foreach ($schedule as $s): ?><tr><td><?= (int)$s['inst_no'] ?></td><td><?= e($s['due_date']) ?></td><td class="num"><?= money($s['principal_due']) ?></td><td class="num"><?= money($s['interest_due']) ?></td><td class="num"><?= money($s['fee_due']) ?></td><td class="num"><?= money(Money::toCents($s['principal_due']) + Money::toCents($s['interest_due']) + Money::toCents($s['fee_due'])) ?></td><td class="num"><?= money($s['balance_after']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<p class="small">The Borrower agrees to repay the loan according to the schedule above and acknowledges receipt of the disclosed terms. Payments are allocated in the order: <?= e($l['allocation_order']) ?>.</p>
<?php if ($guarantors): ?><p class="small">Guarantor(s): <?= e(implode(', ', array_map(fn($g) => $g['full_name'] . ' (' . $g['nic'] . ')', $guarantors))) ?></p><?php endif; ?>
<div class="row mt-5 small text-center"><div class="col">.......................<br>Borrower</div><?php foreach ($guarantors as $g): ?><div class="col">.......................<br>Guarantor</div><?php endforeach; ?><div class="col">.......................<br>For the Lender</div></div>
