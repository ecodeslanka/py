<?php
// Manual attendance & payment panel: pick any class & date (no time detection).
$classId = (int)get('class_id');
$date = get('date') ?: date('Y-m-d');
if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) $date = date('Y-m-d');
$month = get('month') ? get('month') . '-01' : month_start($date);
if (!preg_match('~^\d{4}-\d{2}-01$~', $month)) $month = month_start($date);
$class = $classId ? q1('SELECT c.*, t.name teacher, g.name grade FROM classes c LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN grades g ON g.id = c.grade_id WHERE c.id = ? AND c.institute_id = ?', [$classId, iid()]) : null;
$canPay = can('payments.collect');
$canRemove = can('attendance.remove');

$rows = [];
if ($class) {
    $rows = q("SELECT s.id, s.name, s.student_no, s.custom_id, s.mobile, sc.fee, sc.fee_type, sc.join_month,
                a.att_time, COALESCE(p.amt, 0) paid
               FROM student_classes sc JOIN students s ON s.id = sc.student_id
               LEFT JOIN attendance a ON a.student_id = s.id AND a.class_id = sc.class_id AND a.att_date = ?
               LEFT JOIN (SELECT student_id, SUM(amount) amt FROM payments WHERE class_id = ? AND month = ? AND pay_type = 'class' GROUP BY student_id) p ON p.student_id = s.id
               WHERE sc.class_id = ? AND sc.active = 1 ORDER BY s.name", [$date, $classId, $month, $classId])->fetchAll();
}
$today = today_schedule();
$present = count(array_filter($rows, fn($r) => $r['att_time']));

layout_start('Attendance & payments', 'attendance');
?>
<div class="page-head m-hide-title">
    <div><h2>Attendance & payments</h2><p>Select any class and date to mark attendance and collect fees manually.</p></div>
</div>

<form class="card" method="get" style="padding:14px">
    <div class="form-grid cols-4" style="align-items:end">
        <div class="field span-2"><label>Class</label><select name="class_id" data-placeholder="Select class" onchange="this.form.submit()"><option value=""></option><?= class_options($classId) ?></select></div>
        <div class="field"><label>Attendance date</label><input type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()"></div>
        <div class="field"><label>Payment month</label><input type="month" name="month" value="<?= e(substr($month, 0, 7)) ?>" onchange="this.form.submit()"></div>
    </div>
</form>

<?php if (!$class): ?>
    <div class="card">
        <div class="card-head"><h3>Today's classes</h3></div>
        <?php if (!$today): ?><p class="muted">No classes scheduled today. Choose any class above.</p><?php endif; ?>
        <div class="grid g-3">
            <?php foreach ($today as $t): ?>
                <a class="card" style="margin:0;color:inherit;border:1.5px solid var(--line)" href="?class_id=<?= $t['id'] ?>">
                    <strong><?= e($t['name']) ?></strong>
                    <div class="small muted"><?= fmt_time($t['start_time']) ?> – <?= fmt_time($t['end_time']) ?> · <?= e($t['teacher'] ?? '') ?></div>
                    <div class="flex between small mt"><div class="tl-bar flex-1"><span style="width:<?= $t['enrolled'] ? round($t['present'] / $t['enrolled'] * 100) : 0 ?>%"></span></div><span><?= $t['present'] ?>/<?= $t['enrolled'] ?></span></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="flex between">
            <div><h3 style="margin:0"><?= e($class['name']) ?></h3><div class="small muted"><?= e(implode(' · ', array_filter([$class['grade'], $class['teacher']]))) ?> · <?= date('D, d M Y', strtotime($date)) ?> · Fees for <?= month_label($month) ?></div></div>
            <div class="flex">
                <span class="badge good" style="font-size:14px;padding:6px 12px"><span id="presentCount"><?= $present ?></span> / <?= count($rows) ?> present</span>
                <button class="btn btn-sm btn-light" id="markAll" type="button">Mark all present</button>
            </div>
        </div>
        <input type="search" id="filter" class="mt" placeholder="Filter students…">
    </div>
    <?php if (!$rows): ?>
        <div class="card empty"><p>No students assigned to this class yet.</p><a class="btn" href="<?= url('student-form') ?>">Register student</a></div>
    <?php endif; ?>
    <div id="attList">
    <?php foreach ($rows as $r):
        $fee = (float)$r['fee']; $paid = (float)$r['paid'];
        $st = $fee <= 0 ? 'free' : ($paid >= $fee ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'));
        $notJoined = $r['join_month'] > $month;
    ?>
        <div class="att-row <?= $r['att_time'] ? 'present' : '' ?>" data-sid="<?= $r['id'] ?>" data-name="<?= e(mb_strtolower($r['name'] . ' ' . student_code($r))) ?>">
            <button type="button" class="att-toggle" aria-label="Toggle attendance"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg></button>
            <div class="flex-1 who"><div><strong><?= e($r['name']) ?></strong><small>#<?= e(student_code($r)) ?> · <span class="att-time"><?= $r['att_time'] ? 'In ' . fmt_time($r['att_time']) : 'Absent' ?></span></small></div></div>
            <?php if ($notJoined): ?>
                <span class="badge">Joins <?= month_label($r['join_month']) ?></span>
            <?php elseif ($st === 'paid'): ?><span class="pay-chip paid">✓ Paid</span>
            <?php elseif ($st === 'free'): ?><span class="pay-chip free">Free card</span>
            <?php elseif (!$canPay): ?><span class="pay-chip <?= $st ?>" style="cursor:default"><?= $st === 'partial' ? 'Part paid' : 'Not paid' ?></span>
            <?php else: ?>
                <button type="button" class="pay-chip <?= $st ?>" data-pay="<?= $r['id'] ?>" data-class="<?= $classId ?>" data-month="<?= $month ?>" data-amount="<?= $fee - $paid ?>" data-label="<?= e($r['name'] . ' · ' . $class['name'] . ' · ' . month_label($month)) ?>"><?= $st === 'partial' ? 'Due ' . money0($fee - $paid) : 'Pay ' . money0($fee) ?></button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= pay_modal() ?>
<?php if ($class): ?>
<script>
(function () {
    const list = document.getElementById('attList'), date = <?= json_encode($date) ?>, cid = <?= $classId ?>;
    const cnt = document.getElementById('presentCount');
    const recount = () => cnt.textContent = list.querySelectorAll('.att-row.present').length;
    async function toggle(row, force) {
        const on = !row.classList.contains('present');
        if (force !== undefined && force !== on) return;
        if (!on && !<?= $canRemove ? 'true' : 'false' ?>) { App.toast('You do not have permission to remove attendance', 'bad'); return; }
        row.classList.toggle('present', on);
        const r = await App.api(on ? 'attend' : 'unattend', { student_id: row.dataset.sid, class_id: cid, date });
        if (!r.ok) { row.classList.toggle('present', !on); App.toast(r.error, 'bad'); }
        else row.querySelector('.att-time').textContent = on ? 'In ' + r.time : 'Absent';
        recount();
    }
    list.addEventListener('click', (e) => { const b = e.target.closest('.att-toggle'); if (b) toggle(b.closest('.att-row')); });
    document.getElementById('markAll').addEventListener('click', async () => {
        if (!confirm('Mark all listed students present?')) return;
        for (const row of list.querySelectorAll('.att-row:not(.present)')) if (row.style.display !== 'none') await toggle(row, true);
    });
    document.getElementById('filter').addEventListener('input', (e) => {
        const v = e.target.value.toLowerCase();
        list.querySelectorAll('.att-row').forEach((r) => r.style.display = r.dataset.name.includes(v) ? '' : 'none');
    });
    App.bindPayments(list, () => location.reload());
})();
</script>
<?php endif; ?>
<?php layout_end();
