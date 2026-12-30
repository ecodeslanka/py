<?php
require dirname(__DIR__) . '/src/bootstrap.php';

use SecurityAgent\{Agent, Db, Ip, Lang, Scanner};

ini_set('display_errors', '0');
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

try {
    $c = SecurityAgent\load_config();
    $db = new Db($c);
    $agent = new Agent($c, $db);
} catch (Throwable $e) {
    error_log('security-agent admin: ' . $e->getMessage());
    http_response_code(500);
    exit('Security Agent cannot start. See the PHP error log.');
}

session_name('sa_admin');
session_set_cookie_params([
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    'httponly' => true, 'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
ini_set('session.use_strict_mode', '1');
session_start();
if (isset($_SESSION['seen']) && $_SESSION['seen'] < time() - 3600) {
    $_SESSION = [];
}
$_SESSION['seen'] = time();
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

$in = static function (array $src, string $k): string {
    return isset($src[$k]) && is_string($src[$k]) ? trim($src[$k]) : '';
};
if (in_array($in($_GET, 'lang'), ['si', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
Lang::$lang = $_SESSION['lang'] ?? $c['language'];

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function t(string $k): string { return h(Lang::t($k)); }
function when($ts): string { return date('Y-m-d H:i', (int) $ts); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
/** A one-button form. */
function button(string $do, string $label, array $values, string $class = ''): string
{
    $out = '<form method="post" class="inline">' . csrf() . '<input type="hidden" name="do" value="' . h($do) . '">';
    foreach ($values as $k => $v) {
        $out .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    }
    return $out . '<button class="small ' . h($class) . '">' . t($label) . '</button></form>';
}

$ip = Ip::client($_SERVER, $c);
$page = in_array($in($_GET, 'p'), ['events', 'ips', 'files'], true) ? $_GET['p'] : 'home';
$loggedIn = isset($_SESSION['admin']) && $db->value('SELECT id FROM {admins} WHERE id = ?', [$_SESSION['admin']]);
$say = static function (string $text, bool $good = false) {
    $_SESSION['flash'] = [$text, $good];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $in($_POST, 'do');
    if (!hash_equals($_SESSION['csrf'], $in($_POST, 'csrf'))) {
        $say(Lang::t('expired'));
    } elseif ($do === 'login' && !$loggedIn) {
        if ($db->hit('admin', Ip::subject($ip), 900) > 10) {
            $say(Lang::t('login_wait'));
        } else {
            $u = $db->one('SELECT * FROM {admins} WHERE username = ?', [Db::clip($in($_POST, 'user'), 60)]);
            // Check some hash even for unknown names, so timing does not reveal which exist.
            $hash = $u ? $u['password_hash'] : password_hash('no such user', PASSWORD_DEFAULT);
            $pass = isset($_POST['pass']) && is_string($_POST['pass']) ? $_POST['pass'] : '';
            if (password_verify($pass, $hash) && $u) {
                session_regenerate_id(true);
                $_SESSION['admin'] = $u['id'];
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
            } else {
                $say(Lang::t('login_bad'));
            }
        }
    } elseif ($loggedIn) {
        $id = (int) $in($_POST, 'id');
        $scanner = new Scanner($c, $db);
        if ($do === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
        } elseif ($do === 'rule') {
            $seconds = ['hour' => 3600, 'day' => 86400, 'month' => 2592000][$in($_POST, 'for')] ?? null;
            $err = $agent->addRule($in($_POST, 'ip'), $in($_POST, 'action'), $in($_POST, 'reason'),
                $seconds ? time() + $seconds : null, $ip);
            $say(Lang::t($err ?? 'ok'), !$err);
        } elseif ($do === 'unrule') {
            $db->run('DELETE FROM {ip_rules} WHERE id = ?', [$id]);
            $say(Lang::t('ok'), true);
        } elseif ($do === 'scan') {
            try {
                $r = $scanner->scanSite();
                $say(sprintf(Lang::t('scan_done'), $r['files'], $r['findings']), true);
            } catch (Throwable $e) {
                error_log('security-agent scan: ' . $e->getMessage());
                $say(Lang::t('scan_failed'));
            }
        } elseif (in_array($do, ['accept', 'quarantine', 'restore'], true)) {
            $ok = $scanner->$do($id);
            $say(Lang::t($ok ? 'ok' : 'failed'), $ok);
        }
    }
    header('Location: ?p=' . $page, true, 303);
    exit;
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$otherLang = Lang::$lang === 'en' ? ['si', 'සිංහල'] : ['en', 'English'];

function events_table(array $rows): void
{
    if (!$rows) {
        echo '<p class="muted">' . t('nothing') . '</p>';
        return;
    }
    echo '<div class="scroll"><table><tr><th>' . t('time') . '<th>IP<th>' . t('type') . '<th>' . t('path') . '<th>' . t('detail') . '<th>' . t('action') . '<th></tr>';
    foreach ($rows as $e) {
        echo '<tr><td class="nowrap">' . when($e['created_at']) . '<td class="nowrap">' . h($e['ip'])
            . '<td>' . t('t_' . $e['type']) . '<br><small>' . h($e['rule']) . '</small>'
            . '<td class="break">' . h($e['method'] . ' ' . $e['path']) . '<td class="break">' . h($e['detail'])
            . '<td>' . t($e['action'] === 'block' ? 'blocked' : 'monitor')
            . '<td>' . button('rule', 'block', ['ip' => $e['subject'], 'action' => 'block', 'reason' => $e['type'], 'for' => ''], 'danger') . '</tr>';
    }
    echo '</table></div>';
}
?>
<!doctype html>
<html lang="<?= h(Lang::$lang) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title><?= t('title') ?></title><link rel="stylesheet" href="style.css"></head>
<body<?= $loggedIn ? '' : ' class="narrow"' ?>>
<header><strong><?= t('title') ?></strong>
<?php if ($loggedIn): ?><nav><?php foreach (['home', 'events', 'ips', 'files'] as $n): ?>
<a href="?p=<?= $n ?>"<?= $page === $n ? ' aria-current="page"' : '' ?>><?= t($n) ?></a>
<?php endforeach ?></nav><?php endif ?>
<span class="right"><a href="?p=<?= h($page) ?>&amp;lang=<?= $otherLang[0] ?>"><?= $otherLang[1] ?></a>
<?= $loggedIn ? button('logout', 'logout', []) : '' ?></span></header>
<main>
<?php if ($flash): ?><p class="notice <?= $flash[1] ? 'good' : 'bad' ?>" role="status"><?= h($flash[0]) ?></p><?php endif ?>

<?php if (!$loggedIn): ?>
<form method="post" class="card"><?= csrf() ?><input type="hidden" name="do" value="login">
<label><?= t('username') ?><input name="user" required autocomplete="username"></label>
<label><?= t('password') ?><input name="pass" type="password" required autocomplete="current-password"></label>
<button><?= t('login') ?></button></form>

<?php elseif ($page === 'home'):
    $day = time() - 86400;
    $stats = [
        ['events_24h', $db->value('SELECT COUNT(*) FROM {events} WHERE created_at > ?', [$day]), 'events'],
        ['spam_24h', $db->value("SELECT COUNT(*) FROM {events} WHERE created_at > ? AND type = 'spam'", [$day]), 'events&type=spam'],
        ['blocked_ips', $db->value("SELECT COUNT(*) FROM {ip_rules} WHERE action = 'block' AND (expires_at IS NULL OR expires_at > ?)", [time()]), 'ips'],
        ['open_findings', $db->value("SELECT COUNT(*) FROM {findings} WHERE status = 'open'"), 'files'],
    ];
    $warn = [];
    if ($c['mode'] !== 'block') { $warn[] = 'mode_monitor'; }
    if (!$db->value("SELECT 1 FROM {counters} WHERE bucket = 'req' AND expires_at > ? LIMIT 1", [$day])) { $warn[] = 'not_attached'; }
    if ((int) $db->getMeta('last_scan') < time() - 172800) { $warn[] = 'no_scan'; }
    if (is_file(dirname(__DIR__) . '/install.php')) { $warn[] = 'delete_install'; }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) && $ip === $_SERVER['REMOTE_ADDR']) { $warn[] = 'proxy'; }
    if ($c['mode'] === 'block'): ?><p class="notice good"><?= t('mode_block') ?></p><?php endif;
    foreach ($warn as $w): ?><p class="notice bad"><?= t($w) ?></p><?php endforeach ?>
<div class="stats"><?php foreach ($stats as $s): ?>
<a class="card" href="?p=<?= h($s[2]) ?>"><b><?= (int) $s[1] ?></b><?= t($s[0]) ?></a><?php endforeach ?></div>
<h2><?= t('top_ips') ?></h2>
<?php $top = $db->all('SELECT subject, COUNT(*) n FROM {events} WHERE created_at > ? GROUP BY subject ORDER BY n DESC LIMIT 5', [time() - 604800]);
    if (!$top): ?><p class="muted"><?= t('nothing') ?></p><?php else: ?>
<div class="scroll"><table><tr><th>IP<th><?= t('count') ?><th></tr><?php foreach ($top as $r): ?>
<tr><td><?= h($r['subject']) ?><td><?= (int) $r['n'] ?><td><?= button('rule', 'block', ['ip' => $r['subject'], 'action' => 'block', 'reason' => '', 'for' => ''], 'danger') ?></tr>
<?php endforeach ?></table></div><?php endif ?>
<h2><?= t('latest') ?></h2>
<?php events_table($db->all('SELECT * FROM {events} ORDER BY id DESC LIMIT 10')) ?>

<?php elseif ($page === 'events'):
    $type = isset(Agent::SCORES[$in($_GET, 'type')]) ? $_GET['type'] : '';
    $before = (int) $in($_GET, 'before') ?: PHP_INT_MAX;
    $rows = $type === ''
        ? $db->all('SELECT * FROM {events} WHERE id < ? ORDER BY id DESC LIMIT 50', [$before])
        : $db->all('SELECT * FROM {events} WHERE id < ? AND type = ? ORDER BY id DESC LIMIT 50', [$before, $type]); ?>
<h1><?= t('events') ?></h1>
<form class="row"><input type="hidden" name="p" value="events">
<label><?= t('type') ?><select name="type"><option value=""><?= t('all') ?></option><?php foreach (Agent::SCORES as $k => $_): ?>
<option value="<?= $k ?>"<?= $k === $type ? ' selected' : '' ?>><?= t("t_$k") ?></option><?php endforeach ?></select></label>
<button><?= t('filter') ?></button></form>
<?php events_table($rows) ?>
<p><?php if ($before !== PHP_INT_MAX): ?><a href="?p=events&amp;type=<?= h($type) ?>"><?= t('newest') ?></a> <?php endif;
    if (count($rows) === 50): ?><a href="?p=events&amp;type=<?= h($type) ?>&amp;before=<?= (int) end($rows)['id'] ?>"><?= t('next') ?></a><?php endif ?></p>

<?php elseif ($page === 'ips'):
    $rows = $db->all('SELECT * FROM {ip_rules} WHERE expires_at IS NULL OR expires_at > ? ORDER BY created_at DESC LIMIT 500', [time()]); ?>
<h1><?= t('ips') ?></h1>
<form method="post" class="card row"><?= csrf() ?><input type="hidden" name="do" value="rule">
<label class="grow"><?= t('ip_label') ?><input name="ip" required></label>
<label><?= t('action') ?><select name="action"><option value="block"><?= t('block') ?></option><option value="allow"><?= t('allow') ?></option></select></label>
<label><?= t('duration') ?><select name="for"><?php foreach (['forever', 'hour', 'day', 'month'] as $d): ?><option value="<?= $d ?>"><?= t($d) ?></option><?php endforeach ?></select></label>
<label class="grow"><?= t('reason') ?><input name="reason" maxlength="200"></label>
<button><?= t('add_rule') ?></button></form>
<?php if (!$rows): ?><p class="muted"><?= t('nothing') ?></p><?php else: ?>
<div class="scroll"><table><tr><th>IP<th><?= t('action') ?><th><?= t('reason') ?><th><?= t('hits') ?><th><?= t('until') ?><th></tr>
<?php foreach ($rows as $r): ?><tr><td class="nowrap"><?= h($r['cidr']) ?><td><?= t($r['action']) ?>
<td class="break"><?= h($r['reason']) ?><td><?= (int) $r['hits'] ?><td class="nowrap"><?= $r['expires_at'] ? when($r['expires_at']) : t('forever') ?>
<td><?= button('unrule', 'remove', ['id' => $r['id']]) ?></tr><?php endforeach ?></table></div><?php endif ?>

<?php else:
    $last = $db->getMeta('last_scan');
    $open = $db->all("SELECT * FROM {findings} WHERE status = 'open' ORDER BY severity, id DESC LIMIT 200");
    $quar = $db->all("SELECT * FROM {findings} WHERE status = 'quarantined' ORDER BY id DESC LIMIT 200"); ?>
<h1><?= t('files') ?></h1>
<p><?= t('last_scan') ?>: <?= $last ? when($last) : t('never') ?> <?= button('scan', 'scan_now', []) ?></p>
<p class="muted"><?= t('quarantine_help') ?></p>
<?php foreach ([[$open, 'open_findings'], [$quar, 'quarantined']] as $set): ?>
<h2><?= t($set[1]) ?></h2>
<?php if (!$set[0]): ?><p class="muted"><?= t('nothing') ?></p><?php else: ?>
<div class="scroll"><table><tr><th><?= t('type') ?><th><?= t('file') ?><th><?= t('rule') ?><th><?= t('time') ?><th></tr>
<?php foreach ($set[0] as $f): ?><tr><td><span class="tag <?= h($f['severity']) ?>"><?= t('s_' . $f['severity']) ?></span>
<td class="break"><?= h($f['path']) ?><td><?= h($f['rule']) ?><td class="nowrap"><?= when($f['created_at']) ?><td class="nowrap"><?php
    if ($f['status'] === 'open') {
        echo button('accept', 'accept', ['id' => $f['id']]);
        echo $f['rule'] === 'file-deleted' ? '' : button('quarantine', 'quarantine', ['id' => $f['id']], 'danger');
    } else {
        echo button('restore', 'restore', ['id' => $f['id']]);
    } ?></tr><?php endforeach ?></table></div><?php endif; endforeach ?>
<?php endif ?>
</main></body></html>
