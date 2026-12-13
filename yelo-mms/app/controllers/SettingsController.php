<?php
declare(strict_types=1);

final class SettingsController
{
    public const KEYS = [
        'company_name' => 'Yelo Marketing (Pvt) Ltd', 'company_address' => '', 'company_phone' => '', 'company_email' => '',
        'prefix_rep' => 'SR', 'prefix_driver' => 'DR', 'price_rule' => 'latest', 'price_alert_pct' => '10',
        'price_approval_required' => '0', 'allow_second_sheet' => '0', 'opening_stock_locked' => '0',
    ];

    public function index(): void
    {
        Auth::authorize('settings.view');
        $vals = [];
        foreach (self::KEYS as $k => $def) {
            $vals[$k] = setting($k, $def);
        }
        view('admin/settings', ['vals' => $vals, 'locked' => locked_months(), 'title' => 'Settings']);
    }

    public function saveSettings(): void
    {
        Auth::authorize('settings.edit');
        $old = [];
        $new = [];
        foreach (self::KEYS as $k => $def) {
            $v = in_array($k, ['price_approval_required', 'allow_second_sheet', 'opening_stock_locked'], true) ? (isset($_POST[$k]) ? '1' : '0') : trim((string)($_POST[$k] ?? $def));
            if ($k === 'price_rule' && !in_array($v, ['latest', 'average', 'fifo'], true)) $v = 'latest';
            if ($k === 'price_alert_pct') $v = (string)max(0, min(100, (float)$v));
            if (in_array($k, ['prefix_rep', 'prefix_driver'], true)) $v = strtoupper(preg_replace('/[^A-Za-z]/', '', $v)) ?: $def;
            if ((string)setting($k, $def) !== $v) {
                $old[$k] = setting($k, $def);
                $new[$k] = $v;
            }
            setting_set($k, $v);
        }
        if (!empty($_FILES['logo']['tmp_name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $info = @getimagesize($_FILES['logo']['tmp_name']);
            if (!$info || !in_array($info[2], [IMAGETYPE_PNG], true) || $_FILES['logo']['size'] > 2 * 1024 * 1024) {
                throw new UserError('Logo must be a PNG image under 2 MB.');
            }
            move_uploaded_file($_FILES['logo']['tmp_name'], BASE_PATH . '/assets/img/logo.png');
            $new['logo'] = 'replaced';
        }
        if ($new) {
            audit('Changed settings', 'settings', null, ['old' => $old, 'new' => $new]);
        }
        flash('success', 'Settings saved.');
        redirect('settings');
    }

    public function lock(): void
    {
        Auth::authorize('settings.edit');
        $m = (string)input('month');
        if (!preg_match('/^\d{4}-\d{2}$/', $m)) {
            throw new UserError('Choose a month to lock.');
        }
        $l = locked_months();
        if (!in_array($m, $l, true)) {
            $l[] = $m;
            sort($l);
            setting_set('locked_months', json_encode($l));
            audit("Locked month $m", 'settings');
        }
        flash('success', "Month $m is locked. Nothing dated in it can be posted, edited or deleted.");
        redirect('settings');
    }

    public function unlock(): void
    {
        Auth::authorize('settings.edit');
        $m = (string)input('month');
        setting_set('locked_months', json_encode(array_values(array_diff(locked_months(), [$m]))));
        audit("Unlocked month $m", 'settings');
        flash('success', "Month $m unlocked.");
        redirect('settings');
    }
}
