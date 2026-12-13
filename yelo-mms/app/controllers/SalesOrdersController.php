<?php
declare(strict_types=1);

final class SalesOrdersController
{
    public function index(): void
    {
        Auth::authorize('sales_orders.view');
        $sql = "SELECT so.*, r.route_code, r.route_name, c.customer_code, c.customer_name, os.id sheet_id, os.order_sheet_no,
            (SELECT COUNT(*) FROM sales_order_items WHERE order_id=so.id) line_count, (SELECT COALESCE(SUM(qty*qty_multiplier),0) FROM sales_order_items WHERE order_id=so.id) total_qty
            FROM sales_orders so JOIN routes r ON r.id=so.route_id LEFT JOIN customers c ON c.id=so.customer_id
            LEFT JOIN order_sheets os ON os.sales_order_id=so.id AND os.deleted_at IS NULL WHERE so.deleted_at IS NULL";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (so.order_no LIKE ? OR c.customer_name LIKE ? OR c.customer_code LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($r = input_int('route_id')) { $sql .= ' AND so.route_id=?'; $p[] = $r; }
        if ($m = input('month')) { $sql .= ' AND so.order_month=?'; $p[] = $m; }
        if ($s = input('status')) { $sql .= ' AND so.status=?'; $p[] = $s; }
        view('sales/so_index', ['page' => paginate($sql . ' ORDER BY so.id DESC', $p), 'title' => 'Sales orders']);
    }

    public function create(): void
    {
        Auth::authorize('sales_orders.create');
        $o = ['id' => 0, 'order_no' => '(new)', 'route_id' => input_int('route_id') ?: null, 'customer_id' => null, 'order_month' => date('Y-m'), 'remarks' => '', 'status' => 'open'];
        view('sales/so_form', ['o' => $o, 'lines' => [], 'title' => 'New sales order']);
    }

    public function edit(): void
    {
        Auth::authorize('sales_orders.edit');
        $o = $this->find(input_int('id'));
        if ($o['status'] !== 'open') throw new UserError('Only open orders can be edited. This one is ' . $o['status'] . '.');
        view('sales/so_form', ['o' => $o, 'lines' => $this->lines((int)$o['id']), 'title' => 'Edit ' . $o['order_no']]);
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'sales_orders.edit' : 'sales_orders.create');
        keep_old();
        $route = input_int('route_id');
        $month = (string)input('order_month');
        if (!$route) throw new UserError('Choose a route.');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) throw new UserError('Choose the order month.');
        ensure_month_open($month . '-01');
        $cust = nullable_id(input('customer_id'));
        if ($cust && !DB::val('SELECT id FROM customers WHERE id=? AND route_id=?', [$cust, $route])) throw new UserError('That customer is not on the selected route.');
        $lines = [];
        foreach ((array)($_POST['lines'] ?? []) as $l) {
            if ((int)($l['item_id'] ?? 0) <= 0 || (int)($l['qty'] ?? 0) <= 0) continue;
            $lines[] = ['item_id' => (int)$l['item_id'], 'qty' => (int)$l['qty'], 'qty_multiplier' => max(1, (int)($l['qty_multiplier'] ?? 1)), 'list_no' => ($l['list_no'] ?? '') === '' ? null : (int)$l['list_no'], 'sample_id' => nullable_id($l['sample_id'] ?? null)];
        }
        if (!$lines) throw new UserError('Add at least one item with a quantity.');
        $id = DB::tx(function () use ($id, $route, $month, $cust, $lines) {
            $data = ['route_id' => $route, 'customer_id' => $cust, 'order_month' => $month, 'remarks' => input('remarks') ?: null, 'updated_by' => Auth::id(), 'updated_at' => now()];
            if ($id) {
                $o = DB::row('SELECT * FROM sales_orders WHERE id=? FOR UPDATE', [$id]);
                if (!$o || $o['status'] !== 'open') throw new UserError('Only open orders can be edited.');
                DB::update('sales_orders', $data, 'id=?', [$id]);
                DB::run('DELETE FROM sales_order_items WHERE order_id=?', [$id]);
                audit("Updated sales order {$o['order_no']}", 'sales_orders', $id);
            } else {
                $data += ['order_no' => CodeService::monthly('sales_orders', 'order_no', 'SO', $month . '-01'), 'status' => 'open', 'created_by' => Auth::id(), 'created_at' => now()];
                $id = DB::insert('sales_orders', $data);
                audit("Created sales order {$data['order_no']}", 'sales_orders', $id);
            }
            foreach ($lines as $l) DB::insert('sales_order_items', ['order_id' => $id] + $l);
            return $id;
        });
        clear_old();
        flash('success', 'Sales order saved.');
        redirect('sales-orders/show', ['id' => $id]);
    }

    public function show(): void
    {
        Auth::authorize('sales_orders.view');
        $o = $this->find(input_int('id'));
        $sheet = DB::row('SELECT id, order_sheet_no, status FROM order_sheets WHERE sales_order_id=? AND deleted_at IS NULL', [$o['id']]);
        view('sales/so_show', ['o' => $o, 'lines' => $this->lines((int)$o['id']), 'sheet' => $sheet, 'title' => $o['order_no']]);
    }

    public function cancel(): void
    {
        Auth::authorize('sales_orders.delete');
        $o = $this->find(input_int('id'));
        if ($o['status'] !== 'open') throw new UserError('Only open orders can be cancelled.');
        DB::run("UPDATE sales_orders SET status='cancelled', remarks=CONCAT_WS(' · ', remarks, ?), updated_by=?, updated_at=NOW() WHERE id=?", ['Cancelled: ' . input('reason'), Auth::id(), $o['id']]);
        audit("Cancelled sales order {$o['order_no']}", 'sales_orders', $o['id'], ['reason' => input('reason')]);
        flash('success', 'Sales order cancelled.');
        back();
    }

    private function find(int $id): array
    {
        $o = DB::row("SELECT so.*, r.route_code, r.route_name, c.customer_code, c.customer_name, u.name created_user FROM sales_orders so JOIN routes r ON r.id=so.route_id LEFT JOIN customers c ON c.id=so.customer_id LEFT JOIN users u ON u.id=so.created_by WHERE so.id=? AND so.deleted_at IS NULL", [$id]);
        if (!$o) abort(404);
        return $o;
    }

    private function lines(int $id): array
    {
        return DB::all('SELECT soi.*, i.item_code, i.item_name, s.sample_code FROM sales_order_items soi JOIN items i ON i.id=soi.item_id LEFT JOIN samples s ON s.id=soi.sample_id WHERE soi.order_id=? ORDER BY soi.list_no IS NULL, soi.list_no, soi.id', [$id]);
    }
}
