<?php
/**
 * Apply pending database migrations (CLI):  php database/migrate.php
 * Use after copying a new FINCORE version over an existing installation by hand.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Migrator;
use App\Core\Permissions;
use App\Core\Settings;

Permissions::sync();
$ran = Migrator::run(fn($m) => print("  - applied $m\n"));
Settings::setPlatform('app_version', Migrator::codeVersion());
echo ($ran ? count($ran) . ' migration(s) applied' : 'Nothing to migrate') . '. Version ' . Migrator::codeVersion() . "\n";
