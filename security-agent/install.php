<?php
/** One-time setup: creates the tables and the first admin. Delete this file afterwards. */
require __DIR__ . '/src/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'");
$msg = '';
$done = false;
try {
    $c = SecurityAgent\load_config();
    if (strlen($c['setup_key']) < 16 || strlen($c['secret']) < 32) {
        throw new RuntimeException('config.php: setup_key (අකුරු 16+) සහ secret (අකුරු 32+) සකසන්න.');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $p = static function ($k) {
            return is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        };
        if (!hash_equals($c['setup_key'], $p('key'))) {
            sleep(1);
            $msg = 'Setup key එක වැරදියි. (Wrong setup key)';
        } elseif (!preg_match('/^[\w.@-]{3,60}$/', $p('user')) || strlen($p('pass')) < 12) {
            $msg = 'Username අකුරු 3+ සහ password අකුරු 12+ තිබිය යුතුයි.';
        } else {
            $db = new SecurityAgent\Db($c);
            $db->installSchema();
            if ($db->value('SELECT COUNT(*) FROM {admins}')) {
                $msg = 'දැනටමත් install කර ඇත. (Already installed)';
            } else {
                $db->run('INSERT INTO {admins} (username, password_hash, created_at) VALUES (?, ?, ?)',
                    [$p('user'), password_hash($p('pass'), PASSWORD_DEFAULT), time()]);
                $done = true;
            }
        }
    }
} catch (PDOException $e) {
    error_log('security-agent install: ' . $e->getMessage());
    $msg = 'MySQL සම්බන්ධ වීමට නොහැක. config.php හි database විස්තර බලන්න. (Database error, see the PHP error log)';
} catch (Throwable $e) {
    $msg = $e->getMessage();
}
?>
<!doctype html>
<html lang="si"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Security Agent – Install</title><link rel="stylesheet" href="admin/style.css"></head>
<body class="narrow"><main class="card">
<h1>Security Agent ස්ථාපනය</h1>
<?php if ($msg !== ''): ?><p class="notice bad"><?= htmlspecialchars($msg) ?></p><?php endif ?>
<?php if ($done): ?>
<p class="notice good">ස්ථාපනය සාර්ථකයි. දැන් <b>install.php</b> ගොනුව මකා දමන්න.</p>
<p><a href="admin/index.php">Dashboard එකට යන්න</a></p>
<?php else: ?>
<form method="post">
<label>Setup key (config.php)<input name="key" type="password" required></label>
<label>Admin username<input name="user" required autocomplete="username"></label>
<label>Admin password (12+)<input name="pass" type="password" minlength="12" required autocomplete="new-password"></label>
<button>Install</button>
</form>
<?php endif ?>
</main></body></html>
