<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('CONFIG_FILE', BASE_PATH . '/config/config.php');

spl_autoload_register(function (string $class): void {
    foreach (['core', 'services', 'controllers'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require APP_PATH . '/core/helpers.php';

$versionInfo = json_decode((string)@file_get_contents(BASE_PATH . '/version.json'), true) ?: [];
define('APP_VERSION', $versionInfo['version'] ?? '1.0.0');
define('APP_NAME', 'TailorMate');
define('POWERED_BY', 'ECODES IT SOLUTIONS');
define('POWERED_URL', 'https://ecodes.lk');

if (!is_file(CONFIG_FILE)) {
    if (PHP_SAPI !== 'cli') {
        header('Location: install/');
        exit;
    }
    fwrite(STDERR, "TailorMate is not installed. Run the web installer first.\n");
    exit(1);
}

$GLOBALS['config'] = require CONFIG_FILE;
date_default_timezone_set(config('timezone', 'Asia/Colombo'));

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

if (PHP_SAPI !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('tm_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}
