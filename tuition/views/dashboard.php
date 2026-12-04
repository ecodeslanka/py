<?php
$today = date('Y-m-d');
$month = month_start();
$I = (int)iid();
$money = can('dashboard.money');
$students = (int)qv('SELECT COUNT(*) FROM students WHERE institute_id = ?', [$I]);
$classes = (int)qv('SELECT COUNT(*) FROM classes WHERE active = 1 AND institute_id = ?', [$I]);
$todayAtt = (int)qv('SELECT COUNT(*) FROM attendance WHERE att_date = ? AND institute_id = ?', [$today, $I]);
$monthCollect = (float)qv("SELECT COALESCE(SUM(amount),0) FROM payments WHERE institute_id = ? AND paid_at >= ? AND paid_at < ? + INTERVAL 1 MONTH", [$I, $month, $month]);
$todayCollect = (float)qv("SELECT COALESCE(SUM(amount),0) FROM payments WHERE institute_id = ? AND DATE(paid_at) = ?", [$I, $today]);
$admPending = (int)qv("SELECT COUNT(*) FROM students s WHERE s.institute_id = $I AND s.admission_fee > (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.student_id = s.id AND p.pay_type='admission')");
$unpaid = q("SELECT COUNT(*) n, COALESCE(SUM(sc.fee - COALESCE(p.amt,0)),0) amt FROM student_classes sc
             LEFT JOIN (SELECT student_id, class_id, SUM(amount) amt FROM payments WHERE pay_type='class' AND month = ? GROUP BY student_id, class_id) p
               ON p.student_id = sc.student_id AND p.class_id = sc.class_id
             JOIN students st ON st.id = sc.student_id AND st.institute_id = $I
             WHERE sc.active = 1 AND sc.fee > 0 AND sc.join_month <= ? AND COALESCE(p.amt,0) < sc.fee", [$month, $month])->fetch();
$schedule = today_schedule();
$recent = q("SELECT p.*, s.name, s.student_no, s.custom_id, c.name class_name FROM payments p JOIN students s ON s.id = p.student_id
             LEFT JOIN classes c ON c.id = p.class_id WHERE p.institute_id = ? ORDER BY p.id DESC LIMIT 6", [$I])->fetchAll();
// last 14 days attendance
$days = [];
for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach (q('SELECT att_date, COUNT(*) n FROM attendance WHERE institute_id = ? AND att_date >= ? GROUP BY att_date', [$I, array_key_first($days)]) as $r) $days[$r['att_date']] = (int)$r['n'];
$maxDay = max(1, max($days));
$nowT = date('H:i:s');

layout_start('Dashboard', 'dashboard');
?>
<div class="page-head">
    <div><h2>Good <?= date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening') ?> 👋</h2><p><?= date('l, d F Y') ?></p></div>
    <div class="actions hide-m">
        <?php if (can('attendance.scan')): ?><a class="btn" href="<?= url('scan') ?>"><?= icon('scan') ?> Quick attendance</a><?php endif; ?>
        <?php if (can('students.create')): ?><a class="btn btn-light" href="<?= url('student-form') ?>"><?= icon('plus') ?> New student</a><?php endif; ?>
    </div>
</div>

<div class="grid g-4 mb">
    <?php if ($money): ?>
    <div class="kpi hero"><div class="k-ico"><?= icon('money') ?></div><div class="k-label">This month</div><div class="k-value"><?= money0($monthCollect) ?></div><div class="k-sub">Today <?= money0($todayCollect) ?></div></div>
    <?php endif; ?>
    <div class="kpi"><div class="k-ico"><?= icon('check') ?></div><div class="k-label">Today present</div><div class="k-value"><?= $todayAtt ?></div><div class="k-sub"><?= count($schedule) ?> classes today</div></div>
    <div class="kpi"><div class="k-ico"><?= icon('users') ?></div><div class="k-label">Students</div><div class="k-value"><?= $students ?></div><div class="k-sub"><?= $classes ?> active classes</div></div>
    <?php if ($money): ?>
    <a class="kpi" href="<?= url('reports?tab=unpaid&from=' . $month . '&to=' . date('Y-m-t')) ?>" style="color:inherit"><div class="k-ico" style="background:var(--bad-bg);color:var(--bad)"><?= icon('money') ?></div><div class="k-label">Unpaid this month</div><div class="k-value"><?= (int)$unpaid['n'] ?></div><div class="k-sub"><?= money0($unpaid['amt']) ?><?= $admPending ? ' · ' . $admPending . ' admission' : '' ?></div></a>
    <?php endif; ?>
</div>

<div class="grid g-2">
    <div class="card">
        <div class="card-head"><h3><?= icon('calendar') ?> Today's classes</h3><?php if (can('attendance.mark')): ?><a class="btn btn-sm btn-light" href="<?= url('attendance') ?>">Mark</a><?php endif; ?></div>
        <?php if (!$schedule): ?>
            <div class="empty"><div class="empty-ico">🗓️</div><p>No classes scheduled for <?= date('l') ?>.</p></div>
        <?php endif; ?>
        <?php foreach ($schedule as $c): $live = $c['start_time'] <= $nowT && $c['end_time'] >= $nowT; $pct = $c['enrolled'] ? min(100, round($c['present'] / $c['enrolled'] * 100)) : 0; ?>
            <a class="tl-item" href="<?= can('attendance.mark') ? url('attendance?class_id=' . $c['id']) : '#' ?>" style="color:inherit">
                <div class="tl-time"><?= fmt_time($c['start_time']) ?><small><?= fmt_time($c['end_time']) ?></small></div>
                <div class="flex-1">
                    <div class="flex between"><strong><?= e($c['name']) ?></strong><?= $live ? '<span class="live">● LIVE</span>' : '' ?></div>
                    <div class="small muted"><?= e(implode(' · ', array_filter([$c['grade'], $c['teacher'], $c['description']]))) ?></div>
                    <div class="flex between small"><div class="tl-bar flex-1"><span style="width:<?= $pct ?>%"></span></div><span><?= $c['present'] ?>/<?= $c['enrolled'] ?></span></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-head"><h3><?= icon('chart') ?> Attendance · last 14 days</h3></div>
        <div class="bars" role="img" aria-label="Daily attendance for the last 14 days">
            <?php foreach ($days as $d => $n): ?>
                <div class="bar" style="height:<?= max(2, round($n / $maxDay * 100)) ?>%;<?= $n ? '' : 'background:#e2e3f0' ?>" data-tip="<?= date('D d M', strtotime($d)) ?>: <?= $n ?>"></div>
            <?php endforeach; ?>
        </div>
        <div class="bars-x"><?php foreach ($days as $d => $n): ?><span><?= date('d', strtotime($d)) ?></span><?php endforeach; ?></div>
    </div>
</div>

<?php if ($money): ?>
<div class="card">
    <div class="card-head"><h3><?= icon('money') ?> Recent payments</h3><a class="btn btn-sm btn-light" href="<?= url('reports?tab=payments') ?>">All payments</a></div>
    <?php if (!$recent): ?><div class="empty"><p>No payments yet.</p></div><?php else: ?>
    <div class="list">
        <?php foreach ($recent as $p): ?>
            <a class="list-item" href="<?= url('student?id=' . $p['student_id']) ?>" style="color:inherit">
                <div class="avatar"><?= e(initials($p['name'])) ?></div>
                <div class="flex-1 who"><div><strong><?= e($p['name']) ?></strong><small>#<?= e(student_code($p)) ?> · <?= $p['pay_type'] === 'admission' ? 'Admission fee' : e($p['class_name'] . ' · ' . month_label($p['month'])) ?></small></div></div>
                <div class="right"><strong><?= money0($p['amount']) ?></strong><div class="small muted"><?= date('d M, g:i A', strtotime($p['paid_at'])) ?></div></div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php layout_end();
