<?php
class HelpController
{
    private function audienceFilter(): array
    {
        $t = current_tenant();
        $ind = $t ? tcfg('industry', '') : '';
        return $ind ? ['all', $ind] : ['all', 'salon', 'photography'];
    }

    private function list(array $aud): array
    {
        $lang = $_SESSION['lang'] ?? 'en';
        $in = implode(',', array_fill(0, count($aud), '?'));
        $items = rows("SELECT t.*, c.name category FROM tutorials t LEFT JOIN tutorial_categories c ON c.id=t.category_id
                       WHERE t.status='published' AND (t.publish_at IS NULL OR t.publish_at<=UTC_TIMESTAMP()) AND t.audience IN ($in)
                       AND t.language IN ('en', ?) ORDER BY c.display_order, t.display_order", array_merge($aud, [$lang]));
        // prefer translated version where available
        $by = [];
        foreach ($items as $i) if (!isset($by[$i['slug']]) || $i['language'] === $lang) $by[$i['slug']] = $i;
        $grouped = [];
        foreach ($by as $i) $grouped[$i['category'] ?? 'General'][] = $i;
        return $grouped;
    }

    public function index(): void
    {
        render('public/help', ['grouped' => $this->list(['all', 'salon', 'photography']), 'title' => 'Help centre', 'done' => []], 'public');
    }

    public function show(string $slug): void
    {
        $lang = $_SESSION['lang'] ?? 'en';
        $t = row('SELECT * FROM tutorials WHERE slug=? AND status="published" ORDER BY language=? DESC LIMIT 1', [$slug, $lang]);
        if (!$t) abort(404);
        if ($t['is_premium'] && !current_user()) { flash('info', 'Please log in to view this training.'); redirect('/login'); }
        render('public/help_show', ['t' => $t, 'title' => $t['title']], current_user() && !empty($_SESSION['tenant_id']) ? 'public' : 'public');
    }

    public function app(): void
    {
        require_tenant('help');
        $done = array_column(rows('SELECT tutorial_id FROM tutorial_progress WHERE user_id=?', [current_user()['id']]), 'tutorial_id');
        render('app/help', ['grouped' => $this->list($this->audienceFilter()), 'done' => array_map('intval', $done), 'title' => 'Help centre']);
    }

    public function markDone(string $id): void
    {
        require_tenant();
        q('INSERT IGNORE INTO tutorial_progress (user_id, tutorial_id) VALUES (?,?)', [current_user()['id'], (int) $id]);
        back();
    }

    /** Very small, safe markdown: **bold**, line breaks, numbered/bulleted lines, links. */
    public static function md(string $text): string
    {
        $h = e($text);
        $h = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $h);
        $h = preg_replace('#(https?://[^\s<]+)#', '<a href="$1" target="_blank" rel="noopener">$1</a>', $h);
        $out = '';
        foreach (preg_split("/\n{2,}/", $h) as $para) $out .= '<p>' . nl2br($para) . '</p>';
        return $out;
    }
}
