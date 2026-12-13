<?php
declare(strict_types=1);

/**
 * Reports hub. Every report is a definition: title, group, filters, and a builder that returns
 * [sql, params, columns]. One screen shows them all with the same filter bar, totals and CSV export.
 * Column types: text, date, num (quantity), money, pct, badge.
 */
final class ReportsController
{
    private function defs(): array
    {
        $dateRange = function (string $col, array &$p): string {
            $w = '';
            if ($f = input('from')) { $w .= " AND $col>=?"; $p[] = $f . (strlen($col) > 0 && str_contains($col, '_at') ? ' 00:00:00' : ''); }
            if ($t = input('to')) { $w .= " AND $col<=?"; $p[] = $t . (str_contains($col, '_at') ? ' 23:59:59' : ''); }
            return $w;
        };
        $eq = function (string $col, string $key, array &$p): string {
            $v = input_int($key);
            if (!$v) return '';
            $p[] = $v;
            return " AND $col=?";
        };
        return [
            // ---------------- Samples
            'sample_aging' => ['Sample aging', 'Samples', ['route_id', 'status', 'rep_id'], function () use ($eq) {
                $p = [];
                $w = $eq('cs.route_id', 'route_id', $p) . $eq('cs.representative_id', 'rep_id', $p);
                if ($s = input('status')) { $w .= ' AND cs.status=?'; $p[] = $s; }
                return ["SELECT cs.customer_sample_code code, r.route_code route, CONCAT(c.customer_code,' ',c.customer_name) customer, s.sample_code sample, " . sample_status_sql('cs') . " status, cs.assigned_date,
                    DATEDIFF(CURDATE(), cs.assigned_date) age, CASE WHEN DATEDIFF(CURDATE(), cs.assigned_date)<=30 THEN '0-30' WHEN DATEDIFF(CURDATE(), cs.assigned_date)<=60 THEN '31-60' WHEN DATEDIFF(CURDATE(), cs.assigned_date)<=90 THEN '61-90' ELSE '90+' END bucket, cs.total
                    FROM customer_samples cs JOIN customers c ON c.id=cs.customer_id JOIN routes r ON r.id=cs.route_id JOIN samples s ON s.id=cs.sample_id
                    WHERE cs.is_removed=0 $w ORDER BY age DESC", $p,
                    ['code' => 'Code', 'route' => 'Route', 'customer' => 'Customer', 'sample' => 'Sample', 'status' => 'Status', 'assigned_date' => ['Assigned', 'date'], 'age' => ['Age (days)', 'num'], 'bucket' => 'Bucket', 'total' => ['Value', 'money']]];
            }],
            'sample_update' => ['Sample status updates', 'Samples', ['from', 'to', 'route_id', 'status'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('h.updated_at', $p) . $eq('cs.route_id', 'route_id', $p);
                if ($s = input('status')) { $w .= ' AND h.status=?'; $p[] = $s; }
                return ["SELECT h.updated_at, cs.customer_sample_code code, r.route_code route, CONCAT(c.customer_code,' ',c.customer_name) customer, " . sample_status_sql('h', 'previous_status', 'previous_status2') . " previous_status, " . sample_status_sql('h') . " status, h.status_date, h.remarks, IF(h.is_reversed,'yes','') reversed, u.name user
                    FROM status_history h JOIN customer_samples cs ON cs.id=h.sample_id JOIN customers c ON c.id=cs.customer_id JOIN routes r ON r.id=cs.route_id LEFT JOIN users u ON u.id=h.updated_by
                    WHERE 1=1 $w ORDER BY h.id DESC", $p,
                    ['updated_at' => ['When', 'date'], 'code' => 'Code', 'route' => 'Route', 'customer' => 'Customer', 'previous_status' => 'From', 'status' => 'To', 'status_date' => ['For date', 'date'], 'remarks' => 'Remarks', 'reversed' => 'Reversed', 'user' => 'User']];
            }],
            'sample_summary' => ['Sample summary by route and status', 'Samples', ['route_id'], function () use ($eq) {
                $p = [];
                $w = $eq('cs.route_id', 'route_id', $p);
                return ["SELECT r.route_code route, " . sample_status_sql('cs') . " status, COUNT(*) samples, SUM(cs.total) value FROM customer_samples cs JOIN routes r ON r.id=cs.route_id WHERE cs.is_removed=0 $w GROUP BY 1, 2 ORDER BY r.route_code, samples DESC", $p,
                    ['route' => 'Route', 'status' => 'Status', 'samples' => ['Samples', 'num'], 'value' => ['Value', 'money']]];
            }],
            'sample_activation' => ['Sample activation (assigned per month)', 'Samples', ['from', 'to', 'route_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('cs.assigned_date', $p) . $eq('cs.route_id', 'route_id', $p);
                return ["SELECT DATE_FORMAT(cs.assigned_date,'%Y-%m') month, r.route_code route, COALESCE(e.employee_code,'—') rep, COUNT(*) assigned, SUM(cs.is_removed) removed, SUM(cs.total) value
                    FROM customer_samples cs JOIN routes r ON r.id=cs.route_id LEFT JOIN employees e ON e.id=cs.representative_id WHERE 1=1 $w GROUP BY month, r.route_code, rep ORDER BY month DESC, route", $p,
                    ['month' => 'Month', 'route' => 'Route', 'rep' => 'Rep', 'assigned' => ['Assigned', 'num'], 'removed' => ['Removed', 'num'], 'value' => ['Value', 'money']]];
            }],
            'sample_balance' => ['Sample balance (items with customers)', 'Samples', ['route_id', 'item_id'], function () use ($eq) {
                $p = [];
                $w = $eq('cs.route_id', 'route_id', $p) . $eq('csi.item_id', 'item_id', $p);
                return ["SELECT i.item_code item, i.item_name, r.route_code route, SUM(csi.qty) qty, SUM(csi.qty*csi.price) value, COUNT(DISTINCT cs.customer_id) customers
                    FROM customer_sample_items csi JOIN customer_samples cs ON cs.id=csi.customer_sample_id JOIN items i ON i.id=csi.item_id JOIN routes r ON r.id=cs.route_id
                    WHERE cs.is_removed=0 $w GROUP BY i.id, r.id ORDER BY i.item_code, r.route_code", $p,
                    ['item' => 'Item', 'item_name' => 'Name', 'route' => 'Route', 'qty' => ['Qty with customers', 'num'], 'customers' => ['Customers', 'num'], 'value' => ['Value', 'money']]];
            }],
            'sample_log' => ['Route sample history', 'Samples', ['from', 'to', 'route_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('cs.assigned_date', $p) . $eq('cs.route_id', 'route_id', $p);
                return ["SELECT cs.assigned_date, r.route_code route, cs.customer_sample_code code, CONCAT(c.customer_code,' ',c.customer_name) customer, s.sample_code sample, " . sample_status_sql('cs') . " status, IF(cs.is_removed, CONCAT('Removed ', DATE(cs.removed_at)), 'Active') state, cs.removed_reason, cs.total
                    FROM customer_samples cs JOIN customers c ON c.id=cs.customer_id JOIN routes r ON r.id=cs.route_id JOIN samples s ON s.id=cs.sample_id WHERE 1=1 $w ORDER BY cs.id DESC", $p,
                    ['assigned_date' => ['Assigned', 'date'], 'route' => 'Route', 'code' => 'Code', 'customer' => 'Customer', 'sample' => 'Sample', 'status' => 'Status', 'state' => 'State', 'removed_reason' => 'Removal reason', 'total' => ['Value', 'money']]];
            }],
            // ---------------- Stock
            'batch_stock' => ['Batch stock', 'Stock', ['item_id', 'supplier_id', 'category_id'], function () use ($eq) {
                $p = [];
                $w = $eq('b.item_id', 'item_id', $p) . $eq('b.supplier_id', 'supplier_id', $p) . $eq('i.category_id', 'category_id', $p);
                return ["SELECT b.batch_no, i.item_code item, b.received_date, COALESCE(s.supplier_name, b.source) supplier, DATEDIFF(CURDATE(), b.received_date) age,
                    SUM(CASE WHEN bl.route_id=0 THEN bl.qty_good ELSE 0 END) warehouse, SUM(CASE WHEN bl.route_id<>0 THEN bl.qty_good ELSE 0 END) routes, SUM(bl.qty_damaged) damaged, b.landed_cost, SUM(bl.qty_good)*b.landed_cost value
                    FROM item_batches b JOIN items i ON i.id=b.item_id LEFT JOIN suppliers s ON s.id=b.supplier_id JOIN batch_locations bl ON bl.batch_id=b.id
                    WHERE b.status<>'finished' $w GROUP BY b.id HAVING (warehouse+routes+damaged)>0 ORDER BY i.item_code, b.received_date", $p,
                    ['batch_no' => 'Batch', 'item' => 'Item', 'received_date' => ['Received', 'date'], 'supplier' => 'Supplier', 'age' => ['Age', 'num'], 'warehouse' => ['Warehouse', 'num'], 'routes' => ['Routes', 'num'], 'damaged' => ['Damaged', 'num'], 'landed_cost' => ['Landed cost', 'money', 'items.price'], 'value' => ['Value', 'money', 'items.price']]];
            }],
            'batch_price_list' => ['Batch price list', 'Stock', ['item_id', 'category_id'], function () use ($eq) {
                $p = [];
                $w = $eq('b.item_id', 'item_id', $p) . $eq('i.category_id', 'category_id', $p);
                return ["SELECT i.item_code item, i.item_name, b.batch_no, b.received_date, b.purchase_price, b.landed_cost, b.assortment_price, b.ready_cash_price,
                    ROUND((b.assortment_price-b.landed_cost)/NULLIF(b.landed_cost,0)*100,1) margin FROM item_batches b JOIN items i ON i.id=b.item_id WHERE b.status='open' $w ORDER BY i.item_code, b.received_date", $p,
                    ['item' => 'Item', 'item_name' => 'Name', 'batch_no' => 'Batch', 'received_date' => ['Received', 'date'], 'purchase_price' => ['Purchase', 'money', 'items.price'], 'landed_cost' => ['Landed', 'money', 'items.price'], 'assortment_price' => ['Assortment', 'money'], 'ready_cash_price' => ['Ready cash', 'money'], 'margin' => ['Margin %', 'pct', 'items.price']]];
            }],
            'fifo_valuation' => ['FIFO stock valuation', 'Stock', ['category_id'], function () use ($eq) {
                $p = [];
                $w = $eq('i.category_id', 'category_id', $p);
                return ["SELECT c.name category, i.item_code item, i.item_name, SUM(bl.qty_good) qty, SUM(bl.qty_good*b.landed_cost) cost_value, SUM(bl.qty_good*b.assortment_price) sale_value
                    FROM batch_locations bl JOIN item_batches b ON b.id=bl.batch_id JOIN items i ON i.id=bl.item_id JOIN categories c ON c.id=i.category_id WHERE bl.qty_good>0 $w GROUP BY i.id ORDER BY c.name, i.item_code", $p,
                    ['category' => 'Category', 'item' => 'Item', 'item_name' => 'Name', 'qty' => ['Good qty', 'num'], 'cost_value' => ['Cost value (FIFO batches)', 'money', 'items.price'], 'sale_value' => ['Sale value', 'money']]];
            }],
            'item_movement' => ['Item movement summary', 'Stock', ['from', 'to', 'item_id', 'category_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('m.moved_at', $p) . $eq('m.item_id', 'item_id', $p) . $eq('i.category_id', 'category_id', $p);
                return ["SELECT i.item_code item, i.item_name, m.movement_type type, SUM(m.qty_in) qty_in, SUM(m.qty_out) qty_out, COUNT(*) moves
                    FROM item_movements m JOIN items i ON i.id=m.item_id WHERE 1=1 $w GROUP BY i.id, m.movement_type ORDER BY i.item_code, m.movement_type", $p,
                    ['item' => 'Item', 'item_name' => 'Name', 'type' => 'Movement', 'qty_in' => ['In', 'num'], 'qty_out' => ['Out', 'num'], 'moves' => ['Entries', 'num']]];
            }],
            'route_stock' => ['Stock on routes', 'Stock', ['route_id', 'item_id'], function () use ($eq) {
                $p = [];
                $w = $eq('bl.route_id', 'route_id', $p) . $eq('bl.item_id', 'item_id', $p);
                return ["SELECT r.route_code route, i.item_code item, i.item_name, SUM(bl.qty_good) good, SUM(bl.qty_damaged) damaged FROM batch_locations bl JOIN routes r ON r.id=bl.route_id JOIN items i ON i.id=bl.item_id
                    WHERE bl.route_id<>0 $w GROUP BY bl.route_id, bl.item_id HAVING (good+damaged)>0 ORDER BY r.route_code, i.item_code", $p,
                    ['route' => 'Route', 'item' => 'Item', 'item_name' => 'Name', 'good' => ['Good', 'num'], 'damaged' => ['Damaged', 'num']]];
            }],
            // ---------------- Loading
            'loading' => ['Order sheet / loading', 'Loading', ['month', 'route_id', 'item_id'], function () use ($eq) {
                $p = [];
                $w = $eq('os.route_id', 'route_id', $p) . $eq('osi.item_id', 'item_id', $p);
                if ($m = input('month')) { $w .= ' AND os.order_month=?'; $p[] = $m; }
                return ["SELECT os.order_sheet_no sheet, os.order_month month, r.route_code route, os.status, i.item_code item, osi.order_qty, osi.sample_qty, osi.loading_qty
                    FROM order_sheet_items osi JOIN order_sheets os ON os.id=osi.order_sheet_id JOIN routes r ON r.id=os.route_id JOIN items i ON i.id=osi.item_id
                    WHERE os.deleted_at IS NULL $w ORDER BY os.order_month DESC, r.route_code, i.item_code", $p,
                    ['sheet' => 'Sheet', 'month' => 'Month', 'route' => 'Route', 'status' => ['Status', 'badge'], 'item' => 'Item', 'order_qty' => ['Order', 'num'], 'sample_qty' => ['Sample', 'num'], 'loading_qty' => ['Loading', 'num']]];
            }],
            'unloading_variance' => ['Unloading variance', 'Loading', ['month', 'route_id'], function () use ($eq) {
                $p = [];
                $w = $eq('os.route_id', 'route_id', $p);
                if ($m = input('month')) { $w .= ' AND os.order_month=?'; $p[] = $m; }
                return ["SELECT os.order_sheet_no sheet, os.order_month month, r.route_code route, SUM(osi.loading_qty) loading, SUM(osi.route_balance_qty) route_balance, SUM(osi.unloading_qty) unloaded,
                    SUM(osi.damaged_qty) damaged, SUM(osi.remain_qty) remaining, SUM(osi.loading_qty)-SUM(osi.unloading_qty)-SUM(osi.damaged_qty) moved_out,
                    ROUND(SUM(osi.damaged_qty)/NULLIF(SUM(osi.route_balance_qty),0)*100,2) damage_pct
                    FROM order_sheet_items osi JOIN order_sheets os ON os.id=osi.order_sheet_id JOIN routes r ON r.id=os.route_id
                    WHERE os.deleted_at IS NULL AND os.status IN ('unloaded','completed') $w GROUP BY os.id ORDER BY os.order_month DESC, r.route_code", $p,
                    ['sheet' => 'Sheet', 'month' => 'Month', 'route' => 'Route', 'loading' => ['Loaded', 'num'], 'route_balance' => ['Route balance', 'num'], 'unloaded' => ['Unloaded', 'num'], 'damaged' => ['Damaged', 'num'], 'remaining' => ['Remaining', 'num'], 'moved_out' => ['Placed / sold', 'num'], 'damage_pct' => ['Damage %', 'pct']]];
            }],
            // ---------------- Purchasing
            'grn_register' => ['GRN register', 'Purchasing', ['from', 'to', 'supplier_id', 'status'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('g.grn_date', $p) . $eq('g.supplier_id', 'supplier_id', $p);
                if ($s = input('status')) { $w .= ' AND g.status=?'; $p[] = $s; }
                return ["SELECT g.grn_no, g.grn_date, s.supplier_name supplier, g.supplier_invoice_no invoice, g.gross_amount, g.discount_amount, g.tax_amount, g.other_charges, g.net_amount, g.paid_amount, g.balance_amount, g.status, g.payment_status
                    FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.deleted_at IS NULL $w ORDER BY g.grn_date DESC, g.id DESC", $p,
                    ['grn_no' => 'GRN', 'grn_date' => ['Date', 'date'], 'supplier' => 'Supplier', 'invoice' => 'Invoice', 'gross_amount' => ['Gross', 'money'], 'discount_amount' => ['Discount', 'money'], 'tax_amount' => ['Tax', 'money'], 'other_charges' => ['Charges', 'money'], 'net_amount' => ['Net', 'money'], 'paid_amount' => ['Paid', 'money'], 'balance_amount' => ['Balance', 'money'], 'status' => ['Status', 'badge'], 'payment_status' => ['Payment', 'badge']]];
            }, 'grn.view'],
            'purchases_by_supplier' => ['Purchases by supplier', 'Purchasing', ['from', 'to'], function () use ($dateRange) {
                $p = [];
                $w = $dateRange('g.grn_date', $p);
                return ["SELECT s.supplier_code code, s.supplier_name supplier, COUNT(*) grns, SUM(g.net_amount) purchases, SUM(g.paid_amount) paid, SUM(g.balance_amount) balance
                    FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.status='posted' AND g.deleted_at IS NULL $w GROUP BY s.id ORDER BY purchases DESC", $p,
                    ['code' => 'Code', 'supplier' => 'Supplier', 'grns' => ['GRNs', 'num'], 'purchases' => ['Purchases', 'money'], 'paid' => ['Paid', 'money'], 'balance' => ['Balance', 'money']]];
            }, 'grn.view'],
            'purchases_by_item' => ['Purchases by item', 'Purchasing', ['from', 'to', 'supplier_id', 'category_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('g.grn_date', $p) . $eq('g.supplier_id', 'supplier_id', $p) . $eq('i.category_id', 'category_id', $p);
                return ["SELECT i.item_code item, i.item_name, SUM(gi.qty) qty, SUM(gi.free_qty) free_qty, SUM(gi.line_total) amount, ROUND(SUM(gi.line_total)/NULLIF(SUM(gi.qty),0),2) avg_price, MIN(gi.purchase_price) min_price, MAX(gi.purchase_price) max_price
                    FROM grn_items gi JOIN grns g ON g.id=gi.grn_id JOIN items i ON i.id=gi.item_id WHERE g.status='posted' AND g.deleted_at IS NULL $w GROUP BY i.id ORDER BY amount DESC", $p,
                    ['item' => 'Item', 'item_name' => 'Name', 'qty' => ['Qty', 'num'], 'free_qty' => ['Free', 'num'], 'amount' => ['Amount', 'money'], 'avg_price' => ['Avg price', 'money'], 'min_price' => ['Min', 'money'], 'max_price' => ['Max', 'money']]];
            }, 'grn.view'],
            'supplier_outstanding' => ['Supplier outstanding', 'Purchasing', ['supplier_id'], function () use ($eq) {
                $p = [];
                $w = $eq('s.id', 'supplier_id', $p);
                return ["SELECT s.supplier_code code, s.supplier_name supplier, s.credit_limit,
                    COALESCE((SELECT balance_after FROM supplier_ledger WHERE supplier_id=s.id ORDER BY id DESC LIMIT 1),0) balance,
                    (SELECT COUNT(*) FROM grns WHERE supplier_id=s.id AND status='posted' AND balance_amount>0) open_grns,
                    (SELECT MIN(due_date) FROM grns WHERE supplier_id=s.id AND status='posted' AND balance_amount>0) oldest_due
                    FROM suppliers s WHERE s.deleted_at IS NULL $w HAVING balance<>0 ORDER BY balance DESC", $p,
                    ['code' => 'Code', 'supplier' => 'Supplier', 'credit_limit' => ['Credit limit', 'money'], 'open_grns' => ['Open GRNs', 'num'], 'oldest_due' => ['Oldest due', 'date'], 'balance' => ['Balance', 'money']]];
            }, 'supplier_ledger.view'],
            'supplier_ageing' => ['Supplier ageing (by due date)', 'Purchasing', ['supplier_id'], function () use ($eq) {
                $p = [];
                $w = $eq('g.supplier_id', 'supplier_id', $p);
                $d = 'DATEDIFF(CURDATE(), g.due_date)';
                return ["SELECT s.supplier_name supplier, SUM(CASE WHEN $d<=0 THEN g.balance_amount ELSE 0 END) not_due, SUM(CASE WHEN $d BETWEEN 1 AND 30 THEN g.balance_amount ELSE 0 END) d1_30,
                    SUM(CASE WHEN $d BETWEEN 31 AND 60 THEN g.balance_amount ELSE 0 END) d31_60, SUM(CASE WHEN $d BETWEEN 61 AND 90 THEN g.balance_amount ELSE 0 END) d61_90,
                    SUM(CASE WHEN $d>90 THEN g.balance_amount ELSE 0 END) d90, SUM(g.balance_amount) total
                    FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.status='posted' AND g.deleted_at IS NULL AND g.balance_amount>0 $w GROUP BY s.id ORDER BY total DESC", $p,
                    ['supplier' => 'Supplier', 'not_due' => ['Not due', 'money'], 'd1_30' => ['1–30 days', 'money'], 'd31_60' => ['31–60', 'money'], 'd61_90' => ['61–90', 'money'], 'd90' => ['90+', 'money'], 'total' => ['Total', 'money']]];
            }, 'supplier_ledger.view'],
            'supplier_ledger' => ['Supplier ledger', 'Purchasing', ['supplier_id', 'from', 'to'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $eq('l.supplier_id', 'supplier_id', $p) . $dateRange('l.entry_date', $p);
                return ["SELECT l.entry_date, s.supplier_name supplier, l.entry_type type, l.reference_no ref, l.remarks, l.debit, l.credit, l.balance_after balance
                    FROM supplier_ledger l JOIN suppliers s ON s.id=l.supplier_id WHERE 1=1 $w ORDER BY l.supplier_id, l.id", $p,
                    ['entry_date' => ['Date', 'date'], 'supplier' => 'Supplier', 'type' => 'Type', 'ref' => 'Reference', 'remarks' => 'Remarks', 'debit' => ['Debit', 'money'], 'credit' => ['Credit', 'money'], 'balance' => ['Balance', 'money', null, false]]];
            }, 'supplier_ledger.view'],
            'payments' => ['Supplier payments', 'Purchasing', ['from', 'to', 'supplier_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('sp.payment_date', $p) . $eq('sp.supplier_id', 'supplier_id', $p);
                return ["SELECT sp.payment_no, sp.payment_date, s.supplier_name supplier, sp.method, sp.cheque_no, sp.bank, sp.amount, sp.status FROM supplier_payments sp JOIN suppliers s ON s.id=sp.supplier_id WHERE 1=1 $w ORDER BY sp.payment_date DESC, sp.id DESC", $p,
                    ['payment_no' => 'Payment', 'payment_date' => ['Date', 'date'], 'supplier' => 'Supplier', 'method' => 'Method', 'cheque_no' => 'Cheque', 'bank' => 'Bank', 'amount' => ['Amount', 'money'], 'status' => ['Status', 'badge']]];
            }, 'supplier_payments.view'],
            'returns' => ['Supplier returns', 'Purchasing', ['from', 'to', 'supplier_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('sr.return_date', $p) . $eq('sr.supplier_id', 'supplier_id', $p);
                return ["SELECT sr.return_no, sr.return_date, s.supplier_name supplier, i.item_code item, b.batch_no, sri.condition_status cond, sri.qty, sri.purchase_price, sri.qty*sri.purchase_price amount, sr.reason, sr.status
                    FROM supplier_return_items sri JOIN supplier_returns sr ON sr.id=sri.return_id JOIN suppliers s ON s.id=sr.supplier_id JOIN items i ON i.id=sri.item_id LEFT JOIN item_batches b ON b.id=sri.batch_id
                    WHERE 1=1 $w ORDER BY sr.return_date DESC, sr.id DESC", $p,
                    ['return_no' => 'Return', 'return_date' => ['Date', 'date'], 'supplier' => 'Supplier', 'item' => 'Item', 'batch_no' => 'Batch', 'cond' => 'Condition', 'qty' => ['Qty', 'num'], 'purchase_price' => ['Price', 'money'], 'amount' => ['Amount', 'money'], 'reason' => 'Reason', 'status' => ['Status', 'badge']]];
            }, 'supplier_returns.view'],
            'price_variance' => ['Purchase price variance', 'Purchasing', ['from', 'to', 'supplier_id', 'item_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('g.grn_date', $p) . $eq('g.supplier_id', 'supplier_id', $p) . $eq('gi.item_id', 'item_id', $p);
                return ["SELECT g.grn_date, g.grn_no, s.supplier_name supplier, i.item_code item, gi.last_purchase_price old_price, gi.purchase_price new_price, gi.purchase_price-gi.last_purchase_price diff,
                    ROUND((gi.purchase_price-gi.last_purchase_price)/NULLIF(gi.last_purchase_price,0)*100,2) pct, gi.qty
                    FROM grn_items gi JOIN grns g ON g.id=gi.grn_id JOIN suppliers s ON s.id=g.supplier_id JOIN items i ON i.id=gi.item_id
                    WHERE g.status='posted' AND g.deleted_at IS NULL AND gi.last_purchase_price>0 AND gi.purchase_price<>gi.last_purchase_price $w ORDER BY ABS(pct) DESC", $p,
                    ['grn_date' => ['Date', 'date'], 'grn_no' => 'GRN', 'supplier' => 'Supplier', 'item' => 'Item', 'old_price' => ['Last price', 'money', null, false], 'new_price' => ['New price', 'money', null, false], 'diff' => ['Diff', 'money', null, false], 'pct' => ['Change %', 'pct'], 'qty' => ['Qty', 'num']]];
            }, 'items.price'],
            // ---------------- Users
            'user_activity' => ['User activity', 'System', ['from', 'to', 'user_id'], function () use ($eq, $dateRange) {
                $p = [];
                $w = $dateRange('a.created_at', $p) . $eq('a.causer_id', 'user_id', $p);
                return ["SELECT u.name user, a.log_name area, COUNT(*) actions, MIN(a.created_at) first_at, MAX(a.created_at) last_at FROM activity_log a JOIN users u ON u.id=a.causer_id WHERE 1=1 $w GROUP BY u.id, a.log_name ORDER BY u.name, actions DESC", $p,
                    ['user' => 'User', 'area' => 'Area', 'actions' => ['Actions', 'num'], 'first_at' => ['First', 'date'], 'last_at' => ['Last', 'date']]];
            }, 'audit_log.view'],
        ];
    }

    /** Pages that already exist elsewhere, shown on the hub. */
    private function links(): array
    {
        return [
            ['Stock', 'Stock balance', 'stock', 'stock_ledger.view'],
            ['Stock', 'Stock ledger (item in / out log)', 'movements', 'item_movements.view'],
            ['Stock', 'Item stock card', 'items', 'items.view'],
            ['Stock', 'Price change log', 'price-log', 'price_log.view'],
            ['Samples', 'Assigned samples list', 'assigned-samples', 'sample_assign.view'],
            ['System', 'Audit log', 'audit', 'audit_log.view'],
        ];
    }

    public function index(): void
    {
        Auth::authorize('reports.view');
        $groups = [];
        foreach ($this->defs() as $k => $d) {
            if (isset($d[4]) && !Auth::can($d[4])) continue;
            $groups[$d[1]][] = ['title' => $d[0], 'url' => url('reports/view', ['k' => $k])];
        }
        foreach ($this->links() as [$g, $t, $r, $perm]) {
            if (Auth::can($perm)) $groups[$g][] = ['title' => $t, 'url' => url($r), 'link' => true];
        }
        view('reports/index', ['groups' => $groups, 'title' => 'Reports']);
    }

    public function view(): void
    {
        Auth::authorize('reports.view');
        $k = (string)input('k');
        $defs = $this->defs();
        if (!isset($defs[$k])) abort(404);
        $d = $defs[$k];
        if (isset($d[4])) Auth::authorize($d[4]);
        [$sql, $p, $cols] = ($d[3])();
        // normalise columns and drop price columns the user may not see
        $columns = [];
        foreach ($cols as $key => $c) {
            $c = is_array($c) ? $c : [$c, 'text'];
            if (!empty($c[2]) && !Auth::can($c[2])) continue;
            $columns[$key] = ['label' => $c[0], 'type' => $c[1] ?? 'text', 'sum' => $c[3] ?? in_array($c[1] ?? 'text', ['num', 'money'], true)];
        }
        if (input('export')) {
            Auth::authorize('reports.export');
            audit("Exported report {$d[0]}", 'reports', null, ['k' => $k, 'filters' => query_except(['r', 'k', 'export'])]);
            csv_download($k . '_' . date('Ymd') . '.csv', array_column($columns, 'label'), array_map(fn($r) => array_map(fn($key) => $r[$key], array_keys($columns)), DB::all($sql, $p)));
        }
        $all = DB::all($sql, $p);
        $tot = [];
        foreach ($columns as $key => $c) if ($c['sum']) $tot[$key] = array_sum(array_map(fn($r) => (float)$r[$key], $all));
        $per = in_array(input_int('per', 100), [25, 50, 100], true) ? input_int('per', 100) : 100;
        $pg = max(1, input_int('page', 1));
        $page = ['rows' => array_slice($all, ($pg - 1) * $per, $per), 'total' => count($all), 'page' => $pg, 'per_page' => $per, 'pages' => max(1, (int)ceil(count($all) / $per))];
        view('reports/view', ['k' => $k, 'def' => $d, 'columns' => $columns, 'page' => $page, 'tot' => $tot, 'title' => $d[0]]);
    }
}
