<div class="page-head"><h1>Branches</h1><span class="muted"><?= count($items) ?><?= $limit !== null ? ' / ' . $limit : '' ?></span></div>
<?php include __DIR__ . '/_tabs.php'; ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><table class="table"><?php foreach ($items as $b): ?><tr><td><strong><?= e($b['name']) ?></strong><br><span class="small muted"><?= e($b['address']) ?> <?= e($b['phone']) ?></span></td>
    <td class="right"><form method="post"><?= csrf_field() ?><input type="hidden" name="delete" value="<?= $b['id'] ?>"><button class="btn btn-sm btn-danger" data-confirm="Remove branch?"><?= icon('x') ?></button></form></td></tr><?php endforeach; ?>
    <?php if (!$items): ?><tr><td class="empty">No branches – everything runs at your main location.</td></tr><?php endif; ?></table></div>
  <form method="post" class="card"><?= csrf_field() ?><h3>Add branch</h3><label>Name<input name="name" required></label><label>Address<input name="address"></label><label>Phone<input name="phone"></label><button class="btn btn-primary">Add</button></form>
</div>
