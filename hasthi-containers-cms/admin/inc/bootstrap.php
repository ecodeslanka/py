<?php
/* Admin bootstrap: login check, layout, uploads and form fields */
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/entities.php';

define('ADMIN', true);

function is_logged_in() { return !empty($_SESSION['admin_id']); }
function current_admin() { return is_logged_in() ? row('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin_id']]) : null; }

if (empty($PUBLIC_ADMIN_PAGE) && !is_logged_in()) { header('Location: login.php'); exit; }

/* Flash messages */
function flash($msg, $type = 'ok') { $_SESSION['flash'][] = [$type, $msg]; }
function show_flash() {
    foreach ($_SESSION['flash'] ?? [] as $f) echo '<div class="alert ' . e($f[0]) . '">' . ($f[0] === 'ok' ? '<i class="fa-solid fa-circle-check"></i> ' : '<i class="fa-solid fa-triangle-exclamation"></i> ') . e($f[1]) . '</div>';
    unset($_SESSION['flash']);
}
function go($url) {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') { header('Content-Type: application/json'); echo json_encode(['redirect' => $url]); exit; }
    header('Location: ' . $url); exit;
}

/* Size helpers */
function ini_bytes($v) {
    $v = trim((string)$v); $n = (float)$v; $u = strtolower(substr($v, -1));
    return (int)($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)));
}
function human_size($b) { $u = ['B', 'KB', 'MB', 'GB']; $i = 0; while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; } return round($b, 1) . ' ' . $u[$i]; }
function max_upload() { return min(ini_bytes(ini_get('upload_max_filesize')), ini_bytes(ini_get('post_max_size')) ?: PHP_INT_MAX); }

/* POST guard: CSRF + "upload too large" detection */
function post_guard() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('The upload was too large for the server (limit ' . human_size(ini_bytes(ini_get('post_max_size'))) . ' per save). Upload fewer or smaller files at a time.', 'err');
        go($_SERVER['REQUEST_URI']);
    }
    if (!csrf_ok()) { flash('Session expired, please try again.', 'err'); go($_SERVER['REQUEST_URI']); }
    return true;
}

/* ---------- Uploads ---------- */
const IMG_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico', 'image/avif' => 'avif'];
const VID_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogv', 'video/quicktime' => 'mov', 'video/x-m4v' => 'm4v', 'application/mp4' => 'mp4'];

/* Turn $_FILES['x'] (single or multiple) into a list of files */
function files_list($f) {
    if (!$f || !isset($f['name'])) return [];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    return $out;
}

/* Save an uploaded file. $kind = image | video | media. Returns [path, 'image'|'video'] or a string error. */
function save_upload(array $f, $kind = 'image') {
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return '"' . $f['name'] . '" is larger than the server limit (' . human_size(max_upload()) . ').';
    if ($f['error'] !== UPLOAD_ERR_OK) return '"' . $f['name'] . '" failed to upload (error ' . $f['error'] . ').';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = null; $type = null;
    if (($kind === 'image' || $kind === 'media') && isset(IMG_TYPES[$mime])) { $ext = IMG_TYPES[$mime]; $type = 'image'; }
    if (($kind === 'video' || $kind === 'media') && isset(VID_TYPES[$mime])) { $ext = VID_TYPES[$mime]; $type = 'video'; }
    if (!$ext) return '"' . $f['name'] . '" is not an allowed ' . ($kind === 'media' ? 'image or video' : $kind) . ' type (' . $mime . ').';
    $dir = 'uploads/' . ($type === 'image' ? 'images' : 'videos') . '/' . date('Y/m');
    if (!is_dir(ROOT . '/' . $dir) && !@mkdir(ROOT . '/' . $dir, 0755, true)) return 'Cannot create folder ' . $dir . ' – check folder permissions.';
    $base = slugify(pathinfo($f['name'], PATHINFO_FILENAME));
    $path = $dir . '/' . substr($base, 0, 40) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/' . $path)) return 'Could not save "' . $f['name'] . '".';
    @chmod(ROOT . '/' . $path, 0644);
    return [$path, $type];
}

/* Delete a file from /uploads if nothing else uses it */
function delete_upload($path) {
    $path = (string)$path;
    if (!str_starts_with($path, 'uploads/') || str_contains($path, '..')) return;
    $used = (int)val('SELECT (SELECT COUNT(*) FROM project_media WHERE path = ?) + (SELECT COUNT(*) FROM settings WHERE svalue = ?) + (SELECT COUNT(*) FROM products WHERE image = ?) + (SELECT COUNT(*) FROM services WHERE image = ?) + (SELECT COUNT(*) FROM blocks WHERE image = ?)', [$path, $path, $path, $path, $path]);
    if ($used === 0 && is_file(ROOT . '/' . $path)) @unlink(ROOT . '/' . $path);
}

/* ---------- Form fields ----------
   $def = [label, type, default, help, extra]  (extra for select = options array) */
function field($name, array $def, $value) {
    [$label, $type] = $def; $help = $def[3] ?? ''; $id = 'f_' . preg_replace('/[^a-z0-9]/i', '_', $name);
    $n = 'f[' . e($name) . ']';
    $req = !empty($def['required']) ? ' required' : '';
    echo '<div class="field field-' . e($type) . '">';
    if ($type !== 'toggle') echo '<label for="' . $id . '">' . e($label) . (!empty($def['required']) ? ' <span class="req">*</span>' : '') . '</label>';
    switch ($type) {
        case 'textarea':
            echo '<textarea id="' . $id . '" name="' . $n . '" rows="4"' . $req . '>' . e($value) . '</textarea>'; break;
        case 'lines':
            echo '<textarea id="' . $id . '" name="' . $n . '" rows="5" placeholder="One item per line">' . e($value) . '</textarea>'; break;
        case 'map':
            echo '<textarea id="' . $id . '" name="' . $n . '" rows="3">' . e($value) . '</textarea>';
            if ($src = map_src($value)) echo '<iframe class="map-preview" src="' . e($src) . '" loading="lazy"></iframe>';
            break;
        case 'toggle':
            echo '<input type="hidden" name="' . $n . '" value="0"><label class="switch"><input type="checkbox" id="' . $id . '" name="' . $n . '" value="1"' . ($value === '1' || $value === 1 ? ' checked' : '') . '><span class="slider"></span> <span class="switch-label">' . e($label) . '</span></label>';
            break;
        case 'color':
            echo '<div class="color-row"><input type="color" id="' . $id . '" name="' . $n . '" value="' . e($value ?: '#000000') . '"><code>' . e($value) . '</code></div>'; break;
        case 'number':
            echo '<input type="number" id="' . $id . '" name="' . $n . '" value="' . e($value) . '">'; break;
        case 'select':
            echo '<select id="' . $id . '" name="' . $n . '">';
            foreach ($def['options'] as $k => $v) echo '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($v) . '</option>';
            echo '</select>'; break;
        case 'icon':
            echo '<div class="icon-input"><span class="icon-prev">' . fa($value) . '</span><input type="text" id="' . $id . '" name="' . $n . '" value="' . e($value) . '" placeholder="fa-solid fa-star" autocomplete="off"><button type="button" class="btn btn-sm btn-light js-icon-pick">Choose icon</button></div>';
            break;
        case 'image':
            $fn = 'file[' . e($name) . ']';
            echo '<div class="image-input">'
               . '<div class="img-prev">' . ($value ? '<img src="' . e(url($value, '../')) . '" alt="">' : '<span>No image</span>') . '</div>'
               . '<div class="img-ctrl"><label class="upload-btn"><i class="fa-solid fa-upload"></i> Upload new image<input type="file" name="' . $fn . '" accept="image/*" class="js-img-file"></label>'
               . '<input type="text" name="' . $n . '" value="' . e($value) . '" class="img-path" placeholder="or image path / URL">'
               . ($value ? '<label class="chk"><input type="checkbox" name="remove[' . e($name) . ']" value="1"> Remove image</label>' : '')
               . '</div></div>';
            break;
        default:
            echo '<input type="' . ($type === 'email' ? 'email' : ($type === 'url' ? 'text' : 'text')) . '" id="' . $id . '" name="' . $n . '" value="' . e($value) . '"' . $req . '>';
    }
    if ($help) echo '<small class="help">' . e($help) . '</small>';
    echo '</div>';
}

/* Read a submitted field value (handles image uploads / removal). Returns [value, error] */
function field_value($name, array $def, $old = '') {
    $type = $def[1];
    $v = $_POST['f'][$name] ?? '';
    if (is_array($v)) $v = '';
    if ($type === 'toggle') return [$v === '1' ? '1' : '0', null];
    if ($type === 'image') {
        $v = trim($v);
        if (!empty($_POST['remove'][$name])) $v = '';
        if (!empty($_FILES['file']['name'][$name])) {
            $r = save_upload(['name' => $_FILES['file']['name'][$name], 'type' => $_FILES['file']['type'][$name], 'tmp_name' => $_FILES['file']['tmp_name'][$name], 'error' => $_FILES['file']['error'][$name], 'size' => $_FILES['file']['size'][$name]], 'image');
            if (is_string($r)) return [$old, $r];
            if (is_array($r)) $v = $r[0];
        }
        return [$v, null];
    }
    if ($type === 'number') return [(string)(int)$v, null];
    if ($type === 'color') return [preg_match('/^#[0-9a-f]{3,8}$/i', $v) ? $v : $old, null];
    if ($type === 'icon') return [preg_replace('/[^a-z0-9 _-]/i', '', $v), null];
    return [str_replace("\r\n", "\n", trim($v)), null];
}

/* ---------- Layout ---------- */
function admin_header($title, $active = '') {
    global $ENTITIES;
    $unread = (int)val('SELECT COUNT(*) FROM enquiries WHERE is_read = 0');
    $me = current_admin();
    $nav = [
        'Main' => [
            ['index.php', 'dashboard', 'fa-solid fa-gauge-high', 'Dashboard'],
            ['enquiries.php', 'enquiries', 'fa-regular fa-envelope', 'Enquiries' . ($unread ? ' <b class="count">' . $unread . '</b>' : '')],
        ],
        'Website' => [
            ['settings.php', 'settings', 'fa-solid fa-gear', 'Site Settings'],
            ['content.php', 'content', 'fa-regular fa-pen-to-square', 'Page Content'],
            ['manage.php?t=menu', 'menu', 'fa-solid fa-bars', 'Menu Links'],
            ['manage.php?t=social', 'social', 'fa-solid fa-share-nodes', 'Social Media'],
        ],
        'Our Work' => [
            ['projects.php', 'projects', 'fa-regular fa-images', 'Projects / Gallery'],
            ['project.php', 'project-new', 'fa-solid fa-plus', 'Add New Project'],
            ['manage.php?t=categories', 'categories', 'fa-solid fa-tags', 'Work Categories'],
        ],
        'Sections' => [],
        'Account' => [
            ['account.php', 'account', 'fa-solid fa-user-gear', 'My Account'],
            ['../', 'site', 'fa-solid fa-arrow-up-right-from-square', 'View Website'],
            ['logout.php', 'logout', 'fa-solid fa-right-from-bracket', 'Logout'],
        ],
    ];
    foreach ($ENTITIES as $k => $en) if (!empty($en['nav'])) $nav['Sections'][] = ['manage.php?t=' . $k, $k, $en['icon'], $en['title']];
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> – Admin | <?= e(s('site_name')) ?></title>
<link rel="icon" href="<?= e(url(s('favicon'), '../')) ?>">
<link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="assets/admin.css?v=5">
</head><body class="admin">
<aside class="side" id="side">
  <a class="side-brand" href="index.php"><?php if (s('logo_light')): ?><img src="<?= e(url(s('logo_light'), '../')) ?>" alt="<?= e(s('site_name')) ?>"><?php else: ?><span style="color:#fff;font-weight:700"><?= e(s('site_name')) ?></span><?php endif; ?></a>
  <nav>
  <?php foreach ($nav as $sec => $items): if (!$items) continue; ?>
    <div class="side-sec"><?= e($sec) ?></div>
    <?php foreach ($items as $it): ?>
      <a href="<?= e($it[0]) ?>" class="<?= $active === $it[1] ? 'on' : '' ?>"<?= $it[1] === 'site' ? ' target="_blank"' : '' ?>><i class="<?= e($it[2]) ?>"></i> <span><?= $it[3] ?></span></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  </nav>
</aside>
<div class="main">
  <header class="top">
    <button class="side-toggle" id="sideToggle" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    <h1><?= e($title) ?></h1>
    <div class="top-right"><a href="../" target="_blank" class="btn btn-sm btn-light"><i class="fa-solid fa-eye"></i> <span class="hide-sm">View site</span></a> <span class="me"><i class="fa-regular fa-circle-user"></i> <?= e($me['username'] ?? '') ?></span></div>
  </header>
  <div class="content">
  <?php show_flash();
}

function admin_footer() { ?>
  </div>
</div>
<div class="modal" id="iconModal" hidden>
  <div class="modal-box">
    <div class="modal-head"><input type="search" id="iconSearch" placeholder="Search icons… (e.g. home, truck, phone)"><button type="button" class="modal-x" data-close>&times;</button></div>
    <div class="icon-grid" id="iconGrid"></div>
    <p class="help" style="padding:0 1rem 1rem">You can also type any Font Awesome 6 free icon class, e.g. <code>fa-solid fa-anchor</code>. Browse all at fontawesome.com/icons.</p>
  </div>
</div>
<script src="assets/admin.js?v=2"></script>
</body></html>
<?php }
