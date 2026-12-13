<?php
declare(strict_types=1);

/**
 * One-time installer. Creates config/config.php, the database tables, roles and the Super Admin.
 * After a successful install it writes install/installed.lock and refuses to run again.
 */
require dirname(__DIR__) . '/app/core/bootstrap.php';
// SettingsController is autoloaded

$lock = __DIR__ . '/installed.lock';
if (is_file($lock) || config('db_name')) {
    view('errors/404', ['msg' => 'The system is already installed. Delete install/installed.lock and config/config.php only if you really want to reinstall.'], 'blank');
    exit;
}

$checks = [
    'PHP 8.1 or newer' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'PDO MySQL extension' => extension_loaded('pdo_mysql'),
    'Zip extension (for updates)' => class_exists('ZipArchive'),
    'mbstring extension' => extension_loaded('mbstring'),
    'config/ folder writable' => is_writable(BASE_PATH . '/config'),
    'storage/ folder writable' => is_writable(STORAGE_PATH),
];
$ok = !in_array(false, $checks, true);
$errors = [];
$done = false;

if (is_post() && $ok) {
    csrf_check();
    $c = [
        'db_host' => trim((string)input('db_host', 'localhost')), 'db_port' => (int)input('db_port', 3306),
        'db_name' => trim((string)input('db_name')), 'db_user' => trim((string)input('db_user')), 'db_pass' => (string)($_POST['db_pass'] ?? ''),
        'timezone' => (string)input('timezone', 'Asia/Colombo'), 'debug' => false, 'app_key' => bin2hex(random_bytes(16)),
    ];
    $company = trim((string)input('company', 'Yelo Marketing (Pvt) Ltd'));
    $an = trim((string)input('admin_name'));
    $au = strtolower(trim((string)input('admin_user')));
    $ap = (string)($_POST['admin_pass'] ?? '');
    if (!$c['db_name'] || !$c['db_user']) $errors[] = 'Database name and user are required.';
    if ($an === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $au)) $errors[] = 'Enter the Super Admin name and a username (3–60 letters, numbers, dot, dash).';
    if ($m = Auth::validPassword($ap)) $errors[] = $m;
    if ($ap !== (string)($_POST['admin_pass2'] ?? '')) $errors[] = 'Super Admin passwords do not match.';
    if (!in_array($c['timezone'], timezone_identifiers_list(), true)) $c['timezone'] = 'Asia/Colombo';
    if (!$errors) {
        try {
            $pdo = DB::connect($c);
            DB::set($pdo);
            if ((int)DB::val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ("users","items","order_sheets")') > 0 && !isset($_POST['allow_existing'])) {
                throw new UserError('This database already has Yelo tables. Use a new, empty database (copy old data across later with tools/migrate_old.php), or tick "Use existing tables".');
            }
            Migrator::run();
            Seeder::roles();
            Seeder::settings($company);
            if (!(int)DB::val('SELECT COUNT(*) FROM users WHERE username=?', [$au])) {
                $uid = Seeder::superAdmin($an, $au, $ap, input('admin_email') ?: null);
            }
            $php = "<?php\n// Yelo MMS configuration. Keep this file private. Generated " . date('Y-m-d H:i') . "\nreturn " . var_export($c, true) . ";\n";
            if (file_put_contents(BASE_PATH . '/config/config.php', $php, LOCK_EX) === false) {
                throw new UserError('Cannot write config/config.php. Check folder permissions.');
            }
            @chmod(BASE_PATH . '/config/config.php', 0640);
            file_put_contents($lock, date('c'));
            $done = true;
        } catch (UserError $e) {
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
ob_start();
?>
<div class="center-box">
  <div class="card" style="max-width:760px;width:100%">
    <div class="card-head" style="border-bottom:3px solid var(--brand)"><img src="<?= e(asset('img/logo.png')) ?>" style="width:30px" alt=""><h2>Yelo Marketing Management System · Install</h2><span class="muted small" style="margin-left:auto">v<?= e(app_version()) ?></span></div>
    <?php if ($done): ?>
      <div class="card-body">
        <div class="alert alert-success"><?= icon('check') ?><span>Installed. Tables, roles and your Super Admin account are ready.</span></div>
        <p><b>Next steps</b></p>
        <ol class="small" style="line-height:1.8">
          <li>For best security, move <code>config/config.php</code> one folder <b>above</b> public_html and rename it <code>yelo-config.php</code>. The system finds it there automatically.</li>
          <li>Delete the <code>install</code> folder from the server (the installer is already locked).</li>
          <li>Sign in, open <b>Settings</b> to check the company details, then add branches, categories, items and users.</li>
        </ol>
        <a class="btn btn-primary" href="<?= e(url('auth/login')) ?>">Go to sign in</a>
      </div>
    <?php else: ?>
    <form method="post" autocomplete="off"><?= csrf_field() ?>
      <div class="card-body">
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= icon('alert') ?><span><?= e($er) ?></span></div><?php endforeach; ?>
        <div class="section-title" style="display:block">Server check</div>
        <div class="grid grid-3 mb small"><?php foreach ($checks as $k => $v): ?><div><?= $v ? '<span class="text-green">' . icon('check') . '</span>' : '<span class="text-red">' . icon('x') . '</span>' ?> <?= e($k) ?></div><?php endforeach; ?></div>
        <?php if (!$ok): ?><div class="alert alert-error"><span>Fix the items marked with a cross, then reload this page.</span></div><?php endif; ?>
        <div class="form-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
          <div class="section-title">MySQL database (create an empty one in hPanel first)</div>
          <div class="field"><label class="req">Host</label><input class="input" name="db_host" value="<?= e(input('db_host', 'localhost')) ?>"></div>
          <div class="field"><label>Port</label><input class="input" name="db_port" value="<?= e(input('db_port', '3306')) ?>"></div>
          <div class="field"><label class="req">Database name</label><input class="input" name="db_name" value="<?= e(input('db_name')) ?>"></div>
          <div class="field"><label class="req">Database user</label><input class="input" name="db_user" value="<?= e(input('db_user')) ?>"></div>
          <div class="field"><label>Database password</label><input class="input" type="password" name="db_pass"></div>
          <div class="field"><label>Time zone</label><input class="input" name="timezone" value="<?= e(input('timezone', 'Asia/Colombo')) ?>"></div>
          <div class="field col-2"><label class="check"><input type="checkbox" name="allow_existing" value="1"> Use existing tables if the database is not empty</label></div>
          <div class="section-title">Company</div>
          <div class="field col-2"><label class="req">Company name</label><input class="input" name="company" value="<?= e(input('company', 'Yelo Marketing (Pvt) Ltd')) ?>"></div>
          <div class="section-title">Super Admin account (can install system updates)</div>
          <div class="field"><label class="req">Full name</label><input class="input" name="admin_name" value="<?= e(input('admin_name')) ?>"></div>
          <div class="field"><label class="req">Username</label><input class="input" name="admin_user" value="<?= e(input('admin_user', 'superadmin')) ?>"></div>
          <div class="field col-2"><label>Email</label><input class="input" type="email" name="admin_email" value="<?= e(input('admin_email')) ?>"></div>
          <div class="field"><label class="req">Password</label><input class="input" type="password" name="admin_pass" autocomplete="new-password"><div class="help">At least 8 characters, a letter and a number</div></div>
          <div class="field"><label class="req">Confirm password</label><input class="input" type="password" name="admin_pass2" autocomplete="new-password"></div>
        </div>
      </div>
      <div class="sticky-actions"><button class="btn btn-brand" <?= $ok ? '' : 'disabled' ?>><?= icon('check') ?>Install</button></div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Install · Yelo MMS';
require APP_PATH . '/views/layouts/blank.php';
