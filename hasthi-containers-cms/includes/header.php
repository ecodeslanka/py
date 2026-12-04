<?php
require_once __DIR__ . '/init.php';
$headerMenu = nav_links('header');
$socials = social_links();
$title = !empty($pageTitle) ? $pageTitle . ' | ' . s('site_name') : s('meta_title', s('site_name'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(!empty($pageDesc) ? mb_strimwidth(strip_tags($pageDesc), 0, 160, '…') : s('meta_description')) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:site_name" content="<?= e(s('site_name')) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(url(s('favicon'))) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=5">
<style>:root{--blue:<?= e(s('color_primary')) ?>;--blue-d:<?= e(s('color_primary_d')) ?>;--orange:<?= e(s('color_accent')) ?>;--orange-d:<?= e(s('color_accent_d')) ?>;--navy:<?= e(s('color_navy')) ?>;--logo-h:<?= max(30, min(200, (int)s('logo_height', '86'))) ?>px;--foot-logo-h:<?= max(30, min(240, (int)s('footer_logo_height', '110'))) ?>px}</style>
</head>
<body class="<?= on('dark_header') ? 'hdr-dark' : '' ?> <?= on('brown_boxes') ? 'boxes-brown' : '' ?>">
<a class="skip" href="#main">Skip to content</a>

<?php if (on('show_topbar')): ?>
<div class="topbar">
  <div class="wrap topbar-in">
    <span class="tb-left"><?= fa('pin') ?> <?= e(str_replace(["\r\n", "\n"], ', ', s('address'))) ?></span>
    <span class="tb-right">
      <?php if (s('email')): ?><a href="mailto:<?= e(s('email')) ?>"><?= fa('mail') ?> <?= e(s('email')) ?></a><?php endif; ?>
      <?php if (s('phone')): ?><a href="tel:<?= e(s('phone_int') ?: s('phone')) ?>"><?= fa('phone') ?> <?= e(s('phone')) ?></a><?php endif; ?>
      <span class="tb-social">
        <?php foreach ($socials as $so): ?><a href="<?= e(link_url($so['url'])) ?>" target="_blank" rel="noopener" aria-label="<?= e($so['name']) ?>"><?= fa($so['icon']) ?></a><?php endforeach; ?>
      </span>
    </span>
  </div>
</div>
<?php endif; ?>

<header class="header" id="header">
  <div class="wrap header-in">
    <a href="index.php" class="brand" aria-label="<?= e(s('site_name')) ?> home">
      <?php $hdrLogo = on('dark_header') && s('logo_light') ? s('logo_light') : s('logo'); if ($hdrLogo): ?><img src="<?= e(url($hdrLogo)) ?>" alt="<?= e(s('site_name')) ?>"><?php else: ?><b class="brand-text"><?= e(s('site_name')) ?></b><?php endif; ?>
    </a>
    <nav class="nav" id="nav" aria-label="Main">
      <?php foreach ($headerMenu as $m): $active = basename(parse_url($m['url'], PHP_URL_PATH) ?: '') === $current || ($current === 'product.php' && $m['url'] === 'products.php') || ($current === 'work.php' && $m['url'] === 'projects.php'); ?>
        <a href="<?= e(link_url($m['url'])) ?>" class="<?= $active ? 'active' : '' ?>"<?= $m['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= $m['icon'] ? fa($m['icon']) . ' ' : '' ?><?= e($m['label']) ?></a>
      <?php endforeach; ?>
      <?php if (s('header_btn')): ?><a href="<?= e(link_url(s('header_btn_link'))) ?>" class="btn btn-orange nav-cta"><?= e(s('header_btn')) ?></a><?php endif; ?>
    </nav>
    <button class="burger" id="burger" aria-label="Open menu" aria-expanded="false"><span></span><span></span><span></span></button>
  </div>
</header>
<main id="main">
