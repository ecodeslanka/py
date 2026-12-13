<?php
$actions = Auth::can('users.create') ? '<a class="btn btn-primary" href="' . e(url('users/create')) . '">' . icon('plus') . 'Add user</a>' : '';
partial('page_head', ['title' => 'Users', 'crumbs' => ['Administration' => null, 'Users' => null], 'actions' => $actions]);
?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="users">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Name, username or email"></div></div>
    <div class="field"><label>Role</label><select class="input" name="f_role" data-autosubmit><?= select_options(lookup('roles'), input('f_role'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th class="hide-md">Branch</th><th class="hide-md">Email / mobile</th><th>Last sign-in</th><th>Status</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 8]); ?>
    <?php foreach ($page['rows'] as $u): $locked = $u['locked_until'] && strtotime($u['locked_until']) > time(); ?>
      <tr>
        <td><b><?= e($u['name']) ?></b><?= $u['id'] == Auth::id() ? ' <span class="badge badge-blue">you</span>' : '' ?></td>
        <td><?= e($u['username']) ?></td>
        <td><?= (int)$u['is_system'] ? '<span class="badge badge-red">' . e($u['role_name']) . '</span>' : e($u['role_name']) ?></td>
        <td class="hide-md"><?= e($u['branch']) ?></td>
        <td class="hide-md"><?= e(trim(($u['email'] ?? '') . ' ' . ($u['mobile'] ?? ''))) ?></td>
        <td class="nowrap"><?= $u['last_login_at'] ? e(fdate($u['last_login_at'], 'd M Y H:i')) . ' <span class="muted small">' . e($u['last_login_ip']) . '</span>' : '<span class="muted">never</span>' ?></td>
        <td><?= $locked ? '<span class="badge badge-amber">Locked</span>' : status_badge((int)$u['is_active'] ? 'active' : 'inactive') ?><?= (int)$u['must_change_password'] ? ' <span class="badge badge-gray" title="Must change password at next sign-in">pw</span>' : '' ?></td>
        <td><div class="row-actions">
          <?php $canTouch = !(int)$u['is_system'] || Auth::isSuperAdmin(); ?>
          <?php if (Auth::can('users.edit') && $canTouch): ?>
            <a class="icon-btn" title="Edit" href="<?= e(url('users/edit', ['id' => $u['id']])) ?>"><?= icon('edit') ?></a>
            <form method="post" action="<?= e(url('users/reset-password')) ?>" data-confirm="Reset password for <?= e($u['username']) ?>?" data-confirm-text="A temporary password will be shown once. The user must change it at next sign-in." data-tone="info"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="icon-btn" title="Reset password"><?= icon('lock') ?></button></form>
            <?php if ($u['id'] != Auth::id()): ?>
            <form method="post" action="<?= e(url('users/toggle')) ?>" data-confirm="<?= (int)$u['is_active'] ? 'Deactivate' : 'Activate' ?> <?= e($u['username']) ?>?" data-tone="info"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="icon-btn" title="<?= (int)$u['is_active'] ? 'Deactivate' : 'Activate' ?>"><?= icon((int)$u['is_active'] ? 'x' : 'check') ?></button></form>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (Auth::can('users.delete') && !(int)$u['is_system'] && $u['id'] != Auth::id()): ?>
            <form method="post" action="<?= e(url('users/delete')) ?>" data-confirm="Delete user <?= e($u['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="icon-btn danger" title="Delete"><?= icon('trash') ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
