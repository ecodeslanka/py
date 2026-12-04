<?php
require_once 'includes/init.php';
$p = row('SELECT * FROM products WHERE slug = ? AND active = 1', [$_GET['id'] ?? '']);
if (!$p) { header('Location: products.php'); exit; }
$pageTitle = $p['name'];
$pageDesc  = $p['description'];
include 'includes/header.php';
page_banner('products', ['Products' => 'products.php', $p['name'] => ''], $p['name'], $p['tag'], $p['image']);
?>
<section class="section">
  <div class="wrap pd">
    <div class="reveal"><img class="pd-img" src="<?= e(url($p['image'])) ?>" alt="<?= e($p['name']) ?>"></div>
    <div class="reveal">
      <?php if ($p['tag']): ?><span class="eyebrow"><?= e($p['tag']) ?></span><?php endif; ?>
      <h2><?= e($p['name']) ?></h2>
      <?= paras($p['description']) ?>
      <dl class="spec">
        <?php if ($p['size']): ?><div><dt>Size</dt><dd><?= e($p['size']) ?></dd></div><?php endif; ?>
        <?php if ($p['best_for']): ?><div><dt>Best for</dt><dd><?= e($p['best_for']) ?></dd></div><?php endif; ?>
        <?php if (s('products.delivery_text')): ?><div><dt>Delivery</dt><dd><?= e(s('products.delivery_text')) ?></dd></div><?php endif; ?>
        <div><dt>Price</dt><dd><?= e($p['price'] ?: s('products.price_text')) ?></dd></div>
      </dl>
      <?php $feat = lines($p['features']); if ($feat): ?>
      <h3 style="font-size:1.2rem"><?= e(s('products.features_title')) ?></h3>
      <div class="feat-grid"><?php foreach ($feat as $f): ?><span><?= fa('fa-regular fa-circle-check') ?><?= e($f) ?></span><?php endforeach; ?></div>
      <?php endif; ?>
      <div class="hero-btns" style="margin-top:0">
        <a href="quote.php?model=<?= e($p['slug']) ?>" class="btn btn-orange">Get a Quote <?= fa('arrow') ?></a>
        <?php if (s('whatsapp')): ?><a href="<?= e(wa_link('Hi ' . s('site_name') . ', I am interested in the ' . $p['name'])) ?>" target="_blank" rel="noopener" class="btn btn-outline"><?= fa('whats') ?> Ask on WhatsApp</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php $more = rows('SELECT * FROM products WHERE active = 1 AND id <> ? ORDER BY sort, id LIMIT 3', [$p['id']]); if ($more): ?>
<section class="section alt">
  <div class="wrap">
    <?php sec_head('More Models', s('products.related_title')); ?>
    <div class="grid-3">
      <?php foreach ($more as $o): ?>
      <a class="card reveal" href="product.php?id=<?= e($o['slug']) ?>">
        <div class="media"><img src="<?= e(url($o['image'])) ?>" alt="<?= e($o['name']) ?>" loading="lazy"><?php if ($o['tag']): ?><span class="badge"><?= e($o['tag']) ?></span><?php endif; ?></div>
        <div class="body"><h3><?= e($o['name']) ?></h3><p><?= e($o['best_for']) ?></p><span class="more">View details <?= fa('arrow') ?></span></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
