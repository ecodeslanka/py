<?php
partial('page_head', ['title' => 'Roles & permissions', 'crumbs' => ['Administration' => null, 'Roles' => null]]);
$mods = Perm::modules();
$acts = Perm::ACTIONS;
$editable = $role && !(int)$role['is_system'] && Auth::can('roles.edit');
?>
<div class="grid" style="grid-template-columns: 260px minmax(0,1fr); align-items:start">
  <div>
    <div class="card role-list">
      <div class="card-head"><h3>Roles</h3></div>
      <?php foreach ($roles as $r): ?>
        <a class="<?= $role && $r['id'] == $role['id'] ? 'active' : '' ?>" href="<?= e(url('roles', ['id' => $r['id']])) ?>"><span><?= e($r['name']) ?><?= (int)$r['is_system'] ? ' ' . icon('lock') : '' ?></span><span class="muted small"><?= (int)$r['users'] ?> user<?= $r['users'] == 1 ? '' : 's' ?></span></a>
      <?php endforeach; ?>
    </div>
    <?php if (Auth::can('roles.create')): ?>
    <form class="card" method="post" action="<?= e(url('roles/save')) ?>"><?= csrf_field() ?>
      <div class="card-head"><h3>New role</h3></div>
      <div class="card-body">
        <div class="field mb"><label class="req">Name</label><input class="input" name="name" required maxlength="80"></div>
        <div class="field mb"><label>Copy permissions from</label><select class="input" name="copy_from"><?= select_options(DB::all('SELECT id, name FROM roles WHERE is_system=0'), null, 'id', 'name', true, '— None —') ?></select></div>
        <button class="btn btn-primary"><?= icon('plus') ?>Add role</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
  <div>
    <?php if ($role): ?>
    <?php if ($editable): ?>
    <form class="card" method="post" action="<?= e(url('roles/save')) ?>" style="display:flex;gap:8px;align-items:flex-end;padding:10px 14px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$role['id'] ?>">
      <div class="field" style="flex:1"><label>Role name</label><input class="input" name="name" value="<?= e($role['name']) ?>"></div>
      <div class="field" style="flex:2"><label>Description</label><input class="input" name="description" value="<?= e($role['description']) ?>"></div>
      <button class="btn">Rename</button>
    </form>
    <?php endif; ?>
    <form class="card" method="post" action="<?= e(url('roles/save-permissions')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$role['id'] ?>">
      <div class="card-head"><h3>Permissions · <?= e($role['name']) ?></h3>
        <?php if ((int)$role['is_system']): ?><span class="badge badge-red">Has every permission; cannot be changed</span><?php endif; ?>
        <div class="actions">
          <?php if (Auth::can('roles.delete') && !(int)$role['is_system']): ?>
            <button class="btn btn-danger btn-sm" type="submit" form="del-role"><?= icon('trash') ?>Delete role</button>
          <?php endif; ?>
        </div>
      </div>
      <div class="table-wrap scroll-y" style="max-height:70vh"><table class="tbl matrix tbl-compact">
        <thead><tr><th>Module</th><?php foreach ($acts as $a => $l): ?><th><?= e($l) ?><?php if ($editable): ?><br><input type="checkbox" title="Select column" data-check-all=".pc-<?= $a ?>"><?php endif; ?></th><?php endforeach; ?><th>All</th></tr></thead>
        <tbody>
        <?php $grp = null; foreach ($mods as $m => [$label, $group, $allowed]): if ($group !== $grp): $grp = $group; ?>
          <tr class="grp"><td colspan="<?= count($acts) + 2 ?>"><?= e($group) ?></td></tr>
        <?php endif; ?>
          <tr><td><?= e($label) ?> <span class="muted small"><?= e($m) ?></span></td>
            <?php foreach ($acts as $a => $l): ?><td><?php if (in_array($a, $allowed, true)): $p = "$m.$a"; ?>
              <input type="checkbox" name="perms[]" value="<?= e($p) ?>" class="pc-<?= $a ?> pr-<?= e($m) ?>" <?= (int)$role['is_system'] || isset($perms[$p]) ? 'checked' : '' ?> <?= $editable ? '' : 'disabled' ?> title="<?= e($p) ?>">
            <?php endif; ?></td><?php endforeach; ?>
            <td><?php if ($editable): ?><input type="checkbox" data-check-all=".pr-<?= e($m) ?>" title="Select row"><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if ($editable): ?><div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save permissions</button><span class="muted small">Changes apply on the user's next page load. Buttons a user has no permission for are not shown at all.</span></div><?php endif; ?>
    </form>
    <form id="del-role" method="post" action="<?= e(url('roles/delete')) ?>" data-confirm="Delete role <?= e($role['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$role['id'] ?>"></form>
    <?php endif; ?>
  </div>
</div>
