<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Authentication, tenant resolution and authorisation.
 * The tenant is ALWAYS derived from the authenticated server-side user record,
 * never from request input.
 */
final class Auth
{
    private static ?array $user = null;

    /** Set while the installer or the demo-data builder seeds data: branch limits of any logged-in user do not apply. */
    public static bool $systemContext = false;
    private static bool $loaded = false;
    /** Set by the FINCORE Field app API: the user signed in with a device token for this request (no session). */
    private static ?int $actAs = null;

    public static function actAs(int $userId): void
    {
        self::$actAs = $userId;
        self::$loaded = false;
        self::$user = null;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = config('force_https') || (($_SERVER['HTTPS'] ?? '') === 'on');
        session_name(config('session_name'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        $now = time();
        if (isset($_SESSION['uid'], $_SESSION['last_seen']) && $now - $_SESSION['last_seen'] > config('session_lifetime')) {
            self::logout();
            session_start();
            flash('warning', 'Your session expired. Please sign in again.');
        }
        $_SESSION['last_seen'] = $now;
    }

    /**
     * Validate credentials. Returns ['ok'=>bool, 'error'=>string, 'needs_totp'=>bool, 'user_id'=>int].
     */
    public static function attempt(string $username, string $password): array
    {
        $ip = client_ip();
        $max = (int)config('login_max_attempts');
        $lockMin = (int)config('login_lock_minutes');

        // IP based throttling (protects against username enumeration sprays)
        $ipFails = (int)DB::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$ip]);
        if ($ipFails >= $max * 4) {
            return ['ok' => false, 'error' => 'Too many failed attempts from your network. Try again later.'];
        }

        $u = DB::row('SELECT * FROM users WHERE username = ?', [$username]);
        $fail = function (string $msg) use ($username, $ip, $u, $max, $lockMin): array {
            DB::insert('login_attempts', ['username' => substr($username, 0, 60), 'ip' => $ip, 'success' => 0]);
            if ($u) {
                $attempts = (int)$u['failed_attempts'] + 1;
                $lock = $attempts >= $max ? date('Y-m-d H:i:s', time() + $lockMin * 60) : null;
                DB::update('users', ['failed_attempts' => $lock ? 0 : $attempts, 'locked_until' => $lock], ['id' => $u['id']]);
                Audit::log('login_failed', 'user', $u['id'], null, ['ip' => $ip], $u['tenant_id'] ? (int)$u['tenant_id'] : null);
            }
            return ['ok' => false, 'error' => $msg];
        };

        if (!$u) {
            password_verify($password, '$2y$10$r8NGwvnu29YkYbyZ8453AOyrJffVbd6WnVIiGNzAfU1FEFVymy2FW'); // constant-ish timing
            return $fail('Invalid username or password.');
        }
        if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
            return ['ok' => false, 'error' => 'Account temporarily locked after repeated failed attempts. Try again in a few minutes.'];
        }
        if (!password_verify($password, $u['password_hash'])) {
            return $fail('Invalid username or password.');
        }
        if ($u['status'] !== 'active') {
            return $fail('This user account is not active.');
        }
        if (!$u['is_super']) {
            $tenant = DB::row('SELECT * FROM tenants WHERE id = ?', [$u['tenant_id']]);
            if (!$tenant || $tenant['status'] === 'closed') {
                return $fail('This organisation account is closed.');
            }
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $u['id']]);
        }
        return ['ok' => true, 'user_id' => (int)$u['id'], 'needs_totp' => (bool)$u['totp_enabled']];
    }

    public static function completeLogin(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION = ['uid' => $userId, 'last_seen' => time(), '_csrf' => bin2hex(random_bytes(32))];
        $u = DB::row('SELECT tenant_id FROM users WHERE id = ?', [$userId]);
        DB::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => date('Y-m-d H:i:s')], ['id' => $userId]);
        DB::insert('login_attempts', ['username' => (string)DB::value('SELECT username FROM users WHERE id=?', [$userId]), 'ip' => client_ip(), 'success' => 1]);
        self::$loaded = false;
        Audit::log('login', 'user', $userId, null, ['ip' => client_ip()], $u['tenant_id'] ? (int)$u['tenant_id'] : null);
    }

    public static function logout(): void
    {
        if (self::id()) {
            Audit::log('logout', 'user', self::id());
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = false;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $uid = self::$actAs ?? ($_SESSION['uid'] ?? null);
        if (!$uid) {
            return self::$user = null;
        }
        $u = DB::row('SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.all_branches, r.approval_limit FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$uid]);
        if (!$u || $u['status'] !== 'active') {
            if (self::$actAs === null) {
                $_SESSION = [];
            }
            return self::$user = null;
        }

        $u['support_mode'] = false;
        if ($u['is_super']) {
            // Controlled support access: a super admin may temporarily view an approved tenant.
            $sid = self::$actAs === null ? ($_SESSION['support_access_id'] ?? null) : null;
            if ($sid) {
                $sa = DB::row("SELECT * FROM support_access WHERE id = ? AND super_user_id = ? AND status = 'approved' AND expires_at > NOW()", [$sid, $uid]);
                if ($sa) {
                    $u['tenant_id'] = $sa['tenant_id'];
                    $u['support_mode'] = true;
                    $u['all_branches'] = 1;
                } else {
                    unset($_SESSION['support_access_id']);
                }
            }
            $u['perms'] = [];
        } else {
            $perms = DB::all('SELECT p.pkey FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$u['role_id']]);
            $set = array_fill_keys(array_column($perms, 'pkey'), true);
            foreach (DB::all('SELECT p.pkey, up.allow FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = ?', [$u['id']]) as $o) {
                if ($o['allow']) {
                    $set[$o['pkey']] = true;
                } else {
                    unset($set[$o['pkey']]);
                }
            }
            $u['perms'] = $set;
        }

        if ($u['tenant_id']) {
            $u['tenant'] = DB::row('SELECT t.*, p.name AS plan_name, p.max_users, p.max_branches, p.max_storage_mb FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id WHERE t.id = ?', [$u['tenant_id']]);
            if ($u['all_branches']) {
                $u['branch_ids'] = null; // all branches
                $u['primary_branch_id'] = DB::value('SELECT id FROM branches WHERE tenant_id = ? ORDER BY id LIMIT 1', [$u['tenant_id']]);
            } else {
                $ids = array_map('intval', array_column(DB::all('SELECT ub.branch_id FROM user_branches ub JOIN branches b ON b.id = ub.branch_id WHERE ub.user_id = ? AND b.tenant_id = ?', [$u['id'], $u['tenant_id']]), 'branch_id'));
                $u['branch_ids'] = $ids;
                $u['primary_branch_id'] = $ids[0] ?? null;
            }
        } else {
            $u['tenant'] = null;
            $u['branch_ids'] = [];
            $u['primary_branch_id'] = null;
        }
        unset($u['password_hash'], $u['totp_secret']);
        return self::$user = $u;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function isSuper(): bool
    {
        $u = self::user();
        return $u !== null && (bool)$u['is_super'] && !$u['support_mode'];
    }

    public static function inSupportMode(): bool
    {
        return (bool)(self::user()['support_mode'] ?? false);
    }

    /** Authenticated tenant id. Throws if there is no tenant context. */
    public static function tenantId(): int
    {
        $t = self::user()['tenant_id'] ?? null;
        if (!$t) {
            throw new \RuntimeException('No tenant context.');
        }
        return (int)$t;
    }

    public static function tenantIdOrNull(): ?int
    {
        $t = self::user()['tenant_id'] ?? null;
        return $t ? (int)$t : null;
    }

    /**
     * Tenant access level based on subscription state:
     * full | readonly | blocked
     */
    public static function tenantAccess(): string
    {
        $t = self::user()['tenant'] ?? null;
        if (!$t) {
            return 'full';
        }
        switch ($t['status']) {
            case 'active':
                return 'full';
            case 'trial':
                return ($t['subscription_end'] && $t['subscription_end'] < today()) ? 'readonly' : 'full';
            case 'payment_pending':
                $end = $t['subscription_end'] ? strtotime($t['subscription_end'] . ' +' . (int)$t['grace_days'] . ' days') : time();
                return $end >= strtotime(today()) ? 'full' : 'readonly';
            case 'expired':
                return 'readonly';
            default:
                return 'blocked';
        }
    }

    public static function can(string $perm): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        $readOnlyPerm = str_ends_with($perm, '.view');
        if ($u['support_mode']) {
            return $readOnlyPerm; // support access is read-only
        }
        if ($u['is_super']) {
            return false; // platform admins do not get tenant financial permissions
        }
        $access = self::tenantAccess();
        if ($access === 'blocked') {
            return false;
        }
        if ($access === 'readonly' && !$readOnlyPerm && $perm !== 'settings.manage') {
            return false;
        }
        return isset($u['perms'][$perm]);
    }

    /** Branch ids the user may access, or null for all branches in the tenant. */
    public static function branchIds(): ?array
    {
        if (self::$systemContext || (self::user() === null && PHP_SAPI === 'cli')) {
            return null; // system context (installer, demo data builder, cron jobs)
        }
        $u = self::user();
        if ($u === null) {
            return [];
        }
        return array_key_exists('branch_ids', $u) ? $u['branch_ids'] : [];
    }

    /** SQL fragment + params restricting a branch column to the user's scope. */
    public static function branchScope(string $column): array
    {
        $ids = self::branchIds();
        if ($ids === null) {
            return ['1=1', []];
        }
        if (!$ids) {
            return ['1=0', []];
        }
        return [$column . ' IN ' . DB::in($ids), $ids];
    }

    public static function canAccessBranch($branchId): bool
    {
        $ids = self::branchIds();
        return $ids === null || in_array((int)$branchId, $ids, true);
    }

    public static function require(string $perm): void
    {
        if (!self::can($perm)) {
            http_response_code(403);
            View::render('errors/403', ['perm' => $perm]);
            exit;
        }
    }
}
