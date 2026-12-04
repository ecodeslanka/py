<?php
$id = (int)get('id');
$u = $id ? own('users', $id) : null;
if ($id && !$u) { flash('User not found.', 'danger'); redirect('users'); }
require_perm($id ? 'users.edit' : 'users.create');
$me = current_user();
$roles = q('SELECT id, name, is_admin FROM roles WHERE institute_id = ? ORDER BY is_admin DESC, name', [iid()])->fetchAll();

if (is_post()) {
    $d = ['name' => post('name'), 'username' => post('username'), 'email' => post('email') ?: null, 'mobile' => post('mobile') ?: null,
          'role_id' => (int)post('role_id'), 'active' => post('active') ? 1 : 0];
    $pw = (string)($_POST['password'] ?? '');
    $errors = [];
    if ($d['name'] === '') $errors[] = 'Name is required.';
    if (!preg_match('~^[A-Za-z0-9._@-]{3,50}$~', $d['username'])) $errors[] = 'Username must be 3-50 letters, numbers or . _ @ -';
    elseif (qv('SELECT id FROM users WHERE username = ? AND id <> ?', [$d['username'], $id])) $errors[] = 'That username is already taken.';
    if (!own('roles', $d['role_id'])) $errors[] = 'Select a role.';
    if (!$id && strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($id && $pw !== '' && strlen($pw) < 6) $errors[] = 'New password must be at least 6 characters.';
    if ($id && $id == $me['id']) { $d['active'] = 1; $d['role_id'] = (int)$u['role_id']; } // cannot lock yourself out
    if (!$errors) {
        if ($id) {
            q('UPDATE users SET name=?, username=?, email=?, mobile=?, role_id=?, active=? WHERE id=?', array_merge(array_values($d), [$id]));
            if ($pw !== '') q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            $old = $u; $old['role_id'] = lookup_name('roles', $u['role_id']); $old['active'] = $u['active'] ? 'Active' : 'Inactive';
            $new = $d; $new['role_id'] = lookup_name('roles', $d['role_id']); $new['active'] = $d['active'] ? 'Active' : 'Inactive';
            $ch = audit_diff($old, $new, ['name' => 'Name', 'username' => 'Username', 'email' => 'Email', 'mobile' => 'Mobile', 'role_id' => 'Role', 'active' => 'Status']);
            if ($pw !== '') $ch[] = ['Password', '', 'Changed'];
            audit('update', 'user', $id, "Edited user {$d['name']} ({$d['username']})" . ($ch ? ': ' . changes_text($ch) : ''), $ch);
            flash('User updated.');
        } else {
            q('INSERT INTO users (institute_id, role_id, name, username, email, mobile, password_hash, active) VALUES (?,?,?,?,?,?,?,?)',
                [iid(), $d['role_id'], $d['name'], $d['username'], $d['email'], $d['mobile'], password_hash($pw, PASSWORD_DEFAULT), $d['active']]);
            $nid = (int)db()->lastInsertId();
            audit('create', 'user', $nid, "Created user {$d['name']} ({$d['username']}) with role " . lookup_name('roles', $d['role_id']));
            flash('User created.');
        }
        redirect('users');
    }
    foreach ($errors as $er) flash($er, 'danger');
    $u = array_merge($u ?: [], $d);
}
$u = $u ?: ['name' => '', 'username' => '', 'email' => '', 'mobile' => '', 'role_id' => '', 'active' => 1];
$self = $id && $id == $me['id'];
layout_start($id ? 'Edit user' : 'New user', 'users', ['back' => 'users']);
?>
<form method="post" class="card" style="max-width:720px" autocomplete="off">
    <?= csrf_field() ?>
    <div class="card-head"><h3><?= icon('user') ?> <?= $id ? 'Edit user' : 'New user' ?></h3>
        <label class="check"><input type="checkbox" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?> <?= $self ? 'disabled' : '' ?>> Active</label></div>
    <div class="form-grid">
        <div class="field"><label>Full name <span class="req">*</span></label><input type="text" name="name" required value="<?= e($u['name']) ?>"></div>
        <div class="field"><label>Username <span class="req">*</span></label><input type="text" name="username" required value="<?= e($u['username']) ?>" autocapitalize="none"></div>
        <div class="field"><label>Role <span class="req">*</span></label>
            <select name="role_id" required data-placeholder="Select role" <?= $self ? 'disabled' : '' ?>><option value=""></option>
                <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string)$u['role_id'] === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?><?= $r['is_admin'] ? ' (full access)' : '' ?></option><?php endforeach; ?>
            </select>
            <?php if (can('roles.manage')): ?><span class="hint">Change what each role can do in <a href="<?= url('users?tab=roles') ?>">Roles & permissions</a>.</span><?php endif; ?></div>
        <div class="field"><label><?= $id ? 'New password (leave empty to keep)' : 'Password' ?> <?= $id ? '' : '<span class="req">*</span>' ?></label><input type="password" name="password" autocomplete="new-password" <?= $id ? '' : 'required minlength="6"' ?>></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($u['email']) ?>"></div>
        <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($u['mobile']) ?>"></div>
    </div>
    <?php if ($self): ?><p class="small muted mt">You can't change your own role or deactivate yourself.</p><?php endif; ?>
    <div class="flex mt" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= url('users') ?>">Cancel</a><button class="btn" type="submit">Save user</button></div>
</form>
<?php layout_end();
