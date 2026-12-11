<?php
/**
 * TailorMate - Tailor Shop Management Software
 * Powered by ECODES IT SOLUTIONS - https://ecodes.lk
 */
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('TailorMate requires PHP 8.1 or newer.');
}

require __DIR__ . '/app/bootstrap.php';

App::run();
