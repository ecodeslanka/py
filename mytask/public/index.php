<?php
require dirname(__DIR__) . '/app/bootstrap.php';

$router = new Router();
require BASE_PATH . '/app/routes.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
// support installs in a sub-folder
$base = rtrim(parse_url((string) config('app.url', ''), PHP_URL_PATH) ?? '', '/');
if ($base && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';

// Custom-domain resolution: a verified custom domain maps to the tenant's public profile
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$appHost = strtolower(parse_url(base_url(), PHP_URL_HOST) ?? '');
if ($host && $appHost && $host !== $appHost && $path === '/') {
    $slug = val('SELECT slug FROM tenants WHERE custom_domain=? AND deleted_at IS NULL', [$host]);
    if ($slug) $path = '/business/' . $slug;
}

// Maintenance mode while a system update is being installed (super admins and the updater keep access)
if (is_file(BASE_PATH . '/storage/maintenance.flag') && !str_starts_with($path, '/admin/system') && $path !== '/login' && !is_super_admin()) {
    http_response_code(503);
    header('Retry-After: 60');
    echo view('errors', ['code' => 503, 'title' => 'Updating – back in a minute', 'message' => 'We are installing an update. Please try again shortly.'], 'public');
    exit;
}

$router->dispatch(method(), $path);
