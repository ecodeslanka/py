<?php
declare(strict_types=1);

/**
 * Resolves the active shop / branch from the authenticated session.
 * Never trust shop_id or branch_id submitted by the browser: everything is
 * re-checked here against the signed-in user's membership.
 */
final class Tenant
{
    private static ?array $shop = null;
    private static $membership = false;
    private static ?array $branchIds = null;

    public static function setShop(?int $shopId): void
    {
        $_SESSION['shop_id'] = $shopId;
        unset($_SESSION['branch_id']);
        self::reset();
    }

    public static function reset(): void
    {
        self::$shop = null;
        self::$membership = false;
        self::$branchIds = null;
        Auth::resetCache();
    }

    public static function shopId(): ?int
    {
        $id = $_SESSION['shop_id'] ?? null;
        if (!$id || !Auth::user()) {
            return null;
        }
        if (!Auth::isSuperadmin() && !self::membership()) {
            return null;
        }
        return (int)$id;
    }

    public static function shop(): ?array
    {
        if (self::$shop === null) {
            $id = $_SESSION['shop_id'] ?? null;
            if (!$id) {
                return null;
            }
            self::$shop = DB::one('SELECT * FROM shops WHERE id = ?', [$id]);
        }
        return self::$shop;
    }

    public static function pref(string $key, $default = null)
    {
        $prefs = json_decode((string)(self::shop()['prefs'] ?? ''), true) ?: [];
        return $prefs[$key] ?? $default;
    }

    public static function membership(): ?array
    {
        if (self::$membership === false) {
            $uid = $_SESSION['user_id'] ?? null;
            $sid = $_SESSION['shop_id'] ?? null;
            self::$membership = ($uid && $sid) ? DB::one(
                'SELECT su.*, r.name AS role_name, d.name AS designation_name FROM shop_users su
                 LEFT JOIN roles r ON r.id = su.role_id LEFT JOIN designations d ON d.id = su.designation_id
                 WHERE su.user_id = ? AND su.shop_id = ? AND su.status = "active" AND su.can_login = 1',
                [$uid, $sid]
            ) : null;
        }
        return self::$membership;
    }

    public static function shopUserId(): ?int
    {
        $m = self::membership();
        return $m ? (int)$m['id'] : null;
    }

    /** Subscription state: active | trial | expired | disabled */
    public static function subscriptionState(?array $shop = null): string
    {
        $shop = $shop ?? self::shop();
        if (!$shop) {
            return 'disabled';
        }
        if ($shop['status'] !== 'active') {
            return 'disabled';
        }
        if ($shop['unlimited']) {
            return 'active';
        }
        $today = today();
        if ($shop['active_until'] && $shop['active_until'] >= $today) {
            return 'active';
        }
        if ($shop['trial_ends_at'] && $shop['trial_ends_at'] >= $today) {
            return 'trial';
        }
        return 'expired';
    }

    /** Branch ids this user may access in the current shop. */
    public static function branchIds(): array
    {
        if (self::$branchIds !== null) {
            return self::$branchIds;
        }
        $shopId = self::shopId();
        if (!$shopId) {
            return self::$branchIds = [];
        }
        $m = self::membership();
        if (Auth::isSuperadmin() || ($m && ($m['is_owner'] || $m['all_branches']))) {
            $rows = DB::all('SELECT id FROM branches WHERE shop_id = ? AND status = "active" ORDER BY id', [$shopId]);
        } else {
            $rows = DB::all(
                'SELECT b.id FROM shop_user_branches sb JOIN branches b ON b.id = sb.branch_id
                 WHERE sb.shop_user_id = ? AND b.shop_id = ? AND b.status = "active" ORDER BY b.id',
                [$m['id'] ?? 0, $shopId]
            );
        }
        return self::$branchIds = array_map('intval', array_column($rows, 'id'));
    }

    public static function branches(): array
    {
        $ids = self::branchIds();
        if (!$ids) {
            return [];
        }
        return DB::all('SELECT * FROM branches WHERE id IN ' . DB::in($ids) . ' ORDER BY name', $ids);
    }

    public static function branchId(): ?int
    {
        $ids = self::branchIds();
        $current = (int)($_SESSION['branch_id'] ?? 0);
        if ($current && in_array($current, $ids, true)) {
            return $current;
        }
        return $ids[0] ?? null;
    }

    public static function setBranch(int $branchId): bool
    {
        if (in_array($branchId, self::branchIds(), true)) {
            $_SESSION['branch_id'] = $branchId;
            return true;
        }
        return false;
    }

    public static function branchAllowed($branchId): bool
    {
        return in_array((int)$branchId, self::branchIds(), true);
    }

    /** Resolve a branch filter from the request, limited to allowed branches. Returns list of branch ids. */
    public static function branchFilter(): array
    {
        $b = input_int('branch_id');
        if ($b && self::branchAllowed($b)) {
            return [$b];
        }
        return self::branchIds();
    }

    /** Fetch a shop-owned record or stop with 404. */
    public static function owned(string $table, $id, bool $checkBranch = false): array
    {
        $row = DB::one('SELECT * FROM `' . $table . '` WHERE id = ? AND shop_id = ?', [(int)$id, (int)self::shopId()]);
        if (!$row || ($checkBranch && isset($row['branch_id']) && !self::branchAllowed($row['branch_id']))) {
            View::abort(404, 'The requested record was not found in this shop.');
        }
        return $row;
    }

    /** Validate an optional shop-owned foreign key; returns int id or null. Throws when it does not belong to the shop. */
    public static function ref(string $table, $id): ?int
    {
        $id = (int)$id;
        if (!$id) {
            return null;
        }
        $ok = DB::value('SELECT id FROM `' . $table . '` WHERE id = ? AND shop_id = ?', [$id, (int)self::shopId()]);
        if (!$ok) {
            throw new DomainException('Invalid reference supplied.');
        }
        return $id;
    }
}
