<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Money;

function config(string $key, $default = null)
{
    $value = $GLOBALS['FC_CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** HTML-escape output. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Translate a UI key into the current language. */
function t(string $key, array $vars = []): string
{
    return Lang::get($key, $vars);
}

/** Build an application URL for a route. */
function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    // Served from Cloudflare when Platform admin > Cloudflare CDN & R2 has published this version.
    $cdn = \App\Services\CdnService::assetBase();
    return ($cdn !== null ? $cdn . '/' : '') . 'assets/' . ltrim($path, '/');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function redirect_back(string $fallback = 'dashboard'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    // Only allow same-host relative redirects.
    $port = parse_url($ref, PHP_URL_PORT);
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) . ($port ? ':' . $port : '') === ($_SERVER['HTTP_HOST'] ?? '')) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function keep_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** One-time key used to make payment/disbursement submissions idempotent. */
function idempotency_field(): string
{
    return '<input type="hidden" name="idempotency_key" value="' . e(uuid4()) . '">';
}

function uuid4(): string
{
    $d = random_bytes(16);
    $d[6] = chr(ord($d[6]) & 0x0f | 0x40);
    $d[8] = chr(ord($d[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}

function can(string $perm): bool
{
    return Auth::can($perm);
}

function money($amount, bool $withCurrency = false): string
{
    $s = Money::format($amount);
    return $withCurrency ? config('currency') . ' ' . $s : $s;
}

function fmt_date(?string $d, string $format = 'Y-m-d'): string
{
    if (!$d) {
        return '';
    }
    $ts = strtotime($d);
    return $ts ? date($format, $ts) : '';
}

function today(): string
{
    return date('Y-m-d');
}

function post(string $key, $default = null)
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $key, $default = null)
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? $_POST[$key] ?? null;
    return is_numeric($v) ? (int)$v : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function status_badge(string $status): string
{
    $map = [
        'active' => 'success', 'approved' => 'success', 'paid' => 'success', 'sent' => 'success', 'synced' => 'success',
        'settled' => 'secondary', 'closed' => 'secondary', 'inactive' => 'secondary', 'cancelled' => 'secondary', 'draft' => 'secondary',
        'disbursed' => 'primary', 'submitted' => 'info', 'trial' => 'info', 'pending' => 'warning', 'partial' => 'warning',
        'returned' => 'warning', 'info_requested' => 'warning', 'payment_pending' => 'warning', 'queued' => 'warning', 'open' => 'warning',
        'rejected' => 'danger', 'failed' => 'danger', 'suspended' => 'danger', 'expired' => 'danger', 'overdue' => 'danger',
        'written_off' => 'danger', 'blacklisted' => 'danger', 'locked' => 'danger', 'broken' => 'danger', 'legal' => 'danger',
        'reversed' => 'dark', 'posted' => 'success', 'kept' => 'success', 'high' => 'danger', 'medium' => 'warning', 'escalated' => 'danger',
        'dispute' => 'warning', 'hardship' => 'info', 'duplicate' => 'secondary', 'resolved' => 'info', 'skipped' => 'secondary', 'unpaid' => 'warning', 'void' => 'secondary',
        'requested' => 'info', 'answered' => 'info', 'promise' => 'info', 'refused' => 'danger', 'trial_expired' => 'danger',
        'applied' => 'success', 'uploaded' => 'info', 'rolled_back' => 'warning', 'note' => 'primary', 'disabled' => 'secondary',
    ];
    $c = $map[$status] ?? 'light';
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span class="badge text-bg-' . $c . '">' . e(t('status.' . $status) !== 'status.' . $status ? t('status.' . $status) : $label) . '</span>';
}

function json_response($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45);
}

function frequency_label(string $f): string
{
    return t('freq.' . $f);
}

/** Safe select-option helper. */
function options(array $items, $selected = null, bool $blank = false, string $blankLabel = '-- Select --'): string
{
    $html = $blank ? '<option value="">' . e($blankLabel) . '</option>' : '';
    foreach ($items as $value => $label) {
        $sel = ((string)$value === (string)$selected) ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}

/** Views call this to add page scripts that the layout prints before </body>. */
function push_script(string $html): void
{
    $GLOBALS['FC_SCRIPTS'][] = $html;
}

function pushed_scripts(): string
{
    return implode("\n", $GLOBALS['FC_SCRIPTS'] ?? []);
}
