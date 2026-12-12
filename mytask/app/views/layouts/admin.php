<?php
$u = current_user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$nav = [['Platform'], ['/admin', 'bar-chart', 'Dashboard'], ['/admin/tenants', 'building', 'Tenants'], ['/admin/support', 'life-buoy', 'Support tickets'], ['/admin/reviews', 'star', 'Flagged reviews'],
    ['Product'], ['/admin/industries', 'factory', 'Industries'], ['/admin/templates', 'puzzle', 'Template builder'], ['/admin/notification-templates', 'message-square', 'Message templates'], ['/admin/tutorials', 'book', 'Tutorials'],
    ['Commercial'], ['/admin/plans', 'package', 'Plans & packages'], ['/admin/billing', 'dollar', 'Invoices & payments'], ['/admin/coupons', 'tag', 'Coupons'],
    ['System'], ['/admin/integrations', 'plug', 'Integrations'], ['/admin/messages', 'send', 'Message logs'], ['/admin/users', 'user-cog', 'Platform staff'], ['/admin/audit', 'shield-check', 'Audit & security'],
    ['/admin/system', 'cloud-upload', 'System update'], ['/admin/settings', 'settings', 'Platform settings']];
$isActive = fn($h) => $h === '/admin' ? $path === '/admin' : str_starts_with($path, $h);
?><!DOCTYPE html>
<html lang="en"><head><?php include __DIR__ . '/head.php'; ?><title><?= e(($title ?? 'Admin') . ' · MyTask Super Admin') ?></title></head>
<body class="has-tabbar">
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><a href="<?= url('/admin') ?>"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask"></a>
      <button class="btn btn-icon btn-ghost close-btn" data-sheet-close aria-label="Close menu"><?= icon('x') ?></button></div>
    <div class="tenant-card"><span class="avatar"><?= icon('shield') ?></span><div class="grow"><div class="tenant-name">Super Admin</div><div class="tenant-sub"><?= e($u['name']) ?> · v<?= e(APP_VERSION) ?></div></div></div>
    <nav>
      <?php foreach ($nav as $n): if (count($n) === 1): ?><div class="section"><?= e($n[0]) ?></div>
      <?php else: ?><a href="<?= url($n[0]) ?>" class="<?= $isActive($n[0]) ? 'active' : '' ?>"><?= icon($n[1]) ?><?= e($n[2]) ?></a>
      <?php endif; endforeach; ?>
      <?php if (val('SELECT COUNT(*) FROM tenant_users WHERE user_id=?', [$u['id']])): ?><div class="section">Business</div><a href="<?= url('/app') ?>"><?= icon('home') ?>My business</a><?php endif; ?>
      <div class="section">Account</div>
      <form method="post" action="<?= url('/logout') ?>"><?= csrf_field() ?><button class="btn btn-block btn-ghost" style="justify-content:flex-start;color:#475569;font-weight:500"><?= icon('log-out') ?> Log out</button></form>
    </nav>
  </aside>
  <div class="sheet-backdrop" data-sheet-close></div>
  <div class="main">
    <header class="topbar">
      <?php if ($path !== '/admin'): ?><a class="btn btn-icon btn-ghost back-btn" href="javascript:history.back()" aria-label="Back"><?= icon('chevron-left') ?></a><?php else: ?><button class="btn btn-icon btn-ghost menu-btn" aria-label="Menu"><?= icon('menu') ?></button><?php endif; ?>
      <div class="m-title"><?= e($title ?? 'Admin') ?></div>
      <form action="<?= url('/admin/tenants') ?>" class="search-box"><?= icon('search') ?><input type="search" name="q" placeholder="Search tenants…"></form>
      <div class="user-menu"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <form method="post" action="<?= url('/logout') ?>" class="inline hide-m"><?= csrf_field() ?><button class="btn btn-icon btn-ghost" aria-label="Log out" title="Log out"><?= icon('log-out') ?></button></form></div>
    </header>
    <main class="content">
      <?php foreach (flashes() as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?>"><?= icon(['success' => 'check-circle', 'error' => 'alert', 'warn' => 'alert'][$type] ?? 'info') ?><span class="grow"><?= e($msg) ?></span></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<nav class="tabbar" aria-label="Main">
  <a href="<?= url('/admin') ?>" class="<?= $isActive('/admin') ? 'on' : '' ?>"><?= icon('bar-chart') ?>Dashboard</a>
  <a href="<?= url('/admin/tenants') ?>" class="<?= $isActive('/admin/tenants') ? 'on' : '' ?>"><?= icon('building') ?>Tenants</a>
  <a href="<?= url('/admin/support') ?>" class="<?= $isActive('/admin/support') ? 'on' : '' ?>"><?= icon('life-buoy') ?>Support</a>
  <a href="<?= url('/admin/billing') ?>" class="<?= $isActive('/admin/billing') ? 'on' : '' ?>"><?= icon('dollar') ?>Billing</a>
  <button type="button" class="menu-btn" aria-label="More"><?= icon('grid') ?>More</button>
</nav>
</body></html>
