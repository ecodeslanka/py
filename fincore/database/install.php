<?php
/**
 * FINCORE installer (CLI).
 *
 *   php database/install.php                       # create tables, permissions, plans, super admin
 *   php database/install.php --demo                # ...and a demo company with sample data
 *   php database/install.php --super-pass=Secret123
 *
 * Safe to re-run: tables use IF NOT EXISTS and seeds are idempotent.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}
require __DIR__ . '/../app/bootstrap.php';

use App\Core\DB;
use App\Core\Installer;

$opts = getopt('', ['demo', 'super-user::', 'super-pass::']);

echo "FINCORE installer\n";
$superUser = $opts['super-user'] ?? 'superadmin';
$pass = $opts['super-pass'] ?? substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(12))), 0, 12) . '9a';
$hadSuper = false;
try {
    $hadSuper = (bool)DB::value('SELECT id FROM users WHERE is_super = 1');
} catch (\Throwable) {
}
Installer::run($superUser, $pass, isset($opts['demo']), fn($m) => print("  - $m\n"));
if (!$hadSuper) {
    echo "  - login: username '$superUser' password '$pass'  (change it after first login)\n";
}
if (isset($opts['demo'])) {
    echo "  - demo logins (password Demo@1234): demo.admin, demo.manager, demo.officer, demo.credit, demo.collector, demo.recovery, demo.cashier, demo.accountant, demo.auditor\n";
}
Installer::writeLock();
echo "Done.\n";
