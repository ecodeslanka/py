<div class="page-head">
  <div><h1>Roles &amp; Permissions</h1><div class="sub">Permissions are enforced on the server for every action, not only hidden in menus.</div></div>
  <div class="actions"><a class="btn btn-primary" href="<?= url('roles/form') ?>"><?= icon('plus') ?>New role</a></div>
</div>
<div class="card"><div class="table-wrap"><table class="table stack">
  <thead><tr><th>Role</th><th class="num">Permissions</th><th class="num">Active members</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($roles as $r): ?>
    <tr><td data-label="Role" class="strong"><?= e($r['name']) ?><?= $r['is_owner'] ? ' <span class="badge badge-orange">Full access</span>' : '' ?></td>
      <td data-label="Permissions" class="num"><?= $r['is_owner'] ? 'All' : (int)$r['perms'] ?></td>
      <td data-label="Members" class="num"><?= (int)$r['members'] ?></td>
      <td class="act"><?php if (!$r['is_owner']): ?>
        <a class="btn btn-sm btn-icon" href="<?= url('roles/form', ['id' => $r['id']]) ?>" title="Edit"><?= icon('edit') ?></a>
        <form method="post" action="<?= url('roles/delete') ?>" style="display:inline" data-confirm="Delete this role?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-icon btn-danger" title="Delete"><?= icon('trash') ?></button></form>
      <?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
