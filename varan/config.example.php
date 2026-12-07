<?php
/**
 * config.php
 * Central database connection and site-wide settings.
 * Update DB_* below to match your hosting/MySQL environment.
 * SITE_URL is auto-detected — you should not normally need to touch it.
 */

mysqli_report(MYSQLI_REPORT_OFF);

// ---------------- Database settings ----------------
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'your_db_name');

// ---------------- Site settings ----------------
define('SITE_NAME', 'Varan.lk');
define('SITE_TAGLINE', 'Find Your Life Partner');
define('SITE_TAGLINE_LONG', "Sri Lanka's Trusted Tamil Matrimonial Platform");

// ---------------- Contact / support details ----------------
// These are the DEFAULTS. Once the site is running you can change all of
// them from Admin Panel -> Site & Contact Settings (no code edit needed).
define('DEFAULT_SUPPORT_PHONE_DISPLAY', '075 532 5335');   // shown to visitors
define('DEFAULT_SUPPORT_PHONE_LOCAL', '0755325335');       // used to build tel: links
define('DEFAULT_SUPPORT_EMAIL', 'info@varan.lk');

// Ad number prefix, e.g. VRN-000123
define('AD_NO_PREFIX', 'VRN-');

/**
 * SITE_URL auto-detection.
 *
 * This works out the correct base URL whether the project is installed at
 * your domain root (https://example.com) OR inside a sub-folder
 * (https://example.com/varan, http://localhost/varan, etc.)
 * by comparing this file's real folder to the web server's document root.
 * That's what makes every link, the stylesheet and the JS resolve correctly
 * no matter where you copy the project.
 */
$protocol = 'http://';
if (
    (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
    (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
) {
    $protocol = 'https://';
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$projectRoot = realpath(__DIR__);
$docRoot     = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

$basePath = '';
if ($projectRoot !== false && $docRoot !== false) {
    $projectRoot = str_replace('\\', '/', rtrim($projectRoot, '/'));
    $docRoot     = str_replace('\\', '/', rtrim($docRoot, '/'));
    if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
        $basePath = substr($projectRoot, strlen($docRoot));
    }
}
$basePath = '/' . trim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}

define('SITE_URL', $protocol . $host . $basePath);

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('HOROSCOPE_DIR', __DIR__ . '/uploads/horoscopes/');
define('HOROSCOPE_URL', SITE_URL . '/uploads/horoscopes/');

// Cache-busting version for our own CSS/JS, based on the stylesheet's last
// modified time. This means every time you update style.css or main.js,
// browsers automatically fetch the fresh version instead of a stale cached
// copy — no manual version bumping needed.
define('ASSET_VERSION', @filemtime(__DIR__ . '/assets/css/style.css') ?: time());

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    die('Database connection failed. Please check config.php and make sure the database from database/schema.sql has been imported.');
}

/**
 * Returns the shared mysqli connection.
 */
function db() {
    global $conn;
    return $conn;
}
