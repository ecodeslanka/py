<?php
if (is_post() && post('action') === 'delete') {
    require_perm('students.delete');
    $st = own('students', post('id'));
    if ($st) {
        $paid = (float)qv('SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id = ?', [$st['id']]);
        $att = (int)qv('SELECT COUNT(*) FROM attendance WHERE student_id = ?', [$st['id']]);
        q('DELETE FROM students WHERE id = ? AND institute_id = ?', [$st['id'], iid()]);
        audit('delete', 'student', $st['id'], "Deleted student {$st['name']} (#" . student_code($st) . ", mobile {$st['mobile']}) with $att attendance records and " . money($paid) . ' of payments');
        flash('Student deleted.');
    }
    redirect('students');
}

$search = get('q');
$classId = (int)get('class_id');
$filter = get('filter');
$where = ['s.institute_id = ?'];
$params = [iid()];
if ($search !== '') {
    $where[] = '(s.name LIKE ? OR s.mobile LIKE ? OR s.custom_id = ? OR s.student_no = ? OR s.parent_name LIKE ?)';
    array_push($params, "%$search%", "%$search%", $search, ctype_digit($search) ? (int)$search : -1, "%$search%");
}
if ($classId) {
    $where[] = 'EXISTS (SELECT 1 FROM student_classes x WHERE x.student_id = s.id AND x.class_id = ? AND x.active = 1)';
    $params[] = $classId;
}
if ($filter === 'admission') {
    $where[] = "s.admission_fee > (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.student_id = s.id AND p.pay_type = 'admission')";
}
$sql = "SELECT s.*, (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') FROM student_classes sc JOIN classes c ON c.id = sc.class_id WHERE sc.student_id = s.id AND sc.active = 1) class_names,
        s.admission_fee - (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.student_id = s.id AND p.pay_type = 'admission') adm_balance
        FROM students s" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY s.student_no DESC LIMIT 500';
$rows = q($sql, $params)->fetchAll();
$total = (int)qv('SELECT COUNT(*) FROM students WHERE institute_id = ?', [iid()]);

layout_start('Students', 'students');
?>
<div class="page-head">
    <div><h2>Students</h2><p><?= $total ?> students registered</p></div>
    <div class="actions"><?php if (can('qr.assign')): ?><a class="btn btn-light hide-m" href="<?= url('assign-qr') ?>"><?= icon('qr') ?> Assign QR cards</a><?php endif; ?><?php if (can('students.create')): ?><a class="btn fab" href="<?= url('student-form') ?>"><?= icon('plus') ?><span>New student</span></a><?php endif; ?></div>
</div>

<form class="card" method="get" style="padding:14px">
    <div class="form-grid cols-4" style="align-items:end">
        <div class="field span-2"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, ID, mobile, parent…"></div>
        <div class="field"><select name="class_id" data-clear="1" data-placeholder="All classes" onchange="this.form.submit()"><option value=""></option><?= class_options($classId) ?></select></div>
        <div class="flex">
            <select name="filter" class="no-s2" onchange="this.form.submit()" style="flex:1"><option value="">All students</option><option value="admission" <?= $filter === 'admission' ? 'selected' : '' ?>>Admission pending</option></select>
            <button class="btn btn-icon" type="submit" aria-label="Search"><?= icon('search', 18) ?></button>
        </div>
    </div>
</form>

<?php if (!$rows): ?>
    <div class="card empty"><div class="empty-ico">🎓</div><h3>No students found</h3><p><?= $search || $classId ? 'Try a different search.' : 'Register your first student.' ?></p><?php if (can('students.create')): ?><a class="btn" href="<?= url('student-form') ?>"><?= icon('plus') ?> New student</a><?php endif; ?></div>
<?php else: ?>
<div class="card p0">
    <div class="table-wrap">
    <table class="table rtable">
        <thead><tr><th>ID</th><th>Student</th><th>Mobile</th><th>Classes</th><th>Status</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $s): ?>
            <tr>
                <td class="hide-m"><span class="badge dark">#<?= e(student_code($s)) ?></span></td>
                <td class="cell-main"><a class="who" href="<?= url('student?id=' . $s['id']) ?>" style="color:inherit">
                    <div class="avatar"><?= e(initials($s['name'])) ?></div>
                    <div><strong><?= e($s['name']) ?></strong><small><span class="hide-d">#<?= e(student_code($s)) ?> · </span><?= e($s['parent_name'] ?: '') ?></small></div></a></td>
                <td data-label="Mobile"><a href="tel:<?= e($s['mobile']) ?>"><?= e($s['mobile']) ?></a></td>
                <td data-label="Classes"><span class="small"><?= e($s['class_names'] ?: '—') ?></span></td>
                <td data-label="Status">
                    <?php if ((float)$s['adm_balance'] > 0): ?><span class="badge warn">Admission pending</span><?php else: ?><span class="badge good">OK</span><?php endif; ?>
                    <?php if ($s['qr_code']): ?><span class="badge primary"><?= icon('qr', 12) ?> QR</span><?php endif; ?>
                </td>
                <td class="actions">
                    <a class="btn btn-xs btn-light" href="<?= url('student?id=' . $s['id']) ?>"><?= icon('eye', 14) ?> View</a>
                    <?php if (can('idcards.view')): ?><a class="btn btn-xs btn-light" href="<?= url('card?t=' . $s['token']) ?>" target="_blank"><?= icon('card', 14) ?> Card</a><?php endif; ?>
                    <?php if (can('students.edit')): ?><a class="btn btn-xs btn-ghost" href="<?= url('student-form?id=' . $s['id']) ?>" aria-label="Edit"><?= icon('edit', 14) ?></a><?php endif; ?>
                    <?php if (can('students.delete')): ?><form method="post" style="display:inline" data-confirm="Delete student <?= e($s['name']) ?>? All attendance and payments will be deleted.">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button class="btn btn-xs btn-danger" type="submit" aria-label="Delete"><?= icon('trash', 14) ?></button>
                    </form><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>
<?php layout_end();
