<div class="fc-page-head"><h1><?= e(t('menu.routes')) ?></h1><span class="fc-sub">Group customers into visit routes and assign a field officer</span></div>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="table-wrap"><table class="table table-hover"><thead><tr><th>Route</th><th>Branch</th><th>Officer</th><th class="num">Customers</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a href="<?= url('collections/route', ['id' => $r['id']]) ?>"><?= e($r['name']) ?></a><div class="small text-muted"><?= e($r['description']) ?></div></td><td><?= e($r['branch']) ?></td><td><?= e($r['officer']) ?></td><td class="num"><?= (int)$r['customers'] ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header">New route</div><div class="card-body"><form method="post"><?= csrf_field() ?>
 <label class="form-label req">Name</label><input class="form-control mb-2" name="name" required>
 <label class="form-label req">Branch</label><select class="form-select mb-2" name="branch_id"><?= options($branches) ?></select>
 <label class="form-label">Officer</label><select class="form-select mb-2" name="officer_id"><?= options($officers, null, true) ?></select>
 <label class="form-label">Description</label><input class="form-control mb-2" name="description"><button class="btn btn-primary">Create route</button></form></div></div></div></div>
