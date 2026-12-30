<?php
/**
 * Command line only.
 *   php cron.php              scan the site, clean up, send the email summary
 *   php cron.php block IP     block an IP or range
 *   php cron.php unblock IP   remove the rule for an IP or range
 *   php cron.php password USERNAME   set a new dashboard password (read from input)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/src/bootstrap.php';

use SecurityAgent\{Agent, Db, Ip, Scanner};

$c = SecurityAgent\load_config();
$db = new Db($c);
$agent = new Agent($c, $db);
$cmd = $argv[1] ?? 'scan';
$arg = $argv[2] ?? '';

if ($cmd === 'block') {
    $err = $agent->addRule($arg, 'block', 'command line', null, '');
    echo $err ? "Error: $err\n" : "Blocked $arg\n";
    exit($err ? 1 : 0);
}
if ($cmd === 'unblock') {
    $range = Ip::range($arg);
    $n = $range ? $db->run('DELETE FROM {ip_rules} WHERE cidr IN (?, ?)', [$range['cidr'], Ip::subject(explode('/', $arg)[0])])->rowCount() : 0;
    echo $n ? "Removed $arg\n" : "No rule for $arg\n";
    exit($n ? 0 : 1);
}
if ($cmd === 'password') {
    echo 'New password (12+ characters): ';
    $pw = rtrim((string) fgets(STDIN), "\r\n");
    if (strlen($pw) < 12) {
        exit("Too short\n");
    }
    $n = $db->run('UPDATE {admins} SET password_hash = ? WHERE username = ?', [password_hash($pw, PASSWORD_DEFAULT), $arg])->rowCount();
    exit($n ? "Changed\n" : "No such user\n");
}
if ($cmd !== 'scan') {
    fwrite(STDERR, "Unknown command: $cmd\n");
    exit(1);
}

$since = (int) $db->getMeta('last_report');
$now = time();
$r = (new Scanner($c, $db))->scanSite();
$agent->cleanup();
$bans = (int) $db->value("SELECT COUNT(*) FROM {ip_rules} WHERE source = 'auto' AND created_at >= ?", [$since]);
$events = (int) $db->value('SELECT COUNT(*) FROM {events} WHERE created_at >= ?', [$since]);
$text = "Files checked: {$r['files']}\nNew file findings: {$r['findings']}\nNew blocked IPs: $bans\nSecurity events: $events\n";
echo $text;
if ($c['alert_email'] !== '' && ($r['findings'] || $bans)) {
    $rows = $db->all("SELECT rule, path FROM {findings} WHERE status = 'open' ORDER BY severity, id DESC LIMIT 30");
    foreach ($rows as $row) {
        $text .= "\n[{$row['rule']}] {$row['path']}";
    }
    if (!mail($c['alert_email'], 'Security Agent report', $text, 'Content-Type: text/plain; charset=utf-8')) {
        fwrite(STDERR, "The email could not be sent\n");
    }
}
$db->setMeta('last_report', (string) $now);
