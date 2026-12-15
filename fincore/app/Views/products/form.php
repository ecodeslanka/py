<?php
$o = fn($k) => old($k, $p[$k] ?? '');
$freqs = explode(',', (string)$o('frequencies'));
if (is_array(old('frequencies', null))) $freqs = old('frequencies');
$order = explode(',', (string)($p['allocation_order'] ?? 'penalty,fee,interest,principal'));
$bsel = array_filter(explode(',', (string)($p['branch_ids'] ?? '')));
?>
<div class="fc-page-head"><h1><?= e($title) ?></h1>
<?php if (!$isNew): ?><span class="fc-sub">Changing calculation terms creates a new version. Existing loans keep the version they were approved under.</span><?php endif; ?></div>
<form method="post"><?= csrf_field() ?>
<div class="row g-3">
<div class="col-xl-6">
 <div class="card mb-3"><div class="card-header">Product identity</div><div class="card-body"><div class="row g-2">
  <div class="col-md-3"><label class="form-label req">Code</label><input class="form-control text-uppercase" name="code" value="<?= e($o('code')) ?>" required maxlength="20"></div>
  <div class="col-md-6"><label class="form-label req">Name</label><input class="form-control" name="name" value="<?= e($o('name')) ?>" required></div>
  <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><?= options(['active' => 'Active', 'draft' => 'Draft', 'inactive' => 'Inactive'], $o('status')) ?></select></div>
  <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category"><?= options(['personal' => 'Personal', 'business' => 'Business', 'emergency' => 'Emergency', 'group' => 'Group', 'vehicle' => 'Vehicle', 'gold' => 'Gold-backed', 'custom' => 'Custom'], $o('category')) ?></select></div>
  <div class="col-md-8"><label class="form-label">Eligible customer type</label><input class="form-control" name="customer_type" value="<?= e($o('customer_type')) ?>" placeholder="e.g. Salaried, self-employed, women entrepreneurs"></div>
  <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= e($o('description')) ?></textarea></div>
  <div class="col-12"><label class="form-label">Available at branches (none selected = all)</label><div>
   <?php foreach ($branches as $id => $name): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="branch_ids[]" value="<?= (int)$id ?>" id="b<?= (int)$id ?>" <?= in_array((string)$id, $bsel, true) ? 'checked' : '' ?>><label class="form-check-label" for="b<?= (int)$id ?>"><?= e($name) ?></label></div><?php endforeach; ?></div></div>
  <div class="col-md-6"><label class="form-label req">Effective date</label><input class="form-control" type="date" name="effective_date" value="<?= e($o('effective_date')) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Expiry date</label><input class="form-control" type="date" name="expiry_date" value="<?= e($o('expiry_date')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Min age</label><input class="form-control" type="number" name="min_age" value="<?= e($o('min_age')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Max age</label><input class="form-control" type="number" name="max_age" value="<?= e($o('max_age')) ?>"></div>
 </div></div></div>
 <div class="card mb-3"><div class="card-header">Amount & term</div><div class="card-body"><div class="row g-2">
  <div class="col-md-4"><label class="form-label req">Minimum amount</label><input class="form-control" name="min_amount" value="<?= e($o('min_amount')) ?>" required inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label req">Maximum amount</label><input class="form-control" name="max_amount" value="<?= e($o('max_amount')) ?>" required inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Default amount</label><input class="form-control" name="default_amount" value="<?= e($o('default_amount')) ?>" inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label req">Min instalments</label><input class="form-control" type="number" min="1" name="min_term" value="<?= e($o('min_term')) ?>" required></div>
  <div class="col-md-4"><label class="form-label req">Max instalments</label><input class="form-control" type="number" min="1" name="max_term" value="<?= e($o('max_term')) ?>" required></div>
  <div class="col-12"><label class="form-label req">Allowed repayment frequencies</label><div>
   <?php foreach (['daily', 'weekly', 'fortnightly', 'monthly'] as $f): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="frequencies[]" value="<?= $f ?>" id="f<?= $f ?>" <?= in_array($f, $freqs, true) ? 'checked' : '' ?>><label class="form-check-label" for="f<?= $f ?>"><?= e(frequency_label($f)) ?></label></div><?php endforeach; ?></div></div>
  <div class="col-md-6"><label class="form-label">First repayment date rule</label><select class="form-select" name="first_due_rule"><?= options(['one_period' => 'One period after disbursement', 'fixed_day' => 'Fixed day of month (monthly loans)'], $o('first_due_rule')) ?></select></div>
  <div class="col-md-6"><label class="form-label">Preferred due day (1-31)</label><input class="form-control" type="number" min="1" max="31" name="due_day" value="<?= e($o('due_day')) ?>"></div>
 </div></div></div>
</div>
<div class="col-xl-6">
 <div class="card mb-3"><div class="card-header">Interest</div><div class="card-body"><div class="row g-2">
  <div class="col-md-4"><label class="form-label">Method</label><select class="form-select" name="interest_method"><?= options(['flat' => 'Flat rate', 'reducing' => 'Reducing balance (EMI)', 'bullet' => 'Bullet / single payment'], $o('interest_method')) ?></select></div>
  <div class="col-md-4"><label class="form-label req">Interest rate %</label><input class="form-control" name="interest_rate" value="<?= e($o('interest_rate')) ?>" required inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Rate basis</label><select class="form-select" name="rate_period"><?= options(['annual' => 'Per annum', 'monthly' => 'Per month'], $o('rate_period')) ?></select></div>
  <div class="col-12 form-text">Periodic rate = annual rate ÷ periods per year (daily 365, weekly 52, fortnightly 26, monthly 12). Amounts are rounded half-up to the cent; the final instalment absorbs rounding so totals reconcile exactly.</div>
 </div></div></div>
 <div class="card mb-3" id="scheduleBox"><div class="card-header">Repayment schedule</div><div class="card-body"><div class="row g-2">
  <div class="col-md-6"><label class="form-label">Schedule balance shows</label><select class="form-select" name="balance_basis" id="balBasis"><?= options(['total' => 'Total payable remaining', 'principal' => 'Principal outstanding'], $o('balance_basis') ?: 'principal') ?></select></div>
  <div class="col-md-6"><label class="form-label">Round rental up to</label><select class="form-select" name="rental_rounding" id="rentRound"><?= options(\App\Services\LoanCalculator::roundingOptions(), (string)(int)$o('rental_rounding')) ?></select></div>
  <div class="col-12 form-text">Total payable remaining: the balance starts at the total payable (loan + interest + financed fees) and goes down by each rental to zero. Upfront fees and compulsory savings only reduce the amount paid out. With rounding, every rental is rounded up and the last instalment takes the difference.</div>
 </div></div></div>
 <div class="card mb-3"><div class="card-header">Fees & charges</div><div class="card-body"><div class="row g-2">
  <div class="col-md-4"><label class="form-label">Processing fee type</label><select class="form-select" name="processing_fee_type"><?= options(['percent' => '% of amount', 'fixed' => 'Fixed amount'], $o('processing_fee_type')) ?></select></div>
  <div class="col-md-4"><label class="form-label">Processing fee</label><input class="form-control" name="processing_fee" value="<?= e($o('processing_fee')) ?>" inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Service fee</label><input class="form-control" name="service_fee" value="<?= e($o('service_fee')) ?>" inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Documentation fee</label><input class="form-control" name="documentation_fee" value="<?= e($o('documentation_fee')) ?>" inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Insurance / 3rd-party</label><input class="form-control" name="insurance_fee" value="<?= e($o('insurance_fee')) ?>" inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Fee collection</label><select class="form-select" name="fee_collection"><?= options(['upfront' => 'Deduct upfront', 'financed' => 'Financed into instalments', 'separate' => 'Collected with 1st instalment'], $o('fee_collection')) ?></select></div>
  <div class="col-md-4"><label class="form-label">Late penalty</label><select class="form-select" name="penalty_type"><?= options(['percent_month' => '% per month on overdue', 'fixed_day' => 'Fixed amount per day', 'none' => 'No penalty'], $o('penalty_type')) ?></select></div>
  <div class="col-md-4"><label class="form-label">Penalty rate / amount</label><input class="form-control" name="penalty_rate" value="<?= e($o('penalty_rate')) ?>" inputmode="decimal"></div>
  <div class="col-md-4"><label class="form-label">Grace days</label><input class="form-control" type="number" min="0" name="grace_days" value="<?= e($o('grace_days')) ?>"></div>
 </div></div></div>
 <div class="card mb-3"><div class="card-header">Repayment, settlement & approval rules</div><div class="card-body"><div class="row g-2">
  <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="allow_partial" id="ap" <?= $o('allow_partial') ? 'checked' : '' ?>><label class="form-check-label" for="ap">Allow partial payments</label></div></div>
  <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="allow_advance" id="aa" <?= $o('allow_advance') ? 'checked' : '' ?>><label class="form-check-label" for="aa">Allow advance payments</label></div></div>
  <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="allow_reschedule" id="ar" <?= $o('allow_reschedule') ? 'checked' : '' ?>><label class="form-check-label" for="ar">Allow rescheduling</label></div></div>
  <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="allow_topup" id="atu" <?= $o('allow_topup') ? 'checked' : '' ?>><label class="form-check-label" for="atu">Allow top-up loans</label></div></div>
  <div class="col-md-4"><label class="form-label">Top-up: minimum instalments paid</label><input class="form-control" type="number" min="0" name="topup_min_installments" value="<?= e($o('topup_min_installments') ?? 0) ?>"></div>
  <div class="col-md-4"><label class="form-label">Top-up: minimum % of principal repaid</label><input class="form-control" name="topup_min_paid_pct" value="<?= e($o('topup_min_paid_pct') ?? 0) ?>" inputmode="decimal"></div>
  <?php if (\App\Services\SavingsService::enabled(\App\Core\Auth::tenantId())): ?>
  <div class="col-12"><div class="border rounded p-2 bg-light" id="savingsBox"><div class="row g-2 align-items-end">
   <div class="col-md-4"><label class="form-label"><i class="bi bi-piggy-bank"></i> Compulsory savings</label><select class="form-select" name="savings_type" id="savType"><?= options(['none' => 'None', 'percent' => '% of loan amount', 'fixed' => 'Fixed amount (Rs.)'], $o('savings_type') ?: 'none') ?></select></div>
   <div class="col-md-3"><label class="form-label">Savings amount / %</label><input class="form-control" name="savings_value" id="savVal" value="<?= e(rtrim(rtrim((string)($o('savings_value') ?? '0'), '0'), '.') ?: '0') ?>" inputmode="decimal"></div>
   <div class="col-md-5 small text-muted">Deducted from the amount paid out and credited to the customer's savings account. Interest, fees and instalments stay on the full loan amount.</div>
  </div></div></div>
  <?php endif; ?>
  <div class="col-md-4"><label class="form-label">Early settlement charge % of principal</label><input class="form-control" name="early_settlement_pct" value="<?= e($o('early_settlement_pct')) ?>" inputmode="decimal"></div>
  <div class="col-md-8"><label class="form-label">Payment allocation order</label><div class="d-flex gap-1">
   <?php for ($i = 0; $i < 4; $i++): ?><select class="form-select form-select-sm" name="allocation_order[]"><?= options(['penalty' => 'Penalty', 'fee' => 'Fees', 'interest' => 'Interest', 'principal' => 'Principal'], $order[$i] ?? '') ?></select><?php endfor; ?></div></div>
  <div class="col-md-4"><label class="form-label">Required guarantors</label><input class="form-control" type="number" min="0" name="required_guarantors" value="<?= e($o('required_guarantors')) ?>"></div>
  <div class="col-md-4"><label class="form-label">Approval levels</label><input class="form-control" type="number" min="1" max="5" name="approval_levels" value="<?= e($o('approval_levels')) ?>"></div>
  <div class="col-md-4"><label class="form-label">Required documents</label><input class="form-control" name="required_documents" value="<?= e($o('required_documents')) ?>" placeholder="NIC copy, Utility bill"></div>
  <div class="col-12"><label class="form-label">Internal notes</label><textarea class="form-control" name="notes" rows="2"><?= e($o('notes')) ?></textarea></div>
 </div></div></div>
 <div class="d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check2"></i> <?= e(t('common.save')) ?></button><a class="btn btn-light" href="<?= url('products') ?>"><?= e(t('common.cancel')) ?></a></div>
</div></div>
</form>
