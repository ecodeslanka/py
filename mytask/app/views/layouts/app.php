<?php
$t = current_tenant(); $u = current_user(); $m = membership();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$nav = [];
$nav[] = ['Overview'];
$nav[] = ['/app', '🏠', 'Dashboard', 'dashboard'];
if (($t['onboarding'] ?? '') && (jdec($t['onboarding'])['step'] ?? '') !== 'done' && can('settings')) $nav[] = ['/app/setup', '🚀', 'Setup wizard', 'settings'];
$nav[] = ['/app/calendar', '📅', 'Calendar', 'calendar'];
$nav[] = ['/app/bookings', '🗓️', term('bookings', 'Bookings'), 'bookings.view_own'];
if (module_on('enquiries')) $nav[] = ['/app/enquiries', '📨', 'Enquiries', 'enquiries.view'];
if (module_on('quotations')) $nav[] = ['/app/quotations', '🧾', 'Quotations', 'quotations.view'];
if (module_on('deliverables')) $nav[] = ['/app/deliverables', '📦', 'Deliverables', 'deliverables.view'];
if (module_on('walk_ins')) $nav[] = ['/app/waitlist', '⏳', 'Walk-ins & waitlist', 'waitlist.view'];
$nav[] = ['/app/customers', '👥', term('customers', 'Customers'), 'customers.view'];
if (module_on('payments')) $nav[] = ['/app/payments', '💳', 'Payments', 'payments.view'];
$nav[] = ['Catalogue'];
if (module_on('services')) $nav[] = ['/app/services', '✂️', term('services', 'Services'), 'services.view'];
if (module_on('staff')) $nav[] = ['/app/staff', '🧑‍💼', term('staff_plural', 'Staff'), 'staff.view'];
if (module_on('resources')) $nav[] = ['/app/resources', '🪑', 'Resources', 'resources.view'];
$nav[] = ['/app/availability', '🕘', 'Availability', 'availability.view'];
if (module_on('offers')) $nav[] = ['/app/offers', '🎁', 'Offers & vouchers', 'offers.view'];
$nav[] = ['Profile & pages'];
if (module_on('public_profile')) $nav[] = ['/app/profile', '🌐', 'Business profile', 'profile.edit'];
if (module_on('gallery')) $nav[] = ['/app/gallery', '🖼️', 'Gallery', 'profile.edit'];
if (module_on('contact_page')) $nav[] = ['/app/contact-page', '✉️', 'Contact page', 'profile.edit'];
if (module_on('reviews')) $nav[] = ['/app/reviews', '⭐', 'Reviews', 'reviews.view'];
$nav[] = ['/app/share', '🔗', 'Share & QR codes', 'profile.edit'];
$nav[] = ['Manage'];
if (module_on('notifications')) $nav[] = ['/app/notifications', '🔔', 'Notifications', 'notifications.view'];
if (module_on('reports')) $nav[] = ['/app/reports', '📊', 'Reports', 'reports.view'];
$nav[] = ['/app/team', '🔐', 'Team & roles', 'team'];
$nav[] = ['/app/settings', '⚙️', 'Settings', 'settings'];
$nav[] = ['/app/billing', '💼', 'Plan & billing', 'billing.view'];
$nav[] = ['/app/support', '🛟', 'Support', 'support'];
$nav[] = ['/app/help', '📚', 'Help centre', 'help'];
$trialLeft = $t ? SubscriptionService::trialDaysLeft($t) : null;
?><!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'en') ?>"><head><?php include __DIR__ . '/head.php'; ?>
<title><?= e(($title ?? 'Dashboard') . ' · ' . ($t['name'] ?? 'MyTask')) ?></title>
<script src="<?= asset('vendor/qrcode.js') ?>" defer></script></head>
<body>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="<?= url('/app') ?>"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask"></a>
    <div class="tenant-name"><?= e($t['name'] ?? '') ?></div>
    <div class="tenant-sub"><?= e(ucfirst(tcfg('industry', ''))) ?> · <?= e(ROLE_LABELS[$m['role'] ?? ''] ?? '') ?></div>
    <nav>
      <?php foreach ($nav as $n): if (count($n) === 1): ?><div class="section"><?= e($n[0]) ?></div>
      <?php else: [$href, $ico, $label, $perm] = $n; if (!can($perm) && !can(str_replace('.view_own', '.view', $perm))) continue;
        $active = $href === '/app' ? $path === '/app' : str_starts_with($path, $href); ?>
        <a href="<?= url($href) ?>" class="<?= $active ? 'active' : '' ?>"><span class="ico"><?= $ico ?></span><?= e($label) ?></a>
      <?php endif; endforeach; ?>
      <?php if (is_super_admin()): ?><div class="section">Platform</div><a href="<?= url('/admin') ?>"><span class="ico">🛡️</span>Super Admin</a><?php endif; ?>
    </nav>
  </aside>
  <div class="main">
    <?php if (!empty($m['impersonating'])): ?>
      <div class="impersonation">🛡️ Support mode: you are viewing <?= e($t['name']) ?> as the owner. All actions are audited.
        <form method="post" action="<?= url('/admin/stop-impersonating') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm">Exit support mode</button></form></div>
    <?php endif; ?>
    <?php if ($trialLeft !== null): ?><div class="trial-banner">🎁 Free trial: <strong><?= $trialLeft ?> day(s)</strong> remaining. <a href="<?= url('/app/billing') ?>">Choose a plan</a></div><?php endif; ?>
    <?php if (in_array($t['status'] ?? '', ['read_only', 'suspended'], true)): ?><div class="impersonation">⚠️ Your plan has expired – the account is <?= e(str_replace('_', '-', $t['status'])) ?>. Your data is safe. <a href="<?= url('/app/billing') ?>">Renew now</a></div><?php endif; ?>
    <header class="topbar">
      <button class="btn btn-sm menu-btn" aria-label="Menu">☰</button>
      <form action="<?= url('/app/bookings') ?>" class="grow" style="max-width:380px"><input type="search" name="q" placeholder="Search bookings, customers, reference…" value="<?= e($_GET['q'] ?? '') ?>" style="margin:0"></form>
      <div class="user-menu">
        <?php if (can('bookings.create')): ?><a class="btn btn-accent btn-sm" href="<?= url('/app/bookings/new') ?>">+ New <?= e(strtolower(term('booking', 'booking'))) ?></a><?php endif; ?>
        <?php $mine = rows('SELECT t.id, t.name FROM tenant_users tu JOIN tenants t ON t.id=tu.tenant_id WHERE tu.user_id=? AND tu.status="active" AND t.deleted_at IS NULL', [$u['id']]);
        if (count($mine) > 1): ?>
          <form method="post" action="<?= url('/switch-business') ?>" class="inline"><?= csrf_field() ?><select name="tenant_id" onchange="this.form.submit()" style="margin:0;padding:.3rem">
            <?php foreach ($mine as $b): ?><option value="<?= $b['id'] ?>" <?= selected($b['id'], $t['id']) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></form>
        <?php endif; ?>
        <span class="avatar" title="<?= e($u['name']) ?>"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <form method="post" action="<?= url('/logout') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm">Logout</button></form>
      </div>
    </header>
    <main class="content">
      <?php foreach (flashes() as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
</body></html>
