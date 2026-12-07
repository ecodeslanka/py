<?php
if (!function_exists('sanitize')) {
    require_once __DIR__ . '/../functions.php';
}
$__loggedIn = isUserLoggedIn();
$__flash = getFlash();
$__lang = currentLang();
$__page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
$__nav = function ($page) use ($__page) { return $__page === $page ? ' class="is-active"' : ''; };
?><!DOCTYPE html>
<html lang="<?= $__lang ?>">
<head>
<meta charset="UTF-8">
<script>document.documentElement.className+=" js";</script>
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= isset($pageTitle) ? te($pageTitle) . ' - ' . SITE_NAME : SITE_NAME ?> | <?= te(SITE_TAGLINE) ?></title>
<meta name="description" content="<?= sanitize(SITE_NAME) ?> — <?= te(SITE_TAGLINE_LONG) ?>. <?= te('Register free, publish your matrimonial ad with a unique Ad No, and connect directly by call or WhatsApp — every ad is reviewed by our team.') ?>">
<meta name="theme-color" content="#8B0A1A">
<meta property="og:title" content="<?= sanitize(SITE_NAME) ?> — <?= te(SITE_TAGLINE) ?>">
<meta property="og:image" content="<?= SITE_URL ?>/assets/images/logo-white.jpg">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/assets/images/favicon.png">
<link rel="apple-touch-icon" href="<?= SITE_URL ?>/assets/images/icon-180.png">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/vendor/select2/css/select2.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="lang-<?= $__lang ?> page-<?= sanitize($__page) ?>">

<div class="topbar">
  <div class="topbar-inner">
    <div class="topbar-contact">
      <a href="tel:+<?= SUPPORT_PHONE_E164 ?>"><i class="fa-solid fa-phone-volume"></i> <?= sanitize(SUPPORT_PHONE_DISPLAY) ?></a>
      <a href="mailto:<?= sanitize(SUPPORT_EMAIL) ?>" class="hide-sm"><i class="fa-regular fa-envelope"></i> <?= sanitize(SUPPORT_EMAIL) ?></a>
    </div>
    <div class="topbar-marquee hide-sm"><span><i class="fa-solid fa-om"></i> <?= te('Every ad is reviewed by our team — genuine families, safe matches') ?></span></div>
    <div class="lang-switch" role="group" aria-label="Language">
      <a href="<?= sanitize(langSwitchUrl('en')) ?>" class="<?= $__lang === 'en' ? 'active' : '' ?>" lang="en">EN</a>
      <a href="<?= sanitize(langSwitchUrl('ta')) ?>" class="<?= $__lang === 'ta' ? 'active' : '' ?>" lang="ta">தமிழ்</a>
    </div>
  </div>
</div>

<?php if ($__flash): ?>
<div class="flash-banner flash-<?= sanitize($__flash['type']) ?>" data-autohide>
  <i class="fa-solid <?= $__flash['type'] === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
  <span><?= sanitize($__flash['message']) ?></span>
</div>
<?php endif; ?>

<header class="site-header" id="siteHeader">
  <div class="nav-wrap">
    <a href="<?= SITE_URL ?>/" class="brand" aria-label="<?= sanitize(SITE_NAME) ?> home">
      <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?> — <?= sanitize(SITE_TAGLINE) ?>" class="brand-img" width="520" height="237">
    </a>

    <nav class="desktop-nav">
      <a href="<?= SITE_URL ?>/"<?= $__nav('index') ?>><?= te('Home') ?></a>
      <a href="<?= SITE_URL ?>/ads"<?= $__nav('ads') ?>><?= te('Browse Ads') ?></a>
      <a href="<?= SITE_URL ?>/#how"><?= te('How It Works') ?></a>
      <?php if ($__loggedIn): ?>
        <a href="<?= SITE_URL ?>/dashboard"<?= $__nav('dashboard') ?>><?= te('My Ads') ?></a>
      <?php endif; ?>
      <a href="<?= SITE_URL ?>/#contact"><?= te('Contact') ?></a>
    </nav>

    <div class="nav-actions">
      <?php if ($__loggedIn): ?>
        <a href="<?= SITE_URL ?>/post-ad" class="btn btn-gold btn-sm hide-md"><i class="fa-solid fa-bullhorn"></i> <?= te('Post Ad') ?></a>
        <a href="<?= SITE_URL ?>/logout" class="btn btn-ghost btn-sm hide-md"><i class="fa-solid fa-right-from-bracket"></i> <?= te('Logout') ?></a>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/login" class="btn btn-ghost btn-sm hide-md"><i class="fa-solid fa-right-to-bracket"></i> <?= te('Login') ?></a>
        <a href="<?= SITE_URL ?>/register" class="btn btn-primary btn-sm hide-md"><i class="fa-solid fa-heart"></i> <?= te('Register Free') ?></a>
      <?php endif; ?>
      <button class="hamburger" id="hamburgerBtn" type="button" aria-label="<?= te('Open menu') ?>" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
  <div class="header-shimmer" aria-hidden="true"></div>
</header>

<div class="menu-overlay" id="menuOverlay"></div>
<aside class="mobile-menu" id="mobileMenu" aria-hidden="true">
  <div class="mobile-menu-head">
    <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?>" class="mobile-menu-logo">
    <button class="mobile-menu-close" id="menuCloseBtn" type="button" aria-label="<?= te('Close menu') ?>"><i class="fa-solid fa-xmark"></i></button>
  </div>
  <div class="lang-switch lang-switch--block" role="group" aria-label="Language">
    <a href="<?= sanitize(langSwitchUrl('en')) ?>" class="<?= $__lang === 'en' ? 'active' : '' ?>">English</a>
    <a href="<?= sanitize(langSwitchUrl('ta')) ?>" class="<?= $__lang === 'ta' ? 'active' : '' ?>">தமிழ்</a>
  </div>
  <a href="<?= SITE_URL ?>/"><i class="fa-solid fa-house"></i> <?= te('Home') ?></a>
  <a href="<?= SITE_URL ?>/ads"><i class="fa-solid fa-magnifying-glass"></i> <?= te('Browse Ads') ?></a>
  <a href="<?= SITE_URL ?>/#how"><i class="fa-regular fa-circle-question"></i> <?= te('How It Works') ?></a>
  <?php if ($__loggedIn): ?>
    <a href="<?= SITE_URL ?>/dashboard"><i class="fa-solid fa-gauge"></i> <?= te('My Ad Panel') ?></a>
    <a href="<?= SITE_URL ?>/post-ad"><i class="fa-solid fa-bullhorn"></i> <?= te('Post New Ad') ?></a>
    <a href="<?= SITE_URL ?>/logout"><i class="fa-solid fa-right-from-bracket"></i> <?= te('Logout') ?></a>
  <?php else: ?>
    <a href="<?= SITE_URL ?>/register"><i class="fa-solid fa-user-plus"></i> <?= te('Register Free') ?></a>
    <a href="<?= SITE_URL ?>/login"><i class="fa-solid fa-right-to-bracket"></i> <?= te('Login') ?></a>
  <?php endif; ?>
  <a href="<?= SITE_URL ?>/#contact"><i class="fa-solid fa-headset"></i> <?= te('Contact') ?></a>
  <a href="tel:+<?= SUPPORT_PHONE_E164 ?>"><i class="fa-solid fa-phone"></i> <?= sanitize(SUPPORT_PHONE_DISPLAY) ?></a>
  <a href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> <?= te('Chat with Support') ?></a>
  <div class="mobile-menu-cta">
    <a href="<?= SITE_URL ?>/<?= $__loggedIn ? 'post-ad' : 'register' ?>" class="btn btn-primary btn-block"><i class="fa-solid fa-bullhorn"></i> <?= te('Post Ad') ?></a>
  </div>
</aside>

<main id="main">
