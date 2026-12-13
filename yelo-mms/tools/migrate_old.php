<?php
/**
 * Copies data from the OLD Yelo database into this (freshly installed) system.
 * Run it on a COPY of the old database first, from the command line:
 *
 *   php tools/migrate_old.php --host=localhost --db=old_db_name --user=old_user --pass=... [--dry-run]
 *
 * - Master and sample tables are copied column-by-column where the column names match (ids are kept).
 *   Target tables that already have rows are skipped, so it is safe to run twice.
 * - Old stock (table `stock`: type 1 = in, other = out; condition_status 1 = good) becomes one
 *   opening batch per item, placed in the warehouse / routes with the same balances.
 * - Users are NOT copied (create them again with new passwords).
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
$o = getopt('', ['host::', 'port::', 'db:', 'user:', 'pass::', 'dry-run']);
if (empty($o['db']) || empty($o['user'])) {
    fwrite(STDERR, "Usage: php tools/migrate_old.php --host=localhost --db=OLD_DB --user=USER --pass=PASS [--dry-run]\n");
    exit(1);
}
$dry = isset($o['dry-run']);
$old = DB::connect(['db_host' => $o['host'] ?? 'localhost', 'db_port' => $o['port'] ?? 3306, 'db_name' => $o['db'], 'db_user' => $o['user'], 'db_pass' => $o['pass'] ?? '']);
$new = DB::pdo();
$cols = function (PDO $pdo, string $t): array {
    $st = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $st->execute([$t]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
};
$tables = ['branches', 'categories', 'plans', 'employees', 'routes', 'customers', 'suppliers', 'items', 'samples', 'sample_items',
    'customer_samples', 'customer_sample_items', 'status_history', 'sales_orders', 'sales_order_items'];
$new->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($tables as $t) {
    $oc = $cols($old, $t);
    if (!$oc) { echo "skip $t (not in old database)\n"; continue; }
    if ((int)$new->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() > 0) { echo "skip $t (already has rows)\n"; continue; }
    $common = array_values(array_intersect($cols($new, $t), $oc));
    $list = '`' . implode('`,`', $common) . '`';
    $rows = $old->query("SELECT $list FROM `$t`")->fetchAll(PDO::FETCH_NUM);
    echo sprintf("%-24s %6d rows, %d matching columns%s\n", $t, count($rows), count($common), $dry ? ' (dry run)' : '');
    if ($dry || !$rows) continue;
    $ins = $new->prepare("INSERT IGNORE INTO `$t` ($list) VALUES (" . implode(',', array_fill(0, count($common), '?')) . ')');
    $new->beginTransaction();
    foreach ($rows as $r) $ins->execute($r);
    $new->commit();
}
$new->exec('SET FOREIGN_KEY_CHECKS=1');

// Stock → opening batches -----------------------------------------------------
if ($cols($old, 'stock')) {
    $bal = $old->query('SELECT item_id, COALESCE(route_id,0) route_id, IF(condition_status=1,"good","damaged") cond,
        SUM(CASE WHEN type=1 THEN quantity ELSE -quantity END) q FROM stock GROUP BY item_id, COALESCE(route_id,0), cond HAVING q<>0')->fetchAll(PDO::FETCH_ASSOC);
    $byItem = [];
    foreach ($bal as $b) $byItem[(int)$b['item_id']][] = $b;
    echo count($byItem) . " item(s) with stock in the old system\n";
    $neg = 0;
    if (!$dry) {
        foreach ($byItem as $itemId => $parts) {
            $item = DB::row('SELECT id, item_code, purchase_price, assortment_price, ready_cash_price, opening_stock_updated FROM items WHERE id=?', [$itemId]);
            if (!$item || (int)$item['opening_stock_updated'] === 1) continue;
            // warehouse good first, so the batch is created there without extra moves
            usort($parts, fn($a, $b) => [(int)$a['route_id'] !== 0, $a['cond'] !== 'good'] <=> [(int)$b['route_id'] !== 0, $b['cond'] !== 'good']);
            DB::tx(function () use ($item, $parts, &$neg) {
                $batch = null;
                foreach ($parts as $p) {
                    $q = (int)$p['q'];
                    if ($q < 0) { $neg++; continue; }
                    if ($batch === null) {
                        $batch = StockService::createBatch((int)$item['id'], ['qty' => $q, 'source' => 'opening', 'received_date' => today(), 'purchase_price' => $item['purchase_price'], 'landed_cost' => $item['purchase_price'],
                            'assortment_price' => $item['assortment_price'], 'ready_cash_price' => $item['ready_cash_price'], 'remarks' => 'Migrated from old system'], 'opening', 'migration', null, 'MIGRATION');
                        // createBatch put $q in the warehouse as good; move it if this balance was elsewhere
                        if ((int)$p['route_id'] !== 0 || $p['cond'] !== 'good') {
                            StockService::takeFrom($batch, (int)$item['id'], 0, 'good', $q, 'opening', 'migration', null, 'MIGRATION');
                            StockService::addTo($batch, (int)$item['id'], (int)$p['route_id'], $p['cond'], $q, 'opening', 'migration', null, 'MIGRATION');
                        }
                    } else {
                        StockService::addTo($batch, (int)$item['id'], (int)$p['route_id'], $p['cond'], $q, 'opening', 'migration', null, 'MIGRATION');
                    }
                }
                DB::run('UPDATE items SET opening_stock_updated=1 WHERE id=?', [$item['id']]);
            });
        }
    }
    if ($neg) echo "WARNING: $neg negative balance(s) in the old data were skipped; correct them with a stock adjustment.\n";
}
echo $dry ? "Dry run finished. Nothing was written.\n" : "Done. Check Stock → Balance and the masters, then create users again.\n";
