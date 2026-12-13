<?php
declare(strict_types=1);

final class AuditController
{
    public function index(): void
    {
        Auth::authorize('audit_log.view');
        $sql = 'SELECT a.*, u.name user_name, u.username FROM activity_log a LEFT JOIN users u ON u.id=a.causer_id WHERE 1=1';
        $p = [];
        if ($q = input('q')) {
            $sql .= ' AND (a.description LIKE ? OR a.subject_type LIKE ? OR a.properties LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($u = input_int('user')) {
            $sql .= ' AND a.causer_id=?';
            $p[] = $u;
        }
        if ($t = input('type')) {
            $sql .= ' AND a.subject_type=?';
            $p[] = $t;
        }
        if ($f = input('from')) {
            $sql .= ' AND a.created_at >= ?';
            $p[] = $f . ' 00:00:00';
        }
        if ($t2 = input('to')) {
            $sql .= ' AND a.created_at <= ?';
            $p[] = $t2 . ' 23:59:59';
        }
        $sql .= ' ORDER BY a.id DESC';
        if (input('export') && Auth::can('audit_log.export')) {
            csv_download('audit_log_' . date('Ymd') . '.csv', ['Time', 'User', 'Action', 'Record type', 'Record id', 'Changes', 'IP'], array_map(fn($r) => [$r['created_at'], $r['username'], $r['description'], $r['subject_type'], $r['subject_id'], $r['properties'], $r['ip']], DB::all($sql . ' LIMIT 50000', $p)));
        }
        $page = paginate($sql, $p, input_int('per', 50));
        $types = DB::col('SELECT DISTINCT subject_type FROM activity_log WHERE subject_type IS NOT NULL ORDER BY subject_type');
        $users = DB::all('SELECT id, name FROM users ORDER BY name');
        view('admin/audit', compact('page', 'types', 'users') + ['title' => 'Audit log']);
    }
}
