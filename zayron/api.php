<?php
/** API for connectors (secret key) and for the badge and robot check in visitors' browsers (public). */
require __DIR__ . '/app/bootstrap.php';

use Zayron\{App, Db, Ip, Protect, Robot, Sites};

$reply = static function (array $body, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
};
try {
    App::boot();
    $a = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $in = $post ? json_decode((string) file_get_contents('php://input', false, null, 0, 4194304), true) : [];
    $in = is_array($in) ? $in : [];
    $str = static fn (string $k) => is_string($in[$k] ?? null) ? $in[$k] : '';

    if (in_array($a, ['sync', 'files', 'siteverify'], true)) {
        $site = $post ? Sites::byKey($_SERVER['HTTP_X_ZAYRON_KEY'] ?? '') : null;
        if (!$site) {
            $reply(['error' => 'Unknown key'], 401);
        }
        $on = $site['verified_at'] && !$site['suspended'];
        if ($a === 'siteverify') {
            $reply(['success' => $on && Robot::check($site['public_id'], $str('token'))]);
        }
        if (App::$db->hit('api', (string) $site['id'], 60) > 120) {
            $reply(['error' => 'Slow down'], 429);
        }
        if ($on && $a === 'sync') {
            App::$db->run('UPDATE {sites} SET last_seen = ?, connector = ? WHERE id = ?', [time(), Db::clip($str('version'), 20), $site['id']]);
            Protect::daily($site['id'], 'requests', (int) ($in['requests'] ?? 0));
            foreach (array_slice(is_array($in['events'] ?? null) ? $in['events'] : [], 0, 200) as $e) {
                is_array($e) && Protect::event($site['id'], $e);
            }
            if (Sites::options($site)['ai_review']) {
                foreach (array_slice(is_array($in['review'] ?? null) ? $in['review'] : [], 0, 20) as $r) {
                    if (is_array($r) && Ip::pack((string) ($r['ip'] ?? '')) !== null && is_string($r['sample'] ?? null)) {
                        App::$db->run('INSERT INTO {review} (site_id, created_at, ip, method, path, field, sample) VALUES (?, ?, ?, ?, ?, ?, ?)',
                            [$site['id'], time(), $r['ip'], Db::clip((string) ($r['method'] ?? ''), 10), Db::clip((string) ($r['path'] ?? '')),
                                Db::clip((string) ($r['field'] ?? ''), 100), Db::clip($r['sample'], 1000)]);
                    }
                }
            }
        }
        if ($on && $a === 'files') {
            $new = Protect::fileFindings($site, is_array($in['findings'] ?? null) ? array_filter($in['findings'], 'is_array') : []);
            App::$db->run('UPDATE {sites} SET last_file_scan = ?, files_checked = ?, scan_requested = 0 WHERE id = ?', [time(), max(0, (int) ($in['files'] ?? 0)), $site['id']]);
            if ($new) {
                $mail = App::$db->value('SELECT email FROM {users} WHERE id = ?', [$site['user_id']]);
                App::mail($mail, "ZAYRON: {$site['domain']}", "භයානක ගොනු $new ක් හමු විය. / $new dangerous file(s) found.\n\n" . App::$c['base_url'] . "/index.php?p=site&id={$site['id']}&t=files");
            }
            $reply(['ok' => true]);
        }
        $reply(Protect::state(['scan_requested' => $site['scan_requested']] + $site));
    }

    /* Public part, called from pages of the customer's site. */
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    $id = is_string($_GET['site'] ?? null) ? $_GET['site'] : '';
    $site = $id === Robot::SELF ? ['id' => 0, 'domain' => (string) parse_url(App::$c['base_url'], PHP_URL_HOST)] : Sites::byPublicId($id);
    if (!$site) {
        $reply(['error' => 'Unknown site'], 404);
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && $id !== Robot::SELF && !Sites::sameSite($origin, $site['domain'])) {
        $reply(['error' => 'Wrong website'], 403);
    }
    if ($a === 'badge' && $id !== Robot::SELF) {
        $reply(['domain' => $site['domain'], 'state' => Sites::state($site), 'proved' => $site['verify_method'] !== 'admin']);
    }
    if ($a === 'challenge') {
        $reply(Robot::challenge($id));
    }
    if ($a === 'solve' && $post) {
        $r = Robot::solve($id, $str('challenge'), $str('n'), is_array($in['signs'] ?? null) ? $in['signs'] : [], $_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($site['id']) {
            Protect::daily($site['id'], isset($r['token']) ? 'robots_ok' : 'robots_bad', ($r['error'] ?? '') === 'expired' ? 0 : 1);
        }
        $reply($r);
    }
    $reply(['error' => 'Unknown action'], 404);
} catch (Throwable $e) {
    error_log('zayron api: ' . $e);
    $reply(['error' => 'Server error'], 500);
}
