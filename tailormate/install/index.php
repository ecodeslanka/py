<?php
declare(strict_types=1);

/**
 * TailorMate web installer.
 * Checks the server, writes config/config.php, creates the database tables and the superadmin.
 * It locks itself (install/installed.lock) after a successful run.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('CONFIG_FILE', BASE_PATH . '/config/config.php');
define('LOCK_FILE', __DIR__ . '/installed.lock');

spl_autoload_register(function (string $class): void {
    foreach (['core', 'services'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
require APP_PATH . '/core/helpers.php';

$versionInfo = json_decode((string)@file_get_contents(BASE_PATH . '/version.json'), true) ?: [];
define('APP_VERSION', $versionInfo['version'] ?? '1.0.0');
define('APP_NAME', 'TailorMate');
define('POWERED_BY', 'ECODES IT SOLUTIONS');
define('POWERED_URL', 'https://ecodes.lk');
date_default_timezone_set('Asia/Colombo');
$GLOBALS['config'] = [];

session_name('tm_install');
session_start();
if (empty($_SESSION['inst_csrf'])) {
    $_SESSION['inst_csrf'] = bin2hex(random_bytes(16));
}

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$assetBase = '../assets';
$installed = is_file(LOCK_FILE) || is_file(CONFIG_FILE);

$checks = [
    ['PHP 8.1 or newer', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION, true],
    ['PDO MySQL', extension_loaded('pdo_mysql'), '', true],
    ['Zip (updates and backups)', class_exists('ZipArchive'), '', true],
    ['Encryption (sodium or openssl)', function_exists('sodium_crypto_secretbox') || function_exists('openssl_encrypt'), function_exists('sodium_crypto_secretbox') ? 'sodium' : (function_exists('openssl_encrypt') ? 'openssl' : ''), true],
    ['Mbstring', extension_loaded('mbstring'), '', true],
    ['Fileinfo (safe uploads)', extension_loaded('fileinfo'), '', true],
    ['cURL (SMS gateway)', extension_loaded('curl'), '', false],
    ['GD (image checks)', extension_loaded('gd'), '', false],
    ['config/ is writable', is_writable(BASE_PATH . '/config'), '', true],
    ['storage/ is writable', is_writable(STORAGE_PATH), '', true],
];
$ready = !in_array(false, array_map(fn($c) => $c[1] || !$c[3], $checks), true);

$scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
$guessUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/');

$v = array_merge([
    'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'base_url' => $guessUrl,
    'admin_name' => '', 'admin_email' => '', 'shop_name' => '', 'demo' => '1',
], array_map(fn($x) => is_string($x) ? trim($x) : $x, $_POST));
unset($v['db_pass'], $v['admin_password']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['demo'] = ($_POST['demo'] ?? '') === '1' ? '1' : '0';
}

$errors = [];
$done = false;

if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['inst_csrf'], (string)($_POST['_csrf'] ?? ''))) {
        $errors[] = 'Session expired. Please submit the form again.';
    }
    if (!$ready) {
        $errors[] = 'Fix the server requirements first.';
    }
    $pass = (string)($_POST['admin_password'] ?? '');
    if ($v['db_name'] === '' || $v['db_user'] === '') $errors[] = 'Database name and user are required.';
    if ($v['admin_name'] === '' || !filter_var($v['admin_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter the superadmin name and a valid email.';
    if (strlen($pass) < 8) $errors[] = 'Superadmin password must be at least 8 characters.';
    if (!filter_var($v['base_url'], FILTER_VALIDATE_URL)) $errors[] = 'Enter the full site URL, e.g. https://app.example.com';

    if (!$errors) {
        $db = ['host' => $v['db_host'], 'port' => (int)$v['db_port'] ?: 3306, 'name' => $v['db_name'], 'user' => $v['db_user'], 'pass' => (string)($_POST['db_pass'] ?? '')];
        try {
            $pdo = DB::connect($db);
            DB::setPdo($pdo);
        } catch (Throwable $e) {
            $errors[] = 'Cannot connect to the database: ' . $e->getMessage();
        }
    }

    if (!$errors) {
        try {
            @set_time_limit(300);
            Migrator::migrate($pdo);
            $GLOBALS['config'] = ['timezone' => 'Asia/Colombo'];
            $ts = date('Y-m-d H:i:s');
            foreach (['trial_days' => '14', 'allow_registration' => '1', 'support_name' => 'ECODES IT SOLUTIONS', 'support_phone' => '0769778608'] as $k => $val) {
                DB::run('INSERT IGNORE INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)', [$k, $val, $ts]);
            }
            $email = strtolower($v['admin_email']);
            $existing = DB::value('SELECT id FROM users WHERE email = ?', [$email]);
            if ($existing) {
                DB::update('users', ['name' => $v['admin_name'], 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'is_superadmin' => 1, 'status' => 'active'], 'id = ?', [$existing]);
            } else {
                DB::insert('users', ['name' => $v['admin_name'], 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'is_superadmin' => 1, 'status' => 'active', 'created_at' => $ts]);
            }
            if ($v['shop_name'] !== '') {
                ShopProvisioner::create(['name' => $v['shop_name'], 'unlimited' => true], ['name' => $v['admin_name'], 'email' => $email, 'password' => $pass], ($v['demo'] ?? '') === '1');
            }
            $config = [
                'db' => $db,
                'app_key' => base64_encode(random_bytes(32)),
                'base_url' => rtrim($v['base_url'], '/'),
                'timezone' => 'Asia/Colombo',
                'debug' => false,
                'session_idle_minutes' => 120,
            ];
            $php = "<?php\n// TailorMate configuration - generated by the installer on " . date('Y-m-d H:i') . "\n// Keep this file private. Never upload it in an update package.\nreturn " . var_export($config, true) . ";\n";
            if (file_put_contents(CONFIG_FILE, $php, LOCK_EX) === false) {
                throw new RuntimeException('Could not write config/config.php.');
            }
            @chmod(CONFIG_FILE, 0640);
            file_put_contents(LOCK_FILE, 'Installed ' . date('c') . ' version ' . APP_VERSION);
            $done = true;
            $installed = true;
        } catch (Throwable $e) {
            $errors[] = 'Installation failed: ' . $e->getMessage();
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Install &middot; TailorMate</title>
<link rel="icon" href="<?= $assetBase ?>/img/favicon.png">
<link rel="stylesheet" href="<?= $assetBase ?>/css/app.css?v=<?= $h(APP_VERSION) ?>">
<style>
.inst{max-width:880px;margin:24px auto;padding:0 14px}
.inst .head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap}
.inst .head img{height:46px}
.req-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 18px}
.req-list div{display:flex;justify-content:space-between;border-bottom:1px dashed var(--border);padding:5px 0;font-size:12.5px}
.ok{color:var(--success);font-weight:700}.bad{color:var(--danger);font-weight:700}.warn{color:var(--warning);font-weight:700}
@media(max-width:640px){.req-list{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="inst">
  <div class="head"><img src="<?= $assetBase ?>/img/logo.png" alt="TailorMate"><span class="badge badge-primary">Installer &middot; v<?= $h(APP_VERSION) ?></span></div>

  <?php if ($done): ?>
    <div class="card"><div class="card-body" style="text-align:center;padding:30px">
      <h1 style="color:var(--success)">TailorMate is installed</h1>
      <p class="muted" style="margin:8px 0 16px">Sign in with the superadmin email and password you just created. For security, you may delete the <span class="mono">install</span> folder from the server.</p>
      <a class="btn btn-primary" href="../?r=auth/login">Go to sign in</a>
    </div></div>
  <?php elseif ($installed): ?>
    <div class="card"><div class="card-body" style="text-align:center;padding:30px">
      <h1>Already installed</h1>
      <p class="muted" style="margin:8px 0 16px">This installer is locked. To reinstall, delete <span class="mono">config/config.php</span> and <span class="mono">install/installed.lock</span> first (all data in the database stays unless you drop it).</p>
      <a class="btn btn-primary" href="../">Open TailorMate</a>
    </div></div>
  <?php else: ?>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><div><?= $h($err) ?></div></div><?php endforeach; ?>
    <div class="card"><div class="card-head"><h2>1. Server requirements</h2><?= $ready ? '<span class="badge badge-success">Ready</span>' : '<span class="badge badge-danger">Action needed</span>' ?></div>
      <div class="card-body"><div class="req-list">
        <?php foreach ($checks as [$label, $ok, $info, $required]): ?>
          <div><span><?= $h($label) ?> <?= $info ? '<span class="muted">(' . $h($info) . ')</span>' : '' ?></span><span class="<?= $ok ? 'ok' : ($required ? 'bad' : 'warn') ?>"><?= $ok ? 'OK' : ($required ? 'Missing' : 'Optional') ?></span></div>
        <?php endforeach; ?>
      </div></div></div>

    <form method="post" class="card" autocomplete="off">
      <input type="hidden" name="_csrf" value="<?= $h($_SESSION['inst_csrf']) ?>">
      <div class="card-head"><h2>2. Database (create it first in hPanel &rarr; MySQL Databases)</h2></div>
      <div class="card-body"><div class="form-grid">
        <div class="field col-8"><label class="req">Host</label><input name="db_host" value="<?= $h($v['db_host']) ?>" required></div>
        <div class="field col-4"><label>Port</label><input name="db_port" value="<?= $h($v['db_port']) ?>"></div>
        <div class="field col-4"><label class="req">Database name</label><input name="db_name" value="<?= $h($v['db_name']) ?>" required></div>
        <div class="field col-4"><label class="req">Database user</label><input name="db_user" value="<?= $h($v['db_user']) ?>" required></div>
        <div class="field col-4"><label>Database password</label><input type="password" name="db_pass" autocomplete="new-password"></div>
        <div class="field col-12"><label class="req">Site URL</label><input name="base_url" value="<?= $h($v['base_url']) ?>" required><div class="hint">The address where TailorMate opens, without a trailing slash.</div></div>
      </div></div>
      <div class="card-head" style="border-top:1px solid var(--border)"><h2>3. Superadmin (platform owner)</h2></div>
      <div class="card-body"><div class="form-grid">
        <div class="field col-4"><label class="req">Name</label><input name="admin_name" value="<?= $h($v['admin_name']) ?>" required></div>
        <div class="field col-4"><label class="req">Email (login)</label><input type="email" name="admin_email" value="<?= $h($v['admin_email']) ?>" required></div>
        <div class="field col-4"><label class="req">Password</label><input type="password" name="admin_password" minlength="8" required autocomplete="new-password"></div>
      </div></div>
      <div class="card-head" style="border-top:1px solid var(--border)"><h2>4. First shop (optional)</h2></div>
      <div class="card-body"><div class="form-grid">
        <div class="field col-8"><label>Shop name</label><input name="shop_name" value="<?= $h($v['shop_name']) ?>" placeholder="Leave empty to create shops later"><div class="hint">The superadmin becomes the owner of this shop (unlimited access).</div></div>
        <div class="col-4" style="align-self:center"><label class="check"><input type="checkbox" name="demo" value="1"<?= ($v['demo'] ?? '') === '1' ? ' checked' : '' ?>> Load sample data</label></div>
      </div>
      <div class="form-actions"><button class="btn btn-primary"<?= $ready ? '' : ' disabled' ?>>Install TailorMate</button></div></div>
    </form>
  <?php endif; ?>
  <p class="powered" style="text-align:center">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a> &middot; 0769778608</p>
</div>
</body>
</html>
