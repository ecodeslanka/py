<?php
declare(strict_types=1);

/** JSON endpoints for entry screens. Same login and permission checks as pages. */
final class ApiController
{
    public function batches(): void
    {
        if (!Auth::canAny(['item_batches.view', 'stock_adjustment.create', 'supplier_returns.create', 'opening_stock.view'])) abort(403);
        $item = input_int('item_id');
        $route = input_int('route_id');
        if (input('all')) {
            // every open batch of the item, with what sits at this place (for adding stock)
            $rows = DB::all("SELECT b.id, b.batch_no, b.received_date, b.purchase_price, b.landed_cost, b.assortment_price, b.ready_cash_price, b.status,
                COALESCE(bl.qty_good,0) qty_good, COALESCE(bl.qty_damaged,0) qty_damaged
                FROM item_batches b LEFT JOIN batch_locations bl ON bl.batch_id=b.id AND bl.route_id=? WHERE b.item_id=? AND (b.status<>'finished' OR bl.qty_good>0 OR bl.qty_damaged>0)
                ORDER BY b.received_date, b.id", [$route, $item]);
        } else {
            $rows = DB::all("SELECT b.id, b.batch_no, b.received_date, b.purchase_price, b.landed_cost, b.assortment_price, b.ready_cash_price, b.status, bl.qty_good, bl.qty_damaged
            FROM batch_locations bl JOIN item_batches b ON b.id=bl.batch_id WHERE bl.item_id=? AND bl.route_id=? AND (bl.qty_good>0 OR bl.qty_damaged>0) ORDER BY b.received_date, b.id", [$item, $route]);
        }
        if (!Auth::can('items.price')) {
            foreach ($rows as &$r) {
                unset($r['purchase_price'], $r['landed_cost']);
            }
        }
        json_out(['ok' => true, 'batches' => $rows]);
    }

    public function customers(): void
    {
        if (!Auth::canAny(['customers.view', 'sample_assign.view', 'sales_orders.view'])) abort(403);
        $rows = DB::all("SELECT id, CONCAT(customer_code,' - ',customer_name) name FROM customers WHERE route_id=? AND deleted_at IS NULL AND is_active=1 ORDER BY customer_code", [input_int('route_id')]);
        json_out(['ok' => true, 'customers' => $rows]);
    }

    public function stock(): void
    {
        if (!Auth::canAny(['order_sheets.view', 'sample_assign.view', 'stock_ledger.view', 'item_batches.view'])) abort(403);
        $route = input_int('route_id');
        json_out(['ok' => true, 'stock' => StockService::balances($route)]);
    }

    public function sampleItems(): void
    {
        if (!Auth::canAny(['samples.view', 'sample_assign.view'])) abort(403);
        $sid = input_int('sample_id');
        $route = input_int('route_id');
        $items = DB::all('SELECT si.item_id, si.qty, si.price, i.item_code, i.item_name, i.assortment_price FROM sample_items si JOIN items i ON i.id=si.item_id WHERE si.sample_id=? ORDER BY si.id', [$sid]);
        $bal = StockService::balances($route, array_column($items, 'item_id'));
        foreach ($items as &$i) {
            $i['available'] = $bal[(int)$i['item_id']] ?? 0;
        }
        json_out(['ok' => true, 'items' => $items, 'route' => DB::row('SELECT default_rep_id, default_driver_id FROM routes WHERE id=?', [$route])]);
    }

    /**
     * Old "Load Items" for an order sheet: every sales order of the route for the month, added up.
     * Lines with a customer are order qty; sample lines (no customer, or a sample line) are sample qty.
     */
    public function routeOrders(): void
    {
        Auth::authorize('order_sheets.create');
        $route = input_int('route_id');
        $month = (string)input('month');
        if (!$route || !preg_match('/^\d{4}-\d{2}$/', $month)) json_out(['ok' => false, 'message' => 'Choose the route and month first.'], 422);
        $orders = DB::all("SELECT id, order_no FROM sales_orders WHERE route_id=? AND order_month=? AND status<>'cancelled' AND deleted_at IS NULL ORDER BY id", [$route, $month]);
        $lines = DB::all("SELECT soi.item_id,
                SUM(CASE WHEN so.customer_id IS NOT NULL AND soi.sample_id IS NULL THEN soi.qty*soi.qty_multiplier ELSE 0 END) order_qty,
                SUM(CASE WHEN so.customer_id IS NULL OR soi.sample_id IS NOT NULL THEN soi.qty*soi.qty_multiplier ELSE 0 END) sample_qty
            FROM sales_order_items soi JOIN sales_orders so ON so.id=soi.order_id JOIN items i ON i.id=soi.item_id
            WHERE so.route_id=? AND so.order_month=? AND so.status<>'cancelled' AND so.deleted_at IS NULL
            GROUP BY soi.item_id, i.item_code ORDER BY i.item_code", [$route, $month]);
        $sheet = DB::row('SELECT id, order_sheet_no FROM order_sheets WHERE route_id=? AND order_month=? AND deleted_at IS NULL', [$route, $month]);
        json_out(['ok' => true, 'orders' => $orders, 'lines' => $lines, 'sheet' => $sheet]);
    }

    public function salesOrder(): void
    {
        Auth::authorize('sales_orders.view');
        $so = DB::row('SELECT * FROM sales_orders WHERE id=? AND deleted_at IS NULL', [input_int('id')]);
        if (!$so) abort(404);
        $lines = DB::all('SELECT soi.item_id, SUM(soi.qty*soi.qty_multiplier) qty FROM sales_order_items soi WHERE soi.order_id=? GROUP BY soi.item_id', [$so['id']]);
        json_out(['ok' => true, 'order' => $so, 'lines' => $lines]);
    }

    public function suggestPrice(): void
    {
        Auth::authorize('grn.view');
        json_out(['ok' => true] + PriceService::suggest(input_int('item_id'), input_dec('cost')));
    }
}
