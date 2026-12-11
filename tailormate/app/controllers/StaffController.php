<?php
declare(strict_types=1);

final class StaffController extends Controller
{
    public function index(): void
    {
        $this->authorize('users.view');
        $rows = DB::all(
            'SELECT su.*, u.name, u.email, u.mobile, u.last_login_at, r.name AS role_name, d.name AS designation_name,
                    (SELECT GROUP_CONCAT(b.name ORDER BY b.name SEPARATOR ", ") FROM shop_user_branches sb JOIN branches b ON b.id = sb.branch_id WHERE sb.shop_user_id = su.id) AS branch_names
             FROM shop_users su JOIN users u ON u.id = su.user_id LEFT JOIN roles r ON r.id = su.role_id LEFT JOIN designations d ON d.id = su.designation_id
             WHERE su.shop_id = ? ORDER BY su.status, su.is_owner DESC, u.name',
            [$this->shopId()]
        );
        $this->render('staff/index', ['title' => 'Staff', 'rows' => $rows]);
    }

    public function form(): void
    {
        $id = input_int('id');
        $this->authorize($id ? 'users.edit' : 'users.add');
        $su = null;
        $branchIds = [];
        if ($id) {
            $su = DB::one('SELECT su.*, u.name, u.email, u.mobile FROM shop_users su JOIN users u ON u.id = su.user_id WHERE su.id = ? AND su.shop_id = ?', [$id, $this->shopId()]);
            if (!$su) {
                View::abort(404);
            }
            $branchIds = array_map('intval', array_column(DB::all('SELECT branch_id FROM shop_user_branches WHERE shop_user_id = ?', [$id]), 'branch_id'));
        }
        $this->render('staff/form', [
            'title' => $id ? 'Edit staff member' : 'Add staff member', 'su' => $su, 'branchIds' => $branchIds,
            'roles' => DB::all('SELECT id, name, is_owner FROM roles WHERE shop_id = ? ORDER BY is_owner DESC, name', [$this->shopId()]),
            'designations' => DB::all('SELECT id, name FROM designations WHERE shop_id = ? AND status = "active" ORDER BY name', [$this->shopId()]),
            'branches' => DB::all('SELECT id, name FROM branches WHERE shop_id = ? AND status = "active" ORDER BY name', [$this->shopId()]),
        ]);
    }

    public function save(): void
    {
        $this->requirePost();
        $id = input_int('id');
        $this->authorize($id ? 'users.edit' : 'users.add');
        $shopId = $this->shopId();
        $name = trim((string)input('name'));
        $email = strtolower(trim((string)input('email')));
        $mobile = trim((string)input('mobile')) ?: null;
        $canLogin = input('can_login') === '1' ? 1 : 0;
        $password = (string)($_POST['password'] ?? '');
        $roleId = Tenant::ref('roles', input_int('role_id'));
        $desigId = Tenant::ref('designations', input_int('designation_id'));
        $allBranches = input('all_branches') === '1' ? 1 : 0;
        $branches = array_values(array_filter(array_map('intval', (array)($_POST['branches'] ?? [])), fn($b) => (bool)DB::value('SELECT id FROM branches WHERE id = ? AND shop_id = ?', [$b, $shopId])));
        if ($name === '') {
            throw new DomainException('Name is required.');
        }
        if ($mobile && !Nic::validMobile($mobile)) {
            throw new DomainException('Mobile number is not valid.');
        }
        if ($canLogin && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('A valid email is required for staff who can sign in.');
        }
        if ($canLogin && !$roleId) {
            throw new DomainException('Select a role for staff who can sign in.');
        }
        if (!$allBranches && !$branches) {
            throw new DomainException('Assign at least one branch.');
        }
        if ($roleId && !Auth::can('roles.manage') && DB::value('SELECT is_owner FROM roles WHERE id = ?', [$roleId])) {
            throw new DomainException('Only users who manage roles can assign the Owner role.');
        }
        DB::tx(function () use ($id, $shopId, $name, $email, $mobile, $canLogin, $password, $roleId, $desigId, $allBranches, $branches) {
            if ($id) {
                $su = DB::one('SELECT * FROM shop_users WHERE id = ? AND shop_id = ? FOR UPDATE', [$id, $shopId]);
                if (!$su) {
                    throw new DomainException('Staff member not found.');
                }
                if ($su['is_owner'] && !Auth::isSuperadmin() && (int)$su['user_id'] !== Auth::id()) {
                    throw new DomainException('The shop owner can only be edited by themselves.');
                }
                $user = DB::one('SELECT * FROM users WHERE id = ?', [$su['user_id']]);
                $shared = (int)DB::value('SELECT COUNT(*) FROM shop_users WHERE user_id = ? AND shop_id <> ?', [$user['id'], $shopId]);
                $upd = ['name' => $name, 'mobile' => $mobile, 'updated_at' => now()];
                if ($canLogin && $email !== $user['email']) {
                    if ($shared) {
                        throw new DomainException('This login is shared with another shop; its email cannot be changed here.');
                    }
                    if (DB::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $user['id']])) {
                        throw new DomainException('Another account already uses this email.');
                    }
                    $upd['email'] = $email;
                }
                if ($password !== '') {
                    if (strlen($password) < 8) {
                        throw new DomainException('Password must be at least 8 characters.');
                    }
                    if ($shared && !Auth::isSuperadmin()) {
                        throw new DomainException('This login is shared with another shop; ask the user to change their own password.');
                    }
                    $upd['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                    Audit::log('staff.password_reset', 'shop_user', $id);
                }
                DB::update('users', $upd, 'id = ?', [$user['id']]);
                $suUpd = ['designation_id' => $desigId, 'can_login' => $su['is_owner'] ? 1 : $canLogin, 'all_branches' => $su['is_owner'] ? 1 : $allBranches, 'updated_at' => now()];
                if (!$su['is_owner']) {
                    $suUpd['role_id'] = $roleId;
                }
                DB::update('shop_users', $suUpd, 'id = ?', [$id]);
                $suId = $id;
            } else {
                $userId = null;
                if ($canLogin) {
                    if (strlen($password) < 8) {
                        throw new DomainException('Set a password of at least 8 characters.');
                    }
                    $existing = DB::one('SELECT id FROM users WHERE email = ?', [$email]);
                    if ($existing) {
                        if (DB::value('SELECT id FROM shop_users WHERE user_id = ? AND shop_id = ?', [$existing['id'], $shopId])) {
                            throw new DomainException('This person is already a member of this shop.');
                        }
                        throw new DomainException('An account already uses this email. Use a different email for this shop.');
                    }
                }
                $userId = DB::insert('users', [
                    'name' => $name,
                    'email' => $canLogin ? $email : ('nologin-' . bin2hex(random_bytes(8)) . '@staff.invalid'),
                    'mobile' => $mobile, 'password_hash' => password_hash($canLogin ? $password : bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                    'status' => 'active', 'created_at' => now(),
                ]);
                $suId = DB::insert('shop_users', [
                    'shop_id' => $shopId, 'user_id' => $userId, 'role_id' => $roleId, 'designation_id' => $desigId,
                    'can_login' => $canLogin, 'all_branches' => $allBranches, 'status' => 'active', 'created_at' => now(),
                ]);
            }
            DB::run('DELETE FROM shop_user_branches WHERE shop_user_id = ?', [$suId]);
            foreach ($branches as $b) {
                DB::insert('shop_user_branches', ['shop_user_id' => $suId, 'branch_id' => $b]);
            }
            Audit::log($id ? 'staff.updated' : 'staff.created', 'shop_user', (int)$suId, ['name' => $name, 'role' => $roleId]);
        });
        flash('success', 'Staff member saved.');
        redirect(url('staff'));
    }

    public function toggle(): void
    {
        $this->requirePost();
        $this->authorize('users.delete');
        $su = DB::one('SELECT * FROM shop_users WHERE id = ? AND shop_id = ?', [input_int('id'), $this->shopId()]);
        if (!$su) {
            View::abort(404);
        }
        if ($su['is_owner']) {
            throw new DomainException('The shop owner cannot be disabled.');
        }
        if ((int)$su['user_id'] === Auth::id()) {
            throw new DomainException('You cannot disable your own account.');
        }
        $new = $su['status'] === 'active' ? 'disabled' : 'active';
        DB::update('shop_users', ['status' => $new, 'updated_at' => now()], 'id = ?', [$su['id']]);
        Audit::log('staff.' . $new, 'shop_user', (int)$su['id']);
        flash('success', 'Staff member ' . ($new === 'active' ? 'enabled' : 'disabled') . '.');
        redirect(url('staff'));
    }
}
