<?php
// QuickPOS Cloud - app shell (single page mobile app). Served at "/" with no .php in the URL.
define('QP_ROOT', __DIR__);
require QP_ROOT . '/app/core.php';
$name = htmlspecialchars(cfg('app_name'), ENT_QUOTES);
$js = ['lib', 'store', 'scanner', 'printer', 'app', 'pages/auth', 'pages/pos', 'pages/items', 'pages/grn', 'pages/reports', 'pages/admin'];
$v = function (string $f) { $p = QP_ROOT . '/' . $f; return $f . '?v=' . (is_file($p) ? filemtime($p) : '1'); };
header('Cache-Control: no-cache');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#5b3df5">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="description" content="Cloud POS for shops: barcode billing, stock, GRN, reports. Works offline.">
<title><?= $name ?></title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
<link rel="stylesheet" href="<?= $v('assets/css/app.css') ?>">
</head>
<body>
<div id="app"><div class="loader" style="height:100vh"><div class="spin"></div></div></div>
<noscript>Please enable JavaScript to use <?= $name ?>.</noscript>
<script src="assets/vendor/html5-qrcode.min.js"></script>
<?php foreach ($js as $f): ?>
<script src="<?= $v("assets/js/$f.js") ?>"></script>
<?php endforeach; ?>
</body>
</html>
