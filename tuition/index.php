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
if ($route === '') $route = current_user() ? home_route() : 'login';
if (strpos($route, '?') !== false) { header('Location: ' . url($route)); exit; }

$public = ['login', 'card', 'install', 'manifest.webmanifest', 'logout'];

// route => [file, permission(s) needed (null = any logged-in user), scope]
// scope: 'inst' = needs an institute context, 'super' = super admin only, 'any'
$R = [
    'login'      => ['views/login.php', null, 'any'],
    'logout'     => ['views/logout.php', null, 'any'],
    'install'    => ['views/install.php', null, 'any'],
    'manifest.webmanifest' => ['views/manifest.php', null, 'any'],
    'card'       => ['views/card.php', null, 'any'],
    'account'    => ['views/account.php', null, 'any'],
    'audit'      => ['views/audit.php', 'audit.view', 'any'],
    'dashboard'  => ['views/dashboard.php', 'dashboard.view', 'inst'],
    'grades'     => ['views/lookup.php', 'grades.view', 'inst'],
    'subjects'   => ['views/lookup.php', 'subjects.view', 'inst'],
    'teachers'   => ['views/lookup.php', 'teachers.view', 'inst'],
    'classes'    => ['views/classes.php', 'classes.view', 'inst'],
    'class-form' => ['views/class_form.php', ['classes.create', 'classes.edit'], 'inst'],
    'students'   => ['views/students.php', 'students.view', 'inst'],
    'student-form' => ['views/student_form.php', ['students.create', 'students.edit'], 'inst'],
    'student'    => ['views/student_view.php', 'students.view', 'inst'],
    'assign-qr'  => ['views/assign_qr.php', 'qr.assign', 'inst'],
    'attendance' => ['views/attendance.php', 'attendance.mark', 'inst'],
    'scan'       => ['views/scan.php', 'attendance.scan', 'inst'],
    'reports'    => ['views/reports.php', ['reports.overview', 'reports.attendance', 'reports.payments', 'reports.unpaid', 'reports.classes'], 'inst'],
    'id-cards'   => ['views/id_cards.php', ['idcards.print', 'idcards.design'], 'inst'],
    'id-cards-print' => ['views/id_cards_print.php', 'idcards.print', 'inst'],
    'settings'   => ['views/settings.php', ['settings.institute', 'settings.fees', 'settings.sms'], 'inst'],
    'sms-log'    => ['views/sms_log.php', 'sms.log', 'inst'],
    'users'      => ['views/users.php', ['users.view', 'roles.manage'], 'inst'],
    'user-form'  => ['views/user_form.php', ['users.create', 'users.edit'], 'inst'],
    'role-form'  => ['views/role_form.php', 'roles.manage', 'inst'],
    'super'      => ['views/super.php', null, 'super'],
    'super-institute' => ['views/super_institute.php', null, 'super'],
    'super-open' => ['views/super_open.php', null, 'super'],
    'super-exit' => ['views/super_open.php', null, 'super'],
    'super-settings' => ['views/super_settings.php', null, 'super'],
];

if (strpos($route, 'api/') === 0) {
    $name = substr($route, 4);
    $file = __DIR__ . '/app/api/' . $name . '.php';
    if (!preg_match('~^[a-z\-]+$~', $name) || !is_file($file)) json_out(['ok' => false, 'error' => 'Not found'], 404);
    require_login(true);
    if (!iid()) json_out(['ok' => false, 'error' => 'Open an institute first'], 400);
    if (is_post()) csrf_check();
    require $file; // each API file checks its own permission
    exit;
}

if (!isset($R[$route])) {
    http_response_code(404);
    layout_start('Not found', '');
    echo '<div class="empty"><div class="empty-ico">🔍</div><h2>Page not found</h2><p><a class="btn" href="' . url('') . '">Go home</a></p></div>';
    layout_end();
    exit;
}
[$file, $perm, $scope] = $R[$route];

if ($route === 'dashboard' && current_user() && !can('dashboard.view')) redirect(home_route());
if (!in_array($route, $public, true)) {
    require_login();
    if ($scope === 'super' && !is_super()) deny();
    if ($scope === 'inst' && !iid()) redirect(is_super() ? 'super' : 'login');
    if ($perm !== null) require_perm($perm);
}
if (is_post() && $route !== 'login') csrf_check();

define('ROUTE', $route);
require __DIR__ . '/' . $file;
