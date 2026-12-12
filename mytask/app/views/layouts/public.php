<!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'en') ?>"><head><?php include __DIR__ . '/head.php'; ?>
<title><?= e(($title ?? 'Smarter bookings') . ' · MyTask') ?></title>
<meta name="description" content="<?= e($description ?? 'MyTask – Book • Manage • Stay on Track. Online booking and business management for salons and photography studios.') ?>"></head>
<body>
<header class="site-header"><div class="wrap">
  <a href="<?= url('/') ?>"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask – Book, Manage, Stay on Track"></a>
  <nav>
    <a href="<?= url('/pricing') ?>">Pricing</a><a class="hide-m" href="<?= url('/help') ?>">Help</a>
    <?php if (current_user()): ?><a class="btn btn-primary btn-sm" href="<?= url(is_super_admin() && !val('SELECT COUNT(*) FROM tenant_users WHERE user_id=?', [current_user()['id']]) ? '/admin' : '/app') ?>">Dashboard</a>
    <?php else: ?><a href="<?= url('/login') ?>">Login</a><a class="btn btn-accent btn-sm" href="<?= url('/register') ?>">Start free trial</a><?php endif; ?>
  </nav>
</div></header>
<main>
  <?php $fl = flashes(); if ($fl): ?><div class="wrap mt"><?php foreach ($fl as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?>"><?= icon($type === 'success' ? 'check-circle' : ($type === 'info' ? 'info' : 'alert')) ?><span class="grow"><?= e($msg) ?></span></div><?php endforeach; ?></div><?php endif; ?>
  <?= $content ?>
</main>
<footer class="site-footer">MyTask — One Platform. Every Business. Smarter Bookings. · <a href="<?= url('/lang/en') ?>">English</a> · <a href="<?= url('/lang/si') ?>">සිංහල</a> · <a href="<?= url('/lang/ta') ?>">தமிழ்</a></footer>
</body></html>
