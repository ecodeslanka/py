<?php
// Super admin: list of institutes (SaaS tenants)
if (is_post()) {
    $id = (int)post('id');
    $inst = q1('SELECT * FROM institutes WHERE id = ?', [$id]);
    if ($inst) {
        $a = post('action');
        if ($a === 'toggle') {
            $new = $inst['active'] ? 0 : 1;
            q('UPDATE institutes SET active = ? WHERE id = ?', [$new, $id]);
            audit($new ? 'activate' : 'deactivate', 'institute', $id, ($new ? 'Activated' : 'Deactivated') . ' institute ' . $inst['name'], [['Status', $inst['active'] ? 'Active' : 'Inactive', $new ? 'Active' : 'Inactive']], $id);
            flash('Institute ' . ($new ? 'activated.' : 'deactivated. Its users can no longer log in.'));
        } elseif ($a === 'delete') {
            if (post('confirm_name') !== $inst['name']) {
                flash('Type the exact institute name to delete it.', 'danger');
            } else {
                $pdo = db();
                $pdo->beginTransaction();
                $sids = 'SELECT id FROM students WHERE institute_id = ' . $id;
                $cids = 'SELECT id FROM classes WHERE institute_id = ' . $id;
                foreach (["DELETE FROM attendance WHERE institute_id = $id", "DELETE FROM payments WHERE institute_id = $id",
                          "DELETE FROM student_classes WHERE student_id IN ($sids)", "DELETE FROM class_schedules WHERE class_id IN ($cids)",
                          "DELETE FROM students WHERE institute_id = $id", "DELETE FROM classes WHERE institute_id = $id",
                          "DELETE FROM grades WHERE institute_id = $id", "DELETE FROM subjects WHERE institute_id = $id", "DELETE FROM teachers WHERE institute_id = $id",
                          "DELETE FROM sms_log WHERE institute_id = $id", "DELETE FROM settings WHERE institute_id = $id",
                          "DELETE FROM users WHERE institute_id = $id", "DELETE FROM roles WHERE institute_id = $id", "DELETE FROM institutes WHERE id = $id"] as $sql) {
                    $pdo->exec($sql);
                }
                $pdo->commit();
                audit('delete', 'institute', $id, 'Deleted institute ' . $inst['name'] . ' and all its data', [], null);
                flash('Institute deleted.');
            }
        }
    }
    redirect('super');
}

$rows = q("SELECT i.*,
            (SELECT COUNT(*) FROM students s WHERE s.institute_id = i.id) students,
            (SELECT COUNT(*) FROM classes c WHERE c.institute_id = i.id) classes,
            (SELECT COUNT(*) FROM users u WHERE u.institute_id = i.id) users,
            (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.institute_id = i.id AND p.paid_at >= ?) month_collect,
            (SELECT MAX(created_at) FROM audit_log a WHERE a.institute_id = i.id) last_activity,
            (SELECT u.username FROM users u JOIN roles r ON r.id = u.role_id WHERE u.institute_id = i.id AND r.is_admin = 1 ORDER BY u.id LIMIT 1) admin_user
           FROM institutes i ORDER BY i.active DESC, i.name", [month_start()])->fetchAll();
$tot = ['inst' => count($rows), 'active' => count(array_filter($rows, fn($r) => $r['active'])), 'students' => array_sum(array_column($rows, 'students')), 'users' => array_sum(array_column($rows, 'users'))];

layout_start('Institutes', 'super');
?>
<div class="page-head">
    <div><h2>Institutes</h2><p>Manage all tuition institutes on <?= e(setting('platform_name')) ?></p></div>
    <div class="actions"><a class="btn fab" href="<?= url('super-institute') ?>"><?= icon('plus') ?><span>New institute</span></a></div>
</div>
<div class="grid g-4 mb">
    <div class="kpi hero"><div class="k-ico"><?= icon('home') ?></div><div class="k-label">Institutes</div><div class="k-value"><?= $tot['inst'] ?></div><div class="k-sub"><?= $tot['active'] ?> active</div></div>
    <div class="kpi"><div class="k-ico"><?= icon('users') ?></div><div class="k-label">Students</div><div class="k-value"><?= $tot['students'] ?></div></div>
    <div class="kpi"><div class="k-ico"><?= icon('user') ?></div><div class="k-label">Users</div><div class="k-value"><?= $tot['users'] ?></div></div>
    <div class="kpi"><div class="k-ico" style="background:var(--bad-bg);color:var(--bad)"><?= icon('x') ?></div><div class="k-label">Inactive</div><div class="k-value"><?= $tot['inst'] - $tot['active'] ?></div></div>
</div>
<?php if (!$rows): ?>
    <div class="card empty"><div class="empty-ico">🏫</div><h3>No institutes yet</h3><p>Create the first institute with its admin user.</p><a class="btn" href="<?= url('super-institute') ?>"><?= icon('plus') ?> New institute</a></div>
<?php else: ?>
<div class="card p0">
    <table class="table rtable">
        <thead><tr><th>Institute</th><th>Admin</th><th class="right">Students</th><th class="right">Users</th><th class="right">This month</th><th>Last activity</th><th>Status</th><th class="right">Actions</th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr>
                <td class="cell-main"><div class="who"><div class="avatar" style="width:38px;height:38px;font-size:13px"><?= e(initials($r['name'])) ?></div><div><strong><?= e($r['name']) ?></strong><small><?= e($r['mobile'] ?: $r['email'] ?: '') ?></small></div></div></td>
                <td data-label="Admin"><code class="small"><?= e($r['admin_user'] ?: '—') ?></code></td>
                <td data-label="Students" class="right"><?= (int)$r['students'] ?></td>
                <td data-label="Users" class="right"><?= (int)$r['users'] ?></td>
                <td data-label="This month" class="right"><?= money0($r['month_collect']) ?></td>
                <td data-label="Last activity"><span class="small"><?= $r['last_activity'] ? date('d M, g:i A', strtotime($r['last_activity'])) : '—' ?></span></td>
                <td data-label="Status"><span class="badge <?= $r['active'] ? 'good' : 'bad' ?>"><span class="status-dot <?= $r['active'] ? '' : 'off' ?>"></span><?= $r['active'] ? 'Active' : 'Inactive' ?></span></td>
                <td class="actions">
                    <a class="btn btn-xs" href="<?= url('super-open?id=' . $r['id']) ?>"><?= icon('eye', 14) ?> Open</a>
                    <a class="btn btn-xs btn-light" href="<?= url('super-institute?id=' . $r['id']) ?>"><?= icon('edit', 14) ?> Edit</a>
                    <form method="post" style="display:inline" data-confirm="<?= $r['active'] ? 'Deactivate' : 'Activate' ?> <?= e($r['name']) ?>?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button class="btn btn-xs <?= $r['active'] ? 'btn-ghost' : 'btn-good' ?>" type="submit"><?= $r['active'] ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <button class="btn btn-xs btn-danger" type="button" data-del='<?= e(json_encode(['id' => $r['id'], 'name' => $r['name']])) ?>'><?= icon('trash', 14) ?></button>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table>
</div>
<?php endif; ?>
<div class="modal" id="delModal" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><h3>Delete institute</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id">
            <div class="alert alert-danger">This permanently deletes <b data-name></b> with all its students, classes, payments, attendance and users. Consider deactivating instead.</div>
            <div class="field"><label>Type the institute name to confirm</label><input type="text" name="confirm_name" required autocomplete="off"></div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-danger" type="submit">Delete forever</button></div>
        </form>
    </div>
</div>
<script>
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-del]'); if (!b) return;
    const d = JSON.parse(b.dataset.del), m = document.getElementById('delModal');
    m.querySelector('[name=id]').value = d.id; m.querySelector('[data-name]').textContent = d.name; App.modal.open('delModal');
});
</script>
<?php layout_end();
