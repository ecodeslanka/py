<div class="page-head"><h1>Platform settings</h1></div>
<form method="post" class="card"><?= csrf_field() ?><div class="form-grid">
  <label>Platform name<input name="platform_name" value="<?= e($v['platform_name'] ?: 'MyTask') ?>"></label><label>Platform email (alerts & support)<input type="email" name="platform_email" value="<?= e($v['platform_email']) ?>"></label>
  <label>Currency<input name="platform_currency" value="<?= e($v['platform_currency'] ?: 'LKR') ?>"></label><label>Tax on invoices %<input type="number" step="0.01" name="platform_tax_pct" value="<?= e($v['platform_tax_pct'] ?: '0') ?>"></label>
  <label>Support phone<input name="support_phone" value="<?= e($v['support_phone']) ?>"></label><label>Support WhatsApp<input name="support_whatsapp" value="<?= e($v['support_whatsapp']) ?>"></label>
  <label>Default plan for new sign-ups<select name="default_signup_plan"><?php foreach ($plans as $p): ?><option value="<?= e($p['code']) ?>" <?= selected($v['default_signup_plan'] ?: 'trial', $p['code']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></label>
  <label>Terms URL<input name="terms_url" value="<?= e($v['terms_url']) ?>"></label><label>Privacy URL<input name="privacy_url" value="<?= e($v['privacy_url']) ?>"></label>
  <label class="span-2">Bank details shown on invoices<textarea name="bank_details" rows="4"><?= e($v['bank_details']) ?></textarea></label>
  <label class="span-2">Maintenance / announcement banner (optional)<input name="maintenance_message" value="<?= e($v['maintenance_message']) ?>"></label>
</div><button class="btn btn-primary">Save</button></form>
