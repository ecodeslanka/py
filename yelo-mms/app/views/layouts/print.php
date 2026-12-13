<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= e($title ?? 'Print') ?></title>
<link rel="stylesheet" href="<?= e(asset('css/print.css')) ?>">
</head>
<body>
<div class="noprint toolbar"><button onclick="window.print()">Print / Save as PDF</button> <button onclick="history.back()">Back</button></div>
<div class="sheet">
  <div class="head">
    <img src="<?= e(asset('img/logo.png')) ?>" alt="">
    <div><h1><?= e(setting('company_name', 'Yelo Marketing (Pvt) Ltd')) ?></h1>
      <div class="sub"><?= e(setting('company_address', '')) ?> <?= e(setting('company_phone', '')) ?></div></div>
    <div class="doc-title"><?= e($title ?? '') ?></div>
  </div>
  <?= $content ?>
  <div class="foot">Printed <?= e(date('Y-m-d H:i')) ?> by <?= e(Auth::user()['name'] ?? '') ?></div>
</div>
</body>
</html>
