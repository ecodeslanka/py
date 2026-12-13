<?php
declare(strict_types=1);

final class AuthController
{
    public function login(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        $error = null;
        if (is_post()) {
            // Rate limit: 5 tries per minute per IP (session + file based)
            $key = STORAGE_PATH . '/logs/rl_' . md5(client_ip()) . '.json';
            $hits = is_file($key) ? (json_decode((string)file_get_contents($key), true) ?: []) : [];
            $hits = array_values(array_filter($hits, fn($t) => $t > time() - 60));
            if (count($hits) >= 5) {
                $error = 'Too many sign-in attempts from this computer. Wait one minute and try again.';
            } else {
                $hits[] = time();
                @file_put_contents($key, json_encode($hits));
                $error = Auth::attempt((string)input('username', ''), (string)($_POST['password'] ?? ''));
                if ($error === null) {
                    @unlink($key);
                    $to = $_SESSION['intended'] ?? null;
                    unset($_SESSION['intended']);
                    if ($to && str_starts_with($to, '/') && !str_contains($to, 'auth/')) {
                        header('Location: ' . $to);
                        exit;
                    }
                    redirect('dashboard');
                }
            }
        }
        view('auth/login', ['error' => $error, 'title' => 'Sign in'], 'blank');
    }

    public function logout(): void
    {
        if (is_post()) {
            if (Auth::check()) {
                audit('Logged out', 'users', Auth::id(), [], 'auth');
            }
            Auth::logout();
            flash('success', 'You have signed out.');
        }
        redirect('auth/login');
    }

    public function password(): void
    {
        $u = Auth::user();
        $errors = [];
        if (is_post()) {
            $cur = (string)($_POST['current'] ?? '');
            $new = (string)($_POST['password'] ?? '');
            $conf = (string)($_POST['password_confirmation'] ?? '');
            if (!password_verify($cur, (string)DB::val('SELECT password FROM users WHERE id=?', [$u['id']]))) {
                $errors['current'] = 'Current password is not correct.';
            }
            if ($m = Auth::validPassword($new)) {
                $errors['password'] = $m;
            } elseif ($new !== $conf) {
                $errors['password_confirmation'] = 'Passwords do not match.';
            } elseif ($new === $cur) {
                $errors['password'] = 'Choose a password different from the current one.';
            }
            if (!$errors) {
                DB::run('UPDATE users SET password=?, must_change_password=0, updated_at=NOW() WHERE id=?', [password_hash($new, PASSWORD_BCRYPT), $u['id']]);
                audit('Changed own password', 'users', $u['id'], [], 'auth');
                flash('success', 'Password changed.');
                redirect('dashboard');
            }
        }
        view('auth/password', ['errors' => $errors, 'title' => 'Change password', 'forced' => (int)$u['must_change_password'] === 1]);
    }
}
