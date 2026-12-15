<?php
/** @var string $content */
$u = Auth::user();
$cur = (string)($_GET['r'] ?? 'dashboard');
$curModule = explode('/', $cur)[0];
$exact = ['assigned-samples/update']; // menu entries that point at one screen of a module
$nav = [
    ['', [
        ['dashboard', 'Dashboard', 'dashboard', 'dashboard.view'],
    ]],
    ['Master data', [
        ['branches', 'Branches', 'home', 'branches.view'],
        ['categories', 'Categories', 'tag', 'categories.view'],
        ['items', 'Items', 'box', 'items.view'],
        ['pricing', 'Pricing', 'dollar', 'pricing.view'],
        ['plans', 'Plans', 'layers', 'plans.view'],
        ['routes', 'Routes', 'map', 'routes.view'],
        ['employees', 'Employees', 'user', 'employees.view'],
        ['customers', 'Customers', 'users', 'customers.view'],
    ]],
    ['Purchasing', [
        ['suppliers', 'Suppliers', 'truck', 'suppliers.view'],
        ['purchase-orders', 'Purchase orders', 'send', 'purchase_orders.view'],
        ['grn', 'GRN', 'package', 'grn.view'],
        ['supplier-returns', 'Supplier returns', 'undo', 'supplier_returns.view'],
        ['supplier-payments', 'Supplier payments', 'dollar', 'supplier_payments.view'],
    ]],
    ['Stock', [
        ['stock', 'Stock balance', 'database', 'stock_ledger.view'],
        ['batches', 'Batches', 'layers', 'item_batches.view'],
        ['movements', 'Item in / out log', 'log', 'item_movements.view'],
        ['price-log', 'Price log', 'tag', 'price_log.view'],
        ['opening-stock', 'Opening stock', 'box', 'opening_stock.view'],
        ['adjustments', 'Stock adjustment', 'edit', 'stock_adjustment.view'],
    ]],
    ['Samples & sales', [
        ['samples', 'Samples', 'clipboard', 'samples.view'],
        ['assigned-samples/update', 'Update samples', 'refresh', 'sample_status.edit'],
        ['assigned-samples', 'Assigned samples', 'users', 'sample_assign.view'],
        ['sales-orders', 'Sales orders', 'cart', 'sales_orders.view'],
    ]],
    ['Loading', [
        ['order-sheets', 'Order sheets', 'clipboard', 'order_sheets.view'],
        ['unloading', 'Unloading', 'truck', 'unloading.view'],
    ]],
    ['Reports', [
        ['reports', 'Reports', 'chart', 'reports.view'],
    ]],
    ['Administration', [
        ['users', 'Users', 'user', 'users.view'],
        ['roles', 'Roles & permissions', 'shield', 'roles.view'],
        ['audit', 'Audit log', 'log', 'audit_log.view'],
        ['settings', 'Settings', 'settings', 'settings.view'],
        ['system', 'System update', 'cloud', '@super'],
        ['old-data', 'Import old data', 'database', '@super'],
    ]],
];
$notes = Auth::check() ? NotificationsController::items() : [];
$company = setting('company_name', 'Yelo Marketing (Pvt) Ltd');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e(($title ?? 'Dashboard') . ' · ' . $company) ?></title>
<link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/select2/select2.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('vendor/jquery/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/select2/select2.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body>
<div class="shell" id="shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url('dashboard')) ?>">
      <img src="<?= e(asset('img/logo.png')) ?>" alt="Yelo logo">
      <span class="brand-text"><strong>Yelo</strong> Marketing<small>Management System</small></span>
    </a>
    <nav class="nav">
      <?php foreach ($nav as [$group, $links]):
          $vis = array_filter($links, fn($l) => $l[3] === '@super' ? Auth::isSuperAdmin() : Auth::can($l[3]));
          if (!$vis) continue; ?>
        <?php if ($group): ?><div class="nav-group"><?= e($group) ?></div><?php endif; ?>
        <?php foreach ($vis as [$r, $label, $ic]): ?>
          <a href="<?= e(url($r)) ?>" class="nav-link<?= ($cur === $r || ($curModule === $r && !in_array($cur, $exact, true))) ? ' active' : '' ?>" title="<?= e($label) ?>">
            <?= icon($ic) ?><span><?= e($label) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">v<?= e(app_version()) ?></div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="icon-btn" type="button" data-toggle-sidebar title="Toggle menu"><?= icon('menu') ?></button>
      <div class="topbar-title"><?= e($company) ?></div>
      <div class="topbar-right">
        <?php if ($u['branch_name']): ?><span class="chip"><?= icon('home') ?><?= e($u['branch_name']) ?></span><?php endif; ?>
        <div class="dropdown">
          <button class="icon-btn bell" type="button" data-dropdown title="Notifications"><?= icon('bell') ?><?php if ($notes): ?><span class="dot"><?= count($notes) ?></span><?php endif; ?></button>
          <div class="dropdown-menu wide">
            <div class="dropdown-head">Notifications</div>
            <?php if (!$notes): ?><div class="muted pad">You're all caught up.</div><?php endif; ?>
            <?php foreach ($notes as $n): ?>
              <a class="note note-<?= e($n['level']) ?>" href="<?= e($n['url']) ?>"><?= icon($n['icon']) ?><span><?= e($n['text']) ?></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="dropdown">
          <button class="user-btn" type="button" data-dropdown>
            <span class="avatar"><?= e(strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
            <span class="user-meta"><b><?= e($u['name']) ?></b><small><?= e($u['role_name'] ?? '') ?></small></span>
          </button>
          <div class="dropdown-menu">
            <?php if (!empty($_SESSION['prev_login']['at'])): ?>
              <div class="muted pad small">Last sign-in <?= e(fdate($_SESSION['prev_login']['at'], 'd M Y H:i')) ?><br>from <?= e($_SESSION['prev_login']['ip']) ?></div>
            <?php endif; ?>
            <a href="<?= e(url('auth/password')) ?>"><?= icon('lock') ?> Change password</a>
            <form method="post" action="<?= e(url('auth/logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?> Sign out</button></form>
          </div>
        </div>
      </div>
    </header>
    <main class="content">
      <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" data-autoclose><?= icon($f['type'] === 'success' ? 'check' : 'alert') ?><span><?= e($f['msg']) ?></span><button type="button" class="alert-x" data-close>&times;</button></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<div class="backdrop" data-toggle-sidebar></div>
</body>
</html>
