<?php
use Zayron\{Ai, App, Ip, Options, Protect, SiteCheck, Sites, Ui};
use function Zayron\{h, L};
$id = $site['id'];
$o = Sites::options($site);
$db = App::$db;
$state = Sites::state($site);
$link = fn (string $t) => "index.php?p=site&amp;id=$id&amp;t=$t";
?>
<div class="title"><h1><?= h($tab === 'overview' ? $site['domain'] : $names[$tab]) ?></h1><?= Ui::state($site) ?></div>

<?php if ($tab === 'overview'):
    $week = time() - 604800;
    $req = $db->one('SELECT COALESCE(SUM(requests), 0) r FROM {daily} WHERE site_id = ? AND day > ?', [$id, gmdate('Y-m-d', $week)]);
    $threats = $db->value('SELECT COUNT(*) FROM {events} WHERE site_id = ? AND created_at > ?', [$id, $week]);
    $bans = $db->value("SELECT COUNT(*) FROM {ip_rules} WHERE site_id = ? AND action = 'block' AND (expires_at IS NULL OR expires_at > ?)", [$id, time()]);
    $open = $db->value("SELECT COUNT(*) FROM {files} WHERE site_id = ? AND status = 'open' AND severity <> 'info'", [$id]); ?>
<?php if ($state === 'offline'): ?><p class="notice warn"><?= h(L('Your site is verified, but the connector is not reporting. Attacks are not being blocked.', 'ඔබේ site එක තහවුරු කර ඇත, නමුත් connector එක සම්බන්ධ වී නැත. ප්‍රහාර අවහිර නොවේ.')) ?> <a href="<?= $link('connect') ?>"><?= h(L('Install it', 'Install කරන්න')) ?></a></p>
<?php elseif ($state === 'monitor'): ?><p class="notice warn"><?= h(L('Attacks are recorded but not blocked.', 'ප්‍රහාර සටහන් වේ, නමුත් අවහිර නොවේ.')) ?> <a href="<?= $link('connect') ?>"><?= h(L('Turn on blocking', 'අවහිර කිරීම සක්‍රිය කරන්න')) ?></a></p><?php endif ?>
<div class="stats">
<a class="card" href="<?= $link('attacks') ?>"><small><?= h(L('Threats, 7 days', 'තර්ජන, දින 7')) ?></small><b><?= number_format($threats) ?></b><small><?= h(L('of', 'මුළු ඉල්ලීම්')) ?> <?= number_format($req['r']) ?> <?= h(L('requests', '')) ?></small></a>
<a class="card" href="<?= $link('ips') ?>"><small><?= h(L('Blocked IPs now', 'දැනට අවහිර IP')) ?></small><b><?= number_format($bans) ?></b><small><?= h(L('automatic and by hand', 'ස්වයංක්‍රීය සහ අතින්')) ?></small></a>
<a class="card" href="<?= $link('check') ?>"><small><?= h(L('Security score', 'ආරක්ෂක ලකුණු')) ?></small><b><?= $site['score'] ?? '–' ?><?= $site['score'] === null ? '' : ' <em>' . Ui::grade($site['score']) . '</em>' ?></b><small><?= Ui::when($site['last_check']) ?></small></a>
<a class="card" href="<?= $link('files') ?>"><small><?= h(L('Suspicious files', 'සැක සහිත ගොනු')) ?></small><b><?= number_format($open) ?></b><small><?= Ui::when($site['last_file_scan']) ?></small></a>
</div>
<?= Ui::chart([$id]) ?>
<h2><?= h(L('Latest events', 'අලුත්ම සිදුවීම්')) ?></h2>
<?= Ui::events($db->all('SELECT * FROM {events} WHERE site_id = ? ORDER BY id DESC LIMIT 8', [$id])) ?>

<?php elseif ($tab === 'attacks'):
    $type = isset(Protect::SCORES[$g('type')]) ? $g('type') : '';
    $before = (int) $g('before') ?: PHP_INT_MAX;
    $rows = $db->all('SELECT * FROM {events} WHERE site_id = ? AND id < ?' . ($type ? ' AND type = ?' : '') . ' ORDER BY id DESC LIMIT 50', $type ? [$id, $before, $type] : [$id, $before]);
    $rep = $db->one("SELECT * FROM {ai_reports} WHERE site_id = ? AND kind = 'attacks' ORDER BY id DESC LIMIT 1", [$id]);
    $r = $rep ? json_decode($rep['report'], true) : null; ?>
<section class="card ai"><div class="title"><h2><?= h(L('AI attack analysis', 'AI ප්‍රහාර විශ්ලේෂණය')) ?></h2><?= $r ? Ui::risk($r['risk']) : '' ?>
<?= Ui::button('ai_attacks', L('Analyse the last 7 days', 'පසුගිය දින 7 විශ්ලේෂණය කරන්න'), [], 'slow') ?></div>
<?php if (!Ai::available()): ?><p class="muted"><?= h(L('AI is not set up on this server yet.', 'මෙම server එකේ AI තවම සකසා නැත.')) ?></p>
<?php elseif (!$r): ?><p class="muted"><?= h(L('The AI reads your recorded events, groups attackers and suggests what to do.', 'AI එක ඔබේ සිදුවීම් කියවා, ප්‍රහාරකයන් හඳුනාගෙන, කළ යුතු දේ යෝජනා කරයි.')) ?></p>
<?php else: ?><p><?= h($r['summary']) ?></p><p class="muted"><?= Ui::when($rep['created_at']) ?></p>
<?php foreach ($r['patterns'] as $x): ?><h3><?= h($x['title']) ?></h3><p><?= h($x['explanation']) ?></p><?php endforeach ?>
<?php if ($r['blocks']): ?><h3><?= h(L('Suggested blocks', 'අවහිර කිරීමට යෝජනා')) ?></h3><ul class="plain"><?php foreach ($r['blocks'] as $x): ?><li><b><?= h($x['ip']) ?></b> <?= h($x['reason']) ?> <?= Ui::button('rule', L('Block 30 days', 'දින 30ක් අවහිර'), ['ip' => $x['ip'], 'action' => 'block', 'reason' => 'AI: ' . $x['reason'], 'for' => 'month', 'source' => 'ai'], 'small danger') ?></li><?php endforeach ?></ul><?php endif ?>
<?php if ($r['false_positives']): ?><h3><?= h(L('Possibly blocked by mistake', 'වැරදීමකින් අවහිර වූවා විය හැක')) ?></h3><ul><?php foreach ($r['false_positives'] as $x): ?><li><?= h($x['what']) ?> – <?= h($x['fix']) ?></li><?php endforeach ?></ul><?php endif ?>
<?php if ($r['advice']): ?><h3><?= h(L('Advice', 'උපදෙස්')) ?></h3><ul><?php foreach ($r['advice'] as $x): ?><li><?= h($x) ?></li><?php endforeach ?></ul><?php endif ?>
<?php endif ?></section>
<form class="row"><input type="hidden" name="p" value="site"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="t" value="attacks">
<label><?= h(L('Type', 'වර්ගය')) ?><select name="type"><option value=""><?= h(L('All', 'සියල්ල')) ?></option><?php foreach (Protect::SCORES as $k => $_): ?><option value="<?= $k ?>"<?= $k === $type ? ' selected' : '' ?>><?= h(Protect::typeName($k)) ?></option><?php endforeach ?></select></label><button><?= h(L('Filter', 'පෙරන්න')) ?></button></form>
<?= Ui::events($rows) ?>
<p class="links"><?php if ($g('before') !== ''): ?><a href="<?= $link('attacks') ?>&amp;type=<?= h($type) ?>"><?= h(L('Newest', 'අලුත්ම ඒවා')) ?></a><?php endif ?>
<?php if (count($rows) === 50): ?><a href="<?= $link('attacks') ?>&amp;type=<?= h($type) ?>&amp;before=<?= end($rows)['id'] ?>"><?= h(L('Older', 'පැරණි ඒවා')) ?></a><?php endif ?></p>

<?php elseif ($tab === 'ips'):
    $rows = $db->all('SELECT * FROM {ip_rules} WHERE site_id = ? AND (expires_at IS NULL OR expires_at > ?) ORDER BY created_at DESC LIMIT 500', [$id, time()]); ?>
<form method="post" class="card row"><?= Ui::csrf() ?><input type="hidden" name="do" value="rule">
<label class="grow"><?= h(L('IP or range, e.g. 203.0.113.0/24', 'IP හෝ පරාසය, උදා: 203.0.113.0/24')) ?><input name="ip" required></label>
<label><?= h(L('Action', 'ක්‍රියාව')) ?><select name="action"><option value="block"><?= h(L('Block', 'අවහිර කරන්න')) ?></option><option value="allow"><?= h(L('Always allow', 'සැමවිට ඉඩ දෙන්න')) ?></option></select></label>
<label><?= h(L('How long', 'කාලය')) ?><select name="for"><option value=""><?= h(L('Forever', 'සදහටම')) ?></option><option value="hour"><?= h(L('1 hour', 'පැය 1')) ?></option><option value="day"><?= h(L('1 day', 'දින 1')) ?></option><option value="month"><?= h(L('30 days', 'දින 30')) ?></option></select></label>
<label class="grow"><?= h(L('Reason', 'හේතුව')) ?><input name="reason" maxlength="200"></label><button><?= h(L('Save', 'සුරකින්න')) ?></button></form>
<p class="muted"><?= h(L('Your own IP is', 'ඔබේ IP එක')) ?> <?= h(App::ip()) ?></p>
<?php if (!$rows): ?><?= Ui::empty() ?><?php else: ?><div class="scroll"><table><thead><tr><th>IP<th><?= h(L('Action', 'ක්‍රියාව')) ?><th><?= h(L('Added by', 'එකතු කළේ')) ?><th><?= h(L('Reason', 'හේතුව')) ?><th><?= h(L('Until', 'කල් ඉකුත් වීම')) ?><th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="nowrap"><?= h($r['cidr']) ?><td><?= h($r['action'] === 'allow' ? L('Allowed', 'ඉඩ දී ඇත') : L('Blocked', 'අවහිරයි')) ?><td><?= h(['manual' => L('You', 'ඔබ'), 'auto' => L('Automatic', 'ස්වයංක්‍රීය'), 'ai' => L('AI suggestion', 'AI යෝජනාව')][$r['source']]) ?><td class="break"><?= h($r['reason']) ?>
<td class="nowrap"><?= $r['expires_at'] ? Ui::when($r['expires_at']) : h(L('Forever', 'සදහටම')) ?><td><?= Ui::button('unrule', L('Remove', 'ඉවත් කරන්න'), ['rule' => $r['id']]) ?></tr><?php endforeach ?></tbody></table></div><?php endif ?>

<?php elseif ($tab === 'check'):
    $c = $db->one('SELECT * FROM {checks} WHERE site_id = ? ORDER BY id DESC LIMIT 1', [$id]);
    $rep = $db->one("SELECT * FROM {ai_reports} WHERE site_id = ? AND kind = 'site' ORDER BY id DESC LIMIT 1", [$id]);
    $r = $rep ? json_decode($rep['report'], true) : null; ?>
<div class="card row between"><div><?php if ($c): ?><b class="score"><?= $c['score'] ?><small>/100</small> <em><?= Ui::grade($c['score']) ?></em></b><div class="muted"><?= Ui::when($c['created_at']) ?></div><?php else: ?><p><?= h(L('Check your website from outside, like an attacker would see it.', 'ප්‍රහාරකයෙක් දකින ආකාරයටම ඔබේ site එක පිටතින් පරීක්ෂා කරන්න.')) ?></p><?php endif ?></div>
<?= Ui::button('check', L('Check now', 'දැන් පරීක්ෂා කරන්න'), [], 'slow') ?></div>
<?php if (!Ai::available()): ?><p class="notice warn"><?= h(L('AI is not set up on this server yet, so only the automatic checks run.', 'මෙම server එකේ AI තවම සකසා නැත. ස්වයංක්‍රීය පරීක්ෂාව පමණක් ක්‍රියා කරයි.')) ?></p><?php endif ?>
<?php if ($r): ?><section class="card ai"><div class="title"><h2><?= h(L('AI report', 'AI වාර්තාව')) ?></h2><?= Ui::risk($r['risk']) ?></div><p><?= h($r['summary']) ?></p><p class="muted"><?= Ui::when($rep['created_at']) ?></p>
<?php if ($r['page_threats']): ?><h3><?= h(L('Suspicious on your page', 'ඔබේ පිටුවේ සැක සහිත දේ')) ?></h3><ul><?php foreach ($r['page_threats'] as $x): ?><li><b><?= h($x['title']) ?></b> <code><?= h($x['evidence']) ?></code></li><?php endforeach ?></ul><?php endif ?>
<ol class="todo"><?php foreach ($r['actions'] as $x): ?><li><b><?= h($x['title']) ?></b> <span class="pill <?= ['now' => 'bad', 'soon' => 'warn', 'later' => 'good'][$x['priority']] ?>"><?= h(['now' => L('Now', 'දැන්ම'), 'soon' => L('Soon', 'ඉක්මනින්'), 'later' => L('Later', 'පසුව')][$x['priority']]) ?></span><p><?= h($x['why']) ?></p><p class="pre"><?= h($x['steps']) ?></p></li><?php endforeach ?></ol></section><?php endif ?>
<?php if ($c): $all = json_decode($c['findings'], true); uasort($all, fn ($a, $b) => (int) $a['ok'] <=> (int) $b['ok']); ?>
<h2><?= h(L('All checks', 'සියලු පරීක්ෂා')) ?></h2><ul class="checks"><?php foreach ($all as $k => $x): $cat = SiteCheck::catalog()[$k]; ?>
<li class="<?= $x['ok'] ? 'pass' : 'fail' ?>"><b><?= h(L($cat[1], $cat[2])) ?></b> <span class="pill <?= $x['ok'] ? 'good' : 'bad' ?>"><?= h($x['ok'] ? L('OK', 'හරි') : L('Fix', 'හදන්න')) ?></span>
<?php if (!$x['ok']): ?><p><?= h(L($cat[3], $cat[4])) ?></p><?php endif ?><?php if ($x['note'] !== ''): ?><p class="muted break"><?= h($x['note']) ?></p><?php endif ?></li><?php endforeach ?></ul><?php endif ?>

<?php elseif ($tab === 'files'):
    $rows = $db->all("SELECT * FROM {files} WHERE site_id = ? AND status = 'open' ORDER BY severity, id DESC LIMIT 300", [$id]); ?>
<div class="card row between"><div><b><?= number_format($site['files_checked']) ?></b> <?= h(L('files checked', 'ගොනු පරීක්ෂා කළා')) ?><div class="muted"><?= h(L('Last scan', 'අවසන් පරීක්ෂාව')) ?>: <?= Ui::when($site['last_file_scan']) ?></div></div>
<?= $site['scan_requested'] ? '<span class="pill warn">' . h(L('Scan requested', 'පරීක්ෂාව ඉල්ලා ඇත')) . '</span>' : Ui::button('filescan', L('Scan now', 'දැන් පරීක්ෂා කරන්න'), [], '') ?></div>
<p class="muted"><?= h(L('Delete dangerous files on your hosting, or mark them safe if you know them. For a daily scan add this cron job on your hosting:', 'භයානක ගොනු ඔබේ hosting එකෙන් මකන්න. ඔබ දන්නා ගොනු නම් "ආරක්ෂිතයි" කරන්න. දිනපතා පරීක්ෂාවට මෙම cron job එක එකතු කරන්න:')) ?></p>
<?= Ui::code('0 3 * * * php /home/USER/public_html/zayron/scan.php') ?>
<?php if (!$rows): ?><?= Ui::empty(L('No suspicious files.', 'සැක සහිත ගොනු නැත.')) ?><?php else: ?>
<?php if (in_array('info', array_column($rows, 'severity'), true)): ?><p><?= Ui::button('accept', L('Mark all changes as mine', 'සියලු වෙනස්කම් මගේ බව තහවුරු කරන්න'), ['file' => 0, 'all' => 'info']) ?></p><?php endif ?>
<div class="scroll"><table><thead><tr><th><?= h(L('Level', 'මට්ටම')) ?><th><?= h(L('File', 'ගොනුව')) ?><th><?= h(L('Finding', 'හමු වූ දේ')) ?><th><?= h(L('Time', 'වේලාව')) ?><th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><span class="pill <?= ['high' => 'bad', 'medium' => 'warn', 'info' => ''][$r['severity']] ?>"><?= h(['high' => L('Dangerous', 'භයානකයි'), 'medium' => L('Suspicious', 'සැක සහිතයි'), 'info' => L('Change', 'වෙනසක්')][$r['severity']]) ?></span><td class="break"><?= h($r['path']) ?><td><?= h($r['rule']) ?><td class="nowrap"><?= Ui::when($r['created_at']) ?><td><?= Ui::button('accept', L('Safe', 'ආරක්ෂිතයි'), ['file' => $r['id']]) ?></tr><?php endforeach ?></tbody></table></div><?php endif ?>

<?php elseif ($tab === 'robots'):
    $d = $db->one('SELECT COALESCE(SUM(robots_ok), 0) ok, COALESCE(SUM(robots_bad), 0) bad FROM {daily} WHERE site_id = ? AND day > ?', [$id, gmdate('Y-m-d', time() - 2592000)]); ?>
<form method="post" class="card"><?= Ui::csrf() ?><input type="hidden" name="do" value="bots">
<?= Ui::check('under_attack', $o['under_attack'], L('Under attack mode', 'ප්‍රහාර අවස්ථාව (Under attack)'), L('Every new visitor passes an automatic browser check for a few seconds. Google and Bing still get in. Use it during an attack.', 'සෑම අලුත් අමුත්තෙකුගේම browser එක තත්පර කිහිපයක් ස්වයංක්‍රීයව පරීක්ෂා වේ. Google සහ Bing වලට බාධාවක් නැත. ප්‍රහාරයක් අතරතුර භාවිතා කරන්න.')) ?>
<?= Ui::check('block_ai_bots', $o['block_ai_bots'], L('Block AI crawlers', 'AI crawlers අවහිර කරන්න'), 'GPTBot, ClaudeBot, CCBot, PerplexityBot, Bytespider …') ?>
<?= Ui::check('block_tools', $o['block_tools'], L('Block simple bots', 'සරල robots අවහිර කරන්න'), L('curl, Python scripts and headless browsers. Leave off if your own apps or payment services call your site.', 'curl, Python scripts, headless browsers. ඔබේ apps හෝ payment services site එකට සම්බන්ධ වේ නම් අක්‍රියව තබන්න.')) ?>
<button><?= h(L('Save', 'සුරකින්න')) ?></button></form>
<section class="card"><h2><?= h(L('“I am not a robot” for your forms', 'ඔබේ forms සඳහා “මම robot කෙනෙක් නොවේ”')) ?></h2>
<p class="muted"><?= h(L('Last 30 days', 'පසුගිය දින 30')) ?>: <?= number_format($d['ok']) ?> <?= h(L('passed', 'සමත්')) ?>, <?= number_format($d['bad']) ?> <?= h(L('robots stopped', 'robots නැවැත්වූවා')) ?></p>
<div class="zayron-robot" data-site="<?= h(Zayron\Robot::SELF) ?>"></div><script src="robot.php" defer></script>
<h3>1. <?= h(L('Inside your form', 'ඔබේ form එක ඇතුළේ')) ?></h3><?= Ui::code("<form method=\"post\">\n  ...\n  <?= zayron_robot_widget() ?>\n  <?= zayron_form_fields() ?>\n</form>") ?>
<h3>2. <?= h(L('Where the form is received', 'Form එක ලැබෙන තැන')) ?></h3><?= Ui::code("if (!zayron_robot_ok() || zayron_is_spam()) {\n    exit('Blocked');\n}") ?></section>

<?php elseif ($tab === 'badge'):
    $tag = fn (string $side) => '<script src="' . App::$c['base_url'] . '/badge.js" data-site="' . $site['public_id'] . "\" data-position=\"$side\" async></script>"; ?>
<div class="two"><section class="card"><h2><?= h(L('Show it on your website', 'ඔබේ site එකේ පෙන්වන්න')) ?></h2>
<p><?= h(L('Paste this before </body>. The logo appears at the side of every page.', 'මෙය </body> ට පෙර දමන්න. සෑම පිටුවකම පැත්තේ logo එක පෙන්වයි.')) ?></p>
<h3><?= h(L('Right side', 'දකුණු පැත්ත')) ?></h3><?= Ui::code($tag('right')) ?><h3><?= h(L('Left side', 'වම් පැත්ත')) ?></h3><?= Ui::code($tag('left')) ?>
<p class="muted"><?= h(L('It says “Secured by” while the connector is blocking attacks, and “Verified by” (or “Approved by”, if the admin skipped verification) otherwise. It only works on your own domain.', 'Connector එක ප්‍රහාර අවහිර කරන විට “Secured by” ලෙසත්, නැතිනම් “Verified by” (admin අනුමත කළ site නම් “Approved by”) ලෙසත් පෙන්වයි. ඔබේ domain එකේ පමණක් ක්‍රියා කරයි.')) ?></p></section>
<section class="card"><h2><?= h(L('Preview', 'පෙනෙන හැටි')) ?></h2><div class="demo"><i></i><i></i><i></i><span><?= $state === 'active' ? 'Secured by' : ($site['verify_method'] === 'admin' ? 'Approved by' : 'Verified by') ?><img src="assets/logo-small.webp" alt="ZAYRON LK" width="220" height="183"></span></div>
<p><a href="site.php?id=<?= h($site['public_id']) ?>" target="_blank"><?= h(L('Open the public security page', 'ප්‍රසිද්ධ ආරක්ෂක පිටුව බලන්න')) ?></a></p>
<form method="post"><?= Ui::csrf() ?><input type="hidden" name="do" value="public"><?= Ui::check('public_details', (bool) $site['public_details'], L('Show grade and numbers', 'ශ්‍රේණිය සහ ගණන් පෙන්වන්න'), L('Problems found on your site are never shown publicly.', 'ඔබේ site එකේ ගැටලු කිසිවිට ප්‍රසිද්ධියේ පෙන්වන්නේ නැත.')) ?><button><?= h(L('Save', 'සුරකින්න')) ?></button></form></section></div>

<?php else: ?>
<?php if (!$site['verified_at']): $text = Sites::verifyText($site); ?>
<p><?= h(L('Prove that this website is yours. Choose one way, then press Verify.', 'මෙම වෙබ් අඩවිය ඔබේ බව තහවුරු කරන්න. එක ක්‍රමයක් තෝරා “තහවුරු කරන්න” ඔබන්න.')) ?></p>
<div class="three">
<section class="card"><h2>1. Meta tag</h2><p><?= h(L('Put this inside <head> of your home page.', 'ඔබේ මුල් පිටුවේ <head> ඇතුළේ මෙය දමන්න.')) ?></p><?= Ui::code('<meta name="zayron-verify" content="' . $site['verify_token'] . '">') ?><?= Ui::button('verify', L('Verify', 'තහවුරු කරන්න'), ['method' => 'meta'], 'slow') ?></section>
<section class="card"><h2>2. <?= h(L('File', 'ගොනුවක්')) ?></h2><p><?= h(L('Upload a text file with this name and content to the main folder.', 'මෙම නමින් සහ අන්තර්ගතයෙන් text ගොනුවක් ප්‍රධාන folder එකට upload කරන්න.')) ?></p><?= Ui::code("zayron-{$site['verify_token']}.txt") ?><?= Ui::code($text) ?><?= Ui::button('verify', L('Verify', 'තහවුරු කරන්න'), ['method' => 'file'], 'slow') ?></section>
<section class="card"><h2>3. DNS TXT</h2><p><?= h(L('Add a TXT record to', 'TXT record එකක් එකතු කරන්න:')) ?> <b><?= h($site['domain']) ?></b></p><?= Ui::code($text) ?><?= Ui::button('verify', L('Verify', 'තහවුරු කරන්න'), ['method' => 'dns'], 'slow') ?></section></div>
<?php else: ?>
<?php if ($site['verify_method'] === 'admin'): ?><p class="notice warn"><?= h(L('This website was approved by the admin without ownership verification.', 'මෙම වෙබ් අඩවිය හිමිකම තහවුරු කිරීමකින් තොරව admin විසින් අනුමත කර ඇත.')) ?></p><?php endif ?>
<section class="card"><h2><?= h(L('Install the protection', 'ආරක්ෂාව install කරන්න')) ?></h2>
<ol class="steps list"><li><?= h(L('Download your connector. It contains your secret key.', 'ඔබේ connector එක download කරන්න. එහි ඔබේ රහස් key එක ඇත.')) ?> <?= Ui::button('zip', L('Download connector', 'Connector එක download කරන්න'), [], '') ?></li>
<li><?= h(L('Unzip it and upload the “zayron” folder to public_html.', 'Unzip කර “zayron” folder එක public_html වෙත upload කරන්න.')) ?></li>
<li><?= h(L('PHP site: make this the first line of index.php.', 'PHP site: index.php හි පළමු පේළිය ලෙස මෙය දමන්න.')) ?><?= Ui::code("<?php require_once __DIR__ . '/zayron/agent.php'; ?>") ?>
<?= h(L('WordPress and other sites with many PHP files: put this in a file named .user.ini in public_html instead.', 'WordPress සහ PHP ගොනු ගොඩක් ඇති sites: ඒ වෙනුවට public_html හි .user.ini ගොනුවක මෙය දමන්න.')) ?><?= Ui::code('auto_prepend_file = /home/USER/public_html/zayron/agent.php') ?></li>
<li><?= h(L('Open your site once. The status here changes to Protected.', 'ඔබේ site එක වරක් විවෘත කරන්න. මෙහි තත්ත්වය “ආරක්ෂිතයි” ලෙස වෙනස් වේ.')) ?></li></ol>
<p class="muted"><?= h(L('Last contact', 'අවසන් සම්බන්ධතාව')) ?>: <?= Ui::when($site['last_seen']) ?></p></section>
<form method="post" class="card"><?= Ui::csrf() ?><input type="hidden" name="do" value="settings"><h2><?= h(L('Protection settings', 'ආරක්ෂක සැකසුම්')) ?></h2>
<label><?= h(L('Mode', 'ක්‍රමය')) ?><select name="mode"><option value="block"><?= h(L('Block attacks', 'ප්‍රහාර අවහිර කරන්න')) ?></option><option value="monitor"<?= $o['mode'] === 'monitor' ? ' selected' : '' ?>><?= h(L('Only record (safe for the first days)', 'සටහන් කිරීම පමණයි (පළමු දිනවලට සුදුසුයි)')) ?></option></select></label>
<?= Ui::check('spam_check', $o['spam_check'], L('Check every form for spam', 'සෑම form එකක්ම ස්පෑම් සඳහා පරීක්ෂා කරන්න'), L('Links, spam words, repeated messages', 'Links, spam වචන, නැවත නැවත එන පණිවිඩ')) ?>
<?= Ui::check('ai_review', $o['ai_review'], L('AI review of unclear requests', 'අපැහැදිලි ඉල්ලීම් AI මගින් පරීක්ෂා කරන්න'), L('Finds new kinds of attacks. Samples of what visitors typed are sent to the AI service (Anthropic), with emails and long numbers removed. Mention this in your privacy policy.', 'අලුත් වර්ගයේ ප්‍රහාර හඳුනාගනී. අමුත්තන් type කළ දේවල කොටස් AI සේවාවට (Anthropic) යවනු ලැබේ; emails සහ දිගු අංක ඉවත් කෙරේ. ඔබේ privacy policy එකේ සඳහන් කරන්න.')) ?>
<?= Ui::check('security_headers', $o['security_headers'], L('Add security headers', 'ආරක්ෂක headers එකතු කරන්න'), 'X-Frame-Options, X-Content-Type-Options, Referrer-Policy') ?>
<label><?= h(L('Requests allowed per minute from one address', 'එක IP එකකින් විනාඩියකට ඉඩ දෙන ඉල්ලීම්')) ?><input name="rate_limit" type="number" min="20" max="5000" value="<?= $o['rate_limit'] ?>"></label>
<details><summary><?= h(L('Exceptions and lists (one per line)', 'ව්‍යතිරේක සහ ලැයිස්තු (පේළියකට එකක්)')) ?></summary><div class="two">
<?php foreach (['exclude_paths' => L('Paths not checked, e.g. /wp-admin/', 'පරීක්ෂා නොකරන paths, උදා: /wp-admin/'), 'exclude_fields' => L('Form fields that may contain HTML', 'HTML තිබිය හැකි form fields'), 'login_paths' => L('Login pages', 'Login පිටු'), 'trusted_proxies' => L('Your own proxy IPs (Cloudflare is known)', 'ඔබේ proxy IP (Cloudflare දන්නවා)'), 'spam_words' => L('Spam words', 'Spam වචන')] as $k => $t): ?>
<label><?= h($t) ?><textarea name="<?= $k ?>" rows="4"><?= h(implode("\n", $o[$k])) ?></textarea></label><?php endforeach ?></div></details>
<button><?= h(L('Save', 'සුරකින්න')) ?></button></form>
<section class="card"><h2><?= h(L('Secret key', 'රහස් key එක')) ?></h2><p><?= h(L('If your key leaked, make a new one and upload the new connector.', 'Key එක වෙන කෙනෙකුට ලැබුණා නම් අලුත් එකක් සාදා නව connector එක upload කරන්න.')) ?></p><?= Ui::button('newkey', L('Make a new key', 'අලුත් key එකක් සාදන්න'), [], 'danger') ?></section>
<?php endif ?>
<form method="post" class="card row"><?= Ui::csrf() ?><input type="hidden" name="do" value="delete"><label class="grow"><?= h(L('Remove this website and all its data. Type the domain to confirm:', 'මෙම වෙබ් අඩවිය සහ සියලු දත්ත ඉවත් කරන්න. තහවුරු කිරීමට domain එක type කරන්න:')) ?><input name="confirm" autocomplete="off"></label><button class="danger"><?= h(L('Remove website', 'ඉවත් කරන්න')) ?></button></form>
<?php endif ?>
