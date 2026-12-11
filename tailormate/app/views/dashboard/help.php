<div class="page-head"><div><h1>Training Videos</h1><div class="sub">Short guides to get your team productive with TailorMate.</div></div></div>
<?php if (!$videos): ?>
  <div class="card"><div class="empty-state"><?= icon('video') ?><div>No training videos have been published yet.</div></div></div>
<?php else: ?>
<div class="grid g3">
  <?php foreach ($videos as $v): ?>
    <div class="card" style="margin:0">
      <?php if ($v['embed']): ?>
        <div style="aspect-ratio:16/9;background:#000;border-radius:8px 8px 0 0;overflow:hidden"><iframe src="<?= e($v['embed']) ?>" style="width:100%;height:100%;border:0" allowfullscreen loading="lazy" title="<?= e($v['title']) ?>"></iframe></div>
      <?php endif; ?>
      <div class="card-body">
        <h3><?= e($v['title']) ?></h3>
        <p class="muted small" style="margin-top:4px"><?= e($v['description']) ?></p>
        <?php if (!$v['embed']): ?><a class="btn btn-sm" href="<?= e($v['video_url']) ?>" target="_blank" rel="noopener"><?= icon('video') ?>Open video</a><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
