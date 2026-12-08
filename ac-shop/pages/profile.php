<?php
$me = row("SELECT * FROM users WHERE id=?", [user()['id']]);
if (is_post()) {
    check_csrf();
    $cur = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['password'] ?? '');
    $re = (string)($_POST['repassword'] ?? '');
    if (!password_verify($cur, $me['password_hash'])) flash('error', 'Current password is incorrect.');
    elseif (strlen($new) < 6) flash('error', 'New password must be at least 6 characters.');
    elseif ($new !== $re) flash('error', 'Passwords do not match.');
    else {
        q("UPDATE users SET password_hash=? WHERE id=?", [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        flash('success', 'Password changed.');
    }
    redirect('profile');
}
layout_start('My Account', 'profile');
?>
<div class="grid g2">
  <div class="card"><div class="card-h"><h2>Profile</h2></div><div class="card-b">
    <dl class="kv">
      <dt>Username</dt><dd><?= e($me['username']) ?></dd>
      <dt>Name</dt><dd><?= e($me['full_name']) ?></dd>
      <dt>Role</dt><dd><?= e(ucfirst($me['user_type'])) ?></dd>
      <dt>Last login</dt><dd><?= fdatetime($me['last_login']) ?></dd>
    </dl>
    <a class="btn danger mt" href="<?= e(url('logout')) ?>"><?= icon('logout', 18) ?> Sign out</a>
  </div></div>
  <form class="card" method="post"><?= csrf_field() ?>
    <div class="card-h"><h2>Change password</h2></div>
    <div class="card-b">
      <div class="field"><label>Current password</label><input type="password" name="current" required></div>
      <div class="field"><label>New password</label><input type="password" name="password" required minlength="6"></div>
      <div class="field"><label>Re-enter new password</label><input type="password" name="repassword" required minlength="6"></div>
      <button class="btn primary">Update password</button>
    </div>
  </form>
</div>
<?php layout_end('profile');
