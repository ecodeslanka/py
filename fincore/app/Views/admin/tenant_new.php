<div class="fc-page-head"><h1>New company</h1><span class="fc-sub">Provisions the company, a Head Office branch, default roles, chart of accounts, SMS templates and the first Company Admin login</span></div>
<form method="post" class="row g-3"><?= csrf_field() ?>
<div class="col-lg-6"><div class="card"><div class="card-header">Company</div><div class="card-body row g-2">
 <div class="col-8"><label class="form-label req">Company name</label><input class="form-control" name="name" required value="<?= e(old('name')) ?>"></div><div class="col-4"><label class="form-label req">Code</label><input class="form-control text-uppercase" name="code" required maxlength="20" value="<?= e(old('code')) ?>"></div>
 <div class="col-12"><label class="form-label">Legal name</label><input class="form-control" name="legal_name" value="<?= e(old('legal_name')) ?>"></div>
 <div class="col-6"><label class="form-label">Registration no</label><input class="form-control" name="registration_no" value="<?= e(old('registration_no')) ?>"></div><div class="col-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e(old('phone')) ?>"></div>
 <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e(old('address')) ?>"></div>
 <div class="col-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>"></div><div class="col-6"><label class="form-label">Language</label><select class="form-select" name="language"><?= options(['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'], old('language', 'en')) ?></select></div>
 <div class="col-6"><label class="form-label">Plan</label><select class="form-select" name="plan_id"><?= options($plans, old('plan_id')) ?></select></div><div class="col-6"><label class="form-label">Start as</label><select class="form-select" name="status"><?= options(['trial' => 'Trial', 'active' => 'Active (paid)'], old('status', 'trial')) ?></select></div>
 <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="verified" value="1" id="ver"><label class="form-check-label" for="ver">Business documents verified</label></div></div>
</div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header">First Company Admin</div><div class="card-body row g-2">
 <div class="col-12"><label class="form-label req">Full name</label><input class="form-control" name="admin_name" required value="<?= e(old('admin_name')) ?>"></div>
 <div class="col-6"><label class="form-label req">Username</label><input class="form-control" name="admin_username" required value="<?= e(old('admin_username')) ?>" autocomplete="off"><div class="form-text">Unique across all of FINCORE.</div></div>
 <div class="col-6"><label class="form-label req">Temporary password</label><input class="form-control" name="admin_password" required autocomplete="new-password"><div class="form-text">Must be changed at first login.</div></div>
 <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="admin_email" value="<?= e(old('admin_email')) ?>"></div>
</div></div><button class="btn btn-primary mt-3">Create company</button></div></form>
