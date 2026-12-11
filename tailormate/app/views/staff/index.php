<div class="page-head">
  <div><h1>Staff</h1><div class="sub">Logins, roles, designations and branch access. Work assignment (tailor/cutter) is separate from login permission.</div></div>
  <div class="actions"><?php if (can('users.add')): ?><a class="btn btn-primary" href="<?= url('staff/form') ?>"><?= icon('plus') ?>Add staff</a><?php endif; ?></div>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Name</th><th>Designation</th><th>Login</th><th>Role</th><th>Branches</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['status'] !== 'active' ? 'is-cancelled' : '' ?>">
          <td data-label="Name"><span class="strong"><?= e($r['name']) ?></span><?= $r['is_owner'] ? ' <span class="badge badge-orange">Owner</span>' : '' ?><span class="sub"><?= e($r['mobile'] ?? '') ?></span></td>
          <td data-label="Designation"><?= e($r['designation_name'] ?? '-') ?></td>
          <td data-label="Login"><?= $r['can_login'] ? e($r['email']) : '<span class="muted">No login</span>' ?></td>
          <td data-label="Role"><?= e($r['can_login'] ? ($r['role_name'] ?? '-') : '-') ?></td>
          <td data-label="Branches" class="small"><?= $r['is_owner'] || $r['all_branches'] ? 'All branches' : e($r['branch_names'] ?: '-') ?></td>
          <td data-label="Last sign-in" class="nowrap small"><?= $r['can_login'] ? dmy($r['last_login_at'], true) : '-' ?></td>
          <td data-label="Status"><?= status_badge($r['status']) ?></td>
          <td class="act">
            <?php if (can('users.edit')): ?><a class="btn btn-sm btn-icon" href="<?= url('staff/form', ['id' => $r['id']]) ?>" title="Edit"><?= icon('edit') ?></a><?php endif; ?>
            <?php if (can('users.delete') && !$r['is_owner']): ?><form method="post" action="<?= url('staff/toggle') ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm"><?= $r['status'] === 'active' ? 'Disable' : 'Enable' ?></button></form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
