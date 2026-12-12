<div class="page-head"><h1><?= icon('package') ?> Packages</h1>
  <?php if (can('services.create')): ?><a class="btn btn-primary" href="<?= url('/app/packages/new') ?>"><?= icon('plus') ?> New package</a><?php endif; ?></div>
<p class="muted">Bundle coverage hours, deliverables and optional add-ons. Assign a package to a client, then change it or add extras on the bill at any time.</p>
<?php if (!$packages): ?><div class="card empty"><?= icon('package', 'i-xl') ?><p>No packages yet.</p><?php if (can('services.create')): ?><a class="btn btn-primary" href="<?= url('/app/packages/new') ?>">Create your first package</a><?php endif; ?></div>
<?php else: ?>
<div class="pkg-grid">
<?php foreach ($packages as $p): $add = PackageService::addons($p['addons']); $del = PackageService::lines($p['deliverables']); ?>
  <div class="pkg-card">
    <div class="flex between"><strong><?= e($p['name']) ?></strong>
      <span><?php if (!$p['is_active']): ?><span class="badge">inactive</span><?php elseif (!$p['is_public']): ?><span class="badge badge-draft">hidden</span><?php else: ?><span class="badge badge-active">public</span><?php endif; ?></span></div>
    <div class="price"><?= $p['price_type'] === 'quote' ? 'On quote' : ($p['price_type'] === 'starting_from' ? 'From ' : '') . money((float) $p['price'] - (float) $p['discount']) ?>
      <?php if ((float) $p['discount'] > 0): ?><small class="muted" style="text-decoration:line-through"><?= money($p['price']) ?></small><?php endif; ?></div>
    <div class="small muted"><?= icon('clock') ?> <?= $p['coverage_hours'] !== null ? e((float) $p['coverage_hours']) . ' h coverage' : (int) $p['duration_min'] . ' min' ?>
      <?= $p['locations_count'] ? ' · ' . icon('map-pin') . ' ' . (int) $p['locations_count'] . ' location(s)' : '' ?>
      <?= $p['deposit_type'] !== 'none' ? ' · Deposit ' . ($p['deposit_type'] === 'percent' ? e((float) $p['deposit_value']) . '%' : money($p['deposit_value'])) : '' ?></div>
    <?php if ($del): ?><ul><?php foreach (array_slice($del, 0, 5) as $d): ?><li><?= e($d) ?></li><?php endforeach; ?><?= count($del) > 5 ? '<li class="muted">+' . (count($del) - 5) . ' more</li>' : '' ?></ul><?php endif; ?>
    <?php if ($add): ?><div class="small mt"><strong>Add-ons:</strong> <?php foreach ($add as $a): ?><span class="tag"><?= e($a['name']) ?> <?= $a['price'] > 0 ? '· ' . money($a['price']) : '' ?></span><?php endforeach; ?></div><?php endif; ?>
    <div class="small muted"><?= (int) $p['used'] ?> booking(s)</div>
    <div class="flex" style="margin-top:auto;padding-top:.5rem">
      <?php if (can('bookings.create')): ?><a class="btn btn-sm btn-accent" href="<?= url('/app/packages/' . $p['id'] . '/assign') ?>"><?= icon('user-plus') ?> Assign</a><?php endif; ?>
      <?php if (can('quotations.create') && module_on('quotations')): ?><a class="btn btn-sm" href="<?= url('/app/packages/' . $p['id'] . '/assign?to=quotation') ?>"><?= icon('file-text') ?> Quote</a><?php endif; ?>
      <?php if (can('services.edit')): ?><a class="btn btn-sm btn-icon" href="<?= url('/app/packages/' . $p['id'] . '/edit') ?>" title="Edit"><?= icon('edit') ?></a><?php endif; ?>
      <?php if (can('services.create')): ?><form method="post" class="inline" action="<?= url('/app/packages/' . $p['id'] . '/duplicate') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-icon" title="Duplicate"><?= icon('copy') ?></button></form><?php endif; ?>
      <?php if (can('services.delete')): ?><form method="post" class="inline" action="<?= url('/app/services/' . $p['id'] . '/delete') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-icon btn-danger" title="Delete" data-confirm="Delete this package? Existing bookings keep their lines."><?= icon('trash') ?></button></form><?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
