<?php
/* User roles & permissions (v7.4)
 * A role is a set of module => [actions].  Admins always have everything; staff without a role keep the
 * classic staff rights (everything except deleting and profit figures).  Each action lists the URL paths
 * it covers: the same list guards the request on the server and hides the links / buttons in the page. */

const PERM_ACTS = ['view' => 'View', 'add' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete', 'payment' => 'Payments', 'convert' => 'Convert',
    'sms' => 'SMS', 'stock' => 'Stock adjust', 'profit' => 'Profit / cost'];

/** module => [label, group, [act => [paths]]]; a path ending in $ matches exactly */
const PERM_MODULES = [
    'dashboard'   => ['Dashboard', 'Main', ['view' => []]],
    'invoices'    => ['Invoices', 'Sales', ['view' => ['invoices'], 'add' => ['invoices/new'], 'edit' => ['invoices/edit/', 'invoices/install/'], 'delete' => ['invoices/delete/'], 'payment' => ['invoices/pay/'], 'sms' => ['invoices/sms/']]],
    'quotations'  => ['Quotations', 'Sales', ['view' => ['quotations'], 'add' => ['quotations/new'], 'edit' => ['quotations/edit/'], 'delete' => ['quotations/delete/'], 'convert' => ['invoices/convert/', 'quotations/convert/']]],
    'customers'   => ['Customers', 'Sales', ['view' => ['customers'], 'add' => ['customers/add'], 'edit' => ['customers/edit/'], 'delete' => ['customers/delete/']]],
    'jobs'        => ['Jobs', 'Work', ['view' => ['jobs'], 'add' => ['jobs/add'], 'edit' => ['jobs/edit/', 'jobs/status/'], 'delete' => ['jobs/delete/']]],
    'thirdparty'  => ['Third-party outstanding', 'Work', ['view' => ['thirdparty'], 'payment' => ['thirdparty/pay/'], 'delete' => ['thirdparty/payment-delete/']]],
    'agreements'  => ['Agreements', 'Work', ['view' => ['agreements'], 'add' => ['agreements/add'], 'edit' => ['agreements/edit/', 'agreements/renew/', 'agreements/status/', 'agreements/visit/', 'agreements/invoice/'], 'delete' => ['agreements/delete/']]],
    'calendar'    => ['Calendar', 'Work', ['view' => ['calendar']]],
    'services'    => ['AC services', 'Work', ['view' => ['services'], 'add' => ['services/add'], 'edit' => ['services/edit/', 'services/done/', 'services/sms/'], 'delete' => ['services/delete/']]],
    'claims'      => ['Warranty claims', 'Work', ['view' => ['claims'], 'add' => ['claims/add'], 'edit' => ['claims/edit/'], 'delete' => ['claims/delete/']]],
    'warranty-check' => ['Warranty check', 'Work', ['view' => ['warranty-check']]],
    'items'       => ['Items & stock', 'Stock', ['view' => ['items'], 'add' => ['items/add'], 'edit' => ['items/edit/'], 'delete' => ['items/delete/', 'items/serial-delete/'], 'stock' => ['items/stock/']]],
    'spareparts'  => ['Spare parts', 'Stock', ['view' => ['spareparts'], 'edit' => ['spareparts/levels']]],
    'grn'         => ['GRN / purchases', 'Stock', ['view' => ['grn'], 'add' => ['grn/new'], 'delete' => ['grn/delete/']]],
    'suppliers'   => ['Suppliers', 'Stock', ['view' => ['suppliers'], 'add' => ['suppliers/add'], 'edit' => ['suppliers/edit/'], 'delete' => ['suppliers/delete/', 'suppliers/payment-delete/'], 'payment' => ['suppliers/pay/']]],
    'stock'       => ['Inventory log', 'Stock', ['view' => ['stock']]],
    'accounts'    => ['Accounts & cash book', 'Money', ['view' => ['accounts$', 'accounts/index', 'accounts/cashbook']]],
    'expenses'    => ['Expenses', 'Money', ['view' => ['accounts/expenses'], 'add' => ['accounts/expense-add'], 'edit' => ['accounts/expense-edit/'], 'delete' => ['accounts/expense-delete/']]],
    'petty'       => ['Petty cash', 'Money', ['view' => ['accounts/petty'], 'add' => [], 'delete' => ['accounts/petty-delete/']]],
    'reports'     => ['Reports', 'Money', ['view' => ['reports'], 'profit' => ['reports/profit', 'reports/stock', 'reports/batches']]],
];

/** ready-made roles offered when creating one */
function perm_presets(): array
{
    $all = []; foreach (PERM_MODULES as $m => [, , $acts]) $all[$m] = array_keys($acts);
    $noDel = array_map(fn($a) => array_values(array_diff($a, ['delete', 'profit'])), $all);
    $only = fn(array $mods, array $acts = ['view']) => array_intersect_key(array_map(fn($a) => array_values(array_intersect($a, $acts)), $all), array_flip($mods));
    return [
        'manager' => ['Manager', 'Everything except settings and users', $all],
        'cashier' => ['Cashier', 'Invoices, quotations, payments and customers', $only(['dashboard', 'invoices', 'quotations', 'customers', 'items', 'warranty-check', 'thirdparty'], ['view', 'add', 'edit', 'payment', 'convert', 'sms'])],
        'technician' => ['Technician', 'Jobs, services, claims and the calendar', array_merge($only(['dashboard', 'jobs', 'services', 'claims', 'calendar', 'warranty-check', 'agreements', 'customers', 'items'], ['view', 'edit']), ['jobs' => ['view', 'add', 'edit']])],
        'store' => ['Store keeper', 'Items, GRN, suppliers and stock', $only(['dashboard', 'items', 'spareparts', 'grn', 'suppliers', 'stock'], ['view', 'add', 'edit', 'stock'])],
        'staff' => ['Staff (classic)', 'All work pages, no deleting and no profit', $noDel],
    ];
}

function role_perms(): ?array
{
    static $cache = [];
    $u = user();
    $rid = (int)($u['role_id'] ?? 0);
    if (!$rid || !tenant_id()) return null;
    if (!array_key_exists($rid, $cache)) {
        $r = row("SELECT perms FROM roles WHERE id=?", [$rid]);
        $cache[$rid] = $r ? (json_decode((string)$r['perms'], true) ?: []) : null;
    }
    return $cache[$rid];
}

/** may the signed-in user do $act in $module? */
function can(string $module, string $act = 'view'): bool
{
    if (is_admin() || is_super()) return true;
    $p = role_perms();
    if ($p === null) return !in_array($act, ['delete', 'profit'], true);   // classic staff
    return in_array($act, $p[$module] ?? [], true);
}

function perm_path_match(string $path, string $p): bool
{
    if (str_ends_with($p, '$')) return $path === substr($p, 0, -1);
    if ($path === rtrim($p, '/')) return true;
    if (!str_starts_with($path, $p)) return false;
    return str_ends_with($p, '/') || ($path[strlen($p)] ?? '/') === '/';
}

/** [module, act] a request path belongs to (longest matching path wins), or null */
function perm_target(string $path, bool $isPost): ?array
{
    $path = trim($path, '/');
    if ($path === '' || $path === 'dashboard') return ['dashboard', 'view'];
    $best = null; $len = -1;
    foreach (PERM_MODULES as $m => [, , $acts]) foreach ($acts as $a => $paths) foreach ($paths as $p)
        if (perm_path_match($path, $p) && strlen($p) > $len) { $best = [$m, $a]; $len = strlen($p); }
    if ($best && $isPost && $best[1] === 'view') {
        $acts = PERM_MODULES[$best[0]][2];
        $best[1] = isset($acts['edit']) ? 'edit' : (isset($acts['add']) ? 'add' : 'view');
    }
    return $best;
}

/** central guard, called from index.php before a page runs */
function perm_guard(string $page, string $action, int $id): void
{
    if (is_admin() || is_super() || role_perms() === null) return;
    $path = $page . ($action !== 'index' ? '/' . $action : '') . ($id ? '/' . $id : '');
    $t = perm_target($path, is_post());
    if (!$t || can($t[0], $t[1])) return;
    if ($page === 'api' || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) { http_response_code(403); echo json_encode(['error' => 'No permission']); exit; }
    if (is_post()) { flash('error', 'You do not have permission to ' . strtolower(PERM_ACTS[$t[1]]) . ' in ' . PERM_MODULES[$t[0]][0] . '.'); redirect(perm_home()); }
    http_response_code($t[0] === 'dashboard' ? 200 : 403);
    layout_start($t[0] === 'dashboard' ? 'Welcome' : 'No permission', $t[0]);
    ?>
    <div class="card" style="max-width:640px"><div class="card-b">
      <h2 style="margin-top:0;display:flex;gap:8px;align-items:center"><?= $t[0] === 'dashboard' ? 'Hello ' . e(user()['full_name'] ?: user()['username']) : icon('shield', 20) . ' No permission' ?></h2>
      <p class="muted"><?= $t[0] === 'dashboard' ? 'Pick what you want to work on.' : 'Your role does not allow you to open <b>' . e(PERM_MODULES[$t[0]][0]) . '</b> (' . e(strtolower(PERM_ACTS[$t[1]])) . '). Ask your administrator if you need it.' ?></p>
      <div class="btns"><?php foreach (nav_items() as [$k, $h, $l, $ic]): if ($k[0] === '_' || $k === 'dashboard' || $k === 'manual') continue; ?><a class="btn" href="<?= e(url($h)) ?>"><?= icon($ic, 16) ?> <?= e($l) ?></a><?php endforeach; ?></div>
    </div></div>
    <?php
    layout_end();
    exit;
}

function perm_home(): string
{
    foreach (nav_items() as [$k, $h]) if ($k[0] !== '_' && $k !== 'manual') return $h;
    return 'profile';
}

/** module of the page being served (for delete buttons / handlers) */
function perm_module_here(): ?string
{
    global $page, $action;
    $t = perm_target(($page ?? '') . '/' . ($action ?? ''), false);
    return $t[0] ?? null;
}
function can_here(string $act): bool { $m = perm_module_here(); return $m ? can($m, $act) : is_admin(); }
function require_delete(): void
{
    if (can_here('delete')) return;
    flash('error', 'You do not have permission to delete here.');
    redirect(perm_home());
}

/** can the user open this menu link? */
function perm_link_ok(string $href): bool
{
    if (is_admin() || role_perms() === null) return true;
    $t = perm_target($href, false);
    return !$t || can($t[0], $t[1]);
}

/** paths the page should hide (links, forms, buttons) for the signed-in user */
function perm_denied_paths(): array
{
    if (is_admin() || role_perms() === null) return [];
    $out = [];
    foreach (PERM_MODULES as $m => [, , $acts]) foreach ($acts as $a => $paths) if (!can($m, $a)) foreach ($paths as $p) $out[] = $p;
    // a path the user may use must not be hidden by a shorter denied one (e.g. invoices/new vs invoices)
    $allowed = [];
    foreach (PERM_MODULES as $m => [, , $acts]) foreach ($acts as $a => $paths) if (can($m, $a)) foreach ($paths as $p) $allowed[] = $p;
    return ['deny' => array_values(array_unique($out)), 'allow' => array_values(array_unique($allowed))];
}
