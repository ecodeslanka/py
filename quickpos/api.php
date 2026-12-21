<?php
// Single API entry point. /api/<group>/<action> is rewritten here by .htaccess (no .php in URLs).
declare(strict_types=1);
define('QP_ROOT', __DIR__);

require QP_ROOT . '/app/core.php';
require QP_ROOT . '/app/sms.php';
require QP_ROOT . '/app/stock.php';

date_default_timezone_set(cfg('timezone'));

header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$route = trim((string)($_GET['_r'] ?? ''), '/');
if ($route === '' && isset($_SERVER['PATH_INFO'])) $route = trim($_SERVER['PATH_INFO'], '/');

$routes = [];
foreach (glob(QP_ROOT . '/app/routes/*.php') as $f) {
    $routes += require $f;
}

try {
    if (!isset($routes[$route])) fail('Unknown API route: ' . $route, 404);
    $result = $routes[$route]();
    json_out(['ok' => true] + (is_array($result) ? $result : ['data' => $result]));
} catch (ApiError $e) {
    if (db_in_tx()) db()->rollBack();
    json_out(['ok' => false, 'error' => $e->getMessage()], $e->status);
} catch (Throwable $e) {
    if (db_in_tx()) db()->rollBack();
    error_log('[quickpos] ' . $e);
    json_out(['ok' => false, 'error' => cfg('debug') ? $e->getMessage() : 'Server error. Please try again.'], 500);
}

function db_in_tx(): bool
{
    try { return db()->inTransaction(); } catch (Throwable $e) { return false; }
}
