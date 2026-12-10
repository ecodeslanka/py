<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Totp;
use App\Core\View;
use App\Services\SmsService;
use App\Services\TenantService;

final class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) {
            redirect(Auth::isSuper() ? 'admin' : 'dashboard');
        }
        if (is_post()) {
            $username = (string)post('username', '');
            $res = Auth::attempt($username, (string)($_POST['password'] ?? ''));
            if (!$res['ok']) {
                flash('danger', $res['error']);
                keep_old(['username' => $username]);
                redirect('login');
            }
            clear_old();
            if ($res['needs_totp']) {
                session_regenerate_id(true);
                $_SESSION['totp_pending'] = ['uid' => $res['user_id'], 'at' => time()];
                redirect('login/totp');
            }
            Auth::completeLogin($res['user_id']);
            redirect(Auth::isSuper() ? 'admin' : 'dashboard');
        }
        View::render('auth/login', ['title' => t('login.title')], 'auth_layout');
    }

    public function totp(): void
    {
        $p = $_SESSION['totp_pending'] ?? null;
        if (!$p || time() - $p['at'] > 300) {
            unset($_SESSION['totp_pending']);
            redirect('login');
        }
        if (is_post()) {
            $secret = DB::value('SELECT totp_secret FROM users WHERE id = ?', [$p['uid']]);
            $_SESSION['totp_tries'] = ($_SESSION['totp_tries'] ?? 0) + 1;
            if ($_SESSION['totp_tries'] > 5) {
                unset($_SESSION['totp_pending'], $_SESSION['totp_tries']);
                flash('danger', 'Too many invalid codes. Sign in again.');
                redirect('login');
            }
            if ($secret && Totp::verify($secret, (string)post('code'))) {
                unset($_SESSION['totp_pending'], $_SESSION['totp_tries']);
                Auth::completeLogin((int)$p['uid']);
                redirect(Auth::isSuper() ? 'admin' : 'dashboard');
            }
            flash('danger', 'Invalid authenticator code.');
            redirect('login/totp');
        }
        View::render('auth/totp', ['title' => 'Two-step verification'], 'auth_layout');
    }

    public function logout(): void
    {
        if (is_post()) {
            Auth::logout();
            session_start();
            flash('success', 'You have been signed out.');
        }
        redirect('login');
    }

    public function lang(): void
    {
        $l = (string)get('l', 'en');
        if (in_array($l, ['en', 'si', 'ta'], true)) {
            $_SESSION['lang'] = $l;
            if (Auth::check()) {
                DB::update('users', ['language' => $l], ['id' => Auth::id()]);
            }
        }
        redirect_back(Auth::check() ? 'dashboard' : 'login');
    }

    public function forgot(): void
    {
        if (is_post()) {
            $u = DB::row("SELECT * FROM users WHERE username = ? AND status = 'active'", [(string)post('username')]);
            if ($u) {
                $token = bin2hex(random_bytes(24));
                DB::insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
                $base = config('app_url') ?: ((($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/'));
                $link = $base . '/index.php?r=password/reset&token=' . $token;
                if ($u['email']) {
                    \App\Services\MailService::send($u['tenant_id'] ? (int)$u['tenant_id'] : null, $u['email'], 'FINCORE password reset',
                        "Hello {$u['full_name']},\n\nA password reset was requested for your FINCORE account ({$u['username']}).\n\nReset link (valid 1 hour):\n$link\n\nIf you did not request this, ignore this message.", 'password_reset');
                }
                if ($u['phone'] && $u['tenant_id']) {
                    SmsService::send((int)$u['tenant_id'], $u['phone'], 'FINCORE password reset code link: ' . $link);
                }
                Audit::log('password_reset_requested', 'user', $u['id'], null, ['ip' => client_ip()], $u['tenant_id'] ? (int)$u['tenant_id'] : null);
            }
            flash('info', 'If the account exists, reset instructions were sent to the registered email/mobile. You can also ask your company administrator to reset your password.');
            redirect('login');
        }
        View::render('auth/forgot', ['title' => 'Forgot password'], 'auth_layout');
    }

    public function reset(): void
    {
        $token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
        $row = $token ? DB::row('SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > NOW()', [hash('sha256', $token)]) : null;
        if (!$row) {
            flash('danger', 'This reset link is invalid or has expired.');
            redirect('login');
        }
        if (is_post()) {
            try {
                $p = (string)($_POST['password'] ?? '');
                if ($p !== ($_POST['password2'] ?? '')) {
                    throw new \RuntimeException('Passwords do not match.');
                }
                TenantService::assertPassword($p);
                DB::update('users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT), 'failed_attempts' => 0, 'locked_until' => null, 'must_change_password' => 0], ['id' => $row['user_id']]);
                DB::update('password_resets', ['used' => 1], ['id' => $row['id']]);
                Audit::log('password_reset', 'user', $row['user_id']);
                flash('success', 'Password updated. Please sign in.');
                redirect('login');
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
        }
        View::render('auth/reset', ['title' => 'Reset password', 'token' => $token], 'auth_layout');
    }

    public function account(): void
    {
        $u = Auth::user();
        if (is_post()) {
            $lang = in_array(post('language'), ['en', 'si', 'ta'], true) ? post('language') : 'en';
            DB::update('users', ['full_name' => mb_substr((string)post('full_name'), 0, 150) ?: $u['full_name'], 'email' => post('email') ?: null, 'phone' => post('phone') ?: null, 'language' => $lang], ['id' => $u['id']]);
            $_SESSION['lang'] = $lang;
            Audit::log('profile_updated', 'user', $u['id']);
            flash('success', 'Profile saved.');
            redirect('account');
        }
        $full = DB::row('SELECT totp_enabled, totp_secret FROM users WHERE id = ?', [$u['id']]);
        if (!$full['totp_secret']) {
            $full['totp_secret'] = Totp::generateSecret();
            DB::update('users', ['totp_secret' => $full['totp_secret']], ['id' => $u['id']]);
        }
        $this->render('auth/account', ['title' => t('my_account'), 'u' => $u, 'totp' => $full]);
    }

    public function changePassword(): void
    {
        $this->requirePost();
        $hash = DB::value('SELECT password_hash FROM users WHERE id = ?', [Auth::id()]);
        try {
            if (!password_verify((string)($_POST['current'] ?? ''), $hash)) {
                throw new \RuntimeException('Current password is incorrect.');
            }
            $p = (string)($_POST['password'] ?? '');
            if ($p !== ($_POST['password2'] ?? '')) {
                throw new \RuntimeException('New passwords do not match.');
            }
            TenantService::assertPassword($p);
            DB::update('users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT), 'must_change_password' => 0], ['id' => Auth::id()]);
            session_regenerate_id(true);
            Audit::log('password_changed', 'user', Auth::id());
            flash('success', 'Password changed.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('account');
    }

    public function setupTotp(): void
    {
        $this->requirePost();
        $row = DB::row('SELECT totp_secret, totp_enabled FROM users WHERE id = ?', [Auth::id()]);
        if (post('action') === 'disable') {
            if (!password_verify((string)($_POST['current'] ?? ''), (string)DB::value('SELECT password_hash FROM users WHERE id = ?', [Auth::id()]))) {
                flash('danger', 'Enter your current password to disable two-step verification.');
                redirect('account');
            }
            DB::update('users', ['totp_enabled' => 0, 'totp_secret' => Totp::generateSecret()], ['id' => Auth::id()]);
            Audit::log('mfa_disabled', 'user', Auth::id());
            flash('warning', 'Two-step verification disabled.');
        } elseif (Totp::verify($row['totp_secret'], (string)post('code'))) {
            DB::update('users', ['totp_enabled' => 1], ['id' => Auth::id()]);
            Audit::log('mfa_enabled', 'user', Auth::id());
            flash('success', 'Two-step verification enabled.');
        } else {
            flash('danger', 'Invalid code. Check the time on your phone and try again.');
        }
        redirect('account');
    }

    /** Release notes ("What's new"). Opening the page or dismissing the banner marks them as seen. */
    public function whatsNew(): void
    {
        $rows = DB::all("SELECT version, title, notes, applied_at FROM system_updates WHERE status IN ('applied','release_note') ORDER BY applied_at DESC, id DESC LIMIT 50");
        $latest = null;
        foreach ($rows as $r) {
            if ($latest === null || version_compare($r['version'], $latest, '>')) {
                $latest = $r['version'];
            }
        }
        $u = Auth::user();
        if ($latest && $u && !Auth::inSupportMode() && ($u['last_seen_version'] ?? null) !== $latest) {
            DB::update('users', ['last_seen_version' => $latest], ['id' => $u['id']]);
        }
        if (is_post()) {
            redirect_back();
        }
        View::render('whats_new', ['title' => t('menu.whats_new'), 'rows' => $rows, 'current' => \App\Core\Migrator::currentVersion()]);
    }
}
