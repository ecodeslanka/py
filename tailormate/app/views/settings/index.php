<?php $prefs = json_decode((string)($shop['prefs'] ?? ''), true) ?: []; $state = Tenant::subscriptionState(); ?>
<div class="page-head"><div><h1>Shop Settings</h1><div class="sub">Details printed on invoices and invoice numbering.</div></div></div>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="split">
    <div>
      <div class="card"><div class="card-head"><h2>Shop profile</h2></div><div class="card-body"><div class="form-grid">
        <div class="field col-8"><label class="req">Shop name</label><input name="name" value="<?= e($shop['name']) ?>" required></div>
        <div class="field col-4"><label>Currency</label><input name="currency" value="<?= e($shop['currency']) ?>" maxlength="5"></div>
        <div class="field col-12"><label>Address</label><input name="address" value="<?= e($shop['address']) ?>"></div>
        <div class="field col-6"><label>Phone</label><input name="phone" value="<?= e($shop['phone']) ?>"></div>
        <div class="field col-6"><label>Email</label><input type="email" name="email" value="<?= e($shop['email']) ?>"></div>
        <div class="field col-8"><label>Invoice footer</label><textarea name="invoice_footer" rows="3" placeholder="Thank you message, terms, bank details..."><?= e($shop['invoice_footer']) ?></textarea></div>
        <div class="field col-4"><label>Default print size</label><select name="print_size"><option value="a4"<?= selected('a4', $prefs['print_size'] ?? 'a4') ?>>A4 invoice</option><option value="80"<?= selected('80', $prefs['print_size'] ?? 'a4') ?>>80mm thermal receipt</option></select><div class="hint">Either size can still be chosen on the print page.</div></div>
      </div></div></div>
      <div class="card"><div class="card-head"><h2>Invoice prefixes</h2><span class="muted small">Format: PREFIX-YEAR-00001, numbered per type and year</span></div><div class="card-body"><div class="form-grid">
        <?php foreach (InvoiceService::TYPES as $t => $label): ?>
          <div class="field col-4"><label><?= e($label) ?></label><input name="prefix_<?= $t ?>" value="<?= e($prefs['prefix_' . $t] ?? '') ?>" placeholder="<?= e($t) ?>" maxlength="8"></div>
        <?php endforeach; ?>
      </div></div></div>
    </div>
    <div>
      <div class="card"><div class="card-head"><h2>Logo</h2></div><div class="card-body">
        <?php if ($shop['logo']): ?><img src="<?= e(upload_url($shop['logo'])) ?>" alt="" style="max-height:80px;margin-bottom:10px;display:block"><label class="check" style="margin-bottom:8px"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label><?php endif; ?>
        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="input" style="height:auto;padding:6px">
        <p class="hint">PNG, JPG or WEBP up to 2 MB. Printed on invoices.</p>
      </div></div>
      <div class="card"><div class="card-head"><h2>Subscription</h2></div><div class="card-body">
        <dl class="kv">
          <dt>Status</dt><dd><?= status_badge($state === 'trial' ? 'reserved' : ($state === 'active' ? 'active' : 'disabled')) ?> <?= e(ucfirst($state)) ?></dd>
          <?php if ($shop['unlimited']): ?><dt>Plan</dt><dd>Unlimited</dd><?php else: ?>
          <dt>Trial ends</dt><dd><?= dmy($shop['trial_ends_at']) ?></dd>
          <dt>Active until</dt><dd><?= dmy($shop['active_until']) ?></dd><?php endif; ?>
        </dl>
        <p class="hint" style="margin-top:8px">To renew, contact <?= e(setting('support_name', POWERED_BY)) ?> &middot; <?= e(setting('support_phone', '0769778608')) ?></p>
      </div></div>
    </div>
  </div>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('check') ?>Save settings</button></div>
</form>
