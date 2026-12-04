<?php
require_once 'includes/init.php';
$p = row('SELECT p.*, c.name AS cat FROM projects p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.active = 1', [(int)($_GET['id'] ?? 0)]);
if (!$p) { header('Location: projects.php'); exit; }
$media = rows('SELECT * FROM project_media WHERE project_id = ? ORDER BY sort, id', [$p['id']]);
$pageTitle = $p['title'];
$pageDesc  = $p['description'] ?: $p['title'];
include 'includes/header.php';
page_banner('work', [s('work.banner_title') => 'projects.php', $p['title'] => ''], $p['title'], trim(($p['cat'] ?? '') . ($p['location'] ? ' · ' . $p['location'] : ''), ' ·'), project_cover($p));

$videos = array_values(array_filter($media, fn($m) => $m['type'] !== 'image'));
$images = array_values(array_filter($media, fn($m) => $m['type'] === 'image'));
?>
<section class="section">
  <div class="wrap">
    <?php if ($p['description']): ?><div class="work-desc reveal"><?= paras($p['description']) ?></div><?php endif; ?>

    <?php if ($videos): ?>
    <div class="video-grid">
      <?php foreach ($videos as $v): ?>
      <figure class="video-item reveal">
        <?php if ($v['type'] === 'youtube' && ($yid = youtube_id($v['path']))): ?>
          <div class="ratio"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($yid) ?>?rel=0" title="<?= e($v['caption'] ?: $p['title']) ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
        <?php elseif ($v['type'] === 'video'): ?>
          <div class="ratio"><video src="<?= e(url($v['path'])) ?>" controls preload="metadata" playsinline></video></div>
        <?php endif; ?>
        <?php if ($v['caption']): ?><figcaption><?= e($v['caption']) ?></figcaption><?php endif; ?>
      </figure>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($images): ?>
    <div class="gallery photo-grid">
      <?php foreach ($images as $m): ?>
      <div class="g-item" data-full="<?= e(url($m['path'])) ?>" data-caption="<?= e($m['caption']) ?>">
        <img src="<?= e(url($m['path'])) ?>" alt="<?= e($m['caption'] ?: $p['title']) ?>" loading="lazy">
        <?php if ($m['caption']): ?><div class="cap"><b><?= e($m['caption']) ?></b></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div style="text-align:center;margin-top:3rem;display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="projects.php" class="btn btn-outline"><?= fa('fa-solid fa-arrow-left') ?> Back to <?= e(s('work.banner_title')) ?></a>
      <a href="quote.php" class="btn btn-orange"><?= e(s('header_btn') ?: 'Get a Quote') ?> <?= fa('arrow') ?></a>
    </div>
  </div>
</section>

<?php
$more = rows('SELECT * FROM projects WHERE active = 1 AND id <> ? ORDER BY (category_id <=> ?) DESC, sort, id DESC LIMIT 3', [$p['id'], $p['category_id']]);
if ($more): ?>
<section class="section alt">
  <div class="wrap">
    <?php sec_head('', 'More of our work'); ?>
    <div class="work-grid">
      <?php foreach ($more as $o): ?>
      <a class="work-card reveal" href="work.php?id=<?= (int)$o['id'] ?>">
        <div class="media"><img src="<?= e(project_cover($o)) ?>" alt="<?= e($o['title']) ?>" loading="lazy"></div>
        <div class="body"><h3><?= e($o['title']) ?></h3><?php if ($o['location']): ?><p class="loc"><?= fa('pin') ?> <?= e($o['location']) ?></p><?php endif; ?></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
