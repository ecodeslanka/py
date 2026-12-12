<?php
$t = current_tenant(); $u = current_user(); $m = membership();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$nav = [];
$nav[] = ['Overview'];
$nav[] = ['/app', 'home', 'Dashboard', 'dashboard'];
if (($t['onboarding'] ?? '') && (jdec($t['onboarding'])['step'] ?? '') !== 'done' && can('settings')) $nav[] = ['/app/setup', 'rocket', 'Setup wizard', 'settings'];
$nav[] = ['/app/calendar', 'calendar', 'Calendar', 'calendar'];
$nav[] = ['/app/bookings', 'calendar-check', term('bookings', 'Bookings'), 'bookings.view_own'];
if (module_on('enquiries')) $nav[] = ['/app/enquiries', 'inbox', 'Enquiries', 'enquiries.view'];
if (module_on('quotations')) $nav[] = ['/app/quotations', 'file-text', 'Quotations', 'quotations.view'];
if (module_on('deliverables')) $nav[] = ['/app/deliverables', 'package', 'Deliverables', 'deliverables.view'];
if (module_on('walk_ins')) $nav[] = ['/app/waitlist', 'hourglass', 'Walk-ins & waitlist', 'waitlist.view'];
$nav[] = ['/app/customers', 'users', term('customers', 'Customers'), 'customers.view'];
if (module_on('payments')) $nav[] = ['/app/payments', 'credit-card', 'Payments', 'payments.view'];
$nav[] = ['Catalogue'];
if (module_on('services')) $nav[] = ['/app/services', is_industry('photography') ? 'camera' : 'scissors', term('services', 'Services'), 'services.view'];
if (module_on('services') && is_industry('photography')) $nav[] = ['/app/packages', 'package', 'Packages', 'services.view'];
if (module_on('staff')) $nav[] = ['/app/staff', 'user', term('staff_plural', 'Staff'), 'staff.view'];
if (module_on('resources')) $nav[] = ['/app/resources', 'box', 'Resources', 'resources.view'];
$nav[] = ['/app/availability', 'clock', 'Availability', 'availability.view'];
if (module_on('offers')) $nav[] = ['/app/offers', 'gift', 'Offers & vouchers', 'offers.view'];
$nav[] = ['Profile & pages'];
if (module_on('public_profile')) $nav[] = ['/app/profile', 'globe', 'Business profile', 'profile.edit'];
if (module_on('gallery')) $nav[] = ['/app/gallery', 'image', 'Gallery', 'profile.edit'];
if (module_on('contact_page')) $nav[] = ['/app/contact-page', 'mail', 'Contact page', 'profile.edit'];
if (module_on('reviews')) $nav[] = ['/app/reviews', 'star', 'Reviews', 'reviews.view'];
$nav[] = ['/app/share', 'share', 'Share & QR codes', 'profile.edit'];
$nav[] = ['Manage'];
if (module_on('notifications')) $nav[] = ['/app/notifications', 'bell', 'Notifications', 'notifications.view'];
if (module_on('reports')) $nav[] = ['/app/reports', 'bar-chart', 'Reports', 'reports.view'];
$nav[] = ['/app/team', 'shield', 'Team & roles', 'team'];
$nav[] = ['/app/settings', 'settings', 'Settings', 'settings'];
$nav[] = ['/app/billing', 'briefcase', 'Plan & billing', 'billing.view'];
$nav[] = ['/app/support', 'life-buoy', 'Support', 'support'];
$nav[] = ['/app/help', 'book', 'Help centre', 'help'];
$trialLeft = $t ? SubscriptionService::trialDaysLeft($t) : null;
?><!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'en') ?>"><head><?php include __DIR__ . '/head.php'; ?>
<title><?= e(($title ?? 'Dashboard') . ' · ' . ($t['name'] ?? 'MyTask')) ?></title>
<script src="<?= asset('vendor/qrcode.js') ?>" defer></script></head>
<body class="has-tabbar">
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><a href="<?= url('/app') ?>"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask"></a>
      <button class="btn btn-icon btn-ghost close-btn" data-sheet-close aria-label="Close menu"><?= icon('x') ?></button></div>
    <div class="tenant-card"><span class="avatar"><?= e(mb_strtoupper(mb_substr($t['name'] ?? 'M', 0, 1))) ?></span>
      <div class="grow"><div class="tenant-name"><?= e($t['name'] ?? '') ?></div><div class="tenant-sub"><?= e(ucfirst(tcfg('industry', ''))) ?> · <?= e(ROLE_LABELS[$m['role'] ?? ''] ?? '') ?></div></div></div>
    <nav>
      <?php foreach ($nav as $n): if (count($n) === 1): ?><div class="section"><?= e($n[0]) ?></div>
      <?php else: [$href, $ico, $label, $perm] = $n; if (!can($perm) && !can(str_replace('.view_own', '.view', $perm))) continue;
        $active = $href === '/app' ? $path === '/app' : str_starts_with($path, $href); ?>
        <a href="<?= url($href) ?>" class="<?= $active ? 'active' : '' ?>"><?= icon($ico) ?><?= e($label) ?></a>
      <?php endif; endforeach; ?>
      <?php if (is_super_admin()): ?><div class="section">Platform</div><a href="<?= url('/admin') ?>"><?= icon('shield') ?>Super Admin</a><?php endif; ?>
      <div class="section">Account</div>
      <form method="post" action="<?= url('/logout') ?>"><?= csrf_field() ?><button class="btn btn-block btn-ghost" style="justify-content:flex-start;color:#475569;font-weight:500"><?= icon('log-out') ?> Log out</button></form>
    </nav>
  </aside>
  <div class="sheet-backdrop" data-sheet-close></div>
  <div class="main">
    <?php if (!empty($m['impersonating'])): ?>
      <div class="impersonation"><span><?= icon('shield') ?> Support mode: viewing <?= e($t['name']) ?> as the owner. All actions are audited.</span>
        <form method="post" action="<?= url('/admin/stop-impersonating') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm">Exit support mode</button></form></div>
    <?php endif; ?>
    <?php if ($trialLeft !== null): ?><div class="trial-banner"><?= icon('gift') ?> Free trial: <strong><?= $trialLeft ?> day(s)</strong> left. <a href="<?= url('/app/billing') ?>">Choose a plan</a></div><?php endif; ?>
    <?php if (in_array($t['status'] ?? '', ['read_only', 'suspended'], true)): ?><div class="impersonation"><span><?= icon('alert') ?> Your plan has expired – the account is <?= e(str_replace('_', '-', $t['status'])) ?>. Your data is safe.</span> <a href="<?= url('/app/billing') ?>">Renew now</a></div><?php endif; ?>
    <header class="topbar">
      <?php if ($path !== '/app'): ?><a class="btn btn-icon btn-ghost back-btn" href="javascript:history.back()" aria-label="Back"><?= icon('chevron-left') ?></a><?php else: ?><button class="btn btn-icon btn-ghost menu-btn" aria-label="Menu"><?= icon('menu') ?></button><?php endif; ?>
      <div class="m-title"><?= e($title ?? 'Dashboard') ?></div>
      <form action="<?= url('/app/bookings') ?>" class="search-box"><?= icon('search') ?><input type="search" name="q" placeholder="Search bookings, customers, reference…" value="<?= e($_GET['q'] ?? '') ?>"></form>
      <div class="user-menu">
        <?php if (can('bookings.create')): ?><a class="btn btn-accent btn-sm btn-new" href="<?= url('/app/bookings/new') ?>"><?= icon('plus') ?> New <?= e(strtolower(term('booking', 'booking'))) ?></a><?php endif; ?>
        <?php $mine = rows('SELECT t.id, t.name FROM tenant_users tu JOIN tenants t ON t.id=tu.tenant_id WHERE tu.user_id=? AND tu.status="active" AND t.deleted_at IS NULL', [$u['id']]);
        if (count($mine) > 1): ?>
          <form method="post" action="<?= url('/switch-business') ?>" class="inline hide-m"><?= csrf_field() ?><select name="tenant_id" onchange="this.form.submit()" style="margin:0;min-height:38px">
            <?php foreach ($mine as $b): ?><option value="<?= $b['id'] ?>" <?= selected($b['id'], $t['id']) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></form>
        <?php endif; ?>
        <?php if (module_on('notifications') && can('notifications.view')): ?><a class="btn btn-icon btn-ghost hide-m" href="<?= url('/app/notifications/logs') ?>" aria-label="Messages"><?= icon('bell') ?></a><?php endif; ?>
        <span class="avatar" title="<?= e($u['name']) ?>"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <form method="post" action="<?= url('/logout') ?>" class="inline hide-m"><?= csrf_field() ?><button class="btn btn-icon btn-ghost" aria-label="Log out" title="Log out"><?= icon('log-out') ?></button></form>
      </div>
    </header>
    <main class="content">
      <?php foreach (flashes() as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?>"><?= icon(['success' => 'check-circle', 'error' => 'alert', 'warn' => 'alert'][$type] ?? 'info') ?><span class="grow"><?= e($msg) ?></span></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<?php $tab = fn($h) => ($h === '/app' ? $path === '/app' : str_starts_with($path, $h)) ? 'on' : '';
$second = module_on('enquiries') && can('enquiries.view') ? ['/app/enquiries', 'inbox', 'Enquiries'] : ['/app/customers', 'users', term('customers', 'Customers')]; ?>
<nav class="tabbar" aria-label="Main">
  <a href="<?= url('/app') ?>" class="<?= $tab('/app') ?>"><?= icon('home') ?>Home</a>
  <a href="<?= url('/app/calendar') ?>" class="<?= $tab('/app/calendar') ?>"><?= icon('calendar') ?>Calendar</a>
  <?php if (can('bookings.create')): ?><a href="<?= url('/app/bookings/new') ?>" class="tab-fab" aria-label="New booking"><span class="fab-circle"><?= icon('plus') ?></span></a>
  <?php else: ?><a href="<?= url('/app/bookings') ?>" class="<?= $tab('/app/bookings') ?>"><?= icon('calendar-check') ?><?= e(term('bookings', 'Bookings')) ?></a><?php endif; ?>
  <?php if (can($second[0] === '/app/enquiries' ? 'enquiries.view' : 'customers.view')): ?><a href="<?= url($second[0]) ?>" class="<?= $tab($second[0]) ?>"><?= icon($second[1]) ?><?= e($second[2]) ?></a>
  <?php else: ?><a href="<?= url('/app/bookings') ?>" class="<?= $tab('/app/bookings') ?>"><?= icon('calendar-check') ?><?= e(term('bookings', 'Bookings')) ?></a><?php endif; ?>
  <button type="button" class="menu-btn" aria-label="More"><?= icon('grid') ?>More</button>
</nav>
</body></html>
