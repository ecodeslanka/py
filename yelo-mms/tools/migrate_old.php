<?php
/**
 * Command-line version of System → Import old data (same rules, see app/services/OldImport.php).
 *
 *   php tools/migrate_old.php --host=localhost --db=old_db_name --user=old_user --pass=... [--dry-run] [--wipe] [--parts=items,stock]
 *
 * --dry-run  only shows the counts and notes, changes nothing
 * --wipe     deletes the data in the new system first (users, roles, settings and branches are kept)
 * --parts    comma list of parts (default: all): categories, plans, employees, routes, customers, suppliers,
 *            items, samples, customer_samples, sales_orders, order_sheets, stock
 * Users are NOT copied (create them again with new passwords). A database backup is made first;
 * the run is listed on System → Import old data, where it can be undone.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/core/bootstrap.php';
set_exception_handler(function (Throwable $e): void {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n");
    exit(1);
});
if (!$GLOBALS['config']) {
    fwrite(STDERR, "Install the new system first (config/config.php is missing).\n");
    exit(1);
}
$o = getopt('', ['host::', 'port::', 'db:', 'user:', 'pass::', 'dry-run', 'wipe', 'parts::']);
if (empty($o['db']) || empty($o['user'])) {
    fwrite(STDERR, "Usage: php tools/migrate_old.php --host=localhost --db=OLD_DB --user=USER --pass=PASS [--dry-run] [--wipe] [--parts=a,b]\n");
    exit(1);
}
$imp = new OldImport(OldImport::connect(['host' => $o['host'] ?? 'localhost', 'port' => $o['port'] ?? 3306, 'db' => $o['db'], 'user' => $o['user'], 'pass' => $o['pass'] ?? '']));
$pv = $imp->preview();
printf("%-55s %10s %10s\n", 'Part', 'Old', 'New now');
foreach ($pv['parts'] as $p) printf("%-55s %10s %10d\n", $p['label'], $p['available'] ? (string)$p['old'] : 'not found', $p['new']);
foreach ($pv['notes'] as $n) echo "Note: $n\n";
if (isset($o['dry-run'])) {
    echo "Dry run: nothing changed.\n";
    exit(0);
}
$parts = !empty($o['parts']) ? array_map('trim', explode(',', (string)$o['parts'])) : array_keys(OldImport::PARTS);
foreach ($imp->runAll($parts, isset($o['wipe']), 'Command line: ' . $o['db']) as $line) echo $line, "\n";
echo "Done.\n";
