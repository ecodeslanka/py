<?php
/* ============================================================
   Bootstrap: database connection, settings and helper functions.
   Included by every public page and every admin page.
   ============================================================ */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
mb_internal_encoding('UTF-8');

define('ROOT', dirname(__DIR__));
require_once __DIR__ . '/schema.php';

if (!is_file(__DIR__ . '/db-config.php')) {
    $base = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false) ? '../' : '';
    header('Location: ' . $base . 'install/');
    exit;
}
require __DIR__ . '/db-config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<h2 style="font-family:sans-serif">Database connection failed.</h2><p style="font-family:sans-serif">Check the details in includes/db-config.php</p>');
}

/* ---------- Database helpers ---------- */
function db() { global $pdo; return $pdo; }
function q($sql, array $p = []) { $st = db()->prepare($sql); $st->execute($p); return $st; }
function rows($sql, array $p = []) { return q($sql, $p)->fetchAll(); }
function row($sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val($sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

/* ---------- Settings / content ---------- */
$SET = schema_defaults();
foreach (rows('SELECT skey, svalue FROM settings') as $r) $SET[$r['skey']] = $r['svalue'];

/* One-time upgrades for sites installed with an older version */
if ((int)($SET['db_version'] ?? 1) < 2) {
    try { db()->exec("ALTER TABLE blocks ADD COLUMN image VARCHAR(500) NOT NULL DEFAULT '' AFTER icon"); } catch (PDOException $ex) { /* already there */ }
    if (!(int)db()->query("SELECT COUNT(*) FROM blocks WHERE grp = 'slides'")->fetchColumn()) {
        require_once __DIR__ . '/seed-slides.php';
    }
    db()->prepare("INSERT INTO settings (skey, svalue) VALUES ('db_version', '2') ON DUPLICATE KEY UPDATE svalue = '2'")->execute();
    $SET['db_version'] = '2';
}

function s($key, $default = '') { global $SET; return isset($SET[$key]) && $SET[$key] !== null ? $SET[$key] : $default; }
function on($key) { return s($key) === '1'; }
function save_setting($key, $value) {
    q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
    global $SET; $SET[$key] = $value;
}

/* ---------- Output helpers ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Escape text and turn **words** into a highlighted span */
function hl($s, $class = 'hl') {
    return preg_replace('/\*\*(.+?)\*\*/u', '<span class="' . $class . '">$1</span>', e($s));
}
/* Paragraphs from textarea text (blank line = new paragraph) */
function paras($s, $attr = '') {
    $out = '';
    foreach (preg_split('/\R{2,}/u', trim((string)$s)) as $p)
        if (trim($p) !== '') $out .= '<p' . $attr . '>' . nl2br(hl(trim($p), 'strong')) . '</p>';
    return $out;
}
function lines($s) { return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$s)), 'strlen')); }

/* Font Awesome icon. Accepts "fa-solid fa-truck", "fa-truck" or a short alias */
function fa($cls, $extra = '') {
    static $alias = [
        'convert' => 'fa-solid fa-boxes-stacked', 'design' => 'fa-solid fa-pen-ruler', 'key' => 'fa-solid fa-key',
        'truck' => 'fa-solid fa-truck', 'phone' => 'fa-solid fa-phone', 'mail' => 'fa-regular fa-envelope',
        'pin' => 'fa-solid fa-location-dot', 'clock' => 'fa-regular fa-clock', 'check' => 'fa-solid fa-check',
        'arrow' => 'fa-solid fa-arrow-right', 'leaf' => 'fa-solid fa-leaf', 'shield' => 'fa-solid fa-shield-halved',
        'coin' => 'fa-solid fa-coins', 'tools' => 'fa-solid fa-screwdriver-wrench', 'users' => 'fa-solid fa-users',
        'whats' => 'fa-brands fa-whatsapp', 'play' => 'fa-solid fa-play', 'images' => 'fa-regular fa-images',
        'video' => 'fa-solid fa-video', 'map' => 'fa-solid fa-map-location-dot',
    ];
    $cls = trim((string)$cls);
    if ($cls === '') return '';
    if (isset($alias[$cls])) $cls = $alias[$cls];
    if (!preg_match('/\bfa-(solid|regular|brands|light|thin|duotone)\b|\bfa[srbl]\b/', $cls)) $cls = 'fa-solid ' . $cls;
    $cls = preg_replace('/[^a-z0-9 _-]/i', '', $cls);
    return '<i class="ic ' . $cls . ($extra ? ' ' . e($extra) : '') . '" aria-hidden="true"></i>';
}

/* Image / file URL. Stored paths are relative to the site root. */
function url($path, $prefix = '') {
    $path = (string)$path;
    if ($path === '' || preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) return $path;
    return $prefix . ltrim($path, '/');
}

/* Safe link for buttons / menus (blocks javascript: etc.) */
function link_url($u) {
    $u = trim((string)$u);
    if ($u === '') return '#';
    if (preg_match('#^\s*(javascript|data|vbscript):#i', $u)) return '#';
    return $u;
}

function wa_link($text = null) {
    $num = preg_replace('/\D/', '', s('whatsapp'));
    $text = $text ?? s('wa_message');
    return 'https://wa.me/' . $num . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/* Extract a YouTube video id from any YouTube URL */
function youtube_id($url) {
    if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', (string)$url, $m)) return $m[1];
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', trim((string)$url))) return trim($url);
    return null;
}

/* Google map: accept full <iframe> code or a URL, return a safe https URL */
function map_src($v) {
    $v = trim((string)$v);
    if (preg_match('/src=["\']([^"\']+)["\']/i', $v, $m)) $v = html_entity_decode($m[1]);
    return preg_match('#^https://#i', $v) ? $v : '';
}

function slugify($s) {
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$s) ?: (string)$s), '-'));
    return $s !== '' ? $s : 'item';
}

/* Media thumbnail for project items */
function media_thumb($m, $prefix = '') {
    if ($m['type'] === 'youtube') return 'https://img.youtube.com/vi/' . youtube_id($m['path']) . '/hqdefault.jpg';
    if ($m['type'] === 'image') return url($m['path'], $prefix);
    return '';
}

/* ---------- Shared data used by header & footer ---------- */
function nav_links($loc) { return rows('SELECT * FROM menu_links WHERE location = ? AND active = 1 ORDER BY sort, id', [$loc]); }
function social_links() { return rows('SELECT * FROM social_links WHERE active = 1 ORDER BY sort, id'); }
function blocks($grp) { return rows('SELECT * FROM blocks WHERE grp = ? AND active = 1 ORDER BY sort, id', [$grp]); }
function all_products() { return rows('SELECT * FROM products WHERE active = 1 ORDER BY sort, id'); }
function all_services() { return rows('SELECT * FROM services WHERE active = 1 ORDER BY sort, id'); }

/* Project cover: chosen cover media, or first image / youtube item */
function project_cover($p, $prefix = '') {
    $m = null;
    if (!empty($p['cover_media_id'])) $m = row('SELECT * FROM project_media WHERE id = ? AND project_id = ?', [$p['cover_media_id'], $p['id']]);
    if (!$m || $m['type'] === 'video') $m = row("SELECT * FROM project_media WHERE project_id = ? AND type IN ('image','youtube') ORDER BY sort, id LIMIT 1", [$p['id']]);
    return $m ? media_thumb($m, $prefix) : url('assets/img/container-yard.jpg', $prefix);
}

/* CSRF token */
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function csrf_ok() { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }

$current = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');

/* Page banner used at the top of inner pages. $crumbs = ['Label' => 'link', 'Current' => ''] */
function page_banner($prefix, array $crumbs = [], $title = null, $text = null, $image = null) {
    $title = $title ?? s($prefix . '.banner_title');
    $text  = $text ?? s($prefix . '.banner_text');
    $image = $image ?? s($prefix . '.banner_image');
    $c = '<a href="index.php">Home</a>';
    foreach ($crumbs as $label => $link) $c .= ' / ' . ($link ? '<a href="' . e($link) . '">' . e($label) . '</a>' : e($label));
    echo '<section class="banner">' . ($image ? '<img src="' . e(url($image)) . '" alt="">' : '')
       . '<div class="wrap"><p class="crumb">' . $c . '</p><h1>' . hl($title) . '</h1>'
       . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . '</div></section>';
}

/* Section heading */
function sec_head($eyebrow, $title, $text = '') {
    echo '<div class="sec-head reveal">' . ($eyebrow !== '' ? '<span class="eyebrow">' . e($eyebrow) . '</span>' : '')
       . '<h2>' . hl($title) . '</h2>' . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . '</div>';
}
