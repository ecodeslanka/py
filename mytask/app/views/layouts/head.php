<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b2d6b">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="csrf" content="<?= csrf_token() ?>">
<link rel="icon" href="<?= asset('img/logo.webp') ?>">
<link rel="apple-touch-icon" href="<?= asset('img/logo.webp') ?>">
<link rel="manifest" href="<?= url('/manifest.webmanifest') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>?v=<?= e(APP_VERSION) ?>">
<script src="<?= asset('js/app.js') ?>?v=<?= e(APP_VERSION) ?>" defer></script>
