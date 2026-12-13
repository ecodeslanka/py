<?php
declare(strict_types=1);

final class DashboardController
{
    public function index(): void
    {
        $ym = date('Y-m');
        $d = [];
        if (Auth::can('customers.view')) {
            $d['customers'] = (int)DB::val('SELECT COUNT(*) FROM customers WHERE is_active=1 AND deleted_at IS NULL');
        }
        if (Auth::can('sample_assign.view')) {
            $d['samples_month'] = (int)DB::val('SELECT COUNT(*) FROM customer_samples WHERE is_removed=0 AND DATE_FORMAT(assigned_date, "%Y-%m")=?', [$ym]);
            $d['samples_by_status'] = DB::all('SELECT status, COUNT(*) n FROM customer_samples WHERE is_removed=0 GROUP BY status ORDER BY n DESC LIMIT 10');
        }
        if (Auth::can('order_sheets.view')) {
            $d['open_sheets'] = (int)DB::val("SELECT COUNT(*) FROM order_sheets WHERE deleted_at IS NULL AND status NOT IN ('completed','cancelled')");
            $d['routes_out_today'] = (int)DB::val('SELECT COUNT(DISTINCT route_id) FROM order_sheets WHERE deleted_at IS NULL AND DATE(stock_out_at)=CURDATE()');
            $d['sheets_by_status'] = DB::all("SELECT status, COUNT(*) n FROM order_sheets WHERE deleted_at IS NULL AND order_month>=? GROUP BY status", [date('Y-m', strtotime('-2 months'))]);
        }
        if (Auth::can('items.view')) {
            $d['low_stock'] = (int)DB::val('SELECT COUNT(*) FROM items i WHERE i.deleted_at IS NULL AND i.is_active=1 AND i.reorder_level>0 AND (SELECT COALESCE(SUM(qty_good),0) FROM batch_locations bl WHERE bl.item_id=i.id AND bl.route_id=0) <= i.reorder_level');
        }
        if (Auth::can('stock_ledger.view')) {
            $d['damaged_value'] = (float)DB::val('SELECT COALESCE(SUM(bl.qty_damaged*b.landed_cost),0) FROM batch_locations bl JOIN item_batches b ON b.id=bl.batch_id');
            $d['stock_value'] = (float)DB::val('SELECT COALESCE(SUM(bl.qty_good*b.landed_cost),0) FROM batch_locations bl JOIN item_batches b ON b.id=bl.batch_id');
        }
        if (Auth::can('item_movements.view')) {
            $d['movements'] = DB::all("SELECT m.*, i.item_code, i.item_name, b.batch_no, COALESCE(r.route_code,'Warehouse') place FROM item_movements m JOIN items i ON i.id=m.item_id LEFT JOIN item_batches b ON b.id=m.batch_id LEFT JOIN routes r ON r.id=m.route_id ORDER BY m.id DESC LIMIT 10");
        }
        if (Auth::can('supplier_ledger.view')) {
            $d['payables'] = (float)DB::val('SELECT COALESCE(SUM(t.b),0) FROM (SELECT (SELECT balance_after FROM supplier_ledger l WHERE l.supplier_id=s.id ORDER BY l.id DESC LIMIT 1) b FROM suppliers s) t');
            $d['due_week'] = (float)DB::val("SELECT COALESCE(SUM(balance_amount),0) FROM grns WHERE status='posted' AND balance_amount>0 AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
            $d['grns_month'] = (int)DB::val("SELECT COUNT(*) FROM grns WHERE status='posted' AND DATE_FORMAT(grn_date,'%Y-%m')=?", [$ym]);
            $d['top_suppliers'] = DB::all("SELECT s.supplier_name, SUM(g.net_amount) v FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.status='posted' AND g.grn_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY s.id ORDER BY v DESC LIMIT 5");
        }
        view('dashboard', ['d' => $d, 'title' => 'Dashboard']);
    }
}
