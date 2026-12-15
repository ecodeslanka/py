<?php
use App\Core\Auth;
use App\Core\Lang;

$u = Auth::user();
$route = $_GET['r'] ?? 'dashboard';
$title = $title ?? 'FINCORE';
$isSuper = Auth::isSuper();

$menu = $isSuper ? [
    ['Platform', null, [
        ['admin', 'bi-speedometer2', 'Platform dashboard', true],
        ['admin/tenants', 'bi-buildings', 'Tenants / companies', true],
        ['admin/plans', 'bi-card-checklist', 'Subscription plans', true],
        ['admin/invoices', 'bi-receipt', 'Invoices & payments', true],
        ['admin/support', 'bi-life-preserver', 'Support requests', true],
        ['admin/announcements', 'bi-megaphone', 'Announcements', true],
        ['admin/updates', 'bi-cloud-arrow-down', t('menu.updates'), true],
        ['admin/email', 'bi-envelope-at', t('menu.email'), true],
        ['admin/website', 'bi-globe2', 'Website', true],
        ['admin/domains', 'bi-signpost-2', 'Domains', true],
        ['admin/cdn', 'bi-cloud-haze2', 'Cloudflare CDN & R2', true],
        ['admin/demo', 'bi-database-fill-gear', 'Demo data', true],
        ['admin/health', 'bi-heart-pulse', 'System health', true],
        ['admin/audit', 'bi-shield-check', 'Platform audit', true],
        ['admin/settings', 'bi-gear', 'Platform settings & SMS', true],
        ['help', 'bi-book', t('menu.help'), true],
    ]],
] : [
    [null, null, [['dashboard', 'bi-speedometer2', t('menu.dashboard'), can('dashboard.view')]]],
    [t('menu.crm'), 'crm', [
        ['customers', 'bi-people', t('menu.customers'), can('customers.view')],
        ['customers/new', 'bi-person-plus', t('menu.new_customer'), can('customers.create')],
        ['customers/map', 'bi-geo-alt', t('menu.customer_map'), can('customers.view')],
    ]],
    [t('menu.centers_group'), 'centers', [
        ['centers', 'bi-houses', t('menu.centers'), can('centers.view')],
        ['centers/meetings', 'bi-calendar-day', t('menu.center_meetings'), can('centers.view')],
        ['centers/collect', 'bi-collection', t('menu.center_collect'), can('centers.collect') && can('payments.create')],
    ]],
    [t('menu.savings_group'), 'savings', [
        ['savings', 'bi-piggy-bank', t('menu.savings'), can('savings.view') && \App\Services\SavingsService::enabled(\App\Core\Auth::tenantIdOrNull())],
    ]],
    [t('menu.lending'), 'lending', [
        ['products', 'bi-sliders', t('menu.products'), can('products.view')],
        ['applications', 'bi-file-earmark-text', t('menu.applications'), can('applications.view')],
        ['applications&status=pending', 'bi-check2-square', t('menu.approvals'), can('applications.approve')],
        ['loans', 'bi-cash-stack', t('menu.loans'), can('loans.view')],
        ['calculator', 'bi-calculator', t('menu.calculator'), can('products.view')],
    ]],
    [t('menu.collections'), 'collections', [
        ['payments', 'bi-wallet2', t('menu.payment'), can('payments.create')],
        ['collections', 'bi-calendar-check', t('menu.due_today'), can('loans.view')],
        ['collections/field', 'bi-phone', t('menu.field'), can('collections.field')],
        ['collections/routes', 'bi-signpost-split', t('menu.routes'), can('collections.routes')],
        ['collections/reconcile', 'bi-safe', t('menu.reconcile'), can('collections.reconcile')],
        ['reversals', 'bi-arrow-counterclockwise', t('menu.reversals'), can('payments.reverse') || can('payments.approve_reversal')],
        ['collections/sync_log', 'bi-cloud-arrow-up', t('menu.sync_log'), can('collections.reconcile')],
        ['recovery', 'bi-exclamation-triangle', t('menu.recovery'), can('recovery.view')],
    ]],
    [t('menu.accounting'), 'accounting', [
        ['accounting', 'bi-journal-bookmark', t('menu.coa'), can('accounting.view')],
        ['accounting/journals', 'bi-journal-text', t('menu.journals'), can('accounting.view')],
        ['accounting/expenses', 'bi-receipt-cutoff', t('menu.expenses'), can('accounting.view')],
        ['accounting/transfer', 'bi-arrow-left-right', t('menu.transfer'), can('accounting.post')],
        ['accounting/ledger', 'bi-book', t('menu.cashbook'), can('accounting.view')],
        ['accounting/trial_balance', 'bi-list-columns', t('menu.trial_balance'), can('accounting.view')],
        ['accounting/pl', 'bi-graph-up', t('menu.pl'), can('accounting.view')],
        ['accounting/balance_sheet', 'bi-bank', t('menu.balance_sheet'), can('accounting.view')],
        ['accounting/bank_recon', 'bi-check2-all', t('menu.bank_recon'), can('accounting.post')],
        ['accounting/periods', 'bi-lock', t('menu.periods'), can('accounting.close')],
    ]],
    [null, null, [['reports', 'bi-bar-chart-line', t('menu.reports'), can('reports.view')]]],
    [t('menu.admin'), 'admin', [
        ['branches', 'bi-diagram-3', t('menu.branches'), can('branches.manage')],
        ['users', 'bi-person-badge', t('menu.users'), can('users.manage')],
        ['roles', 'bi-key', t('menu.roles'), can('users.manage')],
        ['settings', 'bi-gear', t('menu.settings'), can('settings.manage')],
        ['sms', 'bi-chat-dots', t('menu.sms'), can('sms.manage')],
        ['settings/email', 'bi-envelope-at', t('menu.email'), can('settings.manage')],
        ['audit', 'bi-shield-check', t('menu.audit'), can('audit.view')],
        ['billing', 'bi-credit-card', t('menu.billing'), can('settings.manage')],
        ['support', 'bi-life-preserver', t('menu.support'), true],
        ['whats-new', 'bi-stars', t('menu.whats_new'), true],
    ]],
    [null, null, [['help', 'bi-book', t('menu.help'), true]]],
];
$activeRoute = $route . (isset($_GET['status']) && $route === 'applications' ? '&status=' . $_GET['status'] : '');
?><!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#10264B">
<title><?= e($title) ?> · FINCORE</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= asset('img/icon-192.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600&family=Noto+Sans+Tamil:wght@400;600&display=swap" rel="stylesheet">
<link href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>?v=<?= e(\App\Core\Migrator::codeVersion()) ?>" rel="stylesheet">
</head>
<body class="lang-<?= e(Lang::current()) ?>">
<div class="fc-shell">
  <aside class="fc-sidebar" id="fcSidebar">
    <a class="fc-brand" href="<?= url($isSuper ? 'admin' : 'dashboard') ?>"><img src="<?= asset('img/logo-word-t.png') ?>" alt="FINCORE"></a>
    <nav class="fc-nav">
      <?php foreach ($menu as [$group, $gid, $items]):
          $visible = array_filter($items, fn($i) => $i[3]);
          if (!$visible) continue;
          $open = (bool)array_filter($visible, fn($i) => $i[0] === $activeRoute || ($i[0] === $route));
      ?>
        <?php if ($group): ?>
          <button class="fc-nav-group <?= $open ? '' : 'collapsed' ?>" data-bs-toggle="collapse" data-bs-target="#g-<?= e($gid) ?>" type="button"><?= e($group) ?><i class="bi bi-chevron-down"></i></button>
          <div class="collapse <?= $open || !$gid ? 'show' : '' ?>" id="g-<?= e($gid) ?>">
        <?php else: ?><div><?php endif; ?>
          <?php foreach ($visible as [$r, $icon, $label]):
              [$rr, $qs] = array_pad(explode('&', $r, 2), 2, null);
              parse_str((string)$qs, $qp);
          ?>
            <a class="fc-nav-link <?= ($r === $activeRoute) ? 'active' : '' ?>" href="<?= url($rr, $qp) ?>"><i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span></a>
          <?php endforeach; ?>
          </div>
      <?php endforeach; ?>
    </nav>
    <div class="fc-sidebar-foot"><a class="text-reset text-decoration-none" href="<?= url('whats-new') ?>">FINCORE v<?= e(\App\Core\Migrator::currentVersion()) ?></a> · <?= e(t('app.subtitle')) ?></div>
  </aside>
  <div class="fc-main">
    <header class="fc-topbar">
      <button class="btn btn-sm btn-light d-lg-none" id="fcToggle" type="button" aria-label="Menu"><i class="bi bi-list"></i></button>
      <div class="fc-org">
        <?php if ($u['tenant'] ?? null): ?>
          <strong><?= e($u['tenant']['name']) ?></strong>
          <span class="text-muted d-none d-md-inline">· <?= e($u['role_name'] ?? 'Support') ?></span>
          <?php if ($u['tenant']['status'] !== 'active'): ?><?= status_badge($u['tenant']['status']) ?><?php endif; ?>
        <?php else: ?><strong>Platform administration</strong><?php endif; ?>
      </div>
      <form class="fc-quicksearch d-none d-md-flex" action="index.php" method="get">
        <?php if (!$isSuper): ?>
        <input type="hidden" name="r" value="customers">
        <input class="form-control form-control-sm" name="q" placeholder="<?= e(t('common.search')) ?>: customer no, NIC, mobile, loan no…" value="<?= e($_GET['q'] ?? '') ?>">
        <?php endif; ?>
      </form>
      <div class="ms-auto d-flex align-items-center gap-2 flex-shrink-0 text-nowrap">
        <?php $hp = $route === 'help' ? null : \App\Services\HelpService::forRoute($route, $_GET); ?>
        <a class="btn btn-sm btn-light" href="<?= $hp ? url('help', ['page' => $hp[0]]) . '#s-' . e($hp[1]) : url('help') ?>" title="<?= e(t($hp ? 'menu.help_page' : 'menu.help')) ?>" aria-label="<?= e(t('menu.help')) ?>"><i class="bi bi-question-circle"></i></a>
        <div class="dropdown">
          <button class="btn btn-sm btn-light" data-bs-toggle="dropdown"><i class="bi bi-translate"></i> <?= strtoupper(e(Lang::current())) ?></button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= url('lang', ['l' => 'en']) ?>">English</a></li>
            <li><a class="dropdown-item" href="<?= url('lang', ['l' => 'si']) ?>">සිංහල</a></li>
            <li><a class="dropdown-item" href="<?= url('lang', ['l' => 'ta']) ?>">தமிழ்</a></li>
          </ul>
        </div>
        <div class="dropdown">
          <button class="btn btn-sm btn-light" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <span class="d-none d-xl-inline"><?= e($u['full_name']) ?></span></button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li class="dropdown-item-text small text-muted">@<?= e($u['username']) ?></li>
            <li><a class="dropdown-item" href="<?= url('account') ?>"><i class="bi bi-person"></i> <?= e(t('my_account')) ?></a></li>
            <?php if (Auth::inSupportMode()): ?><li><a class="dropdown-item text-danger" href="<?= url('support/exit') ?>"><i class="bi bi-box-arrow-left"></i> Exit support mode</a></li><?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> <?= e(t('logout')) ?></button></form></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="fc-content">
      <?php if (Auth::inSupportMode()): ?><div class="alert alert-warning py-2"><i class="bi bi-eye"></i> Support mode (read-only) for <strong><?= e($u['tenant']['name'] ?? '') ?></strong>. All actions are audited.</div><?php endif; ?>
      <?php if (!$isSuper && Auth::tenantAccess() === 'readonly'): ?><div class="alert alert-danger py-2"><i class="bi bi-lock"></i> Your subscription has expired or payment is overdue. The system is in read-only mode. <a href="<?= url('billing') ?>">View subscription</a></div><?php endif; ?>
      <?php if (!$isSuper && !Auth::inSupportMode() && $route !== 'whats-new'): $unseen = \App\Services\UpdateService::unseenFor($u['last_seen_version'] ?? null); if ($unseen): ?>
        <div class="alert alert-primary py-2 fc-release"><i class="bi bi-stars"></i>
          <span class="fc-release-text"><strong>FINCORE <?= e($unseen[0]['version']) ?></strong> · <?= e($unseen[0]['title']) ?></span>
          <a class="btn btn-sm btn-primary text-nowrap" href="<?= url('whats-new') ?>"><?= e(t('menu.whats_new')) ?></a>
          <form method="post" action="<?= url('whats-new') ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Dismiss"><i class="bi bi-x-lg"></i></button></form>
        </div>
      <?php endif; endif; ?>
      <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show py-2" role="alert"><?= e($f['msg']) ?><button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script>window.FC = {csrf: <?= json_encode(\App\Core\Csrf::token()) ?>};</script>
<script src="<?= asset('js/app.js') ?>?v=<?= e(\App\Core\Migrator::codeVersion()) ?>"></script>
<?= pushed_scripts() ?>
</body>
</html>
