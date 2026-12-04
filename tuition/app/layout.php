<?php
// Page layout: desktop sidebar + mobile app bar / bottom navigation.

function icon(string $name, int $size = 20): string
{
    $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'scan' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8M22 21c0-3-2-5-4-5.5"/>',
        'check' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
        'layers' => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'grad' => '<path d="M22 10 12 5 2 10l10 5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M8 17V11M13 17V7M18 17v-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 17h4v4h-4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4M14 14h4"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
        'sms' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'money' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'switch' => '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'print' => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'phone' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'teacher' => '<circle cx="12" cy="7" r="4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/><path d="M12 11v4"/>',
        'whatsapp' => '<path d="M3 21l1.6-4.7A8.5 8.5 0 1 1 8 19.6z"/>',
    ];
    return '<svg class="ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

function nav_items(): array
{
    if (is_super() && !iid()) {
        return [
            ['super', 'Institutes', 'home', true],
            ['super-institute', 'New institute', 'plus', true],
            ['audit', 'Audit log', 'eye', true],
            ['super-settings', 'Platform settings', 'settings', true],
        ];
    }
    return [
        ['dashboard', 'Dashboard', 'home', can('dashboard.view')],
        ['scan', 'Quick Attendance', 'scan', can('attendance.scan')],
        ['attendance', 'Attendance & Payments', 'check', can('attendance.mark')],
        ['students', 'Students', 'users', can('students.view')],
        ['classes', 'Classes', 'book', can('classes.view')],
        ['grades', 'Grades', 'layers', can('grades.view')],
        ['subjects', 'Subjects', 'grad', can('subjects.view')],
        ['teachers', 'Teachers', 'teacher', can('teachers.view')],
        ['assign-qr', 'Assign QR Cards', 'qr', can('qr.assign')],
        ['id-cards', 'ID Cards & Print', 'card', can_any(['idcards.print', 'idcards.design'])],
        ['reports', 'Reports', 'chart', can_any(['reports.overview', 'reports.attendance', 'reports.payments', 'reports.unpaid', 'reports.classes'])],
        ['audit', 'Audit Log', 'eye', can('audit.view')],
        ['users', 'Users & Roles', 'user', can_any(['users.view', 'roles.manage'])],
        ['sms-log', 'SMS Log', 'sms', can('sms.log')],
        ['settings', 'Settings', 'settings', can_any(['settings.institute', 'settings.fees', 'settings.sms'])],
    ];
}

function app_name(): string
{
    return iid() ? (string)setting('inst_name') : (string)setting('platform_name');
}

function layout_start(string $title, string $active = '', array $opts = []): void
{
    $inst = app_name();
    $logo = iid() ? logo_url() : '';
    $user = current_user();
    $bare = !empty($opts['bare']);
    $back = $opts['back'] ?? null;
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#4f46e5">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e($inst) ?>">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<meta name="base-url" content="<?= e(BASE) ?>">
<title><?= e($title) ?> · <?= e($inst) ?></title>
<link rel="manifest" href="<?= url('manifest.webmanifest') ?>">
<link rel="icon" href="<?= $logo ?: url('assets/icons/icon-192.png') ?>">
<link rel="apple-touch-icon" href="<?= url('assets/icons/icon-192.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('vendor/select2.min.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script src="<?= asset('vendor/jquery.min.js') ?>"></script>
<script src="<?= asset('vendor/select2.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($opts['head'] ?? [] as $h) echo $h; ?>
</head>
<body class="<?= $bare ? 'bare' : 'with-nav' ?> <?= e($opts['body_class'] ?? '') ?>">
<?php if (!$bare): ?>
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php else: ?><div class="brand-mark"><?= e(initials($inst)) ?></div><?php endif; ?>
        <div><strong><?= e($inst) ?></strong><small><?= is_super() && !iid() ? 'Super admin' : e(($user['role_name'] ?? '') ?: 'Class Manager') ?></small></div>
    </div>
    <nav>
        <?php foreach (nav_items() as [$r, $label, $ic, $ok]): if (!$ok) continue; ?>
            <a href="<?= url($r) ?>" class="<?= $active === $r ? 'active' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-foot">
        <button type="button" class="install-btn hidden" data-install><?= icon('download') ?><span>Install App</span></button>
        <a href="<?= url('account') ?>" class="<?= $active === 'account' ? 'active' : '' ?>"><?= icon('user') ?><span><?= e($user['name'] ?? 'Account') ?></span></a>
        <a href="<?= url('logout') ?>"><?= icon('logout') ?><span>Logout</span></a>
    </div>
</aside>
<div class="scrim" id="scrim"></div>
<?php if (is_super() && iid()): ?>
<div class="super-bar"><span>👑 Super admin · managing <b><?= e(setting('inst_name')) ?></b></span><a href="<?= url('super-exit') ?>">Exit to super admin</a></div>
<?php endif; ?>
<header class="appbar">
    <?php if ($back): ?>
        <a class="icon-btn" href="<?= url($back) ?>" aria-label="Back"><svg class="ico" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg></a>
    <?php else: ?>
        <button class="icon-btn menu-toggle" type="button" id="menuToggle" aria-label="Menu"><?= icon('menu', 22) ?></button>
    <?php endif; ?>
    <h1><?= e($title) ?></h1>
    <div class="appbar-actions">
        <button type="button" class="icon-btn install-btn hidden" data-install aria-label="Install app"><?= icon('download') ?></button>
        <?php if (can('attendance.scan') && iid()): ?><a class="icon-btn" href="<?= url('scan') ?>" aria-label="Scan"><?= icon('qr') ?></a><?php endif; ?>
    </div>
</header>
<?php endif; ?>
<main class="<?= $bare ? '' : 'content' ?>">
<?php foreach (take_flashes() as [$t, $m]): ?>
    <div class="alert alert-<?= e($t) ?>" data-autohide><?= e($m) ?></div>
<?php endforeach; ?>
<?php
}

function layout_end(array $scripts = []): void
{
    $bare = !(current_user()) || defined('BARE_LAYOUT');
    ?>
</main>
<?php if (current_user() && !defined('BARE_LAYOUT')): ?>
<nav class="bottom-nav">
    <?php
    $bn = (is_super() && !iid())
        ? [['super', 'Institutes', 'home', true], ['super-institute', 'New', 'plus', true], ['audit', 'Audit', 'eye', true]]
        : [['dashboard', 'Home', 'home', can('dashboard.view')], ['students', 'Students', 'users', can('students.view')], ['scan', 'Scan', 'scan', can('attendance.scan')],
           ['attendance', 'Mark', 'check', can('attendance.mark')], ['reports', 'Reports', 'chart', can_any(['reports.overview', 'reports.attendance', 'reports.payments', 'reports.unpaid', 'reports.classes'])]];
    foreach ($bn as [$r, $l, $i, $ok]): if (!$ok) continue; ?>
        <a href="<?= url($r) ?>" class="<?= (defined('ROUTE') && ROUTE === $r) ? 'active' : '' ?> <?= $r === 'scan' ? 'fab-nav' : '' ?>"><span class="bn-ico"><?= icon($i, 22) ?></span><span><?= $l ?></span></a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
<div class="install-banner hidden" id="installBanner">
    <div class="ib-ico"><img src="<?= url('assets/icons/icon-192.png') ?>" alt=""></div>
    <div class="ib-text"><strong>Install <?= e(app_name()) ?></strong><small id="installHint">Add the app to your home screen for a full-screen experience.</small></div>
    <button class="btn btn-sm" data-install>Install</button>
    <button class="icon-btn" id="installClose" aria-label="Close"><?= icon('x', 18) ?></button>
</div>
<div class="modal" id="iosModal" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><h3>Install on iPhone / iPad</h3><button class="icon-btn" data-close><?= icon('x') ?></button></div>
        <ol class="steps">
            <li>Open this page in <b>Safari</b>.</li>
            <li>Tap the <b>Share</b> button <span class="kbd">⬆︎</span> at the bottom (or top on iPad).</li>
            <li>Scroll down and tap <b>Add to Home Screen</b> <span class="kbd">＋</span>.</li>
            <li>Tap <b>Add</b>. The app icon appears on your home screen.</li>
        </ol>
    </div>
</div>
<div class="toast-wrap" id="toasts"></div>
<?php foreach ($scripts as $s) echo $s; ?>
</body>
</html>
<?php
}

/** Shared payment modal used by scan, attendance and student pages. */
function pay_modal(): string
{
    ob_start(); ?>
<div class="modal" id="payModal" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><div><h3>Record payment</h3><div class="muted small" data-pay-title></div></div><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
        <form>
            <input type="hidden" name="student_id"><input type="hidden" name="pay_type"><input type="hidden" name="class_id"><input type="hidden" name="month">
            <div class="field mb"><label>Amount (Rs.)</label><input type="number" name="amount" step="0.01" min="0" required inputmode="decimal" style="font-size:22px;font-weight:800"></div>
            <div class="field"><label>Note <span class="muted">(optional)</span></label><input type="text" name="note" placeholder="Cash / bank transfer…"></div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button type="submit" class="btn btn-good" data-keep><?= icon('money') ?> Save payment</button></div>
        </form>
    </div>
</div>
<?php return ob_get_clean();
}
