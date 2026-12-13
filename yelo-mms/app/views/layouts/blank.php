<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Yelo Marketing Management System') ?></title>
<link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/select2/select2.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('vendor/jquery/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/select2/select2.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body class="blank">
<?= $content ?>
</body>
</html>
