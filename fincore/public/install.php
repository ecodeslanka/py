<?php
/**
 * FINCORE setup wizard (browser). Open /install.php on a new server:
 *   1. checks the server, 2. connects to MySQL and saves config/config.local.php,
 *   3. creates the tables, the platform admin and (optionally) a demo company.
 * It locks itself (storage/installed.lock) once FINCORE is installed.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Installer;

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
session_name('FINCORESETUP');
session_start();
$_SESSION['setup_csrf'] ??= bin2hex(random_bytes(16));
$csrf = $_SESSION['setup_csrf'];
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$step = $_SESSION['setup_step'] ?? 'db';
$error = null;
$done = $_SESSION['setup_done'] ?? null;

// A wizard session that already proved the database password may retry after an error.
if ($done === null && ($_SESSION['setup_step'] ?? '') !== 'admin' && Installer::isInstalled()) {
    $step = 'locked';
} elseif ($done !== null) {
    $step = 'done';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($step, ['db', 'admin'], true)) {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $error = 'The form expired. Please try again.';
    } elseif (($_POST['do'] ?? '') === 'back') {
        $step = $_SESSION['setup_step'] = 'db';
    } elseif ($step === 'db') {
        $db = [
            'host' => trim((string)($_POST['host'] ?? 'localhost')) ?: 'localhost',
            'port' => (string)((int)($_POST['port'] ?? 3306) ?: 3306),
            'name' => trim((string)($_POST['name'] ?? '')),
            'user' => trim((string)($_POST['user'] ?? '')),
            'pass' => (string)($_POST['pass'] ?? ''),
        ];
        $_SESSION['setup_db_form'] = array_diff_key($db, ['pass' => 1]) + ['create' => !empty($_POST['create'])];
        try {
            if ($db['name'] === '' || $db['user'] === '') {
                throw new RuntimeException('Enter the database name and username.');
            }
            $pdo = Installer::connect($db, !empty($_POST['create']));
            $existing = false;
            try {
                $existing = (bool)$pdo->query('SELECT COUNT(*) FROM users WHERE is_super = 1')->fetchColumn();
            } catch (\PDOException) {
            }
            $_SESSION['setup_db'] = $db;
            $_SESSION['setup_existing'] = $existing;
            $step = $_SESSION['setup_step'] = 'admin';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    } elseif ($step === 'admin') {
        $db = $_SESSION['setup_db'];
        $existing = !empty($_SESSION['setup_existing']);
        $user = trim((string)($_POST['super_user'] ?? 'superadmin'));
        $pass = (string)($_POST['super_pass'] ?? '');
        $demo = !empty($_POST['demo']);
        $appUrl = rtrim(trim((string)($_POST['app_url'] ?? '')), '/');
        $https = !empty($_POST['https']);
        try {
            if (!$existing) {
                if (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $user)) {
                    throw new RuntimeException('Admin username: 3-60 letters, numbers, dot, dash or underscore.');
                }
                if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
                    throw new RuntimeException('Admin password: at least 8 characters with letters and numbers.');
                }
                if ($pass !== (string)($_POST['super_pass2'] ?? '')) {
                    throw new RuntimeException('The two passwords do not match.');
                }
            }
            if ($appUrl !== '' && !filter_var($appUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Website address must look like https://loans.example.lk');
            }
            Installer::useDb($db);
            $log = [];
            Installer::run($user, $pass, $demo, function (string $m) use (&$log) { $log[] = $m; });
            $src = Installer::configSource($db, $appUrl, $https);
            $saved = @file_put_contents(Installer::localConfigFile(), $src) !== false;
            if ($saved) {
                @chmod(Installer::localConfigFile(), 0640);
            }
            Installer::writeLock();
            $_SESSION['setup_done'] = ['log' => $log, 'saved' => $saved, 'config' => $saved ? null : $src, 'user' => $existing ? null : $user, 'demo' => $demo];
            unset($_SESSION['setup_db'], $_SESSION['setup_step']);
            header('Location: install.php');
            exit;
        } catch (\Throwable $e) {
            $error = 'Installation failed: ' . $e->getMessage();
        }
    }
}

if ($step === 'done' && isset($_GET['finish'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

$form = $_SESSION['setup_db_form'] ?? ['host' => 'localhost', 'port' => '3306', 'name' => 'fincore', 'user' => '', 'create' => false];
$autoUrl = ((($_SERVER['HTTPS'] ?? '') === 'on') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
$reqs = Installer::requirements();
$reqOk = !array_filter($reqs, fn($r) => $r[3] && !$r[2]);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>FINCORE setup</title>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
<style>body{background:#eef1f6;font-family:Inter,system-ui,sans-serif}.wrap{max-width:720px;margin:32px auto;padding:0 12px}.logo{height:44px}.steps span{font-size:.8rem;padding:.3rem .7rem;border-radius:99px;background:#dfe5ef;color:#46536b}.steps span.on{background:#10264B;color:#fff}pre{font-size:.75rem;max-height:260px}</style>
</head><body><div class="wrap">
<div class="text-center mb-3"><img class="logo" src="assets/img/logo-word-t.png" alt="FINCORE"><div class="text-muted small mt-1">Setup wizard · version <?= $h(\App\Core\Migrator::codeVersion()) ?></div></div>
<div class="steps d-flex justify-content-center gap-2 mb-3"><span class="<?= $step === 'db' ? 'on' : '' ?>">1 · Database</span><span class="<?= $step === 'admin' ? 'on' : '' ?>">2 · Admin &amp; data</span><span class="<?= in_array($step, ['done', 'locked'], true) ? 'on' : '' ?>">3 · Ready</span></div>
<?php if ($error): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= $h($error) ?></div><?php endif; ?>

<?php if ($step === 'locked'): ?>
<div class="card"><div class="card-body text-center py-4"><i class="bi bi-shield-lock fs-1 text-success"></i><h1 class="h5 mt-2">FINCORE is already installed</h1>
<p class="text-muted">For safety the setup wizard is locked. To install again, delete <code>storage/installed.lock</code> and use an empty database.</p><a class="btn btn-primary" href="index.php">Go to login</a></div></div>

<?php elseif ($step === 'db'): ?>
<div class="card mb-3"><div class="card-header fw-semibold">Server check</div><ul class="list-group list-group-flush small">
<?php foreach ($reqs as [$label, $val, $ok, $req]): ?><li class="list-group-item d-flex justify-content-between"><span><i class="bi <?= $ok ? 'bi-check-circle-fill text-success' : ($req ? 'bi-x-circle-fill text-danger' : 'bi-exclamation-circle-fill text-warning') ?>"></i> <?= $h($label) ?><?= $req ? '' : ' <span class="text-muted">(optional)</span>' ?></span><span class="text-muted"><?= $h($val) ?></span></li><?php endforeach; ?>
</ul></div>
<?php if (!$reqOk): ?><div class="alert alert-danger">Fix the items marked in red (ask your hosting provider), then reload this page.</div><?php else: ?>
<form method="post" class="card"><div class="card-header fw-semibold">MySQL / MariaDB database</div><div class="card-body row g-2">
 <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
 <div class="col-8"><label class="form-label">Database host</label><input class="form-control" name="host" value="<?= $h($form['host']) ?>" required></div>
 <div class="col-4"><label class="form-label">Port</label><input class="form-control" name="port" type="number" value="<?= $h($form['port']) ?>"></div>
 <div class="col-12"><label class="form-label">Database name</label><input class="form-control" name="name" value="<?= $h($form['name']) ?>" required></div>
 <div class="col-6"><label class="form-label">Database username</label><input class="form-control" name="user" value="<?= $h($form['user']) ?>" required autocomplete="off"></div>
 <div class="col-6"><label class="form-label">Database password</label><input class="form-control" type="password" name="pass" autocomplete="new-password"></div>
 <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="create" value="1" id="cr" <?= !empty($form['create']) ? 'checked' : '' ?>><label class="form-check-label" for="cr">Create the database if it does not exist (needs permission; on shared hosting create it in cPanel → MySQL Databases instead)</label></div></div>
 <div class="col-12"><button class="btn btn-primary w-100">Test connection &amp; continue <i class="bi bi-arrow-right"></i></button></div>
</div></form>
<?php endif; ?>

<?php elseif ($step === 'admin'): $existing = !empty($_SESSION['setup_existing']); ?>
<form method="post" class="card" onsubmit="this.querySelector('.go').disabled=true;this.querySelector('.go').innerHTML='Installing… please wait'"><div class="card-body row g-2">
 <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
 <div class="col-12"><div class="alert alert-success py-2 small mb-1"><i class="bi bi-check-circle"></i> Connected to database <strong><?= $h($_SESSION['setup_db']['name']) ?></strong> on <?= $h($_SESSION['setup_db']['host']) ?>.</div></div>
 <?php if ($existing): ?>
  <div class="col-12"><div class="alert alert-info small">This database already contains FINCORE. Setup will only add anything missing (new tables/updates) and save the connection settings — existing data and logins are kept.</div></div>
 <?php else: ?>
  <div class="col-12"><h6 class="mt-1">Platform administrator (super admin)</h6></div>
  <div class="col-12"><label class="form-label">Username</label><input class="form-control" name="super_user" value="superadmin" required></div>
  <div class="col-6"><label class="form-label">Password</label><input class="form-control" type="password" name="super_pass" required minlength="8" autocomplete="new-password"></div>
  <div class="col-6"><label class="form-label">Repeat password</label><input class="form-control" type="password" name="super_pass2" required minlength="8" autocomplete="new-password"></div>
  <div class="col-12"><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo"><label class="form-check-label" for="demo"><strong>Install demo data</strong> — a sample company with branches, staff, customers, centers, loans and payments to try the system (logins <code>demo.admin</code> etc., password <code>Demo@1234</code>)</label></div></div>
 <?php endif; ?>
 <div class="col-12"><h6 class="mt-2">Website</h6></div>
 <div class="col-12"><label class="form-label">Website address (optional)</label><input class="form-control" name="app_url" value="<?= $h($autoUrl) ?>"><div class="form-text">Used in password-reset links and emails.</div></div>
 <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="https" value="1" id="https" <?= (($_SERVER['HTTPS'] ?? '') === 'on') ? 'checked' : '' ?>><label class="form-check-label" for="https">Always use HTTPS (tick when the site has an SSL certificate)</label></div></div>
 <div class="col-12 d-flex gap-2 mt-2"><button class="btn btn-light" name="do" value="back" formnovalidate><i class="bi bi-arrow-left"></i> Back</button><button class="btn btn-success flex-grow-1 go"><i class="bi bi-rocket-takeoff"></i> Install FINCORE</button></div>
</div></form>

<?php elseif ($step === 'done'): ?>
<div class="card"><div class="card-body">
 <div class="text-center"><i class="bi bi-check-circle-fill text-success fs-1"></i><h1 class="h5 mt-2">FINCORE is installed</h1></div>
 <ul class="small text-muted"><?php foreach ($done['log'] as $l): ?><li><?= $h($l) ?></li><?php endforeach; ?></ul>
 <?php if ($done['saved']): ?><div class="alert alert-success small py-2">Settings saved to <code>config/config.local.php</code>.</div>
 <?php else: ?><div class="alert alert-warning small"><strong>One more step:</strong> the server could not write <code>config/config.local.php</code>. Create that file (File Manager in cPanel) and paste this into it:</div><pre class="bg-light border rounded p-2"><?= $h($done['config']) ?></pre><?php endif; ?>
 <?php if ($done['user']): ?><p class="mb-1">Platform admin login: <strong><?= $h($done['user']) ?></strong> with the password you chose.</p><?php endif; ?>
 <?php if ($done['demo']): ?><p class="mb-1">Demo company logins (password <code>Demo@1234</code>): <code>demo.admin</code>, <code>demo.manager</code>, <code>demo.officer</code>, <code>demo.cashier</code>, <code>demo.collector</code>, <code>demo.recovery</code>, <code>demo.accountant</code>, <code>demo.auditor</code>.</p><?php endif; ?>
 <p class="small text-muted mt-2">Next: set up the daily job (cron) <code>php <?= $h(FC_ROOT) ?>/cron/daily.php</code> once a day, and configure SMS and email under Platform settings. The setup wizard is now locked.</p>
 <a class="btn btn-primary w-100" href="install.php?finish=1">Go to login <i class="bi bi-box-arrow-in-right"></i></a>
</div></div>
<?php endif; ?>
<p class="text-center small text-muted mt-3">FINCORE · Loan Management Software</p>
</div></body></html>
