<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Services\AccountingService;
use App\Services\LoanService;

final class CollectionController extends Controller
{
    /** Due list / daily collection sheet. */
    public function index(): void
    {
        Auth::require('loans.view');
        $tid = $this->tid();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('date')) ? get('date') : today();
        [$w, $p] = Auth::branchScope('l.branch_id');
        $where = "l.tenant_id = ? AND l.status = 'active' AND $w";
        $params = array_merge([$tid], $p);
        if ($v = get_int('branch')) {
            $where .= ' AND l.branch_id = ?';
            $params[] = $v;
        }
        if ($v = get_int('officer')) {
            $where .= ' AND l.officer_id = ?';
            $params[] = $v;
        }
        if ($v = get_int('route')) {
            $where .= ' AND l.customer_id IN (SELECT customer_id FROM route_customers WHERE route_id = ?)';
            $params[] = $v;
        }
        $view = get('view', 'due');
        $rows = DB::all("SELECT l.id, l.loan_no, l.days_overdue, l.officer_id, c.full_name, c.customer_no, c.mobile, c.curr_address, b.name branch, u.full_name officer,
                SUM(CASE WHEN s.due_date = ? THEN s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived ELSE 0 END) due_today,
                SUM(CASE WHEN s.due_date < ? THEN s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived ELSE 0 END) arrears,
                (SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t WHERE t.loan_id = l.id AND t.txn_date = ? AND t.txn_type IN ('repayment','settlement','recovery') AND t.is_reversed = 0) collected
            FROM loans l JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            JOIN loan_schedule_versions sv ON sv.loan_id = l.id AND sv.is_current = 1
            JOIN loan_schedules s ON s.version_id = sv.id AND s.status <> 'paid' AND s.due_date <= ?
            WHERE $where GROUP BY l.id HAVING (due_today + arrears) > 0 " . ($view === 'arrears' ? 'AND arrears > 0' : ($view === 'today' ? 'AND due_today > 0' : '')) . '
            ORDER BY b.name, u.full_name, c.full_name', array_merge([$date, $date, $date, $date], $params));
        if (get('export') === 'csv') {
            $this->csv('collection_sheet_' . $date, ['Loan', 'Customer No', 'Customer', 'Mobile', 'Address', 'Branch', 'Officer', 'Due today', 'Arrears', 'Days overdue', 'Collected'],
                array_map(fn($r) => [$r['loan_no'], $r['customer_no'], $r['full_name'], $r['mobile'], $r['curr_address'], $r['branch'], $r['officer'], $r['due_today'], $r['arrears'], $r['days_overdue'], $r['collected']], $rows));
        }
        $routes = [];
        foreach (DB::all('SELECT id, name FROM collection_routes WHERE tenant_id = ? AND status = \'active\' ORDER BY name', [$tid]) as $r) {
            $routes[$r['id']] = $r['name'];
        }
        $this->render('collections/index', ['title' => t('menu.due_today'), 'rows' => $rows, 'date' => $date, 'viewMode' => $view, 'branches' => $this->branchOptions(), 'officers' => $this->officers(), 'routes' => $routes]);
    }

    /** Mobile-first field collection workspace (works offline; see public/sw.js). */
    public function field(): void
    {
        Auth::require('collections.field');
        $this->render('collections/field', ['title' => t('menu.field')]);
    }

    /** JSON: the officer's collection list for offline use. */
    public function apiFieldData(): void
    {
        if (!Auth::can('collections.field')) {
            json_response(['ok' => false, 'error' => 'Permission denied'], 403);
        }
        $tid = $this->tid();
        $uid = Auth::id();
        [$w, $p] = Auth::branchScope('l.branch_id');
        $mine = get('scope', 'mine') !== 'branch';
        // "Mine" = loans I manage, customers on my routes, and members of centers I run (field and recovery officers).
        $cond = $mine ? ' AND (l.officer_id = ? OR l.customer_id IN (SELECT rc.customer_id FROM route_customers rc JOIN collection_routes r ON r.id = rc.route_id WHERE r.officer_id = ? AND r.tenant_id = ?) OR ce.officer_id = ?)' : '';
        $params = array_merge([$tid], $p, $mine ? [$uid, $uid, $tid, $uid] : []);
        $loans = DB::all("SELECT l.id, l.loan_no, l.days_overdue, c.full_name, c.customer_no, c.mobile, c.curr_address, c.nic,
                c.center_id, ce.code center_code, ce.name center_name, ce.meeting_day, ce.meeting_time, g.code group_code, g.name group_name,
                (SELECT MIN(rc.sequence) FROM route_customers rc WHERE rc.customer_id = c.id) seq
            FROM loans l JOIN customers c ON c.id = l.customer_id
            LEFT JOIN centers ce ON ce.id = c.center_id AND ce.status = 'active' LEFT JOIN customer_groups g ON g.id = c.group_id
            WHERE l.tenant_id = ? AND l.status = 'active' AND $w $cond ORDER BY seq IS NULL, seq, ce.name, g.code, c.full_name LIMIT 1000", $params);
        $centers = [];
        $out = [];
        foreach ($loans as $l) {
            $pos = LoanService::position((int)$l['id']);
            $out[] = [
                'id' => (int)$l['id'], 'loan_no' => $l['loan_no'], 'name' => $l['full_name'], 'customer_no' => $l['customer_no'], 'nic' => $l['nic'],
                'mobile' => $l['mobile'], 'address' => $l['curr_address'], 'days_overdue' => (int)$l['days_overdue'],
                'due_now' => Money::fromCents($pos['due_now']), 'arrears' => Money::fromCents($pos['arrears']), 'outstanding' => Money::fromCents($pos['total']),
                'next_due' => $pos['next_due'], 'next_due_amount' => Money::fromCents($pos['next_due_amount']),
                'center_id' => $l['center_id'] && $l['center_name'] ? (int)$l['center_id'] : null, 'group' => $l['group_name'],
            ];
            if ($l['center_id'] && $l['center_name']) {
                $centers[(int)$l['center_id']] ??= ['id' => (int)$l['center_id'], 'code' => $l['center_code'], 'name' => $l['center_name'],
                    'meeting_day' => $l['meeting_day'] ? (int)$l['meeting_day'] : null, 'meeting_time' => $l['meeting_time'] ? substr($l['meeting_time'], 0, 5) : null];
            }
        }
        usort($centers, fn($a, $b) => [($a['meeting_day'] ?? 9) !== (int)date('N'), $a['name']] <=> [($b['meeting_day'] ?? 9) !== (int)date('N'), $b['name']]);
        $collected = DB::value("SELECT COALESCE(SUM(amount),0) FROM loan_transactions WHERE tenant_id = ? AND received_by = ? AND txn_date = ? AND txn_type IN ('repayment','settlement','recovery') AND is_reversed = 0", [$tid, $uid, today()]);
        json_response(['ok' => true, 'generated_at' => date('c'), 'date' => today(), 'officer' => Auth::user()['full_name'], 'csrf' => \App\Core\Csrf::token(), 'collected_today' => $collected, 'loans' => $out, 'centers' => array_values($centers), 'can_pay' => Auth::can('payments.create')]);
    }

    /**
     * JSON: sync queued offline actions. Each item has a client_uuid which is used as the
     * idempotency key, so retries after a dropped connection never create duplicate receipts.
     */
    public function apiSync(): void
    {
        if (!is_post()) {
            json_response(['ok' => false, 'error' => 'POST required'], 405);
        }
        if (!Auth::can('collections.field')) {
            json_response(['ok' => false, 'error' => 'Permission denied'], 403);
        }
        $tid = $this->tid();
        $uid = Auth::id();
        $body = json_decode(file_get_contents('php://input') ?: '[]', true);
        $items = is_array($body['items'] ?? null) ? array_slice($body['items'], 0, 200) : [];
        $device = mb_substr((string)($body['device_id'] ?? ''), 0, 64) ?: null;
        $cash = AccountingService::account($tid, 'CASH');
        $results = [];
        foreach ($items as $it) {
            $uuid = preg_replace('/[^a-zA-Z0-9-]/', '', (string)($it['client_uuid'] ?? ''));
            if (strlen($uuid) < 8) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'failed', 'error' => 'Missing client id'];
                continue;
            }
            $payload = json_encode($it, JSON_UNESCAPED_UNICODE);
            $prior = DB::row('SELECT * FROM collection_sync_logs WHERE tenant_id = ? AND client_uuid = ? AND status IN (\'synced\',\'duplicate\',\'resolved\') LIMIT 1', [$tid, $uuid]);
            if ($prior) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'duplicate', 'txn_id' => $prior['txn_id']];
                continue;
            }
            $loanId = (int)($it['loan_id'] ?? 0);
            $loan = DB::row('SELECT id, branch_id, status FROM loans WHERE id = ? AND tenant_id = ?', [$loanId, $tid]);
            try {
                if (!$loan || !Auth::canAccessBranch($loan['branch_id'])) {
                    throw new \RuntimeException('Loan not found or not in your branch.');
                }
                $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($it['date'] ?? '')) ? $it['date'] : today();
                $txnId = null;
                $type = $it['type'] ?? 'payment';
                if ($type === 'payment') {
                    if (!Auth::can('payments.create')) {
                        throw new \RuntimeException('You are not allowed to record payments.');
                    }
                    $key = 'off-' . $uuid;
                    $existing = DB::value('SELECT id FROM loan_transactions WHERE tenant_id = ? AND idempotency_key = ?', [$tid, $key]);
                    $txnId = LoanService::repay($tid, $loanId, [
                        'amount' => (string)($it['amount'] ?? '0'), 'date' => $date, 'method' => 'cash', 'cash_account_id' => $cash,
                        'reference' => 'Field ' . substr($uuid, 0, 8), 'idempotency_key' => $key, 'source' => 'offline',
                        'notes' => mb_substr((string)($it['note'] ?? ''), 0, 200) ?: null,
                    ]);
                    $status = $existing ? 'duplicate' : 'synced';
                    // Center (group) collection from the app: group the receipts of one meeting into a batch.
                    if (!empty($it['center_batch'])) {
                        \App\Services\CenterService::attach($tid, $txnId, $loanId, (string)$it['center_batch'], $date);
                    }
                }
                // Visit outcome (paid / promise / not home ...) is always recorded when provided.
                $outcome = $it['outcome'] ?? ($type === 'payment' ? 'paid' : null);
                if ($outcome && in_array($outcome, ['paid', 'partial', 'promise', 'not_home', 'refused', 'other'], true)) {
                    $ptpDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($it['ptp_date'] ?? '')) ? $it['ptp_date'] : null;
                    $ptpAmt = $ptpDate && is_numeric($it['ptp_amount'] ?? null) ? Money::fromCents(Money::toCents($it['ptp_amount'])) : null;
                    DB::insert('collection_visits', [
                        'tenant_id' => $tid, 'loan_id' => $loanId, 'officer_id' => $uid, 'visit_date' => $date, 'outcome' => $outcome,
                        'ptp_date' => $ptpDate, 'ptp_amount' => $ptpAmt, 'note' => mb_substr((string)($it['note'] ?? ''), 0, 255) ?: null,
                        'lat' => is_numeric($it['lat'] ?? null) ? $it['lat'] : null, 'lng' => is_numeric($it['lng'] ?? null) ? $it['lng'] : null,
                    ]);
                    if ($outcome === 'promise' && $ptpDate) {
                        $case = DB::value("SELECT id FROM recovery_cases WHERE loan_id = ? AND status <> 'closed' ORDER BY id DESC LIMIT 1", [$loanId]);
                        DB::insert('recovery_actions', ['tenant_id' => $tid, 'case_id' => $case ?: null, 'loan_id' => $loanId, 'action_type' => 'visit',
                            'outcome' => 'Promise to pay (field) ' . mb_substr((string)($it['note'] ?? ''), 0, 200), 'ptp_date' => $ptpDate, 'ptp_amount' => $ptpAmt, 'ptp_status' => 'pending', 'user_id' => $uid]);
                    }
                }
                $status ??= 'synced';
                DB::insert('collection_sync_logs', ['tenant_id' => $tid, 'user_id' => $uid, 'device_id' => $device, 'client_uuid' => $uuid, 'payload' => $payload, 'status' => $status, 'txn_id' => $txnId]);
                $receipt = $txnId ? DB::value('SELECT txn_no FROM loan_transactions WHERE id = ?', [$txnId]) : null;
                $results[] = ['client_uuid' => $uuid, 'status' => $status, 'txn_id' => $txnId, 'receipt_no' => $receipt];
            } catch (\Throwable $e) {
                $msg = $e instanceof \RuntimeException || $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Server error';
                if (!($e instanceof \RuntimeException)) {
                    error_log('[sync] ' . $e->getMessage());
                }
                DB::insert('collection_sync_logs', ['tenant_id' => $tid, 'user_id' => $uid, 'device_id' => $device, 'client_uuid' => $uuid, 'payload' => $payload, 'status' => 'failed', 'error' => mb_substr($msg, 0, 255)]);
                $results[] = ['client_uuid' => $uuid, 'status' => 'failed', 'error' => $msg];
            }
            unset($status);
        }
        if ($items) {
            Audit::log('field_sync', 'collection_sync', null, null, ['items' => count($items), 'device' => $device]);
        }
        json_response(['ok' => true, 'results' => $results]);
    }

    public function syncLog(): void
    {
        Auth::require('collections.reconcile');
        $tid = $this->tid();
        if (is_post()) {
            $id = (int)post('id');
            $row = DB::row('SELECT * FROM collection_sync_logs WHERE id = ? AND tenant_id = ? AND status = \'failed\'', [$id, $tid]);
            if ($row) {
                DB::update('collection_sync_logs', ['status' => 'resolved', 'error' => mb_substr('Resolved by ' . Auth::user()['full_name'] . ': ' . (string)post('note'), 0, 255)], ['id' => $id]);
                Audit::log('sync_resolve', 'collection_sync', $id, $row, null);
                flash('success', 'Marked as resolved.');
            }
            redirect('collections/sync_log');
        }
        $status = get('status', 'failed');
        $rows = DB::all('SELECT s.*, u.full_name user_name, t.txn_no FROM collection_sync_logs s JOIN users u ON u.id = s.user_id LEFT JOIN loan_transactions t ON t.id = s.txn_id WHERE s.tenant_id = ?'
            . ($status !== 'all' ? ' AND s.status = ?' : '') . ' ORDER BY s.id DESC LIMIT 300', $status !== 'all' ? [$tid, $status] : [$tid]);
        $this->render('collections/sync_log', ['title' => t('menu.sync_log'), 'rows' => $rows, 'status' => $status]);
    }

    // ------------------------------------------------------------------ routes
    public function routes(): void
    {
        Auth::require('collections.routes');
        $tid = $this->tid();
        if (is_post()) {
            $id = (int)post('id');
            $branch = (int)post('branch_id');
            if (!Auth::canAccessBranch($branch) || !DB::value('SELECT id FROM branches WHERE id = ? AND tenant_id = ?', [$branch, $tid])) {
                flash('danger', 'Select a valid branch.');
                redirect('collections/routes');
            }
            $officer = (int)post('officer_id') ?: null;
            if ($officer && !DB::value('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$officer, $tid])) {
                $officer = null;
            }
            $data = ['branch_id' => $branch, 'name' => mb_substr(trim((string)post('name')), 0, 100), 'officer_id' => $officer, 'description' => mb_substr((string)post('description'), 0, 255), 'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
            if ($data['name'] === '') {
                flash('danger', 'Route name is required.');
                redirect('collections/routes');
            }
            if ($id) {
                $this->findOr404('collection_routes', $id);
                DB::update('collection_routes', $data, ['id' => $id, 'tenant_id' => $tid]);
            } else {
                $id = DB::insert('collection_routes', $data + ['tenant_id' => $tid]);
            }
            Audit::log('route_save', 'collection_route', $id, null, $data);
            flash('success', 'Route saved.');
            redirect('collections/route', ['id' => $id]);
        }
        [$w, $p] = Auth::branchScope('r.branch_id');
        $rows = DB::all("SELECT r.*, b.name branch, u.full_name officer, (SELECT COUNT(*) FROM route_customers rc WHERE rc.route_id = r.id) customers
            FROM collection_routes r JOIN branches b ON b.id = r.branch_id LEFT JOIN users u ON u.id = r.officer_id WHERE r.tenant_id = ? AND $w ORDER BY b.name, r.name", array_merge([$tid], $p));
        $this->render('collections/routes', ['title' => t('menu.routes'), 'rows' => $rows, 'branches' => $this->branchOptions(), 'officers' => $this->officers()]);
    }

    public function route(): void
    {
        Auth::require('collections.routes');
        $tid = $this->tid();
        $r = $this->findOr404('collection_routes', get_int('id'));
        if (is_post()) {
            $do = post('do');
            if ($do === 'add') {
                $cust = DB::row('SELECT id, branch_id FROM customers WHERE tenant_id = ? AND (id = ? OR customer_no = ? OR nic = ?) AND deleted_at IS NULL', [$tid, (int)post('customer_id'), (string)post('customer_ref'), (string)post('customer_ref')]);
                if (!$cust || !Auth::canAccessBranch($cust['branch_id'])) {
                    flash('danger', 'Customer not found.');
                } else {
                    $seq = (int)DB::value('SELECT COALESCE(MAX(sequence),0)+1 FROM route_customers WHERE route_id = ?', [$r['id']]);
                    DB::query('INSERT IGNORE INTO route_customers (route_id, customer_id, sequence) VALUES (?,?,?)', [$r['id'], $cust['id'], $seq]);
                    flash('success', 'Customer added to route.');
                }
            } elseif ($do === 'remove') {
                DB::query('DELETE FROM route_customers WHERE route_id = ? AND customer_id = ?', [$r['id'], (int)post('customer_id')]);
            } elseif ($do === 'order') {
                foreach ((array)post('seq', []) as $cid => $seq) {
                    DB::query('UPDATE route_customers SET sequence = ? WHERE route_id = ? AND customer_id = ?', [(int)$seq, $r['id'], (int)$cid]);
                }
                flash('success', 'Visit order saved.');
            }
            redirect('collections/route', ['id' => $r['id']]);
        }
        $customers = DB::all("SELECT rc.sequence, c.id, c.customer_no, c.full_name, c.mobile, c.curr_address,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') active_loans,
                (SELECT COALESCE(SUM(l.arrears_amount),0) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') arrears
            FROM route_customers rc JOIN customers c ON c.id = rc.customer_id WHERE rc.route_id = ? ORDER BY rc.sequence, c.full_name", [$r['id']]);
        $this->render('collections/route', ['title' => 'Route ' . $r['name'], 'r' => $r, 'customers' => $customers, 'branches' => $this->branchOptions(), 'officers' => $this->officers()]);
    }

    // ------------------------------------------------------------------ cash reconciliation
    public function reconcile(): void
    {
        Auth::require('collections.reconcile');
        $tid = $this->tid();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('date')) ? get('date') : today();
        if (is_post()) {
            $do = post('do');
            if ($do === 'submit') {
                $userId = (int)post('user_id');
                $u = DB::row('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$userId, $tid]);
                if (!$u) {
                    flash('danger', 'Invalid collector.');
                    redirect('collections/reconcile', ['date' => $date]);
                }
                $system = $this->systemCash($tid, $userId, $date);
                $counted = Money::toCents((string)post('counted'));
                try {
                    DB::insert('cash_reconciliations', ['tenant_id' => $tid, 'branch_id' => (int)post('branch_id') ?: null, 'user_id' => $userId, 'recon_date' => $date,
                        'system_amount' => Money::fromCents($system), 'counted_amount' => Money::fromCents($counted), 'difference' => Money::fromCents($counted - $system),
                        'note' => mb_substr((string)post('note'), 0, 255) ?: null]);
                    Audit::log('cash_recon', 'cash_reconciliation', null, null, ['user' => $userId, 'date' => $date, 'system' => $system, 'counted' => $counted]);
                    flash($counted === $system ? 'success' : 'warning', 'Reconciliation submitted. Difference: ' . Money::format($counted - $system));
                } catch (\PDOException $e) {
                    flash('danger', 'This collector has already been reconciled for ' . $date . '.');
                }
            } elseif ($do === 'approve') {
                $rec = DB::row('SELECT * FROM cash_reconciliations WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
                if ($rec && $rec['status'] === 'submitted') {
                    if ((int)$rec['user_id'] === Auth::id()) {
                        flash('danger', 'You cannot approve your own cash reconciliation.');
                    } else {
                        DB::update('cash_reconciliations', ['status' => 'approved', 'approved_by' => Auth::id()], ['id' => $rec['id']]);
                        Audit::log('cash_recon_approve', 'cash_reconciliation', (int)$rec['id'], $rec, null);
                        flash('success', 'Reconciliation approved.');
                    }
                }
            }
            redirect('collections/reconcile', ['date' => $date]);
        }
        [$w, $p] = Auth::branchScope('t.branch_id');
        $collectors = DB::all("SELECT t.received_by user_id, u.full_name, t.branch_id, b.name branch,
                SUM(CASE WHEN t.method = 'cash' THEN t.amount ELSE 0 END) cash, SUM(CASE WHEN t.method <> 'cash' THEN t.amount ELSE 0 END) non_cash, COUNT(*) receipts
            FROM loan_transactions t JOIN users u ON u.id = t.received_by JOIN branches b ON b.id = t.branch_id
            WHERE t.tenant_id = ? AND t.txn_date = ? AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND $w GROUP BY t.received_by, t.branch_id ORDER BY b.name, u.full_name", array_merge([$tid, $date], $p));
        $recons = DB::all('SELECT r.*, u.full_name, a.full_name approver FROM cash_reconciliations r JOIN users u ON u.id = r.user_id LEFT JOIN users a ON a.id = r.approved_by WHERE r.tenant_id = ? AND r.recon_date = ?', [$tid, $date]);
        $byUser = [];
        foreach ($recons as $r) {
            $byUser[$r['user_id']] = $r;
        }
        $this->render('collections/reconcile', ['title' => t('menu.reconcile'), 'date' => $date, 'collectors' => $collectors, 'recons' => $byUser]);
    }

    /** Cash receipts net of reversals for a collector/day (cents). */
    private function systemCash(int $tid, int $userId, string $date): int
    {
        return Money::toCents(DB::value("SELECT COALESCE(SUM(amount),0) FROM loan_transactions WHERE tenant_id = ? AND received_by = ? AND txn_date = ? AND method = 'cash' AND txn_type IN ('repayment','settlement','recovery','reversal')", [$tid, $userId, $date]));
    }
}
