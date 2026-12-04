<?php
$pageTitle = 'Products';
include 'includes/header.php';
$products = all_products();
page_banner('products', ['Products' => '']);
?>
<section class="section">
  <div class="wrap">
    <div class="grid-3">
      <?php foreach ($products as $p): ?>
      <a class="card reveal" href="product.php?id=<?= e($p['slug']) ?>">
        <div class="media"><img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php if ($p['tag']): ?><span class="badge"><?= e($p['tag']) ?></span><?php endif; ?></div>
        <div class="body">
          <h3><?= e($p['name']) ?></h3>
          <p><?= e(mb_strimwidth((string)$p['description'], 0, 130, '…')) ?></p>
          <?php if ($p['price']): ?><p class="price"><?= e($p['price']) ?></p><?php endif; ?>
          <span class="more">View details <?= fa('arrow') ?></span>
        </div>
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

<?php if (on('products.show_compare') && $products): ?>
<section class="section alt">
  <div class="wrap">
    <?php sec_head(s('products.compare_eyebrow'), s('products.compare_title')); ?>
    <div class="form-card reveal" style="overflow-x:auto;padding:0">
      <table class="compare">
        <thead><tr><th>Model</th><th>Size</th><th>Best for</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
          <tr><td><a href="product.php?id=<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></td><td><?= e($p['size']) ?></td><td class="muted"><?= e($p['best_for']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
