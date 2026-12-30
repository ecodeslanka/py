<?php
use Zayron\{App, Ui};
use function Zayron\{h, L};
$p = App::$c['plans'][$user['plan']] ?? ['sites' => 0, 'ai' => 0];
?>
<h1><?= h(L('Account', 'ගිණුම')) ?></h1>
<div class="two"><section class="card"><h2><?= h($user['name']) ?></h2><p><?= h($user['email']) ?></p><p><b><?= h(ucfirst($user['plan'])) ?></b>: <?= $p['sites'] ?> <?= h(L('website(s)', 'වෙබ් අඩවි')) ?>, <?= $p['ai'] ?> <?= h(L('AI reports a day', 'දිනකට AI වාර්තා')) ?></p></section>
<form method="post" class="card"><?= Ui::csrf() ?><input type="hidden" name="do" value="password"><h2><?= h(L('Change password', 'මුරපදය වෙනස් කරන්න')) ?></h2>
<label><?= h(L('Current password', 'දැනට ඇති මුරපදය')) ?><input name="old" type="password" required autocomplete="current-password"></label>
<label><?= h(L('New password (at least 10 characters)', 'අලුත් මුරපදය (අවම අකුරු 10)')) ?><input name="pass" type="password" required minlength="10" maxlength="72" autocomplete="new-password"></label><button><?= h(L('Save', 'සුරකින්න')) ?></button></form></div>
