<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    protected array $public = ['login', 'register', 'forgot'];
    protected bool $needsShop = false;

    private function sideData(): array
    {
        return [
            'slides' => DB::all('SELECT * FROM login_slides WHERE status = "active" ORDER BY sort_order, id'),
            'clients' => DB::all('SELECT * FROM our_clients WHERE status = "active" ORDER BY sort_order, id'),
        ];
    }

    public function login(): void
    {
        if (Auth::user()) {
            redirect(url(Auth::isSuperadmin() && !Tenant::shopId() ? 'admin' : 'dashboard'));
        }
        $error = null;
        if (is_post()) {
            [$ok, $error] = Auth::attempt((string)input('email', ''), (string)($_POST['password'] ?? ''));
            if ($ok) {
                redirect(url(Auth::isSuperadmin() ? 'admin' : 'dashboard'));
            }
        }
        View::render('auth/login', $this->sideData() + ['title' => 'Sign in', 'error' => $error, 'email' => input('email', '')], 'blank');
    }

    public function register(): void
    {
        if (setting('allow_registration', '1') !== '1') {
            View::abort(404, 'Self registration is disabled. Contact ' . POWERED_BY . '.');
        }
        $errors = [];
        $old = $_POST;
        if (is_post()) {
            $shopName = trim((string)input('shop_name'));
            $name = trim((string)input('name'));
            $email = strtolower(trim((string)input('email')));
            $mobile = trim((string)input('mobile'));
            $pass = (string)($_POST['password'] ?? '');
            if ($shopName === '' || mb_strlen($shopName) > 150) $errors[] = 'Shop name is required.';
            if ($name === '') $errors[] = 'Your name is required.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
            if ($mobile !== '' && !Nic::validMobile($mobile)) $errors[] = 'Enter a valid mobile number (e.g. 0771234567).';
            if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
            if ($pass !== (string)($_POST['password_confirm'] ?? '')) $errors[] = 'Passwords do not match.';
            if (!$errors && DB::value('SELECT id FROM users WHERE email = ?', [$email])) $errors[] = 'An account with this email already exists. Please sign in.';
            if (Auth::tooManyAttempts($email)) $errors[] = 'Too many attempts. Try again later.';
            if (!$errors) {
                ShopProvisioner::create(
                    ['name' => $shopName, 'phone' => $mobile, 'address' => trim((string)input('address')), 'email' => $email],
                    ['name' => $name, 'email' => $email, 'mobile' => $mobile, 'password' => $pass],
                    input('demo') === '1'
                );
                $user = DB::one('SELECT * FROM users WHERE email = ?', [$email]);
                Auth::login($user);
                flash('success', 'Welcome to TailorMate! Your ' . (int)setting('trial_days', '14') . '-day trial has started.');
                redirect(url('dashboard'));
            }
        }
        View::render('auth/register', $this->sideData() + ['title' => 'Create your shop', 'errors' => $errors, 'old' => $old], 'blank');
    }

    public function forgot(): void
    {
        View::render('auth/forgot', $this->sideData() + ['title' => 'Forgot password'], 'blank');
    }

    public function logout(): void
    {
        $this->requirePost();
        Audit::log('logout', 'user', Auth::id());
        Auth::logout();
        redirect(url('auth/login'));
    }
}
