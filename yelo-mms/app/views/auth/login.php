<div class="auth">
  <div class="auth-side">
    <div class="auth-logo"><img src="<?= e(asset('img/logo.png')) ?>" alt=""><div><b><?= e(setting('company_name', 'Yelo Marketing (Pvt) Ltd')) ?></b><br><span style="color:#94a3b8;font-size:12px">Marketing Management System</span></div></div>
    <div>
      <h2>Samples, stock, loading and suppliers — in one place.</h2>
      <p>Track every batch from the supplier invoice to the route and back, with a full audit trail.</p>
    </div>
    <div style="color:#64748b;font-size:11.5px">v<?= e(app_version()) ?> · © <?= date('Y') ?></div>
  </div>
  <div class="auth-form">
    <form class="auth-box" method="post" action="<?= e(url('auth/login')) ?>" autocomplete="on">
      <?= csrf_field() ?>
      <img src="<?= e(asset('img/logo.png')) ?>" alt="" style="width:40px;margin-bottom:14px">
      <h1>Sign in</h1>
      <p class="muted" style="margin:0 0 18px">Use the username and password from your administrator.</p>
      <?php foreach (flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><span><?= e($f['msg']) ?></span></div><?php endforeach; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= icon('alert') ?><span><?= e($error) ?></span></div><?php endif; ?>
      <div class="field"><label for="u">Username</label><input id="u" class="input" name="username" value="<?= e(input('username')) ?>" required autofocus autocomplete="username"></div>
      <div class="field"><label for="p">Password</label><input id="p" class="input" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary" type="submit">Sign in</button>
      <p class="help" style="margin-top:14px">Forgot your password? Ask an administrator to reset it.</p>
    </form>
  </div>
</div>
