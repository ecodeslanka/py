<?php
/**
 * FINCORE configuration.
 * Values can be overridden by environment variables (recommended in production)
 * or by creating config/config.local.php that returns an array of overrides.
 */
$config = [
    'app_name'    => 'FINCORE',
    'app_url'     => getenv('FINCORE_URL') ?: '',            // e.g. https://app.fincore.lk (blank = auto)
    'env'         => getenv('FINCORE_ENV') ?: 'production',  // production | development
    'timezone'    => 'Asia/Colombo',
    'currency'    => 'LKR',

    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'fincore',
        'user'    => getenv('DB_USER') ?: 'fincore',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'fincore_pass',
        'charset' => 'utf8mb4',
    ],

    // Security
    'session_name'        => 'FINCORESESS',
    'session_lifetime'    => 7200,      // seconds of inactivity
    'force_https'         => (getenv('FINCORE_FORCE_HTTPS') ?: '0') === '1',
    'login_max_attempts'  => 5,
    'login_lock_minutes'  => 15,
    'upload_max_bytes'    => 5 * 1024 * 1024,
    'upload_allowed_mime' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],

    // Storage (outside the public web root)
    'storage_path' => dirname(__DIR__) . '/storage',

    // Platform-level Dialog eSMS account (tenants may override with their own account)
    'sms' => [
        'enabled'   => (getenv('SMS_ENABLED') ?: '0') === '1',
        'base_url'  => 'https://e-sms.dialog.lk/api/v1',
        'username'  => getenv('ESMS_USERNAME') ?: '',
        'password'  => getenv('ESMS_PASSWORD') ?: '',
        'mask'      => getenv('ESMS_MASK') ?: '',
        'url_key'   => getenv('ESMS_URL_KEY') ?: '',   // esmsqk for the GET API (optional)
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;
