<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static ?array $perms = null;
    public const IDLE_TIMEOUT = 1800; // 30 minutes
    public const MAX_TRIES = 5;
    public const LOCK_MINUTES = 15;

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (empty($_SESSION['uid'])) {
            return null;
        }
        $u = DB::row('SELECT u.*, r.name role_name, r.is_system, b.name branch_name
            FROM users u LEFT JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id
            WHERE u.id=? AND u.deleted_at IS NULL AND u.is_active=1', [$_SESSION['uid']]);
        if (!$u) {
            self::logout();
            return null;
        }
        return self::$user = $u;
    }

    public static function isSuperAdmin(): bool
    {
        $u = self::user();
        return $u && (int)$u['is_system'] === 1;
    }

    /** Permission check. Reads the role's permissions fresh on every request, so changes apply on next page load. */
    public static function can(string $perm): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isSuperAdmin()) {
            return true;
        }
        if (self::$perms === null) {
            self::$perms = array_flip(DB::col('SELECT permission FROM role_permissions WHERE role_id=?', [self::user()['role_id'] ?? 0]));
        }
        return isset(self::$perms[$perm]);
    }

    public static function canAny(array $perms): bool
    {
        foreach ($perms as $p) {
            if (self::can($p)) {
                return true;
            }
        }
        return false;
    }

    public static function authorize(string $perm): void
    {
        if (!self::can($perm)) {
            abort(403);
        }
    }

    /** @return string|null error message, null on success */
    public static function attempt(string $username, string $password): ?string
    {
        $u = DB::row('SELECT u.*, r.is_system FROM users u LEFT JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.deleted_at IS NULL', [$username]);
        $generic = 'Wrong username or password.';
        if (!$u) {
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // timing
            return $generic;
        }
        if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
            $mins = (int)ceil((strtotime($u['locked_until']) - time()) / 60);
            return "Too many wrong tries. This account is locked for $mins more minute(s).";
        }
        if (!password_verify($password, $u['password'])) {
            $tries = (int)$u['failed_attempts'] + 1;
            if ($tries >= self::MAX_TRIES) {
                DB::run('UPDATE users SET failed_attempts=0, locked_until=DATE_ADD(NOW(), INTERVAL ' . self::LOCK_MINUTES . ' MINUTE) WHERE id=?', [$u['id']]);
                audit('Account locked after ' . self::MAX_TRIES . ' wrong tries', 'users', $u['id'], [], 'auth');
                return 'Too many wrong tries. This account is locked for ' . self::LOCK_MINUTES . ' minutes.';
            }
            DB::run('UPDATE users SET failed_attempts=? WHERE id=?', [$tries, $u['id']]);
            return $generic . ' ' . (self::MAX_TRIES - $tries) . ' tries left.';
        }
        if (!(int)$u['is_active']) {
            return 'This account is inactive. Contact your administrator.';
        }
        if (password_needs_rehash($u['password'], PASSWORD_BCRYPT)) {
            DB::run('UPDATE users SET password=? WHERE id=?', [password_hash($password, PASSWORD_BCRYPT), $u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['last_seen'] = time();
        $_SESSION['prev_login'] = ['at' => $u['last_login_at'], 'ip' => $u['last_login_ip']];
        DB::run('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login_at=NOW(), last_login_ip=? WHERE id=?', [client_ip(), $u['id']]);
        self::$user = null;
        audit('Logged in', 'users', $u['id'], [], 'auth');
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
        self::$perms = null;
    }

    /** Idle timeout; returns false when the session expired. */
    public static function touch(): bool
    {
        if (!empty($_SESSION['uid'])) {
            if (time() - (int)($_SESSION['last_seen'] ?? 0) > self::IDLE_TIMEOUT) {
                self::logout();
                return false;
            }
            $_SESSION['last_seen'] = time();
        }
        return true;
    }

    public static function validPassword(string $p): ?string
    {
        if (strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            return 'Password must be at least 8 characters with at least one letter and one number.';
        }
        return null;
    }
}
