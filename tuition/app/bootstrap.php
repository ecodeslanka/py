<?php
// Core bootstrap: config, session, database, tenancy, helpers.
$CONFIG = require __DIR__ . '/../config.php';
date_default_timezone_set($CONFIG['timezone']);

define('ROOT', dirname(__DIR__));
$__base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE', $__base === '/' ? '' : $__base);

if (PHP_SAPI !== 'cli') {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_name('TUITIONSESS');
    session_start();
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/audit.php';
require __DIR__ . '/sms.php';
require __DIR__ . '/status.php';
require __DIR__ . '/idcard.php';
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

function run_sql_file(PDO $pdo, string $file): void
{
    $sql = preg_replace('~^\s*--.*$~m', '', file_get_contents($file));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $pdo->exec($stmt);
}

function migrate(PDO $pdo): void
{
    $has = fn($t) => (bool)$pdo->query("SHOW TABLES LIKE " . $pdo->quote($t))->fetchColumn();
    if ($has('audit_log') && $has('institutes')) return;

    if ($has('students') && !$has('institutes')) {
        upgrade_v1($pdo);
    } else {
        run_sql_file($pdo, ROOT . '/schema.sql');
    }
    // default super admin
    if (!$pdo->query('SELECT COUNT(*) FROM users WHERE is_super = 1')->fetchColumn()) {
        $st = $pdo->prepare('INSERT INTO users (username, name, password_hash, is_super, active) VALUES (?,?,?,1,1)');
        $st->execute(['superadmin', 'Super Admin', password_hash('super123', PASSWORD_DEFAULT)]);
        $_SESSION['first_run'] = 1;
    }
}

/** Upgrade a single-institute v1 database to multi-institute v2 (data goes to institute #1). */
function upgrade_v1(PDO $pdo): void
{
    $cols = fn($t) => array_column($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(), 'Field');
    run_sql_file($pdo, ROOT . '/schema.sql'); // creates the new tables (institutes, roles, audit_log)
    $name = $pdo->query("SELECT svalue FROM settings WHERE skey = 'inst_name'")->fetchColumn() ?: 'My Tuition Institute';
    $pdo->prepare('INSERT INTO institutes (id, name) VALUES (1, ?)')->execute([$name]);

    foreach (['grades', 'subjects', 'teachers', 'classes', 'attendance', 'payments', 'sms_log', 'students'] as $t) {
        if (!in_array('institute_id', $cols($t), true)) {
            $pdo->exec("ALTER TABLE `$t` ADD COLUMN institute_id INT NOT NULL DEFAULT 1 AFTER id, ADD KEY idx_{$t}_inst2 (institute_id)");
        }
    }
    foreach (['student_no', 'custom_id', 'qr_code'] as $idx) {
        try { $pdo->exec("ALTER TABLE students DROP INDEX `$idx`"); } catch (PDOException $e) { /* already gone */ }
    }
    $pdo->exec('ALTER TABLE students ADD UNIQUE KEY uq_inst_no (institute_id, student_no), ADD UNIQUE KEY uq_inst_custom (institute_id, custom_id), ADD UNIQUE KEY uq_inst_qr (institute_id, qr_code)');

    if (!in_array('institute_id', $cols('settings'), true)) {
        $pdo->exec('ALTER TABLE settings ADD COLUMN institute_id INT NOT NULL DEFAULT 1 FIRST, DROP PRIMARY KEY, ADD PRIMARY KEY (institute_id, skey)');
    }
    $uc = $cols('users');
    $add = [];
    foreach ([
        'institute_id' => 'INT NULL AFTER id', 'role_id' => 'INT NULL AFTER institute_id', 'email' => 'VARCHAR(150) NULL', 'mobile' => 'VARCHAR(20) NULL',
        'is_super' => 'TINYINT(1) NOT NULL DEFAULT 0', 'active' => 'TINYINT(1) NOT NULL DEFAULT 1', 'last_login' => 'DATETIME NULL',
    ] as $c => $def) if (!in_array($c, $uc, true)) $add[] = "ADD COLUMN $c $def";
    if ($add) $pdo->exec('ALTER TABLE users ' . implode(', ', $add));

    $roles = create_default_roles(1, $pdo);
    $pdo->prepare('UPDATE users SET institute_id = 1, role_id = ? WHERE is_super = 0')->execute([$roles['Admin']]);
}

// ---------------------------------------------------------------- query helpers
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

// ---------------------------------------------------------------- settings (per institute)
function settings_defaults(int $inst): array
{
    if ($inst === 0) return ['platform_name' => 'Tuition Cloud', 'platform_tagline' => 'Class management for tuition institutes'];
    return [
        'inst_name' => (string)(qv('SELECT name FROM institutes WHERE id = ?', [$inst]) ?: 'My Tuition Institute'),
        'inst_address' => '', 'inst_email' => '', 'inst_mobile' => '', 'inst_landline' => '', 'admin_mobile' => '', 'inst_website' => '', 'inst_logo' => '',
        'admission_enabled' => '0', 'admission_fee' => '1000',
        'sms_enabled' => '0', 'sms_method' => 'api', 'sms_username' => '', 'sms_password' => '', 'sms_mask' => '', 'sms_url_key' => '',
        'sms_token' => '', 'sms_token_exp' => '0',
        'sms_attendance' => '1', 'sms_payment' => '1', 'sms_idcard' => '1',
        'tpl_idcard' => 'Welcome to {institute}! Dear {name}, your Student ID is {id}. View your ID card: {link}',
        'tpl_attendance' => '{institute}: {name} (ID {id}) attended {class} on {date} at {time}.',
        'tpl_payment' => '{institute}: Payment of Rs.{amount} received for {class} - {month}. Student: {name} (ID {id}). Thank you!',
        'tpl_admission' => '{institute}: Admission fee Rs.{amount} received from {name} (ID {id}). Thank you!',
        'grace_before' => '30', 'grace_after' => '30',
        // ID card design
        'card_template' => 'white',
        'card_color' => '#4f46e5',
        'card_bg' => '#4f46e5', 'card_bg2' => '#1e1b4b', 'card_text' => '#ffffff',
        'card_title' => 'Student ID Card',
        'card_footer' => 'Please bring this card to every class.',
        'card_show_classes' => '1', 'card_show_mobile' => '0', 'card_show_contact' => '1',
        'blank_prefix' => 'C', 'blank_label' => 'Card No',
    ];
}

function setting(string $key, $default = null)
{
    static $cache = [];
    $inst = iid() ?? 0;
    if ($key === '__reload') { $cache = []; return null; }
    if (!isset($cache[$inst])) {
        $cache[$inst] = settings_defaults($inst);
        foreach (q('SELECT skey, svalue FROM settings WHERE institute_id = ?', [$inst])->fetchAll() as $r) $cache[$inst][$r['skey']] = $r['svalue'];
    }
    return $cache[$inst][$key] ?? $default;
}

function set_setting(string $key, $value, ?int $inst = null): void
{
    $inst = $inst ?? (iid() ?? 0);
    q('INSERT INTO settings (institute_id, skey, svalue) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$inst, $key, (string)$value]);
}
