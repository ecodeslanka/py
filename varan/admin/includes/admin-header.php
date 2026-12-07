<?php requireAdmin(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? sanitize($pageTitle) : 'Dashboard' ?> - Admin | <?= SITE_NAME ?></title>
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/assets/images/favicon.png">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/vendor/select2/css/select2.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= ASSET_VERSION ?>">
<link rel="stylesheet" href="<?= SITE_URL ?>/admin/assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?: ASSET_VERSION ?>">
</head>
<body class="admin-body">
<div class="admin-shell">

  <aside class="admin-sidebar" id="adminSidebar">
    <a href="<?= SITE_URL ?>/admin/dashboard" class="admin-brand"><img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?>"></a>
    <nav class="admin-nav">
      <span class="admin-nav-label">Overview</span>
      <a href="<?= SITE_URL ?>/admin/dashboard" class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
      <span class="admin-nav-label">Ads</span>
      <a href="<?= SITE_URL ?>/admin/ads?status=pending" class="<?= ($active ?? '') === 'pending' ? 'active' : '' ?>"><i class="fa-regular fa-clock"></i> Pending Approval</a>
      <a href="<?= SITE_URL ?>/admin/ads?status=approved" class="<?= ($active ?? '') === 'approved' ? 'active' : '' ?>"><i class="fa-solid fa-check"></i> Approved</a>
      <a href="<?= SITE_URL ?>/admin/ads?status=rejected" class="<?= ($active ?? '') === 'rejected' ? 'active' : '' ?>"><i class="fa-solid fa-xmark"></i> Rejected</a>
      <a href="<?= SITE_URL ?>/admin/ads" class="<?= ($active ?? '') === 'all' ? 'active' : '' ?>"><i class="fa-solid fa-list"></i> All Ads</a>
      <a href="<?= SITE_URL ?>/admin/ad-form"><i class="fa-solid fa-plus"></i> Add New Ad</a>
      <span class="admin-nav-label">Members &amp; Content</span>
      <a href="<?= SITE_URL ?>/admin/members" class="<?= ($active ?? '') === 'members' ? 'active' : '' ?>"><i class="fa-solid fa-users"></i> Members</a>
      <a href="<?= SITE_URL ?>/admin/success-stories" class="<?= ($active ?? '') === 'success-stories' ? 'active' : '' ?>"><i class="fa-solid fa-heart"></i> Success Stories</a>
      <a href="<?= SITE_URL ?>/admin/manage-options" class="<?= ($active ?? '') === 'manage-options' ? 'active' : '' ?>"><i class="fa-solid fa-list-check"></i> Study &amp; Career Options</a>
      <span class="admin-nav-label">Settings</span>
      <a href="<?= SITE_URL ?>/admin/site-settings" class="<?= ($active ?? '') === 'site-settings' ? 'active' : '' ?>"><i class="fa-solid fa-address-card"></i> Site &amp; Contact</a>
      <a href="<?= SITE_URL ?>/admin/email-settings" class="<?= ($active ?? '') === 'email-settings' ? 'active' : '' ?>"><i class="fa-solid fa-envelope-open-text"></i> Email (SMTP) Settings</a>
      <a href="<?= SITE_URL ?>/admin/sms-settings" class="<?= ($active ?? '') === 'sms-settings' ? 'active' : '' ?>"><i class="fa-solid fa-comment-sms"></i> SMS Gateway</a>
      <a href="<?= SITE_URL ?>/admin/otp-settings" class="<?= ($active ?? '') === 'otp-settings' ? 'active' : '' ?>"><i class="fa-solid fa-shield-halved"></i> OTP &amp; Verification</a>
      <span class="admin-nav-label">Account</span>
      <a href="<?= SITE_URL ?>/" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Site</a>
      <a href="<?= SITE_URL ?>/admin/logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </nav>
  </aside>
  <div class="admin-overlay" id="adminOverlay"></div>

  <div class="admin-main">
    <header class="admin-topbar">
      <button class="admin-hamburger" id="adminHamburger" type="button" aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
      <h1><?= isset($pageTitle) ? sanitize($pageTitle) : 'Dashboard' ?></h1>
      <div class="admin-topbar-user"><i class="fa-solid fa-circle-user"></i> <span><?= sanitize($_SESSION['admin_username'] ?? 'Admin') ?></span></div>
    </header>
    <main class="admin-content">
