<?php
declare(strict_types=1);

/**
 * Brings the data of the OLD Yelo system into this one.
 *
 * Source: either a live connection to the old database, or a phpMyAdmin .sql export that is first
 * loaded into staging tables (zz_old_*) inside this database.
 *
 * Everything runs in small steps (a few seconds each, called one after another by the page), so a big
 * import never hits the web server's time limit (504 Gateway Time-out). Each step commits its work, so a
 * step that fails can simply be run again.
 *
 * Ids are kept, so links between the data stay the same (item → category, customer → route,
 * customer sample → sample → plan, order → customer). Every row an import adds is written down in
 * old_import_rows, so the import can be undone. The database backup made first can also be put back.
 *
 * Old system specifics handled here:
 *  - items.category_id holds the category CODE (not its id);
 *  - items.ref_name is Sinhala typed with the FM-Gangani font: changed to Unicode Sinhala;
 *  - text saved as UTF-8 into latin1 tables ("Â¾" instead of "¾") is repaired;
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
    /** Seconds of work per step (web servers usually stop waiting after 30-60 seconds). */
    public const BUDGET = 10.0;
    private const CHUNK = 300;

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

    /** Data that "delete the data in the new system first" removes, and that a restore puts back (users, roles, settings and branches stay). */
    public const WIPE = ['status_history', 'customer_sample_items', 'customer_samples', 'sample_items', 'samples', 'sales_order_items', 'sales_orders',
        'order_sheet_item_batches', 'order_sheet_items', 'order_sheets', 'stock_adjustment_items', 'stock_adjustments', 'supplier_return_items', 'supplier_returns',
        'supplier_payment_allocations', 'supplier_payments', 'supplier_ledger', 'grn_items', 'grns', 'purchase_order_items', 'purchase_orders',
        'item_price_logs', 'price_update_history', 'item_movements', 'batch_locations', 'item_batches', 'items', 'categories', 'customers', 'routes',
        'employees', 'plans', 'suppliers'];

    /** Labels of the tables in the log. */
    private const LABELS = ['customer_samples' => 'Samples with customers', 'status_history' => 'Status history', 'order_sheets' => 'Order sheets',
        'sample_items' => 'Sample items', 'sales_order_items' => 'Sales order items', 'order_sheet_items' => 'Order sheet items', 'sales_orders' => 'Sales orders'];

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

    /** Folder for export files (an export too big to upload can be put here with the hPanel File Manager). */
    public static function importDir(): string
    {
        $d = STORAGE_PATH . '/import';
        if (!is_dir($d)) {
            mkdir($d, 0775, true);
        }
        return $d;
    }

    /** Export files waiting in storage/import. */
    public static function serverFiles(): array
    {
        $out = [];
        foreach (glob(self::importDir() . '/*.{sql,gz}', GLOB_BRACE) ?: [] as $f) {
            if (!str_starts_with(basename($f), 'tmp_')) $out[] = ['name' => basename($f), 'size' => filesize($f)];
        }
        return $out;
    }

    /** Gets an export file ready to load in steps. $path: an uploaded file, or a file in storage/import. Returns the job. */
    public static function stageJob(string $path, string $name, bool $uploaded): array
    {
        $dir = self::importDir();
        $gz = str_ends_with(strtolower($name), '.gz');
        $own = true;
        $dest = $dir . '/tmp_' . bin2hex(random_bytes(6)) . '.sql';
        if ($gz) {
            $in = @gzopen($path, 'rb');
            $out = fopen($dest, 'wb');
            if (!$in || !$out) throw new UserError('Could not open the .gz file.');
            while (!gzeof($in)) fwrite($out, (string)gzread($in, 1 << 20));
            gzclose($in);
            fclose($out);
            if ($uploaded) @unlink($path);
        } elseif ($uploaded) {
            if (!move_uploaded_file($path, $dest) && !rename($path, $dest)) throw new UserError('Could not save the uploaded file.');
        } else {
            $dest = $path;
            $own = false;
        }
        $head = (string)file_get_contents($dest, false, null, 0, 1 << 20);
        if (!preg_match('/(CREATE TABLE|INSERT INTO)/i', $head)) {
            if ($own) @unlink($dest);
            throw new UserError('This file does not look like a database export (.sql).');
        }
        self::dropStage();
        return ['kind' => 'stage', 'file' => $dest, 'own' => $own, 'name' => $name, 'offset' => 0, 'size' => max(1, filesize($dest)), 'tables' => [], 'log' => []];
    }

    /** Loads part of the export into zz_old_* tables. Returns true when the whole file is loaded. */
    public static function stageStep(array &$job, float $until): bool
    {
        $want = array_flip(self::SOURCE_TABLES);
        $pdo = DB::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $r = new SqlReader($job['file'], (int)$job['offset']);
        try {
            while (($st = $r->next()) !== null) {
                if (preg_match('/^(CREATE TABLE(?: IF NOT EXISTS)?|INSERT(?: IGNORE)? INTO)\s+`?([A-Za-z0-9_]+)`?/i', $st, $m) && isset($want[strtolower($m[2])])) {
                    $t = strtolower($m[2]);
                    $st = preg_replace('/^(' . preg_quote($m[1], '/') . ')\s+`?' . preg_quote($m[2], '/') . '`?/i', '$1 `' . self::STAGE . $t . '`', $st, 1);
                    if (stripos($m[1], 'CREATE') === 0) {
                        // keep columns only: no foreign keys (their names would clash)
                        $st = preg_replace('/,\s*(CONSTRAINT|FOREIGN KEY)[^\n]*/i', '', $st);
                        $st = preg_replace('/,\s*\)\s*(ENGINE|\)|$)/i', ') $1', $st);
                        $pdo->exec('DROP TABLE IF EXISTS `' . self::STAGE . $t . '`');
                        $job['tables'][$t] = true;
                    }
                    $pdo->exec($st);
                }
                $job['offset'] = $r->pos();
                if (microtime(true) > $until) return false;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        $job['offset'] = $job['size'];
        if (!$job['tables']) {
            throw new UserError('No tables of the old system were found in this file.');
        }
        self::indexStage();
        return true;
    }

    /** Adds the indexes the import needs to the zz_old_* tables (once). Without them big tables are very slow. */
    public static function indexStage(): void
    {
        $want = ['id', 'sample_id', 'order_sheet_id', 'item_id', 'customer_id', 'customer_sample_code', 'category_id'];
        foreach (DB::col("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'zz\\_old\\_%'") as $t) {
            $cols = DB::col('SELECT LOWER(COLUMN_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$t]);
            $have = DB::col('SELECT LOWER(COLUMN_NAME) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND SEQ_IN_INDEX=1', [$t]);
            $add = [];
            foreach (array_diff(array_intersect($want, $cols), $have) as $c) {
                $add[] = 'ADD INDEX `ix_' . $c . '` (`' . $c . '`' . ($c === 'customer_sample_code' ? '(40)' : '') . ')';
            }
            if ($add) DB::pdo()->exec('ALTER TABLE `' . str_replace('`', '', $t) . '` ' . implode(', ', $add));
        }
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
            $st = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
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
            $map = $this->categoryMap();
            $bad = 0;
            foreach ($this->rows('SELECT category_id, COUNT(*) n FROM ' . $this->t('items') . ' GROUP BY category_id') as $r) {
                if (!isset($map[self::fixText((string)$r['category_id'])])) $bad += (int)$r['n'];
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

    /** old category value (code, or id) => category id */
    private function categoryMap(): array
    {
        $map = [];
        foreach ($this->rows('SELECT id, code FROM ' . $this->t('categories')) as $c) {
            $map[(string)$c['id']] ??= (int)$c['id'];
            if ((string)$c['code'] !== '') $map[self::fixText((string)$c['code'])] = (int)$c['id']; // code wins: the old system stored the code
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
            // sheets still on the road first (few), then one pass over the log: no join, fast even without indexes
            $sheets = array_map('intval', array_column($this->rows('SELECT id FROM ' . $this->t('order_sheets') . " WHERE status IN ('processed','stock_out_processed')"), 'id'));
            $sql = $sheets ? 'SELECT route_id, item_id, SUM(CASE WHEN stock_type=1 THEN quantity WHEN stock_type=2 THEN -quantity ELSE 0 END) q
                FROM ' . $this->t('order_sheet_stock_log') . ' WHERE condition_status=1 AND route_id>0 AND order_sheet_id IN (' . implode(',', $sheets) . ') GROUP BY route_id, item_id' : '';
            foreach ($sql ? $this->rows($sql) : [] as $r) {
                $q = (int)round((float)$r['q']);
                if ($q > 0) $rt[] = ['route_id' => (int)$r['route_id'], 'item_id' => (int)$r['item_id'], 'q' => $q];
                elseif ($q < 0) $neg++;
            }
        }
        return [$wh, $rt, $neg];
    }

    // Text ---------------------------------------------------------------------

    /** Repairs UTF-8 text that the old system saved into latin1 tables ("Â¾" → "¾", "à·ƒ" → "ස"). */
    public static function fixText(string $v): string
    {
        if ($v === '' || !preg_match('/[\x{80}-\x{FF}\x{152}\x{153}\x{160}\x{161}\x{178}\x{17D}\x{17E}\x{192}\x{2C6}\x{2DC}\x{2013}-\x{2022}\x{2026}\x{2030}\x{2039}\x{203A}\x{20AC}\x{2122}]/u', $v)) {
            return $v;
        }
        $raw = @mb_convert_encoding($v, 'Windows-1252', 'UTF-8');
        if ($raw === $v || !preg_match('/[\x80-\xFF]/', $raw) || !mb_check_encoding($raw, 'UTF-8') || mb_convert_encoding($raw, 'UTF-8', 'Windows-1252') !== $v) {
            return $v;
        }
        return $raw;
    }

    // Import job ---------------------------------------------------------------

    /** Creates a run and the list of steps for the ticked parts. */
    public static function newJob(array $parts, bool $wipe, string $source): array
    {
        $runId = DB::insert('old_import_runs', ['source' => mb_substr($source, 0, 190), 'parts' => implode(',', $parts), 'wiped' => $wipe ? 1 : 0,
            'status' => 'running', 'started_by' => Auth::id(), 'started_at' => now()]);
        $tasks = [['do' => 'backup', 'part' => null]];
        if ($wipe) $tasks[] = ['do' => 'wipe', 'part' => null];
        $sub = ['samples' => ['samples', 'sample_items'], 'customer_samples' => ['customer_samples', 'status_history'],
            'sales_orders' => ['sales_orders', 'sales_order_items'], 'order_sheets' => ['order_sheets', 'order_sheet_items']];
        foreach (array_keys(self::PARTS) as $k) {
            if (!in_array($k, $parts, true)) continue;
            if ($k === 'stock') { $tasks[] = ['do' => 'stock', 'part' => $k, 'table' => 'stock', 'first' => true]; continue; }
            foreach ($sub[$k] ?? [$k] as $i => $table) $tasks[] = ['do' => 'copy', 'part' => $k, 'table' => $table, 'first' => $i === 0];
        }
        return ['kind' => 'import', 'run_id' => $runId, 'tasks' => $tasks, 't' => 0, 'offset' => 0, 'n' => 0, 'skip' => 0, 'extra' => 0, 'noroute' => 0,
            'skipParts' => [], 'log' => [], 'backup' => null];
    }

    /** Does import work until $until. Returns true when every step is done. */
    public function importStep(array &$job, float $until): bool
    {
        @set_time_limit(120);
        while ($job['t'] < count($job['tasks'])) {
            $task = $job['tasks'][$job['t']];
            $part = $task['part'];
            if ($part && in_array($part, $job['skipParts'], true)) { $this->nextTask($job); continue; }
            if ($part && !empty($task['first']) && $job['offset'] === 0 && $job['n'] === 0) {
                [$label, $srcTable, $targets] = self::PARTS[$part];
                if (!$this->has($srcTable)) { $job['log'][] = "$label: not found in the old data, skipped."; $job['skipParts'][] = $part; continue; }
                if (self::targetCount([$targets[0]]) > 0) { $job['log'][] = "$label: the new system already has this data, skipped (tick \"delete first\" to replace it)."; $job['skipParts'][] = $part; continue; }
            }
            if ($task['do'] === 'backup') {
                $job['backup'] = Updater::databaseBackup('db_before_old_import_' . date('Ymd_His') . '.sql');
                DB::run('UPDATE old_import_runs SET backup_file=? WHERE id=?', [$job['backup'], $job['run_id']]);
                $job['log'][] = 'Database backup made: ' . $job['backup'] . '.';
                $this->nextTask($job);
            } elseif ($task['do'] === 'wipe') {
                $pdo = DB::pdo();
                $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
                try {
                    foreach (self::WIPE as $t) $pdo->exec("DELETE FROM `$t`");
                    foreach (self::WIPE as $t) $pdo->exec("ALTER TABLE `$t` AUTO_INCREMENT=1");
                } finally {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
                }
                // earlier imports are gone with it: they can no longer be undone (their ids now belong to this import)
                DB::run('DELETE r FROM old_import_rows r JOIN old_import_runs u ON u.id=r.run_id WHERE u.id<?', [$job['run_id']]);
                DB::run("UPDATE old_import_runs SET status='replaced', reversed_at=? WHERE id<? AND status IN ('done','stopped','running')", [now(), $job['run_id']]);
                $job['log'][] = 'Deleted the data that was in the new system (users, roles, settings and branches were kept).';
                $this->nextTask($job);
            } elseif ($task['do'] === 'copy') {
                if (!$this->has($task['table'])) { $this->nextTask($job); continue; }
                if (!$this->copyChunk($task['table'], $job)) {
                    $label = self::LABELS[$task['table']] ?? ucfirst(str_replace('_', ' ', $task['table']));
                    $job['log'][] = "$label: {$job['n']} imported" . ($job['skip'] ? ", {$job['skip']} skipped (duplicate or missing link)" : '')
                        . ($task['table'] === 'customer_samples' ? " ({$job['extra']} item line(s) held by customers)" : '') . '.';
                    $this->nextTask($job);
                }
            } elseif ($task['do'] === 'stock') {
                if (!$this->stockChunk($job, $until)) {
                    $job['log'][] = "Stock: {$job['n']} item(s), {$job['extra']} piece(s) placed as opening stock (warehouse and routes)."
                        . ($job['skip'] ? " {$job['skip']} old item(s) with stock were not found and were skipped." : '')
                        . ($job['noroute'] ? " {$job['noroute']} piece(s) on routes that are not in the new system were skipped (import the routes first)." : '');
                    $this->nextTask($job);
                }
            }
            if (microtime(true) > $until) break;
        }
        return $job['t'] >= count($job['tasks']);
    }

    /** Progress for the page: [percent, text]. */
    public static function progress(array $job): array
    {
        if ($job['kind'] !== 'import') {
            $pct = (int)floor(100 * $job['offset'] / max(1, $job['size']));
            return [$pct, ($job['kind'] === 'stage' ? 'Reading ' : 'Restoring from ') . $job['name'] . ': ' . number_format($job['offset'] / 1048576, 1) . ' of ' . number_format($job['size'] / 1048576, 1) . ' MB'];
        }
        $n = count($job['tasks']);
        $t = min($job['t'], $n - 1);
        $task = $job['tasks'][$t];
        $what = match ($task['do']) {
            'backup' => 'Making a database backup',
            'wipe' => 'Deleting the data in the new system',
            'stock' => 'Stock: ' . $job['n'] . ' item(s) placed',
            default => (self::LABELS[$task['table']] ?? ucfirst(str_replace('_', ' ', $task['table']))) . ': ' . number_format($job['offset']) . ' row(s) read',
        };
        return [(int)floor(100 * $job['t'] / $n), 'Step ' . ($t + 1) . ' of ' . $n . ' · ' . $what];
    }

    private function nextTask(array &$job): void
    {
        unset($job['places']);
        $job['t']++;
        $job['offset'] = $job['n'] = $job['skip'] = $job['extra'] = $job['noroute'] = 0;
    }

    private function order(string $table): string
    {
        $c = $this->cols($table);
        if ($table === 'status_history' && in_array('sample_id', $c, true)) return 'sample_id, ' . (in_array('updated_at', $c, true) ? 'updated_at, ' : '') . (in_array('id', $c, true) ? 'id' : 'sample_id');
        return in_array('id', $c, true) ? 'id' : '`' . $c[0] . '`';
    }

    /** Copies the next chunk of one table. Returns true when there may be more rows. */
    private function copyChunk(string $table, array &$job): bool
    {
        $rows = $this->rows('SELECT * FROM ' . $this->t($table) . ' ORDER BY ' . $this->order($table) . ' LIMIT ' . self::CHUNK . ' OFFSET ' . (int)$job['offset']);
        foreach ($rows as &$r) {
            $r = array_change_key_case($r, CASE_LOWER);
            foreach ($r as $c => $v) if (is_string($v)) $r[$c] = self::fixText($v);
        }
        unset($r);
        $fix = $this->fixer($table, $rows, (int)$job['run_id']);
        $target = $this->cols($table, true);
        $runId = (int)$job['run_id'];
        $ids = [];
        $n = $skip = 0;
        $pdo = DB::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $pdo->beginTransaction();
        try {
            $ins = [];
            foreach ($rows as $r) {
                $r = $fix ? $fix($r) : $r;
                if ($r === null) { $skip++; continue; }
                unset($r['created_by'], $r['updated_by']); // old user ids mean nothing here
                $r = array_intersect_key($r, array_flip($target));
                foreach ($r as $c => $v) {
                    if (is_string($v) && str_starts_with($v, '0000-00-00')) $r[$c] = null;
                }
                $keys = array_keys($r);
                $sig = implode(',', $keys);
                $ins[$sig] ??= $pdo->prepare("INSERT IGNORE INTO `$table` (`" . implode('`,`', $keys) . '`) VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')');
                $ins[$sig]->execute(array_values($r));
                if ($ins[$sig]->rowCount()) {
                    $n++;
                    $ids[] = (int)($r['id'] ?? $pdo->lastInsertId());
                } else {
                    $skip++;
                }
            }
            self::record($runId, $table, $ids);
            if ($table === 'customer_samples' && $ids) {
                // what each customer holds: the sample's items (no batch: they left stock in the old system)
                $in = implode(',', $ids);
                DB::run("INSERT INTO customer_sample_items (customer_sample_id, item_id, batch_id, qty, price)
                    SELECT cs.id, si.item_id, NULL, si.qty, si.price FROM customer_samples cs JOIN sample_items si ON si.sample_id=cs.sample_id WHERE cs.id IN ($in) AND cs.sor<>2");
                $job['extra'] += (int)DB::val("SELECT COUNT(*) FROM customer_sample_items WHERE customer_sample_id IN ($in)");
                DB::run("INSERT INTO old_import_rows (run_id, table_name, row_id) SELECT ?, 'customer_sample_items', id FROM customer_sample_items WHERE customer_sample_id IN ($in)", [$runId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        $job['offset'] += count($rows);
        $job['n'] += $n;
        $job['skip'] += $skip;
        return count($rows) === self::CHUNK;
    }

    private static function record(int $runId, string $table, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $part) {
            DB::run('INSERT INTO old_import_rows (run_id, table_name, row_id) VALUES ' . implode(',', array_fill(0, count($part), '(?,?,?)')),
                array_merge(...array_map(fn($id) => [$runId, $table, $id], $part)));
        }
    }

    /** id => value for the ids in $vals, from a query with one IN (%s) list. */
    private static function lookup(string $sql, array $vals): array
    {
        $vals = array_values(array_unique(array_filter(array_map('intval', $vals))));
        if (!$vals) return [];
        $st = DB::pdo()->prepare(sprintf($sql, implode(',', array_fill(0, count($vals), '?'))));
        $st->execute($vals);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** The row changes for one table (may look up what the chunk needs). Returns null for a straight copy. */
    private function fixer(string $table, array $rows, int $runId): ?callable
    {
        switch ($table) {
            case 'categories':
                return fn($r) => $r + ['created_at' => now()];
            case 'employees':
                return function ($r) {
                    $t = strtolower((string)($r['employee_type'] ?? ''));
                    $r['employee_type'] = str_contains($t, 'driv') ? 'Driver' : (str_contains($t, 'rep') || str_contains($t, 'sales') ? 'Sales Representative' : ($r['employee_type'] ?: 'Sales Representative'));
                    $r['is_active'] ??= 1;
                    return $r;
                };
            case 'customers':
            case 'suppliers':
                return function ($r) { $r['is_active'] ??= 1; return $r; };
            case 'items':
                $map = $this->has('categories') ? $this->categoryMap() : [];
                $newCats = array_flip(array_map('intval', DB::col('SELECT id FROM categories')));
                return function ($r) use ($map, $newCats, $runId) {
                    $cat = $map[(string)$r['category_id']] ?? null;
                    if ($cat === null || !isset($newCats[$cat])) {
                        $cat = (int)DB::val("SELECT id FROM categories WHERE code='IMPORTED'");
                        if (!$cat) {
                            $cat = DB::insert('categories', ['code' => 'IMPORTED', 'name' => 'Imported (no category)', 'created_at' => now()]);
                            self::record($runId, 'categories', [$cat]);
                        }
                    }
                    $r['category_id'] = $cat;
                    $r['ref_name'] = FmSinhala::toUnicode($r['ref_name'] ?? null);
                    if ((float)($r['cost_price'] ?? 0) <= 0) $r['cost_price'] = (float)($r['purchase_price'] ?? 0);
                    $w = strtolower(trim((string)($r['warranty'] ?? '')));
                    $r['warranty'] = in_array($w, ['yes', 'y', '1'], true) ? 'Yes' : 'No';
                    $r['is_active'] ??= 1;
                    $r['opening_stock_updated'] = 0;
                    return $r;
                };
            case 'samples':
                return function ($r) {
                    $r['is_active'] ??= 1;
                    if (empty($r['sample_code'])) $r['sample_code'] = 'OLD' . $r['id'];
                    return $r;
                };
            case 'sample_items':
                $prices = self::lookup('SELECT id, assortment_price FROM items WHERE id IN (%s)', array_column($rows, 'item_id'));
                return function ($r) use ($prices) {
                    if (!isset($prices[$r['item_id']])) return null;
                    $r['qty'] = max(1, (int)$r['qty']);
                    $r['price'] = (float)($r['price'] ?? 0) ?: (float)$prices[$r['item_id']];
                    return $r;
                };
            case 'customer_samples':
                $custRoute = self::lookup('SELECT id, route_id FROM customers WHERE id IN (%s)', array_column($rows, 'customer_id'));
                $totals = self::lookup('SELECT id, total FROM samples WHERE id IN (%s)', array_column($rows, 'sample_id'));
                return function ($r) use ($custRoute, $totals) {
                    $route = (int)($custRoute[$r['customer_id']] ?? 0);
                    if (!$route || !isset($totals[$r['sample_id']])) return null;
                    $status = trim((string)($r['status'] ?? ''));
                    $r['route_id'] = $route;
                    $r['status'] = $status === '' ? 'Assigned' : $status;
                    $r['status2'] = ($r['status2'] ?? '') === '' ? null : mb_substr((string)$r['status2'], 0, 60);
                    $r['sor'] = (int)($r['sor'] ?? 0) === 2 ? 2 : 0;
                    $r['assigned_date'] = !empty($r['assigned_date']) && !str_starts_with((string)$r['assigned_date'], '0000') ? substr((string)$r['assigned_date'], 0, 10)
                        : substr((string)(($r['last_update'] ?? '') ?: ($r['created_at'] ?? '') ?: today()), 0, 10);
                    if (str_ends_with((string)$r['customer_sample_code'], '-SO&H')) {
                        $r['parent_id'] = DB::val('SELECT id FROM customer_samples WHERE customer_sample_code=?', [substr((string)$r['customer_sample_code'], 0, -5)]) ?: null;
                    }
                    $r['total'] = (float)($r['total'] ?? 0) ?: (float)$totals[$r['sample_id']];
                    $r['is_removed'] = 0;
                    $r['created_at'] ??= $r['assigned_date'] . ' 00:00:00';
                    $r['updated_at'] = now();
                    return $r;
                };
            case 'status_history':
                $sids = array_column($rows, 'sample_id');
                $have = self::lookup('SELECT id, 1 FROM customer_samples WHERE id IN (%s)', $sids);
                $prev = [];
                foreach (self::lookup('SELECT h.sample_id, CONCAT(h.status, CHAR(9), COALESCE(h.status2, \'\')) FROM status_history h
                    JOIN (SELECT sample_id, MAX(id) mid FROM status_history WHERE sample_id IN (%s) GROUP BY sample_id) m ON m.mid=h.id', $sids) as $sid => $v) {
                    [$a, $b] = explode("\t", (string)$v) + [1 => ''];
                    $prev[$sid] = [$a, $b === '' ? null : $b];
                }
                return function ($r) use (&$prev, $have) {
                    $sid = (int)$r['sample_id'];
                    if (!isset($have[$sid])) return null;
                    $by = trim((string)($r['updated_by'] ?? ''));
                    $out = ['sample_id' => $sid, 'status' => (string)$r['status'] ?: 'Assigned', 'status2' => ($r['status2'] ?? '') === '' ? null : mb_substr((string)$r['status2'], 0, 60),
                        'previous_status' => $prev[$sid][0] ?? 'Assigned', 'previous_status2' => $prev[$sid][1] ?? null,
                        'remarks' => 'Old system' . ($by !== '' ? ' · by ' . mb_substr($by, 0, 40) : ''), 'status_date' => substr((string)($r['updated_at'] ?? ''), 0, 10) ?: null,
                        'updated_at' => ($r['updated_at'] ?? '') ?: now()];
                    $prev[$sid] = [$out['status'], $out['status2']];
                    return $out;
                };
            case 'sales_orders':
                $sheets = [];
                if ($this->has('order_sheets')) {
                    foreach ($this->rows('SELECT route_id, order_month FROM ' . $this->t('order_sheets')) as $s) $sheets[$s['route_id'] . '|' . self::month(self::fixText((string)$s['order_month']))] = true;
                }
                return function ($r) use ($sheets) {
                    $m = self::month($r['order_month'] ?? null);
                    if (!$m) return null;
                    $r['order_month'] = $m;
                    $r['order_no'] = ($r['order_no'] ?? '') ?: 'OLD-SO' . $r['id'];
                    $r['customer_id'] = (int)($r['customer_id'] ?? 0) ?: null;
                    $r['status'] = isset($sheets[$r['route_id'] . '|' . $m]) ? 'linked' : 'open';
                    return $r;
                };
            case 'sales_order_items':
                return function ($r) {
                    $r['qty_multiplier'] = max(1, (int)($r['qty_multiplier'] ?? 1));
                    $r['sample_id'] = (int)($r['sample_id'] ?? 0) ?: null;
                    return $r;
                };
            case 'order_sheets':
                return function ($r) {
                    $m = self::month($r['order_month'] ?? null);
                    if (!$m) return null;
                    $r['order_month'] = $m;
                    $r['remarks'] = trim('Imported from old system (' . ($r['status'] ?? '') . ')');
                    $r['status'] = 'completed';
                    return $r;
                };
            case 'order_sheet_items':
                return function ($r) {
                    $r['loading_qty'] = (int)($r['loading_qty'] ?? 0) ?: (int)($r['order_qty'] ?? 0) + (int)($r['sample_qty'] ?? 0);
                    return $r;
                };
        }
        return null;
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

    /** Places old stock balances as opening stock, item by item. Returns true when there are more items. */
    private function stockChunk(array &$job, float $until): bool
    {
        if (!isset($job['places'])) {
            // the old balances are read once, then kept with the job (each step goes on with the next items)
            [$wh, $rt] = $this->stockBalances();
            $places = [];
            foreach ($wh as $w) $places[$w['item_id']][] = ['route' => 0, 'cond' => $w['cond'], 'q' => $w['q']];
            foreach ($rt as $r) $places[$r['item_id']][] = ['route' => $r['route_id'], 'cond' => 'good', 'q' => $r['q']];
            ksort($places);
            $job['places'] = $places;
        }
        $places = $job['places'];
        $ids = array_keys($places);
        $routes = array_flip(array_map('intval', DB::col('SELECT id FROM routes')));
        $runId = (int)$job['run_id'];
        while ($job['offset'] < count($ids)) {
            $itemId = $ids[$job['offset']];
            $item = DB::row('SELECT id, item_code, purchase_price, assortment_price, ready_cash_price FROM items WHERE id=?', [$itemId]);
            $parts = $places[$itemId];
            if (!$item) {
                $job['skip']++;
            } else {
                foreach ($parts as $p) if ($p['route'] !== 0 && !isset($routes[$p['route']])) $job['noroute'] += $p['q'];
                $parts = array_values(array_filter($parts, fn($p) => $p['route'] === 0 || isset($routes[$p['route']])));
                if ($parts) {
                    $total = array_sum(array_column($parts, 'q'));
                    DB::tx(function () use ($item, $parts, $total, $runId) {
                        $batch = StockService::createBatch((int)$item['id'], ['qty' => $total, 'source' => 'opening', 'received_date' => today(), 'purchase_price' => $item['purchase_price'], 'landed_cost' => $item['purchase_price'],
                            'assortment_price' => $item['assortment_price'], 'ready_cash_price' => $item['ready_cash_price'], 'remarks' => 'Opening stock from old system'], 'opening', 'migration', null, 'OLD-SYSTEM');
                        foreach ($parts as $p) {
                            if ($p['route'] !== 0 || $p['cond'] !== 'good') {
                                StockService::takeFrom($batch, (int)$item['id'], 0, 'good', $p['q'], 'opening', 'migration', null, 'OLD-SYSTEM');
                                StockService::addTo($batch, (int)$item['id'], $p['route'], $p['cond'], $p['q'], 'opening', 'migration', null, 'OLD-SYSTEM');
                            }
                        }
                        DB::run('UPDATE items SET opening_stock_updated=1 WHERE id=?', [$item['id']]);
                        self::record($runId, 'item_batches', [$batch]);
                        self::record($runId, 'items_opening', [(int)$item['id']]);
                    });
                    $job['n']++;
                    $job['extra'] += $total;
                }
            }
            $job['offset']++;
            if (microtime(true) > $until) return true;
        }
        return false;
    }

    /** Ends an import run (done, or stopped part way). */
    public static function finishRun(array $job, string $status): void
    {
        DB::run('UPDATE old_import_runs SET status=?, log=?, finished_at=? WHERE id=?', [$status, implode("\n", $job['log']), now(), $job['run_id']]);
    }

    /** Command line: runs a whole import in one go. */
    public function runAll(array $parts, bool $wipe, string $source): array
    {
        $job = self::newJob($parts, $wipe, $source);
        while (!$this->importStep($job, microtime(true) + 3600)) {
        }
        self::finishRun($job, 'done');
        return $job['log'];
    }

    // Undo ---------------------------------------------------------------------

    /** Deletes the rows an import run added (and work done later on those same records, like status updates). */
    public static function undo(int $runId): array
    {
        $run = DB::row('SELECT * FROM old_import_runs WHERE id=?', [$runId]);
        if (!$run || !in_array($run['status'], ['done', 'stopped', 'running'], true)) {
            throw new UserError('This import cannot be undone (it was already undone or restored).');
        }
        $in = fn(string $t) => "SELECT row_id FROM old_import_rows WHERE run_id=$runId AND table_name='$t'";
        $cs = "SELECT id FROM customer_samples WHERE id IN ({$in('customer_samples')}) OR parent_id IN ({$in('customer_samples')})";
        $steps = [
            'Status history' => "DELETE FROM status_history WHERE id IN ({$in('status_history')}) OR sample_id IN (SELECT id FROM ($cs) x)",
            'Items held by customers' => "DELETE FROM customer_sample_items WHERE id IN ({$in('customer_sample_items')}) OR customer_sample_id IN (SELECT id FROM ($cs) x)",
            'On & Hold copies made later' => "DELETE FROM customer_samples WHERE parent_id IN ({$in('customer_samples')}) AND id NOT IN ({$in('customer_samples')})",
            'Samples with customers' => "DELETE FROM customer_samples WHERE id IN ({$in('customer_samples')})",
            'Sales order items' => "DELETE FROM sales_order_items WHERE id IN ({$in('sales_order_items')}) OR order_id IN ({$in('sales_orders')})",
            'Sales orders' => "DELETE FROM sales_orders WHERE id IN ({$in('sales_orders')})",
            'Order sheet batches' => "DELETE FROM order_sheet_item_batches WHERE order_sheet_item_id IN (SELECT id FROM order_sheet_items WHERE id IN ({$in('order_sheet_items')}) OR order_sheet_id IN ({$in('order_sheets')}))",
            'Order sheet items' => "DELETE FROM order_sheet_items WHERE id IN ({$in('order_sheet_items')}) OR order_sheet_id IN ({$in('order_sheets')})",
            'Order sheets' => "DELETE FROM order_sheets WHERE id IN ({$in('order_sheets')})",
            'Stock movements' => "DELETE FROM item_movements WHERE batch_id IN ({$in('item_batches')})",
            'Stock places' => "DELETE FROM batch_locations WHERE batch_id IN ({$in('item_batches')})",
            'Opening stock batches' => "DELETE FROM item_batches WHERE id IN ({$in('item_batches')})",
            '' => "UPDATE items SET opening_stock_updated=0 WHERE id IN ({$in('items_opening')})",
            'Sample items' => "DELETE FROM sample_items WHERE id IN ({$in('sample_items')}) OR sample_id IN ({$in('samples')})",
            'Samples' => "DELETE FROM samples WHERE id IN ({$in('samples')})",
            'Items' => "DELETE FROM items WHERE id IN ({$in('items')})",
            'Suppliers' => "DELETE FROM suppliers WHERE id IN ({$in('suppliers')})",
            'Customers' => "DELETE FROM customers WHERE id IN ({$in('customers')})",
            'Routes' => "DELETE FROM routes WHERE id IN ({$in('routes')})",
            'Employees' => "DELETE FROM employees WHERE id IN ({$in('employees')})",
            'Plans' => "DELETE FROM plans WHERE id IN ({$in('plans')})",
            'Categories' => "DELETE FROM categories WHERE id IN ({$in('categories')})",
        ];
        @set_time_limit(300);
        $log = [];
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            foreach ($steps as $label => $sql) {
                $n = $pdo->exec($sql);
                if ($label !== '' && $n) $log[] = "$label: $n removed.";
            }
            DB::run('DELETE FROM old_import_rows WHERE run_id=?', [$runId]);
            DB::run("UPDATE old_import_runs SET status='undone', reversed_at=? WHERE id=?", [now(), $runId]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (($e->errorInfo[1] ?? 0) === 1451) {
                $t = preg_match('/fails \(`[^`]*`\.`([^`]+)`/', $e->getMessage(), $m) ? str_replace('_', ' ', $m[1]) : 'other records';
                throw new UserError("Nothing was undone: data added after the import still uses the imported records ($t). Delete that data first, or use \"Restore the backup\" to go back to how the system was before the import.");
            }
            throw $e;
        }
        return $log ?: ['Nothing to remove.'];
    }

    // Restore ------------------------------------------------------------------

    /** Job that puts back the data tables from the backup made before an import. */
    public static function restoreJob(int $runId): array
    {
        $run = DB::row('SELECT * FROM old_import_runs WHERE id=?', [$runId]);
        $file = $run && $run['backup_file'] ? Updater::backupsDir() . '/' . basename((string)$run['backup_file']) : '';
        if (!$file || !is_file($file)) throw new UserError('The backup of this import was not found (System update → Backups).');
        return ['kind' => 'restore', 'run_id' => $runId, 'file' => $file, 'name' => basename($file), 'offset' => 0, 'size' => max(1, filesize($file)), 'log' => []];
    }

    /** Restores part of the backup. Only the data tables are touched (users, roles, settings and branches stay as they are now). */
    public static function restoreStep(array &$job, float $until): bool
    {
        @set_time_limit(120);
        $keep = array_flip(self::WIPE);
        $pdo = DB::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $r = new SqlReader($job['file'], (int)$job['offset']);
        try {
            while (($st = $r->next()) !== null) {
                if (preg_match('/^(?:DROP TABLE(?: IF EXISTS)?|CREATE TABLE(?: IF NOT EXISTS)?|INSERT(?: IGNORE)? INTO)\s+`?([A-Za-z0-9_]+)`?/i', $st, $m)) {
                    if (isset($keep[strtolower($m[1])])) $pdo->exec($st);
                }
                $job['offset'] = $r->pos();
                if (microtime(true) > $until) return false;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        $job['offset'] = $job['size'];
        // this import and any later ones are gone now
        DB::run('DELETE r FROM old_import_rows r JOIN old_import_runs u ON u.id=r.run_id WHERE u.id>=?', [$job['run_id']]);
        DB::run("UPDATE old_import_runs SET status='restored', reversed_at=? WHERE id=? OR (id>? AND status NOT IN ('undone','restored'))", [now(), $job['run_id'], $job['run_id']]);
        return true;
    }

    /** Items whose reference name is still in FM letters (from an import made before 2.0.6): [id, code, old, new]. */
    public static function fmRefNames(int $limit = 0): array
    {
        $out = [];
        foreach (DB::all("SELECT id, item_code, ref_name FROM items WHERE ref_name IS NOT NULL AND ref_name<>''") as $r) {
            $fixed = FmSinhala::toUnicode(self::fixText((string)$r['ref_name']));
            if ($fixed !== $r['ref_name'] && FmSinhala::isUnicode((string)$fixed)) {
                $out[] = ['id' => (int)$r['id'], 'code' => $r['item_code'], 'old' => $r['ref_name'], 'new' => $fixed];
                if ($limit && count($out) >= $limit) break;
            }
        }
        return $out;
    }
}
