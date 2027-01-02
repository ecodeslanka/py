<?php
/**
 * Front controller - every request comes here, so URLs never show ".php".
 *   /items            -> pages/items.php   (action = index)
 *   /items/edit/5     -> pages/items.php   (action = edit, id = 5)
 */

// Support for PHP's built-in server:  php -S localhost:8000 index.php
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !preg_match('#/(app|pages)/|config\.php$|\.php$#', $f)) return false;
}

require __DIR__ . '/app/bootstrap.php';

$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
$uri  = trim(rawurldecode($uri), '/');
if ($uri === 'index.php') $uri = '';

$seg    = $uri === '' ? [] : explode('/', $uri);
$page   = $seg[0] ?? 'dashboard';
$action = $seg[1] ?? 'index';
$id     = isset($seg[2]) ? (int)$seg[2] : (isset($seg[1]) && ctype_digit($seg[1]) ? (int)$seg[1] : 0);

$routes = [
    'dashboard', 'login', 'logout', 'settings', 'users', 'warranties', 'items', 'stock',
    'customers', 'invoices', 'quotations', 'services', 'claims', 'warranty-check',
    'reports', 'sms', 'notifications', 'profile', 'api', 'b',
    'register', 'super', 'subscription', 'manual',
    'grn', 'suppliers', 'jobs', 'accounts', 'calendar', 'spareparts', 'agreements', 'thirdparty',
];
if ($page === '') $page = 'dashboard';
if (!in_array($page, $routes, true) || !preg_match('/^[a-z0-9\-]+$/', $action)) {
    http_response_code(404);
    require __DIR__ . '/pages/404.php';
    exit;
}

db(); // connect + auto install

$public = ['login', 'register', 'b', 'manual'];   // 'b' = public bill / quotation link
if (!in_array($page, $public, true) || ($page === 'manual' && user())) {
    require_login();
    $me = user();
    // re-check the account on every request (disabled users / deleted shops are signed out)
    $fresh = row("SELECT * FROM users WHERE id=?", [$me['id']]);
    if (!$fresh || !$fresh['active']) {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('error', 'Your account is disabled. Please contact your administrator.');
        redirect('login');
    }
    unset($fresh['password_hash']);
    $_SESSION['user'] = $fresh;
    if (is_super()) {
        // the platform owner works in the Super Admin panel only
        if (!in_array($page, ['super', 'profile', 'logout', 'manual'], true)) redirect('super');
    } else {
        $t = set_tenant((int)$fresh['tenant_id']);
        if (!$t) {
            $_SESSION = [];
            flash('error', 'This shop account no longer exists.');
            redirect('login');
        }
        if (!impersonating() && ($t['last_active'] === null || strtotime($t['last_active']) < time() - 300)) {
            q("UPDATE tenants SET last_active=NOW() WHERE id=?", [$t['id']]);
        }
        // trial over / subscription expired / suspended -> only the subscription page is open
        $allowed = ['subscription', 'logout', 'profile', 'manual'];
        if ($page === 'super' && $action === 'return' && impersonating()) $allowed[] = 'super';
        if (!tenant_can_use($t) && !in_array($page, $allowed, true)) {
            if ($page === 'api') { http_response_code(402); echo json_encode(['error' => 'Subscription expired']); exit; }
            redirect('subscription');
        }
        if ($page === 'super' && !($action === 'return' && impersonating())) redirect('');
        perm_guard($page, $action, $id);   // user roles: page / button permissions
    }
}

require __DIR__ . '/pages/' . $page . '.php';
