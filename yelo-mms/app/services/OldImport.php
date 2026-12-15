<?php
declare(strict_types=1);

/**
 * Brings the data of the OLD Yelo system into this one.
 *
 * Source: either a live connection to the old database, or a phpMyAdmin .sql export that is first
 * loaded into staging tables (zz_old_*) inside this database.
 *
 * Ids are kept, so links between the data stay the same (item → category, customer → route,
 * customer sample → sample → plan, order → customer). A part is only imported into an empty table,
 * unless "delete the data in the new system first" is chosen.
 *
 * Old system specifics handled here:
 *  - items.category_id holds the category CODE (not its id);
 *  - customer_samples has no route (taken from the customer), removals were deletes,
 *    On & Hold copies are "<code>-SO&H" with sor = 2;
 *  - status_history.updated_by holds user initials, previous status is worked out from the order;
 *  - months are written "2025 - JANUARY";
 *  - stock: warehouse = table `stock` (type 1 in, other out, condition 1 good),
 *    route stock = order_sheet_stock_log (stock_type 1 in, 2 out) of sheets still on the road.
 */
final class OldImport
{
    public const STAGE = 'zz_old_';
    /** Old tables read by the import (also the tables taken from an uploaded .sql file). */
    public const SOURCE_TABLES = ['branches', 'categories', 'plans', 'employees', 'routes', 'customers', 'suppliers', 'items', 'samples', 'sample_items',
        'customer_samples', 'status_history', 'sales_orders', 'sales_order_items', 'order_sheets', 'order_sheet_items', 'stock', 'order_sheet_stock_log'];

    /** Parts the user can tick, in import order: key => [label, source table, target tables]. */
    public const PARTS = [
        'categories' => ['Categories', 'categories', ['categories']],
        'plans' => ['Plans', 'plans', ['plans']],
        'employees' => ['Employees (reps and drivers)', 'employees', ['employees']],
        'routes' => ['Routes', 'routes', ['routes']],
        'customers' => ['Customers', 'customers', ['customers']],
        'suppliers' => ['Suppliers', 'suppliers', ['suppliers']],
        'items' => ['Items', 'items', ['items']],
        'samples' => ['Samples and their items', 'samples', ['samples', 'sample_items']],
        'customer_samples' => ['Samples with customers, with status history', 'customer_samples', ['customer_samples', 'customer_sample_items', 'status_history']],
        'sales_orders' => ['Sales orders', 'sales_orders', ['sales_orders', 'sales_order_items']],
        'order_sheets' => ['Order sheets (as completed history)', 'order_sheets', ['order_sheets', 'order_sheet_items']],
        'stock' => ['Stock balances (warehouse and routes) as opening stock', 'stock', ['item_batches', 'batch_locations', 'item_movements']],
    ];

    /** Data that "delete the data in the new system first" removes (users, roles, settings and branches stay). */
    private const WIPE = ['status_history', 'customer_sample_items', 'customer_samples', 'sample_items', 'samples', 'sales_order_items', 'sales_orders',
        'order_sheet_item_batches', 'order_sheet_items', 'order_sheets', 'stock_adjustment_items', 'stock_adjustments', 'supplier_return_items', 'supplier_returns',
        'supplier_payment_allocations', 'supplier_payments', 'supplier_ledger', 'grn_items', 'grns', 'purchase_order_items', 'purchase_orders',
        'item_price_logs', 'price_update_history', 'item_movements', 'batch_locations', 'item_batches', 'items', 'categories', 'customers', 'routes',
        'employees', 'plans', 'suppliers'];

    private array $log = [];
    private array $colCache = [];

    public function __construct(private PDO $src, private string $prefix = '')
    {
    }

    // Source -------------------------------------------------------------------

    public static function connect(array $c): PDO
    {
        try {
            return DB::connect(['db_host' => $c['host'] ?: 'localhost', 'db_port' => (int)($c['port'] ?: 3306), 'db_name' => $c['db'], 'db_user' => $c['user'], 'db_pass' => $c['pass']]);
        } catch (Throwable $e) {
            throw new UserError('Could not connect to the old database: ' . $e->getMessage());
        }
    }

    /** Loads the needed tables of a phpMyAdmin export into zz_old_* tables. Returns the table names loaded. */
    public static function stageSqlFile(string $path): array
    {
        @set_time_limit(0);
        $sql = (string)file_get_contents($path);
        if (str_starts_with($sql, "\x1f\x8b")) {
            $sql = (string)gzdecode($sql);
        }
        if (!preg_match('/(CREATE TABLE|INSERT INTO)/i', $sql)) {
            throw new UserError('This file does not look like a database export (.sql).');
        }
        $want = array_flip(self::SOURCE_TABLES);
        self::dropStage();
        $pdo = DB::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $loaded = [];
        foreach (Migrator::splitSql($sql) as $st) {
            if (!preg_match('/^(CREATE TABLE(?: IF NOT EXISTS)?|INSERT(?: IGNORE)? INTO)\s+`?([A-Za-z0-9_]+)`?/i', $st, $m) || !isset($want[strtolower($m[2])])) {
                continue;
            }
            $t = strtolower($m[2]);
            $st = preg_replace('/^(' . preg_quote($m[1], '/') . ')\s+`?' . preg_quote($m[2], '/') . '`?/i', '$1 `' . self::STAGE . $t . '`', $st, 1);
            if (stripos($m[1], 'CREATE') === 0) {
                // keep columns only: no foreign keys (their names would clash), no triggers
                $st = preg_replace('/,\s*(CONSTRAINT|FOREIGN KEY)[^\n]*/i', '', $st);
                $st = preg_replace('/,\s*\)\s*(ENGINE|\)|$)/i', ') $1', $st);
                $pdo->exec('DROP TABLE IF EXISTS `' . self::STAGE . $t . '`');
                $loaded[$t] = true;
            }
            $pdo->exec($st);
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        if (!$loaded) {
            throw new UserError('No tables of the old system were found in this file.');
        }
        return array_keys($loaded);
    }

    public static function dropStage(): void
    {
        foreach (DB::col("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'zz\\_old\\_%'") as $t) {
            DB::pdo()->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', $t) . '`');
        }
    }

    private function t(string $name): string
    {
        return '`' . $this->prefix . $name . '`';
    }

    public function has(string $table): bool
    {
        return (bool)$this->cols($table);
    }

    private function cols(string $table, bool $target = false): array
    {
        $key = ($target ? 'N:' : 'O:') . $table;
        if (!isset($this->colCache[$key])) {
            $pdo = $target ? DB::pdo() : $this->src;
            $st = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
            $st->execute([$target ? $table : $this->prefix . $table]);
            $this->colCache[$key] = array_map('strtolower', $st->fetchAll(PDO::FETCH_COLUMN));
        }
        return $this->colCache[$key];
    }

    private function rows(string $sql): array
    {
        return $this->src->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function count(string $table): int
    {
        return $this->has($table) ? (int)$this->src->query('SELECT COUNT(*) FROM ' . $this->t($table))->fetchColumn() : 0;
    }

    private static function targetCount(array $tables): int
    {
        $n = 0;
        foreach ($tables as $t) $n += (int)DB::val("SELECT COUNT(*) FROM `$t`");
        return $n;
    }

    // Preview ------------------------------------------------------------------

    public function preview(): array
    {
        $parts = [];
        foreach (self::PARTS as $k => [$label, $srcTable, $targets]) {
            $parts[$k] = ['label' => $label, 'old' => $this->count($srcTable), 'available' => $this->has($srcTable), 'new' => self::targetCount([$targets[0]])];
        }
        $notes = [];
        if ($this->has('items') && $this->has('categories')) {
            $bad = 0;
            $map = $this->categoryMap();
            foreach ($this->rows('SELECT category_id FROM ' . $this->t('items')) as $r) {
                if (!isset($map[(string)$r['category_id']])) $bad++;
            }
            if ($bad) $notes[] = "$bad item(s) have a category that is not in the old category list. They are put under a category named \"Imported (no category)\".";
        }
        if ($this->has('customer_samples') && $this->has('customers')) {
            $n = (int)$this->src->query('SELECT COUNT(*) FROM ' . $this->t('customer_samples') . ' cs LEFT JOIN ' . $this->t('customers') . ' c ON c.id=cs.customer_id WHERE c.id IS NULL OR c.route_id IS NULL OR c.route_id=0')->fetchColumn();
            if ($n) $notes[] = "$n sample(s) with customers belong to a customer without a route, or a deleted customer. They are skipped.";
        }
        [$wh, $rt, $neg] = $this->stockBalances();
        $stock = ['warehouse_items' => count(array_unique(array_column($wh, 'item_id'))), 'warehouse_qty' => array_sum(array_column($wh, 'q')),
            'route_items' => count($rt), 'route_qty' => array_sum(array_column($rt, 'q')), 'negative' => $neg];
        if ($neg) $notes[] = "$neg stock balance(s) in the old data are below zero. They are skipped; correct them later with a stock adjustment.";
        $parts['stock']['old'] = $stock['warehouse_items'];
        return ['parts' => $parts, 'notes' => $notes, 'stock' => $stock];
    }

    /** old category value (code, or id) => new category id */
    private function categoryMap(): array
    {
        $map = [];
        foreach ($this->rows('SELECT id, code FROM ' . $this->t('categories')) as $c) {
            $map[(string)$c['id']] ??= (int)$c['id'];
            if ((string)$c['code'] !== '') $map[(string)$c['code']] = (int)$c['id']; // code wins: the old system stored the code
        }
        return $map;
    }

    /** [warehouse rows (item_id, cond, q), route rows (route_id, item_id, q), negatives] */
    private function stockBalances(): array
    {
        $wh = [];
        $neg = 0;
        if ($this->has('stock')) {
            foreach ($this->rows('SELECT item_id, IF(condition_status=1,\'good\',\'damaged\') cond, SUM(CASE WHEN type=1 THEN quantity ELSE -quantity END) q FROM ' . $this->t('stock') . ' GROUP BY item_id, cond') as $r) {
                $q = (int)round((float)$r['q']);
                if ($q > 0) $wh[] = ['item_id' => (int)$r['item_id'], 'cond' => $r['cond'], 'q' => $q];
                elseif ($q < 0) $neg++;
            }
        }
        $rt = [];
        if ($this->has('order_sheet_stock_log') && $this->has('order_sheets')) {
            $sql = 'SELECT l.route_id, l.item_id, SUM(CASE WHEN l.stock_type=1 THEN l.quantity WHEN l.stock_type=2 THEN -l.quantity ELSE 0 END) q
                FROM ' . $this->t('order_sheet_stock_log') . ' l JOIN ' . $this->t('order_sheets') . " os ON os.id=l.order_sheet_id
                WHERE l.condition_status=1 AND os.status IN ('processed','stock_out_processed') AND l.route_id>0 GROUP BY l.route_id, l.item_id";
            foreach ($this->rows($sql) as $r) {
                $q = (int)round((float)$r['q']);
                if ($q > 0) $rt[] = ['route_id' => (int)$r['route_id'], 'item_id' => (int)$r['item_id'], 'q' => $q];
                elseif ($q < 0) $neg++;
            }
        }
        return [$wh, $rt, $neg];
    }

    // Import -------------------------------------------------------------------

    /** Runs the chosen parts. Returns the log lines. */
    public function run(array $parts, bool $wipe): array
    {
        @set_time_limit(0);
        $pdo = DB::pdo();
        if ($wipe) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach (self::WIPE as $t) $pdo->exec("DELETE FROM `$t`");
            foreach (self::WIPE as $t) $pdo->exec("ALTER TABLE `$t` AUTO_INCREMENT=1");
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            $this->log[] = 'Deleted the data that was in the new system (users, roles, settings and branches were kept).';
        }
        foreach (array_keys(self::PARTS) as $k) {
            if (!in_array($k, $parts, true)) continue;
            [$label, $srcTable, $targets] = self::PARTS[$k];
            if (!$this->has($srcTable)) { $this->log[] = "$label: not found in the old data, skipped."; continue; }
            if (self::targetCount([$targets[0]]) > 0) { $this->log[] = "$label: the new system already has this data, skipped (tick \"delete first\" to replace it)."; continue; }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            try {
                $this->{'import' . str_replace('_', '', ucwords($k, '_'))}();
            } finally {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            }
        }
        return $this->log;
    }

    /** Copies rows into $table, keeping matching columns. $fix may change a row, or return null to skip it. */
    private function copy(string $table, array $rows, ?callable $fix = null, string $label = ''): int
    {
        $target = $this->cols($table, true);
        $n = 0;
        $skip = 0;
        $insCache = [];
        DB::pdo()->beginTransaction();
        try {
            foreach ($rows as $r) {
                $r = array_change_key_case($r, CASE_LOWER);
                if ($fix) {
                    $r = $fix($r);
                    if ($r === null) { $skip++; continue; }
                }
                unset($r['created_by'], $r['updated_by']); // old user ids mean nothing here
                $r = array_intersect_key($r, array_flip($target));
                foreach ($r as $c => $v) {
                    if (is_string($v) && (str_starts_with($v, '0000-00-00'))) $r[$c] = null;
                }
                $keys = array_keys($r);
                $sig = implode(',', $keys);
                $insCache[$sig] ??= DB::pdo()->prepare("INSERT IGNORE INTO `$table` (`" . implode('`,`', $keys) . '`) VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')');
                $insCache[$sig]->execute(array_values($r));
                $insCache[$sig]->rowCount() ? $n++ : $skip++;
            }
            DB::pdo()->commit();
        } catch (Throwable $e) {
            DB::pdo()->rollBack();
            throw $e;
        }
        $this->log[] = ($label ?: ucfirst(str_replace('_', ' ', $table))) . ": $n imported" . ($skip ? ", $skip skipped (duplicate or missing link)" : '') . '.';
        return $n;
    }

    private function all(string $table): array
    {
        return $this->rows('SELECT * FROM ' . $this->t($table));
    }

    /** "2025 - JANUARY", "JANUARY 2025", "2025-01" or "2025-01-15" => "2025-01". */
    public static function month(?string $v): ?string
    {
        $v = trim((string)$v);
        if (preg_match('/^(\d{4})-(\d{1,2})(\D|$)/', $v, $m)) return $m[1] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT);
        if (preg_match('/^(\d{4})\s*-?\s*([A-Za-z]+)$/', $v, $m)) { $y = $m[1]; $n = $m[2]; }
        elseif (preg_match('/^([A-Za-z]+)\s*-?\s*(\d{4})$/', $v, $m)) { $y = $m[2]; $n = $m[1]; }
        else return null;
        $t = strtotime("1 $n $y");
        return $t ? date('Y-m', $t) : null;
    }

    private function importCategories(): void
    {
        $this->copy('categories', $this->all('categories'), fn($r) => $r + ['created_at' => now()]);
    }

    private function importPlans(): void
    {
        $this->copy('plans', $this->all('plans'));
    }

    private function importEmployees(): void
    {
        $this->copy('employees', $this->all('employees'), function ($r) {
            $t = strtolower((string)($r['employee_type'] ?? ''));
            $r['employee_type'] = str_contains($t, 'driv') ? 'Driver' : (str_contains($t, 'rep') || str_contains($t, 'sales') ? 'Sales Representative' : ($r['employee_type'] ?: 'Sales Representative'));
            $r['is_active'] ??= 1;
            return $r;
        });
    }

    private function importRoutes(): void
    {
        $this->copy('routes', $this->all('routes'));
    }

    private function importCustomers(): void
    {
        $this->copy('customers', $this->all('customers'), function ($r) {
            $r['is_active'] ??= 1;
            return $r;
        });
    }

    private function importSuppliers(): void
    {
        $this->copy('suppliers', $this->all('suppliers'), function ($r) {
            $r['is_active'] ??= 1;
            return $r;
        });
    }

    private function importItems(): void
    {
        $map = $this->has('categories') ? $this->categoryMap() : [];
        $newCats = array_flip(array_map('intval', DB::col('SELECT id FROM categories')));
        $fallback = null;
        $this->copy('items', $this->all('items'), function ($r) use ($map, $newCats, &$fallback) {
            $cat = $map[(string)$r['category_id']] ?? null;
            if ($cat === null || !isset($newCats[$cat])) {
                $fallback ??= (int)(DB::val("SELECT id FROM categories WHERE code='IMPORTED'") ?: DB::insert('categories', ['code' => 'IMPORTED', 'name' => 'Imported (no category)', 'created_at' => now()]));
                $cat = $fallback;
            }
            $r['category_id'] = $cat;
            if ((float)($r['cost_price'] ?? 0) <= 0) $r['cost_price'] = (float)($r['purchase_price'] ?? 0);
            $w = strtolower(trim((string)($r['warranty'] ?? '')));
            $r['warranty'] = in_array($w, ['yes', 'y', '1'], true) ? 'Yes' : 'No';
            $r['is_active'] ??= 1;
            $r['opening_stock_updated'] = 0;
            return $r;
        });
    }

    private function importSamples(): void
    {
        $prices = array_column(DB::all('SELECT id, assortment_price FROM items'), 'assortment_price', 'id');
        $this->copy('samples', $this->all('samples'), function ($r) {
            $r['is_active'] ??= 1;
            if (empty($r['sample_code'])) $r['sample_code'] = 'OLD' . $r['id'];
            return $r;
        });
        if ($this->has('sample_items')) {
            $this->copy('sample_items', $this->all('sample_items'), function ($r) use ($prices) {
                if (!isset($prices[$r['item_id']])) return null;
                $r['qty'] = max(1, (int)$r['qty']);
                $r['price'] = (float)($r['price'] ?? 0) ?: (float)$prices[$r['item_id']];
                return $r;
            });
        }
    }

    private function importCustomerSamples(): void
    {
        $custRoute = array_column(DB::all('SELECT id, route_id FROM customers'), 'route_id', 'id');
        $totals = array_column(DB::all('SELECT id, total FROM samples'), 'total', 'id');
        $rows = $this->all('customer_samples');
        $byCode = [];
        foreach ($rows as $r) $byCode[(string)$r['customer_sample_code']] = (int)$r['id'];
        $this->copy('customer_samples', $rows, function ($r) use ($custRoute, $totals, $byCode) {
            $route = (int)($custRoute[$r['customer_id']] ?? 0);
            if (!$route || !isset($totals[$r['sample_id']])) return null;
            $status = trim((string)($r['status'] ?? ''));
            $r['route_id'] = $route;
            $r['status'] = $status === '' ? 'Assigned' : $status;
            $r['status2'] = ($r['status2'] ?? '') === '' ? null : mb_substr((string)$r['status2'], 0, 60);
            $r['sor'] = (int)($r['sor'] ?? 0) === 2 ? 2 : 0;
            $r['assigned_date'] = !empty($r['assigned_date']) && !str_starts_with((string)$r['assigned_date'], '0000') ? substr((string)$r['assigned_date'], 0, 10)
                : substr((string)($r['last_update'] ?: ($r['created_at'] ?? '') ?: today()), 0, 10);
            if (str_ends_with((string)$r['customer_sample_code'], '-SO&H')) $r['parent_id'] = $byCode[substr((string)$r['customer_sample_code'], 0, -5)] ?? null;
            $r['total'] = (float)($r['total'] ?? 0) ?: (float)$totals[$r['sample_id']];
            $r['is_removed'] = 0;
            $r['created_at'] ??= $r['assigned_date'] . ' 00:00:00';
            $r['updated_at'] = now();
            return $r;
        }, 'Samples with customers');
        // what each customer holds: the sample's items (no batch: they left stock in the old system)
        DB::run("INSERT INTO customer_sample_items (customer_sample_id, item_id, batch_id, qty, price)
            SELECT cs.id, si.item_id, NULL, si.qty, si.price FROM customer_samples cs JOIN sample_items si ON si.sample_id=cs.sample_id WHERE cs.sor<>2");
        if ($this->has('status_history')) {
            $prev = [];
            $ids = array_flip(array_map('intval', DB::col('SELECT id FROM customer_samples')));
            $rows = $this->rows('SELECT * FROM ' . $this->t('status_history') . ' ORDER BY sample_id, updated_at, id');
            $this->copy('status_history', $rows, function ($r) use (&$prev, $ids) {
                $sid = (int)$r['sample_id'];
                if (!isset($ids[$sid])) return null;
                $by = trim((string)($r['updated_by'] ?? ''));
                $out = ['sample_id' => $sid, 'status' => (string)$r['status'] ?: 'Assigned', 'status2' => ($r['status2'] ?? '') === '' ? null : mb_substr((string)$r['status2'], 0, 60),
                    'previous_status' => $prev[$sid][0] ?? 'Assigned', 'previous_status2' => $prev[$sid][1] ?? null,
                    'remarks' => 'Old system' . ($by !== '' ? ' · by ' . mb_substr($by, 0, 40) : ''), 'status_date' => substr((string)$r['updated_at'], 0, 10),
                    'updated_by' => null, 'updated_at' => $r['updated_at'] ?: now()];
                $prev[$sid] = [$out['status'], $out['status2']];
                return $out;
            }, 'Status history');
        }
    }

    private function importSalesOrders(): void
    {
        $sheets = [];
        if ($this->has('order_sheets')) {
            foreach ($this->rows('SELECT route_id, order_month FROM ' . $this->t('order_sheets')) as $s) $sheets[$s['route_id'] . '|' . self::month($s['order_month'])] = true;
        }
        $this->copy('sales_orders', $this->all('sales_orders'), function ($r) use ($sheets) {
            $m = self::month($r['order_month'] ?? null);
            if (!$m) return null;
            $r['order_month'] = $m;
            $r['order_no'] = $r['order_no'] ?: 'OLD-SO' . $r['id'];
            $r['customer_id'] = (int)($r['customer_id'] ?? 0) ?: null;
            $r['status'] = isset($sheets[$r['route_id'] . '|' . $m]) ? 'linked' : 'open';
            $r['created_by'] = null;
            return $r;
        });
        if ($this->has('sales_order_items')) {
            $this->copy('sales_order_items', $this->all('sales_order_items'), function ($r) {
                $r['qty_multiplier'] = max(1, (int)($r['qty_multiplier'] ?? 1));
                $r['sample_id'] = (int)($r['sample_id'] ?? 0) ?: null;
                return $r;
            });
        }
    }

    private function importOrderSheets(): void
    {
        $this->copy('order_sheets', $this->all('order_sheets'), function ($r) {
            $m = self::month($r['order_month'] ?? null);
            if (!$m) return null;
            $r['order_month'] = $m;
            $r['remarks'] = trim('Imported from old system (' . ($r['status'] ?? '') . ')');
            $r['status'] = 'completed';
            $r['created_by'] = null;
            return $r;
        }, 'Order sheets');
        if ($this->has('order_sheet_items')) {
            $this->copy('order_sheet_items', $this->all('order_sheet_items'), function ($r) {
                $r['loading_qty'] = (int)($r['loading_qty'] ?? 0) ?: (int)($r['order_qty'] ?? 0) + (int)($r['sample_qty'] ?? 0);
                return $r;
            });
        }
    }

    private function importStock(): void
    {
        [$wh, $rt] = $this->stockBalances();
        $items = [];
        foreach (DB::all('SELECT id, item_code, purchase_price, assortment_price, ready_cash_price FROM items') as $i) $items[(int)$i['id']] = $i;
        $places = [];
        foreach ($wh as $w) $places[$w['item_id']][] = ['route' => 0, 'cond' => $w['cond'], 'q' => $w['q']];
        foreach ($rt as $r) $places[$r['item_id']][] = ['route' => $r['route_id'], 'cond' => 'good', 'q' => $r['q']];
        $routes = array_flip(array_map('intval', DB::col('SELECT id FROM routes')));
        $done = 0; $qty = 0; $missing = 0; $noRoute = 0;
        foreach ($places as $itemId => $parts) {
            $item = $items[$itemId] ?? null;
            if (!$item) { $missing++; continue; }
            foreach ($parts as $p) if ($p['route'] !== 0 && !isset($routes[$p['route']])) $noRoute += $p['q'];
            $parts = array_values(array_filter($parts, fn($p) => $p['route'] === 0 || isset($routes[$p['route']])));
            if (!$parts) continue;
            DB::tx(function () use ($item, $parts, &$qty) {
                $total = array_sum(array_column($parts, 'q'));
                $batch = StockService::createBatch((int)$item['id'], ['qty' => $total, 'source' => 'opening', 'received_date' => today(), 'purchase_price' => $item['purchase_price'], 'landed_cost' => $item['purchase_price'],
                    'assortment_price' => $item['assortment_price'], 'ready_cash_price' => $item['ready_cash_price'], 'remarks' => 'Opening stock from old system'], 'opening', 'migration', null, 'OLD-SYSTEM');
                foreach ($parts as $p) {
                    if ($p['route'] !== 0 || $p['cond'] !== 'good') {
                        StockService::takeFrom($batch, (int)$item['id'], 0, 'good', $p['q'], 'opening', 'migration', null, 'OLD-SYSTEM');
                        StockService::addTo($batch, (int)$item['id'], $p['route'], $p['cond'], $p['q'], 'opening', 'migration', null, 'OLD-SYSTEM');
                    }
                }
                $qty += $total;
                DB::run('UPDATE items SET opening_stock_updated=1 WHERE id=?', [$item['id']]);
            });
            $done++;
        }
        $this->log[] = "Stock: $done item(s), $qty piece(s) placed as opening stock (warehouse and routes)." . ($missing ? " $missing old item(s) with stock were not found and were skipped." : '')
            . ($noRoute ? " $noRoute piece(s) on routes that are not in the new system were skipped (import the routes first)." : '');
    }
}
