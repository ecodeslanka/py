<?php use App\Controllers\CenterController; $today = (int)date('N'); ?>
<div class="fc-page-head"><h1><?= e(t('menu.center_collect')) ?></h1><span class="fc-sub">Pick a center to load every member's installment</span></div>
<div class="card mb-3"><div class="card-body"><input class="form-control form-control-lg" id="ctrFilter" placeholder="Type center name, code or village…" autofocus></div></div>
<div class="row g-2" id="ctrList">
<?php foreach ($list as $r): ?>
 <div class="col-sm-6 col-lg-4 ctr-item" data-s="<?= e(mb_strtolower($r['code'] . ' ' . $r['name'] . ' ' . $r['village'])) ?>">
  <a class="card h-100 text-decoration-none <?= (int)$r['meeting_day'] === $today ? 'border-success' : '' ?>" href="<?= url('centers/collect', ['id' => $r['id']]) ?>"><div class="card-body py-2">
   <div class="fw-semibold"><?= e($r['name']) ?> <?php if ((int)$r['meeting_day'] === $today): ?><span class="badge bg-success">Meets today</span><?php endif; ?></div>
   <div class="small text-muted"><?= e($r['code']) ?> · <?= e($r['village']) ?> · <?= e(CenterController::DAYS[(int)$r['meeting_day']] ?? '') ?> <?= e(substr((string)$r['meeting_time'], 0, 5)) ?> · <?= e($r['officer_name']) ?></div>
  </div></a>
 </div>
<?php endforeach; ?>
<?php if (!$list): ?><p class="text-muted">No active centers. <?php if (can('centers.manage')): ?><a href="<?= url('centers/edit') ?>">Create a center</a><?php endif; ?></p><?php endif; ?>
</div>
<?php push_script(<<<'JS'
<script>
document.getElementById('ctrFilter').addEventListener('input', e => {
  const q = e.target.value.trim().toLowerCase();
  document.querySelectorAll('.ctr-item').forEach(el => el.classList.toggle('d-none', q && !el.dataset.s.includes(q)));
});
</script>
JS); ?>
