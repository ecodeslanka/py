<div class="page-head"><h1><?= e(term('services', 'Services')) ?></h1>
  <div class="flex"><span class="small muted"><?= $usage ?><?= $limit !== null ? ' / ' . $limit : '' ?> used</span><?php if (can('services.create')): ?><a class="btn btn-primary" href="<?= url('/app/services/new') ?>">+ Add <?= e(strtolower(term('service', 'service'))) ?></a><?php endif; ?></div></div>
<div class="grid" style="grid-template-columns:3fr 1fr;align-items:start">
  <div class="card"><div class="table-wrap"><table class="table">
    <tr><th>Name</th><th>Category</th><th>Duration</th><th>Price</th><th>Deposit</th><th>Mode</th><th>Staff</th><th></th></tr>
    <?php foreach ($services as $s): ?><tr class="<?= $s['is_active'] ? '' : 'muted' ?>">
      <td><strong><?= e($s['name']) ?></strong><?= $s['kind'] === 'package' ? ' <span class="tag">package</span>' : '' ?><?= !$s['is_active'] ? ' <span class="badge">inactive</span>' : '' ?><?= !$s['is_public'] ? ' <span class="tag">hidden</span>' : '' ?></td>
      <td class="small"><?= e($s['category']) ?></td><td class="nowrap"><?= (int) $s['duration_min'] ?> min<?= $s['buffer_after'] ? '<br><span class="small muted">+' . (int) $s['buffer_after'] . ' buffer</span>' : '' ?></td>
      <td class="nowrap"><?= e(PricingService::display($s)) ?></td>
      <td class="small"><?= $s['deposit_type'] === 'none' ? '–' : ($s['deposit_type'] === 'percent' ? (float) $s['deposit_value'] . '%' : money($s['deposit_value'])) ?></td>
      <td class="small"><?= e($s['booking_mode']) ?></td><td class="small"><?= $s['staff_count'] ?: 'All' ?></td>
      <td class="right nowrap"><?php if (can('services.edit')): ?><a class="btn btn-sm" href="<?= url('/app/services/' . $s['id'] . '/edit') ?>">Edit</a><?php endif; ?>
        <?php if (can('services.delete')): ?><form method="post" action="<?= url('/app/services/' . $s['id'] . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Remove this service?"><?= icon('x') ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$services): ?><tr><td colspan="8" class="empty">No services yet.</td></tr><?php endif; ?>
  </table></div></div>
  <div class="card"><h3>Categories</h3>
    <ul class="list-plain"><?php foreach ($categories as $c): ?><li class="flex between"><span><?= e($c['name']) ?> <span class="small muted">(<?= (int) $c['n'] ?>)</span></span>
      <?php if (can('services.delete')): ?><form method="post" action="<?= url('/app/categories/' . $c['id'] . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Delete category?"><?= icon('x') ?></button></form><?php endif; ?></li><?php endforeach; ?></ul>
    <?php if (can('services.edit')): ?><form method="post" action="<?= url('/app/categories') ?>" class="mt"><?= csrf_field() ?><label>New category<input name="name" required></label><button class="btn btn-sm">Add</button></form><?php endif; ?></div>
</div>
