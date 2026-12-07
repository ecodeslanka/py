<?php
require_once __DIR__ . '/functions.php';

if (isUserLoggedIn()) {
    redirect('dashboard');
}

$pageTitle = "Login";
$error = '';
$oldIdentifier = $_POST['identifier'] ?? '';

// Safe redirect target (e.g. back to the ad the user was trying to view).
$redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';
if (!preg_match('/^[A-Za-z0-9_\-\/?=&]*$/', $redirect) || strpos($redirect, '//') === 0) {
    $redirect = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier  = trim($_POST['identifier'] ?? '');
    $password    = $_POST['password'] ?? '';
    $nic         = normalizeNIC($identifier);
    $phoneDigits = preg_replace('/\D/', '', $identifier);
    $email       = strtolower($identifier);

    // Basic brute-force protection: 8 failed attempts -> 10 minute pause.
    $lock = $_SESSION['login_lock'] ?? ['fails' => 0, 'until' => 0];
    if ($lock['until'] > time()) {
        $error = t('Too many failed attempts. Please try again in a few minutes.');
    } else {
        try {
            $stmt = db()->prepare('SELECT * FROM users WHERE nic = ? OR (phone <> \'\' AND phone = ?) OR (email IS NOT NULL AND email = ?) LIMIT 1');
            $stmt->bind_param('sss', $nic, $phoneDigits, $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;

            if ($user && password_verify($password, $user['password'])) {
                unset($_SESSION['login_lock']);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'];
                setFlash('success', t('Welcome back, {name}!', ['name' => $user['first_name']]));
                redirect($redirect !== '' ? $redirect : 'dashboard');
            } else {
                $lock['fails']++;
                if ($lock['fails'] >= 8) { $lock = ['fails' => 0, 'until' => time() + 600]; }
                $_SESSION['login_lock'] = $lock;
                $error = t('Incorrect NIC / phone / email or password.');
            }
        } catch (Throwable $e) {
            $error = t('Login failed. Please try again.');
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap form-wrap--narrow reveal">
    <div class="section-head">
      <div class="section-eyebrow"><?= te('Welcome back') ?></div>
      <h2 class="section-title"><?= te('Login to Your Account') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-heart"></i><span></span></div>
      <p class="section-desc"><?= te('Access your Ad Panel to manage your matrimonial ads.') ?></p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <span><?= sanitize($error) ?></span></div>
    <?php endif; ?>

    <form class="reg-form" method="post" novalidate>
      <input type="hidden" name="redirect" value="<?= sanitize($redirect) ?>">
      <div class="form-grid">
        <div class="field field-wide">
          <label><?= te('NIC, Mobile Number or Email') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-regular fa-user"></i><input type="text" name="identifier" required autofocus value="<?= sanitize($oldIdentifier) ?>" placeholder="991234567V / 0771234567 / name@gmail.com" autocomplete="username"></div>
        </div>
        <div class="field field-wide">
          <label><?= te('Password') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="password" required autocomplete="current-password"><button type="button" class="pw-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
        </div>
        <div class="field field-wide auth-links">
          <span></span>
          <a href="<?= SITE_URL ?>/forgot-password" class="muted-text" style="color:var(--red);font-weight:800;"><?= te('Forgot password?') ?></a>
        </div>
        <div class="field field-wide">
          <button type="submit" class="btn btn-primary btn-block btn-lg"><i class="fa-solid fa-right-to-bracket"></i> <?= te('Login') ?></button>
        </div>
        <div class="field field-wide" style="text-align:center;">
          <span class="muted-text"><?= te('New here?') ?> <a href="<?= SITE_URL ?>/register<?= $redirect !== '' ? '?redirect=' . rawurlencode($redirect) : '' ?>"><?= te('Register free') ?></a></span>
        </div>
      </div>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
