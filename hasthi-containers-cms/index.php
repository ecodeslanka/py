<?php
$pageTitle = '';
include 'includes/header.php';
require_once 'includes/container-art.php';
$products = all_products();
?>

<!-- HERO -->
<?php $slides = blocks('slides'); if (s('home.hero_style') !== 'classic' && $slides): $words = lines(s('home.hero_words')); ?>
<section class="hx" data-interval="<?= max(3, (int)s('home.slide_seconds', '6')) * 1000 ?>">
  <div class="hx-slides">
    <?php foreach ($slides as $i => $sl): ?>
      <div class="hx-slide<?= $i === 0 ? ' on' : '' ?>"><img src="<?= e(url($sl['image'])) ?>" alt="<?= e($sl['title']) ?>"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>></div>
    <?php endforeach; ?>
  </div>
  <div class="hx-shade"></div>
  <div class="hx-grid" aria-hidden="true"></div>
  <div class="wrap hx-in">
    <div class="hx-copy">
      <?php if (s('home.hero_eyebrow')): ?><span class="hx-eyebrow"><i class="dot"></i><?= e(s('home.hero_eyebrow')) ?></span><?php endif; ?>
      <h1 class="hx-title"><?= anim_title(s('home.hero_title')) ?></h1>
      <?php if ($words): ?>
      <p class="hx-rot"><?= e(s('home.hero_words_label')) ?>
        <span class="rot"><?php foreach ($words as $i => $w): ?><span class="<?= $i === 0 ? 'on' : '' ?>"><?= e($w) ?></span><?php endforeach; ?></span>
      </p>
      <?php endif; ?>
      <p class="hx-lead"><?= e(s('home.hero_text')) ?></p>
      <div class="hero-btns hx-btns">
        <?php if (s('home.hero_btn1')): ?><a href="<?= e(link_url(s('home.hero_btn1_link'))) ?>" class="btn btn-orange btn-shine"><?= e(s('home.hero_btn1')) ?> <?= fa('arrow') ?></a><?php endif; ?>
        <?php if (s('home.hero_btn2')): ?><a href="<?= e(link_url(s('home.hero_btn2_link'))) ?>" class="btn btn-glass"><?= e(s('home.hero_btn2')) ?></a><?php endif; ?>
      </div>
      <div class="hx-pills">
        <?php foreach (lines(s('home.hero_pills')) as $pill): ?><span><?= fa('fa-regular fa-circle-check') ?> <?= e($pill) ?></span><?php endforeach; ?>
      </div>
    </div>
    <?php if (on('home.show_line_art')): ?>
    <div class="hx-art">
      <div class="hx-art-card">
        <div class="hx-art-head"><span><i></i><i></i><i></i></span><b>Building your container…</b></div>
        <?= container_art('auto', 'hero-art') ?>
        <?php if (s('home.badge1_num')): ?><div class="hx-badge b1"><span class="dot o"><?= fa('tools') ?></span><div><b><?= e(s('home.badge1_num')) ?></b><small><?= e(s('home.badge1_text')) ?></small></div></div><?php endif; ?>
        <?php if (s('home.badge2_num')): ?><div class="hx-badge b2"><span class="dot b"><?= fa('truck') ?></span><div><b><?= e(s('home.badge2_num')) ?></b><small><?= e(s('home.badge2_text')) ?></small></div></div><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <div class="wrap hx-foot">
    <div class="hx-cap"><?php foreach ($slides as $i => $sl): ?><div class="<?= $i === 0 ? 'on' : '' ?>"><b><?= e($sl['title']) ?></b><?php if ($sl['text']): ?><small><?= e($sl['text']) ?></small><?php endif; ?></div><?php endforeach; ?></div>
    <?php if (count($slides) > 1): ?>
    <div class="hx-nav">
      <button class="hx-prev" aria-label="Previous slide"><i class="fa-solid fa-arrow-left"></i></button>
      <div class="hx-dots"><?php foreach ($slides as $i => $sl): ?><button class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Slide <?= $i + 1 ?>"><span></span></button><?php endforeach; ?></div>
      <button class="hx-next" aria-label="Next slide"><i class="fa-solid fa-arrow-right"></i></button>
    </div>
    <?php endif; ?>
  </div>
  <a href="#after-hero" class="scroll-cue" aria-label="Scroll down"><span></span></a>
</section>
<?php if (on('home.show_marquee') && ($mq = lines(s('home.marquee')))): ?>
<div class="marquee" aria-hidden="true"><div class="mq-track">
  <?php for ($r = 0; $r < 2; $r++): foreach ($mq as $m): ?><span><?= e($m) ?></span><i class="fa-solid fa-cube"></i><?php endforeach; endfor; ?>
</div></div>
<?php endif; ?>
<div id="after-hero"></div>
<?php else: ?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="reveal">
      <?php if (s('home.hero_eyebrow')): ?><span class="eyebrow"><?= e(s('home.hero_eyebrow')) ?></span><?php endif; ?>
      <h1><?= hl(s('home.hero_title')) ?></h1>
      <p class="lead"><?= e(s('home.hero_text')) ?></p>
      <div class="hero-btns">
        <?php if (s('home.hero_btn1')): ?><a href="<?= e(link_url(s('home.hero_btn1_link'))) ?>" class="btn btn-orange"><?= e(s('home.hero_btn1')) ?> <?= fa('arrow') ?></a><?php endif; ?>
        <?php if (s('home.hero_btn2')): ?><a href="<?= e(link_url(s('home.hero_btn2_link'))) ?>" class="btn btn-outline"><?= e(s('home.hero_btn2')) ?></a><?php endif; ?>
      </div>
      <div class="hero-pills">
        <?php foreach (lines(s('home.hero_pills')) as $pill): ?><span><?= fa('fa-regular fa-circle-check') ?> <?= e($pill) ?></span><?php endforeach; ?>
      </div>
    </div>
    <div class="hero-visual reveal">
      <?php if (s('home.hero_image')): ?><img class="main" src="<?= e(url(s('home.hero_image'))) ?>" alt="<?= e(s('site_name')) ?>"><?php endif; ?>
      <?php if (s('home.hero_thumb')): ?><img class="thumb" src="<?= e(url(s('home.hero_thumb'))) ?>" alt=""><?php endif; ?>
      <?php if (s('home.badge1_num')): ?><div class="float f1"><span class="dot o"><?= fa('tools') ?></span><div><b><?= e(s('home.badge1_num')) ?></b><small><?= e(s('home.badge1_text')) ?></small></div></div><?php endif; ?>
      <?php if (s('home.badge2_num')): ?><div class="float f2"><span class="dot b"><?= fa('truck') ?></span><div><b><?= e(s('home.badge2_num')) ?></b><small><?= e(s('home.badge2_text')) ?></small></div></div><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $stats = blocks('stats'); if (on('home.show_stats') && $stats): ?>
<section class="stats">
  <div class="wrap">
    <div class="stats-grid reveal" style="--cols:<?= min(4, count($stats)) ?>">
      <?php foreach ($stats as $st): $num = preg_replace('/[^\d]/', '', $st['value']); ?>
      <div class="stat"><b <?= $num !== '' && $num === $st['value'] ? 'data-count="' . e($num) . '" data-suffix="' . e($st['suffix']) . '"' : '' ?>><?= e($st['value'] . $st['suffix']) ?></b><span><?= e($st['title']) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (on('home.show_about')): ?>
<section class="section">
  <div class="wrap split">
    <div class="split-media reveal">
      <img src="<?= e(url(s('home.about_image'))) ?>" alt="">
      <?php if (s('home.about_badge_num')): ?><div class="exp-badge"><b><?= e(s('home.about_badge_num')) ?></b><span><?= e(s('home.about_badge_text')) ?></span></div><?php endif; ?>
    </div>
    <div class="reveal">
      <?php if (s('home.about_eyebrow')): ?><span class="eyebrow"><?= e(s('home.about_eyebrow')) ?></span><?php endif; ?>
      <h2><?= hl(s('home.about_title')) ?></h2>
      <?= paras(s('home.about_text')) ?>
      <div class="chip-list"><?php foreach (lines(s('home.about_chips')) as $c): ?><span class="chip"><?= e($c) ?></span><?php endforeach; ?></div>
      <?php if (s('home.about_btn')): ?><a href="about.php" class="btn btn-blue"><?= e(s('home.about_btn')) ?> <?= fa('arrow') ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (on('home.show_services')): ?>
<section class="section alt">
  <div class="wrap">
    <?php sec_head(s('home.services_eyebrow'), s('home.services_title'), s('home.services_text')); ?>
    <div class="grid-4">
      <?php foreach (all_services() as $sv): ?>
      <div class="svc reveal">
        <div class="ibox"><?= fa($sv['icon'] ?: 'convert') ?></div>
        <h3><?= e($sv['title']) ?></h3>
        <p><?= e($sv['summary']) ?></p>
        <ul class="ticks"><?php foreach (lines($sv['items']) as $it): ?><li><?= fa('check') ?><?= e($it) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (on('home.show_products')): ?>
<section class="section">
  <div class="wrap">
    <?php sec_head(s('home.products_eyebrow'), s('home.products_title'), s('home.products_text')); ?>
    <div class="grid-3">
      <?php foreach (array_slice($products, 0, on('products.show_custom') ? 5 : 6) as $p): ?>
      <a class="card reveal" href="product.php?id=<?= e($p['slug']) ?>">
        <div class="media"><img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php if ($p['tag']): ?><span class="badge"><?= e($p['tag']) ?></span><?php endif; ?></div>
        <div class="body"><h3><?= e($p['name']) ?></h3><p><?= e($p['best_for']) ?></p><span class="more">View details <?= fa('arrow') ?></span></div>
      </a>
      <?php endforeach; ?>
      <?php if (on('products.show_custom')): ?>
      <a class="card reveal" href="quote.php?model=custom">
        <div class="media"><img src="<?= e(url(s('products.custom_image'))) ?>" alt="" loading="lazy"><span class="badge"><?= e(s('products.custom_badge')) ?></span></div>
        <div class="body"><h3><?= e(s('products.custom_title')) ?></h3><p><?= e(s('products.custom_text')) ?></p><span class="more"><?= e(s('products.custom_link')) ?> <?= fa('arrow') ?></span></div>
      </a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (on('home.show_why')): ?>
<section class="section why">
  <div class="wrap">
    <?php sec_head(s('home.why_eyebrow'), s('home.why_title'), s('home.why_text')); ?>
    <div class="why-grid">
      <?php foreach (blocks('strengths') as $b): ?>
      <div class="why-item reveal"><div class="ibox"><?= fa($b['icon'] ?: 'check') ?></div><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></div>
      <?php endforeach; ?>
    </div>
    <?php if (s('home.why_quote')): ?><p class="why-quote reveal"><?= hl(s('home.why_quote'), 'q') ?></p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if (on('home.show_audience')): ?>
<section class="section">
  <div class="wrap">
    <?php sec_head(s('home.audience_eyebrow'), s('home.audience_title')); ?>
    <div class="grid-3">
      <?php foreach (blocks('audiences') as $n => $a): ?>
      <div class="aud reveal"><span class="n"><?= $a['icon'] ? fa($a['icon']) : str_pad($n + 1, 2, '0', STR_PAD_LEFT) ?></span><div><h3><?= e($a['title']) ?></h3><p><?= e($a['text']) ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $steps = blocks('steps'); if (on('home.show_steps') && $steps): ?>
<?php if (on('home.steps_animated')): ?>
<section class="section build" id="build">
  <div class="wrap">
    <?php sec_head(s('home.steps_eyebrow'), s('home.steps_title'), s('home.steps_text')); ?>
    <div class="build-grid">
      <div class="build-art"><div class="build-art-in"><?= container_art('stage', 'build-svg') ?><div class="build-label"><span class="bl-n">01</span> <span class="bl-t"><?= e($steps[0]['title']) ?></span></div></div></div>
      <ol class="build-steps">
        <?php foreach ($steps as $i => $b): ?>
        <li class="bstep" data-stage="<?= min(4, $i + 1) ?>" data-n="<?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?>">
          <span class="bnum"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
          <div><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></div>
        </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>
<?php else: ?>
<section class="section alt">
  <div class="wrap">
    <?php sec_head(s('home.steps_eyebrow'), s('home.steps_title')); ?>
    <div class="steps">
      <?php foreach ($steps as $b): ?><div class="step reveal"><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php endif; ?>

<?php
$work = rows('SELECT p.*, c.name AS cat FROM projects p LEFT JOIN categories c ON c.id = p.category_id WHERE p.active = 1 AND p.featured = 1 ORDER BY p.sort, p.id DESC LIMIT 5');
if (on('home.show_work') && $work): ?>
<section class="section">
  <div class="wrap">
    <?php sec_head(s('home.work_eyebrow'), s('home.work_title')); ?>
    <div class="gallery">
      <?php foreach ($work as $i => $w): ?>
      <a class="g-item reveal <?= $i === 0 ? 'tall' : '' ?>" href="work.php?id=<?= (int)$w['id'] ?>">
        <img src="<?= e(project_cover($w)) ?>" alt="<?= e($w['title']) ?>" loading="lazy">
        <div class="cap"><b><?= e($w['title']) ?></b><small><?= e($w['cat'] ?? '') ?></small></div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php if (s('home.work_btn')): ?><div style="text-align:center;margin-top:2.5rem"><a href="projects.php" class="btn btn-blue"><?= e(s('home.work_btn')) ?> <?= fa('arrow') ?></a></div><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
