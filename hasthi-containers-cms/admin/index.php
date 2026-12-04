<?php
require __DIR__ . '/inc/bootstrap.php';
$me = current_admin();
$c = [
    'projects' => (int)val('SELECT COUNT(*) FROM projects'),
    'images'   => (int)val("SELECT COUNT(*) FROM project_media WHERE type = 'image'"),
    'videos'   => (int)val("SELECT COUNT(*) FROM project_media WHERE type <> 'image'"),
    'products' => (int)val('SELECT COUNT(*) FROM products'),
    'services' => (int)val('SELECT COUNT(*) FROM services'),
    'unread'   => (int)val('SELECT COUNT(*) FROM enquiries WHERE is_read = 0'),
];
$recent = rows('SELECT * FROM enquiries ORDER BY id DESC LIMIT 6');
admin_header('Dashboard', 'dashboard');
?>
<?php if (password_verify('admin123', $me['password'])): ?>
  <div class="alert err"><i class="fa-solid fa-shield-halved"></i> You are still using the default password <b>admin123</b>. <a href="account.php">Change it now</a>.</div>
<?php endif; ?>
<?php if (is_dir(ROOT . '/install')): ?>
  <div class="alert warn"><i class="fa-solid fa-triangle-exclamation"></i> For security, delete the <b>install</b> folder from your server.</div>
<?php endif; ?>

<p class="welcome">Welcome back<?= $me['name'] ? ', ' . e($me['name']) : '' ?>! What would you like to update today?</p>

<div class="stat-cards">
  <a href="projects.php" class="stat-card"><i class="fa-regular fa-images"></i><b><?= $c['projects'] ?></b><span>Projects</span></a>
  <a href="projects.php" class="stat-card o"><i class="fa-regular fa-image"></i><b><?= $c['images'] ?></b><span>Photos</span></a>
  <a href="projects.php" class="stat-card r"><i class="fa-solid fa-video"></i><b><?= $c['videos'] ?></b><span>Videos</span></a>
  <a href="manage.php?t=products" class="stat-card"><i class="fa-solid fa-box"></i><b><?= $c['products'] ?></b><span>Products</span></a>
  <a href="enquiries.php" class="stat-card g"><i class="fa-regular fa-envelope"></i><b><?= $c['unread'] ?></b><span>New enquiries</span></a>
</div>

<div class="quick">
  <a href="project.php" class="quick-btn"><i class="fa-solid fa-cloud-arrow-up"></i><b>Add project</b><span>Upload photos &amp; videos</span></a>
  <a href="settings.php" class="quick-btn"><i class="fa-solid fa-gear"></i><b>Site settings</b><span>Logo, phone, WhatsApp, map</span></a>
  <a href="content.php" class="quick-btn"><i class="fa-regular fa-pen-to-square"></i><b>Page content</b><span>Texts &amp; images on every page</span></a>
  <a href="manage.php?t=social" class="quick-btn"><i class="fa-solid fa-share-nodes"></i><b>Social media</b><span>Facebook, Instagram, YouTube…</span></a>
  <a href="manage.php?t=menu" class="quick-btn"><i class="fa-solid fa-bars"></i><b>Menu links</b><span>Header &amp; footer links</span></a>
  <a href="manage.php?t=products" class="quick-btn"><i class="fa-solid fa-box"></i><b>Products</b><span>Models, prices, features</span></a>
</div>

<div class="card">
  <h2 class="card-title">Latest enquiries <a href="enquiries.php" class="btn btn-sm btn-light" style="float:right">View all</a></h2>
  <?php if (!$recent): ?><p class="empty">No enquiries yet. Messages from the Contact and Quote forms will appear here.</p><?php else: ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Date</th><th>Type</th><th>Name</th><th>Phone</th><th></th></tr></thead>
    <tbody><?php foreach ($recent as $r): ?>
      <tr class="<?= $r['is_read'] ? '' : 'unread' ?>"><td><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></td><td><span class="pill"><?= e($r['type']) ?></span></td><td><?= e($r['name']) ?></td><td><?= e($r['phone']) ?></td><td><a class="icon-btn" href="enquiries.php?view=<?= (int)$r['id'] ?>"><i class="fa-regular fa-eye"></i></a></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>
<p class="help">Server upload limit: <b><?= e(human_size(max_upload())) ?></b> per file, <b><?= e(human_size(ini_bytes(ini_get('post_max_size')))) ?></b> per save, max <?= (int)ini_get('max_file_uploads') ?> files at once.</p>
<?php admin_footer();
