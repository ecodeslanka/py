<?php
$u = current_user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$nav = [['Platform'], ['/admin', '📊', 'Dashboard'], ['/admin/tenants', '🏢', 'Tenants'], ['/admin/support', '🛟', 'Support tickets'], ['/admin/reviews', '⭐', 'Flagged reviews'],
    ['Product'], ['/admin/industries', '🏭', 'Industries'], ['/admin/templates', '🧩', 'Template builder'], ['/admin/notification-templates', '💬', 'Message templates'], ['/admin/tutorials', '📚', 'Tutorials'],
    ['Commercial'], ['/admin/plans', '📦', 'Plans & packages'], ['/admin/billing', '💰', 'Invoices & payments'], ['/admin/coupons', '🏷️', 'Coupons'],
    ['System'], ['/admin/integrations', '🔌', 'Integrations'], ['/admin/messages', '📤', 'Message logs'], ['/admin/users', '🧑‍💻', 'Platform staff'], ['/admin/audit', '🧾', 'Audit & security'], ['/admin/settings', '⚙️', 'Platform settings']];
?><!DOCTYPE html>
<html lang="en"><head><?php include __DIR__ . '/head.php'; ?><title><?= e(($title ?? 'Admin') . ' · MyTask Super Admin') ?></title></head>
<body>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="<?= url('/admin') ?>"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask"></a>
    <div class="tenant-name">Super Admin</div><div class="tenant-sub"><?= e($u['name']) ?></div>
    <nav>
      <?php foreach ($nav as $n): if (count($n) === 1): ?><div class="section"><?= e($n[0]) ?></div>
      <?php else: $active = $n[0] === '/admin' ? $path === '/admin' : str_starts_with($path, $n[0]); ?>
        <a href="<?= url($n[0]) ?>" class="<?= $active ? 'active' : '' ?>"><span class="ico"><?= $n[1] ?></span><?= e($n[2]) ?></a>
      <?php endif; endforeach; ?>
      <?php if (val('SELECT COUNT(*) FROM tenant_users WHERE user_id=?', [$u['id']])): ?><div class="section">Business</div><a href="<?= url('/app') ?>"><span class="ico">🏠</span>My business</a><?php endif; ?>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="btn btn-sm menu-btn">☰</button>
      <form action="<?= url('/admin/tenants') ?>" class="grow" style="max-width:380px"><input type="search" name="q" placeholder="Search tenants…" style="margin:0"></form>
      <div class="user-menu"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <form method="post" action="<?= url('/logout') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm">Logout</button></form></div>
    </header>
    <main class="content">
      <?php foreach (flashes() as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
</body></html>
