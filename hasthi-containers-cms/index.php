<?php
$pageTitle = '';
include 'includes/header.php';
$products = all_products();
?>

<!-- HERO -->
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

<?php $stats = blocks('stats'); if (on('home.show_stats') && $stats): ?>
<section class="stats">
  <div class="wrap">
    <div class="stats-grid reveal" style="grid-template-columns:repeat(<?= min(4, count($stats)) ?>,1fr)">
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

<?php if (on('home.show_steps')): ?>
<section class="section alt">
  <div class="wrap">
    <?php sec_head(s('home.steps_eyebrow'), s('home.steps_title')); ?>
    <div class="steps">
      <?php foreach (blocks('steps') as $b): ?><div class="step reveal"><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></div><?php endforeach; ?>
    </div>
  </div>
</section>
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
