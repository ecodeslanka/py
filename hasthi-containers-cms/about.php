<?php
$pageTitle = 'About Us';
include 'includes/header.php';
page_banner('about', ['About' => '']);
?>
<section class="section">
  <div class="wrap split">
    <div class="split-media reveal">
      <img src="<?= e(url(s('about.intro_image'))) ?>" alt="">
      <?php if (s('about.intro_badge_num')): ?><div class="exp-badge"><b><?= e(s('about.intro_badge_num')) ?></b><span><?= e(s('about.intro_badge_text')) ?></span></div><?php endif; ?>
    </div>
    <div class="reveal">
      <?php if (s('about.intro_eyebrow')): ?><span class="eyebrow"><?= e(s('about.intro_eyebrow')) ?></span><?php endif; ?>
      <h2><?= hl(s('about.intro_title')) ?></h2>
      <?= paras(s('about.intro_text')) ?>
    </div>
  </div>
</section>

<?php if (s('about.vision_text') || s('about.mission_text')): ?>
<section class="section alt">
  <div class="wrap grid-2">
    <div class="mv b reveal"><h3><?= e(s('about.vision_title')) ?></h3><p><?= e(s('about.vision_text')) ?></p><span class="big"><?= e(mb_substr(s('about.vision_title'), 4, 1) ?: 'V') ?></span></div>
    <div class="mv o reveal"><h3><?= e(s('about.mission_title')) ?></h3><p><?= e(s('about.mission_text')) ?></p><span class="big"><?= e(mb_substr(s('about.mission_title'), 4, 1) ?: 'M') ?></span></div>
  </div>
</section>
<?php endif; ?>

<?php $benefits = blocks('benefits'); if ($benefits): ?>
<section class="section">
  <div class="wrap">
    <?php sec_head(s('about.benefits_eyebrow'), s('about.benefits_title')); ?>
    <div class="grid-4">
      <?php foreach ($benefits as $b): ?><div class="svc reveal"><div class="ibox"><?= fa($b['icon'] ?: 'check') ?></div><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section why">
  <div class="wrap">
    <?php sec_head(s('about.why_eyebrow'), s('about.why_title')); ?>
    <div class="why-grid">
      <?php foreach (blocks('strengths') as $b): ?>
      <div class="why-item reveal"><div class="ibox"><?= fa($b['icon'] ?: 'check') ?></div><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></div>
      <?php endforeach; ?>
    </div>
    <?php if (s('home.why_quote')): ?><p class="why-quote reveal"><?= hl(s('home.why_quote'), 'q') ?></p><?php endif; ?>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
