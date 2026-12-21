<?php
// Core helpers: config, database, JSON responses, auth.
declare(strict_types=1);

if (!defined('QP_ROOT')) {
    http_response_code(403);
    exit;
}

function cfg(string $key = null)
{
    static $c = null;
    if ($c === null) {
        $c = require QP_ROOT . '/config.php';
        if (is_file(QP_ROOT . '/config.local.php')) {
            $c = array_replace_recursive($c, require QP_ROOT . '/config.local.php');
        }
    }
    if ($key === null) return $c;
    $v = $c;
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return null;
        $v = $v[$k];
    }
    return $v;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $d = cfg('db');
        $dsn = "mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $d['user'], $d['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $off = (new DateTime('now', new DateTimeZone(cfg('timezone'))))->format('P');
        $pdo->exec("SET time_zone = '$off'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

class ApiError extends Exception
{
    public int $status;
    public function __construct(string $msg, int $status = 400) { parent::__construct($msg); $this->status = $status; }
}

function fail(string $msg, int $status = 400): void { throw new ApiError($msg, $status); }

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function input(): array
{
    static $in = null;
    if ($in === null) {
        $raw = file_get_contents('php://input');
        $in = $raw ? (json_decode($raw, true) ?: []) : [];
        $in = array_merge($_GET, $_POST, $in);
        unset($in['_r']);
    }
    return $in;
}
function in_str(string $k, string $def = ''): string { $v = input()[$k] ?? $def; return is_scalar($v) ? trim((string)$v) : $def; }
function in_num(string $k, float $def = 0): float { $v = input()[$k] ?? $def; return is_numeric($v) ? (float)$v : $def; }
function in_int(string $k, int $def = 0): int { $v = input()[$k] ?? $def; return is_numeric($v) ? (int)$v : $def; }
function require_fields(array $keys): void
{
    foreach ($keys as $k) if (in_str($k) === '') fail("$k is required", 422);
}

/** Normalise a Sri Lankan mobile to 9 digits (7XXXXXXXX). Returns '' if invalid. */
function norm_mobile(string $m): string
{
    $d = preg_replace('/\D/', '', $m);
    if (strlen($d) === 11 && str_starts_with($d, '94')) $d = substr($d, 2);
    if (strlen($d) === 10 && $d[0] === '0') $d = substr($d, 1);
    return preg_match('/^7\d{8}$/', $d) ? $d : '';
}

function now(): string { return date('Y-m-d H:i:s'); }
function money($v): float { return round((float)$v, 2); }

function next_counter(int $shopId, string $name): int
{
    q('INSERT INTO counters (shop_id, name, value) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE value = LAST_INSERT_ID(value + 1)', [$shopId, $name]);
    $id = (int)db()->lastInsertId();
    return $id ?: 1;
}

// ---------------------------------------------------------------- auth

const ALL_PERMISSIONS = [
    'billing'     => 'Billing / POS',
    'discount'    => 'Give discounts & edit bill price',
    'void_sale'   => 'Void bills',
    'items'       => 'Create & edit items',
    'price_change'=> 'Change prices',
    'grn'         => 'GRN (receive stock)',
    'stock_adjust'=> 'Stock adjustments',
    'customers'   => 'Customers',
    'expenses'    => 'Expenses',
    'reports'     => 'Sales & stock reports',
    'profit'      => 'Profit report & cost prices',
    'settings'    => 'Shop & printer settings',
    'users'       => 'Users & permissions',
];

function issue_token(int $userId): string
{
    $token = bin2hex(random_bytes(32));
    $days = (int)cfg('token_ttl_days');
    q('INSERT INTO auth_tokens (user_id, token_hash, device, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))',
        [$userId, hash('sha256', $token), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 150), $days]);
    return $token;
}

function bearer_token(): string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) if (strtolower($k) === 'authorization') $h = $v;
    }
    if (!$h && isset($_SERVER['HTTP_X_AUTH_TOKEN'])) return $_SERVER['HTTP_X_AUTH_TOKEN'];
    return preg_match('/Bearer\s+(\S+)/i', $h, $m) ? $m[1] : '';
}

/** Returns the logged in user (with shop) or fails with 401. */
function auth(): array
{
    static $user = null;
    if ($user !== null) return $user;
    $t = bearer_token();
    if ($t === '') fail('Please log in', 401);
    $u = row('SELECT u.*, t.id AS token_id FROM auth_tokens t JOIN users u ON u.id = t.user_id
              WHERE t.token_hash = ? AND t.expires_at > NOW()', [hash('sha256', $t)]);
    if (!$u || !$u['active']) fail('Session expired. Please log in again.', 401);
    shop_check((int)$u['shop_id']);
    q('UPDATE auth_tokens SET last_used = NOW() WHERE id = ?', [$u['token_id']]);
    $u['perms'] = $u['role'] === 'owner' ? array_keys(ALL_PERMISSIONS) : (json_decode($u['permissions'] ?? '[]', true) ?: []);
    $user = $u;
    return $user;
}

/** Stops shops the super admin suspended, or whose subscription expired. */
function shop_check(int $shopId): void
{
    $s = row('SELECT status, expires_at FROM shops WHERE id = ?', [$shopId]);
    if (!$s) fail('Shop not found', 401);
    if ($s['status'] === 'suspended') fail('This shop account is suspended. Please contact support.', 403);
    if ($s['expires_at'] && $s['expires_at'] < date('Y-m-d')) fail('Your subscription expired on ' . $s['expires_at'] . '. Please contact support to renew.', 403);
}

function can(string $perm): bool { return in_array($perm, auth()['perms'], true); }
function need(string $perm): void { if (!can($perm)) fail('You do not have permission: ' . (ALL_PERMISSIONS[$perm] ?? $perm), 403); }
function need_any(array $perms): void
{
    foreach ($perms as $p) if (can($p)) return;
    fail('You do not have permission for this', 403);
}
function shop_id(): int { return (int)auth()['shop_id']; }
