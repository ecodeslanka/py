<?php
/**
 * Front controller / router.
 * All requests are routed here so the URL never shows ".php".
 *   /students        -> views/students.php
 *   /api/find        -> app/api/find.php
 */
$__path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// PHP built-in server: serve real static files directly (php -S ... index.php)
if (PHP_SAPI === 'cli-server') {
    $rel = $__path;
    $file = __DIR__ . $rel;
    if ($rel !== '/' && is_file($file) && !preg_match('~^/(app|views)/|\.php$|config|schema~', $rel)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';

$route = trim(substr($__path, strlen(BASE)), '/');
$route = preg_replace('~/+~', '/', $route);

// Any old ".php" style URL redirects to the clean URL
if (preg_match('~^(.*)\.php$~', $route, $m)) {
    $clean = $m[1] === 'index' ? '' : $m[1];
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . url($clean) . ($qs ? '?' . $qs : ''), true, 301);
    exit;
}
if ($route === '') $route = 'dashboard';

$public = ['login', 'card', 'install', 'manifest.webmanifest'];

$routes = [
    'login'      => 'views/login.php',
    'logout'     => 'views/logout.php',
    'dashboard'  => 'views/dashboard.php',
    'grades'     => 'views/lookup.php',
    'subjects'   => 'views/lookup.php',
    'teachers'   => 'views/lookup.php',
    'classes'    => 'views/classes.php',
    'class-form' => 'views/class_form.php',
    'students'   => 'views/students.php',
    'student-form' => 'views/student_form.php',
    'student'    => 'views/student_view.php',
    'card'       => 'views/card.php',
    'assign-qr'  => 'views/assign_qr.php',
    'attendance' => 'views/attendance.php',
    'scan'       => 'views/scan.php',
    'reports'    => 'views/reports.php',
    'settings'   => 'views/settings.php',
    'sms-log'    => 'views/sms_log.php',
    'install'    => 'views/install.php',
    'account'    => 'views/account.php',
    'manifest.webmanifest' => 'views/manifest.php',
];

if (strpos($route, 'api/') === 0) {
    $name = substr($route, 4);
    $file = __DIR__ . '/app/api/' . $name . '.php';
    if (!preg_match('~^[a-z\-]+$~', $name) || !is_file($file)) json_out(['ok' => false, 'error' => 'Not found'], 404);
    require_login(true);
    if (is_post()) csrf_check();
    require $file;
    exit;
}

if (!isset($routes[$route])) {
    http_response_code(404);
    layout_start('Not found', '');
    echo '<div class="empty"><div class="empty-ico">🔍</div><h2>Page not found</h2><p><a class="btn" href="' . url('') . '">Go to dashboard</a></p></div>';
    layout_end();
    exit;
}

if (!in_array($route, $public, true)) require_login();
if (is_post() && $route !== 'login') csrf_check();

define('ROUTE', $route);
require __DIR__ . '/' . $routes[$route];
