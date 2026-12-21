<div class="auth">
  <?= View::partial('auth/_side', ['slides' => $slides, 'clients' => $clients]) ?>
  <section class="auth-form">
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="TailorMate">
    <h1>Sign in to your shop</h1>
    <p class="muted" style="margin-bottom:18px">Use the email and password provided by your shop owner.</p>
    <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('alert') ?><div><?= e($error) ?></div></div><?php endif; ?>
    <form method="post" action="<?= url('auth/login') ?>" autocomplete="on">
      <?= csrf_field() ?>
      <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username"></div>
      <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
      <div style="display:flex;justify-content:flex-end;margin:-4px 0 14px"><a class="small" href="<?= url('auth/forgot') ?>">Forgot password?</a></div>
      <button class="btn btn-primary" type="submit"><?= icon('login') ?>Sign in</button>
    </form>
    <?php if (setting('allow_registration', '1') === '1'): ?>
      <p style="margin-top:16px;font-size:13px">New to TailorMate? <a href="<?= url('auth/register') ?>"><b>Create your shop &mdash; free trial</b></a></p>
    <?php endif; ?>
    <p class="powered">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a> &middot; <?= e(setting('support_phone', '0769778608')) ?> &middot; v<?= e(APP_VERSION) ?></p>
  </section>
</div>
