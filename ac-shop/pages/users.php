<?php
require_admin();
$tid = tenant_id();

if ($action === 'delete' && is_post()) {
    check_csrf();
    if ($id === (int)user()['id']) flash('error', 'You cannot delete your own account.');
    elseif (!val("SELECT COUNT(*) FROM users WHERE id=? AND tenant_id=?", [$id, $tid])) flash('error', 'User not found.');
    elseif (val("SELECT user_type FROM users WHERE id=? AND tenant_id=?", [$id, $tid]) === 'admin' && val("SELECT COUNT(*) FROM users WHERE user_type='admin' AND tenant_id=?", [$tid]) <= 1) flash('error', 'At least one admin is required.');
    else { q("DELETE FROM users WHERE id=? AND tenant_id=?", [$id, $tid]); flash('success', 'User deleted.'); }
    redirect('users');
}

if (in_array($action, ['add', 'edit'], true)) {
    $u = $action === 'edit' ? row("SELECT * FROM users WHERE id=? AND tenant_id=?", [$id, $tid]) : ['user_type' => 'staff', 'username' => '', 'full_name' => '', 'description' => '', 'active' => 1];
    if (!$u) redirect('users');
    if (is_post()) {
        check_csrf();
        $data = ['user_type' => post('user_type') === 'admin' ? 'admin' : 'staff', 'username' => post('username'), 'full_name' => post('full_name'), 'description' => post('description'), 'active' => post('active') ? 1 : 0];
        $pw = (string)($_POST['password'] ?? ''); $re = (string)($_POST['repassword'] ?? '');
        $err = '';
        if (!preg_match('/^[A-Za-z0-9._@-]{3,60}$/', $data['username'])) $err = 'Username must be 3-60 characters (letters, numbers, . _ @ -).';
        elseif ($action === 'add' && ($lim = (int)(tenant()['max_users'] ?? 0)) > 0 && val("SELECT COUNT(*) FROM users WHERE tenant_id=?", [$tid]) >= $lim) $err = "Your plan allows $lim users. Contact us to add more.";
        elseif (val("SELECT COUNT(*) FROM users WHERE username=? AND id<>?", [$data['username'], $id])) $err = 'That username is already taken (user names are unique across all shops).';
        elseif ($action === 'add' && $pw === '') $err = 'Password is required.';
        elseif ($pw !== '' && strlen($pw) < 6) $err = 'Password must be at least 6 characters.';
        elseif ($pw !== $re) $err = 'Password and re-password do not match.';
        elseif ($action === 'edit' && $id === (int)user()['id'] && (!$data['active'] || $data['user_type'] !== 'admin')) $err = 'You cannot deactivate or demote your own account.';
        if ($err) { flash('error', $err); $u = array_merge($u, $data); }
        else {
            if ($action === 'add') {
                q("INSERT INTO users (user_type, username, full_name, description, active, password_hash, tenant_id) VALUES (?,?,?,?,?,?,?)", [...array_values($data), password_hash($pw, PASSWORD_DEFAULT), $tid]);
                flash('success', 'User created.');
            } else {
                q("UPDATE users SET user_type=?, username=?, full_name=?, description=?, active=? WHERE id=? AND tenant_id=?", [...array_values($data), $id, $tid]);
                if ($pw !== '') q("UPDATE users SET password_hash=? WHERE id=? AND tenant_id=?", [password_hash($pw, PASSWORD_DEFAULT), $id, $tid]);
                if ($id === (int)user()['id']) $_SESSION['user'] = array_merge($_SESSION['user'], $data);
                flash('success', 'User updated.');
            }
            redirect('users');
        }
    }
    layout_start($action === 'add' ? 'Add User' : 'Edit User', 'users', ['back' => 'users']);
    ?>
    <form class="card" method="post" style="max-width:640px"><?= csrf_field() ?>
      <div class="card-h"><h2><?= $action === 'add' ? 'New user' : 'Edit ' . e($u['username']) ?></h2></div>
      <div class="card-b grid g2">
        <div class="field"><label>User type</label>
          <select name="user_type"><option value="staff" <?= $u['user_type'] === 'staff' ? 'selected' : '' ?>>Staff</option><option value="admin" <?= $u['user_type'] === 'admin' ? 'selected' : '' ?>>Admin</option></select>
          <div class="hint">Staff cannot open settings, users, SMS settings, profit report or delete records.</div>
        </div>
        <div class="field"><label>User name *</label><input type="text" name="username" required autocapitalize="none" value="<?= e($u['username']) ?>"></div>
        <div class="field"><label>Full name</label><input type="text" name="full_name" value="<?= e($u['full_name']) ?>"></div>
        <div class="field"><label>User description</label><input type="text" name="description" value="<?= e($u['description']) ?>"></div>
        <div class="field"><label>Password <?= $action === 'edit' ? '<span class="opt">(leave blank to keep)</span>' : '*' ?></label><input type="password" name="password" autocomplete="new-password" <?= $action === 'add' ? 'required' : '' ?>></div>
        <div class="field"><label>Re-password</label><input type="password" name="repassword" autocomplete="new-password"></div>
        <div class="field span2"><label class="check"><input type="checkbox" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?>> Active (can sign in)</label></div>
        <div class="btns span2"><button class="btn primary">Save user</button><a class="btn" href="<?= e(url('users')) ?>">Cancel</a></div>
      </div>
    </form>
    <?php
    layout_end('users');
    return;
}

$list = rows("SELECT * FROM users WHERE tenant_id=? ORDER BY user_type, username", [$tid]);
layout_start('Users', 'users');
?>
<div class="card">
  <div class="card-h"><h2>Users (<?= count($list) ?>)</h2><a class="btn primary sm" href="<?= e(url('users/add')) ?>"><?= icon('plus', 16) ?> Add user</a></div>
  <table class="tbl cards">
    <thead><tr><th>User</th><th>Type</th><th>Description</th><th>Status</th><th>Last login</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $u): ?>
      <tr>
        <td class="t-main"><b><?= e($u['username']) ?></b><small><?= e($u['full_name']) ?></small></td>
        <td data-l="Type"><span class="badge <?= $u['user_type'] === 'admin' ? 'blue' : 'grey' ?>"><?= ucfirst($u['user_type']) ?></span></td>
        <td data-l="Description"><?= e($u['description']) ?></td>
        <td data-l="Status"><?= $u['active'] ? status_badge('active') : '<span class="badge grey">Disabled</span>' ?></td>
        <td data-l="Last login"><?= fdatetime($u['last_login']) ?></td>
        <td class="acts"><a class="btn sm" href="<?= e(url('users/edit/' . $u['id'])) ?>"><?= icon('edit', 16) ?> Edit</a> <?= delete_btn('users/delete/' . $u['id']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php layout_end('users');
