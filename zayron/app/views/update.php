<?php
use Zayron\{App, Ui, Updater};
use function Zayron\{h, L};
$up = new Updater(dirname(__DIR__, 2));
$backup = $up->backup();
$max = min(Ui::bytes('upload_max_filesize'), Ui::bytes('post_max_size'));
$password = '<label>' . h(L('Your password', 'ඔබේ මුරපදය')) . '<input name="old" type="password" required autocomplete="current-password"></label>';
?>
<h1><?= h(L('System update', 'System update')) ?></h1>
<p><?= h(L('Installed version', 'දැනට ඇති version එක')) ?>: <b><?= h($up->version()) ?></b> · PHP <?= h(PHP_VERSION) ?></p>
<?php if (!App::$c['allow_updates']): ?><p class="notice warn"><?= h(L('Updates are turned off in config.php (allow_updates).', 'config.php හි updates අක්‍රිය කර ඇත (allow_updates).')) ?></p><?php else: ?>
<div class="two">
<form method="post" enctype="multipart/form-data" class="card"><?= Ui::csrf() ?><input type="hidden" name="do" value="update"><h2><?= h(L('Update with a zip file', 'Zip ගොනුවකින් update කරන්න')) ?></h2>
<p><?= h(L('Your settings, customers and database data stay. A backup of the old files is made first.', 'ඔබේ සැකසුම්, පාරිභෝගිකයන් සහ database දත්ත එලෙසම පවතී. මුලින් පැරණි ගොනුවල backup එකක් සාදයි.')) ?></p>
<label><?= h(L('ZAYRON zip file', 'ZAYRON zip ගොනුව')) ?><input name="zip" type="file" accept=".zip" required></label>
<p class="muted"><?= h(L('Largest file this server accepts:', 'මෙම server එක පිළිගන්නා උපරිම ප්‍රමාණය:')) ?> <?= round($max / 1048576) ?> MB</p>
<?= $password ?><p class="notice warn"><?= h(L('Only use a zip you got directly from the ZAYRON developer. It can change the whole system.', 'ZAYRON developer ගෙන් කෙළින්ම ලැබුණු zip එකක් පමණක් භාවිතා කරන්න. එයට මුළු system එකම වෙනස් කළ හැක.')) ?></p>
<button class="slow"><?= h(L('Update now', 'දැන් update කරන්න')) ?></button></form>
<form method="post" class="card"><?= Ui::csrf() ?><input type="hidden" name="do" value="rollback"><h2><?= h(L('Go back', 'පැරණි version එකට යන්න')) ?></h2>
<?php if ($backup): ?><p><?= h(L('Put back version', 'නැවත තබන version එක:')) ?> <b><?= h($backup['from']) ?></b><br><span class="muted"><?= Ui::when($backup['time']) ?></span></p><?= $password ?><button class="slow danger"><?= h(L('Restore the old files', 'පැරණි ගොනු නැවත තබන්න')) ?></button>
<?php else: ?><p class="muted"><?= h(L('A backup appears here after the first update.', 'පළමු update එකෙන් පසු backup එකක් මෙහි පෙන්වයි.')) ?></p><?php endif ?></form></div>
<?php endif ?>
