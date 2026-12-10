<?php
/**
 * Install a FINCORE update package from the command line (same checks as Admin -> System updates):
 *   php database/update.php fincore-update-1.1.1.zip
 *   php database/update.php --rollback=<update id>
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}
require __DIR__ . '/../app/bootstrap.php';

use App\Services\UpdateService;

$opts = getopt('', ['rollback:', 'finish-internal:'], $rest);
try {
    if (isset($opts['finish-internal'])) {
        $ran = UpdateService::finish((int)$opts['finish-internal']);
        echo ($ran ? 'Migrations applied: ' . implode(', ', $ran) : 'No database changes') . "\nUpdated to " . \App\Core\Migrator::currentVersion() . "\n";
        exit(0);
    }
    if (isset($opts['rollback'])) {
        UpdateService::rollback((int)$opts['rollback']);
        echo "Rolled back update #{$opts['rollback']} (files restored; database unchanged).\n";
        exit(0);
    }
    $zip = $argv[$rest] ?? null;
    if (!$zip || !is_file($zip)) {
        exit("Usage: php database/update.php package.zip\n");
    }
    $id = UpdateService::register($zip, basename($zip));
    echo "Package accepted as update #$id\n";
    UpdateService::applyFiles($id);
    echo "Files installed. Running migrations with the new code...\n";
    // Run the database step in a fresh PHP process so the newly installed code is used.
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --finish-internal=' . $id, $code);
    exit($code);
} catch (\RuntimeException $e) {
    fwrite(STDERR, 'Update failed: ' . $e->getMessage() . "\n");
    exit(1);
}
