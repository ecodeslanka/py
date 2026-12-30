<?php
use Zayron\{Robot, Ui};
use function Zayron\{h, L};
$t = ['register' => L('Create your account', 'ගිණුමක් සාදන්න'), 'forgot' => L('Reset password', 'මුරපදය අලුත් කරන්න'), 'reset' => L('Choose a new password', 'අලුත් මුරපදයක් යොදන්න')];
$page = isset($t[$page]) ? $page : 'login';
?>
<form method="post" class="card auth"><?= Ui::csrf() ?><input type="hidden" name="do" value="<?= $page ?>">
<h1><?= h($t[$page] ?? L('Log in', 'ඇතුල් වන්න')) ?></h1>
<?php if ($page === 'reset'): ?><input type="hidden" name="u" value="<?= h($g('u')) ?>"><input type="hidden" name="k" value="<?= h($g('k')) ?>"><?php endif ?>
<?php if ($page === 'register'): ?><label><?= h(L('Name', 'නම')) ?><input name="name" required maxlength="80" autocomplete="name"></label><?php endif ?>
<?php if ($page !== 'reset'): ?><label>Email<input name="email" type="email" required autocomplete="email"></label><?php endif ?>
<?php if ($page !== 'forgot'): ?><label><?= h($page === 'login' ? L('Password', 'මුරපදය') : L('Password (at least 10 characters)', 'මුරපදය (අවම අකුරු 10)')) ?>
<input name="pass" type="password" required <?= $page === 'login' ? 'autocomplete="current-password"' : 'minlength="10" maxlength="72" autocomplete="new-password"' ?>></label><?php endif ?>
<?php if ($page === 'register'): ?><div class="zayron-robot" data-site="<?= Robot::SELF ?>"></div><script src="robot.php" defer></script><?php endif ?>
<button class="wide"><?= h($page === 'login' ? L('Log in', 'ඇතුල් වන්න') : ($page === 'register' ? L('Create account', 'ගිණුම සාදන්න') : ($page === 'forgot' ? L('Send link', 'Link එක යවන්න') : L('Save', 'සුරකින්න')))) ?></button>
<p class="links"><?php if ($page === 'login'): ?><a href="index.php?p=register"><?= h(L('Create account', 'ගිණුමක් සාදන්න')) ?></a> <a href="index.php?p=forgot"><?= h(L('Forgot password?', 'මුරපදය අමතකද?')) ?></a>
<?php else: ?><a href="index.php?p=login"><?= h(L('Log in', 'ඇතුල් වන්න')) ?></a><?php endif ?></p>
</form>
