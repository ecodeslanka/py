<?php
$route = (string)($_GET['r'] ?? 'dashboard');
$section = explode('/', $route)[0];
$user = Auth::user();
$shop = Tenant::shop();
$inShop = (bool)Tenant::shopId();
$isAdminArea = in_array($section, ['admin', 'updates'], true) || !$inShop;
$navActive = function (string $prefix) use ($route): string {
    return ($route === $prefix || str_starts_with($route, $prefix . '/') || ($prefix !== '' && str_starts_with($route, $prefix) && str_contains($prefix, '/'))) ? ' class="active"' : '';
};
$title = $title ?? APP_NAME;
$initials = strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($user['name'] ?? 'U')), 0, 2))));
$branches = $inShop ? Tenant::branches() : [];
$state = $inShop ? Tenant::subscriptionState() : 'active';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> &middot; <?= e($shop['name'] ?? APP_NAME) ?></title>
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><a href="<?= url('dashboard') ?>"><img src="<?= asset('img/logo.png') ?>" alt="TailorMate"></a></div>
    <nav class="nav">
      <?php if ($inShop && !$isAdminArea): ?>
        <a href="<?= url('dashboard') ?>"<?= $navActive('dashboard') ?>><?= icon('home') ?>Dashboard</a>
        <?php if (can('orders.view')): ?>
          <div class="nav-label">Sales</div>
          <?php if (can('orders.add')): ?><a href="<?= url('invoices/create') ?>"<?= $navActive('invoices/create') ?>><?= icon('plus') ?>New Invoice</a><?php endif; ?>
          <a href="<?= url('invoices') ?>"<?= $route === 'invoices' || $route === 'invoices/index' || $route === 'invoices/view' || $route === 'invoices/edit' ? ' class="active"' : '' ?>><?= icon('file') ?>Invoices</a>
          <a href="<?= url('production') ?>"<?= $navActive('production') ?>><?= icon('scissors') ?>Production</a>
          <a href="<?= url('rentals') ?>"<?= $navActive('rentals') ?>><?= icon('calendar') ?>Rentals</a>
        <?php endif; ?>
        <?php if (can('customers.view')): ?><a href="<?= url('customers') ?>"<?= $navActive('customers') ?>><?= icon('users') ?>Customers</a><?php endif; ?>
        <?php if (can('inventory.view')): ?>
          <div class="nav-label">Stock</div>
          <a href="<?= url('inventory') ?>"<?= $navActive('inventory') ?>><?= icon('box') ?>Inventory</a>
        <?php endif; ?>
        <?php if (can('accounts.view') || can('expenses.manage') || can('reports.view')): ?>
          <div class="nav-label">Accounts</div>
          <?php if (can('accounts.view')): ?><a href="<?= url('accounts/settlements') ?>"<?= $navActive('accounts/settlements') ?>><?= icon('wallet') ?>Staff Settlements</a><?php endif; ?>
          <?php if (can('expenses.manage')): ?><a href="<?= url('accounts/expenses') ?>"<?= $navActive('accounts/expenses') ?>><?= icon('money') ?>Expenses</a><?php endif; ?>
          <?php if (can('reports.view')): ?><a href="<?= url('reports') ?>"<?= $navActive('reports') ?>><?= icon('chart') ?>Reports</a><?php endif; ?>
        <?php endif; ?>
        <?php
        $masterLinks = [];
        foreach (MastersController::RESOURCES as $key => $res) {
            if (can($res['perm'])) {
                $masterLinks[$key] = $res;
            }
        }
        ?>
        <?php if ($masterLinks || can('users.view') || can('roles.manage') || can('shop.manage')): ?>
          <div class="nav-label">Setup</div>
          <?php if ($masterLinks): ?><a href="<?= url('masters', ['type' => array_key_first($masterLinks)]) ?>"<?= $navActive('masters') ?>><?= icon('layers') ?>Master Data</a><?php endif; ?>
          <?php if (can('users.view')): ?><a href="<?= url('staff') ?>"<?= $navActive('staff') ?>><?= icon('user') ?>Staff</a><?php endif; ?>
          <?php if (can('roles.manage')): ?><a href="<?= url('roles') ?>"<?= $navActive('roles') ?>><?= icon('shield') ?>Roles &amp; Permissions</a><?php endif; ?>
          <?php if (can('shop.manage') || can('sms.manage')): ?><a href="<?= url('settings') ?>"<?= $navActive('settings') ?>><?= icon('settings') ?>Shop Settings</a><?php endif; ?>
        <?php endif; ?>
        <div class="nav-label">Help</div>
        <a href="<?= url('help') ?>"<?= $navActive('help') ?>><?= icon('video') ?>Training Videos</a>
      <?php endif; ?>
      <?php if (Auth::isSuperadmin()): ?>
        <div class="nav-label">Platform</div>
        <a href="<?= url('admin') ?>"<?= $route === 'admin' || $route === 'admin/index' ? ' class="active"' : '' ?>><?= icon('activity') ?>Admin Dashboard</a>
        <a href="<?= url('updates') ?>"<?= $navActive('updates') ?>><?= icon('upload') ?>System Updates <span class="nav-ver">v<?= e(APP_VERSION) ?></span></a>
        <a href="<?= url('admin/shops') ?>"<?= $navActive('admin/shop') ?>><?= icon('store') ?>Shops</a>
        <a href="<?= url('admin/content') ?>"<?= $navActive('admin/content') ?>><?= icon('image') ?>Login Content</a>
        <a href="<?= url('admin/settings') ?>"<?= $navActive('admin/settings') ?>><?= icon('settings') ?>Platform Settings</a>
        <a href="<?= url('admin/backups') ?>"<?= $navActive('admin/backups') ?>><?= icon('database') ?>Backups</a>
        <a href="<?= url('admin/audit') ?>"<?= $navActive('admin/audit') ?>><?= icon('activity') ?>Audit Log</a>
        <?php if ($inShop && $isAdminArea): ?><a href="<?= url('dashboard') ?>"><?= icon('chevron-left') ?>Back to <?= e($shop['name']) ?></a><?php endif; ?>
      <?php endif; ?>
    </nav>
    <div class="sidebar-foot">v<?= e(APP_VERSION) ?> &middot; Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a></div>
  </aside>
  <div class="backdrop" data-nav-close></div>
  <div class="main">
    <?php if (Auth::isSuperadmin() && $inShop && !$isAdminArea): ?>
      <div class="context-bar"><?= icon('shield') ?> Superadmin support mode: viewing <b><?= e($shop['name']) ?></b>.
        <form method="post" action="<?= url('context/exit') ?>" style="margin-left:auto"><?= csrf_field() ?><button class="btn btn-sm">Exit shop</button></form></div>
    <?php elseif ($inShop && $state === 'trial' && !$isAdminArea): ?>
      <div class="trial-bar"><?= icon('clock') ?> Trial active until <b><?= dmy($shop['trial_ends_at']) ?></b>. Contact <?= POWERED_BY ?> to activate your subscription.</div>
    <?php endif; ?>
    <header class="topbar">
      <button class="menu-btn" data-nav-toggle aria-label="Menu"><?= icon('menu') ?></button>
      <div class="title"><?= e($title) ?></div>
      <div class="spacer"></div>
      <?php if ($inShop && !$isAdminArea && count($branches) > 1): ?>
        <form method="post" action="<?= url('context/branch') ?>" class="hide-sm">
          <?= csrf_field() ?>
          <select name="branch_id" class="input input-sm" onchange="this.form.submit()" title="Active branch" style="min-width:150px">
            <?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], Tenant::branchId()) ?>><?= e($b['name']) ?></option><?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
      <?php if (Auth::isSuperadmin()): ?>
        <a href="<?= url('updates') ?>" class="ver-chip" title="Installed version. Click to upload a system update (.zip)"><?= icon('upload') ?><span>v<?= e(APP_VERSION) ?></span><b class="hide-sm">Update</b></a>
      <?php endif; ?>
      <?php if ($inShop && !$isAdminArea && can('orders.add')): ?>
        <a href="<?= url('invoices/create') ?>" class="btn btn-accent btn-sm"><?= icon('plus') ?><span class="hide-sm">New Invoice</span></a>
      <?php endif; ?>
      <details class="dropdown">
        <summary class="user-chip"><span class="avatar"><?= e($initials) ?></span><span class="meta"><b><?= e($user['name']) ?></b><span><?= e(Auth::isSuperadmin() ? 'Superadmin' : (Tenant::membership()['role_name'] ?? 'Staff')) ?></span></span><?= icon('chevron-down') ?></summary>
        <div class="dropdown-menu">
          <div class="head"><b><?= e($user['name']) ?></b><div class="muted small"><?= e($user['email']) ?></div><?php if ($shop): ?><div class="small" style="margin-top:3px"><?= icon('store') ?> <?= e($shop['name']) ?></div><?php endif; ?></div>
          <a href="<?= url('profile') ?>"><?= icon('key') ?>Profile &amp; password</a>
          <?php if (count($memberShops = DB::all('SELECT s.id, s.name FROM shop_users su JOIN shops s ON s.id = su.shop_id WHERE su.user_id = ? AND su.status = "active" AND su.can_login = 1', [$user['id']])) > 1): ?>
            <?php foreach ($memberShops as $ms): if ((int)$ms['id'] === (int)($shop['id'] ?? 0)) continue; ?>
              <form method="post" action="<?= url('context/shop') ?>"><?= csrf_field() ?><input type="hidden" name="shop_id" value="<?= $ms['id'] ?>"><button><?= icon('store') ?>Switch to <?= e($ms['name']) ?></button></form>
            <?php endforeach; ?>
          <?php endif; ?>
          <form method="post" action="<?= url('auth/logout') ?>"><?= csrf_field() ?><button><?= icon('logout') ?>Sign out</button></form>
        </div>
      </details>
    </header>
    <main class="content">
      <?php foreach (take_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= icon($f['type'] === 'success' ? 'check' : 'alert') ?><div><?= e($f['message']) ?></div><button class="x" onclick="this.parentNode.remove()" aria-label="Close"><?= icon('x') ?></button></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
    <footer class="footer">
      <span>&copy; <?= date('Y') ?> <?= APP_NAME ?> &middot; Tailor Shop Management Software &middot; Version <?= e(APP_VERSION) ?></span>
      <span>Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a></span>
    </footer>
  </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
