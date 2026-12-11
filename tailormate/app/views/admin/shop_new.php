<div class="page-head"><div><h1>New Shop</h1><div class="sub">Creates the shop, a main branch, default roles, statuses and the owner login. Trial: <?= (int)setting('trial_days', '14') ?> days.</div></div>
  <div class="actions"><a class="btn" href="<?= url('admin/shops') ?>"><?= icon('chevron-left') ?>Shops</a></div></div>
<form method="post" class="card" style="max-width:820px" autocomplete="off">
  <?= csrf_field() ?>
  <div class="card-body"><div class="form-grid">
    <div class="field col-8"><label class="req">Shop name</label><input name="shop_name" required></div>
    <div class="field col-4"><label>Phone</label><input name="phone"></div>
    <div class="field col-12"><label>Address</label><input name="address"></div>
    <div class="field col-4"><label class="req">Owner name</label><input name="owner_name" required></div>
    <div class="field col-4"><label class="req">Owner email (login)</label><input type="email" name="email" required autocomplete="off"></div>
    <div class="field col-4"><label>Owner password</label><input type="password" name="password" minlength="8" autocomplete="new-password"><div class="hint">Not needed if the email already has an account.</div></div>
    <div class="col-6"><label class="check"><input type="checkbox" name="unlimited" value="1"> Unlimited access (no expiry)</label></div>
    <div class="col-6"><label class="check"><input type="checkbox" name="demo" value="1"> Load sample data</label></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('store') ?>Create shop</button></div></div>
</form>
