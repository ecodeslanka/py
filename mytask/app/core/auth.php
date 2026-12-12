<?php
/**
 * Authentication, tenant context (TenantResolver) and role-based permissions.
 */

const ROLE_PERMISSIONS = [
    'owner' => ['*'],
    'manager' => ['dashboard', 'bookings.*', 'calendar', 'customers.*', 'services.*', 'staff.*', 'availability.*', 'resources.*',
        'enquiries.*', 'quotations.*', 'deliverables.*', 'payments.view', 'payments.create', 'reviews.*', 'reports.view',
        'notifications.view', 'profile.*', 'offers.*', 'waitlist.*', 'help', 'support'],
    'receptionist' => ['dashboard', 'bookings.*', 'calendar', 'customers.view', 'customers.create', 'customers.edit', 'payments.view', 'payments.create', 'enquiries.*', 'waitlist.*', 'help', 'support'],
    'staff' => ['dashboard', 'bookings.view_own', 'bookings.status', 'calendar', 'deliverables.view', 'deliverables.update', 'help'],
    'accountant' => ['dashboard', 'payments.*', 'reports.view', 'billing.view', 'help'],
];

const ROLE_LABELS = ['owner' => 'Owner', 'manager' => 'Manager', 'receptionist' => 'Receptionist', 'staff' => 'Staff / Photographer', 'accountant' => 'Accountant'];

function current_user(): ?array
{
    static $u = false;
    if ($u === false || (isset($GLOBALS['_reload_user']) && $GLOBALS['_reload_user'])) {
        $GLOBALS['_reload_user'] = false;
        $u = !empty($_SESSION['user_id']) ? row('SELECT * FROM users WHERE id=? AND status="active"', [$_SESSION['user_id']]) : null;
    }
    return $u;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['login_at'] = time();
    unset($_SESSION['tenant_id']);
    update('users', ['last_login_at' => now_utc()], 'id=?', [$user['id']]);
    $GLOBALS['_reload_user'] = true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if (!$u) { $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/app'; redirect('/login'); }
    return $u;
}

function is_super_admin(): bool { return !empty(current_user()['is_super_admin']); }

function require_super(?string $area = null): array
{
    $u = require_login();
    if (empty($u['is_super_admin'])) abort(403, 'Platform administrators only.');
    // Platform staff with a limited platform_role
    if ($area && $u['platform_role'] && $u['platform_role'] !== 'super_admin') {
        $allowed = ['support' => ['dashboard', 'tenants', 'support', 'tutorials'], 'billing' => ['dashboard', 'tenants', 'billing', 'plans'], 'content' => ['dashboard', 'tutorials', 'templates', 'content']];
        if (!in_array($area, $allowed[$u['platform_role']] ?? [], true)) abort(403, 'Your platform role does not allow this area.');
    }
    return $u;
}

// ---------------------------------------------------------------- tenant context
$GLOBALS['_tenant'] = null;
$GLOBALS['_membership'] = null;

function current_tenant(): ?array { return $GLOBALS['_tenant']; }
function membership(): ?array { return $GLOBALS['_membership']; }
function tid(): int { $t = current_tenant(); if (!$t) abort(403, 'No business selected.'); return (int) $t['id']; }

function set_tenant(?array $tenant, ?array $membership = null): void
{
    if ($tenant) $tenant['cfg'] = jdec($tenant['config']);
    $GLOBALS['_tenant'] = $tenant;
    $GLOBALS['_membership'] = $membership;
}

/** Resolve tenant for the business dashboard from the authenticated membership. Never trusts a browser-supplied tenant id. */
function require_tenant(?string $perm = null): array
{
    $u = require_login();
    $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
    $m = null;
    if ($tenantId) {
        $m = row('SELECT * FROM tenant_users WHERE tenant_id=? AND user_id=? AND status="active"', [$tenantId, $u['id']]);
    }
    if (!$m && !empty($_SESSION['impersonate_tenant_id']) && $u['is_super_admin']) {
        // audited support mode: limited duration
        if (time() > (int) ($_SESSION['impersonate_until'] ?? 0)) {
            unset($_SESSION['impersonate_tenant_id'], $_SESSION['impersonate_until'], $_SESSION['tenant_id']);
            flash('info', 'Support session expired.');
            redirect('/admin/tenants');
        }
        $tenantId = (int) $_SESSION['impersonate_tenant_id'];
        $m = ['tenant_id' => $tenantId, 'user_id' => $u['id'], 'role' => 'owner', 'permission_overrides' => null, 'staff_id' => null, 'impersonating' => true];
    }
    if (!$m) {
        $m = row('SELECT tu.* FROM tenant_users tu JOIN tenants t ON t.id=tu.tenant_id WHERE tu.user_id=? AND tu.status="active" AND t.deleted_at IS NULL ORDER BY tu.id LIMIT 1', [$u['id']]);
        if (!$m) {
            if ($u['is_super_admin']) redirect('/admin');
            redirect('/onboarding/business');
        }
        $tenantId = (int) $m['tenant_id'];
        $_SESSION['tenant_id'] = $tenantId;
    }
    $tenant = row('SELECT * FROM tenants WHERE id=? AND deleted_at IS NULL', [$tenantId]);
    if (!$tenant) { unset($_SESSION['tenant_id']); abort(404, 'Business not found.'); }
    set_tenant($tenant, $m);
    if ($tenant['status'] === 'suspended' && empty($m['impersonating'])) {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        if (!preg_match('#^/app/(billing|support|help)#', $path)) {
            flash('error', 'This business account is suspended. Please renew your plan or contact support.');
            redirect('/app/billing');
        }
    }
    if ($perm && !can($perm)) abort(403, 'You do not have permission to do this.');
    return current_tenant();
}

/** Block writes when the subscription is read-only (expired trial etc.). */
function require_writable(): void
{
    $t = current_tenant();
    if ($t && in_array($t['status'], ['read_only', 'suspended'], true) && empty(membership()['impersonating'])) {
        flash('error', 'Your plan has expired, so the account is read-only. Upgrade or renew to make changes.');
        back();
    }
}

function role(): string { return membership()['role'] ?? ''; }

function can(string $perm): bool
{
    $m = membership();
    if (!$m) return false;
    $overrides = jdec($m['permission_overrides'] ?? null);
    if (array_key_exists($perm, $overrides)) return (bool) $overrides[$perm];
    $perms = ROLE_PERMISSIONS[$m['role']] ?? [];
    foreach ($perms as $p) {
        if ($p === '*' || $p === $perm) return true;
        if (str_ends_with($p, '.*') && str_starts_with($perm, substr($p, 0, -1))) return true;
    }
    // "view_own" grants "view" for staff members limited to own records
    return false;
}
function authorize(string $perm): void { if (!can($perm)) abort(403, 'You do not have permission to do this.'); }

/** Staff role users only see their own assigned work. */
function own_staff_id(): ?int
{
    if (can('bookings.view')) return null;
    $sid = membership()['staff_id'] ?? null;
    return $sid ? (int) $sid : -1;
}

// ---------------------------------------------------------------- tenant configuration
function tcfg(string $key, $default = null, ?array $tenant = null)
{
    $tenant = $tenant ?? current_tenant();
    $cfg = $tenant['cfg'] ?? jdec($tenant['config'] ?? null);
    foreach (explode('.', $key) as $p) {
        if (!is_array($cfg) || !array_key_exists($p, $cfg)) return $default;
        $cfg = $cfg[$p];
    }
    return $cfg;
}

function save_tenant_config(array $cfg, ?int $tenantId = null): void
{
    // Safety net: never persist a partial configuration (would silently disable modules/workflow).
    if (!isset($cfg['modules'], $cfg['workflow'])) throw new RuntimeException('Refusing to save an incomplete tenant configuration.');
    $tenantId = $tenantId ?? tid();
    update('tenants', ['config' => jenc($cfg)], 'id=?', [$tenantId]);
    if (current_tenant() && (int) current_tenant()['id'] === $tenantId) {
        $GLOBALS['_tenant']['config'] = jenc($cfg);
        $GLOBALS['_tenant']['cfg'] = $cfg;
    }
}

/** Module is enabled when the template/tenant activates it AND the plan allows it. */
function module_on(string $code, ?array $tenant = null): bool
{
    $tenant = $tenant ?? current_tenant();
    if (!$tenant) return false;
    $mods = tcfg('modules', [], $tenant);
    if (!in_array($code, $mods, true)) return false;
    return EntitlementService::moduleAllowed($tenant, $code);
}

function workflow(?array $tenant = null): array { return tcfg('workflow', ['statuses' => [], 'transitions' => []], $tenant); }
function term(string $key, string $default, ?array $tenant = null): string { return (string) tcfg('terminology.' . $key, $default, $tenant); }
function is_industry(string $code, ?array $tenant = null): bool { return tcfg('industry', '', $tenant) === $code; }
