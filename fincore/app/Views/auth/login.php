<h1 class="h6 text-center text-navy mb-1"><?= e(t('login.title')) ?></h1>
<p class="text-center text-muted small mb-3"><?= e(t('login.subtitle')) ?></p>
<form method="post" action="<?= url('login') ?>" autocomplete="on">
  <?= csrf_field() ?>
  <div class="mb-2">
    <label class="form-label" for="username"><?= e(t('login.username')) ?></label>
    <input class="form-control" id="username" name="username" value="<?= e(old('username')) ?>" required autofocus autocomplete="username" autocapitalize="none">
  </div>
  <div class="mb-3">
    <label class="form-label" for="password"><?= e(t('login.password')) ?></label>
    <input class="form-control" id="password" type="password" name="password" required autocomplete="current-password">
  </div>
  <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> <?= e(t('login.submit')) ?></button>
  <div class="text-center mt-2"><a class="small" href="<?= url('password/forgot') ?>"><?= e(t('login.forgot')) ?></a></div>
</form>
