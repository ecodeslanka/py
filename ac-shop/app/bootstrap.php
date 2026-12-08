<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$CONFIG = require APP_ROOT . '/config.php';
date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Colombo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('acshop_sess');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ------------------------------------------------------------------ DB */
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $host = $CONFIG['db_host'];
    $port = (int)($CONFIG['db_port'] ?? 3306);
    $name = $CONFIG['db_name'];
    try {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $CONFIG['db_user'], $CONFIG['db_pass'], $opts);
    } catch (PDOException $ex) {
        // Database does not exist yet -> create it
        if (str_contains($ex->getMessage(), 'Unknown database')) {
            $tmp = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $CONFIG['db_user'], $CONFIG['db_pass'], $opts);
            $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $CONFIG['db_user'], $CONFIG['db_pass'], $opts);
        } else {
            http_response_code(500);
            exit('<h2 style="font-family:sans-serif">Database connection failed</h2><p style="font-family:sans-serif">Check the database settings in <b>config.php</b>.<br><small>' . htmlspecialchars($ex->getMessage()) . '</small></p>');
        }
    }
    // keep MySQL dates (NOW/CURDATE) in the same time zone as PHP
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    install_if_needed($pdo);
    migrate($pdo);
    return $pdo;
}

/** Small upgrades for databases created by older versions */
function migrate(PDO $pdo): void
{
    $v = (int)$pdo->query("SELECT svalue FROM settings WHERE skey='db_version'")->fetchColumn();
    if ($v >= 4) return;
    if ($v < 2) migrate_v2($pdo);
    if ($v < 3) migrate_v3($pdo);
    // v4: installation date — services are counted from it
    if (!$pdo->query("SHOW COLUMNS FROM invoices LIKE 'installation_date'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE invoices ADD installation_date DATE NULL AFTER doc_date");
        $pdo->exec("UPDATE invoices SET installation_date = doc_date WHERE doc_type='invoice'");
    }
    $pdo->exec("INSERT INTO settings (skey, svalue) VALUES ('db_version','4') ON DUPLICATE KEY UPDATE svalue='4'");
}

function migrate_v3(PDO $pdo): void
{
    // v3: several warranties per invoice line
    $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_item_warranties (
      id INT AUTO_INCREMENT PRIMARY KEY, invoice_id INT NOT NULL, invoice_item_id INT NOT NULL, warranty_id INT NULL,
      name VARCHAR(150) NOT NULL, period_count INT NOT NULL DEFAULT 1, period_unit ENUM('days','weeks','months','years') NOT NULL DEFAULT 'years',
      expiry_date DATE NULL, KEY (invoice_item_id), KEY (invoice_id), KEY (expiry_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("INSERT INTO invoice_item_warranties (invoice_id, invoice_item_id, warranty_id, name, period_count, period_unit, expiry_date)
      SELECT ii.invoice_id, ii.id, w.id, w.name, w.period_count, w.period_unit, ii.warranty_expiry
      FROM invoice_items ii JOIN warranties w ON w.id = ii.warranty_id
      WHERE NOT EXISTS (SELECT 1 FROM invoice_item_warranties x WHERE x.invoice_item_id = ii.id)");
}

function migrate_v2(PDO $pdo): void
{
    if (!$pdo->query("SHOW COLUMNS FROM invoices LIKE 'public_token'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE invoices ADD public_token VARCHAR(32) NULL, ADD UNIQUE KEY uq_public_token (public_token)");
    }
    $st = $pdo->prepare("UPDATE invoices SET public_token=? WHERE id=?");
    foreach ($pdo->query("SELECT id FROM invoices WHERE public_token IS NULL")->fetchAll(PDO::FETCH_COLUMN) as $id) $st->execute([new_public_token(), $id]);
    // add the {link} placeholder to existing invoice / quotation SMS templates
    $up = $pdo->prepare("UPDATE settings SET svalue = CONCAT(svalue, ' View: {link}') WHERE skey=? AND svalue NOT LIKE '%{link}%'");
    $up->execute(['sms_tpl_invoice']);
    $up->execute(['sms_tpl_quotation']);
}

function new_public_token(): string { return bin2hex(random_bytes(8)); }

function install_if_needed(PDO $pdo): void
{
    $exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($exists) return;
    $sql = file_get_contents(APP_ROOT . '/app/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
    // Default login: admin / admin123
    $st = $pdo->prepare("INSERT INTO users (user_type, username, full_name, description, password_hash) VALUES ('admin','admin','Administrator','Default administrator',?)");
    $st->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
    $defaults = [
        'shop_name' => 'My AC Shop',
        'tagline' => 'Cool comfort, expert care',
        'address' => '',
        'mobile1' => '',
        'invoice_prefix' => 'INV-',
        'quotation_prefix' => 'QT-',
        'claim_prefix' => 'WC-',
        'currency' => 'Rs.',
        'service_reminder_days' => '3',
        'sms_enabled' => '0',
        'sms_provider' => 'dialog_url',
        'sms_method' => 'GET',
        'sms_phone_format' => '0',
        'sms_tpl_invoice' => 'Dear {customer}, thank you for shopping at {shop}. Invoice {invoice_no} total {total}, paid {paid}, balance {balance}. View bill: {link}',
        'sms_tpl_quotation' => 'Dear {customer}, your quotation {invoice_no} from {shop} totals {total}. View: {link} Call {shop_mobile}',
        'sms_tpl_service' => 'Dear {customer}, your AC service ({service}) for {item} is due on {due_date}. Please call {shop} on {shop_mobile} to book a time.',
        'sms_tpl_claim' => 'Dear {customer}, your warranty claim {claim_no} for {item} is now {status}. {shop} - {shop_mobile}',
        'invoice_footer' => '<b>Thank you for your business!</b><br>Goods once sold are not returnable. Warranty is void if the unit is damaged by misuse or power fluctuation.',
    ];
    $st = $pdo->prepare("INSERT INTO settings (skey, svalue) VALUES (?,?)");
    foreach ($defaults as $k => $v) $st->execute([$k, $v]);
}

/* ------------------------------------------------------------- helpers */
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function base_path(): string
{
    global $CONFIG;
    static $b = null;
    if ($b !== null) return $b;
    if (!empty($CONFIG['base_url'])) return $b = rtrim($CONFIG['base_url'], '/');
    $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $b;
}
/** Full address (with domain) used in SMS links. Set it in SMS Settings for links to work outside your network. */
function public_url(string $path = ''): string
{
    $root = rtrim((string)setting('public_url'), '/');
    if ($root === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $root = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $root . '/' . ltrim($path, '/');
}
function bill_link(array $inv): string { return $inv['public_token'] ? public_url('b/' . $inv['public_token']) : ''; }

function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $f = APP_ROOT . '/' . ltrim($path, '/');
    return url($path) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session expired. Please go back, refresh the page and try again.');
    }
}

function post(string $k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function get(string $k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function num($v): float { return round((float)str_replace(',', '', (string)$v), 2); }

$__settings = null;
function setting(string $k, $d = '')
{
    global $__settings;
    if ($__settings === null) {
        $__settings = [];
        foreach (db()->query("SELECT skey, svalue FROM settings") as $r) $__settings[$r['skey']] = $r['svalue'];
    }
    return ($__settings[$k] ?? '') !== '' ? $__settings[$k] : $d;
}
function save_setting(string $k, $v): void
{
    global $__settings;
    db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)")->execute([$k, (string)$v]);
    $__settings[$k] = (string)$v;
}

function money($v, bool $sym = true): string
{
    $s = number_format((float)$v, 2);
    return $sym ? setting('currency', 'Rs.') . ' ' . $s : $s;
}
function fdate($d): string { return $d ? date('d M Y', strtotime((string)$d)) : '-'; }
function fdatetime($d): string { return $d ? date('d M Y, h:i A', strtotime((string)$d)) : '-'; }

function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

/** Upload an image to /uploads and return the relative path or null */
function upload_image(string $field, string $prefix): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) { flash('error', 'Only PNG, JPG, GIF or WEBP images are allowed.'); return null; }
    if (@getimagesize($_FILES[$field]['tmp_name']) === false) { flash('error', 'Uploaded file is not a valid image.'); return null; }
    if ($_FILES[$field]['size'] > 4 * 1024 * 1024) { flash('error', 'Image must be smaller than 4 MB.'); return null; }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    if (!is_dir(APP_ROOT . '/uploads')) mkdir(APP_ROOT . '/uploads', 0775, true);
    move_uploaded_file($_FILES[$field]['tmp_name'], APP_ROOT . '/uploads/' . $name);
    return 'uploads/' . $name;
}

/** Add a warranty period to a date */
function add_period(string $date, int $count, string $unit): string
{
    $unit = in_array($unit, ['days', 'weeks', 'months', 'years'], true) ? $unit : 'months';
    return date('Y-m-d', strtotime("$date +$count $unit"));
}
function period_text(int $count, string $unit): string
{
    $u = $count == 1 ? rtrim($unit, 's') : $unit;
    return $count . ' ' . ucfirst($u);
}

function next_doc_no(string $type): string
{
    $prefix = $type === 'quotation' ? setting('quotation_prefix', 'QT-') : setting('invoice_prefix', 'INV-');
    $last = val("SELECT doc_no FROM invoices WHERE doc_type=? AND doc_no LIKE ? ORDER BY id DESC LIMIT 1", [$type, $prefix . '%']);
    $n = $last ? ((int)preg_replace('/\D/', '', substr($last, strlen($prefix)))) + 1 : 1;
    do {
        $no = $prefix . str_pad((string)$n, 5, '0', STR_PAD_LEFT);
        $n++;
    } while (val("SELECT COUNT(*) FROM invoices WHERE doc_type=? AND doc_no=?", [$type, $no]));
    return $no;
}

function paginate(int $total, int $per = 25): array
{
    $page = max(1, (int)get('page', 1));
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}
function pager_links(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $qs = $_GET; unset($qs['route']);
    $h = '<nav class="pager">';
    for ($i = max(1, $p['page'] - 3); $i <= min($p['pages'], $p['page'] + 3); $i++) {
        $qs['page'] = $i;
        $h .= '<a class="' . ($i == $p['page'] ? 'on' : '') . '" href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

/* ---------------------------------------------------------------- auth */
function user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return (user()['user_type'] ?? '') === 'admin'; }
function require_login(): void { if (!user()) redirect('login'); }
function require_admin(): void
{
    if (!is_admin()) { flash('error', 'Only administrators can access that page.'); redirect(''); }
}

/** Counts for the notification bell */
function notif_counts(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $days = (int)setting('service_reminder_days', 3);
    $c = [
        'overdue'  => (int)val("SELECT COUNT(*) FROM service_schedules WHERE status='pending' AND due_date < CURDATE()"),
        'today'    => (int)val("SELECT COUNT(*) FROM service_schedules WHERE status='pending' AND due_date = CURDATE()"),
        'upcoming' => (int)val("SELECT COUNT(*) FROM service_schedules WHERE status='pending' AND due_date > CURDATE() AND due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$days]),
        'claims'   => (int)val("SELECT COUNT(*) FROM warranty_claims WHERE status IN ('open','in_progress')"),
    ];
    $c['total'] = $c['overdue'] + $c['today'] + $c['upcoming'] + $c['claims'];
    return $c;
}

require __DIR__ . '/layout.php';
require __DIR__ . '/sms.php';
require __DIR__ . '/invoice_lib.php';
