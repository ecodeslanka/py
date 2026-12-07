<?php
require_once __DIR__ . '/../functions.php';

$conn = db();
$error = '';
$done = false;

$existing = $conn->query("SELECT COUNT(*) AS c FROM admin_users");
$count = $existing ? (int)$existing->fetch_assoc()['c'] : 0;

if ($count > 0) {
    $error = 'Setup has already been completed. Please use the login page.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || strlen($password) < 6) {
        $error = 'Username is required and password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $conn->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
            $stmt->bind_param('ss', $username, $hash);
            $stmt->execute();
            $done = true;
        } catch (Throwable $e) {
            $error = 'Could not create the admin account. That username may already be taken.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Setup - <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/vendor/fontawesome/css/all.min.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/assets/images/favicon.png">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= ASSET_VERSION ?>">
<link rel="stylesheet" href="<?= SITE_URL ?>/admin/assets/css/admin.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="admin-auth-body">
  <div class="admin-auth-card">
    <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?>" class="admin-auth-brand">
    <h2>First-Time Admin Setup</h2>

    <?php if ($done): ?>
      <div class="alert alert-success"><i class="fa-solid fa-check"></i> Admin account created successfully.</div>
      <a href="<?= SITE_URL ?>/admin/login" class="btn btn-primary btn-block"><i class="fa-solid fa-right-to-bracket"></i> Go to Login</a>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= sanitize($error) ?></div><?php endif; ?>
      <?php if ($count === 0): ?>
        <form method="post" class="admin-auth-form">
          <label>Username</label>
          <input type="text" name="username" required autofocus>
          <label>Password</label>
          <input type="password" name="password" required minlength="6">
          <label>Confirm Password</label>
          <input type="password" name="confirm_password" required minlength="6">
          <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-user-shield"></i> Create Admin Account</button>
        </form>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/admin/login" class="btn btn-primary btn-block">Go to Login</a>
      <?php endif; ?>
    <?php endif; ?>

    <p class="admin-auth-back"><a href="<?= SITE_URL ?>/">&larr; Back to site</a></p>
  </div>
</body>
</html>
