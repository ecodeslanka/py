<div class="fc-page-head"><h1><?= e(t('menu.settings')) ?></h1><span class="fc-sub">Company code <strong><?= e($t['code']) ?></strong> · SMS settings are under <a href="<?= url('sms/settings') ?>">SMS & notifications</a></span></div>
<form method="post"><?= csrf_field() ?><div class="row g-3">
<div class="col-lg-6"><div class="card"><div class="card-header">Company profile</div><div class="card-body row g-2">
 <div class="col-12"><label class="form-label req">Display name</label><input class="form-control" name="name" required value="<?= e($t['name']) ?>"></div>
 <div class="col-12"><label class="form-label">Legal name</label><input class="form-control" name="legal_name" value="<?= e($t['legal_name']) ?>"></div>
 <div class="col-6"><label class="form-label">Registration no</label><input class="form-control" name="registration_no" value="<?= e($t['registration_no']) ?>"></div>
 <div class="col-6"><label class="form-label">Default language</label><select class="form-select" name="default_language"><?= options(['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'], $t['default_language']) ?></select></div>
 <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($t['address']) ?>"></div>
 <div class="col-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($t['phone']) ?>"></div><div class="col-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($t['email']) ?>"></div>
 <div class="col-12"><label class="form-label">Receipt footer</label><input class="form-control" name="receipt_footer" value="<?= e($s['receipt_footer']) ?>"></div>
 <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="app_auto_print" value="1" id="app_auto_print" <?= ($s['app_auto_print'] ?? '0') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="app_auto_print">FINCORE Field app: print a receipt automatically after each payment</label></div><div class="form-text">Field officers connect an 80 mm, 58 mm or 48 mm Bluetooth receipt printer in the app (Sync &gt; Receipt printer). Each phone can still turn it on or off.</div></div>
</div></div></div>
<div class="col-lg-6"><div class="card mb-3"><div class="card-header">Numbering prefixes</div><div class="card-body row g-2">
 <?php foreach (['prefix_customer' => 'Customer', 'prefix_application' => 'Application', 'prefix_loan' => 'Loan', 'prefix_receipt' => 'Receipt', 'prefix_journal' => 'Journal'] + ($savingsOn ? ['prefix_savings' => 'Savings acc.', 'prefix_savings_receipt' => 'Savings rcpt.'] : []) as $k => $l): ?><div class="col"><label class="form-label"><?= $l ?></label><input class="form-control" name="<?= $k ?>" value="<?= e($s[$k]) ?>" maxlength="8"></div><?php endforeach; ?>
</div></div>
<?php if ($savingsOn): ?><div class="card mb-3" id="savingsSettings"><div class="card-header"><i class="bi bi-piggy-bank"></i> Savings accounts</div><div class="card-body">
 <div class="form-check"><input class="form-check-input" type="checkbox" name="savings_auto_create" value="1" id="savings_auto_create" <?= ($s['savings_auto_create'] ?? '0') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="savings_auto_create">Open a savings account automatically when a customer is registered</label></div>
 <div class="form-text">Account numbers use the savings prefix and the next number in order, e.g. <?= e($s['prefix_savings']) ?>-000001. Each number is used once in your company. This also works for customers registered in the Field app.</div>
 <?php if ($noSavings > 0): ?><div class="small mt-2"><?= (int)$noSavings ?> existing customer(s) have no savings account. <button class="btn btn-sm btn-outline-primary ms-1" form="savOpenAll">Open for all</button></div><?php endif; ?>
</div></div><?php endif; ?>
<div class="card"><div class="card-header">Controls</div><div class="card-body row g-2">
 <div class="col-6"><label class="form-label">NIC validation</label><select class="form-select" name="nic_validation"><?= options(['strict' => 'Strict - block invalid NIC', 'warn' => 'Warn only', 'off' => 'Off'], $s['nic_validation']) ?></select></div>
 <div class="col-6"><label class="form-label">Auto-approve reversals up to</label><input class="form-control" name="reversal_threshold" value="<?= e($s['reversal_threshold']) ?>"><div class="form-text">0 = every reversal needs a second approver.</div></div>
 <div class="col-12"><label class="form-label">Duplicate customer checks</label><div class="d-flex gap-3"><?php foreach (['dup_match_nic' => 'NIC', 'dup_match_mobile' => 'Mobile', 'dup_match_name' => 'Name + DOB'] as $k => $l): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" id="<?= $k ?>" <?= $s[$k] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="<?= $k ?>"><?= $l ?></label></div><?php endforeach; ?></div></div>
 <div class="col-8"><label class="form-label">Arrears ageing bands (days)</label><input class="form-control" name="ageing_bands" value="<?= e($s['ageing_bands']) ?>"><div class="form-text">e.g. 1-7,8-30,31-60,61-90,91+</div></div>
 <div class="col-4"><label class="form-label">Reminder days before due</label><input class="form-control" type="number" min="0" max="15" name="reminder_days_before" value="<?= e($s['reminder_days_before']) ?>"></div>
</div></div></div></div>
<button class="btn btn-primary mt-3">Save settings</button></form>
<?php if ($savingsOn): ?><form method="post" id="savOpenAll" data-confirm="Open a savings account for every customer who does not have one?"><?= csrf_field() ?><input type="hidden" name="do" value="savings_open_all"></form><?php endif; ?>
