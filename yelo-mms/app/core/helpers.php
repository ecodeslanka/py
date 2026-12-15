<?php
declare(strict_types=1);

function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

function app_version(): string
{
    $f = BASE_PATH . '/VERSION';
    return is_file($f) ? trim((string)file_get_contents($f)) : '0.0.0';
}

function app_log(string $level, string $msg): void
{
    @file_put_contents(STORAGE_PATH . '/logs/app-' . date('Y-m-d') . '.log', '[' . date('Y-m-d H:i:s') . "] $level: $msg\n", FILE_APPEND | LOCK_EX);
}

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route = '', array $params = []): string
{
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    if (str_ends_with($base, '/install')) {
        $base = substr($base, 0, -8);
    }
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return $base . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

/** URL of a file inside the web folder (e.g. an uploaded picture). Full URLs pass through. */
function public_url(string $path): string
{
    if (preg_match('#^https?://#i', $path)) return $path;
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    return $base . '/' . ltrim(implode('/', array_map('rawurlencode', explode('/', $path))), '/');
}

function asset(string $path): string
{
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    if (str_ends_with($base, '/install')) {
        $base = substr($base, 0, -8);
    }
    $f = BASE_PATH . '/assets/' . $path;
    $v = is_file($f) ? filemtime($f) : 1;
    return $base . '/assets/' . $path . '?v=' . $v;
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function back(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? url('dashboard');
    header('Location: ' . $ref);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function is_ajax(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function input_int(string $key, int $default = 0): int
{
    $v = input($key);
    return ($v === null || $v === '') ? $default : (int)$v;
}

function input_dec(string $key, float $default = 0): float
{
    $v = input($key);
    return ($v === null || $v === '') ? $default : round((float)str_replace(',', '', (string)$v), 2);
}

function nullable_id($v): ?int
{
    $v = (int)$v;
    return $v > 0 ? $v : null;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function keep_old(): void
{
    $_SESSION['_old'] = $_POST;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

// CSRF -----------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        if (is_ajax()) {
            json_out(['ok' => false, 'message' => 'Your session has expired. Please reload the page.'], 419);
        }
        flash('error', 'Your session has expired. Please try again.');
        back();
    }
}

// Formatting -----------------------------------------------------------------
function money($v): string
{
    return number_format((float)$v, 2);
}

function qty($v): string
{
    return number_format((float)$v, 0);
}

function fdate($v, string $fmt = 'Y-m-d'): string
{
    if (!$v) {
        return '';
    }
    $t = strtotime((string)$v);
    return $t ? date($fmt, $t) : '';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

// Views ------------------------------------------------------------------------
function view(string $__view, array $__vars = [], ?string $__layout = 'app'): void
{
    // Internal names start with __ so a view variable such as $data or $name is never skipped by extract().
    $__file = APP_PATH . '/views/' . $__view . '.php';
    if (!is_file($__file)) {
        throw new RuntimeException("View not found: $__view");
    }
    extract($__vars, EXTR_SKIP);
    ob_start();
    require $__file;
    $content = ob_get_clean();
    if ($__layout === null) {
        echo $content;
        return;
    }
    require APP_PATH . '/views/layouts/' . $__layout . '.php';
}

function partial(string $__partial, array $__vars = []): void
{
    extract($__vars, EXTR_SKIP);
    require APP_PATH . '/views/partials/' . $__partial . '.php';
}

function abort(int $code, string $msg = ''): never
{
    http_response_code($code);
    if ($code === 403) {
        app_log('warning', '403 user=' . (Auth::id() ?? 0) . ' url=' . ($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($code === 404) {
        app_log('info', '404 url=' . ($_SERVER['REQUEST_URI'] ?? ''));
    }
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => $msg ?: ($code === 403 ? 'You do not have access to this action.' : 'Not found')], $code);
    }
    view('errors/' . ($code === 403 ? '403' : '404'), ['msg' => $msg], Auth::check() ? 'app' : 'blank');
    exit;
}

// Settings -------------------------------------------------------------------
function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (DB::all('SELECT `key`, `value` FROM settings') as $r) {
                $cache[$r['key']] = $r['value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    if (func_num_args() === 3) { // internal reset
        $cache = null;
        return null;
    }
    return $cache[$key] ?? $default;
}

function setting_set(string $key, $value): void
{
    DB::run('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`), updated_at=NOW()', [$key, $value]);
    setting('', null, true);
}

function locked_months(): array
{
    $v = json_decode((string)setting('locked_months', '[]'), true);
    return is_array($v) ? $v : [];
}

function month_locked(?string $date): bool
{
    if (!$date) {
        return false;
    }
    return in_array(substr($date, 0, 7), locked_months(), true);
}

function ensure_month_open(?string $date): void
{
    if (month_locked($date)) {
        throw new UserError('The month ' . substr((string)$date, 0, 7) . ' is locked. Ask an admin to unlock it.');
    }
}

// Audit ------------------------------------------------------------------------
function audit(string $description, string $subjectType = '', $subjectId = null, array $props = [], string $log = 'default'): void
{
    DB::run(
        'INSERT INTO activity_log (log_name, description, subject_type, subject_id, causer_id, properties, ip, created_at) VALUES (?,?,?,?,?,?,?,NOW())',
        [$log, $description, $subjectType ?: null, $subjectId, Auth::id(), $props ? json_encode($props, JSON_UNESCAPED_UNICODE) : null, client_ip()]
    );
}

/** Returns only the fields that changed, as old/new pairs. */
function diff_props(array $old, array $new): array
{
    $out = ['old' => [], 'new' => []];
    foreach ($new as $k => $v) {
        if (in_array($k, ['updated_at', 'updated_by', 'created_at', 'created_by'], true)) {
            continue;
        }
        if (!array_key_exists($k, $old) || (string)$old[$k] !== (string)$v) {
            $out['old'][$k] = $old[$k] ?? null;
            $out['new'][$k] = $v;
        }
    }
    return $out;
}

/** An error whose message is safe to show to the user. */
class UserError extends RuntimeException
{
}

function status_badge(string $status): string
{
    $map = [
        'pending' => 'gray', 'draft' => 'gray', 'open' => 'blue', 'processed' => 'blue', 'posted' => 'green',
        'stock_out_processed' => 'amber', 'unloaded' => 'purple', 'completed' => 'green', 'cancelled' => 'red',
        'unpaid' => 'red', 'part paid' => 'amber', 'paid' => 'green', 'finished' => 'gray', 'blocked' => 'red',
        'applied' => 'green', 'pending approval' => 'amber', 'rejected' => 'red', 'active' => 'green', 'inactive' => 'gray',
        'success' => 'green', 'failed' => 'red', 'rolled back' => 'amber', 'sent' => 'blue', 'closed' => 'gray', 'linked' => 'blue',
    ];
    $labels = ['stock_out_processed' => 'Stock out'];
    $c = $map[strtolower($status)] ?? 'gray';
    $label = $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    return '<span class="badge badge-' . $c . '">' . e($label) . '</span>';
}

/** Main status codes, as in the old system. The detail goes in status2. */
function sample_statuses(): array
{
    return ['SO', 'SR', 'SH', 'Reason'];
}

/** Detail choices for SO / SR. $hold = the "Samples On & Hold" list, which has its own choices. */
function sample_status_options(string $status, bool $hold = false): array
{
    return match ($status) {
        'SO' => $hold ? ['On & Return', '1st premium'] : ['On & Return', '1st premium', 'On & Hold'],
        'SR' => $hold ? ['Return', 'Other Chit', 'Free', 'Exchange', 'Ready Cash'] : ['Return - Price Issue', 'Return - Free Issue', 'Other Chit', 'Free', 'Exchange', 'Ready Cash'],
        default => [],
    };
}

function sample_reasons(): array
{
    return [1 => 'The sample has one more month [left]', 2 => 'Sample will be okay next month.', 3 => 'The shop is closed. / Not at home.', 4 => 'Phone is not working.'];
}

/** Options for a single status select: value "SO|On & Return", "SH|", "Reason|2". */
function sample_status_choices(bool $hold = false): string
{
    $h = '';
    foreach (['SO', 'SR'] as $st) {
        $h .= '<optgroup label="' . $st . '">';
        foreach (sample_status_options($st, $hold) as $o) $h .= '<option value="' . e($st . '|' . $o) . '">' . e($st . ' · ' . $o) . '</option>';
        $h .= '</optgroup>';
    }
    $h .= '<optgroup label="SH"><option value="SH|">SH · members (type the number)</option></optgroup><optgroup label="Reason">';
    foreach (sample_reasons() as $k => $v) $h .= '<option value="Reason|' . $k . '">Reason · ' . e($v) . '</option>';
    return $h . '</optgroup>';
}

/** "SO | On & Return", "SH | 5(no) Members", "Reason | Phone is not working." or "Assigned". */
function sample_status_label(?string $status, $status2 = null): string
{
    $status = (string)$status;
    $d = (string)($status2 ?? '');
    if ($status === 'Reason' || ($d !== '' && ctype_digit($d) && !in_array($status, ['SO', 'SR', 'SH'], true))) {
        $d = sample_reasons()[(int)$d] ?? $d;
    }
    return $d === '' ? $status : $status . ' | ' . $d;
}

/** SQL expression giving the same text as sample_status_label(), for reports. */
function sample_status_sql(string $a, string $st = 'status', string $d = 'status2'): string
{
    $r = implode(',', array_map(fn($x) => "'" . str_replace("'", "''", $x) . "'", sample_reasons()));
    return "CASE WHEN $a.$st='Reason' THEN CONCAT('Reason | ', COALESCE(ELT($a.$d+0, $r), $a.$d)) ELSE CONCAT_WS(' | ', $a.$st, NULLIF($a.$d,'')) END";
}

function sample_status_badge(?string $status, $status2 = null): string
{
    $c = match ((string)$status) { 'SO' => 'green', 'SR' => 'amber', 'SH' => 'blue', 'Reason' => 'gray', default => 'blue' };
    if ($status === 'SO' && $status2 === 'On & Hold') $c = 'red';
    return '<span class="badge badge-' . $c . '">' . e(sample_status_label($status, $status2)) . '</span>';
}

function select_options(array $rows, $selected = null, string $valKey = 'id', string $labelKey = 'name', bool $blank = true, string $blankLabel = '— Select —'): string
{
    $h = $blank ? '<option value="">' . e($blankLabel) . '</option>' : '';
    foreach ($rows as $k => $r) {
        $v = is_array($r) ? $r[$valKey] : $k;
        $l = is_array($r) ? $r[$labelKey] : $r;
        $sel = ((string)$v === (string)$selected) ? ' selected' : '';
        $h .= '<option value="' . e($v) . '"' . $sel . '>' . e($l) . '</option>';
    }
    return $h;
}

function lookup(string $what): array
{
    static $c = [];
    if (isset($c[$what])) {
        return $c[$what];
    }
    $sql = match ($what) {
        'branches' => "SELECT id, CONCAT(code,' - ',name) name FROM branches WHERE deleted_at IS NULL ORDER BY code",
        'categories' => "SELECT id, CONCAT(code,' - ',name) name FROM categories WHERE deleted_at IS NULL ORDER BY code",
        'routes' => "SELECT id, CONCAT(route_code,' - ',route_name) name FROM routes WHERE deleted_at IS NULL ORDER BY route_code",
        'reps' => "SELECT id, CONCAT(employee_code,' - ',employee_name) name FROM employees WHERE deleted_at IS NULL AND is_active=1 AND employee_type='Sales Representative' ORDER BY employee_code",
        'drivers' => "SELECT id, CONCAT(employee_code,' - ',employee_name) name FROM employees WHERE deleted_at IS NULL AND is_active=1 AND employee_type='Driver' ORDER BY employee_code",
        'employees' => "SELECT id, CONCAT(employee_code,' - ',employee_name) name FROM employees WHERE deleted_at IS NULL ORDER BY employee_code",
        'plans' => "SELECT id, CONCAT(plan_code,' (',FORMAT(total_amount,2),')') name FROM plans WHERE deleted_at IS NULL ORDER BY plan_code",
        'suppliers' => "SELECT id, CONCAT(supplier_code,' - ',supplier_name) name FROM suppliers WHERE deleted_at IS NULL AND is_active=1 ORDER BY supplier_name",
        'items' => "SELECT id, CONCAT(item_code,' - ',item_name) name FROM items WHERE deleted_at IS NULL AND is_active=1 ORDER BY item_code",
        'roles' => "SELECT id, name FROM roles ORDER BY id",
        'samples' => "SELECT id, CONCAT(sample_code,' - ',sample_name) name FROM samples WHERE deleted_at IS NULL AND is_active=1 ORDER BY sample_code",
        default => throw new InvalidArgumentException($what),
    };
    return $c[$what] = DB::all($sql);
}

function paginate(string $sql, array $params, int $perPage = 25): array
{
    $perPage = in_array($perPage, [25, 50, 100], true) ? $perPage : 25;
    $page = max(1, input_int('page', 1));
    $total = (int)DB::val("SELECT COUNT(*) FROM ($sql) t", $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $rows = DB::all($sql . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

function csv_download(string $filename, array $headers, iterable $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, array_values($r));
    }
    fclose($out);
    exit;
}

function query_except(array $remove = [], array $add = []): array
{
    $q = $_GET;
    foreach ($remove as $k) {
        unset($q[$k]);
    }
    return array_merge($q, $add);
}

/** The item's Sinhala reference name as a small badge (as the old system showed it), or ''. */
function ref_si(?string $ref): string
{
    $ref = trim((string)$ref);
    return $ref === '' ? '' : ' <span class="ref-si">' . e($ref) . '</span>';
}
