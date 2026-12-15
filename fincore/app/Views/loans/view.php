<?php
use App\Core\Money;
$tab = get('tab', 'schedule');
$cur = null; foreach ($versions as $v) if ((int)$v['id'] === (int)$vid) $cur = $v;
?>
<div class="fc-page-head">
 <div><h1>Loan <?= e($l['loan_no']) ?></h1><span class="fc-sub"><a href="<?= url('customers/view', ['id' => $l['customer_id']]) ?>"><?= e($l['full_name']) ?></a> · <?= e($l['customer_no']) ?> · <?= e($l['product_name']) ?> v<?= (int)$l['version_no'] ?> · <?= e($l['branch_name']) ?><?php if ($l['center_id']): ?> · Center <a href="<?= url('centers/view', ['id' => $l['center_id']]) ?>"><?= e($l['center_name']) ?></a><?= $l['group_name'] ? ' / ' . e($l['group_name']) : '' ?><?php endif; ?> · App <a href="<?= url('applications/view', ['id' => $l['application_id']]) ?>"><?= e($l['application_no']) ?></a></span></div>
 <?= status_badge($l['status']) ?><?php if ($pos['days_overdue'] > 0 && $l['status'] === 'active'): ?><span class="badge text-bg-danger"><?= (int)$pos['days_overdue'] ?> days overdue</span><?php endif; ?>
 <div class="fc-actions">
  <?php if (in_array($l['status'], ['active', 'written_off'], true) && can('payments.create')): ?><a class="btn btn-sm btn-success" href="<?= url('loans/pay', ['id' => $l['id']]) ?>"><i class="bi bi-wallet2"></i> Receive payment</a><?php endif; ?>
  <?php if ($l['status'] === 'active' && can('payments.create')): ?><a class="btn btn-sm btn-outline-success" href="<?= url('loans/settle', ['id' => $l['id']]) ?>">Early settlement</a><?php endif; ?>
  <?php if ($l['status'] === 'active' && $l['allow_topup'] && can('applications.create')): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('applications/new', ['topup' => $l['id']]) ?>"><i class="bi bi-arrow-up-circle"></i> Top up</a><?php endif; ?>
  <div class="dropdown"><button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-printer"></i> Documents</button><ul class="dropdown-menu dropdown-menu-end">
   <li><a class="dropdown-item" target="_blank" href="<?= url('loans/statement', ['id' => $l['id']]) ?>">Customer statement</a></li>
   <li><a class="dropdown-item" target="_blank" href="<?= url('loans/agreement', ['id' => $l['id']]) ?>">Loan agreement & schedule</a></li>
   <li><a class="dropdown-item" target="_blank" href="<?= url('loans/voucher', ['id' => $l['id']]) ?>">Disbursement voucher</a></li>
   <?php if ($l['status'] === 'settled'): ?><li><a class="dropdown-item" target="_blank" href="<?= url('loans/statement', ['id' => $l['id'], 'settlement' => 1]) ?>">Settlement letter</a></li><?php endif; ?>
  </ul></div>
  <?php if ($l['status'] === 'active' && (can('loans.reschedule') || can('loans.writeoff') || can('recovery.manage'))): ?>
  <div class="dropdown"><button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">More</button><ul class="dropdown-menu dropdown-menu-end">
   <?php if (can('loans.reschedule') && $l['allow_reschedule']): ?><li><a class="dropdown-item" href="<?= url('loans/reschedule', ['id' => $l['id']]) ?>">Reschedule / restructure</a></li><?php endif; ?>
   <?php if (can('recovery.manage')): ?><li><a class="dropdown-item" href="<?= $case ? url('recovery/case', ['id' => $case['id']]) : url('recovery/open', ['loan_id' => $l['id']]) ?>"><?= $case ? 'Open recovery case' : 'Open recovery case' ?></a></li><?php endif; ?>
   <?php if (can('loans.writeoff')): ?><li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#woModal">Write off</a></li><?php endif; ?>
  </ul></div><?php endif; ?>
 </div>
</div>
<?php $topOf = $l['topup_of_loan_id'] ? \App\Core\DB::row('SELECT id, loan_no FROM loans WHERE id = ?', [$l['topup_of_loan_id']]) : null;
$topBy = \App\Core\DB::row('SELECT id, loan_no, disbursed_on FROM loans WHERE topup_of_loan_id = ?', [$l['id']]); ?>
<?php if ($topOf): ?><div class="alert alert-info py-2"><i class="bi bi-arrow-up-circle"></i> Top-up loan. It settled loan <a href="<?= url('loans/view', ['id' => $topOf['id']]) ?>"><?= e($topOf['loan_no']) ?></a> with <?= money($l['topup_payoff']) ?>; cash paid to the customer <?= money(Money::fromCents(Money::toCents($l['net_disbursed']) - Money::toCents($l['topup_payoff']))) ?>.</div><?php endif; ?>
<?php if ($topBy): ?><div class="alert alert-secondary py-2"><i class="bi bi-arrow-up-circle"></i> This loan was settled on <?= e($topBy['disbursed_on']) ?> by top-up loan <a href="<?= url('loans/view', ['id' => $topBy['id']]) ?>"><?= e($topBy['loan_no']) ?></a>.</div><?php endif; ?>
<div class="row g-2 mb-3">
 <div class="col-6 col-md-2"><div class="kpi"><div class="kpi-label">Principal</div><div class="kpi-value"><?= money($l['principal']) ?></div><div class="kpi-sub">Net paid out <?= money($l['net_disbursed']) ?><?= (float)($l['savings_deduction'] ?? 0) > 0 ? ' · savings ' . money($l['savings_deduction']) : '' ?></div></div></div>
 <div class="col-6 col-md-2"><div class="kpi k-violet"><div class="kpi-label">Terms</div><div class="kpi-value" style="font-size:16px"><?= (int)$l['term'] ?> × <?= e(frequency_label($l['frequency'])) ?></div><div class="kpi-sub"><?= (float)$l['interest_rate'] ?>% <?= $l['rate_period'] === 'monthly' ? 'p.m.' : 'p.a.' ?> <?= e($l['interest_method']) ?></div></div></div>
 <div class="col-6 col-md-2"><div class="kpi"><div class="kpi-label">Outstanding</div><div class="kpi-value"><?= money($pos['total']) ?></div><div class="kpi-sub">Principal <?= money($pos['principal']) ?></div></div></div>
 <div class="col-6 col-md-2"><div class="kpi k-red"><div class="kpi-label">Arrears</div><div class="kpi-value"><?= money($pos['arrears']) ?></div><div class="kpi-sub">Penalty <?= money($pos['penalty']) ?></div></div></div>
 <div class="col-6 col-md-2"><div class="kpi k-orange"><div class="kpi-label">Next due</div><div class="kpi-value" style="font-size:16px"><?= e($pos['next_due'] ?? '—') ?></div><div class="kpi-sub"><?= $pos['next_due'] ? money($pos['next_due_amount']) : '' ?></div></div></div>
 <div class="col-6 col-md-2"><div class="kpi k-green"><div class="kpi-label">Settlement today</div><div class="kpi-value" style="font-size:16px"><?= $quote ? money($quote['total']) : '—' ?></div><div class="kpi-sub">Disbursed <?= e($l['disbursed_on']) ?> · matures <?= e($l['maturity_date']) ?></div></div></div>
</div>
<ul class="nav nav-tabs">
 <?php foreach (['schedule' => 'Repayment schedule', 'txns' => 'Transactions (' . count($txns) . ')', 'security' => 'Guarantors & collateral', 'recovery' => 'Follow-up (' . count($recovery) . ')', 'terms' => 'Contract terms'] as $k => $lab): ?>
 <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= url('loans/view', ['id' => $l['id'], 'tab' => $k]) ?>"><?= e($lab) ?></a></li><?php endforeach; ?>
</ul>
<div class="card border-top-0" style="border-top-left-radius:0;border-top-right-radius:0"><div class="card-body">
<?php if ($tab === 'schedule'): ?>
 <?php if (count($versions) > 1): ?><div class="mb-2 small">Schedule version:
  <?php foreach ($versions as $v): ?><a class="badge <?= (int)$v['id'] === (int)$vid ? 'text-bg-primary' : 'text-bg-light' ?> text-decoration-none" href="<?= url('loans/view', ['id' => $l['id'], 'version' => $v['id']]) ?>">v<?= (int)$v['version_no'] ?><?= $v['is_current'] ? ' (current)' : '' ?></a> <?php endforeach; ?>
  <span class="text-muted"> · <?= e($cur['reason'] ?? '') ?> · effective <?= e($cur['effective_date'] ?? '') ?> · by <?= e($cur['creator'] ?? '') ?></span></div><?php endif; ?>
 <div class="table-wrap"><table class="table table-sm table-hover">
 <thead><tr><th>#</th><th><?= e(t('common.due_date')) ?></th><th class="num"><?= e(t('common.principal')) ?></th><th class="num"><?= e(t('common.interest')) ?></th><th class="num"><?= e(t('common.fees')) ?></th><th class="num"><?= e(t('common.penalty')) ?></th><th class="num">Total due</th><th class="num">Paid</th><th class="num">Unpaid</th><th class="num"><?= \App\Services\LoanService::scheduleBasis($schedule) === 'total' ? 'Balance payable' : 'Principal bal.' ?></th><th><?= e(t('common.status')) ?></th></tr></thead><tbody>
 <?php $tot = array_fill_keys(['p', 'i', 'f', 'pe', 'd', 'pd', 'u'], 0);
 foreach ($schedule as $s):
   $d = Money::toCents($s['principal_due']) + Money::toCents($s['interest_due']) + Money::toCents($s['fee_due']) + Money::toCents($s['penalty_due']) - Money::toCents($s['interest_waived']);
   $pd = Money::toCents($s['principal_paid']) + Money::toCents($s['interest_paid']) + Money::toCents($s['fee_paid']) + Money::toCents($s['penalty_paid']);
   $tot['p'] += Money::toCents($s['principal_due']); $tot['i'] += Money::toCents($s['interest_due']); $tot['f'] += Money::toCents($s['fee_due']); $tot['pe'] += Money::toCents($s['penalty_due']); $tot['d'] += $d; $tot['pd'] += $pd; $tot['u'] += $d - $pd;
   $overdue = $s['status'] !== 'paid' && $s['due_date'] < today();
 ?><tr class="<?= $overdue ? 'table-danger' : ($s['status'] === 'paid' ? 'text-muted' : '') ?>">
  <td><?= (int)$s['inst_no'] ?></td><td><?= e($s['due_date']) ?></td><td class="num"><?= money($s['principal_due']) ?></td><td class="num"><?= money($s['interest_due']) ?><?= (float)$s['interest_waived'] > 0 ? '<div class="small text-success">waived ' . money($s['interest_waived']) . '</div>' : '' ?></td>
  <td class="num"><?= money($s['fee_due']) ?></td><td class="num"><?= (float)$s['penalty_due'] > 0 ? money($s['penalty_due']) : '' ?></td><td class="num fw-semibold"><?= money($d) ?></td><td class="num"><?= $pd ? money($pd) : '' ?></td><td class="num"><?= $d - $pd ? money($d - $pd) : '' ?></td><td class="num"><?= money($s['balance_after']) ?></td>
  <td><?= $overdue ? status_badge('overdue') : status_badge($s['status']) ?><?= $s['paid_on'] ? '<div class="small text-muted">' . e($s['paid_on']) . '</div>' : '' ?></td></tr>
 <?php endforeach; ?></tbody>
 <tfoot><tr><td colspan="2">Total</td><td class="num"><?= money($tot['p']) ?></td><td class="num"><?= money($tot['i']) ?></td><td class="num"><?= money($tot['f']) ?></td><td class="num"><?= money($tot['pe']) ?></td><td class="num"><?= money($tot['d']) ?></td><td class="num"><?= money($tot['pd']) ?></td><td class="num"><?= money($tot['u']) ?></td><td colspan="2"></td></tr></tfoot></table></div>
<?php elseif ($tab === 'txns'): ?>
 <div class="table-wrap"><table class="table table-sm table-hover"><thead><tr><th>Date</th><th>Ref</th><th>Type</th><th>Method</th><th class="num">Amount</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Fees</th><th class="num">Penalty</th><th class="num">Balance after</th><th>By</th><th></th></tr></thead><tbody>
 <?php foreach ($txns as $t): ?><tr class="<?= $t['is_reversed'] ? 'text-muted text-decoration-line-through' : '' ?>">
  <td><?= e($t['txn_date']) ?></td><td><?= e($t['txn_no']) ?></td><td><?= e(ucfirst($t['txn_type'])) ?> <?= $t['source'] !== 'web' ? '<span class="badge text-bg-light">' . e($t['source']) . '</span>' : '' ?></td><td><?= e($t['method']) ?></td>
  <td class="num fw-semibold"><?= money($t['amount']) ?></td><td class="num"><?= money($t['principal']) ?></td><td class="num"><?= money($t['interest']) ?></td><td class="num"><?= money(Money::toCents($t['fee']) + Money::toCents($t['charge'])) ?></td><td class="num"><?= money($t['penalty']) ?></td>
  <td class="num"><?= $t['balance_after'] !== null ? money($t['balance_after']) : '' ?></td><td class="small"><?= e($t['by_name']) ?></td>
  <td class="text-nowrap"><?php if (in_array($t['txn_type'], ['repayment', 'settlement', 'recovery'], true)): ?><a class="btn btn-sm btn-light py-0" target="_blank" href="<?= url('loans/receipt', ['id' => $t['id']]) ?>"><i class="bi bi-receipt"></i></a>
   <?php if (!$t['is_reversed'] && can('payments.reverse')): ?><?= $t['rev_status'] === 'pending' ? '<span class="badge text-bg-warning">reversal pending</span>' : '<button class="btn btn-sm btn-outline-danger py-0" data-bs-toggle="modal" data-bs-target="#revModal" data-id="' . (int)$t['id'] . '" data-no="' . e($t['txn_no']) . '">Reverse</button>' ?><?php endif; ?><?php endif; ?></td></tr>
 <?php endforeach; ?></tbody></table></div>
<?php elseif ($tab === 'security'): ?>
 <h6 class="text-navy">Guarantors</h6><table class="table table-sm"><tbody><?php foreach ($guarantors as $g): ?><tr><td><?= e($g['full_name']) ?></td><td><?= e($g['nic']) ?></td><td><?= e($g['mobile']) ?></td><td><?= e($g['relationship']) ?></td><td><?= status_badge($g['verification_status']) ?></td></tr><?php endforeach; ?><?php if (!$guarantors): ?><tr><td class="text-muted">None</td></tr><?php endif; ?></tbody></table>
 <h6 class="text-navy">Collateral</h6><table class="table table-sm"><tbody><?php foreach ($collateral as $k): ?><tr><td><?= e($k['collateral_type']) ?></td><td><?= e($k['description']) ?></td><td class="num"><?= money($k['estimated_value']) ?></td><td><?= e($k['custody_status']) ?></td></tr><?php endforeach; ?><?php if (!$collateral): ?><tr><td class="text-muted">None</td></tr><?php endif; ?></tbody></table>
<?php elseif ($tab === 'recovery'): ?>
 <?php if (can('recovery.manage')): ?><form class="row g-2 mb-3" method="post" action="<?= url('recovery/action', ['loan_id' => $l['id']]) ?>"><?= csrf_field() ?>
  <div class="col-md-2"><select class="form-select form-select-sm" name="action_type"><?= options(['call' => 'Phone call', 'visit' => 'Visit', 'sms' => 'SMS', 'letter' => 'Letter', 'legal' => 'Legal', 'other' => 'Other']) ?></select></div>
  <div class="col-md-4"><input class="form-control form-control-sm" name="outcome" placeholder="Outcome / customer response" required></div>
  <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="ptp_date" title="Promise to pay date"></div>
  <div class="col-md-1"><input class="form-control form-control-sm" name="ptp_amount" placeholder="PTP amt"></div>
  <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="next_followup" title="Next follow-up"></div>
  <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Log</button></div></form><?php endif; ?>
 <table class="table table-sm"><thead><tr><th>Date</th><th>Action</th><th>Outcome</th><th>Promise to pay</th><th>Next follow-up</th><th>By</th></tr></thead><tbody>
 <?php foreach ($recovery as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e(ucfirst($r['action_type'])) ?></td><td><?= e($r['outcome']) ?></td><td><?= $r['ptp_date'] ? e($r['ptp_date']) . ' · ' . money($r['ptp_amount']) . ' ' . status_badge($r['ptp_status']) : '' ?></td><td><?= e($r['next_followup']) ?></td><td><?= e($r['by_name']) ?></td></tr><?php endforeach; ?></tbody></table>
<?php elseif ($tab === 'terms'): ?>
 <div class="row"><div class="col-md-6"><dl class="row dl-compact">
  <dt class="col-6">Principal</dt><dd class="col-6"><?= money($l['principal']) ?></dd><dt class="col-6">Total interest (contract)</dt><dd class="col-6"><?= money($l['total_interest']) ?></dd>
  <dt class="col-6">Total fees</dt><dd class="col-6"><?= money($l['total_fees']) ?> (upfront <?= money($l['upfront_fees']) ?>)</dd><?php if ((float)($l['savings_deduction'] ?? 0) > 0): ?><dt class="col-6">Compulsory savings</dt><dd class="col-6"><?= money($l['savings_deduction']) ?> → <a href="<?= url('savings/view', ['id' => $l['savings_account_id']]) ?>"><?= e(\App\Core\DB::value('SELECT account_no FROM savings_accounts WHERE id = ?', [$l['savings_account_id']])) ?></a></dd><?php endif; ?><dt class="col-6">Net disbursed</dt><dd class="col-6"><?= money($l['net_disbursed']) ?></dd>
  <dt class="col-6">Total payable (contract)</dt><dd class="col-6"><?= money($l['total_payable']) ?></dd><dt class="col-6">Disbursement</dt><dd class="col-6"><?= e($l['disbursed_on']) ?> · <?= e($l['disbursement_method']) ?> <?= e($l['disbursement_ref']) ?></dd></dl></div>
  <div class="col-md-6"><dl class="row dl-compact">
  <dt class="col-6">Penalty</dt><dd class="col-6"><?= e($l['penalty_type']) ?> <?= (float)$l['penalty_rate'] ?> · grace <?= (int)$l['grace_days'] ?> days</dd><dt class="col-6">Partial / advance payments</dt><dd class="col-6"><?= $l['allow_partial'] ? 'Allowed' : 'No' ?> / <?= $l['allow_advance'] ? 'Allowed' : 'No' ?></dd>
  <dt class="col-6">Early settlement charge</dt><dd class="col-6"><?= (float)$l['early_settlement_pct'] ?>% of principal outstanding</dd><dt class="col-6">Allocation order</dt><dd class="col-6"><?= e($l['allocation_order']) ?></dd>
  <dt class="col-6">Officer</dt><dd class="col-6"><?= e($l['officer_name']) ?></dd></dl></div></div>
  <p class="small text-muted">Contract terms and the original schedule are a snapshot taken at disbursement and are never overwritten. Restructuring creates a new schedule version.</p>
<?php endif; ?>
</div></div>

<div class="modal fade" id="revModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post" id="revForm"><?= csrf_field() ?>
 <div class="modal-header"><h5 class="modal-title fs-6">Reverse receipt <span id="revNo"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><p class="small">Completed payments are never deleted. A reversal entry linked to the original receipt will be created and accounting will be reversed. Reversals above the configured threshold require approval by another user.</p>
 <textarea class="form-control" name="reason" required placeholder="Reason for reversal"></textarea></div>
 <div class="modal-footer"><button class="btn btn-danger btn-sm">Submit reversal</button></div></form></div></div>
<div class="modal fade" id="woModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post" action="<?= url('loans/writeoff', ['id' => $l['id']]) ?>"><?= csrf_field() ?>
 <div class="modal-header"><h5 class="modal-title fs-6">Write off <?= e($l['loan_no']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><p class="small">Outstanding principal of <strong><?= money($pos['principal']) ?></strong> will be charged to write-off expense. Later recoveries are posted to recovery income.</p><textarea class="form-control" name="reason" required placeholder="Approval reference and reason"></textarea></div>
 <div class="modal-footer"><button class="btn btn-danger btn-sm">Confirm write-off</button></div></form></div></div>
<?php push_script('<script>document.getElementById("revModal").addEventListener("show.bs.modal",e=>{const b=e.relatedTarget; document.getElementById("revNo").textContent=b.dataset.no; document.getElementById("revForm").action="index.php?r=loans/reverse&id="+b.dataset.id;});</script>'); ?>
