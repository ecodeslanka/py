<?php use App\Services\DemoService; ?>
<div class="fc-page-head"><h1>Demo data</h1><span class="fc-sub">Sample companies for training, testing and showing FINCORE to customers. Every demo user's password is <code><?= e(DemoService::PASSWORD) ?></code>.</span>
 <div class="ms-auto d-flex gap-2">
  <form method="post" data-once><?= csrf_field() ?><input type="hidden" name="do" value="create"><input type="hidden" name="code" value="ALL"><button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Create missing</button></form>
  <form method="post" data-once data-confirm="Delete and re-create ALL demo companies? Changes made in them will be lost."><?= csrf_field() ?><input type="hidden" name="do" value="reset"><input type="hidden" name="code" value="ALL"><button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Refresh all</button></form>
 </div>
</div>
<div class="alert alert-info small">Refresh deletes a demo company and builds it again with dates relative to today, so its loans, arrears and collection sheets always look current. Only the three demo companies below can be changed here; real companies are never touched. Demo companies send no SMS until you enter real eSMS details for them (Tenants → company → SMS account).</div>
<div class="row g-3">
<?php foreach ($status as $code => $s): $p = $s['profile']; ?>
 <div class="col-lg-4"><div class="card h-100">
  <div class="card-header d-flex align-items-center"><span><strong><?= e($p['name']) ?></strong> <span class="badge text-bg-light"><?= e($code) ?></span></span>
   <?= $s['tenant_id'] ? '<span class="badge text-bg-success ms-auto">Created</span>' : '<span class="badge text-bg-secondary ms-auto">Not created</span>' ?></div>
  <div class="card-body small">
   <p class="text-muted mb-2"><?= e($p['about']) ?></p>
   <?php if ($s['tenant_id']): ?>
    <div class="d-flex gap-3 mb-2"><div><div class="fs-5 fw-semibold"><?= (int)$s['customers'] ?></div>customers</div><div><div class="fs-5 fw-semibold"><?= (int)$s['centers'] ?></div>centers</div><div><div class="fs-5 fw-semibold"><?= (int)$s['loans'] ?></div>loans</div></div>
    <div class="text-muted mb-2">Built <?= e((string)$s['created']) ?> · <a href="<?= e(url('admin/tenant', ['id' => $s['tenant_id']])) ?>">open company</a></div>
   <?php endif; ?>
   <div class="mb-1">Branches: <?= e(implode(', ', array_column($p['branches'], 1))) ?></div>
   <div class="mb-1">Logins:</div>
   <div class="d-flex flex-wrap gap-1 mb-2"><code><?= e($p['prefix']) ?>.admin</code>
    <?php foreach ($p['staff'] as [$k, $name, $role]): ?><code title="<?= e($name . ' · ' . str_replace('_', ' ', $role)) ?>"><?= e($p['prefix'] . '.' . $k) ?></code><?php endforeach; ?></div>
  </div>
  <div class="card-footer d-flex gap-2">
   <?php if ($s['tenant_id']): ?>
    <form method="post" data-once data-confirm="Refresh <?= e($p['name']) ?>? Its data is deleted and built again."><?= csrf_field() ?><input type="hidden" name="do" value="reset"><input type="hidden" name="code" value="<?= e($code) ?>"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Refresh</button></form>
    <form method="post" data-confirm="Remove <?= e($p['name']) ?> and all its data?"><?= csrf_field() ?><input type="hidden" name="do" value="remove"><input type="hidden" name="code" value="<?= e($code) ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Remove</button></form>
   <?php else: ?>
    <form method="post" data-once><?= csrf_field() ?><input type="hidden" name="do" value="create"><input type="hidden" name="code" value="<?= e($code) ?>"><button class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Create</button></form>
   <?php endif; ?>
  </div>
 </div></div>
<?php endforeach; ?>
</div>
<p class="small text-muted mt-3">Command line: <code>php database/demo.php --list</code>, <code>--reset</code>, <code>--remove</code>, <code>--company=RUHUNU</code>.</p>
