<?php
$pageTitle = 'FAQ';
include 'includes/header.php';
page_banner('faq', ['FAQ' => '']);
?>
<section class="section">
  <div class="faq">
    <?php foreach (blocks('faqs') as $i => $f): ?>
      <details class="reveal" <?= $i === 0 ? 'open' : '' ?>><summary><?= e($f['title']) ?></summary><?= paras($f['text']) ?></details>
    <?php endforeach; ?>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
