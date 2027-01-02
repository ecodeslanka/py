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

/* ---------------- roles & permissions ---------------- */
if ($action === 'role-delete' && is_post()) {
    check_csrf();
    $n = (int)val("SELECT COUNT(*) FROM users WHERE role_id=? AND tenant_id=?", [$id, $tid]);
    if ($n) flash('error', "$n user(s) still have this role. Give them another role first.");
    else { q("DELETE FROM roles WHERE id=?", [$id]); flash('success', 'Role deleted.'); }
    redirect('users/roles');
}
if ($action === 'roles' || $action === 'role') {
    $presets = perm_presets();
    $r = $action === 'role' && $id ? row("SELECT * FROM roles WHERE id=?", [$id]) : null;
    if ($action === 'role' && $id && !$r) redirect('users/roles');
    if ($action === 'role' && is_post()) {
        check_csrf();
        $perms = [];
        foreach (PERM_MODULES as $m => [, , $acts]) {
            $got = array_values(array_intersect(array_keys($acts), array_keys((array)($_POST['p'][$m] ?? []))));
            if ($got && !in_array('view', $got, true) && isset($acts['view'])) array_unshift($got, 'view');   // any right needs view
            if ($got) $perms[$m] = $got;
        }
        $name = trim((string)post('name'));
        if ($name === '') flash('error', 'Give the role a name.');
        else {
            if ($r) q("UPDATE roles SET name=?, description=?, perms=? WHERE id=?", [$name, post('description'), json_encode($perms), $id]);
            else { q("INSERT INTO roles (name, description, perms) VALUES (?,?,?)", [$name, post('description'), json_encode($perms)]); $id = (int)db()->lastInsertId(); }
            flash('success', 'Role "' . $name . '" saved.');
            redirect('users/roles');
        }
    }
    $pre = $presets[get('preset')] ?? null;
    $cur = $r ? (json_decode((string)$r['perms'], true) ?: []) : ($pre[2] ?? []);
    $roles = rows("SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id=r.id AND u.tenant_id=?) nu FROM roles r ORDER BY r.name", [$tid]);
    layout_start($action === 'role' ? ($r ? 'Edit role' : 'New role') : 'Roles & permissions', 'users', ['back' => $action === 'role' ? 'users/roles' : 'users']);
    if ($action === 'roles'): ?>
    <div class="card">
      <div class="card-h"><h2>Roles (<?= count($roles) ?>)</h2><a class="btn primary sm" href="<?= e(url('users/role')) ?>"><?= icon('plus', 16) ?> New role</a></div>
      <table class="tbl cards">
        <thead><tr><th>Role</th><th>Pages allowed</th><th class="num">Users</th><th></th></tr></thead>
        <tbody><?php foreach ($roles as $x): $pp = json_decode((string)$x['perms'], true) ?: []; ?>
          <tr><td class="t-main"><b><?= e($x['name']) ?></b><small><?= e($x['description']) ?></small></td>
            <td data-l="Pages"><?= e(implode(', ', array_map(fn($m) => PERM_MODULES[$m][0] ?? $m, array_keys($pp)))) ?: '<span class="muted">nothing</span>' ?></td>
            <td data-l="Users" class="num"><?= (int)$x['nu'] ?></td>
            <td class="acts"><a class="btn sm" href="<?= e(url('users/role/' . $x['id'])) ?>"><?= icon('edit', 16) ?> Edit</a> <?= delete_btn('users/role-delete/' . $x['id'], '', 'Delete role ' . $x['name'] . '?') ?></td></tr>
        <?php endforeach; ?></tbody>
      </table>
      <?= $roles ? '' : '<div class="empty">No roles yet. Staff without a role can use every work page but cannot delete or see profit.</div>' ?>
    </div>
    <div class="card"><div class="card-h"><h2>Start from a ready-made role</h2></div><div class="card-b grid g3">
      <?php foreach ($presets as $k => [$nm, $ds]): ?><a class="preset-card" href="<?= e(url('users/role?preset=' . $k)) ?>"><b><?= e($nm) ?></b><small><?= e($ds) ?></small></a><?php endforeach; ?>
    </div></div>
    <p class="muted">Admins always have every right. A staff user's role decides which menu items, pages and buttons (add, edit, delete, payments…) they see.</p>
    <?php else: ?>
    <form method="post" class="card role-form"><?= csrf_field() ?>
      <div class="card-b grid g2">
        <div class="field"><label>Role name *</label><input type="text" name="name" required value="<?= e($r['name'] ?? ($pre[0] ?? '')) ?>" placeholder="e.g. Cashier"></div>
        <div class="field"><label>Description</label><input type="text" name="description" value="<?= e($r['description'] ?? ($pre[1] ?? '')) ?>"></div>
        <div class="field span2"><label>Fill from</label><div class="chips"><?php foreach ($presets as $k => [$nm]): ?><a href="<?= e(url('users/role' . ($id ? '/' . $id : '') . '?preset=' . $k)) ?>" data-preset='<?= e(json_encode($presets[$k][2])) ?>'><?= e($nm) ?></a><?php endforeach; ?><a href="#" data-preset="{}">Clear all</a></div></div>
      </div>
      <div class="perm-wrap">
      <table class="tbl perm-tbl">
        <thead><tr><th>Page / module</th><?php foreach (PERM_ACTS as $a => $al): ?><th class="c"><label title="Tick the whole column"><input type="checkbox" data-col="<?= $a ?>"><br><?= e($al) ?></label></th><?php endforeach; ?><th class="c">All</th></tr></thead>
        <tbody><?php $g = ''; foreach (PERM_MODULES as $m => [$ml, $grp, $acts]): if ($grp !== $g): $g = $grp; ?><tr class="grp"><td colspan="<?= count(PERM_ACTS) + 2 ?>"><?= e($grp) ?></td></tr><?php endif; ?>
          <tr data-m="<?= $m ?>"><td class="b"><?= e($ml) ?></td>
            <?php foreach (PERM_ACTS as $a => $al): ?><td class="c" data-l="<?= e($al) ?>"><?php if (isset($acts[$a])): ?><input type="checkbox" name="p[<?= $m ?>][<?= $a ?>]" value="1" data-a="<?= $a ?>" aria-label="<?= e($ml . ' ' . $al) ?>" <?= in_array($a, $cur[$m] ?? [], true) ? 'checked' : '' ?>><?php else: ?><span class="na">·</span><?php endif; ?></td><?php endforeach; ?>
            <td class="c"><input type="checkbox" data-row aria-label="All <?= e($ml) ?>"></td></tr>
        <?php endforeach; ?></tbody>
      </table>
      </div>
      <div class="card-b btns"><button class="btn primary"><?= icon('check', 16) ?> Save role</button><a class="btn" href="<?= e(url('users/roles')) ?>">Cancel</a>
        <span class="hint">Ticking add / edit / delete also gives view. Settings, users, SMS and subscription stay admin-only.</span></div>
    </form>
    <script>
    (function () {
      var t = document.querySelector('.perm-tbl'); if (!t) return;
      var boxes = function (sel) { return [].slice.call(t.querySelectorAll(sel)); };
      function sync() {
        boxes('tr[data-m]').forEach(function (tr) { var b = [].slice.call(tr.querySelectorAll('[data-a]')); tr.querySelector('[data-row]').checked = b.length && b.every(function (x) { return x.checked; });
          var v = tr.querySelector('[data-a=view]'); if (v) { var any = b.some(function (x) { return x.checked && x !== v; }); if (any) v.checked = true; } });
        boxes('[data-col]').forEach(function (c) { var b = boxes('[data-a=' + c.dataset.col + ']'); c.checked = b.length && b.every(function (x) { return x.checked; }); });
      }
      t.addEventListener('change', function (e) {
        var el = e.target;
        if (el.dataset.row !== undefined) el.closest('tr').querySelectorAll('[data-a]').forEach(function (x) { x.checked = el.checked; });
        if (el.dataset.col) boxes('[data-a=' + el.dataset.col + ']').forEach(function (x) { x.checked = el.checked; });
        if (el.dataset.a === 'view' && !el.checked) el.closest('tr').querySelectorAll('[data-a]').forEach(function (x) { x.checked = false; });
        sync();
      });
      document.querySelectorAll('[data-preset]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); var p = JSON.parse(a.dataset.preset);
        boxes('[data-a]').forEach(function (x) { var m = x.closest('tr').dataset.m; x.checked = !!(p[m] && p[m].indexOf(x.dataset.a) >= 0); }); sync(); }); });
      sync();
    })();
    </script>
    <?php endif;
    layout_end('users');
    return;
}

if (in_array($action, ['add', 'edit'], true)) {
    $u = $action === 'edit' ? row("SELECT * FROM users WHERE id=? AND tenant_id=?", [$id, $tid]) : ['user_type' => 'staff', 'username' => '', 'full_name' => '', 'description' => '', 'active' => 1];
    if (!$u) redirect('users');
    if (is_post()) {
        check_csrf();
        $data = ['user_type' => post('user_type') === 'admin' ? 'admin' : 'staff', 'username' => post('username'), 'full_name' => post('full_name'), 'description' => post('description'), 'active' => post('active') ? 1 : 0];
        $roleId = $data['user_type'] === 'staff' && (int)post('role_id') && val("SELECT COUNT(*) FROM roles WHERE id=?", [(int)post('role_id')]) ? (int)post('role_id') : null;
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
                q("INSERT INTO users (user_type, username, full_name, description, active, password_hash, tenant_id, role_id) VALUES (?,?,?,?,?,?,?,?)", [...array_values($data), password_hash($pw, PASSWORD_DEFAULT), $tid, $roleId]);
                flash('success', 'User created.');
            } else {
                q("UPDATE users SET user_type=?, username=?, full_name=?, description=?, active=? WHERE id=? AND tenant_id=?", [...array_values($data), $id, $tid]);
                q("UPDATE users SET role_id=? WHERE id=? AND tenant_id=?", [$roleId, $id, $tid]);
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
          <select name="user_type" id="utype"><option value="staff" <?= $u['user_type'] === 'staff' ? 'selected' : '' ?>>Staff</option><option value="admin" <?= $u['user_type'] === 'admin' ? 'selected' : '' ?>>Admin</option></select>
          <div class="hint">Admins can do everything. Staff rights come from their role.</div>
        </div>
        <div class="field" data-show-when="utype:staff"><label>Role <a class="opt" href="<?= e(url('users/roles')) ?>">manage roles</a></label>
          <select name="role_id"><option value="">Classic staff (all work pages, no delete / profit)</option><?= options(rows("SELECT id, name FROM roles ORDER BY name"), $u['role_id'] ?? '', 'id', 'name') ?></select></div>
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

$list = rows("SELECT u.*, r.name rname FROM users u LEFT JOIN roles r ON r.id=u.role_id WHERE u.tenant_id=? ORDER BY u.user_type, u.username", [$tid]);
layout_start('Users', 'users');
?>
<div class="card">
  <div class="card-h"><h2>Users (<?= count($list) ?>)</h2><div class="btns"><a class="btn sm" href="<?= e(url('users/roles')) ?>"><?= icon('shield', 16) ?> Roles &amp; permissions</a><a class="btn primary sm" href="<?= e(url('users/add')) ?>"><?= icon('plus', 16) ?> Add user</a></div></div>
  <table class="tbl cards">
    <thead><tr><th>User</th><th>Type</th><th>Description</th><th>Status</th><th>Last login</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $u): ?>
      <tr>
        <td class="t-main"><b><?= e($u['username']) ?></b><small><?= e($u['full_name']) ?></small></td>
        <td data-l="Type"><span class="badge <?= $u['user_type'] === 'admin' ? 'blue' : 'grey' ?>"><?= ucfirst($u['user_type']) ?></span><?= $u['user_type'] === 'staff' ? '<br><small>' . e($u['rname'] ?: 'Classic staff') . '</small>' : '' ?></td>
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
