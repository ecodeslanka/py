<?php
use Zayron\{App, Ui};
use function Zayron\{h, L};

$q = $_GET;
unset($q['lang']);
$other = App::$lang === 'en' ? 'si' : 'en';
$langLink = 'index.php?' . http_build_query(array_filter($q, 'is_string') + ['lang' => $other]);
$names = ['overview' => L('Overview', 'සාරාංශය'), 'attacks' => L('Attacks and AI', 'ප්‍රහාර සහ AI'), 'ips' => L('IP blocking', 'IP අවහිර කිරීම'),
    'check' => L('AI site check', 'AI site පරීක්ෂාව'), 'files' => L('Files and viruses', 'ගොනු සහ වයිරස්'), 'robots' => L('Robot protection', 'Robot ආරක්ෂාව'),
    'badge' => L('Security badge', 'ආරක්ෂක badge එක'), 'connect' => L('Setup and settings', 'සැකසුම්')];
?>
<!doctype html>
<html lang="<?= App::$lang ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($site ? $site['domain'] . ' – ZAYRON' : L('ZAYRON – Website security', 'ZAYRON – වෙබ් අඩවි ආරක්ෂාව')) ?></title>
<link rel="icon" href="assets/icon.png"><link rel="stylesheet" href="assets/style.css"><script src="assets/app.js" defer></script>
</head>
<body class="<?= $user && $view !== 'home' ? 'app' : 'public' ?>">
<?php if ($user && $view !== 'home'): ?>
<aside>
  <a class="brand" href="index.php?p=sites"><img src="assets/logo.png" alt="ZAYRON LK" width="640" height="534"></a>
  <nav>
    <a href="index.php?p=sites"<?= $page === 'sites' ? ' aria-current="page"' : '' ?>><?= h(L('My websites', 'මගේ වෙබ් අඩවි')) ?></a>
    <?php if ($site): ?><p><?= h($site['domain']) ?></p>
      <?php foreach ($site['verified_at'] ? $tabs : ['connect'] as $n): ?>
      <a class="sub" href="index.php?p=site&amp;id=<?= $site['id'] ?>&amp;t=<?= $n ?>"<?= $tab === $n ? ' aria-current="page"' : '' ?>><?= h($names[$n]) ?></a>
      <?php endforeach ?><hr>
    <?php endif ?>
    <a href="index.php?p=account"<?= $page === 'account' ? ' aria-current="page"' : '' ?>><?= h(L('Account', 'ගිණුම')) ?></a>
    <?php if ($user['is_admin']): ?><a href="index.php?p=admin"<?= $page === 'admin' ? ' aria-current="page"' : '' ?>><?= h(L('Customers', 'පාරිභෝගිකයන්')) ?></a>
    <a href="index.php?p=update"<?= $page === 'update' ? ' aria-current="page"' : '' ?>><?= h(L('System update', 'System update')) ?></a><?php endif ?>
  </nav>
</aside>
<?php endif ?>
<div class="page">
<header>
  <?php if (!$user || $view === 'home'): ?><a class="brand" href="index.php?p=home"><img src="assets/logo.png" alt="ZAYRON LK" width="640" height="534"></a><?php else: ?><span></span><?php endif ?>
  <div class="actions">
    <a href="<?= h($langLink) ?>" lang="<?= $other ?>"><?= $other === 'si' ? 'සිංහල' : 'English' ?></a>
    <?php if ($user): ?>
      <?= $view === 'home' ? '<a class="btn" href="index.php?p=sites">Dashboard</a>' : '<span class="muted who">' . h($user['name']) . '</span>' . Ui::button('logout', L('Log out', 'ඉවත් වන්න')) ?>
    <?php else: ?>
      <a href="index.php?p=login"><?= h(L('Log in', 'ඇතුල් වන්න')) ?></a>
      <?php if (App::$c['allow_registration']): ?><a class="btn" href="index.php?p=register"><?= h(L('Start free', 'නොමිලේ අරඹන්න')) ?></a><?php endif ?>
    <?php endif ?>
  </div>
</header>
<main>
<?php if ($flash): ?><p class="notice <?= $flash[1] ? 'good' : 'bad' ?>" role="status"><?= h($flash[0]) ?></p><?php endif ?>
<?php require __DIR__ . "/$view.php" ?>
</main>
</div>
</body></html>
