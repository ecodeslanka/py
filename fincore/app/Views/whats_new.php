<div class="fc-page-head"><h1><i class="bi bi-stars"></i> <?= e(t('menu.whats_new')) ?></h1><span class="fc-sub">FINCORE version <?= e($current) ?> · release notes and system updates</span></div>
<?php foreach ($rows as $i => $r): ?>
<div class="card mb-3 <?= $i === 0 ? 'border-primary' : '' ?>"><div class="card-body">
 <div class="d-flex justify-content-between flex-wrap gap-2"><h5 class="mb-1"><?= e($r['title']) ?></h5><span><span class="badge text-bg-primary">v<?= e($r['version']) ?></span> <span class="small text-muted"><?= e(fmt_date($r['applied_at'])) ?></span></span></div>
 <?php $lines = array_filter(array_map('trim', preg_split('/\R/', (string)$r['notes']))); $bullets = $lines && count(array_filter($lines, fn($l) => str_starts_with($l, '-') || str_starts_with($l, '*'))) === count($lines); ?>
 <?php if ($bullets): ?><ul class="mb-0 mt-2"><?php foreach ($lines as $l): ?><li><?= e(ltrim($l, '-* ')) ?></li><?php endforeach; ?></ul>
 <?php else: ?><div class="mt-2" style="white-space:pre-line"><?= e($r['notes']) ?></div><?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="text-muted">No release notes yet.</p><?php endif; ?>
