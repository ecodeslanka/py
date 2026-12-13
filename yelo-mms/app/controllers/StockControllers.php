<?php
declare(strict_types=1);

final class StockController
{
    public function index(): void
    {
        Auth::authorize('stock_ledger.view');
        $route = input('route', 'all');
        $sql = "SELECT i.id, i.item_code, i.item_name, c.name category, i.reorder_level,
            COALESCE(SUM(CASE WHEN bl.route_id=0 THEN bl.qty_good END),0) wh_good,
            COALESCE(SUM(CASE WHEN bl.route_id=0 THEN bl.qty_damaged END),0) wh_damaged,
            COALESCE(SUM(CASE WHEN bl.route_id<>0 THEN bl.qty_good END),0) route_good,
            COALESCE(SUM(CASE WHEN bl.route_id<>0 THEN bl.qty_damaged END),0) route_damaged,
            COALESCE(SUM(bl.qty_good*b.landed_cost),0) value
            FROM items i JOIN categories c ON c.id=i.category_id
            LEFT JOIN batch_locations bl ON bl.item_id=i.id" . ($route !== 'all' && $route !== '' ? ' AND bl.route_id=' . (int)$route : '') . "
            LEFT JOIN item_batches b ON b.id=bl.batch_id
            WHERE i.deleted_at IS NULL";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (i.item_code LIKE ? OR i.item_name LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
        if ($c = input_int('category_id')) { $sql .= ' AND i.category_id=?'; $p[] = $c; }
        $sql .= ' GROUP BY i.id';
        $having = [];
        if (input('low')) $having[] = 'i.reorder_level>0 AND wh_good <= i.reorder_level';
        if (input('damaged')) $having[] = '(wh_damaged+route_damaged)>0';
        if (input('nonzero')) $having[] = '(wh_good+wh_damaged+route_good+route_damaged)<>0';
        if ($having) $sql .= ' HAVING ' . implode(' AND ', $having);
        $sql .= ' ORDER BY i.item_code';
        if (input('export') && Auth::can('stock_ledger.export')) {
            csv_download('stock_balance_' . date('Ymd') . '.csv', ['Item code', 'Item', 'Category', 'Warehouse good', 'Warehouse damaged', 'Routes good', 'Routes damaged', 'Total', 'Value'],
                array_map(fn($r) => [$r['item_code'], $r['item_name'], $r['category'], $r['wh_good'], $r['wh_damaged'], $r['route_good'], $r['route_damaged'], $r['wh_good'] + $r['wh_damaged'] + $r['route_good'] + $r['route_damaged'], $r['value']], DB::all($sql, $p)));
        }
        $tot = DB::row("SELECT COALESCE(SUM(t.wh_good),0) wg, COALESCE(SUM(t.wh_damaged),0) wd, COALESCE(SUM(t.route_good),0) rg, COALESCE(SUM(t.route_damaged),0) rd, COALESCE(SUM(t.value),0) v FROM ($sql) t", $p);
        view('stock/balance', ['page' => paginate($sql, $p, input_int('per', 50)), 'tot' => $tot, 'route' => $route, 'title' => 'Stock balance']);
    }
}

final class BatchesController
{
    public function index(): void
    {
        Auth::authorize('item_batches.view');
        $sql = "SELECT b.*, i.item_code, i.item_name, s.supplier_name,
            COALESCE((SELECT SUM(qty_good) FROM batch_locations WHERE batch_id=b.id AND route_id=0),0) wh,
            COALESCE((SELECT SUM(qty_good) FROM batch_locations WHERE batch_id=b.id AND route_id<>0),0) routes,
            COALESCE((SELECT SUM(qty_damaged) FROM batch_locations WHERE batch_id=b.id),0) damaged,
            DATEDIFF(CURDATE(), b.received_date) age
            FROM item_batches b JOIN items i ON i.id=b.item_id LEFT JOIN suppliers s ON s.id=b.supplier_id WHERE 1=1";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (b.batch_no LIKE ? OR i.item_code LIKE ? OR i.item_name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($st = input('f_status')) { $sql .= ' AND b.status=?'; $p[] = $st; } elseif (!input('all')) { $sql .= " AND b.status<>'finished'"; }
        if ($s = input_int('f_supplier')) { $sql .= ' AND b.supplier_id=?'; $p[] = $s; }
        $sql .= ' ORDER BY b.received_date DESC, b.id DESC';
        if (input('export') && Auth::can('item_batches.export')) {
            csv_download('batches_' . date('Ymd') . '.csv', ['Batch', 'Item', 'Supplier', 'Received', 'Qty received', 'Warehouse', 'Routes', 'Damaged', 'Purchase', 'Landed', 'Assortment', 'Ready cash', 'Status', 'Age days'],
                array_map(fn($r) => [$r['batch_no'], $r['item_code'], $r['supplier_name'], $r['received_date'], $r['qty_received'] + $r['free_qty'], $r['wh'], $r['routes'], $r['damaged'], Auth::can('items.price') ? $r['purchase_price'] : '', Auth::can('items.price') ? $r['landed_cost'] : '', $r['assortment_price'], $r['ready_cash_price'], $r['status'], $r['age']], DB::all($sql, $p)));
        }
        view('stock/batches', ['page' => paginate($sql, $p, input_int('per', 50)), 'title' => 'Batches']);
    }

    public function savePrice(): void
    {
        Auth::authorize('item_batches.price');
        $b = DB::row('SELECT b.*, i.item_code FROM item_batches b JOIN items i ON i.id=b.item_id WHERE b.id=?', [input_int('id')]);
        if (!$b || $b['status'] !== 'open') throw new UserError('Only open batches can be re-priced.');
        $ap = input_dec('assortment_price');
        $rp = input_dec('ready_cash_price');
        DB::tx(function () use ($b, $ap, $rp) {
            PriceService::log((int)$b['item_id'], (int)$b['id'], 'assortment', (float)$b['assortment_price'], $ap, 'batch edit', $b['batch_no'], input('reason') ?: null);
            PriceService::log((int)$b['item_id'], (int)$b['id'], 'ready cash', (float)$b['ready_cash_price'], $rp, 'batch edit', $b['batch_no'], input('reason') ?: null);
            DB::run('UPDATE item_batches SET assortment_price=?, ready_cash_price=?, updated_at=NOW() WHERE id=?', [$ap, $rp, $b['id']]);
            PriceService::refreshItem((int)$b['item_id'], 'batch edit', $b['batch_no']);
            audit('Changed batch selling prices ' . $b['batch_no'], 'item_batches', $b['id'], ['old' => ['assortment' => $b['assortment_price'], 'ready_cash' => $b['ready_cash_price']], 'new' => ['assortment' => $ap, 'ready_cash' => $rp]]);
        });
        flash('success', 'Batch prices changed and logged.');
        back();
    }

    public function blockBatch(): void
    {
        Auth::authorize('item_batches.select');
        $b = DB::row('SELECT * FROM item_batches WHERE id=?', [input_int('id')]);
        if (!$b || $b['status'] === 'finished') throw new UserError('Batch not found or finished.');
        $new = $b['status'] === 'blocked' ? 'open' : 'blocked';
        DB::run('UPDATE item_batches SET status=? WHERE id=?', [$new, $b['id']]);
        audit(($new === 'blocked' ? 'Blocked' : 'Unblocked') . ' batch ' . $b['batch_no'], 'item_batches', $b['id']);
        flash('success', 'Batch ' . ($new === 'blocked' ? 'blocked: FIFO will skip it.' : 'opened again.'));
        back();
    }

    public function labels(): void
    {
        Auth::authorize('item_batches.view');
        $ids = array_map('intval', (array)($_GET['ids'] ?? []));
        $copies = max(1, min(50, input_int('copies', 1)));
        $rows = $ids ? DB::all('SELECT b.batch_no, b.assortment_price, i.item_code, i.item_name, i.weight_grams, i.carat FROM item_batches b JOIN items i ON i.id=b.item_id WHERE b.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) : [];
        view('stock/labels', ['rows' => $rows, 'copies' => $copies, 'title' => 'Batch labels'], null);
    }
}

final class MovementsController
{
    public function index(): void
    {
        Auth::authorize('item_movements.view');
        $sql = "SELECT m.*, i.item_code, i.item_name, b.batch_no, COALESCE(r.route_code,'Warehouse') place, u.name user FROM item_movements m JOIN items i ON i.id=m.item_id LEFT JOIN item_batches b ON b.id=m.batch_id LEFT JOIN routes r ON r.id=m.route_id LEFT JOIN users u ON u.id=m.created_by WHERE 1=1";
        $p = [];
        if ($it = input_int('item_id')) { $sql .= ' AND m.item_id=?'; $p[] = $it; }
        if ($q = input('q')) { $sql .= ' AND (b.batch_no LIKE ? OR m.reference_no LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
        if ($t = input('type')) { $sql .= ' AND m.movement_type=?'; $p[] = $t; }
        if (($loc = input('loc')) !== null && $loc !== '') { $sql .= ' AND m.route_id=?'; $p[] = (int)$loc; }
        if ($f = input('from')) { $sql .= ' AND m.moved_at>=?'; $p[] = $f . ' 00:00:00'; }
        if ($t2 = input('to')) { $sql .= ' AND m.moved_at<=?'; $p[] = $t2 . ' 23:59:59'; }
        $sql .= ' ORDER BY m.id DESC';
        if (input('export') && Auth::can('item_movements.export')) {
            csv_download('item_movements_' . date('Ymd') . '.csv', ['Date', 'Item', 'Batch', 'Place', 'Type', 'Condition', 'In', 'Out', 'Item balance', 'Batch balance', 'Unit cost', 'Reference', 'Remarks', 'User'],
                array_map(fn($r) => [$r['moved_at'], $r['item_code'], $r['batch_no'], $r['place'], $r['movement_type'], $r['condition_status'], $r['qty_in'], $r['qty_out'], $r['item_balance_after'], $r['batch_balance_after'], $r['unit_cost'], $r['reference_no'], $r['remarks'], $r['user']], DB::all($sql . ' LIMIT 100000', $p)));
        }
        $types = DB::col('SELECT DISTINCT movement_type FROM item_movements ORDER BY movement_type');
        view('stock/movements', ['page' => paginate($sql, $p, input_int('per', 50)), 'types' => $types, 'title' => 'Item in / out log']);
    }
}

final class PriceLogController
{
    public function index(): void
    {
        Auth::authorize('price_log.view');
        $sql = 'SELECT l.*, i.item_code, i.item_name, b.batch_no, u.name user, a.name approver FROM item_price_logs l JOIN items i ON i.id=l.item_id LEFT JOIN item_batches b ON b.id=l.batch_id LEFT JOIN users u ON u.id=l.created_by LEFT JOIN users a ON a.id=l.approved_by WHERE 1=1';
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (i.item_code LIKE ? OR i.item_name LIKE ? OR l.reference_no LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($s = input('status')) { $sql .= ' AND l.status=?'; $p[] = $s; }
        if ($src = input('source')) { $sql .= ' AND l.source=?'; $p[] = $src; }
        if (input('alert')) { $sql .= ' AND ABS(l.change_pct) > ?'; $p[] = PriceService::alertPct(); }
        if ($f = input('from')) { $sql .= ' AND l.created_at>=?'; $p[] = $f . ' 00:00:00'; }
        if ($t = input('to')) { $sql .= ' AND l.created_at<=?'; $p[] = $t . ' 23:59:59'; }
        $sql .= ' ORDER BY l.id DESC';
        if (input('export') && Auth::can('price_log.export')) {
            csv_download('price_log_' . date('Ymd') . '.csv', ['Date', 'Item', 'Batch', 'Price type', 'Old', 'New', 'Change %', 'Source', 'Reference', 'Reason', 'Status', 'User', 'Approved by'],
                array_map(fn($r) => [$r['created_at'], $r['item_code'], $r['batch_no'], $r['price_type'], $r['old_price'], $r['new_price'], $r['change_pct'], $r['source'], $r['reference_no'], $r['reason'], $r['status'], $r['user'], $r['approver']], DB::all($sql, $p)));
        }
        $sources = DB::col('SELECT DISTINCT source FROM item_price_logs ORDER BY source');
        view('stock/price_log', ['page' => paginate($sql, $p, input_int('per', 50)), 'sources' => $sources, 'title' => 'Price change log']);
    }

    public function approvePrice(): void
    {
        $this->decide(true);
    }

    public function rejectPrice(): void
    {
        $this->decide(false);
    }

    private function decide(bool $approve): void
    {
        Auth::authorize('price_log.approve');
        $l = DB::row("SELECT l.*, i.item_code FROM item_price_logs l JOIN items i ON i.id=l.item_id WHERE l.id=? AND l.status='pending approval'", [input_int('id')]);
        if (!$l) throw new UserError('This price change is no longer waiting for approval.');
        DB::tx(function () use ($l, $approve) {
            if ($approve) {
                $col = array_search($l['price_type'], PriceService::COLUMNS, true);
                if ($col === false) throw new UserError('Unknown price type.');
                if ($l['batch_id']) {
                    if ($col !== 'cost_price') DB::run("UPDATE item_batches SET $col=? WHERE id=?", [$l['new_price'], $l['batch_id']]);
                } else {
                    DB::run("UPDATE items SET $col=?, updated_at=NOW() WHERE id=?", [$l['new_price'], $l['item_id']]);
                }
            }
            DB::run('UPDATE item_price_logs SET status=?, approved_by=?, approved_at=NOW(), reason=CONCAT_WS(" · ", reason, ?) WHERE id=?',
                [$approve ? 'applied' : 'rejected', Auth::id(), input('reason') ?: null, $l['id']]);
            audit(($approve ? 'Approved' : 'Rejected') . " {$l['price_type']} price change for {$l['item_code']}", 'item_price_logs', $l['id'], ['old' => $l['old_price'], 'new' => $l['new_price']]);
        });
        flash('success', 'Price change ' . ($approve ? 'approved and applied.' : 'rejected.'));
        back();
    }
}

final class OpeningStockController
{
    public function index(): void
    {
        Auth::authorize('opening_stock.view');
        $sql = "SELECT b.*, i.item_code, i.item_name, u.name user,
            COALESCE((SELECT SUM(qty_good+qty_damaged) FROM batch_locations WHERE batch_id=b.id),0) on_hand
            FROM item_batches b JOIN items i ON i.id=b.item_id LEFT JOIN users u ON u.id=b.created_by WHERE b.source='opening'";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (i.item_code LIKE ? OR i.item_name LIKE ? OR b.batch_no LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        $sql .= ' ORDER BY b.id DESC';
        view('stock/opening', [
            'page' => paginate($sql, $p, input_int('per', 50)), 'locked' => setting('opening_stock_locked', '0') === '1',
            'title' => 'Opening stock',
        ]);
    }

    public function save(): void
    {
        Auth::authorize('opening_stock.create');
        if (setting('opening_stock_locked', '0') === '1') throw new UserError('Opening stock is locked in Settings. Use a stock adjustment instead.');
        $date = input('stock_date') ?: today();
        ensure_month_open($date);
        $lines = array_values(array_filter((array)($_POST['lines'] ?? []), fn($l) => (int)($l['item_id'] ?? 0) > 0 && (int)($l['qty'] ?? 0) > 0));
        if (!$lines) throw new UserError('Add at least one item with a quantity.');
        $ids = array_map(fn($l) => (int)$l['item_id'], $lines);
        if (count($ids) !== count(array_unique($ids))) throw new UserError('The same item is listed twice. Put it on one line.');
        $n = DB::tx(function () use ($lines, $date) {
            foreach ($lines as $l) {
                $item = DB::row('SELECT id, item_code, opening_stock_updated, assortment_price, ready_cash_price, cost_price FROM items WHERE id=? AND deleted_at IS NULL', [(int)$l['item_id']]);
                if (!$item) throw new UserError('Item not found.');
                if ((int)$item['opening_stock_updated'] === 1 && empty($_POST['allow_again'])) {
                    throw new UserError("{$item['item_code']} already has opening stock. Tick “add again” if this is intended, or use a stock adjustment.");
                }
                $cost = (float)($l['cost'] ?? 0) ?: (float)$item['cost_price'];
                $ap = (float)($l['assortment_price'] ?? 0) ?: (float)$item['assortment_price'];
                $rp = (float)($l['ready_cash_price'] ?? 0) ?: (float)$item['ready_cash_price'];
                $bid = StockService::createBatch((int)$item['id'], [
                    'qty' => (int)$l['qty'], 'source' => 'opening', 'received_date' => $date, 'purchase_price' => $cost, 'landed_cost' => $cost,
                    'assortment_price' => $ap, 'ready_cash_price' => $rp, 'remarks' => 'Opening stock',
                ], 'opening', 'opening', null, 'OPENING');
                DB::run('UPDATE items SET opening_stock_updated=1 WHERE id=?', [$item['id']]);
                audit("Opening stock {$item['item_code']} qty " . (int)$l['qty'], 'item_batches', $bid, ['qty' => (int)$l['qty'], 'cost' => $cost]);
            }
            return count($lines);
        });
        flash('success', "$n opening stock batch(es) created in the warehouse.");
        redirect('opening-stock');
    }
}

final class AdjustmentsController
{
    public const TYPES = ['add' => 'Add good stock', 'reduce' => 'Reduce good stock', 'to_damaged' => 'Good → damaged', 'to_good' => 'Damaged → good', 'reduce_damaged' => 'Write off damaged'];

    public function index(): void
    {
        Auth::authorize('stock_adjustment.view');
        $sql = "SELECT a.*, COALESCE(r.route_code,'Warehouse') place, u.name user, (SELECT COUNT(*) FROM stock_adjustment_items WHERE adjustment_id=a.id) line_count,
            (SELECT SUM(qty) FROM stock_adjustment_items WHERE adjustment_id=a.id) total_qty
            FROM stock_adjustments a LEFT JOIN routes r ON r.id=a.route_id LEFT JOIN users u ON u.id=a.created_by WHERE 1=1";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (a.adj_no LIKE ? OR a.reason LIKE ? OR a.reference LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($f = input('from')) { $sql .= ' AND a.adj_date>=?'; $p[] = $f; }
        if ($t = input('to')) { $sql .= ' AND a.adj_date<=?'; $p[] = $t; }
        view('stock/adjustments', ['page' => paginate($sql . ' ORDER BY a.id DESC', $p), 'title' => 'Stock adjustments']);
    }

    public function create(): void
    {
        Auth::authorize('stock_adjustment.create');
        view('stock/adjustment_form', ['title' => 'New stock adjustment']);
    }

    public function save(): void
    {
        Auth::authorize('stock_adjustment.create');
        $date = input('adj_date') ?: today();
        $route = input_int('route_id');
        $reason = trim((string)input('reason'));
        $ref = trim((string)input('reference'));
        keep_old();
        if ($reason === '' || $ref === '') throw new UserError('Reason and reference are both required.');
        ensure_month_open($date);
        $lines = array_values(array_filter((array)($_POST['lines'] ?? []), fn($l) => (int)($l['batch_id'] ?? 0) > 0 && (int)($l['qty'] ?? 0) > 0));
        if (!$lines) throw new UserError('Add at least one batch line with a quantity.');
        $id = DB::tx(function () use ($date, $route, $reason, $ref, $lines) {
            $no = CodeService::monthly('stock_adjustments', 'adj_no', 'ADJ', $date);
            $id = DB::insert('stock_adjustments', ['adj_no' => $no, 'adj_date' => $date, 'route_id' => $route, 'reason' => $reason, 'reference' => $ref, 'status' => 'posted', 'created_by' => Auth::id(), 'created_at' => now()]);
            foreach ($lines as $l) {
                $type = (string)($l['adj_type'] ?? '');
                if (!isset(self::TYPES[$type])) throw new UserError('Choose an adjustment type for every line.');
                $b = DB::row('SELECT id, item_id FROM item_batches WHERE id=?', [(int)$l['batch_id']]);
                if (!$b) throw new UserError('Batch not found.');
                $q = (int)$l['qty'];
                $iid = (int)$b['item_id'];
                $rem = "$reason · $ref";
                match ($type) {
                    'add' => StockService::addTo((int)$b['id'], $iid, $route, 'good', $q, 'adjust_in', 'adjustment', $id, $no, null, $rem),
                    'reduce' => StockService::takeFrom((int)$b['id'], $iid, $route, 'good', $q, 'adjust_out', 'adjustment', $id, $no, $rem),
                    'reduce_damaged' => StockService::takeFrom((int)$b['id'], $iid, $route, 'damaged', $q, 'adjust_out', 'adjustment', $id, $no, $rem),
                    'to_damaged' => StockService::transfer($iid, $q, $route, $route, 'to_damaged', 'adjustment', $id, $no, ['from_cond' => 'good', 'to_cond' => 'damaged', 'batch_id' => (int)$b['id'], 'remarks' => $rem]),
                    'to_good' => StockService::transfer($iid, $q, $route, $route, 'to_good', 'adjustment', $id, $no, ['from_cond' => 'damaged', 'to_cond' => 'good', 'batch_id' => (int)$b['id'], 'remarks' => $rem]),
                };
                DB::insert('stock_adjustment_items', ['adjustment_id' => $id, 'item_id' => $iid, 'batch_id' => $b['id'], 'adj_type' => $type, 'qty' => $q]);
            }
            audit("Stock adjustment $no posted", 'stock_adjustments', $id, ['reason' => $reason, 'reference' => $ref, 'lines' => count($lines)]);
            return $id;
        });
        clear_old();
        flash('success', 'Stock adjustment posted.');
        redirect('adjustments/show', ['id' => $id]);
    }

    public function show(): void
    {
        Auth::authorize('stock_adjustment.view');
        $a = DB::row("SELECT a.*, COALESCE(r.route_code,'Warehouse') place, u.name user FROM stock_adjustments a LEFT JOIN routes r ON r.id=a.route_id LEFT JOIN users u ON u.id=a.created_by WHERE a.id=?", [input_int('id')]);
        if (!$a) abort(404);
        $lines = DB::all('SELECT ai.*, i.item_code, i.item_name, b.batch_no FROM stock_adjustment_items ai JOIN items i ON i.id=ai.item_id JOIN item_batches b ON b.id=ai.batch_id WHERE ai.adjustment_id=? ORDER BY ai.id', [$a['id']]);
        view('stock/adjustment_show', ['a' => $a, 'lines' => $lines, 'title' => $a['adj_no']]);
    }
}
