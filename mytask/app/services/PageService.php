<?php
/** Public pages helpers: profile/contact defaults, public tenant resolution, analytics events. */
class PageService
{
    public const SECTIONS = ['hero' => 'Header / hero', 'about' => 'About us', 'services' => 'Services / packages', 'gallery' => 'Gallery / portfolio',
        'team' => 'Team', 'hours' => 'Opening hours', 'reviews' => 'Customer reviews', 'contact' => 'Contact details', 'policies' => 'Policies'];
    public const SOCIAL = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'x' => 'X / Twitter', 'website' => 'Website'];

    public static function defaultContactFields(string $industry): array
    {
        $f = [
            ['key' => 'name', 'label' => 'Your name', 'type' => 'text', 'required' => true, 'visible' => true, 'options' => []],
            ['key' => 'phone', 'label' => 'Phone / WhatsApp', 'type' => 'phone', 'required' => true, 'visible' => true, 'options' => []],
            ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false, 'visible' => true, 'options' => []],
            ['key' => 'subject', 'label' => 'Subject', 'type' => 'text', 'required' => false, 'visible' => true, 'options' => []],
            ['key' => 'enquiry_type', 'label' => 'Enquiry type', 'type' => 'select', 'required' => false, 'visible' => true, 'options' => ['General question', 'Booking', 'Pricing', 'Other']],
        ];
        if ($industry === 'photography') {
            $f[] = ['key' => 'event_type', 'label' => 'Event type', 'type' => 'text', 'required' => false, 'visible' => true, 'options' => []];
            $f[] = ['key' => 'event_date', 'label' => 'Event date', 'type' => 'date', 'required' => false, 'visible' => true, 'options' => []];
            $f[] = ['key' => 'venue', 'label' => 'Venue', 'type' => 'text', 'required' => false, 'visible' => true, 'options' => []];
            $f[] = ['key' => 'budget_range', 'label' => 'Budget range', 'type' => 'select', 'required' => false, 'visible' => true, 'options' => ['Under 50,000', '50,000 – 150,000', '150,000 – 300,000', 'Above 300,000']];
        } else {
            $f[] = ['key' => 'preferred_service', 'label' => 'Preferred service', 'type' => 'text', 'required' => false, 'visible' => true, 'options' => []];
            $f[] = ['key' => 'preferred_date', 'label' => 'Preferred appointment date', 'type' => 'date', 'required' => false, 'visible' => true, 'options' => []];
        }
        $f[] = ['key' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => true, 'visible' => true, 'options' => []];
        return $f;
    }

    /** Resolve a public tenant from slug. Suspended/archived tenants are not shown. */
    public static function tenantBySlug(string $slug): array
    {
        $t = row('SELECT * FROM tenants WHERE slug=? AND deleted_at IS NULL', [$slug]);
        if (!$t || in_array($t['status'], ['suspended', 'archived'], true)) abort(404, 'This business page is not available.');
        set_tenant($t, null);
        return current_tenant();
    }

    public static function track(int $tenantId, string $pageType, string $event): void
    {
        if (empty($_COOKIE['mt_anon'])) { $anon = token(12); setcookie('mt_anon', $anon, ['expires' => time() + 86400 * 365, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]); }
        else $anon = substr(preg_replace('/[^a-f0-9]/', '', $_COOKIE['mt_anon']), 0, 64);
        // ignore bots
        if (preg_match('/bot|crawl|spider|slurp/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) return;
        insert('public_page_events', ['tenant_id' => $tenantId, 'page_type' => substr($pageType, 0, 20), 'event_type' => substr($event, 0, 30), 'anonymous_session_id' => $anon]);
    }

    public static function profile(int $tenantId): array
    {
        return row('SELECT * FROM business_profiles WHERE tenant_id=?', [$tenantId]) ?? [];
    }

    public static function hours(int $tenantId): array
    {
        $out = [];
        foreach (rows('SELECT * FROM business_hours WHERE tenant_id=? ORDER BY weekday, open_time', [$tenantId]) as $h) {
            $out[(int) $h['weekday']][] = date('g:i A', strtotime($h['open_time'])) . ' – ' . date('g:i A', strtotime($h['close_time']));
        }
        return $out;
    }

    public static function whatsappLink(?string $number, string $text = ''): string
    {
        $n = ltrim(normalize_phone($number), '+');
        return 'https://wa.me/' . $n . ($text ? '?text=' . rawurlencode($text) : '');
    }
}
