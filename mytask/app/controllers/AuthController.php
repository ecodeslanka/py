<?php
class AuthController
{
    public function login(): void
    {
        if (current_user() && method() === 'GET') redirect(is_super_admin() ? '/admin' : '/app');
        if (method() === 'POST') {
            $email = strtolower((string) input('email'));
            $ip = client_ip();
            if (!rate_limit('login:' . $ip, 20, 900) || !rate_limit('login:' . $email, 6, 900)) {
                flash('error', 'Too many login attempts. Please wait 15 minutes and try again.');
                redirect('/login');
            }
            $u = row('SELECT * FROM users WHERE email=?', [$email]);
            $ok = $u && $u['status'] === 'active' && password_verify((string) input('password'), $u['password_hash']);
            insert('login_logs', ['user_id' => $u['id'] ?? null, 'email' => substr($email, 0, 190), 'success' => $ok ? 1 : 0, 'ip' => $ip, 'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
            if (!$ok) { keep_old(); flash('error', 'Invalid email or password.'); redirect('/login'); }
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) update('users', ['password_hash' => password_hash((string) input('password'), PASSWORD_DEFAULT)], 'id=?', [$u['id']]);
            login_user($u);
            clear_old();
            if ($u['is_super_admin']) audit('admin.login', 'user', (int) $u['id'], [], null);
            $to = $_SESSION['intended'] ?? null; unset($_SESSION['intended']);
            if ($to && str_starts_with($to, '/')) redirect($to);
            $hasTenant = val('SELECT COUNT(*) FROM tenant_users WHERE user_id=? AND status="active"', [$u['id']]);
            redirect($u['is_super_admin'] && !$hasTenant ? '/admin' : '/app');
        }
        render('auth/login', ['title' => 'Login'], 'auth');
    }

    public function register(): void
    {
        $industries = rows('SELECT i.*, t.id template_id FROM industries i JOIN industry_templates t ON t.id=i.default_template_id WHERE i.status="published" AND t.status="published" ORDER BY i.display_order');
        $plans = rows('SELECT * FROM plans WHERE is_active=1 AND is_public=1 ORDER BY display_order');
        if (method() === 'POST') {
            if (!rate_limit('register:' . client_ip(), 10, 3600)) { flash('error', 'Too many sign-ups from this network. Please try later.'); redirect('/register'); }
            keep_old();
            $errors = [];
            $name = (string) input('name'); $email = strtolower((string) input('email')); $pass = (string) input('password');
            if (strlen($name) < 2) $errors[] = 'Please enter your name.';
            if (!valid_email($email)) $errors[] = 'Please enter a valid email.';
            if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
            if (val('SELECT id FROM users WHERE email=?', [$email])) $errors[] = 'An account with this email already exists. Please log in.';
            if (strlen((string) input('business_name')) < 2) $errors[] = 'Please enter your business name.';
            if (!input('terms')) $errors[] = 'Please accept the terms and privacy notice.';
            $ind = null;
            foreach ($industries as $i) if ((int) $i['id'] === (int) input('industry_id')) $ind = $i;
            if (!$ind) $errors[] = 'Please choose your industry.';
            $planId = (int) input('plan_id') ?: (int) val('SELECT id FROM plans WHERE code=?', [setting('default_signup_plan', 'trial')]);
            if (!val('SELECT id FROM plans WHERE id=? AND is_active=1 AND is_public=1', [$planId])) $errors[] = 'Please choose a plan.';
            if ($errors) { foreach ($errors as $e) flash('error', $e); redirect('/register'); }
            try {
                $uid = insert('users', ['name' => $name, 'email' => $email, 'phone' => normalize_phone((string) input('phone')) ?: null, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
                $tid = TemplateProvisioner::provision(['name' => input('business_name'), 'email' => $email, 'phone' => normalize_phone((string) input('phone')) ?: null, 'city' => input('city')], $uid, (int) $ind['template_id'], $planId, true);
            } catch (Throwable $e) {
                app_log('register: ' . $e->getMessage());
                flash('error', 'Could not create your account: ' . $e->getMessage());
                redirect('/register');
            }
            clear_old();
            login_user(row('SELECT * FROM users WHERE id=?', [$uid]));
            $_SESSION['tenant_id'] = $tid;
            NotificationService::platformEmail($email, 'Welcome to MyTask', "Hi $name,\n\nWelcome to MyTask! Your " . $ind['name'] . " booking system is ready.\nFinish the setup wizard: " . url('/app/setup') . "\n\nFree tutorials: " . url('/help'), 'welcome:' . $uid, $tid);
            flash('success', 'Welcome! Your business has been set up from the ' . $ind['name'] . ' template. Let’s finish the setup.');
            redirect('/app/setup');
        }
        render('auth/register', ['industries' => $industries, 'plans' => $plans, 'title' => 'Start your free trial', 'wide' => 'wide'], 'auth');
    }

    public function createBusiness(): void
    {
        $u = require_login();
        $industries = rows('SELECT i.*, t.id template_id FROM industries i JOIN industry_templates t ON t.id=i.default_template_id WHERE i.status="published" AND t.status="published" ORDER BY i.display_order');
        $plans = rows('SELECT * FROM plans WHERE is_active=1 AND is_public=1 ORDER BY display_order');
        if (method() === 'POST') {
            $ind = null;
            foreach ($industries as $i) if ((int) $i['id'] === (int) input('industry_id')) $ind = $i;
            if (!$ind || strlen((string) input('business_name')) < 2) { flash('error', 'Enter a business name and choose an industry.'); redirect('/onboarding/business'); }
            $planId = (int) input('plan_id') ?: (int) val('SELECT id FROM plans WHERE code="trial"');
            $tid = TemplateProvisioner::provision(['name' => input('business_name'), 'email' => $u['email'], 'phone' => $u['phone'], 'city' => input('city')], (int) $u['id'], (int) $ind['template_id'], $planId);
            $_SESSION['tenant_id'] = $tid;
            redirect('/app/setup');
        }
        render('auth/create_business', ['industries' => $industries, 'plans' => $plans, 'title' => 'Create your business', 'wide' => 'wide'], 'auth');
    }

    public function switchBusiness(): void
    {
        $u = require_login();
        $tid = (int) input('tenant_id');
        if (val('SELECT id FROM tenant_users WHERE tenant_id=? AND user_id=? AND status="active"', [$tid, $u['id']])) $_SESSION['tenant_id'] = $tid;
        redirect('/app');
    }

    public function logout(): void
    {
        logout_user();
        session_start();
        flash('success', 'You have been logged out.');
        redirect('/login');
    }

    public function forgot(): void
    {
        if (method() === 'POST') {
            if (!rate_limit('forgot:' . client_ip(), 5, 900)) { flash('error', 'Too many requests. Try again later.'); redirect('/forgot-password'); }
            $u = row('SELECT * FROM users WHERE email=? AND status="active"', [strtolower((string) input('email'))]);
            if ($u) {
                $tok = token(24);
                insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $tok), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600)]);
                NotificationService::platformEmail($u['email'], 'Reset your MyTask password', "Hi {$u['name']},\n\nReset your password using this link (valid for 1 hour):\n" . url('/reset-password/' . $tok) . "\n\nIf you did not request this, ignore this email.");
            }
            flash('success', 'If an account exists for that email, a reset link has been sent.');
            redirect('/login');
        }
        render('auth/forgot', ['title' => 'Forgot password'], 'auth');
    }

    public function reset(string $token): void
    {
        $r = row('SELECT * FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>UTC_TIMESTAMP()', [hash('sha256', $token)]);
        if (!$r) { flash('error', 'This reset link is invalid or has expired.'); redirect('/forgot-password'); }
        if (method() === 'POST') {
            $p = (string) input('password');
            if (strlen($p) < 8 || $p !== input('password_confirm')) { flash('error', 'Passwords must match and be at least 8 characters.'); redirect('/reset-password/' . $token); }
            update('users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT)], 'id=?', [$r['user_id']]);
            update('password_resets', ['used_at' => now_utc()], 'id=?', [$r['id']]);
            audit('user.password_reset', 'user', (int) $r['user_id'], [], null);
            flash('success', 'Password updated. Please log in.');
            redirect('/login');
        }
        render('auth/reset', ['title' => 'Choose a new password', 'token' => $token], 'auth');
    }

    public function lang(string $code): void
    {
        if (in_array($code, ['en', 'si', 'ta'], true)) {
            $_SESSION['lang'] = $code;
            if ($u = current_user()) update('users', ['language' => $code], 'id=?', [$u['id']]);
        }
        back();
    }
}
