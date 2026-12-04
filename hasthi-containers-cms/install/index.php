<?php
/* ============================================================
   One-time installer: creates the tables, default content and
   the admin login. Delete the /install folder after installing.
   ============================================================ */
session_start();
require_once __DIR__ . '/../includes/schema.php';
$cfgFile = __DIR__ . '/../includes/db-config.php';
$done = false; $error = '';

function slugify($s) {
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$s), '-'));
    return $s !== '' ? $s : 'item';
}

if (is_file($cfgFile) && empty($_SESSION['installed_now'])) {
    $locked = true;
} else {
    $locked = false;
}

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['host'] ?? 'localhost');
    $name = trim($_POST['name'] ?? '');
    $user = trim($_POST['user'] ?? '');
    $pass = $_POST['pass'] ?? '';
    $au   = trim($_POST['admin_user'] ?? 'admin') ?: 'admin';
    $ap   = $_POST['admin_pass'] ?? '';
    if ($ap === '') $ap = 'admin123';
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        try { $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); } catch (PDOException $ex) { /* shared hosts: database already created in cPanel */ }
        $pdo->exec('USE `' . str_replace('`', '', $name) . '`');

        foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql'))))) as $sql) $pdo->exec($sql);

        if ((int)$pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0) {
            require __DIR__ . '/seed.php';
            seed_database($pdo);
        }
        $st = $pdo->prepare('SELECT id FROM admins WHERE username = ?'); $st->execute([$au]);
        if (!$st->fetch()) {
            $pdo->prepare('INSERT INTO admins (username, password, name) VALUES (?, ?, ?)')->execute([$au, password_hash($ap, PASSWORD_DEFAULT), 'Administrator']);
        }

        $cfg = "<?php\n/* Database connection – created by the installer */\n"
             . "define('DB_HOST', " . var_export($host, true) . ");\n"
             . "define('DB_NAME', " . var_export($name, true) . ");\n"
             . "define('DB_USER', " . var_export($user, true) . ");\n"
             . "define('DB_PASS', " . var_export($pass, true) . ");\n";
        if (@file_put_contents($cfgFile, $cfg) === false) {
            $error = 'Tables were created, but includes/db-config.php could not be written. Create it manually with this content:<pre>' . htmlspecialchars($cfg) . '</pre>';
        } else {
            $done = true; $_SESSION['installed_now'] = 1;
            $doneUser = $au; $donePass = $ap;
        }
    } catch (PDOException $ex) {
        $error = 'Database error: ' . htmlspecialchars($ex->getMessage());
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install – Hasthi Containers CMS</title>
<style>
body{font-family:system-ui,sans-serif;background:#F7F2EC;margin:0;padding:40px 16px;color:#0F172A}
.box{max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:32px;box-shadow:0 20px 50px -20px rgba(0,0,0,.25)}
h1{margin:0 0 6px;font-size:1.6rem}p{color:#475569}label{display:block;font-weight:600;font-size:.9rem;margin:14px 0 6px}
input{width:100%;padding:11px 12px;border:1.5px solid #E2E8F0;border-radius:10px;font:inherit;box-sizing:border-box}
button,.btn{display:inline-block;margin-top:22px;background:#8B5A2B;color:#fff;border:0;padding:12px 22px;border-radius:10px;font-weight:600;font-size:1rem;cursor:pointer;text-decoration:none}
.err{background:#FEF2F2;color:#991B1B;padding:12px;border-radius:10px;margin:14px 0}.ok{background:#ECFDF5;color:#065F46;padding:14px;border-radius:10px;margin:14px 0}
h3{margin:26px 0 0;font-size:1rem;color:#8B5A2B}small{color:#7A6A5E}
</style></head><body><div class="box">
<h1>Hasthi Containers CMS</h1>
<?php if ($locked): ?>
  <p>The site is already installed. To reinstall, delete <code>includes/db-config.php</code> first.</p>
  <a class="btn" href="../admin/">Go to admin login</a>
<?php elseif ($done): ?>
  <div class="ok"><b>Installation complete!</b><br>Admin username: <b><?= htmlspecialchars($doneUser) ?></b><br>Admin password: <b><?= htmlspecialchars($donePass) ?></b></div>
  <p><b>Important:</b> delete the <code>install</code> folder from your server now, then log in and change your password.</p>
  <a class="btn" href="../admin/">Go to admin login</a> <a class="btn" style="background:#F28B1E" href="../">View website</a>
<?php else: ?>
  <p>Enter your MySQL database details. On cPanel / Hostinger, first create a database and user in <i>MySQL Databases</i>.</p>
  <?php if ($error): ?><div class="err"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <label>Database host</label><input name="host" value="<?= htmlspecialchars($_POST['host'] ?? 'localhost') ?>" required>
    <label>Database name</label><input name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
    <label>Database username</label><input name="user" value="<?= htmlspecialchars($_POST['user'] ?? '') ?>" required>
    <label>Database password</label><input name="pass" type="password">
    <h3>Admin login</h3>
    <label>Admin username</label><input name="admin_user" value="<?= htmlspecialchars($_POST['admin_user'] ?? 'admin') ?>">
    <label>Admin password</label><input name="admin_pass" type="text" placeholder="admin123">
    <small>Leave blank to use the default password <b>admin123</b> (change it after login).</small><br>
    <button type="submit">Install now</button>
  </form>
<?php endif; ?>
</div></body></html>
