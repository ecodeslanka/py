<?php
declare(strict_types=1);

final class ProductionController extends Controller
{
    public function index(): void
    {
        $this->authorize('orders.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $where = "ii.shop_id = ? AND i.branch_id IN " . DB::in($b) . " AND i.status = 'active' AND ii.item_kind IN ('tailoring','custom')";
        $params = array_merge([$shopId], $b);
        $statusId = input_int('status_id');
        if ($statusId) {
            $where .= ' AND ii.status_id = ?';
            $params[] = $statusId;
        } elseif (input('show') !== 'all') {
            $where .= ' AND COALESCE(s.is_final,0) = 0';
        }
        if ($w = input_int('worker_id')) {
            $where .= ' AND (ii.tailor_id = ? OR ii.cutter_id = ?)';
            array_push($params, $w, $w);
        }
        if (input('unassigned') === '1') {
            $where .= ' AND ii.tailor_id IS NULL';
        }
        if ($from = input_date('from')) {
            $where .= ' AND ii.item_date >= ?';
            $params[] = $from;
        }
        if ($to = input_date('to')) {
            $where .= ' AND ii.item_date <= ?';
            $params[] = $to;
        }
        if (input('overdue') === '1') {
            $where .= ' AND ii.item_date < ?';
            $params[] = today();
        }
        if ($type = (string)input('type', '')) {
            if (in_array($type, InvoiceService::TAILORING_TYPES, true)) {
                $where .= ' AND i.invoice_type = ?';
                $params[] = $type;
            }
        }
        $q = trim((string)input('q', ''));
        if ($q !== '') {
            $where .= ' AND (i.invoice_no LIKE ? OR c.name LIKE ? OR ii.description LIKE ?)';
            $like = "%$q%";
            array_push($params, $like, $like, $like);
        }
        $base = "FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id
                 LEFT JOIN statuses s ON s.id = ii.status_id JOIN branches b ON b.id = i.branch_id
                 LEFT JOIN shop_users ts ON ts.id = ii.tailor_id LEFT JOIN users tu ON tu.id = ts.user_id
                 LEFT JOIN shop_users cs ON cs.id = ii.cutter_id LEFT JOIN users cu ON cu.id = cs.user_id
                 WHERE $where";
        $p = paginate((int)DB::value("SELECT COUNT(*) $base", $params), 40);
        $rows = DB::all("SELECT ii.*, i.invoice_no, i.invoice_type, i.id AS invoice_id, c.name AS customer_name, c.mobile, s.name AS status_name, s.color AS status_color,
                                b.name AS branch_name, tu.name AS tailor_name, cu.name AS cutter_name
                         $base ORDER BY (ii.item_date IS NULL), ii.item_date, ii.id LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        $counts = DB::all("SELECT s.id, s.name, s.color, COUNT(ii.id) AS n FROM statuses s
                           LEFT JOIN invoice_items ii ON ii.status_id = s.id AND ii.item_kind IN ('tailoring','custom')
                             AND ii.invoice_id IN (SELECT id FROM invoices WHERE shop_id = ? AND status = 'active' AND branch_id IN " . DB::in($b) . ")
                           WHERE s.shop_id = ? AND s.status = 'active' GROUP BY s.id, s.name, s.color, s.sort_order ORDER BY s.sort_order",
            array_merge([$shopId], $b, [$shopId]));
        $this->render('production/index', [
            'title' => 'Production Queue', 'rows' => $rows, 'p' => $p, 'f' => $_GET, 'counts' => $counts,
            'statuses' => ProductionService::statuses($shopId), 'workers' => ProductionService::workers($shopId),
        ]);
    }

    public function status(): void
    {
        $this->requirePost();
        $this->authorize('orders.status');
        $num = fn($k) => ($v = input($k)) === null || $v === '' ? null : round((float)$v, 2);
        ProductionService::change(
            input_int('item_id'), input_int('status_id'),
            input_int('tailor_id') ?: null, input_int('cutter_id') ?: null,
            $num('tailor_amount'), $num('cutter_amount'), trim((string)input('notes', ''))
        );
        flash('success', 'Item status updated.');
        $this->goBack();
    }

    public function bulk(): void
    {
        $this->requirePost();
        $this->authorize('orders.status');
        $ids = array_map('intval', (array)($_POST['items'] ?? []));
        $statusId = input_int('status_id');
        if (!$ids || !$statusId) {
            throw new DomainException('Select items and a status.');
        }
        $done = 0;
        $errors = [];
        foreach ($ids as $id) {
            $item = DB::one('SELECT tailor_id, cutter_id, tailor_amount, cutter_amount FROM invoice_items WHERE id = ? AND shop_id = ?', [$id, $this->shopId()]);
            if (!$item) {
                continue;
            }
            try {
                ProductionService::change($id, $statusId, $item['tailor_id'] ? (int)$item['tailor_id'] : null, $item['cutter_id'] ? (int)$item['cutter_id'] : null,
                    (float)$item['tailor_amount'], (float)$item['cutter_amount'], 'Bulk update');
                $done++;
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        flash($done ? 'success' : 'warning', $done . ' item(s) updated.');
        if ($errors) {
            flash('error', implode(' ', array_unique(array_slice($errors, 0, 3))));
        }
        $this->goBack();
    }
}
