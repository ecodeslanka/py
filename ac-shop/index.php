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
];
if ($page === '') $page = 'dashboard';
if (!in_array($page, $routes, true) || !preg_match('/^[a-z0-9\-]+$/', $action)) {
    http_response_code(404);
    require __DIR__ . '/pages/404.php';
    exit;
}

db(); // connect + auto install
if (!in_array($page, ['login', 'b'], true)) require_login();  // 'b' = public bill / quotation link

require __DIR__ . '/pages/' . $page . '.php';
