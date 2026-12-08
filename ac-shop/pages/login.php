<?php
if (user()) redirect('');
$err = '';
if (is_post()) {
    check_csrf();
    $u = row("SELECT * FROM users WHERE username=? AND active=1", [post('username')]);
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        unset($u['password_hash']);
        $_SESSION['user'] = $u;
        q("UPDATE users SET last_login=NOW() WHERE id=?", [$u['id']]);
        redirect('');
    }
    $err = 'Invalid username or password.';
}
$logo = setting('logo');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b5cab">
<title>Sign in · <?= e(setting('shop_name', 'AC Shop')) ?></title>
<link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" action="<?= e(url('login')) ?>">
    <?= csrf_field() ?>
    <?php if ($logo): ?><img class="logo" src="<?= e(url($logo)) ?>" alt=""><?php else: ?><div class="brand-ic"><?= icon('snow', 30) ?></div><?php endif; ?>
    <h1><?= e(setting('shop_name', 'AC Shop')) ?></h1>
    <p class="sub">Sign in to the management system</p>
    <?php if ($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
    <div class="field"><label>Username</label><input type="text" name="username" autocomplete="username" autocapitalize="none" required autofocus value="<?= e(post('username')) ?>"></div>
    <div class="field"><label>Password</label><input type="password" name="password" autocomplete="current-password" required></div>
    <button class="btn primary block" style="height:46px">Sign in</button>
    <?php if (val("SELECT COUNT(*) FROM users") == 1 && password_verify('admin123', (string)val("SELECT password_hash FROM users WHERE username='admin'"))): ?>
      <p class="hint tc mt">Default login: <b>admin</b> / <b>admin123</b> — change it after signing in.</p>
    <?php endif; ?>
  </form>
</div>
</body>
</html>
