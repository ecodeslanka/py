<?php $v = fn($k, $d = '') => e($p[$k] ?? $d); ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/admin/plans') ?>">Back</a></div>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Pricing</h3><div class="form-grid">
    <label>Name<input name="name" value="<?= $v('name') ?>" required></label><label>Code<input name="code" value="<?= $v('code') ?>"></label>
    <label class="span-2">Description<input name="description" value="<?= $v('description') ?>"></label>
    <label>Currency<input name="currency" value="<?= $v('currency', 'LKR') ?>"></label><label>Display order<input type="number" name="display_order" value="<?= $v('display_order', 0) ?>"></label>
    <label>Monthly price<input type="number" step="0.01" name="monthly_price" value="<?= $v('monthly_price', 0) ?>"></label><label>Annual price<input type="number" step="0.01" name="annual_price" value="<?= $v('annual_price', 0) ?>"></label>
    <label>One-time licence price<input type="number" step="0.01" name="onetime_price" value="<?= $v('onetime_price', 0) ?>"></label><label>Setup fee<input type="number" step="0.01" name="setup_fee" value="<?= $v('setup_fee', 0) ?>"></label>
    <label>Customisation fee<input type="number" step="0.01" name="customization_fee" value="<?= $v('customization_fee', 0) ?>"></label><label>Support tier<input name="support_tier" value="<?= $v('support_tier', 'standard') ?>"></label>
    <label>Trial days<input type="number" name="trial_days" value="<?= $v('trial_days', 14) ?>"></label><label>Grace days<input type="number" name="grace_days" value="<?= $v('grace_days', 7) ?>"></label>
    <label>On expiry<select name="expiry_mode"><?php foreach (['read_only' => 'Read-only (default)', 'restricted' => 'Restricted', 'suspended' => 'Suspended'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['expiry_mode'] ?? 'read_only', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <div><label class="check"><input type="checkbox" name="trial_requires_payment" value="1" <?= checked($p['trial_requires_payment'] ?? 0) ?>> Trial requires payment method</label><label class="check"><input type="checkbox" name="is_public" value="1" <?= checked($p['is_public'] ?? 1) ?>> Show on pricing page</label><label class="check"><input type="checkbox" name="is_active" value="1" <?= checked($p['is_active'] ?? 1) ?>> Active</label></div>
  </div></div>
  <div><div class="card"><h3>Limits (blank = unlimited)</h3><div class="form-grid"><?php foreach (EntitlementService::LIMITS as $k => $l): ?><label><?= e($l) ?><input type="number" name="limits[<?= $k ?>]" value="<?= e(isset($limits[$k]) ? (string) $limits[$k] : '') ?>" min="0"></label><?php endforeach; ?></div></div>
    <div class="card"><h3>Features</h3><div class="checks"><?php foreach (EntitlementService::FEATURES as $k => $l): ?><label class="check"><input type="checkbox" name="features[<?= $k ?>]" value="1" <?= checked($features[$k] ?? false) ?>> <?= e($l) ?></label><?php endforeach; ?></div></div>
    <div class="card"><h3>Modules allowed</h3><p class="small muted">None ticked = all modules allowed.</p><div class="checks"><?php foreach (TemplateProvisioner::MODULES as $k => [$l]): ?><label class="check"><input type="checkbox" name="modules[]" value="<?= $k ?>" <?= checked(in_array($k, $features['modules'] ?? [], true)) ?>> <?= e($l) ?></label><?php endforeach; ?></div></div></div>
</div>
<button class="btn btn-primary btn-lg">Save plan</button>
</form>
