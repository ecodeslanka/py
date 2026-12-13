<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;
use App\Services\AccountingService;
use App\Services\LoanService;

final class LoanController extends Controller
{
    public function index(): void
    {
        Auth::require('loans.view');
        $tid = $this->tid();
        [$w, $p] = Auth::branchScope('l.branch_id');
        $where = "l.tenant_id = ? AND $w";
        $params = array_merge([$tid], $p);
        $status = (string)get('status', '');
        if ($status === 'overdue') {
            $where .= " AND l.status = 'active' AND l.days_overdue > 0";
        } elseif ($status !== '') {
            $where .= ' AND l.status = ?';
            $params[] = $status;
        }
        if ($q = get('q')) {
            $where .= ' AND (l.loan_no = ? OR c.full_name LIKE ? OR c.nic = ? OR c.customer_no = ? OR c.mobile LIKE ?)';
            array_push($params, $q, "%$q%", $q, $q, "%$q%");
        }
        foreach (['branch' => 'l.branch_id', 'officer' => 'l.officer_id'] as $k => $col) {
            if ($v = get_int($k)) {
                $where .= " AND $col = ?";
                $params[] = $v;
            }
        }
        if ($pr = get_int('product')) {
            $where .= ' AND v.product_id = ?';
            $params[] = $pr;
        }
        $page = max(1, get_int('page', 1));
        $per = 50;
        $total = (int)DB::value("SELECT COUNT(*) FROM loans l JOIN customers c ON c.id = l.customer_id JOIN loan_product_versions v ON v.id = l.product_version_id WHERE $where", $params);
        $rows = DB::all("SELECT l.*, c.full_name, c.customer_no, c.mobile, p.name product, b.name branch, u.full_name officer,
              (SELECT COALESCE(SUM(s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived),0)
                 FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1 WHERE s.loan_id = l.id) outstanding
            FROM loans l JOIN customers c ON c.id = l.customer_id JOIN loan_product_versions v ON v.id = l.product_version_id JOIN loan_products p ON p.id = v.product_id
            JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        if (get('export') === 'csv') {
            $all = DB::all("SELECT l.loan_no, c.customer_no, c.full_name, p.name, b.name, l.disbursed_on, l.principal, l.interest_rate, l.term, l.frequency, l.maturity_date, l.days_overdue, l.arrears_amount, l.status
                FROM loans l JOIN customers c ON c.id = l.customer_id JOIN loan_product_versions v ON v.id = l.product_version_id JOIN loan_products p ON p.id = v.product_id JOIN branches b ON b.id = l.branch_id WHERE $where ORDER BY l.id", $params);
            $this->csv('loans', ['Loan No', 'Customer No', 'Customer', 'Product', 'Branch', 'Disbursed', 'Principal', 'Rate', 'Term', 'Frequency', 'Maturity', 'Days overdue', 'Arrears', 'Status'], $all);
        }
        $products = [];
        foreach (DB::all('SELECT id, name FROM loan_products WHERE tenant_id = ?', [$tid]) as $r) {
            $products[$r['id']] = $r['name'];
        }
        $this->render('loans/index', ['title' => t('menu.loans'), 'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'branches' => $this->branchOptions(), 'officers' => $this->officers(), 'products' => $products]);
    }

    private function loadLoan(int $id): array
    {
        $l = $this->findOr404('loans', $id);
        $extra = DB::row('SELECT c.full_name, c.customer_no, c.nic, c.mobile, c.perm_address, c.curr_address, c.language, b.name branch_name, b.address branch_address, b.phone branch_phone,
                p.name product_name, p.code product_code, v.version_no, v.allow_partial, v.allow_advance, v.early_settlement_pct, v.allow_reschedule, v.allow_topup, v.penalty_type, v.penalty_rate, v.grace_days, v.allocation_order,
                u.full_name officer_name, a.application_no, c.center_id, ce.name center_name, g.name group_name
            FROM loans l JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id JOIN loan_product_versions v ON v.id = l.product_version_id
            JOIN loan_products p ON p.id = v.product_id LEFT JOIN users u ON u.id = l.officer_id JOIN loan_applications a ON a.id = l.application_id
            LEFT JOIN centers ce ON ce.id = c.center_id LEFT JOIN customer_groups g ON g.id = c.group_id WHERE l.id = ?', [$id]);
        return $l + $extra;
    }

    public function view(): void
    {
        Auth::require('loans.view');
        $tid = $this->tid();
        $l = $this->loadLoan(get_int('id'));
        if ($l['status'] === 'active') {
            LoanService::accruePenalties($tid, (int)$l['id'], today());
            LoanService::refreshArrears((int)$l['id']);
        }
        $versions = DB::all('SELECT v.*, u.full_name creator FROM loan_schedule_versions v LEFT JOIN users u ON u.id = v.created_by WHERE v.loan_id = ? ORDER BY v.version_no DESC', [$l['id']]);
        $vid = 0;
        foreach ($versions as $v) {
            if ((int)$v['is_current']) {
                $vid = (int)$v['id'];
            }
        }
        if (in_array(get_int('version'), array_map('intval', array_column($versions, 'id')), true)) {
            $vid = get_int('version');
        }
        $schedule = DB::all('SELECT * FROM loan_schedules WHERE loan_id = ? AND version_id = ? ORDER BY inst_no', [$l['id'], $vid]);
        $txns = DB::all('SELECT t.*, u.full_name by_name, (SELECT status FROM reversal_requests r WHERE r.txn_id = t.id ORDER BY r.id DESC LIMIT 1) rev_status FROM loan_transactions t LEFT JOIN users u ON u.id = t.received_by WHERE t.loan_id = ? AND t.tenant_id = ? ORDER BY t.id DESC', [$l['id'], $tid]);
        $guarantors = DB::all('SELECT g.*, lg.relationship FROM loan_guarantors lg JOIN guarantors g ON g.id = lg.guarantor_id WHERE lg.application_id = ?', [$l['application_id']]);
        $collateral = DB::all('SELECT * FROM collateral_records WHERE application_id = ?', [$l['application_id']]);
        $recovery = DB::all('SELECT ra.*, u.full_name by_name FROM recovery_actions ra LEFT JOIN users u ON u.id = ra.user_id WHERE ra.loan_id = ? ORDER BY ra.id DESC LIMIT 50', [$l['id']]);
        $case = DB::row("SELECT * FROM recovery_cases WHERE loan_id = ? AND status <> 'closed' ORDER BY id DESC LIMIT 1", [$l['id']]);
        $this->render('loans/view', ['title' => 'Loan ' . $l['loan_no'], 'l' => $l, 'pos' => LoanService::position((int)$l['id']), 'versions' => $versions, 'vid' => $vid,
            'schedule' => $schedule, 'txns' => $txns, 'guarantors' => $guarantors, 'collateral' => $collateral, 'recovery' => $recovery, 'case' => $case,
            'quote' => $l['status'] === 'active' ? LoanService::settlementQuote((int)$l['id'], today()) : null]);
    }

    public function disburse(): void
    {
        Auth::require('loans.disburse');
        $this->requirePost();
        $appId = get_int('application_id');
        $app = $this->findOr404('loan_applications', $appId);
        try {
            $loanId = LoanService::disburse($this->tid(), (int)$app['id'], [
                'date' => (string)post('date', today()), 'method' => in_array(post('method'), ['cash', 'bank_transfer', 'cheque', 'mobile_wallet'], true) ? post('method') : 'cash',
                'cash_account_id' => (int)post('cash_account_id'), 'reference' => mb_substr((string)post('reference'), 0, 100) ?: null,
                'idempotency_key' => mb_substr((string)post('idempotency_key'), 0, 64) ?: null,
            ]);
            flash('success', 'Loan disbursed successfully.');
            redirect('loans/view', ['id' => $loanId]);
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            redirect('applications/view', ['id' => $appId]);
        }
    }

    /** Payment search screen (search by customer no, NIC, mobile, loan no, receipt). */
    public function paymentSearch(): void
    {
        Auth::require('payments.create');
        $tid = $this->tid();
        $q = trim((string)get('q', ''));
        $rows = [];
        if ($q !== '') {
            $rc = DB::row('SELECT id FROM loan_transactions WHERE tenant_id = ? AND txn_no = ?', [$tid, $q]);
            if ($rc) {
                redirect('loans/receipt', ['id' => $rc['id']]);
            }
            [$w, $p] = Auth::branchScope('l.branch_id');
            $rows = DB::all("SELECT l.id, l.loan_no, l.status, l.days_overdue, c.full_name, c.customer_no, c.nic, c.mobile FROM loans l JOIN customers c ON c.id = l.customer_id
                WHERE l.tenant_id = ? AND l.status IN ('active','written_off') AND $w AND (l.loan_no = ? OR c.customer_no = ? OR c.nic = ? OR c.mobile LIKE ? OR c.full_name LIKE ?) ORDER BY l.id DESC LIMIT 30",
                array_merge([$tid], $p, [$q, $q, $q, '%' . preg_replace('/\D/', '', $q ?: 'x') . '%', "%$q%"]));
            if (count($rows) === 1) {
                redirect('loans/pay', ['id' => $rows[0]['id']]);
            }
            foreach ($rows as &$r) {
                $r['pos'] = LoanService::position((int)$r['id']);
            }
            unset($r);
        }
        $this->render('loans/payment_search', ['title' => t('menu.payment'), 'q' => $q, 'rows' => $rows]);
    }

    public function pay(): void
    {
        Auth::require('payments.create');
        $tid = $this->tid();
        $l = $this->loadLoan(get_int('id'));
        if (is_post()) {
            try {
                $txnId = LoanService::repay($tid, (int)$l['id'], [
                    'amount' => (string)post('amount'), 'date' => (string)post('date', today()),
                    'method' => in_array(post('method'), ['cash', 'bank_deposit', 'bank_transfer', 'cheque', 'card', 'mobile_wallet'], true) ? post('method') : 'cash',
                    'cash_account_id' => (int)post('cash_account_id'), 'reference' => mb_substr((string)post('reference'), 0, 100) ?: null,
                    'idempotency_key' => mb_substr((string)post('idempotency_key'), 0, 64) ?: null, 'notes' => post('notes'), 'source' => 'web',
                ]);
                flash('success', 'Payment recorded.');
                redirect('loans/receipt', ['id' => $txnId]);
            } catch (\RuntimeException | \InvalidArgumentException $e) {
                flash('danger', $e->getMessage());
                redirect('loans/pay', ['id' => $l['id']]);
            }
        }
        if ($l['status'] === 'active') {
            LoanService::accruePenalties($tid, (int)$l['id'], today());
        }
        $pos = LoanService::position((int)$l['id']);
        $due = array_filter(LoanService::currentRows((int)$l['id']), fn($r) => $r['status'] !== 'paid');
        $this->render('loans/pay', ['title' => 'Receive payment · ' . $l['loan_no'], 'l' => $l, 'pos' => $pos, 'due' => array_slice($due, 0, 6), 'cashAccounts' => AccountingService::cashAccounts($tid)]);
    }

    public function receipt(): void
    {
        Auth::require('loans.view');
        $tid = $this->tid();
        $t = DB::row('SELECT * FROM loan_transactions WHERE id = ? AND tenant_id = ?', [get_int('id'), $tid]);
        if (!$t) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $l = $this->loadLoan((int)$t['loan_id']);
        $tenant = DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]);
        $receiver = DB::value('SELECT full_name FROM users WHERE id = ?', [$t['received_by']]);
        $lang = in_array(get('lang'), ['en', 'si', 'ta'], true) ? get('lang') : $l['language'];
        \App\Core\Lang::set($lang);
        \App\Core\View::render('loans/receipt', ['title' => 'Receipt ' . $t['txn_no'], 't' => $t, 'l' => $l, 'tenant' => $tenant, 'receiver' => $receiver, 'footer' => Settings::get($tid, 'receipt_footer'), 'lang' => $lang], 'print_layout');
    }

    public function settle(): void
    {
        Auth::require('payments.create');
        $tid = $this->tid();
        $l = $this->loadLoan(get_int('id'));
        $date = (string)(post('date') ?: get('date', today()));
        if ($date > today()) {
            $date = today();
        }
        if ($l['status'] === 'active') {
            LoanService::accruePenalties($tid, (int)$l['id'], $date);
        }
        if (is_post()) {
            try {
                $q = LoanService::settlementQuote((int)$l['id'], $date);
                $txnId = LoanService::repay($tid, (int)$l['id'], ['amount' => Money::fromCents($q['total']), 'date' => $date, 'method' => (string)post('method', 'cash'),
                    'cash_account_id' => (int)post('cash_account_id'), 'reference' => post('reference') ?: null, 'idempotency_key' => post('idempotency_key') ?: null, 'settlement' => true, 'notes' => 'Early settlement']);
                flash('success', 'Loan settled in full.');
                redirect('loans/receipt', ['id' => $txnId]);
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
        }
        $this->render('loans/settle', ['title' => 'Early settlement · ' . $l['loan_no'], 'l' => $l, 'q' => LoanService::settlementQuote((int)$l['id'], $date), 'date' => $date, 'cashAccounts' => AccountingService::cashAccounts($tid)]);
    }

    public function reschedule(): void
    {
        Auth::require('loans.reschedule');
        $tid = $this->tid();
        $l = $this->loadLoan(get_int('id'));
        if (is_post()) {
            try {
                if (!in_array(post('frequency'), ['daily', 'weekly', 'fortnightly', 'monthly'], true) || (int)post('term') < 1 || !is_numeric(post('rate'))) {
                    throw new \RuntimeException('Enter valid new terms.');
                }
                LoanService::reschedule($tid, (int)$l['id'], ['term' => (int)post('term'), 'rate' => (string)post('rate'), 'frequency' => (string)post('frequency'),
                    'method' => in_array(post('method'), ['flat', 'reducing'], true) ? post('method') : $l['interest_method'], 'reason' => (string)post('reason'), 'date' => today()]);
                flash('success', 'Loan rescheduled. A new schedule version was created; the original is preserved.');
                redirect('loans/view', ['id' => $l['id']]);
            } catch (\RuntimeException | \InvalidArgumentException $e) {
                flash('danger', $e->getMessage());
            }
        }
        $this->render('loans/reschedule', ['title' => 'Reschedule · ' . $l['loan_no'], 'l' => $l, 'pos' => LoanService::position((int)$l['id'])]);
    }

    public function writeoff(): void
    {
        Auth::require('loans.writeoff');
        $this->requirePost();
        $l = $this->loadLoan(get_int('id'));
        try {
            LoanService::writeOff($this->tid(), (int)$l['id'], (string)post('reason'));
            flash('success', 'Loan written off.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('loans/view', ['id' => $l['id']]);
    }

    public function reverse(): void
    {
        Auth::require('payments.reverse');
        $this->requirePost();
        $t = DB::row('SELECT * FROM loan_transactions WHERE id = ? AND tenant_id = ?', [get_int('id'), $this->tid()]);
        if (!$t || !Auth::canAccessBranch($t['branch_id'])) {
            flash('danger', 'Transaction not found.');
            redirect('loans');
        }
        try {
            $r = LoanService::requestReversal($this->tid(), (int)$t['id'], (string)post('reason'));
            flash($r['status'] === 'reversed' ? 'success' : 'info', $r['status'] === 'reversed' ? 'Payment reversed.' : 'Reversal request submitted for approval.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('loans/view', ['id' => $t['loan_id'], 'tab' => 'txns']);
    }

    public function reversals(): void
    {
        if (!Auth::can('payments.reverse') && !Auth::can('payments.approve_reversal')) {
            Auth::require('payments.approve_reversal');
        }
        $tid = $this->tid();
        if (is_post()) {
            Auth::require('payments.approve_reversal');
            try {
                if (post('do') === 'approve') {
                    LoanService::approveReversal($tid, (int)post('request_id'));
                    flash('success', 'Reversal approved and posted.');
                } else {
                    LoanService::rejectReversal($tid, (int)post('request_id'));
                    flash('info', 'Reversal request rejected.');
                }
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            redirect('reversals');
        }
        $rows = DB::all('SELECT r.*, t.txn_no, t.amount, t.txn_date, t.loan_id, l.loan_no, c.full_name, u.full_name requester, d.full_name decider
            FROM reversal_requests r JOIN loan_transactions t ON t.id = r.txn_id JOIN loans l ON l.id = t.loan_id JOIN customers c ON c.id = l.customer_id
            JOIN users u ON u.id = r.requested_by LEFT JOIN users d ON d.id = r.decided_by WHERE r.tenant_id = ? ORDER BY r.status = "pending" DESC, r.id DESC LIMIT 200', [$tid]);
        $this->render('loans/reversals', ['title' => t('menu.reversals'), 'rows' => $rows]);
    }

    public function statement(): void
    {
        Auth::require('loans.view');
        $l = $this->loadLoan(get_int('id'));
        $txns = DB::all("SELECT * FROM loan_transactions WHERE loan_id = ? AND tenant_id = ? ORDER BY txn_date, id", [$l['id'], $this->tid()]);
        $schedule = LoanService::currentRows((int)$l['id']);
        $this->printDoc('loans/statement', ['title' => 'Statement ' . $l['loan_no'], 'l' => $l, 'txns' => $txns, 'schedule' => $schedule, 'pos' => LoanService::position((int)$l['id'])]);
    }

    public function agreement(): void
    {
        Auth::require('loans.view');
        $l = $this->loadLoan(get_int('id'));
        $v1 = DB::value('SELECT id FROM loan_schedule_versions WHERE loan_id = ? AND version_no = 1', [$l['id']]);
        $schedule = DB::all('SELECT * FROM loan_schedules WHERE version_id = ? ORDER BY inst_no', [$v1]);
        $guarantors = DB::all('SELECT g.* FROM loan_guarantors lg JOIN guarantors g ON g.id = lg.guarantor_id WHERE lg.application_id = ?', [$l['application_id']]);
        $this->printDoc('loans/agreement', ['title' => 'Loan agreement ' . $l['loan_no'], 'l' => $l, 'schedule' => $schedule, 'guarantors' => $guarantors]);
    }

    public function voucher(): void
    {
        Auth::require('loans.view');
        $l = $this->loadLoan(get_int('id'));
        $t = DB::row("SELECT t.*, a.name account_name FROM loan_transactions t LEFT JOIN chart_of_accounts a ON a.id = t.cash_account_id WHERE t.loan_id = ? AND t.txn_type = 'disbursement'", [$l['id']]);
        $this->printDoc('loans/voucher', ['title' => 'Disbursement voucher ' . $l['loan_no'], 'l' => $l, 't' => $t, 'by' => DB::value('SELECT full_name FROM users WHERE id = ?', [$l['disbursed_by']])]);
    }

    private function printDoc(string $view, array $data): void
    {
        $data['tenant'] = DB::row('SELECT * FROM tenants WHERE id = ?', [$this->tid()]);
        Audit::log('document_generated', 'loan', $data['l']['id'], null, ['doc' => $view]);
        \App\Core\View::render($view, $data, 'print_layout');
    }
}
