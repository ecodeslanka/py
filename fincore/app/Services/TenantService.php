<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Permissions;
use App\Core\Settings;

final class TenantService
{
    /**
     * Provision a new organisation: tenant, head-office branch, default roles,
     * company admin user, chart of accounts and SMS templates.
     */
    public static function create(array $d): int
    {
        foreach (['name', 'code', 'admin_username', 'admin_password', 'admin_name'] as $k) {
            if (trim((string)($d[$k] ?? '')) === '') {
                throw new \RuntimeException("Field '$k' is required.");
            }
        }
        if (!preg_match('/^[A-Za-z0-9_.@-]{4,60}$/', $d['admin_username'])) {
            throw new \RuntimeException('Username must be 4-60 characters (letters, numbers, . _ - @).');
        }
        if (DB::value('SELECT id FROM users WHERE username = ?', [$d['admin_username']])) {
            throw new \RuntimeException('That username is already taken on FINCORE. Usernames are unique across all companies.');
        }
        if (DB::value('SELECT id FROM tenants WHERE code = ?', [strtoupper($d['code'])])) {
            throw new \RuntimeException('Company code already exists.');
        }
        self::assertPassword($d['admin_password']);

        return DB::transaction(function () use ($d) {
            $plan = !empty($d['plan_id']) ? DB::row('SELECT * FROM subscription_plans WHERE id = ?', [$d['plan_id']]) : DB::row("SELECT * FROM subscription_plans WHERE status='active' ORDER BY id LIMIT 1");
            $status = $d['status'] ?? 'trial';
            $start = today();
            $end = $status === 'trial'
                ? date('Y-m-d', strtotime('+' . (int)($plan['trial_days'] ?? 14) . ' days'))
                : date('Y-m-d', strtotime('+' . (int)($plan['cycle_months'] ?? 1) . ' months'));
            $tid = DB::insert('tenants', [
                'code' => strtoupper($d['code']), 'name' => $d['name'], 'legal_name' => $d['legal_name'] ?? null,
                'registration_no' => $d['registration_no'] ?? null, 'address' => $d['address'] ?? null,
                'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null, 'status' => $status,
                'plan_id' => $plan['id'] ?? null, 'subscription_start' => $start, 'subscription_end' => $end,
                'default_language' => $d['language'] ?? 'en', 'verified' => (int)($d['verified'] ?? 0),
                'auto_billing' => (int)($d['auto_billing'] ?? 0), 'billed_branches' => 1,
                // monthly invoices start one cycle after setup (the setup invoice covers the first cycle)
                'next_invoice_date' => date('Y-m-d', strtotime('+' . max(1, (int)($plan['cycle_months'] ?? 1)) . ' months')),
            ]);
            $branchId = DB::insert('branches', ['tenant_id' => $tid, 'code' => 'HO', 'name' => 'Head Office', 'address' => $d['address'] ?? null, 'phone' => $d['phone'] ?? null]);
            $roles = Permissions::seedRoles($tid);
            $uid = DB::insert('users', [
                'tenant_id' => $tid, 'role_id' => $roles['company_admin'], 'username' => $d['admin_username'],
                'password_hash' => password_hash($d['admin_password'], PASSWORD_DEFAULT), 'full_name' => $d['admin_name'],
                'email' => $d['admin_email'] ?? $d['email'] ?? null, 'language' => $d['language'] ?? 'en',
                'must_change_password' => (int)($d['must_change_password'] ?? 1),
            ]);
            DB::insert('user_branches', ['user_id' => $uid, 'branch_id' => $branchId]);
            AccountingService::seedChart($tid);
            SmsService::seedTemplates($tid);
            Settings::set($tid, 'company_created', date('c'));
            Audit::log('tenant_created', 'tenant', $tid, null, ['name' => $d['name'], 'code' => $d['code'], 'admin' => $d['admin_username']], $tid);
            return $tid;
        });
    }

    /** A temporary password that meets the rules, easy to read out (no 0/O, 1/l). */
    public static function tempPassword(): string
    {
        $a = 'abcdefghjkmnpqrstuvwxyz';
        $p = strtoupper($a[random_int(0, 22)]) . $a[random_int(0, 22)] . $a[random_int(0, 22)] . $a[random_int(0, 22)] . '@' . random_int(2, 9) . random_int(2, 9) . random_int(2, 9) . random_int(2, 9);
        return $p;
    }

    public static function assertPassword(string $p): void
    {
        if (strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            throw new \RuntimeException('Password must be at least 8 characters and include letters and numbers.');
        }
    }

    /** Daily subscription state maintenance. */
    public static function refreshStatuses(): int
    {
        $n = 0;
        $n += DB::query("UPDATE tenants SET status = 'expired' WHERE status = 'trial' AND subscription_end < CURDATE()")->rowCount();
        $n += DB::query("UPDATE tenants SET status = 'payment_pending' WHERE status = 'active' AND subscription_end < CURDATE()")->rowCount();
        $n += DB::query("UPDATE tenants SET status = 'suspended' WHERE status = 'payment_pending' AND DATE_ADD(subscription_end, INTERVAL grace_days DAY) < CURDATE()")->rowCount();
        return $n;
    }
}
