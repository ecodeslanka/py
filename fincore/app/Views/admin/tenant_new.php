<div class="fc-page-head"><h1>New company</h1><span class="fc-sub">Provisions the company, a Head Office branch, default roles, chart of accounts, SMS templates and the first Company Admin login</span></div>
<form method="post" class="row g-3"><?= csrf_field() ?>
<div class="col-lg-6"><div class="card"><div class="card-header">Company</div><div class="card-body row g-2">
 <div class="col-8"><label class="form-label req">Company name</label><input class="form-control" name="name" required value="<?= e(old('name')) ?>"></div><div class="col-4"><label class="form-label req">Code</label><input class="form-control text-uppercase" name="code" required maxlength="20" value="<?= e(old('code')) ?>"></div>
 <div class="col-12"><label class="form-label">Legal name</label><input class="form-control" name="legal_name" value="<?= e(old('legal_name')) ?>"></div>
 <div class="col-6"><label class="form-label">Registration no</label><input class="form-control" name="registration_no" value="<?= e(old('registration_no')) ?>"></div><div class="col-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e(old('phone')) ?>"></div>
 <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e(old('address')) ?>"></div>
 <div class="col-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e(old('email')) ?>"></div><div class="col-6"><label class="form-label">Language</label><select class="form-select" name="language"><?= options(['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'], old('language', 'en')) ?></select></div>
 <div class="col-6"><label class="form-label">Plan</label><select class="form-select" name="plan_id" id="planSel"><?= options($plans, old('plan_id')) ?></select></div><div class="col-6"><label class="form-label">Start as</label><select class="form-select" name="status"><?= options(['trial' => 'Trial', 'active' => 'Active (paid)'], old('status', 'trial')) ?></select></div>
 <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="verified" value="1" id="ver"><label class="form-check-label" for="ver">Business documents verified</label></div></div>
</div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header">First Company Admin</div><div class="card-body row g-2">
 <div class="col-12"><label class="form-label req">Full name</label><input class="form-control" name="admin_name" required value="<?= e(old('admin_name')) ?>"></div>
 <div class="col-6"><label class="form-label">Username</label><input class="form-control" name="admin_username" id="admUser" value="<?= e(old('admin_username')) ?>" autocomplete="off" placeholder="code.admin"><div class="form-text">Default: company code + <code>.admin</code>. Unique across FINCORE.</div></div>
 <div class="col-6"><label class="form-label">Temporary password</label><input class="form-control font-monospace" name="admin_password" value="<?= e($tempPassword) ?>" autocomplete="new-password"><div class="form-text">Generated for you; changed at first login.</div></div>
 <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="admin_email" value="<?= e(old('admin_email')) ?>"></div>
</div></div>
<div class="card mt-3"><div class="card-header">Billing</div><div class="card-body">
 <div id="planInfo" class="small mb-2"></div>
 <div class="form-check"><input class="form-check-input" type="checkbox" name="setup_invoice" value="1" id="si" checked><label class="form-check-label" for="si">Create the setup invoice (covers the first month)</label></div>
 <div class="form-check"><input class="form-check-input" type="checkbox" name="email_invoice" value="1" id="ei" <?= $mailOn ? 'checked' : 'disabled' ?>><label class="form-check-label" for="ei">Email it to the company with the bank details and the sign-in details</label><?php if (!$mailOn): ?><div class="form-text text-danger">Platform email (SMTP) is not set up - see Platform admin › Email.</div><?php endif; ?></div>
 <div class="form-check"><input class="form-check-input" type="checkbox" name="auto_billing" value="1" id="ab" checked><label class="form-check-label" for="ab">Automatic monthly invoices from one month after setup (emailed)</label></div>
</div></div>
<button class="btn btn-primary mt-3">Create company</button></div></form>
<script>
(() => {
  const P = <?= json_encode(array_map(fn($p) => ['id' => (int)$p['id'], 'setup' => (float)$p['setup_fee'], 'fee' => (float)$p['price'], 'cycle' => $p['billing_cycle'], 'inc' => (int)$p['included_branches'], 'bs' => (float)$p['branch_setup_fee'], 'bm' => (float)$p['branch_monthly_fee']], $planRows)) ?>;
  const f = (n) => 'LKR ' + n.toLocaleString('en-US', { minimumFractionDigits: 2 });
  const sel = document.getElementById('planSel'), info = document.getElementById('planInfo');
  const show = () => { const p = P.find((x) => x.id === +sel.value); info.innerHTML = p ? `Setup fee <b>${f(p.setup)}</b> (one-time, includes ${p.inc} branch${p.inc > 1 ? 'es' : ''}) · then <b>${f(p.fee)}</b> ${p.cycle}` + (p.bs || p.bm ? `<br>Each extra branch: ${f(p.bs)} once + ${f(p.bm)} a month` : '') : ''; };
  sel.addEventListener('change', show); show();
  const code = document.querySelector('[name=code]'), user = document.getElementById('admUser');
  code.addEventListener('input', () => { user.placeholder = (code.value.replace(/[^A-Za-z0-9]/g, '').toLowerCase() || 'code') + '.admin'; });
})();
</script>
