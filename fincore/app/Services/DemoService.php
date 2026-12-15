<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Nic;
use App\Core\Sequence;
use App\Core\Settings;

/**
 * Demo companies with realistic sample data (customers, centers & groups, loans, payments,
 * center collection batches, recovery, SMS history, expenses). All dates are relative to today,
 * so "Reset" gives fresh, current-looking data. Every demo user's password is Demo@1234.
 */
final class DemoService
{
    public const PASSWORD = 'Demo@1234';

    /** code => profile */
    public const COMPANIES = [
        'DEMO' => [
            'name' => 'Demo Micro Credit (Pvt) Ltd', 'legal' => 'Demo Micro Credit (Private) Limited', 'prefix' => 'demo', 'plan' => 'Growth',
            'about' => 'Mixed lender: center-based group loans plus personal, business and daily loans',
            'address' => 'No. 1, Main Street, Kurunegala', 'phone' => '0372220000', 'mask' => 'DEMOMICRO', 'lang' => 'en',
            'branches' => [['HO', 'Head Office', 'Kurunegala'], ['KGL', 'Kuliyapitiya Branch', 'Kuliyapitiya']],
            'staff' => [
                ['manager', 'Nimal Perera', 'branch_manager', [0, 1]], ['officer', 'Kasun Silva', 'loan_officer', [0]], ['credit', 'Dilani Fernando', 'credit_officer', [0, 1]],
                ['collector', 'Saman Kumara', 'collection_officer', [0]], ['recovery', 'Ruwan Bandara', 'recovery_officer', [0, 1]], ['cashier', 'Ishara Jayasinghe', 'cashier', [0]],
                ['accountant', 'Chathura Rathnayake', 'accountant', [0]], ['auditor', 'Auditor View', 'auditor', [0]], ['officer2', 'Nadeeka Herath', 'loan_officer', [1]],
            ],
            'products' => ['GL', 'PL', 'BL', 'DL'],
            'centers' => [
                ['Wewagama Kantha Samithiya', 'Wewagama', 0, 0, '09:30', 'collector', 2],
                ['Pothuhera Diriya Kendraya', 'Pothuhera', 0, 1, '15:00', 'recovery', 2],
                ['Ibbagamuwa Liya Shakthi', 'Ibbagamuwa', 0, 2, '10:00', 'collector', 3],
                ['Kuliyapitiya Pragathi Kendraya', 'Kuliyapitiya', 1, 3, '09:00', 'officer2', 2],
            ],
            'members_per_group' => 3, 'individual' => 12, 'mix' => ['si' => 70, 'ta' => 15, 'mu' => 15],
            'districts' => ['Kurunegala', 'Kurunegala', 'Puttalam'], 'route' => 'Kurunegala Town Route', 'capital' => '8000000',
        ],
        'RUHUNU' => [
            'name' => "Ruhunu Women's Microfinance", 'legal' => 'Ruhunu Women\'s Development Microfinance (Guarantee) Limited', 'prefix' => 'ruhunu', 'plan' => 'Growth',
            'about' => 'Pure center-based weekly group lending to women entrepreneurs',
            'address' => 'No. 45, Anagarika Dharmapala Mawatha, Matara', 'phone' => '0412220000', 'mask' => 'RUHUNUMF', 'lang' => 'si',
            'branches' => [['HO', 'Matara Head Office', 'Matara'], ['GLE', 'Galle Branch', 'Galle']],
            'staff' => [
                ['manager', 'Sriyani Wickramasinghe', 'branch_manager', [0, 1]], ['officer', 'Chamari Liyanage', 'loan_officer', [0]],
                ['recovery', 'Upul Gunasekara', 'recovery_officer', [0, 1]], ['officer2', 'Wasanthi Abeysekara', 'loan_officer', [1]], ['cashier', 'Rasika Karunaratne', 'cashier', [0, 1]],
            ],
            'products' => ['GL', 'GLS'],
            'centers' => [
                ['Weligama Samagi Kendraya', 'Weligama', 0, 0, '08:30', 'officer', 2],
                ['Akuressa Diriya Kantha', 'Akuressa', 0, 2, '09:30', 'recovery', 2],
                ['Hikkaduwa Liya Saviya', 'Hikkaduwa', 1, 1, '10:00', 'officer2', 2],
                ['Ahangama Prabodha Kendraya', 'Ahangama', 1, 4, '14:30', 'officer2', 2],
            ],
            'members_per_group' => 4, 'individual' => 0, 'female_only' => true, 'mix' => ['si' => 100],
            'districts' => ['Matara', 'Galle'], 'route' => null, 'capital' => '6000000',
        ],
        'LANKA' => [
            'name' => 'Lanka Business Credit (Pvt) Ltd', 'legal' => 'Lanka Business Credit (Private) Limited', 'prefix' => 'lanka', 'plan' => 'Enterprise (Annual)',
            'about' => 'Individual lending: business, vehicle, gold and personal loans',
            'address' => 'No. 120, Galle Road, Colombo 03', 'phone' => '0112220000', 'mask' => 'LANKABC', 'lang' => 'en',
            'branches' => [['HO', 'Colombo Head Office', 'Colombo'], ['GMP', 'Gampaha Branch', 'Gampaha'], ['JAF', 'Jaffna Branch', 'Jaffna']],
            'staff' => [
                ['manager', 'Priyantha Dissanayake', 'branch_manager', [0, 1, 2]], ['officer', 'Ahamed Nizam', 'loan_officer', [0, 1]], ['credit', 'Malathi Sivakumar', 'credit_officer', [0, 1, 2]],
                ['collector', 'Prakash Selvaraj', 'collection_officer', [2]], ['cashier', 'Iresha Senanayake', 'cashier', [0]], ['accountant', 'Mahinda Karunaratne', 'accountant', [0]],
            ],
            'products' => ['BL', 'VL', 'GOLD', 'PL'],
            'centers' => [],
            'members_per_group' => 0, 'individual' => 22, 'mix' => ['si' => 45, 'ta' => 35, 'mu' => 20],
            'districts' => ['Colombo', 'Gampaha', 'Jaffna'], 'route' => 'Colombo Business Route', 'capital' => '25000000',
        ],
    ];

    private const PRODUCTS = [
        'GL' => [['name' => 'Group Loan (weekly)', 'category' => 'group', 'description' => 'Weekly center-based group loan, flat rate'],
            ['min_amount' => '20000', 'max_amount' => '150000', 'default_amount' => '50000', 'min_term' => 12, 'max_term' => 52, 'frequencies' => 'weekly', 'interest_method' => 'flat', 'interest_rate' => '28', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '1', 'fee_collection' => 'upfront', 'penalty_type' => 'fixed_day', 'penalty_rate' => '10', 'grace_days' => 2, 'early_settlement_pct' => '0', 'approval_levels' => 1]],
        'GLS' => [['name' => 'Group Loan - Second Cycle', 'category' => 'group', 'description' => 'Larger weekly loan for members who repaid a first cycle'],
            ['min_amount' => '50000', 'max_amount' => '300000', 'default_amount' => '100000', 'min_term' => 24, 'max_term' => 52, 'frequencies' => 'weekly,fortnightly', 'interest_method' => 'flat', 'interest_rate' => '26', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '1', 'fee_collection' => 'upfront', 'penalty_type' => 'fixed_day', 'penalty_rate' => '15', 'grace_days' => 2, 'early_settlement_pct' => '0', 'approval_levels' => 1]],
        'PL' => [['name' => 'Personal Loan', 'category' => 'personal', 'description' => 'Monthly flat-rate personal loan'],
            ['min_amount' => '25000', 'max_amount' => '500000', 'default_amount' => '100000', 'min_term' => 3, 'max_term' => 36, 'frequencies' => 'monthly', 'interest_method' => 'flat', 'interest_rate' => '24', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '2', 'documentation_fee' => '500', 'fee_collection' => 'upfront', 'penalty_type' => 'percent_month', 'penalty_rate' => '3', 'grace_days' => 3, 'early_settlement_pct' => '2', 'required_guarantors' => 1, 'required_documents' => 'NIC copy,Utility bill', 'approval_levels' => 1]],
        'BL' => [['name' => 'Business Loan', 'category' => 'business', 'description' => 'Reducing-balance business loan'],
            ['min_amount' => '100000', 'max_amount' => '3000000', 'default_amount' => '500000', 'min_term' => 6, 'max_term' => 60, 'frequencies' => 'monthly,fortnightly', 'interest_method' => 'reducing', 'interest_rate' => '26', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '1.5', 'fee_collection' => 'financed', 'penalty_type' => 'percent_month', 'penalty_rate' => '2', 'grace_days' => 5, 'early_settlement_pct' => '3', 'required_guarantors' => 2, 'required_documents' => 'NIC copy,Business registration', 'approval_levels' => 2]],
        'DL' => [['name' => 'Daily Micro Loan', 'category' => 'emergency', 'description' => 'Daily collection micro loan'],
            ['min_amount' => '10000', 'max_amount' => '100000', 'default_amount' => '30000', 'min_term' => 30, 'max_term' => 120, 'frequencies' => 'daily,weekly', 'interest_method' => 'flat', 'interest_rate' => '3', 'rate_period' => 'monthly', 'processing_fee_type' => 'fixed', 'processing_fee' => '500', 'fee_collection' => 'upfront', 'penalty_type' => 'fixed_day', 'penalty_rate' => '20', 'grace_days' => 1, 'early_settlement_pct' => '0', 'approval_levels' => 1]],
        'VL' => [['name' => 'Vehicle Loan', 'category' => 'vehicle', 'description' => 'Three-wheeler, motorbike and small vehicle loans'],
            ['min_amount' => '300000', 'max_amount' => '5000000', 'default_amount' => '1200000', 'min_term' => 12, 'max_term' => 60, 'frequencies' => 'monthly', 'interest_method' => 'reducing', 'interest_rate' => '22', 'rate_period' => 'annual', 'processing_fee_type' => 'percent', 'processing_fee' => '1', 'documentation_fee' => '2500', 'fee_collection' => 'upfront', 'penalty_type' => 'percent_month', 'penalty_rate' => '2', 'grace_days' => 5, 'early_settlement_pct' => '4', 'required_guarantors' => 1, 'required_documents' => 'NIC copy,Vehicle registration', 'approval_levels' => 2]],
        'GOLD' => [['name' => 'Gold Loan', 'category' => 'gold', 'description' => 'Pawning-style gold loan, interest monthly'],
            ['min_amount' => '10000', 'max_amount' => '1000000', 'default_amount' => '100000', 'min_term' => 3, 'max_term' => 12, 'frequencies' => 'monthly', 'interest_method' => 'reducing', 'interest_rate' => '2', 'rate_period' => 'monthly', 'processing_fee_type' => 'fixed', 'processing_fee' => '250', 'fee_collection' => 'upfront', 'penalty_type' => 'percent_month', 'penalty_rate' => '1', 'grace_days' => 7, 'early_settlement_pct' => '0', 'required_documents' => 'NIC copy,Gold valuation slip', 'approval_levels' => 1]],
    ];

    private const NAMES = [
        'si' => ['m' => ['Sunil', 'Nimal', 'Chaminda', 'Kasun', 'Pradeep', 'Ajith', 'Lasantha', 'Mahinda', 'Upul', 'Roshan', 'Thilina', 'Gayan'],
                 'f' => ['Kumari', 'Nadeesha', 'Dilrukshi', 'Sandya', 'Chandani', 'Iresha', 'Malani', 'Shyamali', 'Nirosha', 'Anoma', 'Sriyani', 'Chamari', 'Wasanthi', 'Rasika', 'Manel', 'Deepika', 'Thushari', 'Inoka', 'Lakmini', 'Sewwandi'],
                 's' => ['Perera', 'Fernando', 'Silva', 'Jayasinghe', 'Bandara', 'Herath', 'Wijesinghe', 'Rathnayake', 'Gunasekara', 'Dissanayake', 'Senanayake', 'Wickramasinghe', 'Abeysekara', 'Karunaratne', 'Liyanage', 'Weerasinghe', 'Pathirana', 'Ekanayake']],
        'ta' => ['m' => ['Suresh', 'Kumar', 'Rajendran', 'Senthil', 'Prakash', 'Ganesh', 'Murugan', 'Vijay'],
                 'f' => ['Kamala', 'Priya', 'Malathi', 'Vasanthi', 'Shanthi', 'Lakshmi', 'Meena', 'Tharshini'],
                 's' => ['Thevarajah', 'Sivakumar', 'Rajaratnam', 'Nadarajah', 'Kanagaratnam', 'Selvaraj', 'Yogarajah', 'Balachandran']],
        'mu' => ['m' => ['Mohamed Rizwan', 'Ahamed Nizam', 'Mohamed Farook', 'Rifkhan'],
                 'f' => ['Fathima Rifka', 'Fathima Shifana', 'Sithy Naseema', 'Ayesha'],
                 's' => ['Ismail', 'Nizar', 'Farook', 'Hameed', 'Marikkar']],
    ];

    private const OCCUPATIONS = [
        'group' => ['Tailor', 'Vegetable seller', 'Food stall owner', 'Dairy farmer', 'Poultry farmer', 'Handloom weaver', 'Beautician', 'Grocery shop', 'Coir products', 'Spice processing', 'Sweets maker', 'Mushroom grower'],
        'individual' => ['Shop owner', 'Three-wheel driver', 'Trader', 'Teacher', 'Contractor', 'Hardware store owner', 'Restaurant owner', 'Lorry owner', 'Pharmacy owner', 'Mobile phone shop', 'Farmer', 'Garment supplier'],
    ];

    private static int $seed = 1;

    private static function rnd(int $min, int $max): int
    {
        // small deterministic generator so the same demo data is produced every time
        self::$seed = (self::$seed * 1103515245 + 12345) & 0x7fffffff;
        return $min + (self::$seed % ($max - $min + 1));
    }

    private static function pick(array $a)
    {
        return $a[self::rnd(0, count($a) - 1)];
    }

    // ------------------------------------------------------------------ public API

    /** Status of each demo company: code => [exists, tenant_id, customers, loans, admin]. */
    public static function status(): array
    {
        $out = [];
        foreach (self::COMPANIES as $code => $p) {
            $tid = DB::value('SELECT id FROM tenants WHERE code = ?', [$code]);
            $out[$code] = ['profile' => $p, 'tenant_id' => $tid ? (int)$tid : null, 'admin' => $p['prefix'] . '.admin',
                'customers' => $tid ? (int)DB::value('SELECT COUNT(*) FROM customers WHERE tenant_id = ?', [$tid]) : 0,
                'loans' => $tid ? (int)DB::value('SELECT COUNT(*) FROM loans WHERE tenant_id = ?', [$tid]) : 0,
                'centers' => $tid ? (int)DB::value('SELECT COUNT(*) FROM centers WHERE tenant_id = ?', [$tid]) : 0,
                'created' => $tid ? date('Y-m-d H:i', strtotime((string)Settings::get((int)$tid, 'company_created', ''))) : null];
        }
        return $out;
    }

    /** Create every demo company that does not exist yet. Returns the codes created. */
    public static function createAll(?callable $log = null): array
    {
        $done = [];
        foreach (array_keys(self::COMPANIES) as $code) {
            if (!DB::value('SELECT id FROM tenants WHERE code = ?', [$code])) {
                self::create($code, $log);
                $done[] = $code;
            }
        }
        return $done;
    }

    /** Remove and re-create a demo company with fresh dates. */
    public static function reset(string $code, ?callable $log = null): int
    {
        @set_time_limit(600);
        // one transaction: if building fails, the old demo company stays as it was
        return DB::transaction(function () use ($code, $log) {
            self::remove($code);
            return self::create($code, $log);
        });
    }

    /** Delete a demo company and all its data. Only the demo codes above can be removed this way. */
    public static function remove(string $code): void
    {
        if (!isset(self::COMPANIES[$code])) {
            throw new \RuntimeException('Only demo companies can be removed here.');
        }
        $tid = DB::value('SELECT id FROM tenants WHERE code = ?', [$code]);
        if (!$tid) {
            return;
        }
        self::purgeTenant((int)$tid);
    }

    /** Create one demo company. Returns the tenant id. */
    public static function create(string $code, ?callable $log = null): int
    {
        $p = self::COMPANIES[$code] ?? throw new \RuntimeException("Unknown demo company $code");
        if (DB::value('SELECT id FROM tenants WHERE code = ?', [$code])) {
            throw new \RuntimeException("Demo company $code already exists. Use reset.");
        }
        $log ??= fn(string $m) => null;
        @set_time_limit(600);
        self::$seed = crc32($code) & 0x7fffffff;
        [$prevSystem, $prevMuted] = [Auth::$systemContext, \App\Core\Audit::$muted];
        Auth::$systemContext = true;
        \App\Core\Audit::$muted = true;
        try {
            $tid = DB::transaction(fn() => self::build($code, $p));
        } finally {
            Auth::$systemContext = $prevSystem;
            \App\Core\Audit::$muted = $prevMuted;
        }
        $s = self::status()[$code];
        $log("Demo company {$p['name']} ($code): {$s['customers']} customers, {$s['centers']} centers, {$s['loans']} loans · login {$p['prefix']}.admin / " . self::PASSWORD);
        return $tid;
    }

    // ------------------------------------------------------------------ builder

    private static function build(string $code, array $p): int
    {
        $pre = $p['prefix'];
        $tid = TenantService::create([
            'name' => $p['name'], 'code' => $code, 'legal_name' => $p['legal'], 'registration_no' => 'PV ' . self::rnd(10000, 99999),
            'address' => $p['address'], 'phone' => $p['phone'], 'email' => "info@$pre.example", 'admin_username' => "$pre.admin",
            'admin_password' => self::PASSWORD, 'admin_name' => ucfirst($pre) . ' Company Admin', 'admin_email' => "admin@$pre.example",
            'status' => 'active', 'verified' => 1, 'language' => $p['lang'], 'must_change_password' => 0,
            'plan_id' => (int)DB::value('SELECT id FROM subscription_plans WHERE name = ?', [$p['plan']]) ?: null,
        ]);
        DB::update('tenants', ['created_at' => date('Y-m-d H:i:s', strtotime('-240 days'))], ['id' => $tid]);

        // Branches
        $branches = [(int)DB::value('SELECT id FROM branches WHERE tenant_id = ?', [$tid])];
        DB::update('branches', ['code' => $p['branches'][0][0], 'name' => $p['branches'][0][1], 'address' => $p['branches'][0][2]], ['id' => $branches[0]]);
        foreach (array_slice($p['branches'], 1) as $i => [$bc, $bn, $town]) {
            $branches[] = DB::insert('branches', ['tenant_id' => $tid, 'code' => $bc, 'name' => $bn, 'address' => $town, 'phone' => '07' . self::rnd(10000000, 89999999)]);
        }
        $adminId = (int)DB::value('SELECT id FROM users WHERE username = ?', ["$pre.admin"]);
        foreach (array_slice($branches, 1) as $b) {
            DB::insert('user_branches', ['user_id' => $adminId, 'branch_id' => $b]);
        }

        // Staff
        $roles = array_column(DB::all('SELECT id, slug FROM roles WHERE tenant_id = ?', [$tid]), 'id', 'slug');
        $staff = ['admin' => $adminId];
        $hash = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
        foreach ($p['staff'] as [$key, $name, $role, $bIdx]) {
            $uid = DB::insert('users', ['tenant_id' => $tid, 'role_id' => $roles[$role], 'username' => "$pre.$key", 'password_hash' => $hash, 'full_name' => $name,
                'email' => "$key@$pre.example", 'phone' => '07' . self::rnd(10000000, 89999999), 'language' => $p['lang']]);
            foreach ($bIdx as $bi) {
                DB::insert('user_branches', ['user_id' => $uid, 'branch_id' => $branches[$bi]]);
            }
            $staff[$key] = $uid;
        }
        $officer = $staff['officer'];
        $cashierId = $staff['cashier'] ?? $adminId;
        $approver = $staff['credit'] ?? $staff['manager'] ?? $adminId;

        // Company settings: own eSMS account (switched off until real credentials are entered) and email sender name
        foreach (['sms_use_platform' => '0', 'sms_enabled' => '0', 'sms_username' => $pre . '_esms', 'sms_mask' => $p['mask'],
                     'email_from_name' => $p['name']] as $k => $v) {
            Settings::set($tid, $k, $v);
        }

        // Opening capital
        $cash = AccountingService::account($tid, 'CASH');
        $bank = AccountingService::account($tid, 'BANK');
        $cap = Money::toCents($p['capital']);
        AccountingService::post($tid, $branches[0], date('Y-m-d', strtotime('-230 days')), 'Opening capital introduced', 'opening', null, [
            [$bank, intdiv($cap * 4, 5), 0, 'Capital'], [$cash, $cap - intdiv($cap * 4, 5), 0, 'Capital'],
            [AccountingService::account($tid, 'CAPITAL'), 0, $cap, 'Owner capital'],
        ]);

        // Products
        $prods = [];
        foreach ($p['products'] as $pc) {
            [$meta, $ver] = self::PRODUCTS[$pc];
            $pid = DB::insert('loan_products', ['tenant_id' => $tid, 'code' => $pc] + $meta);
            $vid = DB::insert('loan_product_versions', ['tenant_id' => $tid, 'product_id' => $pid, 'version_no' => 1, 'effective_date' => date('Y-m-d', strtotime('-1 year'))] + $ver);
            DB::update('loan_products', ['current_version_id' => $vid], ['id' => $pid]);
            $prods[$pc] = [$pid, $vid];
        }

        // Centers & groups
        $centerSlots = []; // [center_id, group_id, branch_id, officer_id]
        $n = 0;
        foreach ($p['centers'] as [$cname, $village, $bi, $dayOffset, $time, $offKey, $groups]) {
            $n++;
            $cid = DB::insert('centers', ['tenant_id' => $tid, 'branch_id' => $branches[$bi], 'code' => sprintf('CTR-%04d', $n), 'name' => $cname, 'village' => $village,
                'address' => $village . ' community hall', 'meeting_day' => (((int)date('N') - 1 + $dayOffset) % 7) + 1, 'meeting_time' => $time . ':00',
                'officer_id' => $staff[$offKey] ?? $officer, 'leader_phone' => '07' . self::rnd(10000000, 89999999), 'created_by' => $adminId,
                'created_at' => date('Y-m-d H:i:s', strtotime('-220 days'))]);
            for ($g = 1; $g <= $groups; $g++) {
                $gid = DB::insert('customer_groups', ['tenant_id' => $tid, 'center_id' => $cid, 'code' => 'G' . $g, 'name' => self::pick(['Isuru', 'Saviya', 'Diriya', 'Pahana', 'Udaya', 'Sisila', 'Ranmal', 'Nelum', 'Mal']) . ' Group']);
                for ($m = 0; $m < $p['members_per_group']; $m++) {
                    $centerSlots[] = [$cid, $gid, $branches[$bi], $staff[$offKey] ?? $officer];
                }
            }
        }
        DB::query("INSERT INTO number_sequences (tenant_id, seq_key, next_value) VALUES (?, 'center', ?) ON DUPLICATE KEY UPDATE next_value = VALUES(next_value)", [$tid, $n + 1]);

        // Customers
        $customers = [];
        $total = count($centerSlots) + $p['individual'];
        for ($i = 0; $i < $total; $i++) {
            $slot = $centerSlots[$i] ?? null;
            $bi = $slot ? array_search($slot[2], $branches, true) : $i % count($branches);
            $customers[] = self::makeCustomer($tid, $p, $i, $slot, $branches[$bi], $slot[3] ?? ($staff[$bi === 0 ? 'officer' : ('officer2')] ?? $officer), $p['districts'][$bi] ?? $p['districts'][0]);
        }
        // group leaders + center leader
        foreach (DB::all('SELECT id, center_id FROM customer_groups WHERE tenant_id = ?', [$tid]) as $g) {
            $leader = DB::row('SELECT id, full_name FROM customers WHERE group_id = ? ORDER BY id LIMIT 1', [$g['id']]);
            if ($leader) {
                DB::update('customer_groups', ['leader_customer_id' => $leader['id']], ['id' => $g['id']]);
                DB::query('UPDATE centers SET leader_name = COALESCE(leader_name, ?) WHERE id = ?', [$leader['full_name'], $g['center_id']]);
            }
        }

        // Loans: behaviour mix -> good payers, late (arrears), bad (recovery), settled, new
        $behaviours = array_merge(array_fill(0, 11, 'good'), array_fill(0, 4, 'late'), array_fill(0, 2, 'bad'), array_fill(0, 2, 'settled'), ['new']);
        $loans = [];
        foreach ($customers as $i => $c) {
            if ($i % 9 === 8) {
                continue; // some customers have no loan yet
            }
            $beh = self::pick($behaviours);
            if ($c['center_id']) {
                $pc = isset($prods['GLS']) && $i % 4 === 0 ? 'GLS' : 'GL';
                [$amt, $term, $freq] = $pc === 'GLS' ? [(string)(self::rnd(8, 20) * 10000), 40, 'weekly'] : [(string)(self::rnd(3, 10) * 10000), self::pick([20, 26, 30]), 'weekly'];
                $ago = $beh === 'settled' ? 7 * $term + self::rnd(7, 40) : ($beh === 'new' ? self::rnd(1, 5) : self::rnd(5, 7 * $term - 14));
            } else {
                $pc = self::pick(array_values(array_diff(array_keys($prods), ['GL', 'GLS'])));
                [$amt, $term, $freq] = match ($pc) {
                    'BL' => [(string)(self::rnd(3, 30) * 50000), self::pick([12, 18, 24, 36]), 'monthly'],
                    'VL' => [(string)(self::rnd(6, 30) * 100000), self::pick([24, 36, 48]), 'monthly'],
                    'GOLD' => [(string)(self::rnd(5, 40) * 10000), self::pick([3, 6, 12]), 'monthly'],
                    'DL' => [(string)(self::rnd(2, 8) * 5000), self::pick([30, 60]), 'daily'],
                    default => [(string)(self::rnd(5, 30) * 10000), self::pick([6, 10, 12, 18, 24]), 'monthly'],
                };
                $span = $freq === 'daily' ? $term : 30 * $term;
                $ago = $beh === 'settled' ? $span + self::rnd(10, 40) : ($beh === 'new' ? self::rnd(1, 10) : self::rnd(min(20, $span - 1), max(25, min(220, $span - 10))));
            }
            $ago = min($ago, 225);
            if ($c['center_id']) {
                // disburse on a meeting day so every weekly instalment falls on the center's meeting day
                $md = (int)DB::value('SELECT meeting_day FROM centers WHERE id = ?', [$c['center_id']]);
                $ago += ((int)date('N', strtotime("-$ago days")) - $md + 7) % 7;
            }
            $loans[] = self::makeLoan($tid, $c, $prods[$pc], $amt, $term, $freq, $ago, $beh, $officer, $approver, $cashierId, $cash, $staff);
        }

        // Pending applications for the approval queue
        $noLoan = array_values(array_filter($customers, fn($c) => !DB::value('SELECT id FROM loans WHERE customer_id = ?', [$c['id']])));
        foreach (array_slice($noLoan, 0, 3) as $k => $c) {
            $pc = $c['center_id'] ? 'GL' : self::pick(array_values(array_diff(array_keys($prods), ['GL', 'GLS'])));
            [$pid, $vid] = $prods[$pc];
            DB::insert('loan_applications', ['tenant_id' => $tid, 'branch_id' => $c['branch_id'], 'customer_id' => $c['id'], 'product_id' => $pid, 'product_version_id' => $vid,
                'application_no' => Sequence::forTenant($tid, 'application'), 'requested_amount' => $pc === 'GL' ? '50000' : '250000', 'requested_term' => $pc === 'GL' ? 26 : 12,
                'frequency' => $pc === 'GL' ? 'weekly' : 'monthly', 'purpose' => self::pick(['Stock purchase', 'Buy a sewing machine', 'Shop renovation', 'Working capital']),
                'status' => ['submitted', 'submitted', 'draft'][$k], 'created_by' => $officer, 'submitted_at' => $k < 2 ? date('Y-m-d H:i:s', strtotime('-' . ($k + 1) . ' days')) : null]);
        }

        // Center collection batches: group each meeting's receipts (center + date) into a batch
        foreach (DB::all("SELECT t.id, t.txn_date, c.center_id, ce.officer_id FROM loan_transactions t JOIN loans l ON l.id = t.loan_id JOIN customers c ON c.id = l.customer_id
                JOIN centers ce ON ce.id = c.center_id WHERE t.tenant_id = ? AND t.txn_type = 'repayment' AND t.txn_date >= ? ORDER BY t.txn_date, t.id", [$tid, date('Y-m-d', strtotime('-60 days'))]) as $t) {
            $center = DB::row('SELECT * FROM centers WHERE id = ?', [$t['center_id']]);
            $src = $center['id'] % 2 ? 'field' : 'cashier';
            $by = $src === 'field' ? (int)$t['officer_id'] : $cashierId;
            $bid = CenterService::openBatch($tid, $center, $t['txn_date'], 'seed-' . $center['id'] . '-' . $t['txn_date'], $src, null, null, $by);
            DB::update('loan_transactions', ['collection_batch_id' => $bid, 'received_by' => $by, 'source' => $src === 'field' ? 'mobile' : 'web'], ['id' => $t['id']]);
        }
        foreach (DB::all('SELECT id FROM center_collections WHERE tenant_id = ?', [$tid]) as $b) {
            CenterService::recalc((int)$b['id']);
            DB::query('UPDATE center_collections SET attendance = items_count + ? WHERE id = ?', [self::rnd(0, 2), $b['id']]);
        }

        // Recovery work on overdue loans
        $recUser = $staff['recovery'] ?? $staff['collector'] ?? $officer;
        foreach (DB::all("SELECT id, days_overdue, arrears_amount FROM loans WHERE tenant_id = ? AND status = 'active' AND days_overdue > 0 ORDER BY days_overdue DESC", [$tid]) as $k => $l) {
            DB::insert('collection_visits', ['tenant_id' => $tid, 'loan_id' => $l['id'], 'officer_id' => $recUser, 'visit_date' => date('Y-m-d', strtotime('-' . self::rnd(1, 6) . ' days')),
                'outcome' => self::pick(['promise', 'not_home', 'partial', 'promise']), 'note' => self::pick(['Customer at work, spoke to spouse', 'Business slow this month', 'Promised after harvest', 'Will pay on Friday'])]);
            if ($l['days_overdue'] < 15 && $k > 2) {
                continue;
            }
            $case = DB::insert('recovery_cases', ['tenant_id' => $tid, 'loan_id' => $l['id'], 'assigned_to' => $recUser, 'status' => $l['days_overdue'] > 60 ? 'escalated' : 'open',
                'priority' => $l['days_overdue'] > 30 ? 'high' : 'medium', 'next_followup' => date('Y-m-d', strtotime('+' . self::rnd(1, 5) . ' days')),
                'notes' => 'Opened for arrears of ' . $l['days_overdue'] . ' days', 'opened_by' => $staff['manager'] ?? $adminId, 'opened_at' => date('Y-m-d H:i:s', strtotime('-' . min(30, (int)$l['days_overdue']) . ' days'))]);
            DB::insert('recovery_actions', ['tenant_id' => $tid, 'case_id' => $case, 'loan_id' => $l['id'], 'action_type' => 'call', 'outcome' => 'Reminded of overdue amount', 'user_id' => $recUser, 'created_at' => date('Y-m-d H:i:s', strtotime('-10 days'))]);
            $kept = self::rnd(0, 2);
            DB::insert('recovery_actions', ['tenant_id' => $tid, 'case_id' => $case, 'loan_id' => $l['id'], 'action_type' => 'visit', 'outcome' => 'Promise to pay',
                'ptp_date' => date('Y-m-d', strtotime($kept === 0 ? '-3 days' : '+' . self::rnd(1, 7) . ' days')), 'ptp_amount' => Money::fromCents(intdiv(Money::toCents($l['arrears_amount']), 2)),
                'ptp_status' => $kept === 0 ? 'broken' : 'pending', 'user_id' => $recUser, 'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))]);
        }

        // Collection route (individual lending)
        if ($p['route']) {
            $route = DB::insert('collection_routes', ['tenant_id' => $tid, 'branch_id' => $branches[0], 'name' => $p['route'], 'officer_id' => $staff['collector'] ?? $officer]);
            $seq = 0;
            foreach ($customers as $c) {
                if (!$c['center_id'] && $c['branch_id'] === $branches[0] && $seq < 8) {
                    DB::insert('route_customers', ['route_id' => $route, 'customer_id' => $c['id'], 'sequence' => ++$seq]);
                }
            }
        }

        // Savings accounts (main demo company): automatic accounts for new customers, a few months of deposits
        if ($code === 'DEMO') {
            DB::update('tenants', ['savings_enabled' => 1], ['id' => $tid]);
            Settings::set($tid, 'savings_auto_create', '1');
            $sv = array_values(array_filter($customers, fn($c) => !$c['center_id']));
            $sv = array_merge(array_slice($sv, 0, 10), array_slice(array_values(array_filter($customers, fn($c) => (bool)$c['center_id'])), 0, 6));
            foreach ($sv as $k => $c) {
                $acc = SavingsService::open($tid, (int)$c['id'], 'manual', $adminId);
                DB::update('savings_accounts', ['opened_on' => date('Y-m-d', strtotime('-' . (75 - $k) . ' days'))], ['id' => $acc]);
                foreach ([70, 45, 20, 6] as $n => $ago) {
                    if ($n > 0 && self::rnd(0, 3) === 0) {
                        continue;
                    }
                    $by = $c['center_id'] ? (int)$officer : $cashierId;
                    $txn = SavingsService::post($tid, $acc, 'deposit', ['amount' => (string)(self::rnd(2, 20) * 250), 'date' => date('Y-m-d', strtotime('-' . ($ago - ($k % 5)) . ' days')),
                        'cash_account_id' => $cash, 'method' => 'cash', 'source' => $c['center_id'] ? 'offline' : 'web']);
                    DB::update('savings_transactions', ['received_by' => $by], ['id' => $txn]);
                }
                if ($k === 2) {
                    $bal = Money::toCents((string)DB::value('SELECT balance FROM savings_accounts WHERE id = ?', [$acc]));
                    $txn = SavingsService::post($tid, $acc, 'withdrawal', ['amount' => Money::fromCents(intdiv($bal, 200) * 100), 'date' => date('Y-m-d', strtotime('-3 days')), 'cash_account_id' => $cash, 'method' => 'cash']);
                    DB::update('savings_transactions', ['received_by' => $cashierId], ['id' => $txn]);
                }
            }
        }

        // SMS history (sample log of what would have been sent through the company's own account)
        self::sampleSms($tid, $p);

        // Expenses: rent, salaries and utilities for the last three months
        $expAcc = array_column(DB::all('SELECT id, code FROM chart_of_accounts WHERE tenant_id = ?', [$tid]), 'id', 'code');
        $scale = max(1, intdiv(Money::toCents($p['capital']), 500000000));
        for ($mo = 3; $mo >= 1; $mo--) {
            $d = date('Y-m-05', strtotime("-$mo months"));
            foreach ([['5010', 'Office rent', 'Landlord', 45000], ['5000', 'Staff salaries', 'Payroll', 180000], ['5020', 'Electricity & water', 'CEB / NWSDB', 12000]] as [$acc, $desc, $payee, $amt]) {
                $acct = $expAcc[$acc] ?? $expAcc['5010'] ?? null;
                if (!$acct) {
                    continue;
                }
                $cents = Money::toCents((string)($amt * $scale));
                $jid = AccountingService::post($tid, $branches[0], $d, $desc, 'expense', null, [[$acct, $cents, 0, $desc], [$bank, 0, $cents, $desc]]);
                DB::insert('expenses', ['tenant_id' => $tid, 'branch_id' => $branches[0], 'expense_date' => $d, 'account_id' => $acct, 'paid_from_account_id' => $bank,
                    'amount' => Money::fromCents($cents), 'payee' => $payee, 'description' => $desc, 'journal_id' => $jid, 'created_by' => $staff['accountant'] ?? $adminId]);
            }
        }
        return $tid;
    }

    private static function makeCustomer(int $tid, array $p, int $i, ?array $slot, int $branchId, int $officer, string $district): array
    {
        $roll = self::rnd(1, 100);
        $eth = 'si';
        $acc = 0;
        foreach ($p['mix'] as $k => $pct) {
            $acc += $pct;
            if ($roll <= $acc) {
                $eth = $k;
                break;
            }
        }
        $female = !empty($p['female_only']) || ($slot ? self::rnd(1, 10) <= 8 : self::rnd(1, 10) <= 4);
        $pool = self::NAMES[$eth];
        $first = self::pick($pool[$female ? 'f' : 'm']);
        $sur = self::pick($pool['s']);
        $name = $eth === 'si' ? "$sur $first" : "$first $sur";
        $year = self::rnd(1965, 2001);
        $day = self::rnd(1, 365) + ($female ? 500 : 0);
        $nic = sprintf('%04d%03d%05d', $year, $day, ($i * 37 + self::rnd(1, 30000)) % 100000);
        $parsed = Nic::parse($nic);
        $mobile = self::pick(['077', '071', '076', '075', '078', '070', '072']) . sprintf('%07d', (crc32($p['prefix']) + $i * 7919 + self::rnd(0, 999)) % 10000000);
        $lang = $eth === 'ta' ? 'ta' : ($eth === 'mu' ? self::pick(['ta', 'en']) : ($p['lang'] === 'si' ? 'si' : self::pick(['si', 'si', 'en'])));
        $occ = self::pick(self::OCCUPATIONS[$slot ? 'group' : 'individual']);
        $inc = $slot ? self::rnd(25, 90) * 1000 : self::rnd(60, 400) * 1000;
        $village = $slot ? (string)DB::value('SELECT village FROM centers WHERE id = ?', [$slot[0]]) : $district;
        $addr = 'No. ' . self::rnd(3, 250) . ', ' . self::pick(['Temple Road', 'Main Street', 'Station Road', 'School Lane', 'Church Road', 'Lake Road', 'Hospital Road']) . ', ' . $village;
        $created = date('Y-m-d H:i:s', strtotime('-' . self::rnd(160, 230) . ' days'));
        $id = DB::insert('customers', [
            'tenant_id' => $tid, 'branch_id' => $branchId, 'officer_id' => $officer, 'center_id' => $slot[0] ?? null, 'group_id' => $slot[1] ?? null,
            'customer_no' => Sequence::forTenant($tid, 'customer'), 'title' => $female ? self::pick(['Mrs', 'Ms']) : 'Mr', 'full_name' => $name,
            'initials' => NameService::withInitials($name), 'preferred_name' => explode(' ', $first)[0], 'id_type' => 'nic', 'nic' => $nic, 'dob' => $parsed['dob'] ?? null, 'gender' => $female ? 'female' : 'male',
            'mobile' => $mobile, 'language' => $lang, 'perm_address' => $addr, 'curr_address' => $addr, 'district' => $district, 'occupation' => $occ,
            'monthly_income' => (string)$inc, 'monthly_expenses' => (string)intdiv($inc * self::rnd(40, 70), 100),
            'emergency_name' => self::pick($pool[$female ? 'm' : 'f']) . ' ' . $sur, 'emergency_phone' => '07' . self::rnd(10000000, 89999999),
            'emergency_relation' => self::pick(['Spouse', 'Brother', 'Sister', 'Son', 'Daughter']), 'created_by' => $officer, 'created_at' => $created,
        ]);
        return ['id' => $id, 'branch_id' => $branchId, 'center_id' => $slot[0] ?? null, 'officer_id' => $officer];
    }

    private static function makeLoan(int $tid, array $c, array $prod, string $amt, int $term, string $freq, int $ago, string $beh, int $officer, int $approver, int $cashier, int $cash, array $staff): int
    {
        [$pid, $vid] = $prod;
        $pv = DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$vid]);
        $appId = DB::insert('loan_applications', [
            'tenant_id' => $tid, 'branch_id' => $c['branch_id'], 'customer_id' => $c['id'], 'product_id' => $pid, 'product_version_id' => $vid,
            'application_no' => Sequence::forTenant($tid, 'application'), 'requested_amount' => $amt, 'requested_term' => $term, 'frequency' => $freq,
            'purpose' => self::pick(['Business expansion', 'Working capital', 'Buy stock', 'Equipment', 'Home business', 'Vehicle purchase']),
            'status' => 'approved', 'approved_amount' => $amt, 'approved_term' => $term, 'approved_frequency' => $freq, 'approved_rate' => $pv['interest_rate'],
            'approvals_done' => (int)$pv['approval_levels'], 'created_by' => $c['officer_id'],
            'submitted_at' => date('Y-m-d H:i:s', strtotime('-' . ($ago + 3) . ' days')), 'decided_at' => date('Y-m-d H:i:s', strtotime('-' . ($ago + 1) . ' days')),
            'created_at' => date('Y-m-d H:i:s', strtotime('-' . ($ago + 4) . ' days')),
        ]);
        DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $appId, 'level' => 0, 'action' => 'submit', 'user_id' => $c['officer_id']]);
        for ($lv = 1; $lv <= (int)$pv['approval_levels']; $lv++) {
            DB::insert('loan_approvals', ['tenant_id' => $tid, 'application_id' => $appId, 'level' => $lv, 'action' => 'approve', 'user_id' => $lv === 1 ? $approver : ($staff['manager'] ?? $approver),
                'amount' => $amt, 'term' => $term, 'rate' => $pv['interest_rate'], 'reason' => 'Meets criteria']);
        }
        $loanId = LoanService::disburse($tid, $appId, ['date' => date('Y-m-d', strtotime("-$ago days")), 'method' => 'cash', 'cash_account_id' => $cash]);
        DB::update('loans', ['disbursed_by' => $cashier, 'officer_id' => $c['officer_id']], ['id' => $loanId]);
        DB::query("UPDATE loan_transactions SET received_by = ? WHERE loan_id = ? AND txn_type = 'disbursement'", [$cashier, $loanId]);

        $rows = LoanService::currentRows($loanId);
        $due = array_values(array_filter($rows, fn($r) => $r['due_date'] < today())); // today's instalments stay open for the collection screens
        $pay = match ($beh) {
            'late' => max(0, count($due) - self::rnd(1, 3)),
            'bad' => (int)floor(count($due) * 0.4),
            default => count($due),
        };
        $collector = $c['center_id'] ? $c['officer_id'] : ($staff['collector'] ?? $cashier);
        $last = '0000-00-00';
        for ($k = 0; $k < $pay; $k++) {
            $r = $due[$k];
            $amount = Money::toCents($r['principal_due']) + Money::toCents($r['interest_due']) + Money::toCents($r['fee_due']);
            // occasional late payment (a few days after the due date) for realism
            $date = $beh === 'good' && self::rnd(1, 8) === 1 ? min(today(), date('Y-m-d', strtotime($r['due_date'] . ' +' . self::rnd(1, 4) . ' days'))) : $r['due_date'];
            $date = max($date, $last);
            $last = $date;
            try {
                $txn = LoanService::repay($tid, $loanId, ['amount' => Money::fromCents($amount), 'date' => $date, 'method' => 'cash', 'cash_account_id' => $cash, 'source' => 'web']);
                DB::update('loan_transactions', ['received_by' => self::rnd(0, 1) ? $collector : $cashier], ['id' => $txn]);
            } catch (\RuntimeException) {
                break; // e.g. the remaining balance is smaller than an instalment (penalties allocated first)
            }
        }
        if ($beh === 'settled') {
            $left = LoanService::position($loanId)['total'];
            if ($left > 0 && DB::value('SELECT status FROM loans WHERE id = ?', [$loanId]) === 'active') {
                LoanService::repay($tid, $loanId, ['amount' => Money::fromCents($left), 'date' => today(), 'method' => 'cash', 'cash_account_id' => $cash, 'source' => 'web']);
            }
        }
        LoanService::accruePenalties($tid, $loanId, today());
        LoanService::refreshArrears($loanId);
        return $loanId;
    }

    private static function sampleSms(int $tid, array $p): void
    {
        $txns = DB::all("SELECT t.txn_no, t.amount, t.txn_date, t.balance_after, l.id loan_id, l.loan_no, c.id cid, c.mobile, c.preferred_name FROM loan_transactions t JOIN loans l ON l.id = t.loan_id
            JOIN customers c ON c.id = l.customer_id WHERE t.tenant_id = ? AND t.txn_type = 'repayment' ORDER BY t.txn_date DESC, t.id DESC LIMIT 25", [$tid]);
        foreach ($txns as $k => $t) {
            $ok = $k % 9 !== 4;
            DB::insert('sms_logs', ['tenant_id' => $tid, 'customer_id' => $t['cid'], 'loan_id' => $t['loan_id'], 'event_key' => 'payment_received', 'mobile' => '94' . substr($t['mobile'], 1),
                'message' => "Dear {$t['preferred_name']}, we received Rs. " . Money::format($t['amount']) . " for loan {$t['loan_no']} (receipt {$t['txn_no']}). Balance Rs. " . Money::format($t['balance_after']) . ". - {$p['mask']}",
                'transaction_id' => (int)(date('ymdHis', strtotime($t['txn_date'] . ' 10:00')) . sprintf('%06d', $k)), 'campaign_id' => $ok ? (string)self::rnd(100000, 999999) : null,
                'status' => $ok ? 'sent' : 'failed', 'campaign_status' => $ok ? 'completed' : null,
                'provider_response' => $ok ? '{"status":"success","comment":"Demo sample","data":{"userId":1,"campaignCost":1}}' : '{"status":"failed","errCode":"102","comment":"Demo sample: insufficient wallet balance"}',
                'attempts' => 1, 'created_at' => $t['txn_date'] . ' 10:0' . ($k % 10) . ':00', 'sent_at' => $ok ? $t['txn_date'] . ' 10:0' . ($k % 10) . ':05' : null]);
        }
        foreach (DB::all("SELECT l.id, l.loan_no, c.id cid, c.mobile, c.preferred_name, l.arrears_amount FROM loans l JOIN customers c ON c.id = l.customer_id WHERE l.tenant_id = ? AND l.status = 'active' AND l.days_overdue > 0 LIMIT 8", [$tid]) as $l) {
            DB::insert('sms_logs', ['tenant_id' => $tid, 'customer_id' => $l['cid'], 'loan_id' => $l['id'], 'event_key' => 'overdue_notice', 'mobile' => '94' . substr($l['mobile'], 1),
                'message' => "Dear {$l['preferred_name']}, your loan {$l['loan_no']} is overdue by Rs. " . Money::format($l['arrears_amount']) . ". Please pay at the next meeting or call us. - {$p['mask']}",
                'status' => 'sent', 'attempts' => 1, 'provider_response' => '{"status":"success","comment":"Demo sample"}', 'created_at' => date('Y-m-d 08:30:00', strtotime('-1 day')), 'sent_at' => date('Y-m-d 08:30:04', strtotime('-1 day'))]);
        }
    }

    /** Delete a company and everything that belongs to it. */
    private static function purgeTenant(int $tid): void
    {
        $pdo = DB::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $userIds = array_map('intval', array_column(DB::all('SELECT id, username FROM users WHERE tenant_id = ?', [$tid]), 'id'));
            $usernames = array_column(DB::all('SELECT username FROM users WHERE tenant_id = ?', [$tid]), 'username');
            if ($userIds) {
                $in = implode(',', $userIds);
                foreach (['user_branches', 'user_permissions', 'password_resets'] as $t) {
                    if (\App\Core\Migrator::hasColumn($t, 'user_id')) {
                        $pdo->exec("DELETE FROM `$t` WHERE user_id IN ($in)");
                    }
                }
                foreach (array_chunk($usernames, 200) as $chunk) {
                    DB::query('DELETE FROM login_attempts WHERE username IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')', $chunk);
                }
            }
            DB::query('DELETE rp FROM role_permissions rp JOIN roles r ON r.id = rp.role_id WHERE r.tenant_id = ?', [$tid]);
            DB::query('DELETE rc FROM route_customers rc JOIN collection_routes r ON r.id = rc.route_id WHERE r.tenant_id = ?', [$tid]);
            $tables = array_column(DB::all("SELECT TABLE_NAME t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'tenant_id'"), 't');
            foreach ($tables as $t) {
                DB::query("DELETE FROM `$t` WHERE tenant_id = ?", [$tid]);
            }
            DB::query('DELETE FROM tenants WHERE id = ?', [$tid]);
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        Settings::forget($tid);
        $dir = config('storage_path') . '/documents/' . $tid;
        if (is_dir($dir)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
            }
            @rmdir($dir);
        }
    }
}
