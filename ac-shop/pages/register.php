<?php
/** Public sign-up: creates a new shop on a free trial and signs the owner in */
if (user()) redirect('');
if (platform_setting('allow_registration', '1') !== '1') {
    flash('error', 'New registrations are closed at the moment. Please contact us.');
    redirect('login');
}
$days = max(0, (int)platform_setting('default_trial_days', 14));
$f = ['shop_name' => '', 'full_name' => '', 'mobile' => '', 'email' => '', 'address' => '', 'username' => ''];
$err = '';
if (is_post()) {
    check_csrf();
    foreach ($f as $k => $_) $f[$k] = post($k);
    $pw = (string)($_POST['password'] ?? ''); $re = (string)($_POST['repassword'] ?? '');
    $last = (int)($_SESSION['last_register'] ?? 0);
    if (post('website') !== '') $err = 'Registration failed.';                       // honeypot (bots fill it in)
    elseif (time() - $last < 60) $err = 'Please wait a minute before registering another shop.';
    elseif (mb_strlen($f['shop_name']) < 2) $err = 'Please enter your shop name.';
    elseif ($f['full_name'] === '') $err = 'Please enter your name.';
    elseif (strlen(preg_replace('/\D/', '', $f['mobile'])) < 9) $err = 'Please enter a valid mobile number.';
    elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid e-mail address.';
    elseif (val("SELECT COUNT(*) FROM tenants WHERE email=?", [$f['email']])) $err = 'A shop is already registered with this e-mail. Please sign in instead.';
    elseif (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $f['username'])) $err = 'Username must be 3-60 characters (letters, numbers, . _ -).';
    elseif (val("SELECT COUNT(*) FROM users WHERE username=?", [$f['username']])) $err = 'That username is already taken — please choose another.';
    elseif (strlen($pw) < 6) $err = 'Password must be at least 6 characters.';
    elseif ($pw !== $re) $err = 'Password and re-password do not match.';
    elseif (!post('agree')) $err = 'Please accept the terms to continue.';
    if (!$err) {
        $tid = create_tenant(
            ['name' => $f['shop_name'], 'mobile' => $f['mobile'], 'email' => $f['email'], 'address' => $f['address']],
            ['username' => $f['username'], 'full_name' => $f['full_name'], 'password' => $pw],
            $days, 'trial'
        );
        $_SESSION['last_register'] = time();
        login_user(row("SELECT * FROM users WHERE tenant_id=? AND username=?", [$tid, $f['username']]));
        flash('success', "Welcome! Your {$days}-day free trial has started. Complete your shop details to get going.");
        redirect('settings');
    }
}
auth_page_start('Create your shop');
?>
  <form class="login-card wide" method="post" action="<?= e(url('register')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <div class="brand-ic"><?= icon('snow', 30) ?></div>
    <h1>Create your shop</h1>
    <p class="sub"><b><?= $days ?>-day free trial</b> · no card needed</p>
    <?php if ($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
    <div class="section-title">Shop</div>
    <div class="field"><label>Shop name *</label><input type="text" name="shop_name" required maxlength="150" value="<?= e($f['shop_name']) ?>"></div>
    <div class="g2m">
      <div class="field"><label>Mobile *</label><input type="tel" name="mobile" required inputmode="tel" value="<?= e($f['mobile']) ?>"></div>
      <div class="field"><label>E-mail *</label><input type="email" name="email" required autocapitalize="none" value="<?= e($f['email']) ?>"></div>
    </div>
    <div class="field"><label>Address <span class="opt">(optional)</span></label><input type="text" name="address" maxlength="255" value="<?= e($f['address']) ?>"></div>
    <div class="section-title">Your login</div>
    <div class="field"><label>Your name *</label><input type="text" name="full_name" required maxlength="120" autocomplete="name" value="<?= e($f['full_name']) ?>"></div>
    <div class="field"><label>Username *</label><input type="text" name="username" required autocapitalize="none" autocorrect="off" autocomplete="username" pattern="[A-Za-z0-9._\-]{3,60}" value="<?= e($f['username']) ?>"></div>
    <div class="g2m">
      <div class="field"><label>Password *</label><input type="password" name="password" required minlength="6" autocomplete="new-password"></div>
      <div class="field"><label>Re-password *</label><input type="password" name="repassword" required minlength="6" autocomplete="new-password"></div>
    </div>
    <div style="position:absolute;left:-5000px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="field"><label class="check"><input type="checkbox" name="agree" value="1" required <?= post('agree') ? 'checked' : '' ?>> I agree to the terms of service</label></div>
    <button class="btn primary block lg">Start free trial</button>
    <div class="auth-alt">Already have an account? <a href="<?= e(url('login')) ?>"><b>Sign in</b></a></div>
  </form>
<?php auth_page_end();
