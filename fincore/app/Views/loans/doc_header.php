<div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-3">
 <div><div class="fw-bold fs-5 text-navy"><?= e($tenant['name']) ?></div><div class="small text-muted"><?= e($tenant['legal_name']) ?> <?= $tenant['registration_no'] ? '· Reg. ' . e($tenant['registration_no']) : '' ?></div>
  <div class="small"><?= e($l['branch_name']) ?> · <?= e($l['branch_address'] ?: $tenant['address']) ?> · <?= e($l['branch_phone'] ?: $tenant['phone']) ?></div></div>
 <img class="doc-logo" src="<?= asset('img/logo-word-t.png') ?>" alt="FINCORE">
</div>
