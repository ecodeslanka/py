<?php
/** Public security page that opens from the badge. Never shows weaknesses, only what is confirmed. */
require __DIR__ . '/app/bootstrap.php';

use Zayron\{App, Sites, Ui};
use function Zayron\{h, L};

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
$site = null;
try {
    App::boot();
    $id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
    App::$lang = in_array($_GET['lang'] ?? '', ['si', 'en'], true) ? $_GET['lang'] : App::$lang;
    $site = Sites::byPublicId($id);
} catch (Throwable $e) {
    error_log('zayron: ' . $e->getMessage());
    http_response_code(500);
    exit('Not available');
}
if (!$site) {
    http_response_code(404);
}
$other = App::$lang === 'en' ? 'si' : 'en';
if ($site) {
    $state = Sites::state($site);
    $o = Sites::options($site);
    $on = $state === 'active';
    $proved = $site['verify_method'] !== 'admin';
    $check = App::$db->one('SELECT * FROM {checks} WHERE site_id = ? AND created_at > ? ORDER BY id DESC LIMIT 1', [$site['id'], time() - 2592000]);
    $f = $check ? json_decode($check['findings'], true) : [];
    $blocked = App::$db->value("SELECT COUNT(*) FROM {events} WHERE site_id = ? AND action = 'block' AND created_at > ?", [$site['id'], time() - 2592000]);
    $clean = $site['last_file_scan'] > time() - 7 * 86400 && !App::$db->value("SELECT 1 FROM {files} WHERE site_id = ? AND status = 'open' AND severity = 'high' LIMIT 1", [$site['id']]);
    // Only what is true right now is listed.
    $items = array_filter([
        [!$proved, L('Approved by the ZAYRON team', 'ZAYRON කණ්ඩායම විසින් අනුමත කර ඇත'), L('Added by the administrator. Ownership was not checked automatically.', 'Administrator විසින් එකතු කරන ලදී. හිමිකම ස්වයංක්‍රීයව පරීක්ෂා කර නැත.')],
        [$proved, L('Website owner verified', 'වෙබ් අඩවියේ හිමිකරු තහවුරු කර ඇත'), L('The owner proved control of this domain.', 'මෙම domain එක පාලනය කරන බව හිමිකරු ඔප්පු කර ඇත.')],
        [$on, L('Attack protection is on', 'ප්‍රහාර ආරක්ෂාව සක්‍රියයි'), L('Harmful requests and attackers’ addresses are blocked.', 'හානිකර ඉල්ලීම් සහ ප්‍රහාරකයන්ගේ IP අවහිර කෙරේ.')],
        [$on && $o['spam_check'], L('Spam protection is on', 'ස්පෑම් ආරක්ෂාව සක්‍රියයි'), L('Forms are checked for spam.', 'Forms ස්පෑම් සඳහා පරීක්ෂා කෙරේ.')],
        [$on && ($o['block_ai_bots'] || $o['block_tools'] || $o['under_attack']), L('Extra robot protection is on', 'අමතර robot ආරක්ෂාව සක්‍රියයි'), L('Unwanted robots are stopped.', 'අනවශ්‍ය robots නවත්වනු ලැබේ.')],
        [!empty($f['https']['ok']), L('Encrypted connection (HTTPS)', 'සංකේතනය කළ සම්බන්ධතාව (HTTPS)'), L('The certificate was valid at the last check.', 'අවසන් පරීක්ෂාවේදී සහතිකය වලංගු විය.')],
        [!empty($f['malware']['ok']), L('No malware signs on the home page', 'මුල් පිටුවේ malware ලකුණු නැත'), L('At the last check.', 'අවසන් පරීක්ෂාවේදී.')],
        [$clean, L('Files scanned this week', 'මෙම සතියේ ගොනු පරීක්ෂා කර ඇත'), L('No dangerous files are open.', 'විසඳා නොමැති භයානක ගොනු නැත.')],
    ], fn ($i) => $i[0]);
}
?>
<!doctype html>
<html lang="<?= App::$lang ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(($site ? $site['domain'] . ' – ' : '') . 'ZAYRON') ?></title><link rel="icon" href="assets/icon.png"><link rel="stylesheet" href="assets/style.css"></head>
<body class="public seal"><div class="page"><header><a class="brand" href="index.php?p=home"><img src="assets/logo.png" alt="ZAYRON LK" width="640" height="534"></a>
<div class="actions"><a href="site.php?id=<?= h($id) ?>&amp;lang=<?= $other ?>" lang="<?= $other ?>"><?= $other === 'si' ? 'සිංහල' : 'English' ?></a></div></header><main>
<?php if (!$site): ?><section class="card"><h1><?= h(L('Not verified by ZAYRON', 'ZAYRON මගින් තහවුරු කර නැත')) ?></h1><p><?= h(L('We do not protect a website with this code. Do not trust a badge that leads here.', 'මෙම කේතය සහිත වෙබ් අඩවියක් අප ආරක්ෂා නොකරයි. මෙතැනට යොමු වන badge එකක් විශ්වාස නොකරන්න.')) ?></p></section>
<?php else: ?>
<section class="card verdict <?= $on ? 'on' : '' ?>"><p><?= h($on ? L('Secured by ZAYRON', 'ZAYRON මගින් ආරක්ෂිතයි') : ($proved ? L('Verified by ZAYRON. Live protection is not running now.', 'ZAYRON මගින් තහවුරු කර ඇත. සජීවී ආරක්ෂාව දැනට ක්‍රියාත්මක නැත.') : L('Approved by ZAYRON. Live protection is not running now.', 'ZAYRON මගින් අනුමත කර ඇත. සජීවී ආරක්ෂාව දැනට ක්‍රියාත්මක නැත.'))) ?></p>
<h1><?= h($site['domain']) ?></h1><p class="muted"><?= h(L('Check that the address in your browser is the same.', 'ඔබේ browser එකේ ලිපිනය මෙයම දැයි බලන්න.')) ?></p></section>
<?php if ($site['public_details']): ?><div class="stats"><div class="card"><small><?= h(L('Threats blocked, 30 days', 'අවහිර කළ තර්ජන, දින 30')) ?></small><b><?= number_format($blocked) ?></b></div>
<?php if ($check): ?><div class="card"><small><?= h(L('Security grade', 'ආරක්ෂක ශ්‍රේණිය')) ?></small><b><?= Ui::grade($check['score']) ?></b></div><?php endif ?>
<div class="card"><small><?= h($proved ? L('Verified since', 'තහවුරු කළ දිනය') : L('Approved since', 'අනුමත කළ දිනය')) ?></small><b class="date"><?= gmdate('Y-m-d', $site['verified_at']) ?></b></div></div><?php endif ?>
<section class="card"><h2><?= h(L('Confirmed security', 'තහවුරු කළ ආරක්ෂාව')) ?></h2><ul class="checks"><?php foreach ($items as $i): ?><li class="pass"><b><?= h($i[1]) ?></b><p><?= h($i[2]) ?></p></li><?php endforeach ?></ul>
<?php if ($check): ?><p class="muted"><?= h(L('Last check', 'අවසන් පරීක්ෂාව')) ?>: <?= Ui::when($check['created_at']) ?></p><?php endif ?></section>
<p class="muted"><?= h(L('No service can promise complete security. Never share passwords or card PINs in a chat or email.', 'කිසිදු සේවාවකට 100% ආරක්ෂාවක් පොරොන්දු විය නොහැක. මුරපද හෝ card PIN chat හෝ email මගින් ලබා නොදෙන්න.')) ?></p>
<p><a class="btn" href="index.php?p=home"><?= h(L('Protect your own website', 'ඔබේ site එකත් ආරක්ෂා කරන්න')) ?></a></p>
<?php endif ?></main></div></body></html>
