<h1 class="h6 text-center text-navy">Forgot password</h1>
<p class="text-center text-muted small">Enter your username. A reset link will be sent to your registered email or mobile.</p>
<form method="post" action="<?= url('password/forgot') ?>">
  <?= csrf_field() ?>
  <input class="form-control mb-3" name="username" required placeholder="<?= e(t('login.username')) ?>" autocapitalize="none">
  <button class="btn btn-primary w-100">Send reset link</button>
  <div class="text-center mt-2"><a class="small" href="<?= url('login') ?>"><?= e(t('common.back')) ?></a></div>
</form>
