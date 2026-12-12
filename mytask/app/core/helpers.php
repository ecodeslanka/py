<?php
/**
 * MyTask core helpers: database, request, response, security, formatting.
 */

// ---------------------------------------------------------------- config
function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $file = BASE_PATH . '/config.php';
        $cfg = file_exists($file) ? require $file : [];
    }
    $val = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($val) || !array_key_exists($part, $val)) return $default;
        $val = $val[$part];
    }
    return $val;
}

// ---------------------------------------------------------------- database
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('db.host', '127.0.0.1'), config('db.port', 3306), config('db.name', 'mytask'));
        $pdo = new PDO($dsn, config('db.user', 'root'), config('db.pass', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params) === $params ? $params : $params);
    return $st;
}
function row(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r ?: null; }
function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function val(string $sql, array $params = []) { $v = q($sql, $params)->fetchColumn(); return $v === false ? null : $v; }

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}

function update(string $table, array $data, string $where, array $params = []): int
{
    $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($data)));
    return q("UPDATE `$table` SET $set WHERE $where", array_merge(array_values($data), $params))->rowCount();
}

function transaction(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

// ---------------------------------------------------------------- request
function method(): string { return strtoupper($_POST['_method'] ?? $_SERVER['REQUEST_METHOD'] ?? 'GET'); }
function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}
function input_int(string $key, ?int $default = null): ?int { $v = input($key); return ($v === null || $v === '') ? $default : (int) $v; }
function input_dec(string $key, float $default = 0): string { $v = input($key); return number_format(is_numeric($v) ? (float) $v : $default, 2, '.', ''); }
function checkbox(string $key): int { return !empty($_POST[$key]) ? 1 : 0; }
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }
function is_ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest' || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'); }

// ---------------------------------------------------------------- response
function base_url(): string
{
    $u = rtrim((string) config('app.url', ''), '/');
    if ($u) return $u;
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    $v = file_exists($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $v;
}
function redirect(string $to): never
{
    if (!preg_match('#^https?://#', $to)) $to = url($to);
    header('Location: ' . $to);
    exit;
}
function back(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && str_starts_with($ref, base_url())) { header('Location: ' . $ref); exit; }
    redirect('/');
}
function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    if (is_ajax()) json_out(['error' => $message ?: 'Error ' . $code], $code);
    $titles = [403 => 'Access denied', 404 => 'Page not found', 419 => 'Session expired', 429 => 'Too many requests', 500 => 'Server error'];
    echo view('errors', ['code' => $code, 'title' => $titles[$code] ?? 'Error', 'message' => $message], 'public');
    exit;
}

// ---------------------------------------------------------------- views
function e($v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function view(string $name, array $data = [], ?string $layout = null): string
{
    $file = BASE_PATH . '/app/views/' . $name . '.php';
    if (!file_exists($file)) throw new RuntimeException("View not found: $name");
    extract($data, EXTR_SKIP);
    ob_start();
    include $file;
    $content = ob_get_clean();
    if ($layout) {
        $data['content'] = $content;
        extract($data, EXTR_SKIP);
        ob_start();
        include BASE_PATH . '/app/views/layouts/' . $layout . '.php';
        return ob_get_clean();
    }
    return $content;
}
function render(string $name, array $data = [], string $layout = 'app'): never { echo view($name, $data, $layout); exit; }
function partial(string $name, array $data = []): void { echo view('partials/' . $name, $data); }

function flash(string $type, string $msg): void { $_SESSION['_flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }
function old(string $key, $default = '') { return $_SESSION['_old'][$key] ?? $default; }
function keep_old(): void { $_SESSION['_old'] = $_POST; unset($_SESSION['_old']['password'], $_SESSION['_old']['_csrf']); }
function clear_old(): void { unset($_SESSION['_old']); }

function selected($a, $b): string { return (string) $a === (string) $b ? 'selected' : ''; }
function checked($v): string { return $v ? 'checked' : ''; }

// ---------------------------------------------------------------- security
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) abort(419, 'Your session expired. Please go back, refresh and try again.');
}

function token(int $bytes = 24): string { return bin2hex(random_bytes($bytes)); }
function uuid4(): string
{
    $d = random_bytes(16);
    $d[6] = chr(ord($d[6]) & 0x0f | 0x40);
    $d[8] = chr(ord($d[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}
function short_ref(string $prefix = ''): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < 7; $i++) $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    return $prefix . $s;
}

/** Encrypt secrets at rest (provider credentials). */
function encrypt_secret(string $plain): string
{
    $key = hash('sha256', (string) config('app.key'), true);
    $iv = random_bytes(12);
    $tag = '';
    $c = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}
function decrypt_secret(?string $enc): string
{
    if (!$enc) return '';
    $raw = base64_decode($enc, true);
    if ($raw === false || strlen($raw) < 29) return '';
    $key = hash('sha256', (string) config('app.key'), true);
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? '' : $p;
}
function sign_value(string $v): string { return hash_hmac('sha256', $v, (string) config('app.key')); }

/** Simple fixed-window rate limiter stored in DB. Returns false when limit exceeded. */
function rate_limit(string $key, int $max, int $windowSeconds): bool
{
    $now = gmdate('Y-m-d H:i:s');
    $r = row('SELECT hits, window_start FROM rate_limits WHERE rl_key=?', [$key]);
    if (!$r || strtotime($r['window_start'] . ' UTC') < time() - $windowSeconds) {
        q('REPLACE INTO rate_limits (rl_key,hits,window_start) VALUES (?,1,?)', [$key, $now]);
        return true;
    }
    if ($r['hits'] >= $max) return false;
    q('UPDATE rate_limits SET hits=hits+1 WHERE rl_key=?', [$key]);
    return true;
}

/** Simple arithmetic captcha for public forms (spam protection). */
function captcha_question(string $form): string
{
    $a = random_int(1, 9); $b = random_int(1, 9);
    $_SESSION['_captcha'][$form] = $a + $b;
    return "$a + $b";
}
function captcha_check(string $form): bool
{
    $ok = isset($_SESSION['_captcha'][$form]) && (int) input('captcha') === (int) $_SESSION['_captcha'][$form];
    unset($_SESSION['_captcha'][$form]);
    // honeypot
    return $ok && empty($_POST['website_hp']);
}

// ---------------------------------------------------------------- dates (UTC storage)
function now_utc(): string { return gmdate('Y-m-d H:i:s'); }
function tz(): string { $t = current_tenant(); return $t['timezone'] ?? config('app.timezone', 'Asia/Colombo'); }
/** Convert a local datetime string (tenant tz) to UTC 'Y-m-d H:i:s'. */
function to_utc(string $local, ?string $tz = null): string
{
    $d = new DateTime($local, new DateTimeZone($tz ?: tz()));
    $d->setTimezone(new DateTimeZone('UTC'));
    return $d->format('Y-m-d H:i:s');
}
/** Convert a UTC datetime to local, formatted. */
function local(?string $utc, string $fmt = 'Y-m-d H:i', ?string $tz = null): string
{
    if (!$utc) return '';
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone($tz ?: tz()));
    return $d->format($fmt);
}
function nice_dt(?string $utc, ?string $tz = null): string { return local($utc, 'D, j M Y · g:i A', $tz); }
function nice_date(?string $d): string { return $d ? date('D, j M Y', strtotime($d)) : ''; }
function today_local(?string $tz = null): string { return (new DateTime('now', new DateTimeZone($tz ?: tz())))->format('Y-m-d'); }
function weekdays(): array { return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']; }

// ---------------------------------------------------------------- formatting
function money($amount, ?string $currency = null): string
{
    $currency = $currency ?: (current_tenant()['currency'] ?? 'LKR');
    return $currency . ' ' . number_format((float) $amount, 2);
}
function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s ?: 'business';
}
function jdec(?string $json, $default = []) { if (!$json) return $default; $v = json_decode($json, true); return $v === null ? $default : $v; }
function jenc($v): string { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function status_badge(string $status, ?array $workflow = null): string
{
    $label = ucwords(str_replace('_', ' ', $status));
    $color = '';
    foreach (($workflow['statuses'] ?? []) as $s) if ($s['key'] === $status) { $label = $s['label']; $color = $s['color'] ?? ''; }
    $style = $color ? ' style="--badge:' . e($color) . '"' : '';
    return '<span class="badge badge-' . e(preg_replace('/[^a-z_]/', '', $status)) . '"' . $style . '>' . e($label) . '</span>';
}
function normalize_phone(?string $p): string
{
    $p = preg_replace('/[^0-9+]/', '', (string) $p);
    if ($p === '') return '';
    $cc = (string) config('app.default_country_code', '94');
    if (str_starts_with($p, '00')) $p = '+' . substr($p, 2);
    if (str_starts_with($p, '0')) $p = '+' . $cc . substr($p, 1);
    if (!str_starts_with($p, '+')) $p = '+' . $p;
    return $p;
}
function valid_email(?string $e): bool { return (bool) filter_var($e, FILTER_VALIDATE_EMAIL); }

// ---------------------------------------------------------------- i18n (English first; Sinhala/Tamil ready)
function __(string $key, array $repl = []): string
{
    static $dict = [];
    $lang = $_SESSION['lang'] ?? (current_user()['language'] ?? 'en');
    if (!isset($dict[$lang])) {
        $f = BASE_PATH . '/lang/' . basename($lang) . '.php';
        $dict[$lang] = file_exists($f) ? require $f : [];
    }
    $s = $dict[$lang][$key] ?? $key;
    foreach ($repl as $k => $v) $s = str_replace('{' . $k . '}', (string) $v, $s);
    return $s;
}

// ---------------------------------------------------------------- platform settings
function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (rows('SELECT * FROM platform_settings') as $r) $cache[$r['skey']] = $r['is_encrypted'] ? decrypt_secret($r['svalue']) : $r['svalue']; }
        catch (Throwable $e) {}
    }
    return $cache[$key] ?? $default;
}
function set_setting(string $key, ?string $value, bool $encrypt = false): void
{
    q('REPLACE INTO platform_settings (skey, svalue, is_encrypted) VALUES (?,?,?)', [$key, $encrypt && $value !== null && $value !== '' ? encrypt_secret($value) : $value, $encrypt ? 1 : 0]);
}

// ---------------------------------------------------------------- audit
function audit(string $action, ?string $entity = null, ?int $entityId = null, array $meta = [], ?int $tenantId = null): void
{
    try {
        insert('audit_logs', [
            'tenant_id' => $tenantId ?? (current_tenant()['id'] ?? null),
            'user_id' => current_user()['id'] ?? null,
            'impersonator_id' => $_SESSION['impersonator_id'] ?? null,
            'action' => $action, 'entity' => $entity, 'entity_id' => $entityId,
            'meta' => $meta ? jenc($meta) : null, 'ip' => client_ip(),
        ]);
    } catch (Throwable $e) { app_log('audit failed: ' . $e->getMessage()); }
}
function app_log(string $msg): void
{
    @file_put_contents(BASE_PATH . '/storage/logs/app-' . gmdate('Y-m-d') . '.log', '[' . now_utc() . '] ' . $msg . PHP_EOL, FILE_APPEND);
}

// ---------------------------------------------------------------- pagination
function paginate(string $sql, array $params, int $perPage = 25): array
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $total = (int) val('SELECT COUNT(*) FROM (' . $sql . ') t', $params);
    $items = rows($sql . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $perPage))];
}
function page_url(int $p): string { $q = $_GET; $q['page'] = $p; return '?' . http_build_query($q); }
