<?php
require_once __DIR__ . '/../functions.php';

if (isAdminLoggedIn()) {
    redirect('admin/dashboard');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $conn = db();
        $stmt = $conn->prepare("SELECT id, username, password FROM admin_users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result ? $result->fetch_assoc() : null;

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            redirect('admin/dashboard');
        } else {
            $error = 'Invalid username or password.';
        }
    } catch (Throwable $e) {
        $error = 'Login failed. Please try again.';
    }
}

$adminCount = 0;
try {
    $r = db()->query("SELECT COUNT(*) AS c FROM admin_users");
    $adminCount = $r ? (int)$r->fetch_assoc()['c'] : 0;
} catch (Throwable $e) {
    $adminCount = 1; // fail safe: don't show setup link if we can't check
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/vendor/fontawesome/css/all.min.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/assets/images/favicon.png">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= ASSET_VERSION ?>">
<link rel="stylesheet" href="<?= SITE_URL ?>/admin/assets/css/admin.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="admin-auth-body">
  <div class="admin-auth-card">
    <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?>" class="admin-auth-brand">
    <h2>Admin Login</h2>

    <?php if ($error): ?><div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= sanitize($error) ?></div><?php endif; ?>

    <?php if ($adminCount === 0): ?>
      <div class="alert alert-success"><i class="fa-solid fa-circle-info"></i> No admin account exists yet. <a href="<?= SITE_URL ?>/admin/setup">Run first-time setup &rarr;</a></div>
    <?php endif; ?>

    <form method="post" class="admin-auth-form">
      <label>Username</label>
      <input type="text" name="username" required autofocus>
      <label>Password</label>
      <input type="password" name="password" required>
      <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-right-to-bracket"></i> Login</button>
    </form>

    <p class="admin-auth-back"><a href="<?= SITE_URL ?>/">&larr; Back to site</a></p>
  </div>
</body>
</html>
