<?php $labels = ['deposit' => 'Deposit', 'withdrawal' => 'Withdrawal', 'loan_deduction' => 'From loan', 'reversal' => 'Reversal']; ?>
<div class="fc-page-head"><h1><i class="bi bi-piggy-bank"></i> <?= e($a['account_no']) ?></h1><span class="fc-sub"><a href="<?= url('customers/view', ['id' => $c['id']]) ?>"><?= e($c['full_name']) ?></a> · <?= e($c['customer_no']) ?> · <?= e($c['branch']) ?> · opened <?= e($a['opened_on']) ?> <?= status_badge($a['status']) ?></span>
 <div class="fc-actions"><a class="btn btn-sm btn-light" href="<?= url('savings') ?>"><i class="bi bi-arrow-left"></i> <?= e(t('menu.savings')) ?></a></div></div>
<?php if ($printed): ?><div class="alert alert-success py-2 d-flex align-items-center gap-2"><i class="bi bi-check2-circle"></i> <?php $pt = \App\Core\DB::row('SELECT txn_no, txn_type, amount FROM savings_transactions WHERE id = ? AND account_id = ?', [$printed, $a['id']]); ?><?= $pt ? e(ucfirst($pt['txn_type'])) . ' ' . e($pt['txn_no']) . ' of ' . money($pt['amount']) . ' saved.' : 'Saved.' ?> <a class="btn btn-sm btn-success" target="_blank" href="<?= url('savings/receipt', ['id' => $printed]) ?>"><i class="bi bi-printer"></i> Print receipt</a></div><?php endif; ?>
<div class="row g-3 mb-3">
 <div class="col-6 col-md-4"><div class="kpi"><div class="kpi-label">Balance</div><div class="kpi-value text-success"><?= money($a['balance'], true) ?></div></div></div>
 <div class="col-6 col-md-4"><div class="kpi"><div class="kpi-label">Total paid in</div><div class="kpi-value"><?= money($totals['paid_in']) ?></div><div class="kpi-sub">deposits + compulsory savings from loans</div></div></div>
 <div class="col-6 col-md-4"><div class="kpi"><div class="kpi-label">Total withdrawn</div><div class="kpi-value"><?= money($totals['paid_out']) ?></div></div></div>
</div>
<div class="row g-3">
<div class="col-lg-4">
 <?php if ($a['status'] === 'active'): ?>
 <?php if (can('savings.deposit')): ?><div class="card mb-3 border-success"><div class="card-header text-success"><i class="bi bi-box-arrow-in-down"></i> Deposit</div><div class="card-body">
  <form method="post" data-once id="depForm"><?= csrf_field() ?><?= idempotency_field() ?><input type="hidden" name="do" value="deposit">
   <label class="form-label req">Amount</label><input class="form-control mb-2" name="amount" inputmode="decimal" required>
   <div class="row g-2"><div class="col-6"><label class="form-label">Date</label><input class="form-control form-control-sm" type="date" name="date" value="<?= today() ?>" max="<?= today() ?>"></div>
   <div class="col-6"><label class="form-label">Method</label><select class="form-select form-select-sm" name="method"><?= options(['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'mobile_wallet' => 'Mobile wallet']) ?></select></div></div>
   <label class="form-label mt-2">Into cash / bank account</label><select class="form-select form-select-sm mb-2" name="cash_account_id"><?php foreach ($cashAccounts as $ca): ?><option value="<?= (int)$ca['id'] ?>"><?= e($ca['code'] . ' ' . $ca['name']) ?></option><?php endforeach; ?></select>
   <input class="form-control form-control-sm mb-2" name="reference" placeholder="Reference (optional)"><input class="form-control form-control-sm mb-2" name="notes" placeholder="Note (optional)">
   <button class="btn btn-success w-100"><i class="bi bi-check2"></i> Save deposit</button></form></div></div><?php endif; ?>
 <?php if (can('savings.withdraw')): ?><div class="card mb-3 border-warning"><div class="card-header text-warning-emphasis"><i class="bi bi-box-arrow-up"></i> Withdrawal</div><div class="card-body">
  <form method="post" data-once data-confirm="Pay this withdrawal to the customer?"><?= csrf_field() ?><?= idempotency_field() ?><input type="hidden" name="do" value="withdrawal">
   <label class="form-label req">Amount</label><input class="form-control mb-2" name="amount" inputmode="decimal" required placeholder="up to <?= money($a['balance']) ?>">
   <div class="row g-2"><div class="col-6"><label class="form-label">Date</label><input class="form-control form-control-sm" type="date" name="date" value="<?= today() ?>" max="<?= today() ?>"></div>
   <div class="col-6"><label class="form-label">Method</label><select class="form-select form-select-sm" name="method"><?= options(['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque']) ?></select></div></div>
   <label class="form-label mt-2">From cash / bank account</label><select class="form-select form-select-sm mb-2" name="cash_account_id"><?php foreach ($cashAccounts as $ca): ?><option value="<?= (int)$ca['id'] ?>"><?= e($ca['code'] . ' ' . $ca['name']) ?></option><?php endforeach; ?></select>
   <input class="form-control form-control-sm mb-2" name="reference" placeholder="Reference (optional)"><input class="form-control form-control-sm mb-2" name="notes" placeholder="Note (optional)">
   <button class="btn btn-warning w-100"><i class="bi bi-check2"></i> Pay withdrawal</button></form>
   <?php if ((float)$a['balance'] == 0): ?><form method="post" class="mt-2" data-confirm="Close this savings account?"><?= csrf_field() ?><input type="hidden" name="do" value="close"><button class="btn btn-sm btn-outline-secondary w-100">Close account</button></form><?php endif; ?>
 </div></div><?php endif; ?>
 <?php endif; ?>
 <div class="card"><div class="card-body small text-muted"><i class="bi bi-info-circle"></i> Savings are the customer's money. Deposits credit the liability account <b>Customer Savings Deposits</b>; withdrawals debit it. Compulsory savings held back from a loan are credited here at disbursement.</div></div>
</div>
<div class="col-lg-8"><div class="card"><div class="card-header">Transactions</div><div class="table-wrap"><table class="table table-sm table-hover">
<thead><tr><th>Date</th><th>Receipt</th><th>Type</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance</th><th>By</th><th></th></tr></thead><tbody>
<?php foreach ($txns as $t): $in = in_array($t['txn_type'], ['deposit', 'loan_deduction'], true); ?>
<?php $rev = $t['txn_type'] === 'reversal'; $out = $t['txn_type'] === 'withdrawal'; ?>
<tr class="<?= $t['is_reversed'] ? 'text-decoration-line-through text-muted' : '' ?>">
 <td><?= e($t['txn_date']) ?></td><td><?= e($t['txn_no']) ?></td>
 <td><?= e($labels[$t['txn_type']] ?? $t['txn_type']) ?><?= $t['loan_no'] ? ' <a class="small" href="' . url('loans/view', ['id' => $t['loan_id']]) . '">' . e($t['loan_no']) . '</a>' : '' ?><?= $t['source'] === 'offline' || $t['source'] === 'mobile' ? ' <span class="badge text-bg-light">app</span>' : '' ?><?= $t['notes'] && !$t['loan_no'] ? '<div class="small text-muted">' . e($t['notes']) . '</div>' : '' ?></td>
 <td class="num"><?= $in ? money($t['amount']) : '' ?></td><td class="num"><?= $out ? money($t['amount']) : ($rev ? '(' . money($t['amount']) . ')' : '') ?></td>
 <td class="num fw-semibold"><?= money($t['balance_after']) ?></td><td class="small"><?= e($t['received_by_name']) ?></td>
 <td class="text-nowrap"><a class="btn btn-sm btn-light py-0" target="_blank" href="<?= url('savings/receipt', ['id' => $t['id']]) ?>" title="Receipt"><i class="bi bi-printer"></i></a>
  <?php if (can('savings.withdraw') && !$t['is_reversed'] && in_array($t['txn_type'], ['deposit', 'withdrawal'], true)): ?><button class="btn btn-sm btn-light py-0 text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#rv<?= (int)$t['id'] ?>" title="Reverse"><i class="bi bi-arrow-counterclockwise"></i></button><?php endif; ?></td>
</tr>
<?php if (can('savings.withdraw') && !$t['is_reversed'] && in_array($t['txn_type'], ['deposit', 'withdrawal'], true)): ?><tr class="collapse" id="rv<?= (int)$t['id'] ?>"><td colspan="8"><form method="post" class="d-flex gap-2" data-confirm="Reverse <?= e($t['txn_no']) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="reverse"><input type="hidden" name="txn_id" value="<?= (int)$t['id'] ?>"><input class="form-control form-control-sm" name="reason" placeholder="Reason for reversal" required><button class="btn btn-sm btn-danger text-nowrap">Reverse</button></form></td></tr><?php endif; ?>
<?php endforeach; ?>
<?php if (!$txns): ?><tr><td colspan="8" class="text-muted text-center py-3">No transactions yet.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div>
