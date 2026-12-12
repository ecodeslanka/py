<!DOCTYPE html>
<html lang="en"><head><?php include __DIR__ . '/head.php'; ?><title><?= e(($title ?? 'Login') . ' · MyTask') ?></title></head>
<body class="auth-page"><div class="auth-card <?= e($wide ?? '') ?>">
  <a href="<?= url('/') ?>"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask" class="auth-logo"></a>
  <?php foreach (flashes() as [$type, $msg]): ?><div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div><?php endforeach; ?>
  <?= $content ?>
</div></body></html>
