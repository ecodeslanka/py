<div class="auth">
  <?= View::partial('auth/_side', ['slides' => $slides, 'clients' => $clients]) ?>
  <section class="auth-form">
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="TailorMate">
    <h1>Create your shop</h1>
    <p class="muted" style="margin-bottom:16px">Start a <?= (int)setting('trial_days', '14') ?>-day free trial. No card required.</p>
    <?php if ($errors): ?><div class="alert alert-error"><?= icon('alert') ?><div><?= implode('<br>', array_map('e', $errors)) ?></div></div><?php endif; ?>
    <form method="post" action="<?= url('auth/register') ?>">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field col-12"><label class="req">Shop name</label><input name="shop_name" value="<?= e($old['shop_name'] ?? '') ?>" required maxlength="150"></div>
        <div class="field col-6 col-sm-6"><label class="req">Your name</label><input name="name" value="<?= e($old['name'] ?? '') ?>" required></div>
        <div class="field col-6 col-sm-6"><label>Mobile</label><input name="mobile" value="<?= e($old['mobile'] ?? '') ?>" placeholder="07XXXXXXXX"></div>
        <div class="field col-12"><label class="req">Email</label><input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required autocomplete="username"></div>
        <div class="field col-12"><label>Shop address</label><input name="address" value="<?= e($old['address'] ?? '') ?>"></div>
        <div class="field col-6 col-sm-6"><label class="req">Password</label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field col-6 col-sm-6"><label class="req">Confirm</label><input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></div>
        <div class="col-12"><label class="check"><input type="checkbox" name="demo" value="1"<?= checked(!empty($old['demo'])) ?>> Load sample items, materials and customers to explore</label></div>
      </div>
      <button class="btn btn-accent" type="submit" style="margin-top:14px"><?= icon('store') ?>Create shop &amp; start trial</button>
    </form>
    <p style="margin-top:14px;font-size:13px">Already registered? <a href="<?= url('auth/login') ?>"><b>Sign in</b></a></p>
    <p class="powered">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a></p>
  </section>
</div>
