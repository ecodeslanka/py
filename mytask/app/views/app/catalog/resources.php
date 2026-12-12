<div class="page-head"><h1>Resources & equipment</h1></div>
<p class="muted">Chairs, rooms, treatment beds, studios, camera kits or lighting. Link a resource to a service and the booking engine checks it is free (up to its capacity).</p>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><table class="table"><tr><th>Name</th><th>Type</th><th>Capacity</th><th>Services</th><th></th></tr>
    <?php foreach ($items as $r): ?><tr><td><?= e($r['name']) ?><?= $r['is_active'] ? '' : ' <span class="badge">inactive</span>' ?></td><td><?= e($r['type']) ?></td><td><?= (int) $r['capacity'] ?></td><td><?= (int) $r['svc'] ?></td>
      <td class="right"><?php if (can('resources.edit')): ?><form method="post" action="<?= url('/app/resources/' . $r['id'] . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Delete?"><?= icon('x') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="5" class="empty">No resources.</td></tr><?php endif; ?></table></div>
  <?php if (can('resources.edit')): ?><form method="post" class="card"><?= csrf_field() ?><h3>Add resource</h3>
    <label>Name<input name="name" required></label><label>Type<input name="type" placeholder="Chair, room, camera kit…"></label><label>Capacity<input type="number" name="capacity" value="1" min="1"></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" checked> Active</label><button class="btn btn-primary">Add</button></form><?php endif; ?>
</div>
