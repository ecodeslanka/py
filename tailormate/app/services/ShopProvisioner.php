<?php
declare(strict_types=1);

/** Creates a new shop tenant with sensible defaults (used by signup, superadmin and installer). */
final class ShopProvisioner
{
    public static function create(array $shop, array $owner, bool $demo = false): int
    {
        return DB::tx(function () use ($shop, $owner, $demo) {
            $ts = now();
            $email = strtolower(trim($owner['email']));
            $userId = (int)DB::value('SELECT id FROM users WHERE email = ?', [$email]);
            if (!$userId) {
                $userId = DB::insert('users', [
                    'name' => $owner['name'],
                    'email' => $email,
                    'mobile' => $owner['mobile'] ?? null,
                    'password_hash' => password_hash($owner['password'], PASSWORD_DEFAULT),
                    'status' => 'active',
                    'created_at' => $ts,
                ]);
            }
            $trialDays = (int)setting('trial_days', '14');
            $shopId = DB::insert('shops', [
                'name' => $shop['name'],
                'code' => $shop['code'] ?? null,
                'owner_user_id' => $userId,
                'address' => $shop['address'] ?? null,
                'phone' => $shop['phone'] ?? null,
                'email' => $shop['email'] ?? $email,
                'currency' => $shop['currency'] ?? 'LKR',
                'invoice_footer' => 'Thank you for your business!',
                'status' => 'active',
                'trial_ends_at' => date('Y-m-d', strtotime('+' . max(0, $trialDays) . ' days')),
                'unlimited' => !empty($shop['unlimited']) ? 1 : 0,
                'created_at' => $ts,
            ]);
            $branchId = DB::insert('branches', [
                'shop_id' => $shopId, 'name' => $shop['branch_name'] ?? 'Main Branch', 'code' => 'MAIN',
                'address' => $shop['address'] ?? null, 'phone' => $shop['phone'] ?? null, 'status' => 'active', 'created_at' => $ts,
            ]);

            $ownerRole = DB::insert('roles', ['shop_id' => $shopId, 'name' => 'Owner', 'is_owner' => 1, 'created_at' => $ts]);
            foreach (Auth::allPermissionKeys() as $p) {
                DB::insert('role_permissions', ['role_id' => $ownerRole, 'permission' => $p]);
            }
            $roleDefs = [
                'Manager' => array_values(array_diff(Auth::allPermissionKeys(), ['shop.manage', 'roles.manage', 'sms.manage', 'branches.delete'])),
                'Cashier' => ['orders.view', 'orders.add', 'orders.payment', 'orders.status', 'customers.view', 'customers.add', 'inventory.view', 'reports.view'],
                'Tailor / Cutter' => ['orders.view', 'orders.status'],
            ];
            foreach ($roleDefs as $name => $perms) {
                $rid = DB::insert('roles', ['shop_id' => $shopId, 'name' => $name, 'created_at' => $ts]);
                foreach ($perms as $p) {
                    DB::insert('role_permissions', ['role_id' => $rid, 'permission' => $p]);
                }
            }

            $desigIds = [];
            foreach ([['Manager', 'none'], ['Cashier', 'none'], ['Tailor', 'tailor'], ['Cutter', 'cutter']] as [$n, $w]) {
                $desigIds[$n] = DB::insert('designations', ['shop_id' => $shopId, 'name' => $n, 'work_type' => $w, 'created_at' => $ts]);
            }

            DB::insert('shop_users', [
                'shop_id' => $shopId, 'user_id' => $userId, 'role_id' => $ownerRole, 'designation_id' => $desigIds['Manager'],
                'is_owner' => 1, 'can_login' => 1, 'all_branches' => 1, 'status' => 'active', 'created_at' => $ts,
            ]);

            $statuses = [
                ['Pending', '#f59e0b', 1, 0, 'pending'], ['Cutting', '#8b5cf6', 0, 0, 'in_progress'],
                ['Stitching', '#3b82f6', 0, 0, 'in_progress'], ['Ready', '#10b981', 0, 0, 'ready'],
                ['Delivered', '#0f2550', 0, 1, 'delivered'],
            ];
            foreach ($statuses as $i => [$n, $c, $p, $f, $g]) {
                DB::insert('statuses', [
                    'shop_id' => $shopId, 'name' => $n, 'color' => $c, 'sort_order' => ($i + 1) * 10,
                    'is_pending' => $p, 'is_final' => $f, 'report_group' => $g, 'created_at' => $ts,
                ]);
            }
            foreach (['Rent', 'Electricity', 'Water', 'Salaries', 'Transport', 'Stationery', 'Other'] as $c) {
                DB::insert('expense_categories', ['shop_id' => $shopId, 'name' => $c, 'created_at' => $ts]);
            }
            DB::insert('shop_sms_settings', [
                'shop_id' => $shopId, 'enabled' => 0, 'provider' => 'dialog_esms', 'api_url' => 'https://e-sms.dialog.lk/api/v1',
                'template' => 'Dear {customer}, your order {invoice} at {shop} is confirmed. Total {total}, Paid {paid}, Balance {balance}. Delivery: {delivery_date}.',
                'updated_at' => $ts,
            ]);

            if ($demo) {
                self::seedDemo($shopId, $branchId, $ts, $desigIds);
            }
            Audit::log('shop.created', 'shop', $shopId, ['name' => $shop['name']], $shopId);
            return $shopId;
        });
    }

    private static function seedDemo(int $shopId, int $branchId, string $ts, array $desigIds): void
    {
        $items = [
            ['Shirt (Long Sleeve)', 'SH-L', 2500, 800, 200, "Neck\nChest\nWaist\nShoulder\nSleeve\nLength\nCuff"],
            ['Shirt (Short Sleeve)', 'SH-S', 2200, 700, 200, "Neck\nChest\nWaist\nShoulder\nSleeve\nLength"],
            ['Trouser', 'TR', 2800, 900, 250, "Waist\nHip\nThigh\nKnee\nBottom\nLength\nCrotch"],
            ['Suit (2 Piece)', 'SUIT2', 18500, 5500, 1500, "Chest\nWaist\nHip\nShoulder\nSleeve\nCoat Length\nTrouser Waist\nTrouser Length"],
            ['National Dress', 'ND', 6500, 2000, 500, "Neck\nChest\nWaist\nShoulder\nSleeve\nLength"],
        ];
        foreach ($items as [$n, $c, $p, $tr, $cr, $m]) {
            DB::insert('tailoring_items', ['shop_id' => $shopId, 'name' => $n, 'code' => $c, 'price' => $p, 'tailor_rate' => $tr, 'cutter_rate' => $cr, 'measurements' => $m, 'created_at' => $ts]);
        }
        $mats = [['Cotton Fabric', 'FAB-COT', 'm', 650, 950], ['Linen Fabric', 'FAB-LIN', 'm', 1200, 1650], ['Suit Fabric (Wool Blend)', 'FAB-WB', 'm', 2800, 3900], ['Buttons (Pack)', 'BTN', 'pack', 120, 250], ['Interlining', 'INT', 'm', 300, 450]];
        foreach ($mats as [$n, $c, $u, $cp, $sp]) {
            $id = DB::insert('materials', ['shop_id' => $shopId, 'name' => $n, 'code' => $c, 'unit' => $u, 'cost_price' => $cp, 'selling_price' => $sp, 'reorder_level' => 5, 'created_at' => $ts]);
            InventoryService::move($shopId, $branchId, 'material', $id, 50, 'receipt', 'opening', null, $cp, 'Opening stock');
        }
        $rms = [['Formal Shirt White', 'RM-FSW', 'M', 1800, 2950], ['Formal Shirt White', 'RM-FSW-L', 'L', 1800, 2950], ['Necktie', 'RM-TIE', 'Free', 450, 950], ['Belt (Leather)', 'RM-BLT', 'Free', 900, 1750]];
        foreach ($rms as [$n, $c, $s, $cp, $sp]) {
            $id = DB::insert('readymade_items', ['shop_id' => $shopId, 'name' => $n, 'code' => $c, 'size' => $s, 'cost_price' => $cp, 'selling_price' => $sp, 'reorder_level' => 3, 'created_at' => $ts]);
            InventoryService::move($shopId, $branchId, 'readymade', $id, 20, 'receipt', 'opening', null, $cp, 'Opening stock');
        }
        $ros = [['Wedding Suit Black', 'RO-WS-B', '40', 7500, 10000], ['Wedding Suit Navy', 'RO-WS-N', '42', 7500, 10000], ['Groom Kandyan Set', 'RO-KND', 'Free', 15000, 25000], ['Tuxedo', 'RO-TUX', '40', 8500, 12000]];
        foreach ($ros as [$n, $c, $s, $rp, $d]) {
            DB::insert('rentout_items', ['shop_id' => $shopId, 'branch_id' => $branchId, 'name' => $n, 'code' => $c, 'size' => $s, 'rent_price' => $rp, 'deposit' => $d, 'item_condition' => 'Good', 'created_at' => $ts]);
        }
        $staff = [['Nimal Perera', 'Tailor'], ['Sunil Fernando', 'Cutter'], ['Kamal Silva', 'Tailor']];
        foreach ($staff as $i => [$n, $d]) {
            $uid = DB::insert('users', [
                'name' => $n, 'email' => 'staff' . $shopId . '_' . ($i + 1) . '@example.invalid',
                'password_hash' => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT), 'status' => 'active', 'created_at' => $ts,
            ]);
            $suId = DB::insert('shop_users', ['shop_id' => $shopId, 'user_id' => $uid, 'designation_id' => $desigIds[$d], 'can_login' => 0, 'status' => 'active', 'created_at' => $ts]);
            DB::insert('shop_user_branches', ['shop_user_id' => $suId, 'branch_id' => $branchId]);
        }
        $custs = [['Ruwan Jayasinghe', '0771234567', '199012345678'], ['Dilani Wickramasinghe', '0719876543', '875432109V'], ['Ashan Gunawardena', '0765554443', null]];
        foreach ($custs as [$n, $m, $nic]) {
            DB::insert('customers', ['shop_id' => $shopId, 'name' => $n, 'mobile' => $m, 'nic' => $nic, 'birthday' => $nic ? Nic::birthday($nic) : null, 'created_at' => $ts]);
        }
    }
}
