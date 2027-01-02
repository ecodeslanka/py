<?php
function icon(string $n, int $s = 20): string
{
    $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M8 13h8M8 17h5"/>',
        'quote' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M9 14l2 2 4-4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 4a4 4 0 0 1 0 8M22 21a6 6 0 0 0-4-5.6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0 5 5L22 14l-8 8-2.3-2.3a4 4 0 0 0-5-5L3 11l8-8z" transform="scale(.9) translate(1 1)"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'sms' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M6 6l1 15h10l1-15"/>',
        'print' => '<path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'contract' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/><path d="m15 17 1.5 1.5L19 16"/>',
        'refresh' => '<path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'more' => '<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
        'snow' => '<path d="M12 2v20M4.9 4.9l14.2 14.2M2 12h20M4.9 19.1 19.1 4.9"/><path d="m9 4 3 2 3-2M9 20l3-2 3 2M4 9l2 3-2 3M20 9l-2 3 2 3"/>',
        'money' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'in' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M5 21h14"/>',
        'out' => '<path d="M12 21V9M7 14l5-5 5 5"/><path d="M5 3h14"/>',
        'store' => '<path d="M3 9 4.5 4h15L21 9"/><path d="M3 9h18v1.5a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 13v8h14v-8"/><path d="M10 21v-5h4v5"/>',
        'crown' => '<path d="M3 7l4.5 4L12 4l4.5 7L21 7l-2 12H5z"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M5 21h14"/>',
        'play' => '<path d="M6 4l14 8-14 8z"/>',
        'pause' => '<path d="M7 4h3v16H7zM14 4h3v16h-3z"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6M12 17h.01"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
        'truck' => '<path d="M2 6h12v10H2zM14 10h4l3 3v3h-7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'wallet' => '<path d="M20 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-2"/><path d="M14 10h7v5h-7a2.5 2.5 0 0 1 0-5z"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13L22 12v7a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-7z"/>',
        'tool' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.2L3 17.8V21h3.2l6.3-6.3a4 4 0 0 0 5.2-5.4l-2.6 2.6-2.5-.6-.6-2.5z"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10 21v-3h4v3"/>',
        'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function nav_items(): array
{
    if (is_super()) {
        return [
            ['super', 'super', 'Overview', 'home'],
            ['super-shops', 'super/shops', 'Shops', 'store'],
            ['super-add', 'super/add', 'Add Shop', 'plus'],
            ['super-log', 'super/log', 'Activity Log', 'clock'],
            ['_sep', '', 'Platform', ''],
            ['super-settings', 'super/settings', 'Platform Settings', 'settings'],
            ['super-update', 'super/update', 'System Update', 'download'],
            ['profile', 'profile', 'My Account', 'user'],
            ['manual', 'manual', 'User Manual', 'help'],
        ];
    }
    $n = [
        ['dashboard', '', 'Dashboard', 'home'],
        ['invoices/new', 'invoices/new', 'New Invoice', 'plus'],
        ['invoices', 'invoices', 'Invoices', 'file'],
        ['quotations', 'quotations', 'Quotations', 'quote'],
        ['jobs', 'jobs', 'Jobs', 'briefcase'],
        ['thirdparty', 'thirdparty', 'Third-party Outstanding', 'building'],
        ['agreements', 'agreements', 'Agreements', 'contract'],
        ['calendar', 'calendar', 'Calendar', 'calendar'],
        ['customers', 'customers', 'Customers', 'users'],
        ['items', 'items', 'Items & Stock', 'box'],
        ['spareparts', 'spareparts', 'Spare Parts', 'tool'],
        ['grn', 'grn', 'GRN / Purchases', 'inbox'],
        ['suppliers', 'suppliers', 'Suppliers', 'truck'],
        ['stock', 'stock', 'Inventory Log', 'layers'],
        ['services', 'services', 'AC Services', 'wrench'],
        ['claims', 'claims', 'Warranty Claims', 'alert'],
        ['warranty-check', 'warranty-check', 'Warranty Check', 'shield'],
        ['accounts', 'accounts', 'Accounts', 'wallet'],
        ['expenses', 'accounts/expenses', 'Expenses', 'money'],
        ['petty', 'accounts/petty', 'Petty Cash', 'card'],
        ['reports', 'reports', 'Reports', 'chart'],
    ];
    if (is_admin()) {
        $n[] = ['_sep', '', 'Administration', ''];
        $n[] = ['settings', 'settings', 'Shop Settings', 'settings'];
        $n[] = ['users', 'users', 'Users', 'user'];
        $n[] = ['item-masters', 'items/types', 'Item Types & Units', 'tag'];
        $n[] = ['third-parties', 'jobs/companies', 'Third-party Companies', 'building'];
        $n[] = ['warranties', 'warranties', 'Warranty Types', 'shield'];
        $n[] = ['sms', 'sms', 'SMS Settings', 'sms'];
        $n[] = ['subscription', 'subscription', 'Subscription', 'card'];
    }
    $n[] = ['_sep', '', 'Help', ''];
    $n[] = ['manual', 'manual', 'User Manual / උපදෙස්', 'help'];
    // user roles: drop the pages this user may not open (and separators left empty)
    $n = array_values(array_filter($n, fn($x) => $x[0][0] === '_' || perm_link_ok($x[1])));
    $n = array_values(array_filter($n, fn($x, $k) => $x[0] !== '_sep' || (isset($n[$k + 1]) && $n[$k + 1][0] !== '_sep'), ARRAY_FILTER_USE_BOTH));
    return $n;
}

/** <head> tags shared by every app page: mobile viewport, PWA manifest, icons */
function app_head(string $title): void
{
    $name = tenant_id() ? setting('shop_name', 'AC Shop') : platform_setting('platform_name', 'AC Shop Cloud');
    ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b5cab" media="(max-width: 1023px)">
<meta name="theme-color" content="#ffffff" media="(min-width: 1024px)">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(mb_strimwidth($name, 0, 20)) ?>">
<meta name="format-detection" content="telephone=no">
<title><?= e($title) ?> · <?= e($name) ?></title>
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= asset('assets/icons/icon-192.png') ?>">
<link rel="apple-touch-icon" href="<?= asset('assets/icons/apple-touch-icon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
<script>try { document.documentElement.dataset.lang = localStorage.getItem('lang') || 'si'; } catch (e) { document.documentElement.dataset.lang = 'si'; }</script>
<script>window.APP_BASE = <?= json_encode(base_path()) ?>; window.CSRF = <?= json_encode(csrf_token()) ?>; window.CURRENCY = <?= json_encode(setting('currency', 'Rs.')) ?>;</script>
<?php
}

/** Full-screen sign-in style page (login, register, expired) */
function auth_page_start(string $title): void
{
    ?>
<!doctype html>
<html lang="en">
<head><?php app_head($title); ?></head>
<body class="auth">
<div class="login-wrap">
<?php
}
function auth_page_end(): void
{
    ?>
<?= powered_by('light') ?>
</div>
<script src="<?= asset('assets/app.js') ?>"></script>
</body>
</html>
<?php
}

/** "Powered by ECODES IT SOLUTIONS" credit */
function powered_by(string $cls = ''): string
{
    return '<div class="powered ' . e($cls) . '">Powered by <a href="https://ecodes.lk" target="_blank" rel="noopener"><b>ECODES IT SOLUTIONS</b></a></div>';
}

/** Trial / renewal reminder strip shown to shop users */
function subscription_banner(): string
{
    $t = tenant();
    if (!$t || is_super()) return '';
    $left = tenant_days_left($t);
    $st = tenant_state($t);
    $link = is_admin() ? ' <a href="' . e(url('subscription')) . '">Details</a>' : '';
    if ($st === 'trial') {
        $cls = $left !== null && $left <= 3 ? 'warn' : '';
        $txt = $left === null ? 'Free trial' : ($left === 0 ? 'Your free trial ends <b>today</b>' : 'Free trial · <b>' . $left . '</b> day' . ($left == 1 ? '' : 's') . ' left');
        return '<div class="sub-strip ' . $cls . '">' . icon('clock', 16) . '<span>' . $txt . '.' . $link . '</span></div>';
    }
    if ($st === 'active' && $left !== null && $left <= 7) {
        return '<div class="sub-strip warn">' . icon('clock', 16) . '<span>Subscription renews in <b>' . $left . '</b> day' . ($left == 1 ? '' : 's') . ' (' . fdate($t['expires_on']) . ').' . $link . '</span></div>';
    }
    return '';
}

function layout_start(string $title, string $active = '', array $opt = []): void
{
    $u = user();
    $super = is_super();
    $nc = $u ? notif_counts() : ['total' => 0];
    $logo = $super ? '' : setting('logo');
    $shop = $super ? platform_setting('platform_name', 'AC Shop Cloud') : setting('shop_name', 'AC Shop');
    $tag = $super ? 'Super Admin' : setting('tagline', 'Management System');
    $back = $opt['back'] ?? null;
    ?>
<!doctype html>
<html lang="en">
<head><?php app_head($title); ?></head>
<body class="<?= $super ? 'is-super' : '' ?>">
<div class="progress" id="progress"></div>
<?php if (impersonating()): ?>
  <form class="imp-bar" method="post" action="<?= e(url('super/return')) ?>"><?= csrf_field() ?><?= icon('eye', 16) ?><span>Viewing <b><?= e($shop) ?></b> as super admin</span><button class="btn sm">Back to Super Admin</button></form>
<?php endif; ?>
<div class="shell">
  <aside class="side" id="side">
    <div class="brand">
      <?php if ($logo): ?><img src="<?= e(url($logo)) ?>" alt=""><?php else: ?><span class="brand-ic"><?= icon($super ? 'crown' : 'snow', 22) ?></span><?php endif; ?>
      <div><b><?= e($shop) ?></b><small><?= e($tag) ?></small></div>
      <button class="icon-btn only-m" data-close-side aria-label="Close menu"><?= icon('x') ?></button>
    </div>
    <nav class="nav">
      <?php foreach (nav_items() as [$key, $href, $label, $ic]):
        if ($key === '_sep') { echo '<div class="nav-sep">' . e($label) . '</div>'; continue; } ?>
        <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span>
          <?php if ($key === 'services' && ($nc['overdue'] + $nc['today']) > 0): ?><em class="pill red"><?= $nc['overdue'] + $nc['today'] ?></em><?php endif; ?>
          <?php if ($key === 'claims' && ($nc['claims'] ?? 0) > 0): ?><em class="pill amber"><?= $nc['claims'] ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <button class="nav-install" id="installBtn" hidden><?= icon('download') ?><span>Install app</span></button>
    </nav>
    <div class="side-foot">
      <a href="<?= e(url('profile')) ?>" class="me"><span class="avatar"><?= e(strtoupper(substr($u['username'] ?? '?', 0, 1))) ?></span><span><b><?= e($u['full_name'] ?: $u['username']) ?></b><small><?= e($super ? 'Super admin' : ucfirst($u['user_type'])) ?></small></span></a>
      <a href="<?= e(url('logout')) ?>" class="icon-btn" title="Logout"><?= icon('logout') ?></a>
    </div>
    <?= powered_by('in-menu') ?>
  </aside>
  <div class="scrim" data-close-side></div>

  <main class="main">
    <header class="topbar">
      <?php if ($back): ?>
        <a class="icon-btn only-m" href="<?= e(url($back)) ?>" aria-label="Back"><?= icon('arrow-left') ?></a>
      <?php else: ?>
        <button class="icon-btn only-m" data-open-side aria-label="Menu"><?= icon('menu') ?></button>
      <?php endif; ?>
      <h1><?= e($title) ?></h1>
      <div class="top-actions">
        <?php if ($super): ?>
          <a class="btn primary only-d" href="<?= e(url('super/add')) ?>"><?= icon('plus', 18) ?> Add Shop</a>
        <?php else: ?>
          <a class="icon-btn" href="<?= e(url('warranty-check')) ?>" title="Warranty check"><?= icon('search') ?></a>
          <a class="icon-btn bell" href="<?= e(url('notifications')) ?>" title="Notifications"><?= icon('bell') ?><?php if ($nc['total'] > 0): ?><i><?= $nc['total'] > 99 ? '99+' : $nc['total'] ?></i><?php endif; ?></a>
          <a class="btn primary only-d" href="<?= e(url('invoices/new')) ?>"><?= icon('plus', 18) ?> New Invoice</a>
        <?php endif; ?>
      </div>
    </header>
    <?= subscription_banner() ?>
    <div class="content">
      <?php foreach (take_flashes() as [$t, $m]): ?>
        <div class="flash <?= e($t) ?>"><?= e($m) ?><button data-dismiss aria-label="Dismiss">×</button></div>
      <?php endforeach; ?>
<?php
}

function layout_end(string $active = ''): void
{
    $nc = notif_counts();
    $tabs = is_super() ? [
        ['super', 'super', 'Overview', 'home'],
        ['super-shops', 'super/shops', 'Shops', 'store'],
        ['_new', 'super/add', '', 'plus'],
        ['super-settings', 'super/settings', 'Settings', 'settings'],
        ['_more', '#', 'More', 'more'],
    ] : [
        ['dashboard', '', 'Home', 'home'],
        ['invoices', 'invoices', 'Invoices', 'file'],
        ['_new', 'invoices/new', '', 'plus'],
        ['services', 'services', 'Services', 'wrench'],
        ['_more', '#', 'More', 'more'],
    ];
    $tabs = array_values(array_filter($tabs, fn($t) => $t[0] === '_more' || perm_link_ok($t[1])));
    $tabKeys = array_column($tabs, 0);
    $pd = perm_denied_paths();
    ?>
      <?= powered_by() ?>
    </div>
  </main>
</div>
<nav class="tabbar">
  <?php foreach ($tabs as [$key, $href, $label, $ic]):
    if ($key === '_new') { echo '<a class="fab" href="' . e(url($href)) . '" aria-label="New">' . icon('plus', 26) . '</a>'; continue; }
    if ($key === '_more') { echo '<button data-open-side class="' . (!in_array($active, $tabKeys, true) ? 'on' : '') . '">' . icon($ic, 22) . '<span>More</span></button>'; continue; } ?>
    <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'on' : '' ?>"><?= icon($ic, 22) ?><span><?= e($label) ?></span>
      <?php if ($key === 'services' && ($nc['overdue'] + $nc['today']) > 0): ?><i><?= $nc['overdue'] + $nc['today'] ?></i><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
<script src="<?= asset('assets/app.js') ?>"></script>
<?php if ($pd): ?>
<script>/* user role: hide links, buttons and forms this user may not use */
(function (P) {
  var base = (window.APP_BASE || '').replace(/\/$/, '');
  function m(path, p) { if (p.slice(-1) === '$') return path === p.slice(0, -1); if (path === p.replace(/\/$/, '')) return true; if (path.indexOf(p) !== 0) return false; return p.slice(-1) === '/' || path.charAt(p.length) === '/' || path.length === p.length; }
  function best(path, list) { var l = -1; list.forEach(function (p) { if (m(path, p) && p.length > l) l = p.length; }); return l; }
  function bad(u) { if (!u || u.charAt(0) === '#' || /^(tel|mailto|javascript):/.test(u)) return false; var a = document.createElement('a'); a.href = u; if (a.origin !== location.origin) return false;
    var path = a.pathname.replace(base, '').replace(/^\/+|\/+$/g, ''); if (!path) return false; var d = best(path, P.deny); return d >= 0 && d >= best(path, P.allow); }
  document.querySelectorAll('a[href]').forEach(function (a) { if (bad(a.getAttribute('href'))) a.remove(); });
  document.querySelectorAll('form[action]').forEach(function (f) { if (bad(f.getAttribute('action'))) f.remove(); });
  document.querySelectorAll('button[formaction]').forEach(function (b) { if (bad(b.getAttribute('formaction'))) b.remove(); });
})(<?= json_encode($pd) ?>);
</script>
<?php endif; ?>
</body>
</html>
<?php
}

/** Small delete button (POST form with confirm) */
function delete_btn(string $action, string $label = '', string $confirm = 'Delete this record? This cannot be undone.'): string
{
    return '<form method="post" action="' . e(url($action)) . '" class="inline" data-confirm="' . e($confirm) . '">' . csrf_field() .
        '<button class="btn sm danger ghost" title="Delete">' . icon('trash', 16) . ($label ? ' ' . e($label) : '') . '</button></form>';
}

function status_badge(string $s): string
{
    $map = ['pending' => 'amber', 'done' => 'green', 'cancelled' => 'grey', 'open' => 'red', 'in_progress' => 'amber', 'resolved' => 'green', 'rejected' => 'grey',
        'paid' => 'green', 'partial' => 'amber', 'unpaid' => 'red', 'in_stock' => 'green', 'sold' => 'blue', 'removed' => 'grey', 'active' => 'green', 'expired' => 'red', 'trial' => 'blue', 'suspended' => 'grey', 'overdue' => 'red', 'today' => 'blue'];
    return '<span class="badge ' . ($map[$s] ?? 'grey') . '">' . e(ucwords(str_replace('_', ' ', $s))) . '</span>';
}
function pay_status(array $inv): string
{
    if ($inv['doc_type'] === 'quotation') return '<span class="badge grey">Quotation</span>';
    if ((float)$inv['balance'] <= 0.001) return status_badge('paid');
    return (float)$inv['paid'] > 0 ? status_badge('partial') : status_badge('unpaid');
}
