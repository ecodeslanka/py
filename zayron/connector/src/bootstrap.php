<?php
namespace Zayron;

spl_autoload_register(static function ($class) {
    if (strncmp($class, 'Zayron\\', 7) === 0 && is_file($f = __DIR__ . '/' . substr($class, 7) . '.php')) {
        require $f;
    }
});
