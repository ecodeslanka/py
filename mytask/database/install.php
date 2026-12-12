<?php
/**
 * CLI installer.
 *   php database/install.php --admin-email=admin@example.com --admin-password=secret [--admin-name="Platform Admin"] [--no-demo] [--fresh]
 * Requires config.php (copy config.example.php).
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/Installer.php';

$opt = getopt('', ['admin-email:', 'admin-password:', 'admin-name::', 'no-demo', 'fresh']);
$email = $opt['admin-email'] ?? 'admin@mytask.test';
$pass = $opt['admin-password'] ?? 'admin123';
if (isset($opt['fresh'])) {
    $tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    db()->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($tables as $t) db()->exec("DROP TABLE `$t`");
    db()->exec('SET FOREIGN_KEY_CHECKS=1');
    echo "Dropped " . count($tables) . " tables\n";
}
Installer::runSchema(db());
echo "Schema created\n";
Installer::seed($opt['admin-name'] ?? 'Platform Admin', $email, $pass, !isset($opt['no-demo']));
file_put_contents(BASE_PATH . '/storage/installed.lock', date('c'));
echo "Seeded. Super admin: $email\n";
if (!isset($opt['no-demo'])) echo "Demo owners: owner@glow.test / password  and  owner@lens.test / password\n";
