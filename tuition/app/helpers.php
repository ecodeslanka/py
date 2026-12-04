<?php
// General helpers

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE . '/' . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $v;
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('~^https?://~', $path) ? $path : url($path)));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $k, $default = '')
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $k, $default = '')
{
    $v = $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------------- auth & csrf
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false || !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            json_out(['ok' => false, 'error' => 'Security token expired. Reload the page.'], 419);
        }
        http_response_code(419);
        exit('Security token expired. Please go back and reload the page.');
    }
}

// ---------------------------------------------------------------- formatting
function money($n): string
{
    return 'Rs. ' . number_format((float)$n, 2);
}

function money0($n): string
{
    $n = (float)$n;
    return 'Rs. ' . number_format($n, fmod($n, 1) ? 2 : 0);
}

function day_names(): array
{
    return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
}

function fmt_time($t): string
{
    return $t ? date('g:i A', strtotime($t)) : '';
}

function fmt_date($d): string
{
    return $d ? date('d M Y', strtotime($d)) : '';
}

function month_label($m): string
{
    return date('M Y', strtotime($m));
}

function month_start($d = null): string
{
    return date('Y-m-01', $d ? strtotime($d) : time());
}

function student_code(array $s): string
{
    return (string)(($s['custom_id'] ?? '') !== '' && $s['custom_id'] !== null ? $s['custom_id'] : $s['student_no']);
}

function initials(string $name): string
{
    $parts = preg_split('~\s+~', trim($name));
    $i = mb_substr($parts[0] ?? '', 0, 1);
    if (count($parts) > 1) $i .= mb_substr(end($parts), 0, 1);
    return mb_strtoupper($i);
}

function comm_value(float $amount, string $type, float $val): float
{
    if ($amount <= 0) return 0;
    return $type === 'percent' ? round($amount * $val / 100, 2) : min($val, $amount);
}

function class_fee_for(float $classFee, string $type, $custom): float
{
    switch ($type) {
        case 'half': return round($classFee / 2, 2);
        case 'free': return 0;
        case 'custom': return max(0, (float)$custom);
        default: return $classFee;
    }
}

function fee_type_label(string $t): string
{
    return ['full' => 'Full fee', 'half' => 'Half fee', 'free' => 'Free card', 'custom' => 'Custom fee'][$t] ?? $t;
}

function next_student_no(): int
{
    return (int)qv('SELECT COALESCE(MAX(student_no), 0) + 1 FROM students WHERE institute_id = ?', [iid()]);
}

function logo_url(): string
{
    $l = setting('inst_logo');
    return $l ? url('uploads/' . $l) : '';
}

function lookup_options(string $table, $selected = null): string
{
    $out = '';
    foreach (q("SELECT id, name FROM `$table` WHERE institute_id = ? ORDER BY name", [iid()])->fetchAll() as $r) {
        $out .= '<option value="' . $r['id'] . '"' . ((string)$selected === (string)$r['id'] ? ' selected' : '') . '>' . e($r['name']) . '</option>';
    }
    return $out;
}

function class_options($selected = null, bool $withFee = false): string
{
    $out = '';
    $rows = q("SELECT c.id, c.name, c.fee, g.name grade, t.name teacher FROM classes c
               LEFT JOIN grades g ON g.id = c.grade_id LEFT JOIN teachers t ON t.id = c.teacher_id
               WHERE c.active = 1 AND c.institute_id = ? ORDER BY c.name", [iid()])->fetchAll();
    foreach ($rows as $r) {
        $label = $r['name'] . ($r['grade'] ? ' · ' . $r['grade'] : '') . ($r['teacher'] ? ' · ' . $r['teacher'] : '');
        $out .= '<option value="' . $r['id'] . '" data-fee="' . (float)$r['fee'] . '"' . ((string)$selected === (string)$r['id'] ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $out;
}

/** Find a student by student no, custom id, assigned QR code, or card token / card URL. */
function find_student_by_code(string $code)
{
    $code = trim($code);
    if ($code === '') return null;
    if (preg_match('~[?&]t=([A-Za-z0-9]+)~', $code, $m)) {
        $s = q1('SELECT * FROM students WHERE token = ? AND institute_id = ?', [$m[1], iid()]);
        if ($s) return $s;
    }
    $s = q1('SELECT * FROM students WHERE institute_id = ? AND (qr_code = ? OR custom_id = ? OR token = ?) LIMIT 1', [iid(), $code, $code, $code]);
    if ($s) return $s;
    if (ctype_digit($code)) {
        return q1('SELECT * FROM students WHERE student_no = ? AND institute_id = ?', [(int)$code, iid()]) ?: null;
    }
    return null;
}

/** Classes whose schedule is running now (with grace minutes before/after). */
function running_classes(?int $ts = null): array
{
    $ts = $ts ?? time();
    $day = (int)date('w', $ts);
    $now = date('H:i:s', $ts);
    $before = (int)setting('grace_before', 30);
    $after = (int)setting('grace_after', 30);
    $iid = (int)iid();
    return q("SELECT c.id, c.name, s.start_time, s.end_time, s.description, g.name grade, t.name teacher
              FROM class_schedules s JOIN classes c ON c.id = s.class_id AND c.active = 1 AND c.institute_id = {$iid}
              LEFT JOIN grades g ON g.id = c.grade_id LEFT JOIN teachers t ON t.id = c.teacher_id
              WHERE s.day = ? AND SUBTIME(s.start_time, SEC_TO_TIME(?)) <= ? AND ADDTIME(s.end_time, SEC_TO_TIME(?)) >= ?
              ORDER BY s.start_time", [$day, $before * 60, $now, $after * 60, $now])->fetchAll();
}

function today_schedule(): array
{
    return q("SELECT c.id, c.name, s.start_time, s.end_time, s.description, g.name grade, t.name teacher,
                (SELECT COUNT(*) FROM attendance a WHERE a.class_id = c.id AND a.att_date = CURDATE()) present,
                (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_id = c.id AND sc.active = 1) enrolled
              FROM class_schedules s JOIN classes c ON c.id = s.class_id AND c.active = 1
              LEFT JOIN grades g ON g.id = c.grade_id LEFT JOIN teachers t ON t.id = c.teacher_id
              WHERE s.day = ? AND c.institute_id = ? ORDER BY s.start_time", [(int)date('w'), iid()])->fetchAll();
}

function new_token(): string
{
    return bin2hex(random_bytes(12));
}

function upload_image(string $field, string $prefix)
{
    if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    if ($_FILES[$field]['size'] > 3 * 1024 * 1024) throw new RuntimeException('Image must be smaller than 3MB.');
    $info = @getimagesize($_FILES[$field]['tmp_name']);
    $map = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!$info || !isset($map[$info['mime']])) throw new RuntimeException('Please upload a PNG, JPG, GIF or WEBP image.');
    $name = $prefix . '_' . (int)iid() . '_' . time() . '.' . $map[$info['mime']];
    if (!is_dir(ROOT . '/uploads')) mkdir(ROOT . '/uploads', 0755, true);
    move_uploaded_file($_FILES[$field]['tmp_name'], ROOT . '/uploads/' . $name);
    return $name;
}

/** Fetch a row of an institute-owned table, or null. */
function own(string $table, $id)
{
    if (!$id) return null;
    return q1("SELECT * FROM `$table` WHERE id = ? AND institute_id = ?", [(int)$id, iid()]) ?: null;
}
