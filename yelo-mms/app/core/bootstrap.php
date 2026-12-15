<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__, 2));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require APP_PATH . '/core/helpers.php';
require APP_PATH . '/core/DB.php';
require APP_PATH . '/core/Auth.php';
require APP_PATH . '/core/Perm.php';
require APP_PATH . '/core/Migrator.php';
require APP_PATH . '/core/Crud.php';
require APP_PATH . '/core/Updater.php';
require APP_PATH . '/core/Seeder.php';
require APP_PATH . '/core/SqlReader.php';
require APP_PATH . '/core/FmSinhala.php';
require APP_PATH . '/services/CodeService.php';
require APP_PATH . '/services/StockService.php';
require APP_PATH . '/services/PriceService.php';
require APP_PATH . '/services/OldImport.php';
require APP_PATH . '/services/SupplierService.php';

spl_autoload_register(function (string $class): void {
    $f = APP_PATH . '/controllers/' . $class . '.php';
    if (is_file($f)) {
        require $f;
    } elseif (str_ends_with($class, 'Controller')) {
        // Small controllers grouped in shared files
        foreach (['MastersControllers', 'StockControllers', 'SampleControllers'] as $group) {
            if (!class_exists($class, false) && is_file(APP_PATH . "/controllers/$group.php")) {
                require_once APP_PATH . "/controllers/$group.php";
            }
        }
    }
});

/**
 * Config is looked for first OUTSIDE the web root (one folder above the app),
 * then in config/config.php. Keeping it outside public_html is recommended.
 */
function load_config(): ?array
{
    foreach ([dirname(BASE_PATH) . '/yelo-config.php', BASE_PATH . '/config/config.php'] as $f) {
        if (is_file($f)) {
            $c = require $f;
            if (is_array($c)) {
                $c['_file'] = $f;
                return $c;
            }
        }
    }
    return null;
}

$GLOBALS['config'] = load_config();
$debug = (bool)($GLOBALS['config']['debug'] ?? false);
date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Asia/Colombo');

ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-' . date('Y-m-d') . '.log');
error_reporting(E_ALL);

set_error_handler(function (int $no, string $str, string $file, int $line): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    throw new ErrorException($str, 0, $no, $file, $line);
});

set_exception_handler(function (Throwable $e) use ($debug): void {
    $ref = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    app_log('error', "[$ref] " . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (DB::inTransaction()) {
        DB::rollBack();
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => "Something went wrong, please try again (ref $ref)"], 500);
    }
    $message = $debug ? $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : null;
    view('errors/500', ['ref' => $ref, 'debug' => $message], 'blank');
    exit;
});

// Secure session -----------------------------------------------------------
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('YELOMMS');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (PHP_SAPI !== 'cli') {
    session_start();
}
