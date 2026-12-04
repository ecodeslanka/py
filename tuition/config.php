<?php
// ---------------------------------------------------------------------------
// Database configuration. Edit these values (or set environment variables).
// ---------------------------------------------------------------------------
return [
    'db_host' => getenv('DB_HOST') ?: 'localhost',
    'db_port' => getenv('DB_PORT') ?: '3306',
    'db_name' => getenv('DB_NAME') ?: 'tuition_db',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    // Default time zone used for class time detection
    'timezone' => getenv('APP_TZ') ?: 'Asia/Colombo',
];
