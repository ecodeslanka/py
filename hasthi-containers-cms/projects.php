<?php
require_once 'includes/init.php';
$pageTitle = s('work.banner_title');
include 'includes/header.php';
$cats = rows('SELECT c.* FROM categories c WHERE EXISTS (SELECT 1 FROM projects p WHERE p.category_id = c.id AND p.active = 1) ORDER BY c.sort, c.name');
$projects = rows("SELECT p.*, c.name AS cat, c.slug AS cat_slug,
    (SELECT COUNT(*) FROM project_media m WHERE m.project_id = p.id AND m.type = 'image') AS n_img,
    (SELECT COUNT(*) FROM project_media m WHERE m.project_id = p.id AND m.type <> 'image') AS n_vid
  FROM projects p LEFT JOIN categories c ON c.id = p.category_id WHERE p.active = 1 ORDER BY p.sort, p.id DESC");
page_banner('work', [s('work.banner_title') => '']);
?>
<section class="section">
  <div class="wrap">
    <?php if (count($cats) > 1): ?>
    <div class="filters">
      <button class="on" data-filter="all"><?= e(s('work.all_label')) ?></button>
      <?php foreach ($cats as $c): ?><button data-filter="<?= e($c['slug']) ?>"><?= e($c['name']) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!$projects): ?>
      <p class="empty-note"><?= e(s('work.empty')) ?></p>
    <?php else: ?>
    <div class="work-grid">
      <?php foreach ($projects as $p): ?>
      <a class="work-card reveal" href="work.php?id=<?= (int)$p['id'] ?>" data-cat="<?= e($p['cat_slug'] ?? '') ?>">
        <div class="media">
          <img src="<?= e(project_cover($p)) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
          <?php if ($p['cat']): ?><span class="badge"><?= e($p['cat']) ?></span><?php endif; ?>
          <span class="counts">
            <?php if ($p['n_img']): ?><span><?= fa('images') ?> <?= (int)$p['n_img'] ?></span><?php endif; ?>
            <?php if ($p['n_vid']): ?><span><?= fa('video') ?> <?= (int)$p['n_vid'] ?></span><?php endif; ?>
          </span>
          <?php if ($p['n_vid'] && !$p['n_img']): ?><span class="play"><?= fa('play') ?></span><?php endif; ?>
        </div>
        <div class="body">
          <h3><?= e($p['title']) ?></h3>
          <?php if ($p['location']): ?><p class="loc"><?= fa('pin') ?> <?= e($p['location']) ?></p><?php endif; ?>
          <?php if ($p['description']): ?><p><?= e(mb_strimwidth($p['description'], 0, 110, '…')) ?></p><?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (s('work.note')): ?><p class="empty-note" style="margin-top:2rem"><?= e(s('work.note')) ?></p><?php endif; ?>
  </div>
</section>
<?php include 'includes/footer.php'; ?>
