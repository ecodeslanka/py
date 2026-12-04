<?php
$u = q1('SELECT * FROM users WHERE id = ?', [current_user()['id']]);
if (is_post()) {
    $name = post('name') ?: 'Administrator';
    $username = post('username');
    $cur = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify($cur, $u['password_hash'])) {
        flash('Current password is wrong.', 'danger');
    } elseif ($username === '' || qv('SELECT id FROM users WHERE username = ? AND id <> ?', [$username, $u['id']])) {
        flash('Username is empty or already taken.', 'danger');
    } elseif ($new !== '' && strlen($new) < 6) {
        flash('New password must be at least 6 characters.', 'danger');
    } else {
        q('UPDATE users SET name = ?, username = ? WHERE id = ?', [$name, $username, $u['id']]);
        if ($new !== '') q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        $ch = audit_diff(['name' => $u['name'], 'username' => $u['username']], ['name' => $name, 'username' => $username], ['name' => 'Name', 'username' => 'Username']);
        if ($new !== '') $ch[] = ['Password', '••••', 'changed'];
        if ($ch) audit('update', 'user', $u['id'], 'Updated own account ' . $username . ': ' . changes_text($ch), $ch);
        flash('Account updated.');
    }
    redirect('account');
}
layout_start('My account', 'account');
?>
<form method="post" class="card" style="max-width:560px">
    <?= csrf_field() ?>
    <div class="card-head"><h3><?= icon('user') ?> Login details</h3></div>
    <div class="field mb"><label>Display name</label><input type="text" name="name" value="<?= e($u['name']) ?>"></div>
    <div class="field mb"><label>Username</label><input type="text" name="username" required value="<?= e($u['username']) ?>" autocapitalize="none"></div>
    <div class="field mb"><label>New password <span class="muted">(leave empty to keep)</span></label><input type="password" name="new" autocomplete="new-password"></div>
    <div class="field mb"><label>Current password <span class="req">*</span></label><input type="password" name="current" required autocomplete="current-password"></div>
    <button class="btn" type="submit">Save</button>
</form>
<?php layout_end();
