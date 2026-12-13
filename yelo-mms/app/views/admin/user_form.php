<?php
$e = $_SESSION['_errors'] ?? []; unset($_SESSION['_errors']);
$has = !empty($_SESSION['_old']);
$v = fn($k) => $has ? old($k, '') : ($u[$k] ?? '');
$chk = fn($k) => $has ? isset($_SESSION['_old'][$k]) : (int)($u[$k] ?? 0) === 1;
$roles = Auth::isSuperAdmin() ? lookup('roles') : DB::all('SELECT id, name FROM roles WHERE is_system=0 ORDER BY id');
partial('page_head', ['title' => $title, 'crumbs' => ['Users' => url('users'), $u['id'] ? 'Edit' : 'Add' => null]]);
$fld = function ($k, $label, $type = 'text', $req = false, $help = '') use ($e, $v) {
    echo '<div class="field"><label class="' . ($req ? 'req' : '') . '">' . e($label) . '</label><input class="input' . (isset($e[$k]) ? ' is-invalid' : '') . '" type="' . $type . '" name="' . $k . '" value="' . ($type === 'password' ? '' : e($v($k))) . '"' . ($type === 'password' ? ' autocomplete="new-password"' : '') . '>' . (isset($e[$k]) ? '<div class="err">' . e($e[$k]) . '</div>' : ($help ? '<div class="help">' . e($help) . '</div>' : '')) . '</div>';
};
?>
<form method="post" action="<?= e(url('users/save')) ?>" class="card" novalidate>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
  <div class="card-body"><div class="form-grid">
    <?php $fld('name', 'Full name', 'text', true); $fld('username', 'Username', 'text', true, 'Letters, numbers, dot, dash'); $fld('email', 'Email', 'email'); $fld('mobile', 'Mobile'); ?>
    <div class="field"><label class="req">Role</label><select class="input<?= isset($e['role_id']) ? ' is-invalid' : '' ?>" name="role_id"><?= select_options($roles, $v('role_id')) ?></select><?= isset($e['role_id']) ? '<div class="err">' . e($e['role_id']) . '</div>' : '' ?></div>
    <div class="field"><label>Branch</label><select class="input" name="branch_id"><?= select_options(lookup('branches'), $v('branch_id')) ?></select></div>
    <div class="field"><label>Linked employee</label><select class="input" name="employee_id" data-search><?= select_options(lookup('employees'), $v('employee_id')) ?></select></div>
    <div class="field"><label>Note</label><input class="input" name="description" value="<?= e($v('description')) ?>"></div>
    <div class="section-title"><?= $u['id'] ? 'Change password (leave blank to keep the current one)' : 'Password' ?></div>
    <?php $fld('password', 'Password', 'password', !$u['id'], 'At least 8 characters, a letter and a number'); $fld('password_confirmation', 'Confirm password', 'password', !$u['id']); ?>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="is_active" value="1" <?= $chk('is_active') ? 'checked' : '' ?>> Active</label><?= isset($e['is_active']) ? '<div class="err">' . e($e['is_active']) . '</div>' : '' ?></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="must_change_password" value="1" <?= $chk('must_change_password') ? 'checked' : '' ?>> Must change password at next sign-in</label></div>
  </div></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save user</button><a class="btn btn-ghost" href="<?= e(url('users')) ?>">Cancel</a></div>
</form>
<?php clear_old(); ?>
