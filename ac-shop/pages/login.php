<?php
if (user()) redirect('');
$err = '';
if (is_post()) {
    check_csrf();
    $login = post('username');
    // sign in with user name, or with the e-mail of a shop owner
    $u = row("SELECT * FROM users WHERE username=? AND active=1", [$login])
        ?: (str_contains($login, '@') ? row("SELECT * FROM users WHERE email=? AND email<>'' AND active=1 ORDER BY user_type='admin' DESC, id LIMIT 1", [$login]) : null);
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        login_user($u);
        redirect($u['user_type'] === 'superadmin' ? 'super' : '');
    }
    usleep(300000); // slow down password guessing
    $err = 'Invalid username or password.';
}
$pname = platform_setting('platform_name', 'AC Shop Cloud');
$canRegister = platform_setting('allow_registration', '1') === '1';
auth_page_start('Sign in');
?>
  <form class="login-card" method="post" action="<?= e(url('login')) ?>">
    <?= csrf_field() ?>
    <div class="brand-ic"><?= icon('snow', 30) ?></div>
    <h1><?= e($pname) ?></h1>
    <p class="sub"><?= e(platform_setting('platform_tagline', 'Sign in to your shop')) ?></p>
    <?php foreach (take_flashes() as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
    <?php if ($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
    <div class="field"><label>Username or e-mail</label><input type="text" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" required autofocus value="<?= e(post('username')) ?>"></div>
    <div class="field"><label>Password</label><div class="pw-wrap"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></div></div>
    <button class="btn primary block lg">Sign in</button>
    <div class="auth-alt"><a href="<?= e(url('manual')) ?>"><span lang="si">පරිශීලක අත්පොත</span><span lang="en">User manual</span></a></div>
    <?php if ($canRegister): ?>
      <div class="auth-alt">New shop? <a href="<?= e(url('register')) ?>"><b>Start your <?= (int)platform_setting('default_trial_days', 14) ?>-day free trial</b></a></div>
    <?php endif; ?>
    <?php if (platform_setting('demo_on_login') === '1' && (int)platform_setting('demo_tenant_id', 0)): ?>
      <div class="demo-box"><div><b>Try the demo shop</b><small>username <b>demo</b> · password <b>demo123</b></small></div>
        <button type="button" class="btn sm" onclick="var f=this.form;f.username.value='demo';f.password.value='demo123';f.submit()">Open demo</button></div>
    <?php endif; ?>
    <?php if (!val("SELECT COUNT(*) FROM tenants") && password_verify('super123', (string)val("SELECT password_hash FROM users WHERE user_type='superadmin' LIMIT 1"))): ?>
      <p class="hint tc mt">First run — super admin login: <b><?= e(val("SELECT username FROM users WHERE user_type='superadmin' LIMIT 1")) ?></b> / <b>super123</b>. Change it after signing in.</p>
    <?php endif; ?>
  </form>
<?php auth_page_end();
