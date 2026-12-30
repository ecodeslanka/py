<?php
/** Website and dashboard: every page is index.php?p=... */
require __DIR__ . '/app/bootstrap.php';

use Zayron\{Ai, App, Db, FileScanner, Ip, Options, Protect, Robot, SiteCheck, Sites, Ui, Updater};
use function Zayron\L;

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
try {
    App::boot();
} catch (Throwable $e) {
    error_log('zayron: ' . $e->getMessage());
    http_response_code(500);
    exit('ZAYRON is not set up yet, or the database is not available. See the PHP error log.');
}
$https = str_starts_with(App::$c['base_url'], 'https://');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}
session_name('zayron');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
ini_set('session.use_strict_mode', '1');
session_start();
if (($_SESSION['seen'] ?? time()) < time() - 7200) {
    $_SESSION = [];
}
$_SESSION['seen'] = time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$g = static fn (string $k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$f = static fn (string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
if (in_array($g('lang'), ['si', 'en'], true)) {
    $_SESSION['lang'] = $g('lang');
}
App::$lang = $_SESSION['lang'] ?? App::$lang;

$user = isset($_SESSION['user']) ? App::$db->one('SELECT * FROM {users} WHERE id = ? AND suspended = 0', [$_SESSION['user']]) : null;
if ($user && $user['session_version'] !== ($_SESSION['v'] ?? 0)) {
    $user = null;
}
$say = static function (string $text, bool $good = false): void {
    $_SESSION['flash'] = [$text, $good];
};
$go = static function (string $query): never {
    header('Location: index.php' . ($query !== '' ? "?$query" : ''), true, 303);
    exit;
};
$signIn = static function (array $u): void {
    session_regenerate_id(true);
    $_SESSION['user'] = $u['id'];
    $_SESSION['v'] = $u['session_version'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
};
$page = $g('p') ?: ($user ? 'sites' : 'home');
$guest = ['home', 'login', 'register', 'forgot', 'reset'];
if (!in_array($page, $guest, true) && !$user) {
    $go('p=login');
}
if ($user && in_array($page, ['login', 'register', 'forgot'], true)) {
    $go('p=sites');
}
// A site is only ever loaded together with its owner.
$site = null;
if ($page === 'site' && $user) {
    $site = App::$db->one('SELECT * FROM {sites} WHERE id = ? AND user_id = ?', [(int) $g('id'), $user['id']]);
    $site || $go('p=sites');
}
$tabs = ['overview', 'attacks', 'ips', 'check', 'files', 'robots', 'badge', 'connect'];
$tab = in_array($g('t'), $tabs, true) ? $g('t') : 'overview';
if ($site && !$site['verified_at']) {
    $tab = 'connect';
}

/* ---------- actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $f('do');
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > Ui::bytes('post_max_size')) {
        $say(L('The file is too big for this server. Raise post_max_size and upload_max_filesize in the PHP settings.', 'ගොනුව මෙම server එකට විශාල වැඩියි. PHP settings හි post_max_size සහ upload_max_filesize වැඩි කරන්න.'));
        $go(http_build_query(array_filter(['p' => $page])));
    }
    if (!hash_equals($_SESSION['csrf'], $f('csrf'))) {
        $say(L('The page expired. Please try again.', 'පිටුව කල් ඉකුත් වී ඇත. නැවත උත්සාහ කරන්න.'));
        $go(http_build_query(array_filter(['p' => $page, 'id' => $g('id'), 't' => $g('t')])));
    }
    $ip = Ip::subject(App::ip());
    $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    $weak = strlen($pass) < 10 || strlen($pass) > 72;
    $weakText = L('Use a password of 10 to 72 characters.', 'අකුරු 10 සිට 72 දක්වා මුරපදයක් යොදන්න.');

    if (!$user) {
        if ($do === 'login') {
            if (App::$db->hit('login', $ip, 900) > 15 || App::$db->hit('login-user', strtolower($f('email')), 900) > 15) {
                $say(L('Too many attempts. Try again in 15 minutes.', 'උත්සාහයන් වැඩියි. විනාඩි 15කින් නැවත උත්සාහ කරන්න.'));
                $go('p=login');
            }
            $u = App::$db->one('SELECT * FROM {users} WHERE email = ?', [Db::clip(strtolower($f('email')), 190)]);
            // Check some hash for unknown emails too, so timing does not reveal who has an account.
            $ok = password_verify($pass, $u['password_hash'] ?? '$2y$12$abcdefghijklmnopqrstuuGbD8s0rVdKqL9d1zJk1vD0z0fWQ0u1e');
            if ($ok && $u && !$u['suspended']) {
                $signIn($u);
                $go('p=sites');
            }
            $say(L('Wrong email or password.', 'Email හෝ මුරපදය වැරදියි.'));
            $go('p=login');
        }
        if ($do === 'register' && App::$c['allow_registration']) {
            $email = strtolower($f('email'));
            $name = Db::clip($f('name'), 80);
            $problem = match (true) {
                App::$db->hit('register', $ip, 3600) > 10 => L('Too many attempts. Try again later.', 'උත්සාහයන් වැඩියි. පසුව උත්සාහ කරන්න.'),
                !Robot::check(Robot::SELF, $f('zayron-robot')) => L('Please tick the robot check.', 'කරුණාකර robot පරීක්ෂාව ලකුණු කරන්න.'),
                $name === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) => L('Enter your name and a valid email.', 'ඔබේ නම සහ නිවැරදි email එකක් ඇතුළත් කරන්න.'),
                $weak => $weakText,
                (bool) App::$db->value('SELECT 1 FROM {users} WHERE email = ?', [$email]) => L('That email already has an account. Log in instead.', 'එම email එකට දැනටමත් ගිණුමක් ඇත. ඇතුල් වන්න.'),
                default => null,
            };
            if ($problem) {
                $say($problem);
                $go('p=register');
            }
            App::$db->run('INSERT INTO {users} (email, name, password_hash, created_at) VALUES (?, ?, ?, ?)', [$email, $name, password_hash($pass, PASSWORD_DEFAULT), time()]);
            $signIn(App::$db->one('SELECT * FROM {users} WHERE id = ?', [App::$db->lastId()]));
            $say(L('Welcome! Now add your website.', 'සාදරයෙන් පිළිගනිමු! දැන් ඔබේ වෙබ් අඩවිය එකතු කරන්න.'), true);
            $go('p=sites');
        }
        if ($do === 'forgot') {
            $u = App::$db->hit('forgot', $ip, 3600) > 5 ? null : App::$db->one('SELECT * FROM {users} WHERE email = ? AND suspended = 0', [Db::clip(strtolower($f('email')), 190)]);
            if ($u && App::$db->hit('forgot-user', (string) $u['id'], 3600) <= 3) {
                $token = bin2hex(random_bytes(32));
                App::$db->run('UPDATE {users} SET reset_hash = ?, reset_expires = ? WHERE id = ?', [hash('sha256', $token), time() + 3600, $u['id']]);
                App::mail($u['email'], L('Reset your ZAYRON password', 'ZAYRON මුරපදය අලුත් කිරීම'),
                    L('Open this link within one hour:', 'පැයක් ඇතුළත මෙම link එක විවෘත කරන්න:') . "\n" . App::$c['base_url'] . "/index.php?p=reset&u={$u['id']}&k=$token");
            }
            $say(L('If that email has an account, a link was sent.', 'එම email එකට ගිණුමක් තිබේ නම් link එකක් යැවුවා.'), true);
            $go('p=login');
        }
        if ($do === 'reset') {
            $n = $weak ? 0 : App::$db->run('UPDATE {users} SET password_hash = ?, reset_hash = NULL, session_version = session_version + 1 WHERE id = ? AND reset_hash = ? AND reset_expires > ?',
                [password_hash($pass, PASSWORD_DEFAULT), (int) $f('u'), hash('sha256', $f('k')), time()])->rowCount();
            if ($weak) {
                $say($weakText);
                $go(http_build_query(['p' => 'reset', 'u' => $f('u'), 'k' => $f('k')]));
            }
            $n ? $say(L('Password changed. Log in.', 'මුරපදය වෙනස් කළා. ඇතුල් වන්න.'), true) : $say(L('That link is no longer valid.', 'එම link එක තවදුරටත් වලංගු නැත.'));
            $go('p=login');
        }
        $go('p=login');
    }

    if ($do === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        $go('');
    }
    if ($do === 'password') {
        if (App::$db->hit('login-user', $user['email'], 900) > 15 || !password_verify(is_string($_POST['old'] ?? null) ? $_POST['old'] : '', $user['password_hash'])) {
            $say(L('The current password is wrong.', 'දැනට ඇති මුරපදය වැරදියි.'));
        } elseif ($weak) {
            $say($weakText);
        } else {
            App::$db->run('UPDATE {users} SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
            $signIn(App::$db->one('SELECT * FROM {users} WHERE id = ?', [$user['id']]));
            $say(L('Password changed.', 'මුරපදය වෙනස් කළා.'), true);
        }
        $go('p=account');
    }
    if ($do === 'add') {
        $domain = Sites::domain($f('domain'));
        $limit = App::$c['plans'][$user['plan']]['sites'] ?? 0;
        if (!$domain) {
            $say(L('Enter a domain name such as example.com.', 'example.com වැනි domain එකක් ඇතුළත් කරන්න.'));
        } elseif (App::$db->value('SELECT 1 FROM {sites} WHERE user_id = ? AND domain = ?', [$user['id'], $domain])) {
            $say(L('You already added that website.', 'එම වෙබ් අඩවිය දැනටමත් එකතු කර ඇත.'));
        } elseif (App::$db->value('SELECT COUNT(*) FROM {sites} WHERE user_id = ?', [$user['id']]) >= $limit) {
            $say(L("Your plan allows $limit website(s).", "ඔබේ plan එකට වෙබ් අඩවි $limit ක් පමණයි."));
        } else {
            $id = Sites::add($user['id'], $domain);
            if ($user['is_admin'] && isset($_POST['skip'])) {
                Sites::approve(['id' => $id, 'domain' => $domain])
                    ? $say(L('Added without verification.', 'තහවුරු කිරීමකින් තොරව එකතු කළා.'), true)
                    : $say(L('Another account already has this domain, so it must be verified.', 'මෙම domain එක වෙනත් ගිණුමක ඇත. එබැවින් තහවුරු කළ යුතුයි.'));
            }
            $go("p=site&t=connect&id=$id");
        }
        $go('p=sites');
    }
    if ($page === 'update' && $user['is_admin'] && App::$c['allow_updates']) {
        $file = $_FILES['zip'] ?? null;
        if (App::$db->hit('login-user', $user['email'], 900) > 15 || !password_verify(is_string($_POST['old'] ?? null) ? $_POST['old'] : '', $user['password_hash'])) {
            $say(L('The current password is wrong.', 'දැනට ඇති මුරපදය වැරදියි.'));
            $go('p=update');
        }
        set_time_limit(300);
        ignore_user_abort(true);
        try {
            $up = new Updater(__DIR__);
            if ($do === 'rollback') {
                $v = $up->rollback();
                $say(L("Version $v was put back.", "Version $v නැවත තැබුවා."), true);
            } elseif ($do === 'update') {
                if (!is_array($file) || !is_int($file['error'] ?? null) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                    throw new RuntimeException(L('The upload failed. The file may be too big for this server.', 'Upload එක අසාර්ථකයි. ගොනුව server එකට විශාල වැඩි විය හැක.'));
                }
                $v = $up->apply($file['tmp_name']);
                $say(L("Updated to version $v.", "Version $v වෙත update කළා."), true);
            }
            error_log("zayron: $do by admin {$user['id']}");
        } catch (RuntimeException $e) {
            $say($e->getMessage());
        }
        $go('p=update');
    }
    if ($page === 'admin' && $user['is_admin']) {
        $target = (int) $f('user');
        if ($do === 'plan' && isset(App::$c['plans'][$f('plan')])) {
            App::$db->run('UPDATE {users} SET plan = ? WHERE id = ?', [$f('plan'), $target]);
        } elseif ($do === 'approve') {
            $s = App::$db->one('SELECT * FROM {sites} WHERE id = ?', [(int) $f('site')]);
            if (!$s || !Sites::approve($s)) {
                $say(L('Another account already has this domain, so it must be verified.', 'මෙම domain එක වෙනත් ගිණුමක ඇත. එබැවින් තහවුරු කළ යුතුයි.'));
                $go('p=admin');
            }
            error_log("zayron: site {$s['id']} approved without verification by admin {$user['id']}");
        } elseif ($do === 'unapprove') {
            Sites::unapprove((int) $f('site'));
        } elseif ($do === 'suspend' && $target !== $user['id']) {
            App::$db->run('UPDATE {users} SET suspended = 1 - suspended WHERE id = ?', [$target]);
        }
        $say(L('Saved.', 'සුරැකුවා.'), true);
        $go('p=admin');
    }
    if ($site) {
        $back = "p=site&id={$site['id']}&t=$tab";
        $saved = L('Saved. Your site gets the change within about a minute.', 'සුරැකුවා. විනාඩියක් පමණ ඇතුළත ඔබේ site එකට ලැබේ.');
        $save = static function (array $change) use ($site): void {
            App::$db->run('UPDATE {sites} SET options = ? WHERE id = ?', [json_encode(Options::clean($change + Sites::options($site)), JSON_UNESCAPED_UNICODE), $site['id']]);
        };
        if ($do === 'verify') {
            if (App::$db->hit('verify', (string) $user['id'], 600) > 20) {
                $say(L('Please wait a few minutes.', 'කරුණාකර විනාඩි කිහිපයක් රැඳී සිටින්න.'));
            } elseif (Sites::verify($site, $f('method'))) {
                $say(L('Website verified! Now install the protection.', 'වෙබ් අඩවිය තහවුරු කළා! දැන් ආරක්ෂාව install කරන්න.'), true);
            } else {
                $say(L('We could not find the code yet. Check it and try again. DNS changes can take up to an hour.', 'කේතය තවම හමු වුණේ නැත. පරීක්ෂා කර නැවත උත්සාහ කරන්න. DNS වෙනස්කම් වලට පැයක් පමණ ගත විය හැක.'));
            }
            $go("p=site&id={$site['id']}&t=connect");
        }
        if ($do === 'delete' && $f('confirm') === $site['domain']) {
            Sites::delete($site['id']);
            $say(L('Website removed.', 'වෙබ් අඩවිය ඉවත් කළා.'), true);
            $go('p=sites');
        }
        if (!$site['verified_at']) {
            $say(L('Verify the website first.', 'මුලින් වෙබ් අඩවිය තහවුරු කරන්න.'));
            $go($back);
        }
        switch ($do) {
            case 'zip':
                $file = Sites::connectorZip($site);
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="zayron-connector.zip"');
                header('Content-Length: ' . filesize($file));
                readfile($file);
                unlink($file);
                exit;
            case 'newkey':
                App::$db->run('UPDATE {sites} SET key_version = key_version + 1 WHERE id = ?', [$site['id']]);
                $say(L('New key made. Download the connector again; the old one stops working.', 'අලුත් key එකක් සෑදුවා. Connector එක නැවත download කරන්න; පරණ එක නවතී.'), true);
                break;
            case 'settings':
                $lines = static fn (string $k) => preg_split('/\R/', $f($k));
                $save(['mode' => $f('mode'), 'spam_check' => isset($_POST['spam_check']), 'ai_review' => isset($_POST['ai_review']),
                    'security_headers' => isset($_POST['security_headers']), 'rate_limit' => (int) $f('rate_limit'),
                    'exclude_paths' => $lines('exclude_paths'), 'exclude_fields' => $lines('exclude_fields'),
                    'login_paths' => $lines('login_paths'), 'trusted_proxies' => array_filter($lines('trusted_proxies'), fn ($x) => Ip::range($x) !== null),
                    'spam_words' => $lines('spam_words')]);
                $say($saved, true);
                break;
            case 'bots':
                $save(['under_attack' => isset($_POST['under_attack']), 'block_ai_bots' => isset($_POST['block_ai_bots']), 'block_tools' => isset($_POST['block_tools'])]);
                $say($saved, true);
                break;
            case 'public':
                App::$db->run('UPDATE {sites} SET public_details = ? WHERE id = ?', [isset($_POST['public_details']) ? 1 : 0, $site['id']]);
                $say(L('Saved.', 'සුරැකුවා.'), true);
                break;
            case 'rule':
                $seconds = ['hour' => 3600, 'day' => 86400, 'month' => 2592000][$f('for')] ?? null;
                $err = Protect::addRule($site['id'], $f('ip'), $f('action'), $f('reason'), $seconds ? time() + $seconds : null, $f('source') === 'ai' ? 'ai' : 'manual');
                $say($err ?? $saved, !$err);
                break;
            case 'unrule':
                App::$db->run('DELETE FROM {ip_rules} WHERE id = ? AND site_id = ?', [(int) $f('rule'), $site['id']]);
                $say($saved, true);
                break;
            case 'accept':
                App::$db->run("UPDATE {files} SET status = 'accepted' WHERE site_id = ? AND (id = ? OR (? = 'info' AND severity = 'info'))", [$site['id'], (int) $f('file'), $f('all')]);
                break;
            case 'filescan':
                App::$db->run('UPDATE {sites} SET scan_requested = 1 WHERE id = ?', [$site['id']]);
                $say(L('Requested. The scan starts with the next visits to your site.', 'ඉල්ලුවා. ඔබේ site එකට ඊළඟ අමුත්තන් එන විට පරීක්ෂාව ආරම්භ වේ.'), true);
                break;
            case 'check':
            case 'ai_attacks':
                session_write_close(); // these take a while; do not block other tabs
                ignore_user_abort(true);
                $msg = null;
                $good = true;
                try {
                    if ($do === 'check') {
                        if (App::$db->hit('check', (string) $site['id'], 3600) > 10) {
                            throw new RuntimeException(L('Too many checks. Try again in an hour.', 'පරීක්ෂා කිරීම් වැඩියි. පැයකින් උත්සාහ කරන්න.'));
                        }
                        $r = SiteCheck::run($site['domain']);
                        App::$db->run('INSERT INTO {checks} (site_id, created_at, score, findings, page) VALUES (?, ?, ?, ?, ?)',
                            [$site['id'], time(), $r['score'], json_encode($r['findings'], JSON_INVALID_UTF8_SUBSTITUTE), $r['page']]);
                        App::$db->run('UPDATE {sites} SET last_check = ?, score = ? WHERE id = ?', [time(), $r['score'], $site['id']]);
                        $msg = L("Check finished. Score: {$r['score']}/100", "පරීක්ෂාව අවසන්. ලකුණු: {$r['score']}/100");
                    }
                    if ($do === 'ai_attacks' || Ai::available()) {
                        if (Ai::available() && !Ai::allowed($user)) {
                            throw new RuntimeException(($msg ? "$msg. " : '') . L('You used all AI reports of today for your plan.', 'ඔබේ plan එකට අදට ඇති AI වාර්තා අවසන්.'));
                        }
                        if ($do === 'check') {
                            Ai::save($site['id'], 'site', Ai::siteReport(App::$db->one('SELECT * FROM {checks} WHERE site_id = ? ORDER BY id DESC LIMIT 1', [$site['id']]), $site['domain']));
                        } else {
                            Ai::save($site['id'], 'attacks', Ai::attackReport($site));
                            $msg = L('AI analysis is ready.', 'AI විශ්ලේෂණය සූදානම්.');
                        }
                    }
                } catch (RuntimeException $e) {
                    $msg = $do === 'check' && $msg && !str_starts_with($e->getMessage(), $msg) ? "$msg. {$e->getMessage()}" : $e->getMessage();
                    $good = false;
                }
                session_start();
                $say($msg, $good);
                break;
        }
        $go($back);
    }
    $go('p=sites');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
if (in_array($page, ['admin', 'update'], true) && !$user['is_admin']) {
    $go('p=sites');
}
$view = in_array($page, ['home', 'sites', 'site', 'account', 'admin', 'update'], true) ? $page : 'auth';
require __DIR__ . '/app/views/layout.php';
