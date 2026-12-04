<?php
// Super admin: create / edit an institute together with its admin user.
$id = (int)get('id');
$inst = $id ? q1('SELECT * FROM institutes WHERE id = ?', [$id]) : null;
if ($id && !$inst) { flash('Institute not found.', 'danger'); redirect('super'); }
$admin = $id ? q1('SELECT u.* FROM users u JOIN roles r ON r.id = u.role_id WHERE u.institute_id = ? AND r.is_admin = 1 ORDER BY u.id LIMIT 1', [$id]) : null;

if (is_post()) {
    $d = ['name' => post('name'), 'address' => post('address') ?: null, 'email' => post('email') ?: null, 'mobile' => post('mobile') ?: null, 'notes' => post('notes') ?: null, 'active' => post('active') ? 1 : 0];
    $au = ['name' => post('admin_name') ?: 'Administrator', 'username' => post('admin_username'), 'email' => post('admin_email') ?: null, 'mobile' => post('admin_mobile') ?: null];
    $pw = (string)($_POST['admin_password'] ?? '');
    $errors = [];
    if ($d['name'] === '') $errors[] = 'Institute name is required.';
    if (!$admin || $au['username'] !== '' || $pw !== '') {
        if ($au['username'] === '' || !preg_match('~^[A-Za-z0-9._@-]{3,50}$~', $au['username'])) $errors[] = 'Admin username must be 3-50 letters, numbers or . _ @ -';
        elseif (qv('SELECT id FROM users WHERE username = ? AND id <> ?', [$au['username'], $admin['id'] ?? 0])) $errors[] = 'That admin username is already taken.';
        if (!$admin && strlen($pw) < 6) $errors[] = 'Admin password must be at least 6 characters.';
        if ($admin && $pw !== '' && strlen($pw) < 6) $errors[] = 'New admin password must be at least 6 characters.';
    }
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        if ($id) {
            q('UPDATE institutes SET name=?, address=?, email=?, mobile=?, notes=?, active=? WHERE id=?', array_merge(array_values($d), [$id]));
            $ch = audit_diff($inst, $d, ['name' => 'Name', 'address' => 'Address', 'email' => 'Email', 'mobile' => 'Mobile', 'notes' => 'Notes', 'active' => 'Active']);
        } else {
            q('INSERT INTO institutes (name, address, email, mobile, notes, active) VALUES (?,?,?,?,?,?)', array_values($d));
            $id = (int)$pdo->lastInsertId();
            create_default_roles($id);
            $ch = [];
        }
        set_setting('inst_name', $d['name'], $id);
        foreach (['inst_address' => 'address', 'inst_email' => 'email', 'inst_mobile' => 'mobile'] as $sk => $k) {
            if ($d[$k] !== null && !qv('SELECT svalue FROM settings WHERE institute_id = ? AND skey = ?', [$id, $sk])) set_setting($sk, $d[$k], $id);
        }
        $adminRole = (int)qv('SELECT id FROM roles WHERE institute_id = ? AND is_admin = 1 ORDER BY id LIMIT 1', [$id]);
        if ($admin) {
            if ($au['username'] !== '') q('UPDATE users SET name=?, username=?, email=?, mobile=? WHERE id=?', [$au['name'], $au['username'], $au['email'], $au['mobile'], $admin['id']]);
            if ($pw !== '') { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $admin['id']]); $ch[] = ['Admin password', '', 'Reset']; }
            $ch = array_merge($ch, audit_diff($admin, $au, ['name' => 'Admin name', 'username' => 'Admin username', 'email' => 'Admin email', 'mobile' => 'Admin mobile']));
        } else {
            q('INSERT INTO users (institute_id, role_id, name, username, email, mobile, password_hash, active) VALUES (?,?,?,?,?,?,?,1)',
                [$id, $adminRole, $au['name'], $au['username'], $au['email'], $au['mobile'], password_hash($pw, PASSWORD_DEFAULT)]);
        }
        $pdo->commit();
        if ($inst) audit('update', 'institute', $id, 'Edited institute ' . $d['name'] . ($ch ? ': ' . changes_text($ch) : ''), $ch, $id);
        else audit('create', 'institute', $id, 'Created institute ' . $d['name'] . ' with admin user ' . $au['username'], [], $id);
        flash($inst ? 'Institute updated.' : 'Institute created. Admin login: ' . $au['username']);
        redirect('super');
    }
    foreach ($errors as $er) flash($er, 'danger');
    $inst = array_merge($inst ?: [], $d);
    $admin = array_merge($admin ?: [], $au);
}
$inst = $inst ?: ['name' => '', 'address' => '', 'email' => '', 'mobile' => '', 'notes' => '', 'active' => 1];
$admin = $admin ?: ['name' => 'Administrator', 'username' => '', 'email' => '', 'mobile' => ''];
layout_start($id ? 'Edit institute' : 'New institute', 'super', ['back' => 'super']);
?>
<form method="post" autocomplete="off">
<?= csrf_field() ?>
<div class="page-head m-hide-title"><div><h2><?= $id ? 'Edit institute' : 'New institute' ?></h2><p>Each institute has its own students, classes, users and settings.</p></div></div>
<div class="grid g-2">
    <div class="card">
        <div class="card-head"><h3><?= icon('home') ?> Institute</h3><label class="check"><input type="checkbox" name="active" value="1" <?= $inst['active'] ? 'checked' : '' ?>> Active</label></div>
        <div class="field mb"><label>Institute name <span class="req">*</span></label><input type="text" name="name" required value="<?= e($inst['name']) ?>"></div>
        <div class="field mb"><label>Address</label><input type="text" name="address" value="<?= e($inst['address']) ?>"></div>
        <div class="form-grid mb"><div class="field"><label>Email</label><input type="email" name="email" value="<?= e($inst['email']) ?>"></div>
            <div class="field"><label>Mobile</label><input type="tel" name="mobile" value="<?= e($inst['mobile']) ?>"></div></div>
        <div class="field"><label>Notes (only super admin sees)</label><input type="text" name="notes" value="<?= e($inst['notes']) ?>" placeholder="Plan, billing notes…"></div>
    </div>
    <div class="card">
        <div class="card-head"><h3><?= icon('user') ?> Institute admin user</h3><span class="badge primary">Admin role</span></div>
        <div class="field mb"><label>Admin name</label><input type="text" name="admin_name" value="<?= e($admin['name']) ?>"></div>
        <div class="field mb"><label>Username <span class="req">*</span></label><input type="text" name="admin_username" value="<?= e($admin['username']) ?>" autocapitalize="none" <?= $id ? '' : 'required' ?>></div>
        <div class="field mb"><label><?= $id ? 'Reset password (leave empty to keep)' : 'Password' ?> <?= $id ? '' : '<span class="req">*</span>' ?></label><input type="password" name="admin_password" autocomplete="new-password" <?= $id ? '' : 'required minlength="6"' ?>></div>
        <div class="form-grid"><div class="field"><label>Email</label><input type="email" name="admin_email" value="<?= e($admin['email']) ?>"></div>
            <div class="field"><label>Mobile</label><input type="tel" name="admin_mobile" value="<?= e($admin['mobile']) ?>"></div></div>
        <p class="small muted mt">Default roles are created automatically: Admin, Cashier, Teacher, Coordinator, Student. The admin can add more users and change role permissions.</p>
    </div>
</div>
<div class="flex" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= url('super') ?>">Cancel</a><button class="btn" type="submit"><?= icon('check') ?> Save institute</button></div>
</form>
<?php layout_end();
