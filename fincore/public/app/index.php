<?php
/**
 * FINCORE Field - the phone app for field officers (installable, works offline).
 * Everything runs in the browser (app.js); this file only serves the page shell.
 * It can run on its own subdomain (Platform admin > Domains) or at /app/ of the system address.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$ver = trim((string)@file_get_contents($root . '/VERSION')) ?: '1';
$v = static fn(string $f): string => $f . '?v=' . substr(md5($ver . '|' . (string)@filemtime(__DIR__ . '/' . $f)), 0, 8);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-cache');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#10264B">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="FINCORE Field">
<title>FINCORE Field</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="../assets/img/favicon.png">
<link rel="apple-touch-icon" href="../assets/img/icon-192.png">
<link rel="stylesheet" href="<?= $v('vendor/fontawesome/css/fontawesome.min.css') ?>">
<link rel="stylesheet" href="<?= $v('vendor/fontawesome/css/solid.min.css') ?>">
<link rel="stylesheet" href="<?= $v('vendor/fontawesome/css/brands.min.css') ?>">
<link rel="stylesheet" href="<?= $v('vendor/leaflet/leaflet.css') ?>">
<link rel="stylesheet" href="<?= $v('app.css') ?>">
</head>
<body>
<div id="splash" class="splash"><img src="../assets/img/logo-word-t.png" alt="FINCORE"><div class="spin"></div></div>
<div id="app" hidden></div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script>window.FCF = { version: <?= json_encode($ver) ?>, api: '../index.php?r=mapi/' };</script>
<script src="<?= $v('vendor/leaflet/leaflet.js') ?>" defer></script>
<script src="<?= $v('i18n.js') ?>" defer></script>
<script src="<?= $v('print.js') ?>" defer></script>
<script src="<?= $v('app.js') ?>" defer></script>
</body>
</html>
