<?php
declare(strict_types=1);

final class NotificationsController
{
    /** Bell items; each follows the user's view permissions. */
    public static function items(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $out = [];
        try {
            if (Auth::can('grn.approve') && ($n = (int)DB::val("SELECT COUNT(*) FROM grns WHERE status='draft' AND deleted_at IS NULL"))) {
                $out[] = ['level' => 'info', 'icon' => 'package', 'text' => "$n GRN(s) waiting to be posted", 'url' => url('grn', ['f_status' => 'draft'])];
            }
            if (Auth::can('price_log.approve') && ($n = (int)DB::val("SELECT COUNT(*) FROM item_price_logs WHERE status='pending approval'"))) {
                $out[] = ['level' => 'warn', 'icon' => 'tag', 'text' => "$n price change(s) waiting for approval", 'url' => url('price-log', ['status' => 'pending approval'])];
            }
            if (Auth::can('supplier_ledger.view') && ($n = (int)DB::val("SELECT COUNT(*) FROM grns WHERE status='posted' AND balance_amount>0 AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)"))) {
                $out[] = ['level' => 'danger', 'icon' => 'dollar', 'text' => "$n supplier invoice(s) due within 7 days", 'url' => url('reports/view', ['k' => 'supplier_ageing'])];
            }
            if (Auth::can('items.view') && ($n = (int)DB::val('SELECT COUNT(*) FROM items i WHERE i.deleted_at IS NULL AND i.is_active=1 AND i.reorder_level>0 AND (SELECT COALESCE(SUM(qty_good),0) FROM batch_locations bl WHERE bl.item_id=i.id AND bl.route_id=0) <= i.reorder_level'))) {
                $out[] = ['level' => 'warn', 'icon' => 'alert', 'text' => "$n item(s) at or below reorder level", 'url' => url('stock', ['low' => 1])];
            }
            if (Auth::can('unloading.view') && ($n = (int)DB::val("SELECT COUNT(*) FROM order_sheets WHERE status='stock_out_processed' AND deleted_at IS NULL AND order_month < ?", [date('Y-m')]))) {
                $out[] = ['level' => 'warn', 'icon' => 'truck', 'text' => "$n route sheet(s) from past months not unloaded", 'url' => url('unloading')];
            }
            if (Auth::can('unloading.approve') && ($n = (int)DB::val("SELECT COUNT(*) FROM order_sheets WHERE status='unloaded' AND deleted_at IS NULL"))) {
                $out[] = ['level' => 'info', 'icon' => 'check', 'text' => "$n unloaded sheet(s) waiting for completion", 'url' => url('unloading', ['f_status' => 'unloaded'])];
            }
        } catch (Throwable $e) {
            app_log('warning', 'notifications: ' . $e->getMessage());
        }
        return $cache = $out;
    }
}
