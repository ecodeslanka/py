<?php
$pageTitle = 'Services';
include 'includes/header.php';
page_banner('services', ['Services' => '']);
?>
<?php foreach (all_services() as $i => $sv): ?>
<section class="section <?= $i % 2 ? 'alt' : '' ?>" id="service-<?= (int)$sv['id'] ?>">
  <div class="wrap split <?= $i % 2 ? 'rev' : '' ?>">
    <div class="split-media reveal"><?php if ($sv['image']): ?><img src="<?= e(url($sv['image'])) ?>" alt="<?= e($sv['title']) ?>" loading="lazy"><?php endif; ?></div>
    <div class="reveal">
      <span class="eyebrow">Service <?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
      <h2><?= e($sv['title']) ?></h2>
      <?php if ($sv['summary']): ?><p><?= e($sv['summary']) ?></p><?php endif; ?>
      <?= paras($sv['body']) ?>
      <ul class="ticks" style="margin:1.2rem 0 2rem">
        <?php foreach (lines($sv['items']) as $it): ?><li><?= fa('check') ?><?= e($it) ?></li><?php endforeach; ?>
      </ul>
      <?php if (s('services.btn')): ?><a href="quote.php" class="btn btn-orange"><?= e(s('services.btn')) ?> <?= fa('arrow') ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php $apps = blocks('applications'); if ($apps): ?>
<section class="section">
  <div class="wrap">
    <?php sec_head(s('services.apps_eyebrow'), s('services.apps_title')); ?>
    <div class="grid-3">
      <?php foreach ($apps as $a): ?>
        <div class="info-card reveal"><div class="ibox"><?= fa($a['icon'] ?: 'convert') ?></div><div><h4><?= e($a['title']) ?></h4><p><?= e($a['text']) ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
