<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        $shopId = $this->shopId();
        $b = Tenant::branchIds();
        $in = DB::in($b);
        $today = today();
        $data = ['title' => 'Dashboard'];

        $pay = fn(string $from, string $to) => (float)DB::value(
            "SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE shop_id = ? AND branch_id IN $in AND paid_at >= ? AND paid_at < ?",
            array_merge([$shopId], $b, [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'])
        );
        $data['income_today'] = $pay($today, $today);
        $data['income_month'] = $pay(date('Y-m-01'), $today);
        $data['expenses_month'] = (float)DB::value(
            "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE shop_id = ? AND branch_id IN $in AND status = 'active' AND expense_date >= ?",
            array_merge([$shopId], $b, [date('Y-m-01')])
        );
        $data['outstanding'] = (float)DB::value(
            "SELECT COALESCE(SUM(balance),0) FROM invoices WHERE shop_id = ? AND branch_id IN $in AND status = 'active' AND balance > 0",
            array_merge([$shopId], $b)
        );
        $data['invoices_today'] = (int)DB::value(
            "SELECT COUNT(*) FROM invoices WHERE shop_id = ? AND branch_id IN $in AND invoice_date = ? AND status = 'active'",
            array_merge([$shopId], $b, [$today])
        );
        $prodBase = "FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN statuses s ON s.id = ii.status_id
                     WHERE ii.shop_id = ? AND i.branch_id IN $in AND i.status = 'active' AND ii.item_kind IN ('tailoring','custom') AND COALESCE(s.is_final,0) = 0";
        $data['in_production'] = (int)DB::value("SELECT COUNT(*) $prodBase", array_merge([$shopId], $b));
        $data['overdue_items'] = (int)DB::value("SELECT COUNT(*) $prodBase AND ii.item_date < ?", array_merge([$shopId], $b, [$today]));
        $data['due_today'] = (int)DB::value("SELECT COUNT(*) $prodBase AND ii.item_date = ?", array_merge([$shopId], $b, [$today]));
        $data['by_status'] = DB::all(
            "SELECT s.name, s.color, COUNT(*) AS n $prodBase GROUP BY s.id, s.name, s.color, s.sort_order ORDER BY s.sort_order",
            array_merge([$shopId], $b)
        );
        $rentBase = "FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id WHERE ii.shop_id = ? AND i.branch_id IN $in AND i.status = 'active' AND ii.item_kind = 'rentout'";
        $data['rent_out'] = (int)DB::value("SELECT COUNT(*) $rentBase AND ii.rental_status = 'delivered'", array_merge([$shopId], $b));
        $data['rent_overdue'] = (int)DB::value("SELECT COUNT(*) $rentBase AND ii.rental_status = 'delivered' AND ii.rent_to < ?", array_merge([$shopId], $b, [$today]));
        $data['rent_upcoming'] = DB::all(
            "SELECT ii.*, i.invoice_no, i.id AS invoice_id, c.name AS customer_name $rentBase AND ii.rental_status IN ('reserved','stitched') AND ii.rent_from BETWEEN ? AND ?
             ORDER BY ii.rent_from LIMIT 6",
            array_merge([$shopId], $b, [$today, date('Y-m-d', strtotime('+7 days'))])
        );
        $data['deliveries'] = DB::all(
            "SELECT ii.id, ii.description, ii.item_date, i.id AS invoice_id, i.invoice_no, c.name AS customer_name, s.name AS status_name, s.color AS status_color
             FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id LEFT JOIN statuses s ON s.id = ii.status_id
             WHERE ii.shop_id = ? AND i.branch_id IN $in AND i.status = 'active' AND ii.item_kind IN ('tailoring','custom') AND COALESCE(s.is_final,0) = 0
               AND ii.item_date IS NOT NULL AND ii.item_date <= ? ORDER BY ii.item_date LIMIT 8",
            array_merge([$shopId], $b, [date('Y-m-d', strtotime('+3 days'))])
        );
        $data['recent'] = DB::all(
            "SELECT i.*, c.name AS customer_name FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
             WHERE i.shop_id = ? AND i.branch_id IN $in ORDER BY i.id DESC LIMIT 8",
            array_merge([$shopId], $b)
        );
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $days[$d] = 0.0;
        }
        foreach (DB::all(
            "SELECT DATE(paid_at) AS d, SUM(amount) AS t FROM invoice_payments WHERE shop_id = ? AND branch_id IN $in AND paid_at >= ? GROUP BY DATE(paid_at)",
            array_merge([$shopId], $b, [array_key_first($days) . ' 00:00:00'])
        ) as $r) {
            if (isset($days[$r['d']])) {
                $days[$r['d']] = (float)$r['t'];
            }
        }
        $data['days'] = $days;
        $data['low_stock'] = (int)DB::value(
            "SELECT COUNT(*) FROM (
               SELECT m.id FROM materials m LEFT JOIN stock_balances sb ON sb.item_type = 'material' AND sb.item_id = m.id AND sb.branch_id IN $in
               WHERE m.shop_id = ? AND m.status = 'active' AND m.reorder_level > 0 GROUP BY m.id, m.reorder_level HAVING COALESCE(SUM(sb.qty),0) <= m.reorder_level
               UNION ALL
               SELECT r.id FROM readymade_items r LEFT JOIN stock_balances sb ON sb.item_type = 'readymade' AND sb.item_id = r.id AND sb.branch_id IN $in
               WHERE r.shop_id = ? AND r.status = 'active' AND r.reorder_level > 0 GROUP BY r.id, r.reorder_level HAVING COALESCE(SUM(sb.qty),0) <= r.reorder_level
             ) x",
            array_merge($b, [$shopId], $b, [$shopId])
        );
        $this->render('dashboard/index', $data);
    }
}
