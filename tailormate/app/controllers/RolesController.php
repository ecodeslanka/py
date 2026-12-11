<?php
declare(strict_types=1);

final class RolesController extends Controller
{
    public function index(): void
    {
        $this->authorize('roles.manage');
        $roles = DB::all('SELECT r.*, (SELECT COUNT(*) FROM shop_users su WHERE su.role_id = r.id AND su.status = "active") AS members,
                                 (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS perms
                          FROM roles r WHERE r.shop_id = ? ORDER BY r.is_owner DESC, r.name', [$this->shopId()]);
        $this->render('roles/index', ['title' => 'Roles & Permissions', 'roles' => $roles]);
    }

    public function form(): void
    {
        $this->authorize('roles.manage');
        $role = input_int('id') ? Tenant::owned('roles', input_int('id')) : null;
        $perms = $role ? array_column(DB::all('SELECT permission FROM role_permissions WHERE role_id = ?', [$role['id']]), 'permission') : [];
        $this->render('roles/form', ['title' => $role ? 'Edit role' : 'New role', 'role' => $role, 'perms' => $perms]);
    }

    public function save(): void
    {
        $this->requirePost();
        $this->authorize('roles.manage');
        $id = input_int('id');
        $name = trim((string)input('name'));
        if ($name === '') {
            throw new DomainException('Role name is required.');
        }
        $valid = Auth::allPermissionKeys();
        $perms = array_values(array_intersect((array)($_POST['perms'] ?? []), $valid));
        DB::tx(function () use ($id, $name, $perms, &$rid) {
            if ($id) {
                $role = Tenant::owned('roles', $id);
                if ($role['is_owner']) {
                    throw new DomainException('The Owner role always has full access and cannot be changed.');
                }
                DB::update('roles', ['name' => $name, 'updated_at' => now()], 'id = ?', [$id]);
                $rid = $id;
            } else {
                $rid = DB::insert('roles', ['shop_id' => $this->shopId(), 'name' => $name, 'created_at' => now()]);
            }
            DB::run('DELETE FROM role_permissions WHERE role_id = ?', [$rid]);
            foreach ($perms as $p) {
                DB::insert('role_permissions', ['role_id' => $rid, 'permission' => $p]);
            }
        });
        Audit::log('role.saved', 'role', (int)$rid, ['name' => $name, 'permissions' => $perms]);
        Auth::resetCache();
        flash('success', 'Role saved. Members get the new permissions on their next page load.');
        redirect(url('roles'));
    }

    public function delete(): void
    {
        $this->requirePost();
        $this->authorize('roles.manage');
        $role = Tenant::owned('roles', input_int('id'));
        if ($role['is_owner']) {
            throw new DomainException('The Owner role cannot be deleted.');
        }
        if (DB::value('SELECT id FROM shop_users WHERE role_id = ? LIMIT 1', [$role['id']])) {
            throw new DomainException('This role is assigned to staff. Reassign them first.');
        }
        DB::run('DELETE FROM roles WHERE id = ? AND shop_id = ?', [$role['id'], $this->shopId()]);
        Audit::log('role.deleted', 'role', (int)$role['id'], ['name' => $role['name']]);
        flash('success', 'Role deleted.');
        redirect(url('roles'));
    }
}
