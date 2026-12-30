<?php
/** One-time setup: creates the tables and the owner account. Delete this file afterwards. */
require __DIR__ . '/app/bootstrap.php';

use Zayron\App;
use function Zayron\h;

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'");
$msg = '';
$done = false;
$p = static fn (string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
try {
    App::boot();
    if (strlen(App::$c['setup_key']) < 16) {
        throw new RuntimeException('config.php: setup_key එකට අකුරු 16ක් වත් තිබිය යුතුයි. (at least 16 characters)');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals(App::$c['setup_key'], $p('key'))) {
            sleep(1);
            $msg = 'Setup key එක වැරදියි. (Wrong setup key)';
        } elseif (!filter_var($p('email'), FILTER_VALIDATE_EMAIL) || strlen($p('pass')) < 10 || strlen($p('pass')) > 72 || trim($p('name')) === '') {
            $msg = 'නම, email සහ අකුරු 10–72 මුරපදයක් දෙන්න. (Name, email and a 10–72 character password)';
        } else {
            App::$db->installSchema();
            if (App::$db->value('SELECT COUNT(*) FROM {users} WHERE is_admin = 1')) {
                $msg = 'දැනටමත් install කර ඇත. (Already installed)';
            } else {
                App::$db->run("INSERT INTO {users} (email, name, password_hash, plan, is_admin, created_at) VALUES (?, ?, ?, ?, 1, ?)",
                    [strtolower($p('email')), Zayron\Db::clip(trim($p('name')), 80), password_hash($p('pass'), PASSWORD_DEFAULT), array_key_last(App::$c['plans']), time()]);
                $done = true;
            }
        }
    }
} catch (PDOException $e) {
    error_log('zayron install: ' . $e->getMessage());
    $msg = 'Database error. config.php හි database විස්තර සහ PHP error log බලන්න.';
} catch (Throwable $e) {
    $msg = $e->getMessage();
}
?>
<!doctype html><html lang="si"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ZAYRON install</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="public"><div class="page"><main><div class="card auth"><img class="center" src="assets/logo.png" alt="ZAYRON LK" width="640" height="534"><h1>ස්ථාපනය / Install</h1>
<?php if ($msg !== ''): ?><p class="notice bad"><?= h($msg) ?></p><?php endif ?>
<?php if ($done): ?><p class="notice good">සාර්ථකයි! දැන් install.php මකා දමන්න. (Done. Now delete install.php)</p><p><a class="btn" href="index.php?p=login">Log in</a></p>
<?php else: ?><form method="post"><label>Setup key (config.php)<input name="key" type="password" required></label><label>නම / Name<input name="name" required></label><label>Email<input name="email" type="email" required></label><label>මුරපදය / Password (10+)<input name="pass" type="password" minlength="10" maxlength="72" required autocomplete="new-password"></label><button class="wide">Install</button></form><?php endif ?>
</div></main></div></body></html>
