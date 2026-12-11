<?php
declare(strict_types=1);

final class AccountsController extends Controller
{
    public function index(): void
    {
        redirect(url('accounts/settlements'));
    }

    public function settlements(): void
    {
        $this->authorize('accounts.view');
        $shopId = $this->shopId();
        $f = [
            'worker_id' => input_int('worker_id'), 'designation_id' => input_int('designation_id'),
            'role' => in_array(input('role'), ['tailor', 'cutter'], true) ? input('role') : '',
            'from' => input_date('from'), 'to' => input_date('to'),
            'unsettled_only' => input('all') !== '1', 'completed_only' => input('completed') === '1',
        ];
        $rows = SettlementService::workRows($shopId, Tenant::branchFilter(), $f);
        $summary = [];
        foreach ($rows as $r) {
            $s = &$summary[$r['worker_id']];
            $s['name'] = $r['worker_name'];
            $s['designation'] = $r['designation'];
            $s['earned'] = ($s['earned'] ?? 0) + (float)$r['earned'];
            $s['settled'] = ($s['settled'] ?? 0) + (float)$r['settled'];
            $s['remaining'] = ($s['remaining'] ?? 0) + (float)$r['remaining'];
            unset($s);
        }
        $this->render('accounts/settlements', [
            'title' => 'Staff Settlements', 'rows' => $rows, 'summary' => $summary, 'f' => $_GET,
            'workers' => ProductionService::workers($shopId),
            'designations' => DB::all('SELECT id, name FROM designations WHERE shop_id = ? ORDER BY name', [$shopId]),
        ]);
    }

    public function settle(): void
    {
        $this->requirePost();
        $this->authorize('payments.add');
        $group = SettlementService::settle((array)($_POST['keys'] ?? []), (string)input('method', 'cash'),
            (input_date('paid_at') ?? today()) . ' ' . date('H:i:s'), trim((string)input('notes', '')));
        flash('success', 'Settlement recorded (group ' . $group . ').');
        redirect(url('accounts/history', ['group' => $group]));
    }

    public function history(): void
    {
        $this->authorize('accounts.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $where = 's.shop_id = ? AND (s.branch_id IS NULL OR s.branch_id IN ' . DB::in($b) . ')';
        $params = array_merge([$shopId], $b);
        if ($g = trim((string)input('group', ''))) {
            $where .= ' AND s.group_ref = ?';
            $params[] = $g;
        }
        if ($w = input_int('worker_id')) {
            $where .= ' AND s.shop_user_id = ?';
            $params[] = $w;
        }
        if ($from = input_date('from')) {
            $where .= ' AND s.paid_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to = input_date('to')) {
            $where .= ' AND s.paid_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        $p = paginate((int)DB::value("SELECT COUNT(*) FROM staff_settlements s WHERE $where", $params));
        $rows = DB::all("SELECT s.*, u.name AS worker_name, cu.name AS created_by_name, xu.name AS cancelled_by_name,
                                (SELECT COUNT(*) FROM staff_settlement_items si WHERE si.settlement_id = s.id) AS line_count
                         FROM staff_settlements s JOIN shop_users su ON su.id = s.shop_user_id JOIN users u ON u.id = su.user_id
                         LEFT JOIN users cu ON cu.id = s.created_by LEFT JOIN users xu ON xu.id = s.cancelled_by
                         WHERE $where ORDER BY s.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        $this->render('accounts/history', ['title' => 'Settlement History', 'rows' => $rows, 'p' => $p, 'f' => $_GET, 'workers' => ProductionService::workers($shopId)]);
    }

    public function cancelSettlement(): void
    {
        $this->requirePost();
        $this->authorize('payments.cancel');
        SettlementService::cancel(input_int('id'), trim((string)input('reason', '')));
        flash('success', 'Settlement cancelled. Its work items are available to settle again.');
        back();
    }

    public function expenses(): void
    {
        $this->authorize('expenses.manage');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $where = 'e.shop_id = ? AND e.branch_id IN ' . DB::in($b);
        $params = array_merge([$shopId], $b);
        $from = input_date('from', date('Y-m-01'));
        $to = input_date('to', today());
        $where .= ' AND e.expense_date BETWEEN ? AND ?';
        array_push($params, $from, $to);
        if ($c = input_int('category_id')) {
            $where .= ' AND e.category_id = ?';
            $params[] = $c;
        }
        if ($w = input_int('person_id')) {
            $where .= ' AND e.shop_user_id = ?';
            $params[] = $w;
        }
        if (input('status') === 'cancelled') {
            $where .= ' AND e.status = "cancelled"';
        } elseif (input('status') !== 'all') {
            $where .= ' AND e.status = "active"';
        }
        $p = paginate((int)DB::value("SELECT COUNT(*) FROM expenses e WHERE $where", $params));
        $total = (float)DB::value("SELECT COALESCE(SUM(CASE WHEN e.status='active' THEN e.amount END),0) FROM expenses e WHERE $where", $params);
        $rows = DB::all("SELECT e.*, c.name AS category_name, b.name AS branch_name, u.name AS person_name, cu.name AS created_by_name
                         FROM expenses e LEFT JOIN expense_categories c ON c.id = e.category_id JOIN branches b ON b.id = e.branch_id
                         LEFT JOIN shop_users su ON su.id = e.shop_user_id LEFT JOIN users u ON u.id = su.user_id LEFT JOIN users cu ON cu.id = e.created_by
                         WHERE $where ORDER BY e.expense_date DESC, e.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        $this->render('accounts/expenses', [
            'title' => 'Expenses', 'rows' => $rows, 'p' => $p, 'total' => $total, 'f' => ['from' => $from, 'to' => $to] + $_GET,
            'categories' => DB::all('SELECT id, name, status FROM expense_categories WHERE shop_id = ? ORDER BY name', [$shopId]),
            'staff' => ProductionService::workers($shopId),
        ]);
    }

    public function saveExpense(): void
    {
        $this->requirePost();
        $this->authorize('expenses.manage');
        $branchId = input_int('branch_id');
        if (!Tenant::branchAllowed($branchId)) {
            throw new DomainException('Select a valid branch.');
        }
        $amount = input_dec('amount');
        if ($amount <= 0) {
            throw new DomainException('Amount must be greater than zero.');
        }
        $id = DB::insert('expenses', [
            'shop_id' => $this->shopId(), 'branch_id' => $branchId,
            'category_id' => Tenant::ref('expense_categories', input_int('category_id')),
            'shop_user_id' => Tenant::ref('shop_users', input_int('person_id')),
            'amount' => $amount, 'expense_date' => input_date('expense_date', today()),
            'description' => mb_substr(trim((string)input('description', '')), 0, 255) ?: null,
            'status' => 'active', 'created_by' => Auth::id(), 'created_at' => now(),
        ]);
        Audit::log('expense.created', 'expense', $id, ['amount' => $amount]);
        flash('success', 'Expense of ' . money($amount) . ' recorded.');
        redirect(url('accounts/expenses'));
    }

    public function cancelExpense(): void
    {
        $this->requirePost();
        $this->authorize('expenses.manage');
        $e = Tenant::owned('expenses', input_int('id'), true);
        $reason = trim((string)input('reason', ''));
        if ($reason === '') {
            throw new DomainException('A reason is required.');
        }
        if ($e['status'] !== 'active') {
            throw new DomainException('Expense is already cancelled.');
        }
        DB::update('expenses', ['status' => 'cancelled', 'cancel_reason' => mb_substr($reason, 0, 255), 'cancelled_by' => Auth::id(), 'cancelled_at' => now()], 'id = ?', [$e['id']]);
        Audit::log('expense.cancelled', 'expense', (int)$e['id'], ['reason' => $reason]);
        flash('success', 'Expense cancelled.');
        back();
    }
}
