<?php
db();
if (current_user()) redirect(home_route());
if (!empty($_SESSION['first_run'])) {
    unset($_SESSION['first_run']);
    flash('Welcome! Default super admin created: username "superadmin", password "super123". Log in, change the password, then create your institutes.', 'info');
}

$error = '';
if (is_post()) {
    $u = post('username');
    $p = (string)($_POST['password'] ?? '');
    $user = q1('SELECT u.*, i.active inst_active, i.name inst_name FROM users u LEFT JOIN institutes i ON i.id = u.institute_id WHERE u.username = ?', [$u]);
    if ($user && password_verify($p, $user['password_hash'])) {
        if (!$user['active']) {
            $error = 'Your account is deactivated. Contact your institute admin.';
        } elseif (!$user['is_super'] && (!$user['institute_id'] || !$user['inst_active'])) {
            $error = 'Your institute account is deactivated. Contact the service provider.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$user['id'];
            unset($_SESSION['inst_id']);
            q('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);
            audit('login', 'user', $user['id'], $user['name'] . ' (' . $user['username'] . ') logged in', [], $user['institute_id'] ? (int)$user['institute_id'] : null, $user);
            $to = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            if ($to && strpos($to, BASE . '/') === 0 && strpos($to, '/api/') === false && strpos($to, 'login') === false) { header('Location: ' . $to); exit; }
            redirect($user['is_super'] ? 'super' : '');
        }
    } else {
        $error = 'Invalid username or password.';
        if ($user) audit('failed', 'user', $user['id'], 'Failed login attempt for ' . $user['username'], [], $user['institute_id'] ? (int)$user['institute_id'] : null, $user);
    }
}
layout_start('Login', '', ['bare' => true]);
?>
<div class="auth-card">
    <div class="brand-mark"><?= e(initials(setting('platform_name'))) ?></div>
    <h1><?= e(setting('platform_name')) ?></h1>
    <p class="sub"><?= e(setting('platform_tagline')) ?></p>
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
