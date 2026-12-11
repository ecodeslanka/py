<?php
declare(strict_types=1);

final class ReportsController extends Controller
{
    public function index(): void
    {
        $this->authorize('reports.view');
        $this->daily();
    }

    /** Daily Transaction Summary: income from receipts (not invoice face value), staff payments and expenses. */
    public function daily(): void
    {
        $this->authorize('reports.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $in = DB::in($b);
        $from = input_date('from', today());
        $to = input_date('to', $from);
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $range = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $receipts = DB::all(
            "SELECT p.*, i.invoice_no, i.invoice_type, c.name AS customer_name, b.name AS branch_name
             FROM invoice_payments p JOIN invoices i ON i.id = p.invoice_id LEFT JOIN customers c ON c.id = i.customer_id JOIN branches b ON b.id = p.branch_id
             WHERE p.shop_id = ? AND p.branch_id IN $in AND p.paid_at BETWEEN ? AND ? ORDER BY p.paid_at",
            array_merge([$shopId], $b, $range)
        );
        $byType = array_fill_keys(array_keys(InvoiceService::TYPES), 0.0);
        $byMethod = [];
        foreach ($receipts as $r) {
            $byType[$r['invoice_type']] += (float)$r['amount'];
            $byMethod[$r['method']] = ($byMethod[$r['method']] ?? 0) + (float)$r['amount'];
        }
        $staff = DB::all(
            "SELECT s.*, u.name AS worker_name FROM staff_settlements s JOIN shop_users su ON su.id = s.shop_user_id JOIN users u ON u.id = su.user_id
             WHERE s.shop_id = ? AND s.status = 'active' AND (s.branch_id IS NULL OR s.branch_id IN $in) AND s.paid_at BETWEEN ? AND ? ORDER BY s.paid_at",
            array_merge([$shopId], $b, $range)
        );
        $expenses = DB::all(
            "SELECT e.*, c.name AS category_name, b.name AS branch_name FROM expenses e LEFT JOIN expense_categories c ON c.id = e.category_id JOIN branches b ON b.id = e.branch_id
             WHERE e.shop_id = ? AND e.status = 'active' AND e.branch_id IN $in AND e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date",
            array_merge([$shopId], $b, [$from, $to])
        );
        $deposits = DB::all(
            "SELECT re.event_type, SUM(re.amount) AS total FROM rental_events re JOIN invoices i ON i.id = re.invoice_id
             WHERE re.shop_id = ? AND i.branch_id IN $in AND re.created_at BETWEEN ? AND ? AND re.event_type IN ('deposit_received','deposit_returned') GROUP BY re.event_type",
            array_merge([$shopId], $b, $range)
        );
        $dep = array_column($deposits, 'total', 'event_type');
        $income = array_sum(array_column($receipts, 'amount'));
        $staffTotal = array_sum(array_column($staff, 'amount'));
        $expTotal = array_sum(array_column($expenses, 'amount'));
        $data = compact('from', 'to', 'receipts', 'byType', 'byMethod', 'staff', 'expenses', 'income', 'staffTotal', 'expTotal');
        $data['depositIn'] = (float)($dep['deposit_received'] ?? 0);
        $data['depositOut'] = (float)($dep['deposit_returned'] ?? 0);
        $data['net'] = round($income - $staffTotal - $expTotal, 2);

        if (input('export') === 'xlsx') {
            $rows = [];
            foreach ($receipts as $r) {
                $rows[] = [dmy($r['paid_at'], true), 'Receipt', $r['invoice_no'] . ' (' . $r['invoice_type'] . ')', $r['customer_name'] ?? '', $r['method'], (float)$r['amount']];
            }
            foreach ($staff as $s) {
                $rows[] = [dmy($s['paid_at'], true), 'Staff payment', $s['group_ref'], $s['worker_name'], $s['method'], -(float)$s['amount']];
            }
            foreach ($expenses as $e) {
                $rows[] = [dmy($e['expense_date']), 'Expense', $e['category_name'] ?? '', $e['description'] ?? '', '', -(float)$e['amount']];
            }
            $rows[] = ['', '', '', '', 'Income', (float)$income];
            $rows[] = ['', '', '', '', 'Staff payments', -(float)$staffTotal];
            $rows[] = ['', '', '', '', 'Expenses', -(float)$expTotal];
            $rows[] = ['', '', '', '', 'Net (cash basis)', (float)$data['net']];
            XlsxWriter::download('daily-summary-' . $from . '_' . $to . '.xlsx', ['Date', 'Type', 'Reference', 'Party / description', 'Method', 'Amount'], $rows, 'Daily Summary');
        }
        $this->render('reports/daily', $data + ['title' => 'Daily Transaction Summary', 'tab' => 'daily']);
    }

    public function invoices(): void
    {
        $this->authorize('reports.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $from = input_date('from', date('Y-m-01'));
        $to = input_date('to', today());
        $where = "ii.shop_id = ? AND i.branch_id IN " . DB::in($b) . " AND i.invoice_type IN ('SO','SUB','FF') AND i.invoice_date BETWEEN ? AND ?";
        $params = array_merge([$shopId], $b, [$from, $to]);
        if (in_array(input('type'), ['SO', 'SUB', 'FF'], true)) {
            $where .= ' AND i.invoice_type = ?';
            $params[] = input('type');
        }
        if ($s = input_int('status_id')) {
            $where .= ' AND ii.status_id = ?';
            $params[] = $s;
        }
        if ($w = input_int('worker_id')) {
            $where .= ' AND (ii.tailor_id = ? OR ii.cutter_id = ? OR i.salesperson_id = ?)';
            array_push($params, $w, $w, $w);
        }
        if (input('cancelled') !== '1') {
            $where .= " AND i.status = 'active'";
        }
        $rows = DB::all(
            "SELECT ii.*, i.invoice_no, i.invoice_type, i.invoice_date, i.status AS invoice_status, i.id AS invoice_id, i.total AS invoice_total, i.balance AS invoice_balance,
                    c.name AS customer_name, c.mobile, s.name AS status_name, s.color AS status_color, b.name AS branch_name, tu.name AS tailor_name, cu.name AS cutter_name
             FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id LEFT JOIN statuses s ON s.id = ii.status_id
             JOIN branches b ON b.id = i.branch_id
             LEFT JOIN shop_users ts ON ts.id = ii.tailor_id LEFT JOIN users tu ON tu.id = ts.user_id
             LEFT JOIN shop_users cs ON cs.id = ii.cutter_id LEFT JOIN users cu ON cu.id = cs.user_id
             WHERE $where ORDER BY i.invoice_date DESC, i.id DESC, ii.id LIMIT 5000",
            $params
        );
        if (input('export') === 'xlsx') {
            XlsxWriter::download('invoice-search-' . $from . '_' . $to . '.xlsx',
                ['Invoice', 'Type', 'Date', 'Customer', 'Mobile', 'Item', 'Qty', 'Amount', 'Status', 'Due', 'Tailor', 'Cutter', 'Branch', 'Invoice balance'],
                array_map(fn($r) => [$r['invoice_no'], $r['invoice_type'], $r['invoice_date'], $r['customer_name'] ?? '', $r['mobile'] ?? '', $r['description'], (float)$r['qty'], (float)$r['amount'],
                    $r['status_name'] ?? '', $r['item_date'] ?? '', $r['tailor_name'] ?? '', $r['cutter_name'] ?? '', $r['branch_name'], (float)$r['invoice_balance']], $rows), 'Invoice Search');
        }
        $this->render('reports/invoices', [
            'title' => 'Invoice Search', 'tab' => 'invoices', 'rows' => $rows, 'from' => $from, 'to' => $to, 'f' => $_GET,
            'statuses' => ProductionService::statuses($shopId), 'workers' => ProductionService::workers($shopId),
        ]);
    }

    public function rentouts(): void
    {
        $this->authorize('reports.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $from = input_date('from', date('Y-m-01'));
        $to = input_date('to', date('Y-m-t'));
        $where = "ii.shop_id = ? AND ii.item_kind = 'rentout' AND i.branch_id IN " . DB::in($b) . ' AND ii.rent_from <= ? AND ii.rent_to >= ?';
        $params = array_merge([$shopId], $b, [$to, $from]);
        $st = (string)input('status', '');
        if (isset(RentalService::STATUSES[$st])) {
            $where .= ' AND ii.rental_status = ?';
            $params[] = $st;
        } elseif ($st === 'overdue') {
            $where .= " AND ii.rental_status = 'delivered' AND ii.rent_to < ?";
            $params[] = today();
        } elseif ($st === 'due') {
            $where .= " AND ii.rental_status = 'delivered'";
        }
        if ($w = input_int('worker_id')) {
            $where .= ' AND i.salesperson_id = ?';
            $params[] = $w;
        }
        $rows = DB::all(
            "SELECT ii.*, i.invoice_no, i.id AS invoice_id, i.balance, i.status AS invoice_status, c.name AS customer_name, c.mobile, b.name AS branch_name, u.name AS salesperson
             FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id JOIN branches b ON b.id = i.branch_id
             LEFT JOIN shop_users su ON su.id = i.salesperson_id LEFT JOIN users u ON u.id = su.user_id
             WHERE $where ORDER BY ii.rent_to, ii.id LIMIT 5000",
            $params
        );
        foreach ($rows as &$r) {
            $r['custody'] = RentalService::custody((int)$r['id']);
            $r['overdue'] = $r['rental_status'] === 'delivered' && $r['rent_to'] < today();
        }
        unset($r);
        if (input('export') === 'xlsx') {
            XlsxWriter::download('rentout-search-' . $from . '_' . $to . '.xlsx',
                ['Invoice', 'Item', 'Customer', 'Mobile', 'From', 'To', 'Status', 'Overdue', 'Rent', 'Deposit', 'Deposit held', 'NIC held', 'Balance', 'Branch'],
                array_map(fn($r) => [$r['invoice_no'], $r['description'], $r['customer_name'] ?? '', $r['mobile'] ?? '', $r['rent_from'], $r['rent_to'], $r['rental_status'], $r['overdue'] ? 'Yes' : '',
                    (float)$r['amount'], (float)$r['deposit'], (float)$r['custody']['deposit_held'], $r['custody']['nic_held'] ? 'Yes' : '', (float)$r['balance'], $r['branch_name']], $rows), 'Rentout Search');
        }
        $this->render('reports/rentouts', ['title' => 'Rentout Search', 'tab' => 'rentouts', 'rows' => $rows, 'from' => $from, 'to' => $to, 'f' => $_GET, 'workers' => ProductionService::workers($shopId)]);
    }
}
