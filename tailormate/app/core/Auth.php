<?php
declare(strict_types=1);

final class Auth
{
    public const PERMISSIONS = [
        'Orders & invoices' => [
            'orders.view' => 'View invoices', 'orders.add' => 'Create invoices', 'orders.edit' => 'Edit invoices',
            'orders.delete' => 'Delete invoices', 'orders.cancel' => 'Cancel invoices', 'orders.status' => 'Change production status',
            'orders.payment' => 'Record invoice payments',
        ],
        'Customers' => [
            'customers.view' => 'View customers', 'customers.add' => 'Add customers', 'customers.edit' => 'Edit customers (full NIC)',
            'customers.delete' => 'Delete customers',
        ],
        'Branches & staff' => [
            'branches.view' => 'View branches', 'branches.add' => 'Add branches', 'branches.edit' => 'Edit branches', 'branches.delete' => 'Delete branches',
            'users.view' => 'View staff', 'users.add' => 'Add staff', 'users.edit' => 'Edit staff', 'users.delete' => 'Disable staff',
            'roles.manage' => 'Manage roles', 'designations.manage' => 'Manage designations',
        ],
        'Master data' => [
            'tailoring_items.manage' => 'Tailoring items', 'materials.manage' => 'Materials', 'readymade.manage' => 'Ready-made items',
            'rentout.manage' => 'Rentout items', 'statuses.manage' => 'Production statuses',
        ],
        'Inventory' => [
            'inventory.view' => 'View stock', 'inventory.adjust' => 'Receive / adjust stock',
        ],
        'Accounts & reports' => [
            'accounts.view' => 'View accounts', 'payments.add' => 'Pay staff settlements', 'payments.cancel' => 'Cancel payments / settlements',
            'expenses.manage' => 'Manage expenses', 'reports.view' => 'View reports',
        ],
        'Shop administration' => [
            'shop.manage' => 'Shop settings', 'sms.manage' => 'SMS settings & sending',
        ],
    ];

    private static ?array $user = null;
    private static ?array $perms = null;

    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::PERMISSIONS as $group) {
            $keys = array_merge($keys, array_keys($group));
        }
        return $keys;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = $_SESSION['user_id'] ?? null;
        if (!$id) {
            return null;
        }
        $user = DB::one('SELECT * FROM users WHERE id = ? AND status = "active"', [$id]);
        if (!$user) {
            self::logout();
            return null;
        }
        // Idle session expiry (2 hours by default)
        $idle = (int)config('session_idle_minutes', 120) * 60;
        if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > $idle) {
            self::logout();
            flash('warning', 'Your session expired. Please sign in again.');
            return null;
        }
        $_SESSION['last_seen'] = time();
        return self::$user = $user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function isSuperadmin(): bool
    {
        return (bool)(self::user()['is_superadmin'] ?? false);
    }

    public static function tooManyAttempts(string $email): bool
    {
        $since = date('Y-m-d H:i:s', time() - 900);
        $count = (int)DB::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [client_ip(), $since]);
        return $count >= 10;
    }

    public static function attempt(string $email, string $password): array
    {
        if (self::tooManyAttempts($email)) {
            return [false, 'Too many failed attempts. Please wait 15 minutes and try again.'];
        }
        $user = DB::one('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            DB::insert('login_attempts', ['ip' => client_ip(), 'email' => substr($email, 0, 190), 'created_at' => now()]);
            return [false, 'Invalid email or password.'];
        }
        if ($user['status'] !== 'active') {
            return [false, 'This account is disabled. Contact your shop administrator.'];
        }
        if (!$user['is_superadmin']) {
            $memberships = DB::all(
                'SELECT su.* FROM shop_users su JOIN shops s ON s.id = su.shop_id
                 WHERE su.user_id = ? AND su.status = "active" AND su.can_login = 1 ORDER BY su.is_owner DESC, su.id',
                [$user['id']]
            );
            if (!$memberships) {
                return [false, 'Your account is not linked to an active shop.'];
            }
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }
        DB::run('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
        self::login($user);
        return [true, ''];
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['last_seen'] = time();
        DB::update('users', ['last_login_at' => now()], 'id = ?', [$user['id']]);
        self::$user = null;
        self::$perms = null;
        if (!$user['is_superadmin']) {
            $m = DB::one(
                'SELECT su.shop_id FROM shop_users su WHERE su.user_id = ? AND su.status = "active" AND su.can_login = 1 ORDER BY su.is_owner DESC, su.id LIMIT 1',
                [$user['id']]
            );
            if ($m) {
                Tenant::setShop((int)$m['shop_id']);
            }
        }
        Audit::log('login', 'user', (int)$user['id']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
        self::$perms = null;
    }

    public static function permissions(): array
    {
        if (self::$perms !== null) {
            return self::$perms;
        }
        $m = Tenant::membership();
        if (self::isSuperadmin() || ($m && $m['is_owner'])) {
            return self::$perms = array_fill_keys(self::allPermissionKeys(), true);
        }
        if (!$m || !$m['role_id']) {
            return self::$perms = [];
        }
        $rows = DB::all('SELECT permission FROM role_permissions WHERE role_id = ?', [$m['role_id']]);
        return self::$perms = array_fill_keys(array_column($rows, 'permission'), true);
    }

    public static function can(string $permission): bool
    {
        if (!self::user() || !Tenant::shopId()) {
            return false;
        }
        return isset(self::permissions()[$permission]);
    }

    public static function resetCache(): void
    {
        self::$perms = null;
    }
}
