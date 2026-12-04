<?php
// Core bootstrap: config, session, database, helpers.
$CONFIG = require __DIR__ . '/../config.php';
date_default_timezone_set($CONFIG['timezone']);

define('ROOT', dirname(__DIR__));
// Base path of the app (supports installing in a sub folder, e.g. /tuition)
$__base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE', $__base === '/' ? '' : $__base);

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_name('TUITIONSESS');
session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/sms.php';
require __DIR__ . '/status.php';
require __DIR__ . '/layout.php';

// ---------------------------------------------------------------- database
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $dsn = "mysql:host={$CONFIG['db_host']};port={$CONFIG['db_port']};dbname={$CONFIG['db_name']};charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $CONFIG['db_user'], $CONFIG['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;padding:30px;max-width:640px;margin:auto">'
            . '<h2>Database connection failed</h2><p>Edit <code>config.php</code> with your MySQL host, database name, user and password.</p>'
            . '<pre style="white-space:pre-wrap;background:#f4f4f8;padding:12px;border-radius:8px">' . htmlspecialchars($e->getMessage()) . '</pre></body>';
        exit;
    }
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $exists = $pdo->query("SHOW TABLES LIKE 'sms_log'")->fetchColumn();
    if ($exists) return;
    $sql = file_get_contents(ROOT . '/schema.sql');
    $sql = preg_replace('~^\s*--.*$~m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q1(string $sql, array $params = [])
{
    return q($sql, $params)->fetch();
}

function qv(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

// ---------------------------------------------------------------- settings
function settings_defaults(): array
{
    return [
        'inst_name' => 'My Tuition Institute',
        'inst_address' => '',
        'inst_email' => '',
        'inst_mobile' => '',
        'inst_landline' => '',
        'admin_mobile' => '',
        'inst_website' => '',
        'inst_logo' => '',
        'admission_enabled' => '0',
        'admission_fee' => '1000',
        'sms_enabled' => '0',
        'sms_method' => 'api',
        'sms_username' => '',
        'sms_password' => '',
        'sms_mask' => '',
        'sms_url_key' => '',
        'sms_token' => '',
        'sms_token_exp' => '0',
        'sms_attendance' => '1',
        'sms_payment' => '1',
        'sms_idcard' => '1',
        'tpl_idcard' => 'Welcome to {institute}! Dear {name}, your Student ID is {id}. View your ID card: {link}',
        'tpl_attendance' => '{institute}: {name} (ID {id}) attended {class} on {date} at {time}.',
        'tpl_payment' => '{institute}: Payment of Rs.{amount} received for {class} - {month}. Student: {name} (ID {id}). Thank you!',
        'tpl_admission' => '{institute}: Admission fee Rs.{amount} received from {name} (ID {id}). Thank you!',
        'grace_before' => '30',
        'grace_after' => '30',
        'card_color' => '#4f46e5',
    ];
}

function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null || $key === '__reload') {
        $cache = settings_defaults();
        foreach (q('SELECT skey, svalue FROM settings')->fetchAll() as $r) $cache[$r['skey']] = $r['svalue'];
        if ($key === '__reload') return null;
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, $value): void
{
    q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, (string)$value]);
}
