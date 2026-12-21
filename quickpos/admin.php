<?php
// Super admin panel shell. Open at /admin (no .php in the URL).
define('QP_ROOT', __DIR__);
require QP_ROOT . '/app/core.php';
$name = htmlspecialchars(cfg('app_name'), ENT_QUOTES);
$v = function (string $f) { $p = QP_ROOT . '/' . $f; return $f . '?v=' . (is_file($p) ? filemtime($p) : '1'); };
header('Cache-Control: no-cache');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0a1f4f">
<meta name="robots" content="noindex, nofollow">
<title>Super Admin · <?= $name ?></title>
<link rel="icon" href="assets/icons/icon-192.png">
<link rel="stylesheet" href="<?= $v('assets/css/app.css') ?>">
<link rel="stylesheet" href="<?= $v('assets/css/admin.css') ?>">
</head>
<body class="admin">
<div id="app"><div class="loader" style="height:100vh"><div class="spin"></div></div></div>
<script src="<?= $v('assets/js/lib.js') ?>"></script>
<script src="<?= $v('assets/js/admin-panel.js') ?>"></script>
</body>
</html>
