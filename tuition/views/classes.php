<?php
if (is_post() && post('action') === 'delete') {
    require_perm('classes.delete');
    $c = own('classes', post('id'));
    if ($c) {
        $n = (int)qv('SELECT COUNT(*) FROM student_classes WHERE class_id = ?', [$c['id']]);
        q('DELETE FROM classes WHERE id = ? AND institute_id = ?', [$c['id'], iid()]);
        audit('delete', 'class', $c['id'], "Deleted class {$c['name']} (fee " . money($c['fee']) . ", $n enrolments removed)");
        flash('Class deleted.');
    }
    redirect('classes');
}

$rows = q("SELECT c.*, g.name grade, s.name subject, t.name teacher,
            (SELECT COUNT(*) FROM student_classes sc WHERE sc.class_id = c.id AND sc.active = 1) students
           FROM classes c LEFT JOIN grades g ON g.id = c.grade_id LEFT JOIN subjects s ON s.id = c.subject_id
           LEFT JOIN teachers t ON t.id = c.teacher_id WHERE c.institute_id = ? ORDER BY c.active DESC, c.name", [iid()])->fetchAll();
$sched = [];
foreach (q('SELECT s.* FROM class_schedules s JOIN classes c ON c.id = s.class_id WHERE c.institute_id = ? ORDER BY s.day, s.start_time', [iid()]) as $r) $sched[$r['class_id']][] = $r;
$days = day_names();

function comm_text($type, $val)
{
    if ((float)$val <= 0) return '—';
    return $type === 'percent' ? rtrim(rtrim(number_format($val, 2), '0'), '.') . '%' : money0($val);
}

layout_start('Classes', 'classes');
?>
<div class="page-head">
    <div><h2>Classes</h2><p><?= count($rows) ?> classes</p></div>
    <div class="actions"><?php if (can('classes.create')): ?><a class="btn fab" href="<?= url('class-form') ?>"><?= icon('plus') ?><span>New class</span></a><?php endif; ?></div>
</div>

<?php if (!$rows): ?>
    <div class="card empty"><div class="empty-ico">📚</div><h3>No classes yet</h3><p>Create your first class with teacher, grade, fee, commissions and schedule.</p><a class="btn" href="<?= url('class-form') ?>"><?= icon('plus') ?> Create class</a></div>
<?php endif; ?>

<div class="grid g-3">
<?php foreach ($rows as $c): ?>
    <div class="card" style="margin:0;display:flex;flex-direction:column;<?= $c['active'] ? '' : 'opacity:.6' ?>">
        <div class="flex between" style="align-items:flex-start">
            <div class="flex-1">
                <h3 style="margin-bottom:4px"><?= e($c['name']) ?></h3>
                <div class="flex" style="gap:6px">
                    <?php if ($c['grade']): ?><span class="badge primary"><?= e($c['grade']) ?></span><?php endif; ?>
                    <?php if ($c['subject']): ?><span class="badge"><?= e($c['subject']) ?></span><?php endif; ?>
                    <?php if (!$c['active']): ?><span class="badge warn">Inactive</span><?php endif; ?>
                </div>
            </div>
            <div class="right"><div style="font-size:20px;font-weight:800"><?= money0($c['fee']) ?></div><div class="small muted">per month</div></div>
        </div>
        <div class="list-item" style="padding:10px 0 6px;border:0"><?= icon('teacher', 18) ?><span><?= e($c['teacher'] ?: 'No teacher') ?></span><span class="badge good" style="margin-left:auto"><?= (int)$c['students'] ?> students</span></div>
        <div class="grid g-3" style="gap:8px;margin:6px 0 10px">
            <div class="center" style="background:#fafaff;border-radius:10px;padding:6px"><div class="small muted">Teacher</div><strong><?= comm_text($c['teacher_comm_type'], $c['teacher_comm']) ?></strong></div>
            <div class="center" style="background:#fafaff;border-radius:10px;padding:6px"><div class="small muted">Institute</div><strong><?= comm_text($c['inst_comm_type'], $c['inst_comm']) ?></strong></div>
            <div class="center" style="background:#fafaff;border-radius:10px;padding:6px"><div class="small muted">Coordinator</div><strong><?= comm_text($c['coord_comm_type'], $c['coord_comm']) ?></strong></div>
        </div>
        <div class="flex-1">
            <?php foreach ($sched[$c['id']] ?? [] as $s): ?>
                <div class="small" style="padding:3px 0"><?= icon('clock', 14) ?> <strong><?= $days[$s['day']] ?></strong> <?= fmt_time($s['start_time']) ?> – <?= fmt_time($s['end_time']) ?><?= $s['description'] ? ' <span class="muted">· ' . e($s['description']) . '</span>' : '' ?></div>
            <?php endforeach; ?>
            <?php if (empty($sched[$c['id']])): ?><div class="small muted"><?= icon('clock', 14) ?> No schedule</div><?php endif; ?>
        </div>
        <div class="flex" style="margin-top:14px;padding-top:12px;border-top:1px dashed var(--line)">
            <?php if (can('attendance.mark')): ?><a class="btn btn-sm btn-light" href="<?= url('attendance?class_id=' . $c['id']) ?>"><?= icon('check', 16) ?> Attendance</a><?php endif; ?>
            <?php if (can('classes.edit')): ?><a class="btn btn-sm btn-ghost" href="<?= url('class-form?id=' . $c['id']) ?>"><?= icon('edit', 16) ?> Edit</a><?php endif; ?>
            <?php if (can('classes.delete')): ?><form method="post" style="margin-left:auto" data-confirm="Delete class <?= e($c['name']) ?>? Its attendance and enrolments will also be deleted.">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                <button class="btn btn-sm btn-danger btn-icon" type="submit" aria-label="Delete"><?= icon('trash', 16) ?></button>
            </form><?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php layout_end();
