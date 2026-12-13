<?php
declare(strict_types=1);

final class RolesController
{
    public function index(): void
    {
        Auth::authorize('roles.view');
        $roles = DB::all('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id=r.id AND u.deleted_at IS NULL) users FROM roles r ORDER BY r.is_system DESC, r.id');
        $id = input_int('id') ?: (int)($roles[1]['id'] ?? $roles[0]['id'] ?? 0);
        $role = null;
        foreach ($roles as $r) {
            if ((int)$r['id'] === $id) {
                $role = $r;
            }
        }
        $perms = $role ? array_flip(DB::col('SELECT permission FROM role_permissions WHERE role_id=?', [$role['id']])) : [];
        view('admin/roles', ['roles' => $roles, 'role' => $role, 'perms' => $perms, 'title' => 'Roles & permissions']);
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'roles.edit' : 'roles.create');
        $name = trim((string)input('name'));
        if ($name === '' || mb_strlen($name) > 80) {
            throw new UserError('Role name is required (max 80 characters).');
        }
        if ((int)DB::val('SELECT COUNT(*) FROM roles WHERE name=? AND id<>?', [$name, $id])) {
            throw new UserError('A role with this name already exists.');
        }
        if ($id) {
            $r = DB::row('SELECT * FROM roles WHERE id=?', [$id]);
            if (!$r) abort(404);
            if ((int)$r['is_system']) throw new UserError('The Super Admin role cannot be renamed.');
            DB::run('UPDATE roles SET name=?, description=?, updated_at=NOW() WHERE id=?', [$name, input('description') ?: null, $id]);
            audit('Renamed role ' . $r['name'] . ' → ' . $name, 'roles', $id);
        } else {
            $id = DB::insert('roles', ['name' => $name, 'description' => input('description') ?: null, 'is_system' => 0, 'created_at' => now(), 'updated_at' => now()]);
            if ($copy = input_int('copy_from')) {
                DB::run('INSERT INTO role_permissions (role_id, permission) SELECT ?, permission FROM role_permissions WHERE role_id=?', [$id, $copy]);
            }
            audit('Created role ' . $name, 'roles', $id);
        }
        flash('success', 'Role saved.');
        redirect('roles', ['id' => $id]);
    }

    public function savePermissions(): void
    {
        Auth::authorize('roles.edit');
        $id = input_int('id');
        $r = DB::row('SELECT * FROM roles WHERE id=?', [$id]);
        if (!$r) abort(404);
        if ((int)$r['is_system']) {
            throw new UserError('The Super Admin role always has every permission.');
        }
        if ((int)Auth::user()['role_id'] === $id && !Auth::isSuperAdmin()) {
            throw new UserError('You cannot change the permissions of your own role. Ask another administrator.');
        }
        $valid = array_flip(Perm::all());
        $new = array_values(array_filter((array)($_POST['perms'] ?? []), fn($p) => is_string($p) && isset($valid[$p])));
        $old = DB::col('SELECT permission FROM role_permissions WHERE role_id=?', [$id]);
        DB::tx(function () use ($id, $new) {
            DB::run('DELETE FROM role_permissions WHERE role_id=?', [$id]);
            foreach ($new as $p) {
                DB::run('INSERT INTO role_permissions (role_id, permission) VALUES (?,?)', [$id, $p]);
            }
        });
        audit('Changed permissions of role ' . $r['name'], 'roles', $id, ['added' => array_values(array_diff($new, $old)), 'removed' => array_values(array_diff($old, $new))]);
        flash('success', 'Permissions saved. They apply from the next page load.');
        redirect('roles', ['id' => $id]);
    }

    public function delete(): void
    {
        Auth::authorize('roles.delete');
        $id = input_int('id');
        $r = DB::row('SELECT * FROM roles WHERE id=?', [$id]);
        if (!$r) abort(404);
        if ((int)$r['is_system']) throw new UserError('The Super Admin role cannot be deleted.');
        if ((int)DB::val('SELECT COUNT(*) FROM users WHERE role_id=? AND deleted_at IS NULL', [$id])) {
            throw new UserError('This role has users. Move the users to another role first.');
        }
        DB::run('DELETE FROM roles WHERE id=?', [$id]);
        audit('Deleted role ' . $r['name'], 'roles', $id);
        flash('success', 'Role deleted.');
        redirect('roles');
    }
}
