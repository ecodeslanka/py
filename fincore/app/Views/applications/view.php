<?php
use App\Services\LoanCalculator;
$tab = get('tab', 'overview');
$amt = $a['approved_amount'] ?? $a['requested_amount'];
$canDecide = can('applications.approve') && $a['status'] === 'submitted' && (int)$a['created_by'] !== (int)\App\Core\Auth::id() && !$alreadyApproved;
$hard = array_filter($checks, fn($c) => $c[0] === 'danger');
?>
<div class="fc-page-head">
 <div><h1>Application <?= e($a['application_no']) ?></h1><span class="fc-sub"><a href="<?= url('customers/view', ['id' => $c['id']]) ?>"><?= e($c['full_name']) ?></a> · <?= e($c['customer_no']) ?> · <?php if ((int)$pv['is_custom']): ?><span class="badge text-bg-primary">Custom loan</span> <?= e(\App\Services\CustomLoanService::summary($pv)) ?><?php else: ?><?= e($pv['product_name']) ?> v<?= (int)$pv['version_no'] ?><?php endif; ?></span>
 <?php if ((int)$pv['is_custom'] && $pv['notes']): ?><div class="small text-muted">Reason for custom terms: <?= e($pv['notes']) ?></div><?php endif; ?></div>
 <?= status_badge($a['status']) ?>
 <?php if (!empty($topup['old'])): ?><a class="badge text-bg-info text-decoration-none" href="<?= url('loans/view', ['id' => $topup['old']['id']]) ?>"><i class="bi bi-arrow-up-circle"></i> Top-up of <?= e($topup['old']['loan_no']) ?></a><?php endif; ?>
 <?php if (!empty($credit)): ?><a class="badge fc-grade fc-grade-<?= e($credit['grade']) ?> text-decoration-none" title="Credit score" href="<?= url('customers/view', ['id' => $c['id']]) ?>#creditScore">Score <?= (int)$credit['score'] ?> · <?= e($credit['grade']) ?></a><?php endif; ?>
 <div class="fc-actions">
  <?php if ($loan): ?><a class="btn btn-sm btn-primary" href="<?= url('loans/view', ['id' => $loan['id']]) ?>"><i class="bi bi-cash-stack"></i> Loan <?= e($loan['loan_no']) ?></a><?php endif; ?>
  <?php if (can('applications.create') && in_array($a['status'], ['draft', 'returned', 'info_requested', 'approved'], true)): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('applications/edit', ['id' => $a['id']]) ?>"><i class="bi bi-pencil"></i> <?= e(t('common.edit')) ?></a><?php endif; ?>
 </div>
</div>
<div class="row g-3">
<div class="col-xl-8">
 <ul class="nav nav-tabs">
  <?php foreach (['overview' => 'Overview & checks', 'schedule' => 'Schedule preview', 'guarantors' => 'Guarantors (' . count($guarantors) . ')', 'collateral' => 'Collateral (' . count($collateral) . ')', 'docs' => 'Documents (' . count($docs) . ')', 'history' => 'Decision history'] as $k => $l): ?>
   <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= url('applications/view', ['id' => $a['id'], 'tab' => $k]) ?>"><?= e($l) ?></a></li><?php endforeach; ?>
 </ul>
 <div class="card border-top-0" style="border-top-left-radius:0;border-top-right-radius:0"><div class="card-body">
 <?php if ($tab === 'overview'): ?>
  <div class="row">
   <div class="col-md-6"><h6 class="text-navy">Applicant's original request</h6><dl class="row dl-compact mb-0">
    <dt class="col-5">Amount</dt><dd class="col-7"><?= money($a['requested_amount']) ?></dd>
    <dt class="col-5">Term</dt><dd class="col-7"><?= (int)$a['requested_term'] ?> × <?= e(frequency_label($a['frequency'])) ?></dd>
    <dt class="col-5">Purpose</dt><dd class="col-7"><?= e($a['purpose']) ?: '—' ?></dd>
    <dt class="col-5">Income / expenses</dt><dd class="col-7"><?= money($a['monthly_income']) ?> / <?= money($a['monthly_expenses']) ?></dd>
    <dt class="col-5">Submitted</dt><dd class="col-7"><?= e($a['submitted_at']) ?: '—' ?></dd></dl></div>
   <div class="col-md-6"><h6 class="text-navy">Approved offer</h6><?php if ($a['approved_amount']): ?><dl class="row dl-compact mb-0">
    <dt class="col-5">Amount</dt><dd class="col-7"><?= money($a['approved_amount']) ?></dd>
    <dt class="col-5">Term</dt><dd class="col-7"><?= (int)$a['approved_term'] ?> × <?= e(frequency_label((string)$a['approved_frequency'])) ?></dd>
    <dt class="col-5">Rate</dt><dd class="col-7"><?= e((float)$a['approved_rate']) ?>% <?= $pv['rate_period'] === 'monthly' ? 'p.m.' : 'p.a.' ?> (<?= e($pv['interest_method']) ?>)</dd>
    <dt class="col-5">Approval levels</dt><dd class="col-7"><?= (int)$a['approvals_done'] ?> / <?= (int)$pv['approval_levels'] ?></dd></dl>
    <?php else: ?><p class="text-muted small">Not yet approved. Approvals: <?= (int)$a['approvals_done'] ?> / <?= (int)$pv['approval_levels'] ?></p><?php endif; ?></div>
  </div>
  <?php if ($a['assessment_notes']): ?><hr><h6 class="text-navy">Assessment notes</h6><p class="small"><?= nl2br(e($a['assessment_notes'])) ?></p><?php endif; ?>
  <hr><h6 class="text-navy">Eligibility & policy checks</h6>
  <?php foreach ($checks as [$lvl, $msg]): ?><div class="small py-1"><i class="bi <?= $lvl === 'success' ? 'bi-check-circle-fill text-success' : ($lvl === 'warning' ? 'bi-exclamation-circle-fill text-warning' : 'bi-x-circle-fill text-danger') ?>"></i> <?= e($msg) ?></div><?php endforeach; ?>
 <?php elseif ($tab === 'schedule'): ?>
  <?php if ($calc): $cs = LoanCalculator::toStrings($calc); ?><div id="sched"></div><?php push_script('<script>fcRenderSchedule(document.getElementById("sched"), ' . json_encode($cs) . ');</script>'); endif; ?>
 <?php elseif ($tab === 'guarantors'): ?>
  <table class="table table-sm"><thead><tr><th>Name</th><th>NIC</th><th>Mobile</th><th>Relationship</th><th>Consent</th><th>Verification</th><th></th></tr></thead><tbody>
  <?php foreach ($guarantors as $g): ?><tr><td><?= e($g['full_name']) ?><?= $g['customer_id'] ? ' <span class="badge text-bg-light">customer</span>' : '' ?></td><td><?= e($g['nic']) ?></td><td><?= e($g['mobile']) ?></td><td><?= e($g['relationship']) ?></td><td><?= $g['consent'] ? '<i class="bi bi-check text-success"></i>' : '—' ?></td><td><?= status_badge($g['verification_status']) ?></td>
   <td class="text-nowrap"><?php if (can('guarantors.manage')): ?>
    <form class="d-inline" method="post" action="<?= url('applications/guarantor', ['id' => $a['id']]) ?>"><?= csrf_field() ?><input type="hidden" name="verify" value="<?= (int)$g['id'] ?>"><input type="hidden" name="status" value="verified"><button class="btn btn-sm btn-outline-success py-0">Verify</button></form>
    <form class="d-inline" method="post" action="<?= url('applications/guarantor', ['id' => $a['id']]) ?>" data-confirm="Remove this guarantor?"><?= csrf_field() ?><input type="hidden" name="remove" value="<?= (int)$g['link_id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Remove</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$guarantors): ?><tr><td colspan="7" class="text-muted">No guarantors. Product requires <?= (int)$pv['required_guarantors'] ?>.</td></tr><?php endif; ?></tbody></table>
  <?php if (can('guarantors.manage') && !in_array($a['status'], ['disbursed', 'cancelled', 'rejected'], true)): ?>
  <form class="row g-2 border-top pt-2" method="post" action="<?= url('applications/guarantor', ['id' => $a['id']]) ?>"><?= csrf_field() ?>
   <div class="col-md-4"><input class="form-control form-control-sm" name="full_name" placeholder="Full name *" required></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="nic" placeholder="NIC"></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="mobile" placeholder="Mobile"></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="relationship" placeholder="Relationship"></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="occupation" placeholder="Occupation"></div>
   <div class="col-md-6"><input class="form-control form-control-sm" name="address" placeholder="Address"></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="monthly_income" placeholder="Income"></div>
   <div class="col-md-2 pt-1"><div class="form-check"><input class="form-check-input" type="checkbox" name="consent" id="gc"><label class="form-check-label small" for="gc">Consent obtained</label></div></div>
   <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add guarantor</button></div>
  </form><?php endif; ?>
 <?php elseif ($tab === 'collateral'): ?>
  <table class="table table-sm"><thead><tr><th>Type</th><th>Description</th><th class="num">Est. value</th><th>Ownership ref</th><th>Custody</th></tr></thead><tbody>
  <?php foreach ($collateral as $k): ?><tr><td><?= e($k['collateral_type']) ?></td><td><?= e($k['description']) ?></td><td class="num"><?= money($k['estimated_value']) ?></td><td><?= e($k['ownership_ref']) ?></td>
   <td><?php if (can('guarantors.manage')): ?><form method="post" action="<?= url('applications/collateral', ['id' => $a['id']]) ?>" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="custody_id" value="<?= (int)$k['id'] ?>"><select class="form-select form-select-sm" name="custody_status" onchange="this.form.submit()"><?= options(['with_customer' => 'With customer', 'in_custody' => 'In custody', 'released' => 'Released'], $k['custody_status']) ?></select></form><?php else: ?><?= e($k['custody_status']) ?><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$collateral): ?><tr><td colspan="5" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table>
  <?php if (can('guarantors.manage')): ?><form class="row g-2 border-top pt-2" method="post" action="<?= url('applications/collateral', ['id' => $a['id']]) ?>"><?= csrf_field() ?>
   <div class="col-md-2"><select class="form-select form-select-sm" name="collateral_type"><?= options(['gold' => 'Gold', 'vehicle' => 'Vehicle', 'land' => 'Land / property', 'machinery' => 'Machinery', 'fixed_deposit' => 'Fixed deposit', 'other' => 'Other']) ?></select></div>
   <div class="col-md-4"><input class="form-control form-control-sm" name="description" placeholder="Description *" required></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="estimated_value" placeholder="Est. value"></div>
   <div class="col-md-2"><input class="form-control form-control-sm" name="ownership_ref" placeholder="Deed / reg. no"></div>
   <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add</button></div></form><?php endif; ?>
 <?php elseif ($tab === 'docs'): ?>
  <?php if (can('customers.documents')): ?><form class="row g-2 mb-2" method="post" enctype="multipart/form-data" action="<?= url('applications/upload', ['id' => $a['id']]) ?>"><?= csrf_field() ?>
   <div class="col-md-3"><select class="form-select form-select-sm" name="doc_type"><?= options(['application' => 'Signed application', 'income_proof' => 'Income proof', 'site_visit' => 'Site visit report', 'guarantor_doc' => 'Guarantor document', 'collateral_doc' => 'Collateral document', 'other' => 'Other']) ?></select></div>
   <div class="col-md-6"><input class="form-control form-control-sm" type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.pdf"></div>
   <div class="col-md-3"><button class="btn btn-sm btn-primary w-100">Upload</button></div></form><?php endif; ?>
  <table class="table table-sm"><tbody><?php foreach ($docs as $d): ?><tr><td><?= e($d['doc_type']) ?></td><td><a target="_blank" href="<?= url('customers/doc', ['id' => $d['id']]) ?>"><?= e($d['original_name']) ?></a></td><td><?= e($d['created_at']) ?></td></tr><?php endforeach; ?></tbody></table>
  <p class="small text-muted">Customer-level documents are on the <a href="<?= url('customers/view', ['id' => $c['id'], 'tab' => 'docs']) ?>">customer profile</a>.</p>
 <?php elseif ($tab === 'history'): ?>
  <table class="table table-sm"><thead><tr><th>Date</th><th>Action</th><th>Level</th><th>By</th><th>Terms</th><th>Reason / note</th></tr></thead><tbody>
  <?php foreach ($history as $h): ?><tr><td class="text-nowrap"><?= e($h['created_at']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $h['action']))) ?></td><td><?= (int)$h['level'] ?: '' ?></td><td><?= e($h['full_name']) ?></td><td><?= $h['amount'] ? money($h['amount']) . ' / ' . (int)$h['term'] . ($h['rate'] !== null ? ' @ ' . (float)$h['rate'] . '%' : '') : '' ?></td><td><?= e($h['reason']) ?></td></tr><?php endforeach; ?></tbody></table>
 <?php endif; ?>
 </div></div>
</div>
<div class="col-xl-4">
 <?php if ($canDecide): ?>
 <div class="card mb-3 border-primary"><div class="card-header">Approval decision · level <?= (int)$a['approvals_done'] + 1 ?> of <?= (int)$pv['approval_levels'] ?></div><div class="card-body">
  <?php if ($hard): ?><div class="alert alert-danger py-1 small">There are failed checks. Review before approving.</div><?php endif; ?>
  <form method="post" action="<?= url('applications/action', ['id' => $a['id']]) ?>"><?= csrf_field() ?>
   <div class="row g-2">
    <div class="col-6"><label class="form-label">Approved amount</label><input class="form-control form-control-sm" name="approved_amount" value="<?= e($amt) ?>"></div>
    <div class="col-6"><label class="form-label">Instalments</label><input class="form-control form-control-sm" type="number" name="approved_term" value="<?= (int)($a['approved_term'] ?? $a['requested_term']) ?>"></div>
    <div class="col-6"><label class="form-label">Frequency</label><select class="form-select form-select-sm" name="approved_frequency"><?php foreach (explode(',', $pv['frequencies']) as $f): ?><option value="<?= e($f) ?>" <?= ($a['approved_frequency'] ?? $a['frequency']) === $f ? 'selected' : '' ?>><?= e(frequency_label($f)) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Rate %</label><input class="form-control form-control-sm" name="approved_rate" value="<?= e((float)($a['approved_rate'] ?? $pv['interest_rate'])) ?>"></div>
    <div class="col-12"><label class="form-label">Reason / conditions</label><textarea class="form-control form-control-sm" name="reason" rows="2"></textarea></div>
   </div>
   <div class="small text-muted my-1">Your approval limit: <?= (float)$limit > 0 ? money($limit) : 'unlimited' ?></div>
   <div class="d-flex flex-wrap gap-1 mt-2">
    <button class="btn btn-sm btn-success" name="do" value="approve"><i class="bi bi-check2"></i> Approve</button>
    <button class="btn btn-sm btn-warning" name="do" value="return">Return for correction</button>
    <button class="btn btn-sm btn-outline-secondary" name="do" value="request_info">Request info</button>
    <button class="btn btn-sm btn-danger" name="do" value="reject" data-confirm="Reject this application?">Reject</button>
   </div>
  </form>
 </div></div>
 <?php elseif ($a['status'] === 'submitted' && $alreadyApproved): ?><div class="alert alert-info py-2 small">You approved a level of this application. A different approver must complete the next level.</div>
 <?php elseif ($a['status'] === 'submitted' && (int)$a['created_by'] === (int)\App\Core\Auth::id()): ?><div class="alert alert-info py-2 small">Awaiting review by an approver (you created this application).</div><?php endif; ?>

 <?php if (in_array($a['status'], ['draft', 'returned', 'info_requested'], true) && can('applications.create')): ?>
 <div class="card mb-3"><div class="card-body"><form method="post" action="<?= url('applications/action', ['id' => $a['id']]) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm w-100" name="do" value="submit"><i class="bi bi-send"></i> Submit for review</button></form></div></div>
 <?php endif; ?>

 <?php if ($a['status'] === 'approved' && can('loans.disburse') && $calc): ?>
 <div class="card mb-3 border-success"><div class="card-header text-success"><i class="bi bi-cash-coin"></i> Disburse loan</div><div class="card-body">
  <dl class="row dl-compact small mb-2"><dt class="col-6">Gross approved</dt><dd class="col-6 num"><?= money($calc['principal']) ?></dd>
   <dt class="col-6">Less upfront fees</dt><dd class="col-6 num"><?= money($calc['upfront_fees']) ?></dd>
   <?php if (($calc['savings_deduction'] ?? 0) > 0): ?><dt class="col-6">Less compulsory savings</dt><dd class="col-6 num"><?= money($calc['savings_deduction']) ?></dd><?php endif; ?>
   <dt class="col-6 fw-bold">Net to release</dt><dd class="col-6 num fw-bold"><?= money($calc['net_disbursed']) ?></dd>
   <?php if (!empty($topup['loan']) && $topup['loan']['status'] === 'active'): ?>
   <dt class="col-6">Less settlement of <?= e($topup['loan']['loan_no']) ?></dt><dd class="col-6 num"><?= money(\App\Core\Money::fromCents($topup['payoff'])) ?></dd>
   <dt class="col-6 fw-bold text-success">Cash to customer</dt><dd class="col-6 num fw-bold text-success"><?= money(\App\Core\Money::fromCents($calc['net_disbursed'] - $topup['payoff'])) ?></dd>
   <dd class="col-12 text-muted">Settlement amount if paid out today. It is worked out again on the disbursement date.</dd>
   <?php endif; ?></dl>
  <form method="post" action="<?= url('loans/disburse', ['application_id' => $a['id']]) ?>" data-once data-confirm="Disburse this loan? This creates the loan, schedule and accounting entries."><?= csrf_field() ?><?= idempotency_field() ?>
   <label class="form-label">Disbursement date</label><input class="form-control form-control-sm mb-2" type="date" name="date" value="<?= today() ?>" max="<?= today() ?>">
   <label class="form-label">Method</label><select class="form-select form-select-sm mb-2" name="method"><?= options(['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'mobile_wallet' => 'Mobile wallet']) ?></select>
   <label class="form-label">Source cash / bank account</label><select class="form-select form-select-sm mb-2" name="cash_account_id"><?php foreach ($cashAccounts as $ca): ?><option value="<?= (int)$ca['id'] ?>"><?= e($ca['code'] . ' ' . $ca['name']) ?></option><?php endforeach; ?></select>
   <label class="form-label">Transaction reference</label><input class="form-control form-control-sm mb-2" name="reference">
   <button class="btn btn-success btn-sm w-100"><i class="bi bi-check2-circle"></i> Confirm disbursement</button>
  </form>
 </div></div>
 <?php endif; ?>

 <div class="card mb-3"><div class="card-header">Add note / verification</div><div class="card-body">
  <form method="post" action="<?= url('applications/action', ['id' => $a['id']]) ?>"><?= csrf_field() ?>
   <textarea class="form-control form-control-sm mb-2" name="reason" rows="2" placeholder="Verification check, site visit, credit assessment note…" required></textarea>
   <div class="d-flex gap-1"><button class="btn btn-sm btn-light" name="do" value="verify">Record verification</button><button class="btn btn-sm btn-light" name="do" value="comment">Comment</button>
   <?php if (!in_array($a['status'], ['disbursed', 'cancelled', 'rejected'], true) && can('applications.create')): ?><button class="btn btn-sm btn-outline-danger ms-auto" name="do" value="cancel" data-confirm="Cancel this application?">Cancel app</button><?php endif; ?></div>
  </form></div></div>
</div>
</div>
