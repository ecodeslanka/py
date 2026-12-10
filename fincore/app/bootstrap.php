<?php
declare(strict_types=1);

define('FC_ROOT', dirname(__DIR__));
define('FC_APP', __DIR__);

$GLOBALS['FC_CONFIG'] = require FC_ROOT . '/config/config.php';
date_default_timezone_set($GLOBALS['FC_CONFIG']['timezone']);
mb_internal_encoding('UTF-8');

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = FC_APP . '/' . $rel . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require FC_APP . '/helpers.php';

if (config('env') === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', config('storage_path') . '/logs/php-error.log');
}
