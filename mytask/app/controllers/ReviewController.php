<?php
class ReviewController
{
    public function index(): void
    {
        $t = require_tenant('reviews.view');
        $st = (string) input('status', 'pending');
        $sql = 'SELECT r.*, c.name customer_name, b.reference, (SELECT reply_text FROM review_replies x WHERE x.review_id=r.id ORDER BY id DESC LIMIT 1) reply
                FROM reviews r LEFT JOIN customers c ON c.id=r.customer_id LEFT JOIN bookings b ON b.id=r.booking_id WHERE r.tenant_id=?';
        $p = [$t['id']];
        if ($st !== 'all') { $sql .= ' AND r.status=?'; $p[] = $st; }
        if (input('rating')) { $sql .= ' AND r.rating=?'; $p[] = (int) input('rating'); }
        $sql .= ' ORDER BY r.id DESC';
        $counts = [];
        foreach (rows('SELECT status, COUNT(*) n FROM reviews WHERE tenant_id=? GROUP BY status', [$t['id']]) as $r) $counts[$r['status']] = (int) $r['n'];
        render('app/reviews/index', ['title' => 'Reviews', 'page' => paginate($sql, $p, 25), 'status' => $st, 'counts' => $counts, 'summary' => ReviewService::summary((int) $t['id']),
            'invites' => row('SELECT COUNT(*) sent, SUM(status="completed") completed FROM review_invitations WHERE tenant_id=?', [$t['id']])]);
    }

    public function moderate(string $id): void
    {
        $t = require_tenant('reviews.moderate');
        try {
            ReviewService::moderate((int) $t['id'], (int) $id, (string) input('action'), input('reason') ?: null, (int) current_user()['id']);
            audit('review.' . input('action'), 'review', (int) $id, ['reason' => input('reason')]);
            flash('success', 'Review updated.');
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        back();
    }

    public function reply(string $id): void
    {
        $t = require_tenant('reviews.reply');
        $r = row('SELECT id FROM reviews WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$r) abort(404);
        $text = trim((string) input('reply_text'));
        q('DELETE FROM review_replies WHERE review_id=?', [$r['id']]);
        if ($text !== '') insert('review_replies', ['review_id' => $r['id'], 'tenant_id' => $t['id'], 'user_id' => current_user()['id'], 'reply_text' => mb_substr($text, 0, 2000), 'published_at' => now_utc()]);
        audit('review.replied', 'review', (int) $r['id']);
        flash('success', $text ? 'Reply published.' : 'Reply removed.');
        back();
    }

    public function settings(): void
    {
        $t = require_tenant('reviews.settings');
        if (method() === 'POST') {
            require_writable();
            $cfg = $t['cfg'];
            $dims = [];
            foreach (array_filter(array_map('trim', explode("\n", (string) input('dimensions')))) as $line) $dims[str_replace('-', '_', slugify($line))] = mb_substr($line, 0, 40);
            $cfg['review'] = array_merge($cfg['review'] ?? [], ['enabled' => (bool) checkbox('enabled'), 'auto_publish' => (bool) checkbox('auto_publish'),
                'invite_delay_hours' => max(0, (int) input('invite_delay_hours')), 'public_form' => (bool) checkbox('public_form'), 'dimensions' => $dims,
                'show_name' => (bool) checkbox('show_name'), 'show_date' => (bool) checkbox('show_date'), 'show_summary' => (bool) checkbox('show_summary')]);
            save_tenant_config($cfg);
            audit('review.settings', 'tenant', (int) $t['id']);
            flash('success', 'Review settings saved.');
            redirect('/app/reviews/settings');
        }
        render('app/reviews/settings', ['title' => 'Review settings', 'r' => tcfg('review', [])]);
    }
}
