<?php
// Institute users & roles
$tab = get('tab', can('users.view') ? 'users' : 'roles');
$me = current_user();

if (is_post()) {
    $a = post('action');
    if ($a === 'toggle' || $a === 'delete') {
        require_perm($a === 'toggle' ? 'users.edit' : 'users.delete');
        $u = own('users', post('id'));
        if (!$u) { flash('User not found.', 'danger'); }
        elseif ($u['id'] == $me['id']) { flash('You cannot ' . ($a === 'toggle' ? 'deactivate' : 'delete') . ' your own account.', 'danger'); }
        elseif ($a === 'toggle') {
            $new = $u['active'] ? 0 : 1;
            q('UPDATE users SET active = ? WHERE id = ?', [$new, $u['id']]);
            audit($new ? 'activate' : 'deactivate', 'user', $u['id'], ($new ? 'Activated' : 'Deactivated') . " user {$u['name']} ({$u['username']})", [['Status', $u['active'] ? 'Active' : 'Inactive', $new ? 'Active' : 'Inactive']]);
            flash('User ' . ($new ? 'activated.' : 'deactivated.'));
        } else {
            q('DELETE FROM users WHERE id = ?', [$u['id']]);
            audit('delete', 'user', $u['id'], "Deleted user {$u['name']} ({$u['username']}), role " . lookup_name('roles', $u['role_id']));
            flash('User deleted.');
        }
    } elseif ($a === 'delete_role') {
        require_perm('roles.manage');
        $r = own('roles', post('id'));
        $count = $r ? (int)qv('SELECT COUNT(*) FROM users WHERE role_id = ?', [$r['id']]) : 0;
        if (!$r) flash('Role not found.', 'danger');
        elseif ($r['is_admin']) flash('The Admin role cannot be deleted.', 'danger');
        elseif ($count) flash("Move the $count user(s) to another role before deleting this role.", 'danger');
        else { q('DELETE FROM roles WHERE id = ?', [$r['id']]); audit('delete', 'role', $r['id'], "Deleted role {$r['name']}"); flash('Role deleted.'); }
    }
    redirect('users?tab=' . ($a === 'delete_role' ? 'roles' : 'users'));
}

$users = q('SELECT u.*, r.name role_name, r.is_admin FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.institute_id = ? ORDER BY u.active DESC, u.name', [iid()])->fetchAll();
$roles = q('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) users FROM roles r WHERE r.institute_id = ? ORDER BY r.is_admin DESC, r.id', [iid()])->fetchAll();
$totalPerms = count(all_permissions());

layout_start('Users & roles', 'users');
?>
<div class="page-head">
    <div><h2>Users & roles</h2><p><?= count($users) ?> users · <?= count($roles) ?> roles</p></div>
    <div class="actions">
        <?php if ($tab === 'users' && can('users.create')): ?><a class="btn fab" href="<?= url('user-form') ?>"><?= icon('plus') ?><span>New user</span></a><?php endif; ?>
        <?php if ($tab === 'roles' && can('roles.manage')): ?><a class="btn fab" href="<?= url('role-form') ?>"><?= icon('plus') ?><span>New role</span></a><?php endif; ?>
    </div>
</div>
<div class="tabs">
    <?php if (can('users.view')): ?><a href="?tab=users" class="<?= $tab === 'users' ? 'active' : '' ?>"><?= icon('users', 16) ?> Users</a><?php endif; ?>
    <?php if (can('roles.manage')): ?><a href="?tab=roles" class="<?= $tab === 'roles' ? 'active' : '' ?>"><?= icon('settings', 16) ?> Roles & permissions</a><?php endif; ?>
</div>

<?php if ($tab === 'users' && can('users.view')): ?>
<div class="card p0">
    <table class="table rtable">
        <thead><tr><th>User</th><th>Role</th><th>Mobile</th><th>Last login</th><th>Status</th><th class="right">Actions</th></tr></thead>
        <tbody><?php foreach ($users as $u): ?>
            <tr style="<?= $u['active'] ? '' : 'opacity:.6' ?>">
                <td class="cell-main"><div class="who"><div class="avatar" style="width:38px;height:38px;font-size:13px"><?= e(initials($u['name'])) ?></div><div><strong><?= e($u['name']) ?><?= $u['id'] == $me['id'] ? ' <span class="badge">You</span>' : '' ?></strong><small>@<?= e($u['username']) ?></small></div></div></td>
                <td data-label="Role"><span class="badge <?= $u['is_admin'] ? 'dark' : 'primary' ?>"><?= e($u['role_name'] ?: 'No role') ?></span></td>
                <td data-label="Mobile"><?= e($u['mobile'] ?: '—') ?></td>
                <td data-label="Last login"><span class="small"><?= $u['last_login'] ? date('d M Y, g:i A', strtotime($u['last_login'])) : 'Never' ?></span></td>
                <td data-label="Status"><span class="badge <?= $u['active'] ? 'good' : 'bad' ?>"><span class="status-dot <?= $u['active'] ? '' : 'off' ?>"></span><?= $u['active'] ? 'Active' : 'Inactive' ?></span></td>
                <td class="actions">
                    <?php if (can('users.edit')): ?>
                        <a class="btn btn-xs btn-light" href="<?= url('user-form?id=' . $u['id']) ?>"><?= icon('edit', 14) ?> Edit</a>
                        <?php if ($u['id'] != $me['id']): ?>
                        <form method="post" style="display:inline" data-confirm="<?= $u['active'] ? 'Deactivate' : 'Activate' ?> <?= e($u['name']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-xs <?= $u['active'] ? 'btn-ghost' : 'btn-good' ?>" type="submit"><?= $u['active'] ? 'Deactivate' : 'Activate' ?></button></form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (can('users.delete') && $u['id'] != $me['id']): ?>
                        <form method="post" style="display:inline" data-confirm="Delete user <?= e($u['name']) ?>? Their audit history is kept.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-xs btn-danger" type="submit" aria-label="Delete"><?= icon('trash', 14) ?></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table>
</div>
<?php elseif (can('roles.manage')): ?>
<div class="grid g-3">
    <?php foreach ($roles as $r): $n = $r['is_admin'] ? $totalPerms : count(json_decode($r['permissions'] ?: '[]', true) ?: []); ?>
        <div class="card" style="margin:0;display:flex;flex-direction:column">
            <div class="flex between"><h3 style="margin:0"><?= e($r['name']) ?></h3><?= $r['is_admin'] ? '<span class="badge dark">Full access</span>' : ($r['is_system'] ? '<span class="badge">Default</span>' : '<span class="badge primary">Custom</span>') ?></div>
            <p class="small muted flex-1"><?= e($r['description']) ?></p>
            <div class="flex small"><span><?= icon('user', 14) ?> <?= (int)$r['users'] ?> users</span><span class="muted">·</span><span><?= $n ?>/<?= $totalPerms ?> permissions</span></div>
            <div class="progress mt"><span style="width:<?= round($n / $totalPerms * 100) ?>%;background:var(--primary)"></span></div>
            <div class="flex mt">
                <a class="btn btn-sm btn-light" href="<?= url('role-form?id=' . $r['id']) ?>"><?= icon('edit', 16) ?> <?= $r['is_admin'] ? 'View' : 'Edit permissions' ?></a>
                <?php if (!$r['is_admin']): ?>
                <form method="post" style="margin-left:auto" data-confirm="Delete role <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_role"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="btn btn-sm btn-danger btn-icon" type="submit" aria-label="Delete"><?= icon('trash', 16) ?></button></form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php layout_end();
