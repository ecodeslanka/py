<?php
define('BASE_PATH', dirname(__DIR__));
define('APP_VERSION', (string) (json_decode((string) @file_get_contents(BASE_PATH . '/version.json'), true)['version'] ?? '1.0.0'));

if (!file_exists(BASE_PATH . '/config.php')) {
    if (PHP_SAPI !== 'cli') { header('Location: install.php'); exit; }
    fwrite(STDERR, "config.php missing. Copy config.example.php to config.php first.\n");
    exit(1);
}

require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/auth.php';
require BASE_PATH . '/app/core/Router.php';
require BASE_PATH . '/app/core/icons.php';

spl_autoload_register(function ($class) {
    foreach (['services', 'controllers'] as $dir) {
        $f = BASE_PATH . "/app/$dir/$class.php";
        if (file_exists($f)) { require $f; return; }
    }
});

date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');

if (PHP_SAPI !== 'cli') {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('mytask_sess');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    set_exception_handler(function (Throwable $e) {
        app_log(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        http_response_code(500);
        if (config('app.debug')) { echo '<pre>' . e((string) $e) . '</pre>'; return; }
        try { echo view('errors', ['code' => 500, 'title' => 'Something went wrong', 'message' => 'The error has been logged.'], 'public'); }
        catch (Throwable $x) { echo 'Server error'; }
    });
}
