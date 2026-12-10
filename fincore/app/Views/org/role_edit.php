<?php use App\Core\Permissions; $groups = []; foreach (Permissions::ALL as $k => [$mod, $desc]) { $groups[$mod][$k] = $desc; } $locked = $r && $r['slug'] === 'company_admin'; ?>
<div class="fc-page-head"><h1><?= $r ? 'Role: ' . e($r['name']) : 'New role' ?></h1><?php if ($locked): ?><span class="fc-sub">The Company Admin role always has every permission and cannot be edited.</span><?php endif; ?></div>
<form method="post"><?= csrf_field() ?><div class="card mb-3"><div class="card-body row g-2">
 <div class="col-md-5"><label class="form-label req">Role name</label><input class="form-control" name="name" required value="<?= e($r['name'] ?? '') ?>" <?= $locked ? 'disabled' : '' ?>></div>
 <div class="col-md-3"><label class="form-label">Approval limit (0 = none)</label><input class="form-control" name="approval_limit" value="<?= e($r['approval_limit'] ?? '0') ?>" <?= $locked ? 'disabled' : '' ?>><div class="form-text">Maximum loan amount this role can approve.</div></div>
 <div class="col-md-4 d-flex align-items-center"><div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="all_branches" value="1" id="ab" <?= !empty($r['all_branches']) ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>><label class="form-check-label" for="ab">Access all branches</label></div></div>
</div></div>
<div class="row g-3"><?php foreach ($groups as $mod => $items): ?><div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-header text-capitalize"><?= e($mod) ?></div><div class="card-body">
<?php foreach ($items as $k => $desc): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="perms[]" value="<?= e($k) ?>" id="p_<?= e($k) ?>" <?= $locked || in_array($k, $have, true) ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>><label class="form-check-label small" for="p_<?= e($k) ?>"><?= e($desc) ?></label></div><?php endforeach; ?>
</div></div></div><?php endforeach; ?></div>
<?php if (!$locked): ?><button class="btn btn-primary mt-3">Save role</button><?php endif; ?> <a class="btn btn-light mt-3" href="<?= url('roles') ?>">Back</a></form>
