<?php
$PUBLIC_ADMIN_PAGE = true;
require __DIR__ . '/inc/bootstrap.php';
if (is_logged_in()) go('index.php');

$error = '';
$wait = max(0, ($_SESSION['login_lock'] ?? 0) - time());
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($wait > 0) {
        $error = "Too many attempts. Please wait $wait seconds.";
    } elseif (!csrf_ok()) {
        $error = 'Session expired, please try again.';
    } else {
        $u = row('SELECT * FROM admins WHERE username = ?', [trim($_POST['username'] ?? '')]);
        if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$u['id'];
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            q('UPDATE admins SET last_login = NOW() WHERE id = ?', [$u['id']]);
            if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
            go('index.php');
        }
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) { $_SESSION['login_lock'] = time() + 60; $_SESSION['login_fails'] = 0; }
        $error = 'Wrong username or password.';
        usleep(400000);
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login | <?= e(s('site_name')) ?></title>
<link rel="icon" href="<?= e(url(s('favicon'), '../')) ?>">
<link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="assets/admin.css?v=5">
</head><body class="login-page">
<form method="post" class="login-box">
  <?php if (s('logo')): ?><img src="<?= e(url(s('logo'), '../')) ?>" alt="<?= e(s('site_name')) ?>" class="login-logo"><?php endif; ?>
  <h1>Admin Login</h1>
  <p class="muted">Sign in to edit your website</p>
  <?php if ($error): ?><div class="alert err"><i class="fa-solid fa-triangle-exclamation"></i> <?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Username</label>
  <div class="in-icon"><i class="fa-regular fa-user"></i><input name="username" required autofocus autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>"></div>
  <label>Password</label>
  <div class="in-icon"><i class="fa-solid fa-lock"></i><input name="password" type="password" required autocomplete="current-password" id="pw"><button type="button" class="eye" onclick="var p=document.getElementById('pw');p.type=p.type==='password'?'text':'password'"><i class="fa-regular fa-eye"></i></button></div>
  <button class="btn btn-primary btn-block" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Login</button>
  <a href="../" class="back-site"><i class="fa-solid fa-arrow-left"></i> Back to website</a>
</form>
</body></html>
