<?php
declare(strict_types=1);

final class ProfileController extends Controller
{
    protected bool $needsShop = false;

    public function index(): void
    {
        $user = Auth::user();
        if (is_post()) {
            $name = trim((string)input('name'));
            $mobile = trim((string)input('mobile'));
            if ($name === '') {
                throw new DomainException('Name is required.');
            }
            $data = ['name' => $name, 'mobile' => $mobile ?: null, 'updated_at' => now()];
            $new = (string)($_POST['new_password'] ?? '');
            if ($new !== '') {
                if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) {
                    throw new DomainException('Current password is incorrect.');
                }
                if (strlen($new) < 8) {
                    throw new DomainException('New password must be at least 8 characters.');
                }
                if ($new !== (string)($_POST['confirm_password'] ?? '')) {
                    throw new DomainException('New passwords do not match.');
                }
                $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
                Audit::log('password.changed', 'user', (int)$user['id']);
            }
            DB::update('users', $data, 'id = ?', [$user['id']]);
            flash('success', 'Profile updated.');
            redirect(url('profile'));
        }
        $this->render('profile/index', ['title' => 'My Profile', 'user' => $user]);
    }
}
