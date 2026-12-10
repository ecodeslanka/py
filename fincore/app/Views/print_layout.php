<?php use App\Core\Lang; ?><!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Document') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Noto+Sans+Sinhala:wght@400;600&family=Noto+Sans+Tamil:wght@400;600&display=swap" rel="stylesheet">
<link href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>?v=<?= e(\App\Core\Migrator::codeVersion()) ?>" rel="stylesheet">
<style>body{background:#eef1f6} .print-doc{margin:16px auto} @media print{body{background:#fff}.print-doc{border:0;margin:0;max-width:none}}</style>
</head><body class="lang-<?= e(Lang::current()) ?>">
<div class="no-print text-center p-2 d-flex justify-content-center gap-2 flex-wrap">
 <button class="btn btn-primary btn-sm" onclick="window.print()">Print / Save as PDF</button>
 <button class="btn btn-light btn-sm" onclick="history.back()">Back</button>
 <?php if (!empty($lang)): $qs = $_GET; ?>
  <?php foreach (['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'] as $k => $v): $qs['lang'] = $k; ?><a class="btn btn-sm <?= $lang === $k ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="index.php?<?= e(http_build_query($qs)) ?>"><?= $v ?></a><?php endforeach; ?>
 <?php endif; ?>
</div>
<div class="print-doc"><?= $content ?></div>
</body></html>
