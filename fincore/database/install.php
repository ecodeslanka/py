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
use App\Core\Migrator;
use App\Core\Permissions;
use App\Core\Settings;
use App\Services\TenantService;

$opts = getopt('', ['demo', 'super-user::', 'super-pass::']);

echo "FINCORE installer\n";
$sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql'));
foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
    if (trim($stmt) !== '') {
        DB::pdo()->exec($stmt);
    }
}
echo "  - schema ready\n";

Permissions::sync();
echo "  - permissions synced (" . count(Permissions::ALL) . ")\n";

foreach (Migrator::run() as $m) {
    echo "  - migration $m\n";
}
Settings::setPlatform('app_version', Migrator::codeVersion());
echo "  - version " . Migrator::codeVersion() . "\n";

if (!DB::value('SELECT COUNT(*) FROM subscription_plans')) {
    DB::insert('subscription_plans', ['name' => 'Starter', 'billing_cycle' => 'monthly', 'cycle_months' => 1, 'price' => '7500.00', 'max_users' => 5, 'max_branches' => 1, 'max_storage_mb' => 1024, 'trial_days' => 14, 'features' => 'Core lending, SMS']);
    DB::insert('subscription_plans', ['name' => 'Growth', 'billing_cycle' => 'monthly', 'cycle_months' => 1, 'price' => '18000.00', 'max_users' => 25, 'max_branches' => 5, 'max_storage_mb' => 5120, 'trial_days' => 14, 'features' => 'Core lending, accounting, field collection, SMS']);
    DB::insert('subscription_plans', ['name' => 'Enterprise (Annual)', 'billing_cycle' => 'annual', 'cycle_months' => 12, 'price' => '480000.00', 'max_users' => 0, 'max_branches' => 0, 'max_storage_mb' => 51200, 'trial_days' => 30, 'features' => 'Unlimited users and branches']);
    echo "  - subscription plans created\n";
}

$superUser = $opts['super-user'] ?? 'superadmin';
if (!DB::value('SELECT id FROM users WHERE is_super = 1')) {
    $pass = $opts['super-pass'] ?? substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(12))), 0, 12) . '9a';
    DB::insert('users', ['username' => $superUser, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'full_name' => 'Platform Administrator', 'is_super' => 1]);
    echo "  - super admin created: username '$superUser' password '$pass'  (change it after first login)\n";
}

if (isset($opts['demo']) && !DB::value("SELECT id FROM tenants WHERE code = 'DEMO'")) {
    require __DIR__ . '/demo_seed.php';
}
echo "Done.\n";
