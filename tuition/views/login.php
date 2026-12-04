<?php
if (current_user()) redirect('dashboard');

// First run: create the default admin account
$hasUser = (int)qv('SELECT COUNT(*) FROM users');
if (!$hasUser) {
    q('INSERT INTO users (username, name, password_hash) VALUES (?,?,?)', ['admin', 'Administrator', password_hash('admin123', PASSWORD_DEFAULT)]);
    flash('Welcome! A default account was created: username "admin", password "admin123". Change it after logging in.', 'info');
}

$error = '';
if (is_post()) {
    $u = post('username');
    $p = (string)($_POST['password'] ?? '');
    $user = q1('SELECT * FROM users WHERE username = ?', [$u]);
    if ($user && password_verify($p, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'username' => $user['username'], 'name' => $user['name']];
        $to = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if ($to && strpos($to, BASE . '/') === 0 && strpos($to, '/api/') === false) { header('Location: ' . $to); exit; }
        redirect('dashboard');
    }
    $error = 'Invalid username or password.';
}
$logo = logo_url();
layout_start('Login', '', ['bare' => true]);
?>
<div class="auth-card">
    <?php if ($logo): ?><img class="auth-logo" src="<?= e($logo) ?>" alt=""><?php else: ?><div class="brand-mark"><?= e(initials(setting('inst_name'))) ?></div><?php endif; ?>
    <h1><?= e(setting('inst_name')) ?></h1>
    <p class="sub">Sign in to manage classes, students & payments</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field mb"><label>Username</label><input type="text" name="username" required autofocus autocapitalize="none" value="<?= e(post('username')) ?>"></div>
        <div class="field mb"><label>Password</label><input type="password" name="password" required></div>
        <button class="btn btn-block" type="submit">Sign in</button>
    </form>
    <p class="center small muted mt"><a href="<?= url('install') ?>">How to install this app on your phone</a></p>
</div>
<?php layout_end();
