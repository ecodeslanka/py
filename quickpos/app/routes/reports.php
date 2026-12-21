<?php
// Dashboard, sales, profit, stock log & stock balance reports.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function date_range(): array
{
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', in_str('from')) ? in_str('from') : date('Y-m-d');
    $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', in_str('to')) ? in_str('to') : $from;
    if ($to < $from) [$from, $to] = [$to, $from];
    return [$from, $to];
}

return [
    'reports/dashboard' => function () {
        auth();
        $sid = shop_id();
        $today = date('Y-m-d');
        $base = 'FROM sales WHERE shop_id = ? AND status = "completed"';
        $t = row("SELECT COUNT(*) AS bills, COALESCE(SUM(total),0) AS sales, COALESCE(SUM(total - cost_total),0) AS profit $base AND DATE(sold_at) = ?", [$sid, $today]);
        $m = row("SELECT COALESCE(SUM(total),0) AS sales, COALESCE(SUM(total - cost_total),0) AS profit $base AND sold_at >= ?", [$sid, date('Y-m-01')]);
        $days = rows("SELECT DATE(sold_at) AS d, SUM(total) AS total $base AND sold_at >= ? GROUP BY DATE(sold_at)", [$sid, date('Y-m-d', strtotime('-6 days'))]);
        $byDay = array_column($days, 'total', 'd');
        $chart = [];
        for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $chart[] = ['date' => $d, 'total' => money($byDay[$d] ?? 0)]; }
        $out = [
            'today' => ['bills' => (int)$t['bills'], 'sales' => money($t['sales'])],
            'month' => ['sales' => money($m['sales'])],
            'chart' => $chart,
            'low_stock' => (int)val('SELECT COUNT(*) FROM items WHERE shop_id = ? AND active = 1 AND stock_qty <= reorder_level', [$sid]),
            'items' => (int)val('SELECT COUNT(*) FROM items WHERE shop_id = ? AND active = 1', [$sid]),
            'credit_due' => money(val('SELECT COALESCE(SUM(credit_balance),0) FROM customers WHERE shop_id = ? AND credit_balance > 0', [$sid])),
        ];
        if (can('profit')) {
            $exp = (float)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE shop_id = ? AND expense_date = ?', [$sid, $today]);
            $mexp = (float)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE shop_id = ? AND expense_date >= ?', [$sid, date('Y-m-01')]);
            $out['today']['profit'] = money($t['profit']);
            $out['today']['expenses'] = money($exp);
            $out['month']['profit'] = money($m['profit']);
            $out['month']['net'] = money($m['profit'] - $mexp);
        }
        return $out;
    },

    'reports/sales' => function () {
        need('reports');
        $sid = shop_id();
        [$from, $to] = date_range();
        $p = [$sid, $from, $to];
        $w = 's.shop_id = ? AND s.status = "completed" AND DATE(s.sold_at) BETWEEN ? AND ?';
        $sum = row("SELECT COUNT(*) AS bills, COALESCE(SUM(subtotal),0) AS subtotal, COALESCE(SUM(discount),0) AS discount, COALESCE(SUM(total),0) AS total FROM sales s WHERE $w", $p);
        return [
            'from' => $from, 'to' => $to,
            'summary' => $sum,
            'by_payment' => rows("SELECT sp.method, SUM(sp.amount) AS total, COUNT(DISTINCT s.id) AS bills FROM sale_payments sp JOIN sales s ON s.id = sp.sale_id WHERE $w GROUP BY sp.method ORDER BY total DESC", $p),
            'by_day' => rows("SELECT DATE(s.sold_at) AS d, COUNT(*) AS bills, SUM(s.total) AS total FROM sales s WHERE $w GROUP BY DATE(s.sold_at) ORDER BY d", $p),
            'by_cashier' => rows("SELECT COALESCE(u.name,'-') AS name, COUNT(*) AS bills, SUM(s.total) AS total FROM sales s LEFT JOIN users u ON u.id = s.user_id WHERE $w GROUP BY s.user_id ORDER BY total DESC", $p),
            'top_items' => rows("SELECT si.item_id, si.name, si.name_si, SUM(si.qty) AS qty, SUM(si.line_total) AS total FROM sale_items si JOIN sales s ON s.id = si.sale_id
                                 WHERE $w GROUP BY si.item_id, si.name, si.name_si ORDER BY total DESC LIMIT 20", $p),
            'credit_collected' => money(val('SELECT COALESCE(SUM(amount),0) FROM customer_payments WHERE shop_id = ? AND DATE(created_at) BETWEEN ? AND ?', $p)),
            'void_count' => (int)val('SELECT COUNT(*) FROM sales s WHERE s.shop_id = ? AND s.status = "void" AND DATE(s.sold_at) BETWEEN ? AND ?', $p),
        ];
    },

    'reports/profit' => function () {
        need('profit');
        $sid = shop_id();
        [$from, $to] = date_range();
        $p = [$sid, $from, $to];
        $w = 's.shop_id = ? AND s.status = "completed" AND DATE(s.sold_at) BETWEEN ? AND ?';
        $s = row("SELECT COUNT(*) AS bills, COALESCE(SUM(total),0) AS revenue, COALESCE(SUM(cost_total),0) AS cost, COALESCE(SUM(discount),0) AS discount FROM sales s WHERE $w", $p);
        $exp = (float)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE shop_id = ? AND expense_date BETWEEN ? AND ?', $p);
        $gross = (float)$s['revenue'] - (float)$s['cost'];
        $expDays = array_column(rows('SELECT expense_date AS d, SUM(amount) AS e FROM expenses WHERE shop_id = ? AND expense_date BETWEEN ? AND ? GROUP BY expense_date', $p), 'e', 'd');
        $days = rows("SELECT DATE(s.sold_at) AS d, SUM(s.total) AS revenue, SUM(s.cost_total) AS cost FROM sales s WHERE $w GROUP BY DATE(s.sold_at)", $p);
        $byDay = [];
        foreach ($days as $d) $byDay[$d['d']] = ['d' => $d['d'], 'revenue' => money($d['revenue']), 'cost' => money($d['cost']), 'expenses' => 0];
        foreach ($expDays as $d => $e) { $byDay[$d] = $byDay[$d] ?? ['d' => $d, 'revenue' => 0, 'cost' => 0, 'expenses' => 0]; $byDay[$d]['expenses'] = money($e); }
        ksort($byDay);
        foreach ($byDay as &$d) { $d['gross'] = money($d['revenue'] - $d['cost']); $d['net'] = money($d['gross'] - $d['expenses']); }
        unset($d);
        return [
            'from' => $from, 'to' => $to,
            'bills' => (int)$s['bills'],
            'revenue' => money($s['revenue']), 'cost' => money($s['cost']), 'discount' => money($s['discount']),
            'gross_profit' => money($gross),
            'margin' => (float)$s['revenue'] > 0 ? round($gross / (float)$s['revenue'] * 100, 1) : 0,
            'expenses' => money($exp),
            'net_profit' => money($gross - $exp),
            'by_day' => array_values($byDay),
            'expense_by_category' => rows('SELECT category, SUM(amount) AS total FROM expenses WHERE shop_id = ? AND expense_date BETWEEN ? AND ? GROUP BY category ORDER BY total DESC', $p),
            'by_item' => rows("SELECT si.name, SUM(si.qty) AS qty, SUM(si.line_total) AS revenue, SUM(si.qty * si.cost_price) AS cost,
                                  SUM(si.line_total) - SUM(si.qty * si.cost_price) AS profit
                               FROM sale_items si JOIN sales s ON s.id = si.sale_id WHERE $w GROUP BY si.item_id, si.name ORDER BY profit DESC LIMIT 30", $p),
        ];
    },

    'reports/stock-log' => function () {
        need_any(['reports', 'stock_adjust', 'grn']);
        $sid = shop_id();
        [$from, $to] = date_range();
        $w = 'l.shop_id = ? AND DATE(l.created_at) BETWEEN ? AND ?';
        $p = [$sid, $from, $to];
        if (in_int('item_id')) { $w .= ' AND l.item_id = ?'; $p[] = in_int('item_id'); }
        if (in_str('type') !== '') { $w .= ' AND l.type = ?'; $p[] = strtoupper(in_str('type')); }
        $rowsOut = rows("SELECT l.id, l.created_at, l.type, l.qty_in, l.qty_out, l.balance, l.description, l.ref_type, l.ref_id,
                                i.name, i.name_si, i.code, i.unit, b.batch_no, u.name AS user_name
                         FROM stock_logs l JOIN items i ON i.id = l.item_id LEFT JOIN batches b ON b.id = l.batch_id LEFT JOIN users u ON u.id = l.user_id
                         WHERE $w ORDER BY l.id DESC LIMIT 1000", $p);
        $summary = rows("SELECT l.type, SUM(l.qty_in) AS qty_in, SUM(l.qty_out) AS qty_out, COUNT(*) AS entries FROM stock_logs l WHERE $w GROUP BY l.type ORDER BY l.type", $p);
        $opening = null;
        if (in_int('item_id')) {
            $opening = (float)val('SELECT COALESCE(SUM(qty_in - qty_out),0) FROM stock_logs WHERE shop_id = ? AND item_id = ? AND created_at < ?', [$sid, in_int('item_id'), $from . ' 00:00:00']);
        }
        return ['from' => $from, 'to' => $to, 'rows' => $rowsOut, 'summary' => $summary, 'opening' => $opening];
    },

    'reports/stock-balance' => function () {
        need_any(['reports', 'stock_adjust', 'grn']);
        $sid = shop_id();
        $w = 'i.shop_id = ? AND i.active = 1';
        $p = [$sid];
        if (in_str('filter') === 'low') $w .= ' AND i.stock_qty <= i.reorder_level';
        if (in_str('filter') === 'negative') $w .= ' AND i.stock_qty < 0';
        if (in_str('category') !== '') { $w .= ' AND i.category = ?'; $p[] = in_str('category'); }
        $items = rows("SELECT i.id, i.code, i.name, i.name_si, i.category, i.unit, i.stock_qty, i.reorder_level, i.our_price,
                         (SELECT COALESCE(SUM(b.qty * b.cost_price),0) FROM batches b WHERE b.item_id = i.id AND b.qty > 0) AS cost_value,
                         (SELECT COALESCE(SUM(b.qty * b.our_price),0) FROM batches b WHERE b.item_id = i.id AND b.qty > 0) AS sell_value
                       FROM items i WHERE $w ORDER BY i.name LIMIT 3000", $p);
        $showCost = can('profit');
        $tc = 0; $ts = 0;
        foreach ($items as &$it) { $tc += $it['cost_value']; $ts += $it['sell_value']; if (!$showCost) unset($it['cost_value']); }
        unset($it);
        return ['items' => $items, 'total_sell_value' => money($ts)] + ($showCost ? ['total_cost_value' => money($tc)] : []);
    },
];
