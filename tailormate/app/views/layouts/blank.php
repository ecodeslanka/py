<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title ?? APP_NAME) ?> &middot; <?= APP_NAME ?></title>
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body<?= !empty($bodyClass) ? ' class="' . e($bodyClass) . '"' : '' ?>>
<?= $content ?>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
