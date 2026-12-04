<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/schema-form.php';

$p = $_GET['p'] ?? 'home';
if (!isset($CONTENT_SCHEMA[$p])) $p = 'home';
$group = $CONTENT_SCHEMA[$p];

if (post_guard()) {
    foreach (save_schema_fields($group['fields']) as $er) flash($er, 'err');
    flash($group['title'] . ' saved.');
    go('content.php?p=' . urlencode($p));
}

$links = [
    'home' => ['index.php', [['slides', 'Slideshow'], ['stats', 'Numbers / Stats'], ['services', 'Services'], ['products', 'Products'], ['strengths', 'Strengths'], ['audiences', 'Who We Serve'], ['steps', 'Steps']]],
    'about' => ['about.php', [['benefits', 'Benefits'], ['strengths', 'Strengths']]],
    'services' => ['services.php', [['services', 'Services'], ['applications', 'Applications']]],
    'products' => ['products.php', [['products', 'Products']]],
    'work' => ['projects.php', []],
    'quote' => ['quote.php', []], 'contact' => ['contact.php', []], 'faq' => ['faq.php', [['faqs', 'FAQs']]], 'notfound' => ['404.php', []],
];
admin_header('Page Content', 'content');
?>
<div class="tabs tabs-links">
  <?php foreach ($CONTENT_SCHEMA as $k => $g): ?><a href="content.php?p=<?= e($k) ?>" class="<?= $k === $p ? 'on' : '' ?>"><i class="<?= e($g['icon']) ?>"></i> <?= e($g['title']) ?></a><?php endforeach; ?>
</div>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <section class="card">
    <h2 class="card-title"><i class="<?= e($group['icon']) ?>"></i> <?= e($group['title']) ?>
      <a href="../<?= e($links[$p][0]) ?>" target="_blank" class="btn btn-sm btn-light" style="float:right"><i class="fa-solid fa-eye"></i> View page</a></h2>
    <?php if (!empty($links[$p][1])): ?>
      <p class="help" style="margin-bottom:1rem">Lists on this page are edited here:
        <?php foreach ($links[$p][1] as $l): ?><a class="pill pill-link" href="manage.php?t=<?= e($l[0]) ?>"><?= e($l[1]) ?></a> <?php endforeach; ?>
        <?php if ($p === 'home'): ?><a class="pill pill-link" href="projects.php">Our Work</a><?php endif; ?>
      </p>
    <?php endif; ?>
    <?php render_schema_group($group); ?>
  </section>
  <div class="save-bar"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save <?= e($group['title']) ?></button></div>
</form>
<?php admin_footer();
