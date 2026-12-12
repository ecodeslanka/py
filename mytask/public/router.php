<?php
// Router for PHP's built-in dev server:  php -S localhost:8000 -t public public/router.php
$f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (PHP_SAPI === 'cli-server' && is_file($f) && basename($f) !== 'router.php') return false;
if (str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/install.php')) { require __DIR__ . '/install.php'; return; }
require __DIR__ . '/index.php';
