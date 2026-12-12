<?php
/** Public tenant page layout (profile, booking, contact, reviews). */
$t = current_tenant();
$p = $profile ?? PageService::profile((int) $t['id']);
$brand = EntitlementService::feature('custom_branding', $t);
$primary = $brand ? ($p['primary_color'] ?? '#0b3b7a') : '#0b3b7a';
$accent = $brand ? ($p['accent_color'] ?? '#22b14c') : '#22b14c';
$logo = $t['logo_media_id'] ? MediaService::url((int) $t['logo_media_id']) : null;
$cover = !empty($p['cover_media_id']) ? MediaService::url((int) $p['cover_media_id']) : null;
$seoTitle = ($title ?? '') ?: ($p['seo_title'] ?? $t['name']);
?><!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'en') ?>"><head><?php include __DIR__ . '/head.php'; ?>
<title><?= e($seoTitle) ?></title>
<meta name="description" content="<?= e($p['seo_description'] ?? $p['short_description'] ?? '') ?>">
<?php if (!empty($p['noindex']) || ($p['status'] ?? '') !== 'published'): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="canonical" href="<?= e(url('/business/' . $t['slug'])) ?>">
<meta property="og:title" content="<?= e($seoTitle) ?>"><meta property="og:description" content="<?= e($p['seo_description'] ?? $p['short_description'] ?? '') ?>">
<?php if ($cover || $logo): ?><meta property="og:image" content="<?= e($cover ?: $logo) ?>"><?php endif; ?>
<style>.pub{--primary:<?= e($primary) ?>;--accent:<?= e($accent) ?>}<?= ($p['font'] ?? '') === 'serif' ? '.pub{font-family:Georgia,serif}' : '' ?></style>
<script>window.MT_TRACK={url:<?= json_encode(url('/api/public/' . $t['slug'] . '/event')) ?>,page:<?= json_encode($pageType ?? 'profile') ?>};</script>
</head>
<body class="pub theme-<?= e($p['theme'] ?? 'fresh') ?>">
<?php if (empty($hideHeader)): ?>
<header class="site-header"><div class="wrap">
  <a href="<?= url('/business/' . $t['slug']) ?>" class="flex" style="text-decoration:none">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" style="height:40px;border-radius:8px"><?php endif; ?>
    <strong style="color:var(--primary);font-size:1.1rem"><?= e($t['name']) ?></strong></a>
  <nav>
    <?php if (($p['status'] ?? '') === 'published' && module_on('public_profile', $t)): ?><a href="<?= url('/business/' . $t['slug']) ?>">Home</a><?php endif; ?>
    <?php if (module_on('reviews', $t)): ?><a href="<?= url('/reviews/' . $t['slug']) ?>">Reviews</a><?php endif; ?>
    <?php if (module_on('contact_page', $t)): ?><a href="<?= url('/contact/' . $t['slug']) ?>">Contact</a><?php endif; ?>
    <a class="btn btn-sm btn-primary" style="background:var(--primary);border-color:var(--primary)" href="<?= url('/book/' . $t['slug']) ?>" data-track="book_click"><?= e(__('Book Now')) ?></a>
  </nav>
</div></header>
<?php endif; ?>
<?php foreach (flashes() as [$type, $msg]): ?><div class="pub-section" style="padding-bottom:0"><div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div></div><?php endforeach; ?>
<?= $content ?>
<footer class="site-footer">
  © <?= date('Y') ?> <?= e($t['name']) ?>
  <?php if (!EntitlementService::feature('remove_branding', $t)): ?> · Bookings powered by <a href="<?= url('/') ?>">MyTask</a><?php endif; ?>
</footer>
</body></html>
