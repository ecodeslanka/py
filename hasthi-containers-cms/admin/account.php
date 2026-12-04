<?php
require __DIR__ . '/inc/bootstrap.php';
$me = current_admin();

if (post_guard()) {
    $a = $_POST['action'] ?? '';
    if ($a === 'profile') {
        $user = trim($_POST['username'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $cur = $_POST['current'] ?? '';
        $new = $_POST['new'] ?? '';
        if (!password_verify($cur, $me['password'])) { flash('Your current password is wrong.', 'err'); go('account.php'); }
        if ($user === '' || val('SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?', [$user, $me['id']])) { flash('That username is empty or already taken.', 'err'); go('account.php'); }
        q('UPDATE admins SET username = ?, name = ? WHERE id = ?', [$user, $name, $me['id']]);
        if ($new !== '') {
            if (strlen($new) < 6) { flash('New password must be at least 6 characters.', 'err'); go('account.php'); }
            if ($new !== ($_POST['confirm'] ?? '')) { flash('New passwords do not match.', 'err'); go('account.php'); }
            q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            flash('Password changed.');
        }
        flash('Account updated.');
    }
    if ($a === 'add_admin') {
        $user = trim($_POST['username'] ?? ''); $pass = $_POST['password'] ?? '';
        if ($user === '' || strlen($pass) < 6) flash('Enter a username and a password of at least 6 characters.', 'err');
        elseif (val('SELECT COUNT(*) FROM admins WHERE username = ?', [$user])) flash('That username already exists.', 'err');
        else { q('INSERT INTO admins (username, password, name) VALUES (?, ?, ?)', [$user, password_hash($pass, PASSWORD_DEFAULT), trim($_POST['name'] ?? '')]); flash('Admin user added.'); }
    }
    if ($a === 'delete_admin') {
        $did = (int)$_POST['id'];
        if ($did === (int)$me['id']) flash('You cannot delete yourself.', 'err');
        else { q('DELETE FROM admins WHERE id = ?', [$did]); flash('Admin user deleted.'); }
    }
    go('account.php');
}
$admins = rows('SELECT * FROM admins ORDER BY id');
admin_header('My Account', 'account');
?>
<div class="cols">
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <h2 class="card-title"><i class="fa-solid fa-user-gear"></i> Login details</h2>
    <div class="form-grid">
      <div class="field"><label>Username</label><input name="username" value="<?= e($me['username']) ?>" required autocomplete="username"></div>
      <div class="field"><label>Your name</label><input name="name" value="<?= e($me['name']) ?>"></div>
      <div class="field"><label>New password <small class="muted">(leave empty to keep current)</small></label><input name="new" type="password" autocomplete="new-password"></div>
      <div class="field"><label>Confirm new password</label><input name="confirm" type="password" autocomplete="new-password"></div>
      <div class="field"><label>Current password <span class="req">*</span></label><input name="current" type="password" required autocomplete="current-password"><small class="help">Needed to save any change.</small></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
  </form>

  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-users"></i> Admin users</h2>
    <table class="tbl"><tbody>
      <?php foreach ($admins as $a): ?>
      <tr><td><b><?= e($a['username']) ?></b><?= $a['name'] ? ' <span class="muted">(' . e($a['name']) . ')</span>' : '' ?><br><small class="muted">Last login: <?= $a['last_login'] ? e(date('d M Y H:i', strtotime($a['last_login']))) : 'never' ?></small></td>
        <td class="w1"><?php if ((int)$a['id'] !== (int)$me['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_admin"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="icon-btn danger" onclick="return confirm('Delete this admin user?')"><i class="fa-solid fa-trash"></i></button></form><?php else: ?><span class="pill">You</span><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table>
    <form method="post" style="margin-top:1.2rem">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_admin">
      <h3 class="sub">Add another admin</h3>
      <div class="form-grid">
        <div class="field"><label>Username</label><input name="username" required></div>
        <div class="field"><label>Name</label><input name="name"></div>
        <div class="field"><label>Password</label><input name="password" type="password" required minlength="6" autocomplete="new-password"></div>
      </div>
      <div class="form-actions"><button class="btn btn-light"><i class="fa-solid fa-user-plus"></i> Add admin</button></div>
    </form>
  </div>
</div>
<?php admin_footer();
