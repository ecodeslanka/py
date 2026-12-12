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

$router->dispatch(method(), $path);
