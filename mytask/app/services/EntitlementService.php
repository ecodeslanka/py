<?php
/** Enforces package features and quotas server-side (spec 11, 28). */
class EntitlementService
{
    public const LIMITS = [
        'max_branches' => 'Branches', 'max_staff' => 'Staff members', 'max_services' => 'Services / packages',
        'max_bookings_month' => 'Bookings per month', 'max_customers' => 'Customers', 'storage_mb' => 'Storage (MB)',
        'gallery_images' => 'Gallery images', 'email_quota' => 'Emails / month', 'sms_quota' => 'SMS / month',
        'whatsapp_quota' => 'WhatsApp / month', 'max_users' => 'Team logins', 'enquiries_month' => 'Contact enquiries / month',
    ];
    public const FEATURES = [
        'public_profile' => 'Public business profile', 'contact_page' => 'Contact page', 'reviews' => 'Reviews & moderation',
        'custom_branding' => 'Custom colours & logo', 'remove_branding' => 'Remove MyTask branding', 'custom_domain' => 'Custom domain',
        'advanced_seo' => 'Advanced SEO controls', 'analytics' => 'Page analytics', 'api_access' => 'API access', 'exports' => 'Data exports',
        'whatsapp' => 'WhatsApp notifications', 'sms' => 'SMS notifications',
    ];

    private static array $cache = [];

    public static function subscription(array $tenant): ?array
    {
        $id = (int) $tenant['id'];
        if (!array_key_exists($id, self::$cache)) {
            self::$cache[$id] = row('SELECT s.*, p.name plan_name, p.code plan_code, p.limits, p.features, p.expiry_mode, p.grace_days
                FROM subscriptions s JOIN plans p ON p.id=s.plan_id WHERE s.tenant_id=? ORDER BY s.id DESC LIMIT 1', [$id]);
        }
        return self::$cache[$id];
    }
    public static function flush(): void { self::$cache = []; }

    public static function limits(array $tenant): array
    {
        $s = self::subscription($tenant);
        if (!$s) return [];
        return array_merge(jdec($s['limits']), jdec($s['custom_limits']));
    }
    public static function features(array $tenant): array { $s = self::subscription($tenant); return $s ? jdec($s['features']) : []; }

    /** null = unlimited */
    public static function limit(array $tenant, string $key): ?int
    {
        $l = self::limits($tenant);
        return (isset($l[$key]) && $l[$key] !== '' && $l[$key] !== null) ? (int) $l[$key] : null;
    }

    public static function feature(string $name, ?array $tenant = null): bool
    {
        $tenant = $tenant ?? current_tenant();
        $f = self::features($tenant);
        return !empty($f[$name]);
    }

    public static function moduleAllowed(array $tenant, string $module): bool
    {
        $f = self::features($tenant);
        if (empty($f['modules'])) return true;
        return in_array($module, $f['modules'], true);
    }

    public static function usage(array $tenant, string $key): int
    {
        $t = (int) $tenant['id'];
        $monthStart = gmdate('Y-m-01 00:00:00');
        return (int) match ($key) {
            'max_branches' => val('SELECT COUNT(*) FROM branches WHERE tenant_id=? AND deleted_at IS NULL', [$t]),
            'max_staff' => val('SELECT COUNT(*) FROM staff WHERE tenant_id=? AND deleted_at IS NULL', [$t]),
            'max_services' => val('SELECT COUNT(*) FROM services WHERE tenant_id=? AND deleted_at IS NULL', [$t]),
            'max_bookings_month' => val('SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND created_at>=? AND deleted_at IS NULL', [$t, $monthStart]),
            'max_customers' => val('SELECT COUNT(*) FROM customers WHERE tenant_id=? AND deleted_at IS NULL', [$t]),
            'storage_mb' => ceil((int) val('SELECT COALESCE(SUM(size_bytes),0) FROM media_files WHERE tenant_id=?', [$t]) / 1048576),
            'gallery_images' => val('SELECT COUNT(*) FROM profile_media WHERE tenant_id=?', [$t]),
            'email_quota' => val('SELECT COUNT(*) FROM notification_logs WHERE tenant_id=? AND channel="email" AND status IN ("sent","delivered") AND created_at>=?', [$t, $monthStart]),
            'sms_quota' => val('SELECT COUNT(*) FROM notification_logs WHERE tenant_id=? AND channel="sms" AND status IN ("sent","delivered") AND created_at>=?', [$t, $monthStart]),
            'whatsapp_quota' => val('SELECT COUNT(*) FROM notification_logs WHERE tenant_id=? AND channel="whatsapp" AND status IN ("sent","delivered") AND created_at>=?', [$t, $monthStart]),
            'max_users' => val('SELECT COUNT(*) FROM tenant_users WHERE tenant_id=? AND status="active"', [$t]),
            'enquiries_month' => val('SELECT COUNT(*) FROM enquiries WHERE tenant_id=? AND source="contact_page" AND created_at>=?', [$t, $monthStart]),
            default => 0,
        };
    }

    /** True if one more unit (or $adding) is allowed. */
    public static function allows(array $tenant, string $key, int $adding = 1): bool
    {
        $limit = self::limit($tenant, $key);
        if ($limit === null) return true;
        return self::usage($tenant, $key) + $adding <= $limit;
    }

    /** Redirect back with a friendly message when a limit is reached. */
    public static function enforce(string $key, int $adding = 1): void
    {
        $t = current_tenant();
        if (!self::allows($t, $key, $adding)) {
            flash('error', 'Your plan limit for ' . strtolower(self::LIMITS[$key] ?? $key) . ' (' . self::limit($t, $key) . ') has been reached. Upgrade your plan to add more.');
            back();
        }
    }

    public static function requireFeature(string $feature): void
    {
        if (!self::feature($feature)) {
            flash('error', (self::FEATURES[$feature] ?? $feature) . ' is not included in your current plan.');
            redirect('/app/billing');
        }
    }
}
