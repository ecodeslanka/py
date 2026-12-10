<?php
/** Demo company with realistic sample data. Included by install.php --demo. */
declare(strict_types=1);

use App\Core\DB;
use App\Core\Money;
use App\Core\Sequence;
use App\Services\AccountingService;
use App\Services\LoanService;
use App\Services\TenantService;

$tid = TenantService::create([
    'name' => 'Demo Micro Credit (Pvt) Ltd', 'code' => 'DEMO', 'legal_name' => 'Demo Micro Credit (Private) Limited',
    'registration_no' => 'PV 000000', 'address' => 'No. 1, Main Street, Kurunegala', 'phone' => '0370000000',
    'email' => 'info@demo.lk', 'admin_username' => 'demo.admin', 'admin_password' => 'Demo@1234',
    'admin_name' => 'Demo Company Admin', 'status' => 'active', 'verified' => 1, 'plan_id' => (int)DB::value("SELECT id FROM subscription_plans WHERE name = 'Growth'"), 'must_change_password' => 0,
]);
$ho = (int)DB::value('SELECT id FROM branches WHERE tenant_id = ?', [$tid]);
$br2 = DB::insert('branches', ['tenant_id' => $tid, 'code' => 'KGL', 'name' => 'Kuliyapitiya Branch', 'address' => 'Kuliyapitiya', 'phone' => '0370000001']);
$roles = [];
foreach (DB::all('SELECT id, slug FROM roles WHERE tenant_id = ?', [$tid]) as $r) {
    $roles[$r['slug']] = (int)$r['id'];
}
$mk = function (string $u, string $name, string $role, array $branches) use ($tid, $roles) {
    $id = DB::insert('users', ['tenant_id' => $tid, 'role_id' => $roles[$role], 'username' => $u, 'password_hash' => password_hash('Demo@1234', PASSWORD_DEFAULT), 'full_name' => $name, 'phone' => '0770000000']);
    foreach ($branches as $b) {
        DB::insert('user_branches', ['user_id' => $id, 'branch_id' => $b]);
    }
    return $id;
};
$manager = $mk('demo.manager', 'Nimal Perera', 'branch_manager', [$ho, $br2]);
$officer = $mk('demo.officer', 'Kasun Silva', 'loan_officer', [$ho]);
$credit = $mk('demo.credit', 'Dilani Fernando', 'credit_officer', [$ho, $br2]);
$collector = $mk('demo.collector', 'Saman Kumara', 'collection_officer', [$ho]);
$cashier = $mk('demo.cashier', 'Ishara Jayasinghe', 'cashier', [$ho]);
$mk('demo.accountant', 'Ruwan Bandara', 'accountant', [$ho]);
$mk('demo.auditor', 'Auditor View', 'auditor', [$ho]);

// Opening capital
$cash = AccountingService::account($tid, 'CASH');
$bank = AccountingService::account($tid, 'BANK');
$start = date('Y-m-d', strtotime('-200 days'));
AccountingService::post($tid, $ho, $start, 'Opening capital introduced', 'opening', null, [
    [$bank, Money::toCents('5000000'), 0, 'Capital'], [$cash, Money::toCents('1000000'), 0, 'Capital'],
    [AccountingService::account($tid, 'CAPITAL'), 0, Money::toCents('6000000'), 'Owner capital'],
]);

// Products
$mkProduct = function (array $p, array $v) use ($tid) {
    $pid = DB::insert('loan_products', ['tenant_id' => $tid] + $p);
    $vid = DB::insert('loan_product_versions', ['tenant_id' => $tid, 'product_id' => $pid, 'version_no' => 1, 'effective_date' => date('Y-m-d', strtotime('-1 year'))] + $v);
    DB::update('loan_products', ['current_version_id' => $vid], ['id' => $pid]);
    return [$pid, $vid];
};
$prods = [];
$prods[] = $mkProduct(['code' => 'PL', 'name' => 'Personal Loan', 'category' => 'personal', 'description' => 'Monthly flat-rate personal loan'],
    ['min_amount' => '25000', 'max_amount' => '500000', 'default_amount' => '100000', 'min_term' => 3, 'max_term' => 36, 'frequencies' => 'monthly', 'interest_method' => 'flat', 'interest_rate' => '24', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '2', 'documentation_fee' => '500', 'fee_collection' => 'upfront', 'penalty_type' => 'percent_month', 'penalty_rate' => '3', 'grace_days' => 3, 'early_settlement_pct' => '2', 'required_guarantors' => 1, 'required_documents' => 'NIC copy,Utility bill', 'approval_levels' => 1]);
$prods[] = $mkProduct(['code' => 'BL', 'name' => 'Business Loan', 'category' => 'business', 'description' => 'Reducing balance business loan'],
    ['min_amount' => '100000', 'max_amount' => '2000000', 'default_amount' => '500000', 'min_term' => 6, 'max_term' => 60, 'frequencies' => 'monthly,fortnightly', 'interest_method' => 'reducing', 'interest_rate' => '26', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '1.5', 'fee_collection' => 'financed', 'penalty_type' => 'percent_month', 'penalty_rate' => '2', 'grace_days' => 5, 'early_settlement_pct' => '3', 'required_guarantors' => 2, 'required_documents' => 'NIC copy,Business registration', 'approval_levels' => 2]);
$prods[] = $mkProduct(['code' => 'DL', 'name' => 'Daily Micro Loan', 'category' => 'emergency', 'description' => 'Daily collection micro loan'],
    ['min_amount' => '10000', 'max_amount' => '100000', 'default_amount' => '30000', 'min_term' => 30, 'max_term' => 120, 'frequencies' => 'daily,weekly', 'interest_method' => 'flat', 'interest_rate' => '3', 'rate_period' => 'monthly', 'processing_fee_type' => 'fixed', 'processing_fee' => '500', 'fee_collection' => 'upfront', 'penalty_type' => 'fixed_day', 'penalty_rate' => '20', 'grace_days' => 1, 'early_settlement_pct' => '0', 'approval_levels' => 1]);

// Customers
$people = [
    ['Wijesinghe Mudiyanselage Sunil Kumara', 'W.M.', 'Sunil', '197812345678', 'male', '0771234501', 'Kurunegala', 'Farmer', '65000', 'si'],
    ['Herath Mudiyanselage Kumari Herath', 'H.M.', 'Kumari', '198565432109', 'female', '0712345602', 'Kurunegala', 'Tailor', '45000', 'si'],
    ['Rajendran Suresh', 'R.', 'Suresh', '199023400123', 'male', '0752345603', 'Puttalam', 'Shop owner', '120000', 'ta'],
    ['Pathirana Arachchige Nadeesha', 'P.A.', 'Nadeesha', '199271200234', 'female', '0763456704', 'Kuliyapitiya', 'Teacher', '85000', 'en'],
    ['Gunawardena Chaminda', 'G.', 'Chaminda', '853400937V', 'male', '0784567805', 'Kurunegala', 'Three-wheel driver', '70000', 'si'],
    ['Mohamed Rizwan', 'M.', 'Rizwan', '198811002345', 'male', '0705678906', 'Kurunegala', 'Trader', '150000', 'en'],
    ['Senanayake Dilrukshi', 'S.', 'Dilrukshi', '199580500456', 'female', '0776789007', 'Kuliyapitiya', 'Beautician', '60000', 'si'],
    ['Thevarajah Kamala', 'T.', 'Kamala', '197965400567', 'female', '0717890108', 'Puttalam', 'Vegetable seller', '40000', 'ta'],
];
$custIds = [];
foreach ($people as $i => [$name, $ini, $pref, $nic, $g, $mob, $dist, $occ, $inc, $lang]) {
    $parsed = \App\Core\Nic::parse($nic);
    $custIds[] = DB::insert('customers', [
        'tenant_id' => $tid, 'branch_id' => $i % 4 === 3 ? $br2 : $ho, 'officer_id' => $officer, 'customer_no' => Sequence::forTenant($tid, 'customer'),
        'full_name' => $name, 'initials' => $ini, 'preferred_name' => $pref, 'id_type' => 'nic', 'nic' => $nic,
        'dob' => $parsed['dob'] ?? null, 'gender' => $g, 'mobile' => $mob, 'language' => $lang, 'perm_address' => 'No. ' . (10 + $i) . ', Temple Road, ' . $dist,
        'curr_address' => 'No. ' . (10 + $i) . ', Temple Road, ' . $dist, 'district' => $dist, 'occupation' => $occ, 'monthly_income' => $inc,
        'monthly_expenses' => (string)((int)$inc / 2), 'created_by' => $officer, 'created_at' => date('Y-m-d H:i:s', strtotime('-' . (190 - $i * 10) . ' days')),
    ]);
}

// Applications + loans
$plan = [
    // customer idx, product idx, amount, term, freq, days ago disbursed, payments to make (count of instalments paid), status
    [0, 0, '100000', 12, 'monthly', 180, 6],
    [1, 0, '50000', 6, 'monthly', 150, 2],   // in arrears
    [2, 1, '500000', 24, 'monthly', 120, 4],
    [3, 0, '150000', 12, 'monthly', 95, 3],
    [4, 2, '30000', 60, 'daily', 40, 25],   // daily, some arrears
    [5, 1, '800000', 36, 'monthly', 60, 2],
    [6, 0, '75000', 10, 'monthly', 200, 10], // fully paid -> settled
];
foreach ($plan as [$ci, $pi, $amt, $term, $freq, $ago, $paidCount]) {
    [$pid, $vid] = $prods[$pi];
    $pv = DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$vid]);
    $cust = DB::row('SELECT * FROM customers WHERE id = ?', [$custIds[$ci]]);
    $appId = DB::insert('loan_applications', [
        'tenant_id' => $tid, 'branch_id' => $cust['branch_id'], 'customer_id' => $cust['id'], 'product_id' => $pid, 'product_version_id' => $vid,
        'application_no' => Sequence::forTenant($tid, 'application'), 'requested_amount' => $amt, 'requested_term' => $term, 'frequency' => $freq,
        'purpose' => 'Business expansion', 'status' => 'approved', 'approved_amount' => $amt, 'approved_term' => $term,
        'approved_frequency' => $freq, 'approved_rate' => $pv['interest_rate'], 'approvals_done' => (int)$pv['approval_levels'],
        'created_by' => $officer, 'submitted_at' => date('Y-m-d H:i:s', strtotime("-" . ($ago + 3) . " days")),
        'decided_at' => date('Y-m-d H:i:s', strtotime("-" . ($ago + 1) . " days")), 'created_at' => date('Y-m-d H:i:s', strtotime("-" . ($ago + 4) . " days")),
    ]);
    DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $appId, 'level' => 0, 'action' => 'submit', 'user_id' => $officer]);
    DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $appId, 'level' => 1, 'action' => 'approve', 'user_id' => $credit, 'amount' => $amt, 'term' => $term, 'rate' => $pv['interest_rate'], 'reason' => 'Meets criteria']);
    $loanId = LoanService::disburse($tid, $appId, ['date' => date('Y-m-d', strtotime("-$ago days")), 'method' => 'cash', 'cash_account_id' => $cash]);
    DB::update('loans', ['disbursed_by' => $cashier], ['id' => $loanId]);
    $rows = LoanService::currentRows($loanId);
    for ($k = 0; $k < $paidCount && $k < count($rows); $k++) {
        $r = $rows[$k];
        if ($r['due_date'] > today()) {
            break;
        }
        $amount = Money::toCents($r['principal_due']) + Money::toCents($r['interest_due']) + Money::toCents($r['fee_due']);
        LoanService::repay($tid, $loanId, ['amount' => Money::fromCents($amount), 'date' => $r['due_date'], 'method' => 'cash', 'cash_account_id' => $cash, 'source' => 'web']);
    }
    LoanService::accruePenalties($tid, $loanId, today());
    LoanService::refreshArrears($loanId);
}

// A pending application for the approval queue
[$pid, $vid] = $prods[1];
DB::insert('loan_applications', [
    'tenant_id' => $tid, 'branch_id' => $ho, 'customer_id' => $custIds[7], 'product_id' => $pid, 'product_version_id' => $vid,
    'application_no' => Sequence::forTenant($tid, 'application'), 'requested_amount' => '250000', 'requested_term' => 12, 'frequency' => 'monthly',
    'purpose' => 'Stock purchase', 'status' => 'submitted', 'created_by' => $officer, 'submitted_at' => date('Y-m-d H:i:s'),
]);

// Collection route
$route = DB::insert('collection_routes', ['tenant_id' => $tid, 'branch_id' => $ho, 'name' => 'Kurunegala Town Route', 'officer_id' => $collector]);
foreach (array_slice($custIds, 0, 6) as $i => $c) {
    DB::insert('route_customers', ['route_id' => $route, 'customer_id' => $c, 'sequence' => $i + 1]);
}
// Centers & customer groups (center-based microfinance)
$recovery = $mk('demo.recovery', 'Ruwan Bandara', 'recovery_officer', [$ho]);
$hoCust = array_map('intval', array_column(DB::all('SELECT id FROM customers WHERE tenant_id = ? AND branch_id = ? ORDER BY id', [$tid, $ho]), 'id'));
$centerDefs = [
    ['CTR-0001', 'Wewagama Kantha Samithiya', 'Wewagama', (int)date('N'), '09:30:00', $collector],
    ['CTR-0002', 'Pothuhera Diriya Kendraya', 'Pothuhera', ((int)date('N') % 7) + 1, '15:00:00', $recovery],
];
foreach ($centerDefs as $ci => [$code, $name, $village, $day, $time, $off]) {
    $cid = DB::insert('centers', ['tenant_id' => $tid, 'branch_id' => $ho, 'code' => $code, 'name' => $name, 'village' => $village, 'address' => $village . ' community hall',
        'meeting_day' => $day, 'meeting_time' => $time, 'officer_id' => $off, 'leader_name' => 'Center leader ' . ($ci + 1), 'leader_phone' => '07100000' . ($ci + 10)]);
    $g1 = DB::insert('customer_groups', ['tenant_id' => $tid, 'center_id' => $cid, 'code' => 'G1', 'name' => 'Group 1']);
    $g2 = DB::insert('customer_groups', ['tenant_id' => $tid, 'center_id' => $cid, 'code' => 'G2', 'name' => 'Group 2']);
    foreach (array_slice($hoCust, $ci * 4, 4) as $k => $custId) {
        DB::update('customers', ['center_id' => $cid, 'group_id' => $k < 2 ? $g1 : $g2], ['id' => $custId]);
    }
}
DB::query("INSERT IGNORE INTO number_sequences (tenant_id, seq_key, next_value) VALUES (?, 'center', 3)", [$tid]);

// A sample expense
$exp = (int)DB::value("SELECT id FROM chart_of_accounts WHERE tenant_id = ? AND code = '5010'", [$tid]);
$jid = AccountingService::post($tid, $ho, date('Y-m-d', strtotime('-10 days')), 'Office rent', 'expense', null, [[$exp, Money::toCents('45000'), 0, 'Rent'], [$bank, 0, Money::toCents('45000'), 'Rent']]);
DB::insert('expenses', ['tenant_id' => $tid, 'branch_id' => $ho, 'expense_date' => date('Y-m-d', strtotime('-10 days')), 'account_id' => $exp, 'paid_from_account_id' => $bank, 'amount' => '45000.00', 'payee' => 'Landlord', 'description' => 'Office rent', 'journal_id' => $jid]);

echo "  - demo company 'Demo Micro Credit' created. Logins (password Demo@1234):\n";
echo "      demo.admin, demo.manager, demo.officer, demo.credit, demo.collector, demo.recovery, demo.cashier, demo.accountant, demo.auditor\n";
