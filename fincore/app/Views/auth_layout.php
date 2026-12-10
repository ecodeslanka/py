<?php use App\Core\Lang; ?><!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#10264B">
<title><?= e($title ?? 'Sign in') ?> · FINCORE</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600&family=Noto+Sans+Tamil:wght@400;600&display=swap" rel="stylesheet">
<link href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>?v=<?= e(\App\Core\Migrator::codeVersion()) ?>" rel="stylesheet">
</head>
<body class="lang-<?= e(Lang::current()) ?>">
<div class="auth-wrap">
  <div class="auth-card">
    <img class="auth-logo" src="<?= asset('img/logo-t.png') ?>" alt="FINCORE - Loan Management Software">
    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> py-2"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
    <div class="text-center mt-3 small">
      <?php if (\App\Core\Installer::isInstalled() && \App\Services\SiteService::enabled()): ?><a href="site/?lang=<?= e(Lang::current()) ?>"><i class="bi bi-globe2"></i> FINCORE website</a><br><?php endif; ?>
      <a href="<?= url('lang', ['l' => 'en']) ?>">English</a> · <a href="<?= url('lang', ['l' => 'si']) ?>">සිංහල</a> · <a href="<?= url('lang', ['l' => 'ta']) ?>">தமிழ்</a>
    </div>
  </div>
</div>
</body>
</html>
