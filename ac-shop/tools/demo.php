<?php
/**
 * Load (or reset) the demo shop from the command line:
 *     php tools/demo.php            create / reset the demo shop
 *     php tools/demo.php --login    ... and show "Try the demo" on the sign-in page
 * Logins afterwards:  demo / demo123 (admin) · kasun / kasun123 (staff) · super admin: superadmin / super123
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require __DIR__ . '/../app/bootstrap.php';
require_once APP_ROOT . '/app/demo_seed.php';
try {
    $tid = demo_reset();
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
if (in_array('--login', $argv, true)) save_platform_setting('demo_on_login', '1');
echo "Demo shop #$tid \"Cool Breeze Air Conditioning\" is ready.\n";
echo '  Shop admin : ' . DEMO_ADMIN['username'] . ' / ' . DEMO_ADMIN['password'] . "\n";
echo '  Staff      : ' . DEMO_STAFF['username'] . ' / ' . DEMO_STAFF['password'] . "\n";
echo "  Super admin: " . (val("SELECT username FROM users WHERE user_type='superadmin' LIMIT 1") ?: 'superadmin') . " (default password super123)\n";
