<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Yelo Marketing Management System') ?></title>
<link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="blank">
<?= $content ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
