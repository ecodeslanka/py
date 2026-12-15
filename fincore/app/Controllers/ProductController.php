<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;

final class ProductController extends Controller
{
    public const VERSION_FIELDS = ['effective_date', 'expiry_date', 'min_amount', 'max_amount', 'default_amount', 'min_term', 'max_term', 'frequencies',
        'interest_method', 'interest_rate', 'rate_period', 'processing_fee_type', 'processing_fee', 'service_fee', 'documentation_fee', 'insurance_fee',
        'fee_collection', 'penalty_type', 'penalty_rate', 'grace_days', 'allow_partial', 'allow_advance', 'early_settlement_pct', 'allow_reschedule',
        'allow_topup', 'topup_min_paid_pct', 'topup_min_installments', 'savings_type', 'savings_value', 'balance_basis', 'rental_rounding',
        'allocation_order', 'required_guarantors', 'required_documents', 'approval_levels', 'min_age', 'max_age', 'first_due_rule', 'due_day', 'notes'];

    /** Allowed "round rental up to" steps, in rupees (0 = no rounding). */
    public const ROUNDING = [0, 1, 5, 10, 50, 100];

    public function index(): void
    {
        Auth::require('products.view');
        $rows = DB::all('SELECT p.*, v.version_no, v.interest_method, v.interest_rate, v.rate_period, v.min_amount, v.max_amount, v.min_term, v.max_term, v.frequencies,
                (SELECT COUNT(*) FROM loans l JOIN loan_product_versions v2 ON v2.id = l.product_version_id WHERE v2.product_id = p.id AND l.status = "active") active_loans
                FROM loan_products p LEFT JOIN loan_product_versions v ON v.id = p.current_version_id WHERE p.tenant_id = ? AND p.is_custom = 0 ORDER BY p.status, p.name', [$this->tid()]);
        $this->render('products/index', ['title' => t('menu.products'), 'rows' => $rows]);
    }

    public function create(): void
    {
        Auth::require('products.manage');
        if (is_post()) {
            $this->save(null);
        }
        $defaults = ['code' => '', 'name' => '', 'description' => '', 'category' => 'personal', 'customer_type' => '', 'branch_ids' => '', 'status' => 'active',
            'effective_date' => today(), 'expiry_date' => '', 'min_amount' => '10000', 'max_amount' => '500000', 'default_amount' => '100000', 'min_term' => 3, 'max_term' => 24,
            'frequencies' => 'monthly', 'interest_method' => 'flat', 'interest_rate' => '24', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '0',
            'service_fee' => '0', 'documentation_fee' => '0', 'insurance_fee' => '0', 'fee_collection' => 'upfront', 'penalty_type' => 'percent_month', 'penalty_rate' => '0',
            'grace_days' => 0, 'allow_partial' => 1, 'allow_advance' => 1, 'early_settlement_pct' => '0', 'allow_reschedule' => 1, 'allow_topup' => 1, 'topup_min_paid_pct' => '0', 'topup_min_installments' => 0, 'allocation_order' => 'penalty,fee,interest,principal',
            'required_guarantors' => 0, 'required_documents' => '', 'approval_levels' => 1, 'min_age' => 18, 'max_age' => 65, 'first_due_rule' => 'one_period', 'due_day' => '', 'notes' => '', 'balance_basis' => 'total', 'rental_rounding' => 0];
        $this->render('products/form', ['title' => 'New loan product', 'p' => $defaults, 'branches' => $this->branchOptions(), 'isNew' => true]);
    }

    public function edit(): void
    {
        Auth::require('products.manage');
        $p = $this->findOr404('loan_products', get_int('id'), null);
        if ((int)($p['is_custom'] ?? 0)) {
            flash('info', 'Custom loan terms are entered on each application, not here.');
            redirect('products');
        }
        if (is_post()) {
            $this->save($p);
        }
        $v = DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$p['current_version_id']]);
        $merged = array_merge($v ?: [], $p);
        $merged['effective_date'] = today();
        $this->render('products/form', ['title' => 'Edit product · new version', 'p' => $merged, 'branches' => $this->branchOptions(), 'isNew' => false]);
    }

    private function save(?array $existing): void
    {
        $tid = $this->tid();
        $prod = [
            'code' => strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string)post('code'))),
            'name' => (string)post('name'),
            'description' => (string)post('description') ?: null,
            'category' => in_array(post('category'), ['personal', 'business', 'emergency', 'group', 'vehicle', 'gold', 'custom'], true) ? post('category') : 'custom',
            'customer_type' => (string)post('customer_type') ?: null,
            'branch_ids' => implode(',', array_map('intval', (array)($_POST['branch_ids'] ?? []))) ?: null,
            'status' => in_array(post('status'), ['draft', 'active', 'inactive'], true) ? post('status') : 'active',
        ];
        $v = [];
        foreach (self::VERSION_FIELDS as $f) {
            $val = $_POST[$f] ?? null;
            $v[$f] = is_string($val) ? trim($val) : $val;
        }
        $v['frequencies'] = implode(',', array_values(array_intersect(['daily', 'weekly', 'fortnightly', 'monthly'], (array)($_POST['frequencies'] ?? []))));
        foreach (['allow_partial', 'allow_advance', 'allow_reschedule', 'allow_topup'] as $b) {
            $v[$b] = isset($_POST[$b]) ? 1 : 0;
        }
        $order = array_values(array_intersect((array)($_POST['allocation_order'] ?? []), ['penalty', 'fee', 'interest', 'principal']));
        $v['allocation_order'] = implode(',', array_unique($order)) ?: 'penalty,fee,interest,principal';
        foreach (['expiry_date', 'min_age', 'max_age', 'due_day', 'default_amount', 'notes', 'required_documents'] as $n) {
            if ($v[$n] === '' || $v[$n] === null) {
                $v[$n] = null;
            }
        }
        if (!\App\Services\SavingsService::enabled($tid)) {
            // not on the form while savings are off: keep what the product already has
            $curV = $existing && $existing['current_version_id'] ? DB::row('SELECT savings_type, savings_value FROM loan_product_versions WHERE id = ?', [$existing['current_version_id']]) : null;
            $v['savings_type'] = $curV['savings_type'] ?? 'none';
            $v['savings_value'] = $curV['savings_value'] ?? '0';
        }
        $v['savings_value'] = str_replace(',', '', (string)($v['savings_value'] ?? '')) ?: '0';
        $enum = ['balance_basis' => ['total', 'principal'], 'savings_type' => ['none', 'fixed', 'percent'], 'interest_method' => ['flat', 'reducing', 'bullet'], 'rate_period' => ['annual', 'monthly'], 'processing_fee_type' => ['fixed', 'percent'],
            'fee_collection' => ['upfront', 'financed', 'separate'], 'penalty_type' => ['none', 'percent_month', 'fixed_day'], 'first_due_rule' => ['one_period', 'fixed_day']];
        foreach ($enum as $k => $allowed) {
            if (!in_array($v[$k], $allowed, true)) {
                $v[$k] = $allowed[0];
            }
        }
        $errors = [];
        if ($prod['code'] === '' || $prod['name'] === '') {
            $errors[] = 'Product code and name are required.';
        }
        if (DB::value('SELECT id FROM loan_products WHERE tenant_id = ? AND code = ? AND id <> ?', [$tid, $prod['code'], $existing['id'] ?? 0])) {
            $errors[] = 'Product code already exists.';
        }
        $nums = ['min_amount', 'max_amount', 'interest_rate', 'processing_fee', 'service_fee', 'documentation_fee', 'insurance_fee', 'penalty_rate', 'early_settlement_pct', 'topup_min_paid_pct'];
        foreach ($nums as $n) {
            if (!is_numeric($v[$n]) || (float)$v[$n] < 0) {
                $errors[] = ucwords(str_replace('_', ' ', $n)) . ' must be a non-negative number.';
            }
        }
        if (!is_numeric($v['savings_value']) || (float)$v['savings_value'] < 0 || ($v['savings_type'] === 'percent' && (float)$v['savings_value'] >= 100)) {
            $errors[] = 'Compulsory savings must be a non-negative amount (a percentage below 100).';
        }
        if ($v['savings_type'] === 'none') {
            $v['savings_value'] = '0';
        }
        $v['rental_rounding'] = (int)($v['rental_rounding'] ?? 0);
        if (!in_array($v['rental_rounding'], self::ROUNDING, true)) {
            $errors[] = 'Choose a valid rental rounding.';
            $v['rental_rounding'] = 0;
        }
        $v['topup_min_paid_pct'] = ($v['topup_min_paid_pct'] ?? '') === '' ? '0' : $v['topup_min_paid_pct'];
        if (is_numeric($v['topup_min_paid_pct']) && (float)$v['topup_min_paid_pct'] > 100) {
            $errors[] = 'Top-up minimum % repaid cannot be more than 100.';
        }
        foreach (['min_term', 'max_term', 'grace_days', 'required_guarantors', 'approval_levels', 'topup_min_installments'] as $n) {
            $v[$n] = (int)$v[$n];
        }
        if (!$errors) {
            if ((float)$v['min_amount'] > (float)$v['max_amount']) {
                $errors[] = 'Minimum amount cannot exceed maximum amount.';
            }
            if ($v['min_term'] < 1 || $v['min_term'] > $v['max_term']) {
                $errors[] = 'Check the minimum and maximum term.';
            }
            if ($v['frequencies'] === '') {
                $errors[] = 'Select at least one repayment frequency.';
            }
            if ($v['approval_levels'] < 1 || $v['approval_levels'] > 5) {
                $errors[] = 'Approval levels must be between 1 and 5.';
            }
            if (!strtotime((string)$v['effective_date'])) {
                $errors[] = 'Effective date is required.';
            }
        }
        if ($errors) {
            foreach ($errors as $e) {
                flash('danger', $e);
            }
            keep_old($_POST);
            redirect_back();
        }
        clear_old();

        DB::transaction(function () use ($tid, $prod, $v, $existing) {
            if ($existing) {
                $pid = (int)$existing['id'];
                DB::update('loan_products', $prod, ['id' => $pid, 'tenant_id' => $tid]);
                $cur = DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$existing['current_version_id']]);
                $changed = [];
                foreach (self::VERSION_FIELDS as $f) {
                    if ($f !== 'effective_date' && (string)($cur[$f] ?? '') !== (string)($v[$f] ?? '') && !(is_numeric($cur[$f] ?? null) && is_numeric($v[$f] ?? null) && (float)$cur[$f] == (float)$v[$f])) {
                        $changed[$f] = ['from' => $cur[$f] ?? null, 'to' => $v[$f]];
                    }
                }
                if ($changed) {
                    // New version: existing loans keep the terms of the version they were approved under.
                    $no = (int)DB::value('SELECT MAX(version_no) FROM loan_product_versions WHERE product_id = ?', [$pid]) + 1;
                    $vid = DB::insert('loan_product_versions', ['tenant_id' => $tid, 'product_id' => $pid, 'version_no' => $no, 'created_by' => Auth::id()] + $v);
                    DB::update('loan_products', ['current_version_id' => $vid], ['id' => $pid]);
                    Audit::log('product_versioned', 'loan_product', $pid, null, ['version' => $no, 'changes' => $changed]);
                    flash('success', "Saved as version $no. Existing loans and pending applications keep their original terms.");
                } else {
                    Audit::log('product_updated', 'loan_product', $pid, array_intersect_key($existing, $prod), $prod);
                    flash('success', 'Product details updated (terms unchanged, no new version).');
                }
            } else {
                $pid = DB::insert('loan_products', ['tenant_id' => $tid] + $prod);
                $vid = DB::insert('loan_product_versions', ['tenant_id' => $tid, 'product_id' => $pid, 'version_no' => 1, 'created_by' => Auth::id()] + $v);
                DB::update('loan_products', ['current_version_id' => $vid], ['id' => $pid]);
                Audit::log('product_created', 'loan_product', $pid, null, $prod + ['version' => 1]);
                flash('success', 'Loan product created.');
            }
            $GLOBALS['_pid'] = $pid;
        });
        redirect('products/view', ['id' => $GLOBALS['_pid']]);
    }

    public function view(): void
    {
        Auth::require('products.view');
        $p = $this->findOr404('loan_products', get_int('id'), null);
        $versions = DB::all('SELECT v.*, u.full_name creator, (SELECT COUNT(*) FROM loans l WHERE l.product_version_id = v.id) loans FROM loan_product_versions v LEFT JOIN users u ON u.id = v.created_by WHERE v.product_id = ? AND v.tenant_id = ? ORDER BY v.version_no DESC', [$p['id'], $this->tid()]);
        $this->render('products/view', ['title' => $p['name'], 'p' => $p, 'versions' => $versions]);
    }

    public function status(): void
    {
        Auth::require('products.manage');
        $this->requirePost();
        $p = $this->findOr404('loan_products', get_int('id'), null);
        if ((int)($p['is_custom'] ?? 0)) {
            flash('info', 'Custom loan terms are entered on each application, not here.');
            redirect('products');
        }
        $new = $p['status'] === 'active' ? 'inactive' : 'active';
        DB::update('loan_products', ['status' => $new], ['id' => $p['id']]);
        Audit::log('product_status', 'loan_product', $p['id'], ['status' => $p['status']], ['status' => $new]);
        flash('success', 'Product is now ' . $new . '.');
        redirect('products/view', ['id' => $p['id']]);
    }
}
