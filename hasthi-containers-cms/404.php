<?php
http_response_code(404);
$pageTitle = 'Page Not Found';
include __DIR__ . '/includes/header.php';
?>
<section class="section" style="text-align:center">
  <div class="wrap">
    <h1 style="font-size:6rem;color:var(--blue)">404</h1>
    <h2 style="margin:.5rem 0 1rem"><?= hl(s('notfound.title')) ?></h2>
    <p style="color:var(--muted);margin-bottom:2rem"><?= e(s('notfound.text')) ?></p>
    <a href="index.php" class="btn btn-orange">Back to Home</a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
