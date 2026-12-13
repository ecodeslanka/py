<?php
declare(strict_types=1);

final class UsersController
{
    public function index(): void
    {
        Auth::authorize('users.view');
        $sql = "SELECT u.*, r.name role_name, r.is_system, b.name branch FROM users u LEFT JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id WHERE u.deleted_at IS NULL";
        $p = [];
        if ($q = input('q')) {
            $sql .= ' AND (u.name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($r = input_int('f_role')) {
            $sql .= ' AND u.role_id=?';
            $p[] = $r;
        }
        $page = paginate($sql . ' ORDER BY u.name', $p, input_int('per', 25));
        view('admin/users', ['page' => $page, 'title' => 'Users']);
    }

    public function create(): void
    {
        Auth::authorize('users.create');
        view('admin/user_form', ['u' => ['id' => 0, 'is_active' => 1, 'must_change_password' => 1], 'title' => 'Add user']);
    }

    public function edit(): void
    {
        Auth::authorize('users.edit');
        $u = $this->find(input_int('id'));
        view('admin/user_form', ['u' => $u, 'title' => 'Edit user']);
    }

    private function find(int $id): array
    {
        $u = DB::row('SELECT u.*, r.is_system FROM users u LEFT JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.deleted_at IS NULL', [$id]);
        if (!$u) {
            abort(404);
        }
        return $u;
    }

    private function superAdminRoleId(): int
    {
        return (int)DB::val('SELECT id FROM roles WHERE is_system=1 LIMIT 1');
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'users.edit' : 'users.create');
        $old = $id ? $this->find($id) : null;
        $d = [
            'name' => (string)input('name'), 'username' => strtolower((string)input('username')), 'email' => input('email') ?: null,
            'mobile' => input('mobile') ?: null, 'role_id' => input_int('role_id') ?: null, 'branch_id' => nullable_id(input('branch_id')),
            'employee_id' => nullable_id(input('employee_id')), 'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'must_change_password' => isset($_POST['must_change_password']) ? 1 : 0, 'description' => input('description') ?: null,
        ];
        $e = [];
        if ($d['name'] === '') $e['name'] = 'Full name is required.';
        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $d['username'])) $e['username'] = 'Username: 3–60 letters, numbers, dot, dash or underscore.';
        elseif ((int)DB::val('SELECT COUNT(*) FROM users WHERE username=? AND id<>?', [$d['username'], $id])) $e['username'] = 'This username is already used.';
        if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email address.';
        if (!$d['role_id']) $e['role_id'] = 'Choose a role.';
        $sa = $this->superAdminRoleId();
        if ($d['role_id'] === $sa && !Auth::isSuperAdmin()) $e['role_id'] = 'Only a Super Admin can give the Super Admin role.';
        if ($old && (int)$old['role_id'] === $sa && !Auth::isSuperAdmin()) abort(403, 'Only a Super Admin can change a Super Admin account.');
        if ($old && (int)$old['role_id'] === $sa && ($d['role_id'] !== $sa || !$d['is_active'])) {
            if ((int)DB::val('SELECT COUNT(*) FROM users WHERE role_id=? AND is_active=1 AND deleted_at IS NULL AND id<>?', [$sa, $id]) === 0) {
                $e['role_id'] = 'This is the last active Super Admin; it cannot be changed or deactivated.';
            }
        }
        if ($id === Auth::id() && !$d['is_active']) $e['is_active'] = 'You cannot deactivate yourself.';
        $pw = (string)($_POST['password'] ?? '');
        if (!$id || $pw !== '') {
            if ($m = Auth::validPassword($pw)) $e['password'] = $m;
            elseif ($pw !== (string)($_POST['password_confirmation'] ?? '')) $e['password_confirmation'] = 'Passwords do not match.';
            else $d['password'] = password_hash($pw, PASSWORD_BCRYPT);
        }
        if ($e) {
            keep_old();
            $_SESSION['_errors'] = $e;
            flash('error', 'Please fix the highlighted fields.');
            redirect($id ? 'users/edit' : 'users/create', $id ? ['id' => $id] : []);
        }
        clear_old();
        $d['updated_by'] = Auth::id();
        $d['updated_at'] = now();
        if ($id) {
            DB::update('users', $d, 'id=?', [$id]);
            unset($d['password']);
            audit('Updated user ' . $d['username'], 'users', $id, diff_props($old, $d));
        } else {
            $d['created_by'] = Auth::id();
            $d['created_at'] = now();
            $id = DB::insert('users', $d);
            unset($d['password']);
            audit('Created user ' . $d['username'], 'users', $id, ['new' => $d]);
        }
        flash('success', 'User saved.');
        redirect('users');
    }

    public function resetPassword(): void
    {
        Auth::authorize('users.edit');
        $u = $this->find(input_int('id'));
        if ((int)$u['is_system'] === 1 && !Auth::isSuperAdmin()) abort(403);
        $tmp = 'Yelo' . random_int(1000, 9999) . chr(random_int(97, 122)) . chr(random_int(97, 122));
        DB::run('UPDATE users SET password=?, must_change_password=1, failed_attempts=0, locked_until=NULL, updated_at=NOW() WHERE id=?', [password_hash($tmp, PASSWORD_BCRYPT), $u['id']]);
        audit('Reset password for ' . $u['username'], 'users', $u['id']);
        flash('success', "Temporary password for {$u['username']}: $tmp  — they must change it at the next sign-in.");
        back();
    }

    public function toggle(): void
    {
        Auth::authorize('users.edit');
        $u = $this->find(input_int('id'));
        if ((int)$u['id'] === Auth::id()) {
            throw new UserError('You cannot deactivate yourself.');
        }
        if ((int)$u['is_system'] === 1) {
            if (!Auth::isSuperAdmin()) abort(403);
            if ((int)$u['is_active'] === 1 && (int)DB::val('SELECT COUNT(*) FROM users WHERE role_id=? AND is_active=1 AND deleted_at IS NULL AND id<>?', [$u['role_id'], $u['id']]) === 0) {
                throw new UserError('The last active Super Admin cannot be deactivated.');
            }
        }
        $new = (int)$u['is_active'] ? 0 : 1;
        DB::run('UPDATE users SET is_active=?, locked_until=NULL, failed_attempts=0, updated_at=NOW() WHERE id=?', [$new, $u['id']]);
        audit(($new ? 'Activated' : 'Deactivated') . ' user ' . $u['username'], 'users', $u['id']);
        flash('success', 'User ' . ($new ? 'activated.' : 'deactivated.'));
        back();
    }

    public function delete(): void
    {
        Auth::authorize('users.delete');
        $u = $this->find(input_int('id'));
        if ((int)$u['id'] === Auth::id()) {
            throw new UserError('You cannot delete yourself.');
        }
        if ((int)$u['is_system'] === 1) {
            throw new UserError('A Super Admin account cannot be deleted.');
        }
        DB::run('UPDATE users SET deleted_at=NOW(), is_active=0, username=CONCAT(username, "#del", id) WHERE id=?', [$u['id']]);
        audit('Deleted user ' . $u['username'], 'users', $u['id'], ['old' => array_diff_key($u, ['password' => 1])]);
        flash('success', 'User deleted.');
        back();
    }
}
