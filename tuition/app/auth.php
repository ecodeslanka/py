<?php
// Authentication, tenancy (institute context) and role permissions.

/** All permissions, grouped. Key => label. Page access and button access. */
function permission_catalog(): array
{
    $crud = fn($k, $n) => ["$k.view" => "View $n", "$k.create" => "Add $n", "$k.edit" => "Edit $n", "$k.delete" => "Delete $n"];
    return [
        'Dashboard' => ['dashboard.view' => 'View dashboard', 'dashboard.money' => 'See money figures on dashboard'],
        'Students' => $crud('students', 'students') + ['students.sms' => 'Send student ID SMS'],
        'Classes' => $crud('classes', 'classes'),
        'Grades' => $crud('grades', 'grades'),
        'Subjects' => $crud('subjects', 'subjects'),
        'Teachers' => $crud('teachers', 'teachers'),
        'Attendance' => ['attendance.scan' => 'Quick attendance (scan / type ID)', 'attendance.mark' => 'Manual attendance panel', 'attendance.remove' => 'Remove attendance'],
        'Payments' => ['payments.collect' => 'Collect payments', 'payments.delete' => 'Delete payments'],
        'ID cards' => ['idcards.view' => 'View / send ID card', 'idcards.print' => 'Bulk print ID cards (A4 PDF)', 'idcards.design' => 'Change ID card design', 'qr.assign' => 'Assign QR cards'],
        'Reports' => ['reports.overview' => 'Overview report', 'reports.attendance' => 'Attendance report', 'reports.payments' => 'Payments report',
            'reports.unpaid' => 'Not paid report', 'reports.classes' => 'Classes & commission report', 'reports.export' => 'Export CSV / print reports'],
        'Audit log' => ['audit.view' => 'View audit log', 'audit.export' => 'Export audit log'],
        'SMS' => ['sms.log' => 'View SMS log'],
        'Settings' => ['settings.institute' => 'Institute settings', 'settings.fees' => 'Fees & attendance settings', 'settings.sms' => 'Dialog eSMS settings'],
        'Users & roles' => ['users.view' => 'View users', 'users.create' => 'Add users', 'users.edit' => 'Edit / deactivate users', 'users.delete' => 'Delete users', 'roles.manage' => 'Manage roles & permissions'],
    ];
}

function all_permissions(): array
{
    $all = [];
    foreach (permission_catalog() as $g) $all = array_merge($all, array_keys($g));
    return $all;
}

function default_role_defs(): array
{
    return [
        'Admin' => ['Full access to everything in the institute', 1, []],
        'Cashier' => ['Front desk: registration, attendance and payments', 0, ['dashboard.view', 'dashboard.money', 'students.view', 'students.create', 'students.edit', 'students.sms',
            'classes.view', 'attendance.scan', 'attendance.mark', 'payments.collect', 'idcards.view', 'qr.assign', 'reports.payments', 'reports.unpaid', 'reports.export']],
        'Teacher' => ['Classes and attendance', 0, ['dashboard.view', 'students.view', 'classes.view', 'attendance.scan', 'attendance.mark', 'reports.attendance', 'idcards.view']],
        'Coordinator' => ['Attendance, classes and reports', 0, ['dashboard.view', 'students.view', 'classes.view', 'attendance.scan', 'attendance.mark', 'attendance.remove',
            'reports.overview', 'reports.attendance', 'reports.unpaid', 'reports.classes', 'idcards.view']],
        'Student' => ['Very limited access', 0, ['dashboard.view']],
    ];
}

/** Create the default roles for a new institute. Returns name => id. */
function create_default_roles(int $inst, ?PDO $pdo = null): array
{
    $pdo = $pdo ?: db();
    $out = [];
    $st = $pdo->prepare('INSERT INTO roles (institute_id, name, description, permissions, is_admin, is_system) VALUES (?,?,?,?,?,1)');
    foreach (default_role_defs() as $name => [$desc, $admin, $perms]) {
        $st->execute([$inst, $name, $desc, json_encode($perms), $admin]);
        $out[$name] = (int)$pdo->lastInsertId();
    }
    return $out;
}

// ---------------------------------------------------------------- current user / institute
$GLOBALS['__iid_override'] = null;

/** Current institute id (null for a super admin who has not opened an institute). */
function iid(): ?int
{
    if ($GLOBALS['__iid_override'] !== null) return $GLOBALS['__iid_override'];
    $u = current_user();
    if (!$u) return null;
    if ($u['is_super']) return !empty($_SESSION['inst_id']) ? (int)$_SESSION['inst_id'] : null;
    return $u['institute_id'];
}

/** Force the institute context (used by public pages like the ID card). */
function set_iid(?int $id): void
{
    $GLOBALS['__iid_override'] = $id;
    setting('__reload');
}

/** Logged-in user, reloaded from the database on every request. */
function current_user()
{
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (empty($_SESSION['uid'])) return null;
    $u = q1('SELECT u.*, r.name role_name, r.permissions, r.is_admin, i.name inst_name, i.active inst_active
             FROM users u LEFT JOIN roles r ON r.id = u.role_id LEFT JOIN institutes i ON i.id = u.institute_id WHERE u.id = ?', [$_SESSION['uid']]);
    if (!$u || !$u['active'] || (!$u['is_super'] && (!$u['institute_id'] || !$u['inst_active']))) {
        $reason = !$u ? '' : (!$u['active'] ? 'Your account has been deactivated.' : 'Your institute account is deactivated. Contact the service provider.');
        $_SESSION = [];
        if ($reason) $_SESSION['flash'][] = ['danger', $reason];
        return null;
    }
    $u['id'] = (int)$u['id'];
    $u['institute_id'] = $u['institute_id'] ? (int)$u['institute_id'] : null;
    $u['is_super'] = (bool)$u['is_super'];
    $u['is_admin'] = (bool)$u['is_admin'];
    $u['perms'] = json_decode($u['permissions'] ?? '[]', true) ?: [];
    $user = $u;
    return $user;
}

function is_super(): bool
{
    $u = current_user();
    return $u && $u['is_super'];
}

function can(string $perm): bool
{
    $u = current_user();
    if (!$u) return false;
    if ($u['is_super'] || $u['is_admin']) return true;
    return in_array($perm, $u['perms'], true);
}

function can_any(array $perms): bool
{
    foreach ($perms as $p) if (can($p)) return true;
    return false;
}

function require_login(bool $api = false): void
{
    if (current_user()) return;
    if ($api) json_out(['ok' => false, 'error' => 'Session expired. Please log in again.'], 401);
    $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
    redirect('login');
}

function deny(bool $api = false): void
{
    if ($api) json_out(['ok' => false, 'error' => 'You do not have permission to do this.'], 403);
    http_response_code(403);
    layout_start('No access', '');
    echo '<div class="card empty"><div class="empty-ico">🔒</div><h2>No permission</h2><p>Your role does not allow this page or action. Ask your institute admin.</p><a class="btn" href="' . url(home_route()) . '">Go back</a></div>';
    layout_end();
    exit;
}

function require_perm($perms, bool $api = false): void
{
    if (!can_any((array)$perms)) deny($api);
}

/** First page this user may open. */
function home_route(): string
{
    if (is_super() && !iid()) return 'super';
    foreach (['dashboard.view' => 'dashboard', 'attendance.scan' => 'scan', 'attendance.mark' => 'attendance', 'students.view' => 'students', 'classes.view' => 'classes', 'reports.payments' => 'reports?tab=payments', 'idcards.view' => 'account'] as $p => $r) {
        if (can($p)) return $r;
    }
    return 'account';
}
