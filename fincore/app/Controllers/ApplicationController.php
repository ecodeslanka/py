<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Nic;
use App\Core\Sequence;
use App\Core\Upload;
use App\Services\CreditScoreService;
use App\Services\CustomLoanService;
use App\Services\LoanCalculator;
use App\Services\LoanService;
use App\Services\SmsService;
use App\Services\TopupService;

final class ApplicationController extends Controller
{
    public function index(): void
    {
        Auth::require('applications.view');
        $tid = $this->tid();
        [$w, $p] = Auth::branchScope('a.branch_id');
        $where = "a.tenant_id = ? AND $w";
        $params = array_merge([$tid], $p);
        $status = (string)get('status', '');
        if ($status === 'pending') {
            $where .= " AND a.status = 'submitted'";
        } elseif ($status !== '') {
            $where .= ' AND a.status = ?';
            $params[] = $status;
        }
        if ($q = get('q')) {
            $where .= ' AND (a.application_no = ? OR c.full_name LIKE ? OR c.nic = ? OR c.customer_no = ?)';
            array_push($params, $q, "%$q%", $q, $q);
        }
        if ($b = get_int('branch')) {
            $where .= ' AND a.branch_id = ?';
            $params[] = $b;
        }
        if ($pr = get_int('product')) {
            $where .= ' AND a.product_id = ?';
            $params[] = $pr;
        }
        $rows = DB::all("SELECT a.*, c.full_name, c.customer_no, p.name product, b.name branch, u.full_name creator, v.approval_levels
            FROM loan_applications a JOIN customers c ON c.id = a.customer_id JOIN loan_products p ON p.id = a.product_id
            JOIN branches b ON b.id = a.branch_id JOIN loan_product_versions v ON v.id = a.product_version_id LEFT JOIN users u ON u.id = a.created_by
            WHERE $where ORDER BY FIELD(a.status,'submitted','info_requested','returned','draft','approved','disbursed','rejected','cancelled'), a.id DESC LIMIT 300", $params);
        $products = [];
        foreach (DB::all('SELECT id, name FROM loan_products WHERE tenant_id = ? ORDER BY name', [$tid]) as $r) {
            $products[$r['id']] = $r['name'];
        }
        $this->render('applications/index', ['title' => $status === 'pending' ? t('menu.approvals') : t('menu.applications'), 'rows' => $rows, 'status' => $status, 'branches' => $this->branchOptions(), 'products' => $products]);
    }

    private function productList(?int $branchId = null): array
    {
        $rows = DB::all("SELECT p.id, p.name, p.code, p.branch_ids, v.* , p.id AS product_id, v.id AS version_id
            FROM loan_products p JOIN loan_product_versions v ON v.id = p.current_version_id
            WHERE p.tenant_id = ? AND p.status = 'active' AND p.is_custom = 0 AND v.effective_date <= CURDATE() AND (v.expiry_date IS NULL OR v.expiry_date >= CURDATE()) ORDER BY p.name", [$this->tid()]);
        return array_values(array_filter($rows, fn($r) => !$branchId || !$r['branch_ids'] || in_array((string)$branchId, explode(',', $r['branch_ids']), true)));
    }

    public function create(): void
    {
        Auth::require('applications.create');
        $customer = null;
        if ($cid = get_int('customer_id')) {
            $customer = $this->findOr404('customers', $cid);
        }
        if (is_post()) {
            $this->save(null);
        }
        $a = ['customer_id' => $customer['id'] ?? '', 'product_id' => '', 'requested_amount' => '', 'requested_term' => '', 'frequency' => 'monthly', 'purpose' => '', 'monthly_income' => $customer['monthly_income'] ?? '', 'monthly_expenses' => $customer['monthly_expenses'] ?? '', 'assessment_notes' => ''];
        $topup = null;
        if ($lid = get_int('topup')) {
            $old = $this->findOr404('loans', $lid);
            $topup = TopupService::check($this->tid(), (int)$old['id']);
            if (!$topup['ok']) {
                foreach ($topup['reasons'] as $r) {
                    flash('danger', $r);
                }
                redirect('loans/view', ['id' => $old['id']]);
            }
            $customer = DB::row('SELECT * FROM customers WHERE id = ?', [$old['customer_id']]);
            $a = array_merge($a, ['customer_id' => $customer['id'], 'requested_amount' => $old['principal'], 'requested_term' => $old['term'], 'frequency' => $old['frequency'],
                'purpose' => 'Top-up of loan ' . $old['loan_no'], 'monthly_income' => $customer['monthly_income'] ?? '', 'monthly_expenses' => $customer['monthly_expenses'] ?? '',
                'product_id' => DB::value('SELECT product_id FROM loan_product_versions WHERE id = ?', [$old['product_version_id']]), 'topup_loan_id' => $old['id']]);
        }
        $this->render('applications/form', ['title' => $topup ? 'Top-up loan application' : 'New loan application', 'a' => $a, 'topup' => $topup,
            'customer' => $customer, 'products' => $this->productList($customer ? (int)$customer['branch_id'] : null), 'custom' => CustomLoanService::formValues()]);
    }

    public function edit(): void
    {
        Auth::require('applications.create');
        $a = $this->findOr404('loan_applications', get_int('id'));
        if (!in_array($a['status'], ['draft', 'returned', 'info_requested', 'approved'], true)) {
            flash('warning', 'This application can no longer be edited.');
            redirect('applications/view', ['id' => $a['id']]);
        }
        if (is_post()) {
            $this->save($a);
        }
        $customer = DB::row('SELECT * FROM customers WHERE id = ?', [$a['customer_id']]);
        $isCustom = CustomLoanService::isCustomProduct((int)$a['product_id']);
        if ($isCustom) {
            $a['product_id'] = 'custom';
        }
        $topup = $a['topup_loan_id'] ? TopupService::check($this->tid(), (int)$a['topup_loan_id'], (int)$a['id']) : null;
        $this->render('applications/form', ['title' => 'Edit application ' . $a['application_no'], 'a' => $a, 'customer' => $customer, 'topup' => $topup, 'products' => $this->productList((int)$customer['branch_id']),
            'custom' => CustomLoanService::formValues($isCustom ? DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$a['product_version_id']]) : null)]);
    }

    private function save(?array $existing): void
    {
        $tid = $this->tid();
        $customer = DB::row("SELECT * FROM customers WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL", [get_int('customer_id') ?: (int)post('customer_id'), $tid]);
        $errors = [];
        if (!$customer || !Auth::canAccessBranch($customer['branch_id'])) {
            $errors[] = 'Select a valid customer.';
        } elseif ($customer['status'] !== 'active') {
            $errors[] = 'The customer is not active (' . $customer['status'] . ').';
        }
        $prod = null;
        $customTerms = null;
        $amount = str_replace(',', '', (string)post('requested_amount'));
        $term = (int)post('requested_term');
        $freq = (string)post('frequency');
        if (post('product_id') === 'custom') {
            if (!can('applications.custom')) {
                $errors[] = 'You do not have permission to create loans with custom terms.';
            }
            [$customTerms, $termErrors] = CustomLoanService::terms($_POST);
            $errors = array_merge($errors, $termErrors);
            if ($term < 1 || $term > 600) {
                $errors[] = 'Instalments must be between 1 and 600.';
            }
            if (!in_array($freq, ['daily', 'weekly', 'fortnightly', 'monthly'], true)) {
                $errors[] = 'Choose a repayment frequency.';
            }
        } else {
            foreach ($this->productList($customer ? (int)$customer['branch_id'] : null) as $p) {
                if ((int)$p['product_id'] === (int)post('product_id')) {
                    $prod = $p;
                }
            }
            if (!$prod) {
                $errors[] = 'Select an active loan product available at the customer\'s branch, or a custom loan.';
            }
        }
        if (!is_numeric($amount) || (float)$amount <= 0) {
            $errors[] = 'Enter a valid amount.';
        }
        if ($customTerms !== null && !$errors) {
            try {
                LoanCalculator::calculate(LoanService::calcParams(CustomLoanService::versionRow($customTerms, $amount, $term, $freq), $amount, $term, $freq, $customTerms['interest_rate'], today()));
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($prod) {
            if (is_numeric($amount) && (Money::toCents($amount) < Money::toCents($prod['min_amount']) || Money::toCents($amount) > Money::toCents($prod['max_amount']))) {
                $errors[] = 'Amount must be between ' . money($prod['min_amount']) . ' and ' . money($prod['max_amount']) . '.';
            }
            if ($term < (int)$prod['min_term'] || $term > (int)$prod['max_term']) {
                $errors[] = "Term must be between {$prod['min_term']} and {$prod['max_term']} instalments.";
            }
            if (!in_array($freq, explode(',', $prod['frequencies']), true)) {
                $errors[] = 'The selected frequency is not allowed for this product.';
            }
        }
        $topupId = $existing ? (int)$existing['topup_loan_id'] : (int)post('topup_loan_id');
        if ($topupId && !post('drop_topup')) {
            $chk = TopupService::check($tid, $topupId, $existing ? (int)$existing['id'] : null);
            if (!$chk['loan'] || !$customer || (int)$chk['loan']['customer_id'] !== (int)$customer['id']) {
                $errors[] = 'The loan being topped up belongs to another customer.';
            } elseif (!$chk['ok']) {
                $errors = array_merge($errors, $chk['reasons']);
            } elseif (is_numeric($amount) && Money::toCents($amount) <= $chk['payoff']) {
                $errors[] = 'A top-up loan must be more than the settlement amount of ' . $chk['loan']['loan_no'] . ' (' . money(Money::fromCents($chk['payoff'])) . ').';
            }
        } else {
            $topupId = 0;
        }
        if ($errors) {
            foreach ($errors as $e) {
                flash('danger', $e);
            }
            keep_old($_POST);
            redirect_back();
        }
        clear_old();
        if ($customTerms !== null) {
            $pair = DB::transaction(fn() => CustomLoanService::save($tid, $existing ? (int)$existing['product_version_id'] : null, $customTerms, $amount, $term, $freq));
            $prod = ['product_id' => $pair[0], 'version_id' => $pair[1]];
        }
        $data = [
            'customer_id' => $customer['id'], 'branch_id' => $customer['branch_id'], 'product_id' => $prod['product_id'], 'product_version_id' => $prod['version_id'],
            'requested_amount' => Money::fromCents(Money::toCents($amount)), 'requested_term' => $term, 'frequency' => $freq,
            'purpose' => mb_substr((string)post('purpose'), 0, 255) ?: null,
            'monthly_income' => is_numeric(str_replace(',', '', (string)post('monthly_income'))) ? str_replace(',', '', (string)post('monthly_income')) : null,
            'monthly_expenses' => is_numeric(str_replace(',', '', (string)post('monthly_expenses'))) ? str_replace(',', '', (string)post('monthly_expenses')) : null,
            'assessment_notes' => (string)post('assessment_notes') ?: null,
            'topup_loan_id' => $topupId ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $submit = post('submit_action') === 'submit';
        if ($existing) {
            $wasApproved = $existing['status'] === 'approved';
            $data['status'] = $submit ? 'submitted' : 'draft';
            if ($submit) {
                $data['submitted_at'] = date('Y-m-d H:i:s');
            }
            // Any change after approval invalidates the approval (re-approval required).
            $data['approvals_done'] = 0;
            $data['approved_amount'] = null;
            $data['approved_term'] = null;
            $data['approved_frequency'] = null;
            $data['approved_rate'] = null;
            DB::update('loan_applications', $data, ['id' => $existing['id'], 'tenant_id' => $tid]);
            DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $existing['id'], 'level' => 0, 'action' => 'edit', 'user_id' => Auth::id(), 'amount' => $data['requested_amount'], 'term' => $term, 'reason' => $wasApproved ? 'Edited after approval - re-approval required' : 'Edited']);
            if ($submit) {
                DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $existing['id'], 'level' => 0, 'action' => 'submit', 'user_id' => Auth::id()]);
            }
            Audit::log($wasApproved ? 'application_edited_after_approval' : 'application_updated', 'loan_application', $existing['id'], array_intersect_key($existing, $data), $data);
            $id = (int)$existing['id'];
        } else {
            $data += ['tenant_id' => $tid, 'application_no' => Sequence::forTenant($tid, 'application'), 'status' => $submit ? 'submitted' : 'draft', 'created_by' => Auth::id(), 'submitted_at' => $submit ? date('Y-m-d H:i:s') : null];
            $id = DB::insert('loan_applications', $data);
            if ($submit) {
                DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $id, 'level' => 0, 'action' => 'submit', 'user_id' => Auth::id()]);
            }
            Audit::log('application_created', 'loan_application', $id, null, $data);
        }
        flash('success', $submit ? 'Application submitted for review.' : 'Application saved as draft.');
        redirect('applications/view', ['id' => $id]);
    }

    /** Eligibility & policy checks: [level(danger|warning|success), message]. */
    private function checks(array $a, array $pv, array $c): array
    {
        $out = [];
        $amt = $a['approved_amount'] ?? $a['requested_amount'];
        $out[] = Money::toCents($amt) >= Money::toCents($pv['min_amount']) && Money::toCents($amt) <= Money::toCents($pv['max_amount'])
            ? ['success', 'Amount within product limits'] : ['danger', 'Amount outside product limits ' . money($pv['min_amount']) . ' – ' . money($pv['max_amount'])];
        if ($c['dob'] && ($pv['min_age'] || $pv['max_age'])) {
            $age = (int)((time() - strtotime($c['dob'])) / 31557600);
            $ok = (!$pv['min_age'] || $age >= $pv['min_age']) && (!$pv['max_age'] || $age <= $pv['max_age']);
            $out[] = [$ok ? 'success' : 'danger', "Age $age (allowed {$pv['min_age']}–{$pv['max_age']})"];
        } elseif ($pv['min_age'] || $pv['max_age']) {
            $out[] = ['warning', 'Date of birth not recorded - age eligibility not verified'];
        }
        $g = (int)DB::value('SELECT COUNT(*) FROM loan_guarantors WHERE application_id = ?', [$a['id']]);
        if ((int)$pv['required_guarantors'] > 0) {
            $out[] = [$g >= (int)$pv['required_guarantors'] ? 'success' : 'danger', "Guarantors: $g of {$pv['required_guarantors']} required"];
        }
        if ($pv['required_documents']) {
            $docs = (int)DB::value('SELECT COUNT(*) FROM customer_documents WHERE tenant_id = ? AND (application_id = ? OR customer_id = ?)', [$a['tenant_id'], $a['id'], $c['id']]);
            $req = count(array_filter(array_map('trim', explode(',', $pv['required_documents']))));
            $out[] = [$docs >= $req ? 'success' : 'warning', "Documents on file: $docs (product requires: {$pv['required_documents']})"];
        }
        if ($a['topup_loan_id'] && !in_array($a['status'], ['disbursed', 'cancelled', 'rejected'], true)) {
            $chk = TopupService::check((int)$a['tenant_id'], (int)$a['topup_loan_id'], (int)$a['id']);
            $no = $chk['loan']['loan_no'] ?? '';
            if ($chk['ok']) {
                $out[] = ['success', "Top-up of loan $no: " . $chk['paid_inst'] . ' of ' . $chk['total_inst'] . ' instalments paid, ' . $chk['paid_pct'] . '% repaid, no arrears. Settlement today ' . money(Money::fromCents($chk['payoff']))];
            } else {
                foreach ($chk['reasons'] as $r) {
                    $out[] = ['danger', "Top-up of loan $no: $r"];
                }
            }
        }
        $cs = CreditScoreService::forCustomer((int)$c['id']);
        $out[] = [$cs['score'] >= 65 ? 'success' : ($cs['score'] >= 50 ? 'warning' : 'danger'), 'Credit score ' . $cs['score'] . '/100 · grade ' . $cs['grade'] . ' · ' . $cs['band']];
        $active = (int)DB::value("SELECT COUNT(*) FROM loans WHERE customer_id = ? AND status = 'active'", [$c['id']]);
        $arrears = DB::value("SELECT COALESCE(SUM(arrears_amount),0) FROM loans WHERE customer_id = ? AND status = 'active'", [$c['id']]);
        $out[] = [$active ? 'warning' : 'success', "Existing active loans: $active" . ($active ? ' · arrears ' . money($arrears) : '')];
        if (Money::toCents($arrears) > 0) {
            $out[] = ['danger', 'Customer has arrears on existing loans'];
        }
        $inc = $a['monthly_income'] ?? $c['monthly_income'];
        $exp = $a['monthly_expenses'] ?? $c['monthly_expenses'];
        if ($inc) {
            try {
                $calc = LoanCalculator::calculate(LoanService::calcParams($pv, $amt, (int)($a['approved_term'] ?? $a['requested_term']), $a['approved_frequency'] ?? $a['frequency'], $a['approved_rate'] ?? $pv['interest_rate'], today()));
                $monthly = (int)($calc['instalment'] * (LoanCalculator::PERIODS_PER_YEAR[$calc['frequency']] / 12));
                $net = Money::toCents($inc) - Money::toCents($exp ?? '0');
                $ratio = $net > 0 ? round($monthly * 100 / $net) : 999;
                $out[] = [$ratio <= 50 ? 'success' : ($ratio <= 70 ? 'warning' : 'danger'), "Affordability: monthly repayment ≈ " . money($monthly) . " = $ratio% of net income"];
            } catch (\Throwable $e) {
            }
        } else {
            $out[] = ['warning', 'Income not recorded - affordability not assessed'];
        }
        if ($c['status'] === 'blacklisted') {
            $out[] = ['danger', 'Customer is blacklisted'];
        }
        return $out;
    }

    public function view(): void
    {
        Auth::require('applications.view');
        $tid = $this->tid();
        $a = $this->findOr404('loan_applications', get_int('id'));
        $c = DB::row('SELECT * FROM customers WHERE id = ?', [$a['customer_id']]);
        $pv = DB::row('SELECT v.*, p.name product_name, p.code product_code, p.is_custom FROM loan_product_versions v JOIN loan_products p ON p.id = v.product_id WHERE v.id = ?', [$a['product_version_id']]);
        $history = DB::all('SELECT h.*, u.full_name FROM loan_approvals h JOIN users u ON u.id = h.user_id WHERE h.application_id = ? AND h.tenant_id = ? ORDER BY h.id', [$a['id'], $tid]);
        $guarantors = DB::all('SELECT g.*, lg.relationship, lg.consent, lg.id link_id FROM loan_guarantors lg JOIN guarantors g ON g.id = lg.guarantor_id WHERE lg.application_id = ? AND lg.tenant_id = ?', [$a['id'], $tid]);
        $collateral = DB::all('SELECT * FROM collateral_records WHERE application_id = ? AND tenant_id = ?', [$a['id'], $tid]);
        $docs = DB::all('SELECT * FROM customer_documents WHERE tenant_id = ? AND application_id = ?', [$tid, $a['id']]);
        $calc = null;
        try {
            $calc = LoanCalculator::calculate(LoanService::calcParams($pv, $a['approved_amount'] ?? $a['requested_amount'], (int)($a['approved_term'] ?? $a['requested_term']), $a['approved_frequency'] ?? $a['frequency'], $a['approved_rate'] ?? $pv['interest_rate'], today()));
        } catch (\Throwable $e) {
            flash('warning', 'Schedule preview unavailable: ' . $e->getMessage());
        }
        $loan = DB::row('SELECT id, loan_no FROM loans WHERE application_id = ?', [$a['id']]);
        $topup = null;
        if ($a['topup_loan_id']) {
            $topup = $a['status'] === 'disbursed' ? null : TopupService::check($tid, (int)$a['topup_loan_id'], (int)$a['id']);
            $topup['old'] = DB::row('SELECT id, loan_no, status FROM loans WHERE id = ?', [$a['topup_loan_id']]);
        }
        $user = Auth::user();
        $approvedLevels = array_map('intval', array_column(DB::all("SELECT user_id FROM loan_approvals WHERE application_id = ? AND action = 'approve' AND id > COALESCE((SELECT MAX(id) FROM loan_approvals WHERE application_id = ? AND action IN ('edit','return','request_info')),0)", [$a['id'], $a['id']]), 'user_id'));
        $this->render('applications/view', [
            'title' => 'Application ' . $a['application_no'], 'a' => $a, 'c' => $c, 'pv' => $pv, 'history' => $history, 'guarantors' => $guarantors,
            'collateral' => $collateral, 'docs' => $docs, 'calc' => $calc, 'loan' => $loan, 'topup' => $topup, 'credit' => CreditScoreService::forCustomer((int)$c['id']), 'checks' => $this->checks($a, $pv, $c),
            'alreadyApproved' => in_array((int)$user['id'], $approvedLevels, true),
            'limit' => $user['approval_limit'] ?? '0',
            'cashAccounts' => \App\Services\AccountingService::cashAccounts($tid),
        ]);
    }

    public function action(): void
    {
        $this->requirePost();
        $tid = $this->tid();
        $a = $this->findOr404('loan_applications', get_int('id'));
        $act = (string)post('do');
        $reason = trim((string)post('reason'));
        $uid = Auth::id();
        $pv = DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$a['product_version_id']]);
        $log = fn(string $action, array $extra = []) => DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $a['id'], 'level' => (int)$a['approvals_done'] + ($action === 'approve' ? 1 : 0), 'action' => $action, 'user_id' => $uid, 'reason' => $reason ?: null] + $extra);
        try {
            switch ($act) {
                case 'submit':
                    Auth::require('applications.create');
                    if (!in_array($a['status'], ['draft', 'returned', 'info_requested'], true)) {
                        throw new \RuntimeException('Only drafts or returned applications can be submitted.');
                    }
                    DB::update('loan_applications', ['status' => 'submitted', 'submitted_at' => date('Y-m-d H:i:s')], ['id' => $a['id']]);
                    $log('submit');
                    break;
                case 'comment':
                case 'verify':
                    Auth::require('applications.view');
                    if ($reason === '') {
                        throw new \RuntimeException('Enter a note.');
                    }
                    $log($act);
                    break;
                case 'cancel':
                    Auth::require('applications.create');
                    if (in_array($a['status'], ['disbursed', 'cancelled', 'rejected'], true)) {
                        throw new \RuntimeException('Cannot cancel this application.');
                    }
                    DB::update('loan_applications', ['status' => 'cancelled'], ['id' => $a['id']]);
                    $log('cancel');
                    break;
                case 'approve':
                case 'reject':
                case 'return':
                case 'request_info':
                    Auth::require('applications.approve');
                    if ($a['status'] !== 'submitted') {
                        throw new \RuntimeException('Only submitted applications can be decided.');
                    }
                    if ($act !== 'approve' && $reason === '') {
                        throw new \RuntimeException('A reason is required.');
                    }
                    if ((int)$a['created_by'] === $uid) {
                        throw new \RuntimeException('Maker-checker: you cannot decide an application you created.');
                    }
                    if ($act === 'approve') {
                        $amount = str_replace(',', '', (string)post('approved_amount', $a['requested_amount']));
                        $term = (int)post('approved_term', $a['requested_term']);
                        $freq = (string)post('approved_frequency', $a['frequency']);
                        $rate = (string)post('approved_rate', $pv['interest_rate']);
                        if (!is_numeric($amount) || Money::toCents($amount) < Money::toCents($pv['min_amount']) || Money::toCents($amount) > Money::toCents($pv['max_amount'])) {
                            throw new \RuntimeException('Approved amount must be within product limits.');
                        }
                        if ($term < (int)$pv['min_term'] || $term > (int)$pv['max_term'] || !in_array($freq, explode(',', $pv['frequencies']), true)) {
                            throw new \RuntimeException('Approved term/frequency must be within product rules.');
                        }
                        if (!is_numeric($rate) || (float)$rate < 0) {
                            throw new \RuntimeException('Invalid rate.');
                        }
                        $limit = Money::toCents(Auth::user()['approval_limit'] ?? '0');
                        if ($limit > 0 && Money::toCents($amount) > $limit) {
                            throw new \RuntimeException('Amount exceeds your approval limit of ' . money($limit) . '. Escalate to a higher authority.');
                        }
                        $prevApprovers = array_map('intval', array_column(DB::all("SELECT user_id FROM loan_approvals WHERE application_id = ? AND action = 'approve' AND id > COALESCE((SELECT MAX(id) FROM loan_approvals WHERE application_id = ? AND action IN ('edit','return','request_info')),0)", [$a['id'], $a['id']]), 'user_id'));
                        if (in_array($uid, $prevApprovers, true)) {
                            throw new \RuntimeException('You have already approved a level of this application. A different approver is required.');
                        }
                        $done = (int)$a['approvals_done'] + 1;
                        $final = $done >= (int)$pv['approval_levels'];
                        if ($final) {
                            $g = (int)DB::value('SELECT COUNT(*) FROM loan_guarantors WHERE application_id = ?', [$a['id']]);
                            if ($g < (int)$pv['required_guarantors']) {
                                throw new \RuntimeException("This product requires {$pv['required_guarantors']} guarantor(s). Add them before final approval.");
                            }
                        }
                        DB::update('loan_applications', ['approvals_done' => $done, 'approved_amount' => Money::fromCents(Money::toCents($amount)), 'approved_term' => $term, 'approved_frequency' => $freq, 'approved_rate' => $rate,
                            'status' => $final ? 'approved' : 'submitted', 'decided_at' => $final ? date('Y-m-d H:i:s') : null], ['id' => $a['id']]);
                        $log('approve', ['amount' => Money::fromCents(Money::toCents($amount)), 'term' => $term, 'rate' => $rate]);
                        Audit::log('application_approved', 'loan_application', $a['id'], ['requested' => $a['requested_amount']], ['level' => $done, 'final' => $final, 'amount' => $amount, 'term' => $term, 'rate' => $rate]);
                        if ($final) {
                            SmsService::event($tid, 'application_approved', (int)$a['id']);
                        }
                        flash('success', $final ? 'Application approved. It is ready for disbursement.' : "Level $done approval recorded. Awaiting the next approval level.");
                        redirect('applications/view', ['id' => $a['id']]);
                    }
                    $newStatus = ['reject' => 'rejected', 'return' => 'returned', 'request_info' => 'info_requested'][$act];
                    DB::update('loan_applications', ['status' => $newStatus, 'approvals_done' => 0, 'decided_at' => $act === 'reject' ? date('Y-m-d H:i:s') : null], ['id' => $a['id']]);
                    $log($act);
                    break;
                default:
                    throw new \RuntimeException('Unknown action.');
            }
            Audit::log('application_' . $act, 'loan_application', $a['id'], ['status' => $a['status']], ['reason' => $reason]);
            flash('success', 'Done.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('applications/view', ['id' => $a['id']]);
    }

    public function guarantor(): void
    {
        Auth::require('guarantors.manage');
        $this->requirePost();
        $tid = $this->tid();
        $a = $this->findOr404('loan_applications', get_int('id'));
        if (post('remove')) {
            if (in_array($a['status'], ['approved', 'disbursed'], true)) {
                flash('danger', 'Guarantors cannot be removed after approval.');
            } else {
                DB::query('DELETE FROM loan_guarantors WHERE id = ? AND application_id = ? AND tenant_id = ?', [(int)post('remove'), $a['id'], $tid]);
                Audit::log('guarantor_unlinked', 'loan_application', $a['id'], null, ['link' => post('remove')]);
            }
            redirect('applications/view', ['id' => $a['id'], 'tab' => 'guarantors']);
        }
        if (post('verify')) {
            $gid = (int)post('verify');
            DB::query("UPDATE guarantors SET verification_status = ? WHERE id = ? AND tenant_id = ?", [post('status') === 'rejected' ? 'rejected' : 'verified', $gid, $tid]);
            Audit::log('guarantor_verified', 'guarantor', $gid, null, ['status' => post('status')]);
            redirect('applications/view', ['id' => $a['id'], 'tab' => 'guarantors']);
        }
        $nic = Nic::normalize((string)post('nic'));
        $name = trim((string)post('full_name'));
        if ($name === '') {
            flash('danger', 'Guarantor name is required.');
            redirect('applications/view', ['id' => $a['id'], 'tab' => 'guarantors']);
        }
        if ($nic !== '' && $nic === DB::value('SELECT nic FROM customers WHERE id = ?', [$a['customer_id']])) {
            flash('danger', 'The borrower cannot be their own guarantor.');
            redirect('applications/view', ['id' => $a['id'], 'tab' => 'guarantors']);
        }
        $g = $nic !== '' ? DB::row('SELECT * FROM guarantors WHERE tenant_id = ? AND nic = ?', [$tid, $nic]) : null;
        if ($g) {
            $active = (int)DB::value("SELECT COUNT(*) FROM loan_guarantors lg JOIN loan_applications a ON a.id = lg.application_id LEFT JOIN loans l ON l.application_id = a.id WHERE lg.guarantor_id = ? AND (a.status IN ('submitted','approved') OR l.status = 'active')", [$g['id']]);
            if ($active >= 3) {
                flash('warning', "Note: this guarantor already guarantees $active active facilities.");
            }
            $gid = (int)$g['id'];
        } else {
            $cust = $nic !== '' ? DB::value('SELECT id FROM customers WHERE tenant_id = ? AND nic = ?', [$tid, $nic]) : null;
            $gid = DB::insert('guarantors', ['tenant_id' => $tid, 'customer_id' => $cust ?: null, 'full_name' => $name, 'nic' => $nic ?: null, 'mobile' => post('mobile') ?: null, 'address' => post('address') ?: null,
                'occupation' => post('occupation') ?: null, 'monthly_income' => is_numeric(post('monthly_income')) ? post('monthly_income') : null, 'created_by' => Auth::id()]);
        }
        try {
            DB::insert('loan_guarantors', ['tenant_id' => $tid, 'application_id' => $a['id'], 'guarantor_id' => $gid, 'relationship' => post('relationship') ?: null, 'consent' => isset($_POST['consent']) ? 1 : 0]);
            Audit::log('guarantor_linked', 'loan_application', $a['id'], null, ['guarantor' => $gid]);
            flash('success', 'Guarantor added.');
        } catch (\PDOException $e) {
            flash('warning', 'This guarantor is already linked to the application.');
        }
        redirect('applications/view', ['id' => $a['id'], 'tab' => 'guarantors']);
    }

    public function collateral(): void
    {
        Auth::require('guarantors.manage');
        $this->requirePost();
        $a = $this->findOr404('loan_applications', get_int('id'));
        if ($cid = (int)post('custody_id')) {
            $st = in_array(post('custody_status'), ['with_customer', 'in_custody', 'released'], true) ? post('custody_status') : 'with_customer';
            DB::query('UPDATE collateral_records SET custody_status = ? WHERE id = ? AND tenant_id = ? AND application_id = ?', [$st, $cid, $this->tid(), $a['id']]);
            Audit::log('collateral_custody', 'collateral', $cid, null, ['status' => $st]);
        } else {
            $id = DB::insert('collateral_records', ['tenant_id' => $this->tid(), 'application_id' => $a['id'], 'collateral_type' => mb_substr((string)post('collateral_type'), 0, 50) ?: 'other',
                'description' => mb_substr((string)post('description'), 0, 255), 'estimated_value' => is_numeric(str_replace(',', '', (string)post('estimated_value'))) ? str_replace(',', '', (string)post('estimated_value')) : '0',
                'ownership_ref' => post('ownership_ref') ?: null, 'custody_status' => in_array(post('custody_status'), ['with_customer', 'in_custody', 'released'], true) ? post('custody_status') : 'with_customer', 'created_by' => Auth::id()]);
            Audit::log('collateral_added', 'collateral', $id, null, ['application' => $a['application_no']]);
            flash('success', 'Collateral recorded.');
        }
        redirect('applications/view', ['id' => $a['id'], 'tab' => 'collateral']);
    }

    public function upload(): void
    {
        Auth::require('customers.documents');
        $this->requirePost();
        $a = $this->findOr404('loan_applications', get_int('id'));
        try {
            $meta = Upload::store($_FILES['file'] ?? [], $this->tid());
            $id = DB::insert('customer_documents', ['tenant_id' => $this->tid(), 'customer_id' => $a['customer_id'], 'application_id' => $a['id'], 'doc_type' => preg_replace('/[^a-z_]/', '', (string)post('doc_type', 'application')) ?: 'application', 'uploaded_by' => Auth::id()] + $meta);
            Audit::log('document_uploaded', 'customer_document', $id, null, ['application' => $a['application_no']]);
            flash('success', 'Document uploaded.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('applications/view', ['id' => $a['id'], 'tab' => 'docs']);
    }

    /** AJAX schedule preview (indicative). */
    public function preview(): void
    {
        Auth::require('products.view');
        if (get('product_id') === 'custom') {
            [$terms, $errs] = CustomLoanService::terms($_GET);
            if ($errs) {
                json_response(['ok' => false, 'error' => implode(' ', $errs)]);
            }
            $pv = CustomLoanService::versionRow($terms, (string)get('amount'), (int)get('term'), (string)get('frequency'));
        } else {
            $pv = DB::row('SELECT v.* FROM loan_products p JOIN loan_product_versions v ON v.id = p.current_version_id WHERE p.id = ? AND p.tenant_id = ? AND p.is_custom = 0', [get_int('product_id'), $this->tid()]);
        }
        if (!$pv) {
            json_response(['ok' => false, 'error' => 'Select a product']);
        }
        try {
            $rate = get('rate') !== null && get('rate') !== '' ? (string)get('rate') : $pv['interest_rate'];
            $calc = LoanCalculator::calculate(LoanService::calcParams($pv, (string)get('amount'), (int)get('term'), (string)get('frequency'), $rate, (string)get('start', today())));
            json_response(['ok' => true, 'calc' => LoanCalculator::toStrings($calc)]);
        } catch (\Throwable $e) {
            json_response(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function calculator(): void
    {
        Auth::require('products.view');
        $this->render('applications/calculator', ['title' => t('menu.calculator'), 'products' => $this->productList()]);
    }
}
