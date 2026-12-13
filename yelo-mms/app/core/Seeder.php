<?php
declare(strict_types=1);

/** Seeds roles, permissions, default settings and the Super Admin user. Safe to run again. */
final class Seeder
{
    public static function roles(): void
    {
        $roles = [
            ['Super Admin', 'Everything; cannot be deleted or locked', 1],
            ['Admin', 'All modules, users and roles', 0],
            ['Manager', 'All operations and reports, approve and reverse', 0],
            ['Stock Keeper', 'Stock, GRN, adjustment, loading, unloading', 0],
            ['Data Entry', 'Customers, samples, sales orders, order sheets', 0],
            ['Viewer', 'View and reports only', 0],
        ];
        foreach ($roles as [$name, $desc, $sys]) {
            $id = DB::val('SELECT id FROM roles WHERE name=?', [$name]);
            if (!$id) {
                $id = DB::insert('roles', ['name' => $name, 'description' => $desc, 'is_system' => $sys, 'created_at' => now(), 'updated_at' => now()]);
                foreach (Perm::defaults($name) as $p) {
                    DB::run('INSERT IGNORE INTO role_permissions (role_id, permission) VALUES (?,?)', [$id, $p]);
                }
            }
        }
    }

    public static function settings(string $company): void
    {
        foreach (SettingsController::KEYS as $k => $v) {
            DB::run('INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES (?,?,NOW())', [$k, $k === 'company_name' ? $company : $v]);
        }
        DB::run('INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES (?,?,NOW())', ['locked_months', '[]']);
    }

    public static function superAdmin(string $name, string $username, string $password, ?string $email): int
    {
        $roleId = (int)DB::val('SELECT id FROM roles WHERE is_system=1 LIMIT 1');
        return DB::insert('users', [
            'name' => $name, 'username' => strtolower($username), 'email' => $email, 'password' => password_hash($password, PASSWORD_BCRYPT),
            'role_id' => $roleId, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
