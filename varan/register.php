<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/includes/otp-ui.php';

if (isUserLoggedIn()) {
    redirect('dashboard');
}

$pageTitle = "Register";
$errors = [];
$notices = [];

// Safe redirect target (e.g. back to the ad the user was trying to view).
$redirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';
if (!preg_match('/^[A-Za-z0-9_\-\/?=&]*$/', $redirect) || strpos($redirect, '//') === 0) {
    $redirect = '';
}
$selfUrl = 'register' . ($redirect !== '' ? '?redirect=' . rawurlencode($redirect) : '');

/**
 * Create the member account from validated data, log them in, send the
 * welcome / admin emails and redirect. Never returns on success.
 */
function finishRegistration(array $d, $phoneVerified, $emailVerified, $redirect) {
    // Re-check uniqueness — someone may have registered the same NIC/email meanwhile.
    $chk = db()->prepare('SELECT id FROM users WHERE nic = ? OR (email IS NOT NULL AND email = ?) LIMIT 1');
    $chk->bind_param('ss', $d['nic'], $d['email']);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        return t('An account already exists with this NIC number or email. Please log in instead.');
    }

    $pv = $phoneVerified ? 1 : 0;
    $ev = $emailVerified ? 1 : 0;
    $stmt = db()->prepare(
        'INSERT INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password) VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $stmt->bind_param('ssssssiis', $d['on_behalf'], $d['first_name'], $d['last_name'], $d['nic'], $d['phone'], $d['email'], $ev, $pv, $d['password_hash']);
    if (!$stmt->execute()) {
        return t('Something went wrong while creating your account. Please try again.');
    }
    $userId = $stmt->insert_id;

    unset($_SESSION['pending_registration'], $_SESSION['otp_sent_at']);
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $d['first_name'];

    $user = ['first_name' => $d['first_name'], 'last_name' => $d['last_name'], 'phone' => $d['phone'], 'email' => $d['email']];
    sendWelcomeEmail($user);
    sendAdminNewUserEmail($user);

    setFlash('success', t('Welcome, {name}! Your account has been created. You can publish your matrimonial ad now.', ['name' => $d['first_name']]));
    redirect($redirect !== '' ? $redirect : 'post-ad');
}

/* ============================================================
   STEP 2 — OTP verification (SMS and/or email), shown when the
   admin has switched on SMS OTP and/or Email OTP for registration
   (Admin -> OTP & Verification).
   ============================================================ */
$pending = $_SESSION['pending_registration'] ?? null;
if ($pending) {
    // Respect the CURRENT admin settings: if a channel was switched off
    // meanwhile, it no longer blocks registration.
    $needSms   = !empty($pending['need_sms'])   && requiresOtpForRegistration();
    $needEmail = !empty($pending['need_email']) && requiresEmailOtpForRegistration();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_registration'])) {
        unset($_SESSION['pending_registration']);
        redirect($selfUrl);
    }

    if (!$needSms && !$needEmail) {
        $err = finishRegistration($pending, !empty($pending['sms_ok']), !empty($pending['email_ok']), $redirect);
        $errors[] = $err;
        unset($_SESSION['pending_registration']);
        $pending = null;
    }
}

if ($pending) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_sms']) && $needSms && empty($pending['sms_ok'])) {
        if (otpCooldownRemaining('reg_sms') > 0) {
            $errors[] = t('Please wait a moment before requesting another code.');
        } else {
            $ok = createAndSendOtp($pending['esms_mobile'], 'register');
            otpMarkSent('reg_sms');
            $ok ? setFlash('success', t('A new verification code has been sent to your phone.'))
                : setFlash('error', t('We could not send the SMS right now. Please try again in a minute.'));
            redirect($selfUrl);
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_email']) && $needEmail && empty($pending['email_ok'])) {
        if (otpCooldownRemaining('reg_email') > 0) {
            $errors[] = t('Please wait a moment before requesting another code.');
        } else {
            $ok = createAndSendEmailOtp($pending['email'], 'register');
            otpMarkSent('reg_email');
            $ok ? setFlash('success', t('A new verification code has been sent to your email.'))
                : setFlash('error', t('We could not send the email right now. Please try again in a minute.'));
            redirect($selfUrl);
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
        $failed = false;
        if ($needSms && empty($pending['sms_ok'])) {
            if (verifyOtpCode($pending['esms_mobile'], 'register', $_POST['otp_sms'] ?? '')) {
                $pending['sms_ok'] = true;
            } else {
                $failed = true;
                $errors[] = t('The SMS code is incorrect or has expired.');
            }
        }
        if ($needEmail && empty($pending['email_ok'])) {
            if (verifyOtpCode(strtolower($pending['email']), 'register', $_POST['otp_email'] ?? '')) {
                $pending['email_ok'] = true;
            } else {
                $failed = true;
                $errors[] = t('The email code is incorrect or has expired.');
            }
        }
        if ($failed) {
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            if ($pending['attempts'] >= 6) {
                unset($_SESSION['pending_registration']);
                setFlash('error', t('Too many incorrect attempts. Please start the registration again.'));
                redirect($selfUrl);
            }
        }
        $_SESSION['pending_registration'] = $pending;

        $smsDone = !$needSms || !empty($pending['sms_ok']);
        $emailDone = !$needEmail || !empty($pending['email_ok']);
        if ($smsDone && $emailDone) {
            $errors[] = finishRegistration($pending, !empty($pending['sms_ok']), !empty($pending['email_ok']), $redirect);
        }
    }

    include __DIR__ . '/includes/header.php';
    ?>
    <section class="form-page">
      <div class="form-wrap form-wrap--narrow reveal">
        <?php renderStepper(2); ?>
        <div class="section-head">
          <div class="section-eyebrow"><?= te('Step {n} of {total}', ['n' => 2, 'total' => 3]) ?> — <?= te('Verify your account') ?></div>
          <h2 class="section-title"><?= te('Enter Verification Code') ?></h2>
          <p class="section-desc"><?= te('We have sent one-time codes to confirm your details. Enter them below to finish creating your account.') ?></p>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i>
            <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <form class="reg-form" method="post" novalidate>
          <input type="hidden" name="redirect" value="<?= sanitize($redirect) ?>">
          <div class="form-grid">
            <?php if ($needSms): renderOtpBlock(
                'otp_sms', 'fa-solid fa-mobile-screen-button', t('SMS verification'),
                te('Code sent to') . ' <strong>+94 ' . sanitize($pending['esms_mobile']) . '</strong>',
                !empty($pending['sms_ok']), 'resend_sms', otpCooldownRemaining('reg_sms')
            ); endif; ?>
            <?php if ($needEmail): renderOtpBlock(
                'otp_email', 'fa-solid fa-envelope-open-text', t('Email verification'),
                te('Code sent to') . ' <strong>' . sanitize(maskEmail($pending['email'])) . '</strong> — ' . te('check your Spam folder too.'),
                !empty($pending['email_ok']), 'resend_email', otpCooldownRemaining('reg_email')
            ); endif; ?>

            <div class="field field-wide">
              <button type="submit" name="verify_otp" value="1" class="btn btn-primary btn-block btn-lg"><i class="fa-solid fa-shield-heart"></i> <?= te('Verify & Create Account') ?></button>
            </div>
            <div class="field field-wide" style="text-align:center;">
              <button type="submit" name="cancel_registration" value="1" class="btn btn-ghost btn-sm" formnovalidate><i class="fa-solid fa-arrow-left"></i> <?= te('Change my details') ?></button>
            </div>
          </div>
        </form>
      </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ============================================================
   STEP 1 — Registration form
   ============================================================ */
$old = [
    'on_behalf'  => $_POST['on_behalf'] ?? 'Self',
    'first_name' => $_POST['first_name'] ?? '',
    'last_name'  => $_POST['last_name'] ?? '',
    'nic'        => $_POST['nic'] ?? '',
    'phone'      => $_POST['phone'] ?? '',
    'email'      => $_POST['email'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $onBehalf  = $_POST['on_behalf'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $nic       = normalizeNIC($_POST['nic'] ?? '');
    $phone     = preg_replace('/[^0-9+]/', '', $_POST['phone'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $agree     = isset($_POST['agree']);

    if (!in_array($onBehalf, optionsOnBehalf(), true)) $errors[] = t('Please select who this registration is on behalf of.');
    if ($firstName === '') $errors[] = t('First name is required.');
    if ($lastName === '')  $errors[] = t('Last name is required.');

    if ($nic === '') {
        $errors[] = t('NIC number is required.');
    } elseif (!validateNIC($nic)) {
        $errors[] = t('That NIC number does not look valid. Please check the old (9 digits + V/X) or new (12 digit) format.');
    }
    if ($phone === '' || strlen(preg_replace('/\D/', '', $phone)) < 9) {
        $errors[] = t('A valid phone number is required.');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = t('Please enter a valid email address.');
    }
    if (strlen($password) < 6) {
        $errors[] = t('Password must be at least 6 characters.');
    } elseif ($password !== $confirm) {
        $errors[] = t('Passwords do not match.');
    }
    if (!$agree) $errors[] = t('Please agree to the Terms of Use and Privacy Policy before submitting.');

    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id FROM users WHERE nic = ? LIMIT 1');
        $stmt->bind_param('s', $nic);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = t('An account already exists with this NIC number. Please log in instead.');
        }
        if (emailTaken($email)) {
            $errors[] = t('This email address is already registered. Please log in or use another email.');
        }
    }

    $needSms = requiresOtpForRegistration();
    $needEmail = requiresEmailOtpForRegistration();
    $esmsMobile = null;
    if (empty($errors) && $needSms) {
        $esmsMobile = toEsmsMsisdn('94', $phone);
        if ($esmsMobile === null) {
            $errors[] = t('Please enter a valid Sri Lankan mobile number (e.g. 0771234567) — SMS verification requires it.');
        }
    }

    if (empty($errors)) {
        $data = [
            'on_behalf' => $onBehalf, 'first_name' => $firstName, 'last_name' => $lastName,
            'nic' => $nic, 'phone' => $phone, 'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ];

        if ($needSms || $needEmail) {
            $data += [
                'esms_mobile' => $esmsMobile, 'need_sms' => $needSms, 'need_email' => $needEmail,
                'sms_ok' => false, 'email_ok' => false, 'attempts' => 0,
            ];
            $_SESSION['pending_registration'] = $data;
            $sendProblems = [];
            if ($needSms) {
                if (!createAndSendOtp($esmsMobile, 'register')) $sendProblems[] = t('SMS');
                otpMarkSent('reg_sms');
            }
            if ($needEmail) {
                if (!createAndSendEmailOtp($email, 'register')) $sendProblems[] = t('email');
                otpMarkSent('reg_email');
            }
            if ($sendProblems) {
                setFlash('error', t('We could not send the {what} code right now. Use "Resend Code" in a minute.', ['what' => implode(' & ', $sendProblems)]));
            } else {
                setFlash('success', ($needSms && $needEmail) ? t('Verification code(s) sent! Please check your phone and email.')
                    : ($needSms ? t('A new verification code has been sent to your phone.') : t('A new verification code has been sent to your email.')));
            }
            redirect($selfUrl);
        }

        $errors[] = finishRegistration($data, false, false, $redirect);
    }
}

$otpInfo = [];
if (requiresOtpForRegistration()) $otpInfo[] = t('SMS');
if (requiresEmailOtpForRegistration()) $otpInfo[] = t('email');

include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap form-wrap--narrow reveal">
    <?php renderStepper(1); ?>
    <div class="section-head">
      <div class="section-eyebrow"><?= te('Step {n} of {total}', ['n' => 1, 'total' => 3]) ?> — <?= te('Create your account') ?></div>
      <h2 class="section-title"><?= te('Register Free') ?></h2>
      <p class="section-desc"><?= te('Create a free account first — then publish your matrimonial ad right away.') ?>
        <?php if ($otpInfo): ?><br><small><i class="fa-solid fa-shield-halved" style="color:var(--gold)"></i> <?= te('We will verify your details with a one-time code by {what}.', ['what' => implode(' & ', $otpInfo)]) ?></small><?php endif; ?>
      </p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i>
        <ul><?php foreach ($errors as $err): ?><li><?= sanitize($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form class="reg-form" method="post" novalidate>
      <input type="hidden" name="redirect" value="<?= sanitize($redirect) ?>">
      <input type="hidden" name="register" value="1">
      <div class="form-grid">

        <div class="field field-wide">
          <label><?= te('On Behalf Of') ?> <span class="req">*</span></label>
          <select name="on_behalf" class="select2-field" required>
            <?php foreach (optionsOnBehalf() as $ob): ?>
              <option value="<?= sanitize($ob) ?>" <?= $old['on_behalf'] === $ob ? 'selected' : '' ?>><?= te($ob) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="field-hint"><?= te('Who are you registering this profile for?') ?></small>
        </div>

        <div class="field">
          <label><?= te('First Name') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-regular fa-user"></i><input type="text" name="first_name" required value="<?= sanitize($old['first_name']) ?>" placeholder="<?= te('e.g. Kamal') ?>" autocomplete="given-name"></div>
        </div>

        <div class="field">
          <label><?= te('Last Name') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-regular fa-user"></i><input type="text" name="last_name" required value="<?= sanitize($old['last_name']) ?>" placeholder="<?= te('e.g. Sivakumar') ?>" autocomplete="family-name"></div>
        </div>

        <div class="field">
          <label><?= te('NIC Number') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-regular fa-id-card"></i><input type="text" name="nic" id="nicInput" required value="<?= sanitize($old['nic']) ?>" placeholder="991234567V / 199912345678" maxlength="12"></div>
          <small class="field-hint" id="nicHint"><?= te('Old (9 digits + V/X) or new (12 digit) Sri Lanka NIC format.') ?></small>
        </div>

        <div class="field">
          <label><?= te('Mobile Number') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-solid fa-mobile-screen"></i><input type="tel" name="phone" required value="<?= sanitize($old['phone']) ?>" placeholder="0771234567" autocomplete="tel"></div>
        </div>

        <div class="field field-wide">
          <label><?= te('Email Address') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-regular fa-envelope"></i><input type="email" name="email" required value="<?= sanitize($old['email']) ?>" placeholder="name@gmail.com" autocomplete="email"></div>
          <small class="field-hint"><?= te('We send your verification code and ad updates to this email.') ?></small>
        </div>

        <div class="field">
          <label><?= te('Password') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="password" id="pwInput" required minlength="6" placeholder="<?= te('At least 6 characters') ?>" autocomplete="new-password"><button type="button" class="pw-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
          <div class="pw-meter"><span id="pwMeter"></span></div>
          <small class="field-hint" id="pwLabel"></small>
        </div>

        <div class="field">
          <label><?= te('Confirm Password') ?> <span class="req">*</span></label>
          <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="confirm_password" required minlength="6" autocomplete="new-password"><button type="button" class="pw-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
        </div>

        <div class="field field-wide checkbox-field">
          <label>
            <input type="checkbox" name="agree" value="1" <?= isset($_POST['agree']) ? 'checked' : '' ?>>
            <span><?= te('I confirm this information is accurate and I agree to the') ?> <a href="<?= SITE_URL ?>/terms" target="_blank"><?= te('Terms of Use') ?></a> <?= te('and') ?> <a href="<?= SITE_URL ?>/privacy-policy" target="_blank"><?= te('Privacy Policy') ?></a>.</span>
          </label>
        </div>

        <div class="field field-wide">
          <button type="submit" class="btn btn-primary btn-block btn-lg btn-shine"><i class="fa-solid fa-user-plus"></i> <?= $otpInfo ? te('Continue to Verification') : te('Create My Account') ?></button>
        </div>

        <div class="field field-wide" style="text-align:center;">
          <span class="muted-text"><?= te('Already registered?') ?> <a href="<?= SITE_URL ?>/login<?= $redirect !== '' ? '?redirect=' . rawurlencode($redirect) : '' ?>"><?= te('Login here') ?></a></span>
        </div>
      </div>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
