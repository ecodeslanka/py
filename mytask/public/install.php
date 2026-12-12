<?php
/** Web installer: writes config.php, creates tables and the Super Admin. Delete or lock after use. */
define('ROOT', dirname(__DIR__));
if (file_exists(ROOT . '/storage/installed.lock')) { http_response_code(403); exit('MyTask is already installed. Delete storage/installed.lock to run the installer again.'); }
$error = null; $done = false;
$v = fn($k, $d = '') => htmlspecialchars($_POST[$k] ?? $d, ENT_QUOTES);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach (['db_host', 'db_name', 'db_user', 'app_url', 'admin_name', 'admin_email', 'admin_password'] as $k) if (trim($_POST[$k] ?? '') === '') throw new Exception('Please fill in all required fields.');
        if (strlen($_POST['admin_password']) < 8) throw new Exception('Admin password must be at least 8 characters.');
        $pdo = new PDO('mysql:host=' . $_POST['db_host'] . ';port=' . (int) ($_POST['db_port'] ?: 3306) . ';dbname=' . $_POST['db_name'] . ';charset=utf8mb4', $_POST['db_user'], $_POST['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $cfg = "<?php\nreturn " . var_export([
            'app' => ['name' => 'MyTask', 'url' => rtrim($_POST['app_url'], '/'), 'key' => bin2hex(random_bytes(32)), 'debug' => false, 'timezone' => $_POST['timezone'] ?: 'Asia/Colombo',
                'default_country_code' => preg_replace('/\D/', '', $_POST['country_code'] ?: '94'), 'cron_key' => bin2hex(random_bytes(16))],
            'db' => ['host' => $_POST['db_host'], 'port' => (int) ($_POST['db_port'] ?: 3306), 'name' => $_POST['db_name'], 'user' => $_POST['db_user'], 'pass' => $_POST['db_pass']],
            'uploads' => ['max_mb' => 8, 'allowed' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf']],
        ], true) . ";\n";
        if (!is_writable(ROOT)) throw new Exception('Cannot write config.php – make the application folder writable or create config.php manually from config.example.php.');
        file_put_contents(ROOT . '/config.php', $cfg);
        require ROOT . '/app/bootstrap.php';
        require ROOT . '/database/Installer.php';
        Installer::runSchema(db());
        Installer::seed($_POST['admin_name'], $_POST['admin_email'], $_POST['admin_password'], !empty($_POST['demo']));
        file_put_contents(ROOT . '/storage/installed.lock', date('c'));
        $done = true;
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
$guessUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install MyTask</title>
<link rel="stylesheet" href="assets/css/app.css"></head><body class="auth-page"><div class="auth-card wide">
<img src="assets/img/logo.webp" alt="MyTask" class="auth-logo"><h1>Install MyTask</h1>
<?php if ($done): ?>
  <div class="alert alert-success">Installation complete! Your cron key and app key were saved in config.php.</div>
  <p>Next: set up a cron job every 5 minutes: <code>php <?= htmlspecialchars(ROOT) ?>/cron/run.php</code></p>
  <p><a class="btn btn-primary" href="login">Go to login</a></p>
<?php else: ?>
  <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <p class="muted">PHP <?= PHP_VERSION ?> · PDO MySQL: <?= extension_loaded('pdo_mysql') ? '✔' : '✘ missing' ?> · OpenSSL: <?= extension_loaded('openssl') ? '✔' : '✘' ?> · cURL: <?= extension_loaded('curl') ? '✔' : '✘ (needed for SMS/WhatsApp)' ?> · storage writable: <?= is_writable(ROOT . '/storage') ? '✔' : '✘' ?></p>
  <form method="post" class="form-grid">
    <h3 class="span-2">Database</h3>
    <label>Host<input name="db_host" value="<?= $v('db_host', 'localhost') ?>" required></label>
    <label>Port<input name="db_port" value="<?= $v('db_port', '3306') ?>"></label>
    <label>Database name<input name="db_name" value="<?= $v('db_name', 'mytask') ?>" required></label>
    <label>Username<input name="db_user" value="<?= $v('db_user') ?>" required></label>
    <label class="span-2">Password<input type="password" name="db_pass" value="<?= $v('db_pass') ?>"></label>
    <h3 class="span-2">Application</h3>
    <label class="span-2">Site URL (no trailing slash)<input name="app_url" value="<?= $v('app_url', $guessUrl) ?>" required></label>
    <label>Timezone<input name="timezone" value="<?= $v('timezone', 'Asia/Colombo') ?>"></label>
    <label>Default country calling code<input name="country_code" value="<?= $v('country_code', '94') ?>"></label>
    <h3 class="span-2">Super Admin account</h3>
    <label>Name<input name="admin_name" value="<?= $v('admin_name', 'Platform Admin') ?>" required></label>
    <label>Email<input type="email" name="admin_email" value="<?= $v('admin_email') ?>" required></label>
    <label class="span-2">Password (min 8 characters)<input type="password" name="admin_password" required minlength="8"></label>
    <label class="span-2 check"><input type="checkbox" name="demo" value="1" checked> Add demo salon & photography businesses</label>
    <button class="btn btn-primary span-2">Install</button>
  </form>
<?php endif; ?></div></body></html>
