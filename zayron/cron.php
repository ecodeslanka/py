<?php
/** Run every 5 minutes:  php cron.php  — AI review, weekly checks, ownership re-checks, cleanup. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/app/bootstrap.php';

use Zayron\{Ai, App, Protect, SiteCheck, Sites};

App::boot();
$lock = fopen(sys_get_temp_dir() . '/zayron-cron-' . md5(__DIR__) . '.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Already running\n");
}
$try = static function (string $what, callable $fn): void {
    try {
        $fn();
    } catch (Throwable $e) {
        error_log("zayron cron: $what: " . $e->getMessage());
        echo "$what: {$e->getMessage()}\n";
    }
};
$db = App::$db;

if (Ai::available()) {
    foreach ($db->all('SELECT s.*, u.plan, u.id uid FROM {sites} s JOIN {users} u ON u.id = s.user_id
        WHERE s.id IN (SELECT site_id FROM {review}) AND verified_at IS NOT NULL AND suspended = 0 LIMIT 20') as $s) {
        $try("AI review {$s['domain']}", static function () use ($s) {
            // Reviews have their own daily limit: 10 batches for each AI report of the plan.
            if (App::$db->hit('ai-review', (string) $s['uid'], 86400) <= 10 * (App::$c['plans'][$s['plan']]['ai'] ?? 0)) {
                echo "AI review {$s['domain']}: " . Ai::reviewQueue($s) . " attack(s)\n";
            }
        });
    }
}
foreach ($db->all("SELECT * FROM {sites} WHERE verified_at IS NOT NULL AND verify_method <> 'admin' AND verify_checked < ? LIMIT 20", [time() - 86400]) as $s) {
    $try("Ownership {$s['domain']}", static function () use ($db, $s) {
        $ok = Sites::proves($s, $s['verify_method']);
        // Three failed days in a row, so a short outage does not matter.
        $db->run('UPDATE {sites} SET verify_checked = ?, verify_fails = ?, verified_at = ? WHERE id = ?',
            [time(), $ok ? 0 : $s['verify_fails'] + 1, !$ok && $s['verify_fails'] >= 2 ? null : $s['verified_at'], $s['id']]);
        if (!$ok) {
            App::mail($db->value('SELECT email FROM {users} WHERE id = ?', [$s['user_id']]), "ZAYRON: {$s['domain']}",
                "අපට ඔබේ verification code එක සොයාගත නොහැකි විය. දින 3ක් එසේ වුවහොත් ආරක්ෂාව නවතී.\nWe could not find your verification code. After 3 days protection stops.\n\n" . Sites::verifyText($s));
        }
    });
}
foreach ($db->all('SELECT * FROM {sites} WHERE verified_at IS NOT NULL AND (last_check IS NULL OR last_check < ?) LIMIT 5', [time() - 7 * 86400]) as $s) {
    $try("Check {$s['domain']}", static function () use ($db, $s) {
        $r = SiteCheck::run($s['domain']);
        $db->run('INSERT INTO {checks} (site_id, created_at, score, findings, page) VALUES (?, ?, ?, ?, ?)',
            [$s['id'], time(), $r['score'], json_encode($r['findings'], JSON_INVALID_UTF8_SUBSTITUTE), $r['page']]);
        $db->run('UPDATE {sites} SET last_check = ?, score = ? WHERE id = ?', [time(), $r['score'], $s['id']]);
        if ($s['score'] !== null && $r['score'] <= $s['score'] - 15) {
            App::mail($db->value('SELECT email FROM {users} WHERE id = ?', [$s['user_id']]), "ZAYRON: {$s['domain']}",
                "ආරක්ෂක ලකුණු {$s['score']} සිට {$r['score']} දක්වා අඩු විය.\nThe security score fell from {$s['score']} to {$r['score']}.\n\n" . App::$c['base_url'] . "/index.php?p=site&id={$s['id']}&t=check");
        }
    });
}
$try('Cleanup', static fn () => Protect::cleanup());
echo "Done\n";
