<?php
/** Booking-verified reviews with moderation (spec 24). */
class ReviewService
{
    /** Create an invitation token (hash stored) and send via consented channels after the configured delay. */
    public static function scheduleInvite(array $tenant, array $booking, bool $now = false): ?string
    {
        if (!module_on('reviews', $tenant) || !EntitlementService::feature('reviews', $tenant)) return null;
        if (val('SELECT id FROM reviews WHERE booking_id=?', [$booking['id']])) return null;
        $existing = row('SELECT * FROM review_invitations WHERE booking_id=? AND status IN ("pending","sent") AND expires_at>UTC_TIMESTAMP()', [$booking['id']]);
        if ($existing && !$now) return null;
        $token = token(24);
        insert('review_invitations', ['tenant_id' => $tenant['id'], 'booking_id' => $booking['id'], 'token_hash' => hash('sha256', $token),
            'status' => 'sent', 'sent_at' => now_utc(), 'expires_at' => gmdate('Y-m-d H:i:s', strtotime('+30 days'))]);
        $delay = $now ? 0 : (int) tcfg('review.invite_delay_hours', 2, $tenant);
        $when = gmdate('Y-m-d H:i:s', time() + $delay * 3600);
        $vars = NotificationService::bookingVars($tenant, $booking) + ['review_link' => url('/review/' . $token)];
        $customer = row('SELECT * FROM customers WHERE id=?', [$booking['customer_id']]);
        NotificationService::dispatch('review_request', $tenant, $vars, $customer, (int) $booking['id'], 'review_request:' . $booking['id'] . ($now ? ':' . token(4) : ''), $when);
        return $token;
    }

    public static function findInvitation(string $token): ?array
    {
        return row('SELECT * FROM review_invitations WHERE token_hash=?', [hash('sha256', $token)]);
    }

    public static function summary(int $tenantId): array
    {
        $r = row('SELECT COUNT(*) n, COALESCE(AVG(rating),0) avg FROM reviews WHERE tenant_id=? AND status="approved"', [$tenantId]);
        $dist = [];
        for ($i = 5; $i >= 1; $i--) $dist[$i] = (int) val('SELECT COUNT(*) FROM reviews WHERE tenant_id=? AND status="approved" AND rating=?', [$tenantId, $i]);
        return ['count' => (int) $r['n'], 'avg' => round((float) $r['avg'], 1), 'dist' => $dist];
    }

    public static function moderate(int $tenantId, int $reviewId, string $action, ?string $reason, ?int $actorId): void
    {
        $map = ['approve' => 'approved', 'reject' => 'rejected', 'flag' => 'flagged', 'pending' => 'pending'];
        if (!isset($map[$action])) throw new DomainException('Invalid action');
        if ($action === 'reject' && !$reason) throw new DomainException('Please give a reason for rejecting a review.');
        update('reviews', ['status' => $map[$action]], 'id=? AND tenant_id=?', [$reviewId, $tenantId]);
        insert('review_moderation_logs', ['review_id' => $reviewId, 'tenant_id' => $tenantId, 'actor_id' => $actorId, 'action' => $action, 'reason' => $reason]);
    }

    public static function stars(float $rating): string
    {
        $out = '';
        for ($i = 1; $i <= 5; $i++) $out .= $i <= round($rating) ? '★' : '☆';
        return '<span class="stars" title="' . $rating . '/5">' . $out . '</span>';
    }
}
