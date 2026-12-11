<div class="page-head">
  <div><h1><?= e($shop['name']) ?> <?= View::partial('admin/_state', ['st' => Tenant::subscriptionState($shop)]) ?></h1><div class="sub">Created <?= dmy($shop['created_at']) ?> &middot; owner <?= e($shop['owner_name'] ?? '-') ?> (<?= e($shop['owner_email'] ?? '-') ?>)</div></div>
  <div class="actions">
    <a class="btn" href="<?= url('admin/shops') ?>"><?= icon('chevron-left') ?>Shops</a>
    <form method="post" action="<?= url('context/shop') ?>"><?= csrf_field() ?><input type="hidden" name="shop_id" value="<?= $shop['id'] ?>"><button class="btn btn-primary"><?= icon('login') ?>Enter shop (support)</button></form>
  </div>
</div>
<div class="grid g4" style="margin-bottom:14px">
  <div class="stat"><div class="si"><?= icon('branch') ?></div><div><div class="lbl">Branches / staff</div><div class="val"><?= $stats['branches'] ?> / <?= $stats['staff'] ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('users') ?></div><div><div class="lbl">Customers</div><div class="val"><?= number_format($stats['customers']) ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('file') ?></div><div><div class="lbl">Invoices</div><div class="val"><?= number_format($stats['invoices']) ?></div></div></div>
  <div class="stat"><div class="si g"><?= icon('money') ?></div><div><div class="lbl">Receipts (all time)</div><div class="val"><?= money($stats['receipts']) ?></div></div></div>
</div>
<div class="split">
  <div>
    <form method="post" class="card" autocomplete="off">
      <?= csrf_field() ?>
      <div class="card-head"><h2>Access &amp; subscription</h2></div>
      <div class="card-body"><div class="form-grid">
        <div class="field col-8"><label>Shop name</label><input name="name" value="<?= e($shop['name']) ?>"></div>
        <div class="field col-4"><label>Phone</label><input name="phone" value="<?= e($shop['phone']) ?>"></div>
        <div class="field col-4"><label>Access</label><select name="status"><option value="active"<?= selected('active', $shop['status']) ?>>Active</option><option value="disabled"<?= selected('disabled', $shop['status']) ?>>Disabled (data kept)</option></select></div>
        <div class="field col-4"><label>Trial ends</label><input type="date" name="trial_ends_at" value="<?= e($shop['trial_ends_at']) ?>"></div>
        <div class="field col-4"><label>Active until</label><input type="date" name="active_until" value="<?= e($shop['active_until']) ?>"></div>
        <div class="col-12"><label class="check"><input type="checkbox" name="unlimited" value="1"<?= checked($shop['unlimited']) ?>> Unlimited access (ignores dates)</label></div>
        <div class="field col-6"><label>Reset owner password</label><input type="password" name="owner_password" minlength="8" autocomplete="new-password" placeholder="Leave empty to keep"></div>
      </div>
      <p class="hint">Disabling a shop blocks sign-in but never deletes data.</p>
      <div class="form-actions"><button class="btn btn-primary"><?= icon('check') ?>Save</button></div></div>
    </form>
  </div>
  <div>
    <div class="card">
      <div class="card-head"><h2>Subscription payments</h2></div>
      <form method="post" action="<?= url('admin/shop_payment') ?>" class="card-body" style="border-bottom:1px solid var(--border)">
        <?= csrf_field() ?><input type="hidden" name="shop_id" value="<?= $shop['id'] ?>">
        <div class="form-grid">
          <div class="field col-6"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" required></div>
          <div class="field col-6"><label>Paid on</label><input type="date" name="paid_at" value="<?= today() ?>"></div>
          <div class="field col-6"><label>Period from</label><input type="date" name="period_from" value="<?= today() ?>"></div>
          <div class="field col-6"><label>Period to</label><input type="date" name="period_to" value="<?= date('Y-m-d', strtotime('+1 year')) ?>"></div>
          <div class="field col-12"><label>Description</label><input name="description" placeholder="Annual renewal, bank ref..."></div>
          <div class="col-12"><label class="check"><input type="checkbox" name="extend" value="1" checked> Extend "active until" to the period end</label></div>
        </div>
        <div style="text-align:right;margin-top:8px"><button class="btn btn-success btn-sm"><?= icon('plus') ?>Add record</button></div>
      </form>
      <div class="card-body tight"><table class="table"><tbody>
        <?php foreach ($payments as $p): ?><tr><td><b><?= money($p['amount']) ?></b> &middot; <?= dmy($p['paid_at']) ?><span class="sub"><?= dmy($p['period_from']) ?> &rarr; <?= dmy($p['period_to']) ?> &middot; <?= e($p['description'] ?? '') ?></span></td></tr><?php endforeach; ?>
        <?php if (!$payments): ?><tr><td class="empty">No payment records.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
