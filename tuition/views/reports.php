<?php
// Reports: date-range + class filters; overview, attendance, payments, unpaid, class & commission.
$tab = get('tab', 'overview');
$from = get('from') ?: month_start();
$to = get('to') ?: date('Y-m-d');
if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $from)) $from = month_start();
if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $to)) $to = date('Y-m-d');
if ($to < $from) [$from, $to] = [$to, $from];
$I = (int)iid();
$classId = (int)get('class_id');
if ($classId && !own('classes', $classId)) $classId = 0;
$tabPerm = ['overview' => 'reports.overview', 'attendance' => 'reports.attendance', 'payments' => 'reports.payments', 'unpaid' => 'reports.unpaid', 'classes' => 'reports.classes'];
$export = get('export');
$toEnd = $to . ' 23:59:59';
$classes = q('SELECT * FROM classes WHERE institute_id = ? ORDER BY name', [$I])->fetchAll();
if (!isset($tabPerm[$tab]) || !can($tabPerm[$tab])) {
    $tab = '';
    foreach ($tabPerm as $t => $p) if (can($p)) { $tab = $t; break; }
}
$classMap = array_column($classes, null, 'id');
$classF = $classId ? ' AND x.class_id = ' . $classId : " AND x.class_id IN (SELECT id FROM classes WHERE institute_id = $I)";

// ------------------------------------------------------------------ data
// payments
$payments = q("SELECT x.*, s.name, s.student_no, s.custom_id, c.name class_name FROM payments x JOIN students s ON s.id = x.student_id
               LEFT JOIN classes c ON c.id = x.class_id WHERE x.institute_id = $I AND x.paid_at BETWEEN ? AND ?" . ($classId ? " AND x.class_id = $classId" : '') . ' ORDER BY x.paid_at DESC', [$from, $toEnd])->fetchAll();
$collected = array_sum(array_column($payments, 'amount'));
$admCollected = array_sum(array_map(fn($p) => $p['pay_type'] === 'admission' ? $p['amount'] : 0, $payments));

// commissions per class
$classSum = [];
foreach ($classes as $c) {
    if ($classId && $c['id'] != $classId) continue;
    $classSum[$c['id']] = ['name' => $c['name'], 'collected' => 0, 'payments' => 0, 'teacher' => 0, 'inst' => 0, 'coord' => 0, 'att' => 0, 'sessions' => 0, 'students' => 0, 'expected' => 0, 'paid_exp' => 0];
}
foreach ($payments as $p) {
    if ($p['pay_type'] !== 'class' || !isset($classSum[$p['class_id']])) continue;
    $c = $classMap[$p['class_id']];
    $a = (float)$p['amount'];
    $classSum[$p['class_id']]['collected'] += $a;
    $classSum[$p['class_id']]['payments']++;
    $classSum[$p['class_id']]['teacher'] += comm_value($a, $c['teacher_comm_type'], (float)$c['teacher_comm']);
    $classSum[$p['class_id']]['inst'] += comm_value($a, $c['inst_comm_type'], (float)$c['inst_comm']);
    $classSum[$p['class_id']]['coord'] += comm_value($a, $c['coord_comm_type'], (float)$c['coord_comm']);
}
foreach (q("SELECT x.class_id, COUNT(*) n, COUNT(DISTINCT x.att_date) d FROM attendance x WHERE x.att_date BETWEEN ? AND ? $classF GROUP BY x.class_id", [$from, $to]) as $r) {
    if (isset($classSum[$r['class_id']])) { $classSum[$r['class_id']]['att'] = (int)$r['n']; $classSum[$r['class_id']]['sessions'] = (int)$r['d']; }
}
foreach (q("SELECT x.class_id, COUNT(*) n FROM student_classes x WHERE x.active = 1 $classF GROUP BY x.class_id") as $r) {
    if (isset($classSum[$r['class_id']])) $classSum[$r['class_id']]['students'] = (int)$r['n'];
}

// unpaid (each month in range)
$months = [];
for ($m = month_start($from); $m <= month_start($to); $m = date('Y-m-01', strtotime($m . ' +1 month'))) $months[] = $m;
$unpaid = [];
$expected = 0; $paidExpected = 0;
foreach ($months as $m) {
    $rows = q("SELECT x.student_id, x.class_id, x.fee, s.name, s.student_no, s.custom_id, s.mobile, c.name class_name, COALESCE(p.amt, 0) paid
               FROM student_classes x JOIN students s ON s.id = x.student_id JOIN classes c ON c.id = x.class_id
               LEFT JOIN (SELECT student_id, class_id, SUM(amount) amt FROM payments WHERE pay_type = 'class' AND month = ? GROUP BY student_id, class_id) p
                 ON p.student_id = x.student_id AND p.class_id = x.class_id
               WHERE x.active = 1 AND x.fee > 0 AND x.join_month <= ? $classF", [$m, $m])->fetchAll();
    foreach ($rows as $r) {
        $fee = (float)$r['fee']; $pd = min($fee, (float)$r['paid']);
        $expected += $fee; $paidExpected += $pd;
        if (isset($classSum[$r['class_id']])) { $classSum[$r['class_id']]['expected'] += $fee; $classSum[$r['class_id']]['paid_exp'] += $pd; }
        if ($pd < $fee) $unpaid[] = $r + ['month' => $m, 'due' => $fee - $pd];
    }
}
$unpaidTotal = array_sum(array_column($unpaid, 'due'));
$admPending = $classId ? [] : q("SELECT s.*, s.admission_fee - COALESCE((SELECT SUM(amount) FROM payments p WHERE p.student_id = s.id AND p.pay_type='admission'),0) bal
                                 FROM students s WHERE s.institute_id = $I HAVING bal > 0 ORDER BY s.student_no")->fetchAll();
$admPendingTotal = array_sum(array_column($admPending, 'bal'));

// attendance
$attTotal = (int)qv("SELECT COUNT(*) FROM attendance x WHERE x.att_date BETWEEN ? AND ? $classF", [$from, $to]);
$attUnique = (int)qv("SELECT COUNT(DISTINCT x.student_id) FROM attendance x WHERE x.att_date BETWEEN ? AND ? $classF", [$from, $to]);
$daily = [];
$dailyPay = [];
$span = (strtotime($to) - strtotime($from)) / 86400;
if ($span <= 92) {
    for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) { $daily[$d] = 0; $dailyPay[$d] = 0; }
}
foreach (q("SELECT x.att_date d, COUNT(*) n FROM attendance x WHERE x.att_date BETWEEN ? AND ? $classF GROUP BY x.att_date", [$from, $to]) as $r) $daily[$r['d']] = (int)$r['n'];
foreach ($payments as $p) { $d = substr($p['paid_at'], 0, 10); $dailyPay[$d] = ($dailyPay[$d] ?? 0) + (float)$p['amount']; }
ksort($daily); ksort($dailyPay);

// ------------------------------------------------------------------ CSV export
if ($export) {
    require_perm('reports.export');
    audit('export', 'report', null, "Exported $export report ($from to $to" . ($classId ? ', class ' . ($classMap[$classId]['name'] ?? '') : '') . ')');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $export . '-report-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    if ($export === 'payments') {
        fputcsv($out, ['Date', 'Student ID', 'Student', 'Type', 'Class', 'Month', 'Amount', 'Note']);
        foreach ($payments as $p) fputcsv($out, [$p['paid_at'], student_code($p), $p['name'], $p['pay_type'], $p['class_name'], $p['month'] ? month_label($p['month']) : '', $p['amount'], $p['note']]);
    } elseif ($export === 'unpaid') {
        fputcsv($out, ['Student ID', 'Student', 'Mobile', 'Class', 'Month', 'Fee', 'Paid', 'Due']);
        foreach ($unpaid as $u) fputcsv($out, [student_code($u), $u['name'], $u['mobile'], $u['class_name'], month_label($u['month']), $u['fee'], $u['paid'], $u['due']]);
        foreach ($admPending as $a) fputcsv($out, [student_code($a), $a['name'], $a['mobile'], 'Admission fee', '', $a['admission_fee'], $a['admission_fee'] - $a['bal'], $a['bal']]);
    } elseif ($export === 'classes') {
        fputcsv($out, ['Class', 'Students', 'Sessions', 'Attendance', 'Expected', 'Collected', 'Teacher commission', 'Institute commission', 'Coordinator commission', 'Balance']);
        foreach ($classSum as $c) fputcsv($out, [$c['name'], $c['students'], $c['sessions'], $c['att'], $c['expected'], $c['collected'], $c['teacher'], $c['inst'], $c['coord'], $c['collected'] - $c['teacher'] - $c['inst'] - $c['coord']]);
    } else {
        fputcsv($out, ['Date', 'Time', 'Student ID', 'Student', 'Class', 'Method']);
        foreach (q("SELECT x.*, s.name, s.student_no, s.custom_id, c.name class_name FROM attendance x JOIN students s ON s.id = x.student_id JOIN classes c ON c.id = x.class_id WHERE x.att_date BETWEEN ? AND ? $classF ORDER BY x.att_date, x.att_time", [$from, $to]) as $a) {
            fputcsv($out, [$a['att_date'], $a['att_time'], student_code($a), $a['name'], $a['class_name'], $a['method']]);
        }
    }
    exit;
}

$qs = fn(array $o = []) => '?' . http_build_query(array_merge(['tab' => $tab, 'from' => $from, 'to' => $to, 'class_id' => $classId ?: null], $o));
$totComm = ['teacher' => array_sum(array_column($classSum, 'teacher')), 'inst' => array_sum(array_column($classSum, 'inst')), 'coord' => array_sum(array_column($classSum, 'coord'))];
$paidPct = $expected > 0 ? round($paidExpected / $expected * 100) : 0;

function bars(array $data, string $label, bool $money = false): string
{
    if (!$data) return '<p class="muted small">Range is too long for a daily chart (max 92 days). Use the tables below.</p>';
    $max = max(1, max($data));
    $h = '<div class="bars" role="img" aria-label="' . e($label) . '">';
    foreach ($data as $d => $n) {
        $h .= '<div class="bar" style="height:' . max(1.5, round($n / $max * 100, 1)) . '%;' . ($n ? '' : 'background:#e2e3f0') . '" data-tip="' . date('D d M', strtotime($d)) . ': ' . ($money ? money0($n) : $n) . '"></div>';
    }
    $h .= '</div><div class="bars-x">';
    $i = 0; $cnt = count($data); $step = max(1, (int)ceil($cnt / 12));
    foreach ($data as $d => $n) { $h .= '<span>' . ($i % $step === 0 ? date('d/m', strtotime($d)) : '') . '</span>'; $i++; }
    return $h . '</div>';
}

layout_start('Reports', 'reports');
?>
<div class="page-head m-hide-title">
    <div><h2>Reports</h2><p><?= fmt_date($from) ?> – <?= fmt_date($to) ?><?= $classId ? ' · ' . e($classMap[$classId]['name'] ?? '') : ' · All classes' ?></p></div>
    <div class="actions no-print">
        <?php if ($tab !== 'overview' && can('reports.export')): ?><a class="btn btn-light" href="<?= $qs(['export' => $tab === 'classes' ? 'classes' : $tab]) ?>"><?= icon('download') ?> CSV</a><?php endif; ?>
        <?php if (can('reports.export')): ?><button class="btn btn-ghost" type="button" onclick="window.print()"><?= icon('print') ?> Print</button><?php endif; ?>
    </div>
</div>

<form class="card no-print" method="get" style="padding:14px">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="form-grid cols-4" style="align-items:end">
        <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
        <div class="field"><label>Class</label><select name="class_id" data-clear="1" data-placeholder="All classes"><option value=""></option><?= class_options($classId) ?></select></div>
        <div class="flex"><button class="btn flex-1" type="submit"><?= icon('search', 18) ?> Apply</button></div>
    </div>
    <div class="flex mt small" style="gap:6px">
        <?php $presets = ['Today' => [date('Y-m-d'), date('Y-m-d')], 'This month' => [month_start(), date('Y-m-t')], 'Last month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))], 'Last 30 days' => [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')], 'This year' => [date('Y-01-01'), date('Y-12-31')]];
        foreach ($presets as $l => [$f, $t]): ?>
            <a class="btn btn-xs <?= $from === $f && $to === $t ? '' : 'btn-light' ?>" href="<?= $qs(['from' => $f, 'to' => $t]) ?>"><?= $l ?></a>
        <?php endforeach; ?>
    </div>
</form>

<div class="tabs no-print">
    <?php foreach (['overview' => ['Overview', 'chart'], 'attendance' => ['Attendance', 'check'], 'payments' => ['Payments', 'money'], 'unpaid' => ['Not paid', 'x'], 'classes' => ['Classes & commission', 'book']] as $k => [$l, $i]): ?>
        <?php if (can($tabPerm[$k])): ?><a href="<?= $qs(['tab' => $k]) ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= icon($i, 16) ?> <?= $l ?></a><?php endif; ?>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'overview'): ?>
    <div class="grid g-4 mb">
        <div class="kpi hero"><div class="k-ico"><?= icon('money') ?></div><div class="k-label">Collected</div><div class="k-value"><?= money0($collected) ?></div><div class="k-sub"><?= count($payments) ?> payments<?= $admCollected ? ' · admission ' . money0($admCollected) : '' ?></div></div>
        <div class="kpi"><div class="k-ico" style="background:var(--bad-bg);color:var(--bad)"><?= icon('x') ?></div><div class="k-label">Not paid</div><div class="k-value" style="color:var(--bad)"><?= money0($unpaidTotal) ?></div><div class="k-sub"><?= count($unpaid) ?> class-months<?= $admPendingTotal ? ' · adm. ' . money0($admPendingTotal) : '' ?></div></div>
        <div class="kpi"><div class="k-ico"><?= icon('check') ?></div><div class="k-label">Attendance</div><div class="k-value"><?= $attTotal ?></div><div class="k-sub"><?= $attUnique ?> unique students</div></div>
        <div class="kpi"><div class="k-ico"><?= icon('teacher') ?></div><div class="k-label">Teacher commission</div><div class="k-value"><?= money0($totComm['teacher']) ?></div><div class="k-sub">Inst. <?= money0($totComm['inst']) ?> · Coord. <?= money0($totComm['coord']) ?></div></div>
    </div>

    <div class="grid g-2">
        <div class="card">
            <div class="card-head"><h3>Daily attendance</h3><span class="small muted">Total <?= $attTotal ?></span></div>
            <?= bars($span <= 92 ? $daily : [], 'Daily attendance') ?>
        </div>
        <div class="card">
            <div class="card-head"><h3>Daily collection</h3><span class="small muted"><?= money0($collected) ?></span></div>
            <?= bars($span <= 92 ? $dailyPay : [], 'Daily collection', true) ?>
        </div>
        <div class="card">
            <div class="card-head"><h3>Fee collection rate</h3><span class="small muted"><?= count($months) ?> month(s)</span></div>
            <div class="flex" style="gap:24px">
                <div class="ring" style="--p:<?= $paidPct ?>"><b><?= $paidPct ?>%</b></div>
                <div class="flex-1">
                    <div class="list-item"><span class="badge good">Paid</span><strong class="flex-1 right"><?= money0($paidExpected) ?></strong></div>
                    <div class="list-item"><span class="badge bad">Not paid</span><strong class="flex-1 right"><?= money0($expected - $paidExpected) ?></strong></div>
                    <div class="list-item"><span class="badge">Expected</span><strong class="flex-1 right"><?= money0($expected) ?></strong></div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-head"><h3>Collection by class</h3></div>
            <?php $maxC = max(1, max(array_column($classSum, 'collected') ?: [0])); $sorted = $classSum; uasort($sorted, fn($a, $b) => $b['collected'] <=> $a['collected']); ?>
            <div class="hbar">
                <?php foreach (array_slice($sorted, 0, 10, true) as $c): ?>
                    <div class="hb-row"><span class="hb-name" title="<?= e($c['name']) ?>"><?= e($c['name']) ?></span>
                        <div class="hb-track"><div class="hb-fill" style="width:<?= max(1, round($c['collected'] / $maxC * 100)) ?>%" data-tip="<?= e($c['name']) ?>: <?= money0($c['collected']) ?>"></div></div>
                        <span class="hb-val"><?= money0($c['collected']) ?></span></div>
                <?php endforeach; ?>
                <?php if (!$classSum): ?><p class="muted small">No classes.</p><?php endif; ?>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'attendance'): ?>
    <?php if ($classId):
        $students = q("SELECT s.id, s.name, s.student_no, s.custom_id FROM student_classes x JOIN students s ON s.id = x.student_id WHERE x.class_id = ? AND x.active = 1 ORDER BY s.name", [$classId])->fetchAll();
        $dates = q("SELECT DISTINCT att_date FROM attendance WHERE class_id = ? AND att_date BETWEEN ? AND ? ORDER BY att_date", [$classId, $from, $to])->fetchAll(PDO::FETCH_COLUMN);
        // add scheduled days that passed
        $days = q('SELECT DISTINCT day FROM class_schedules WHERE class_id = ?', [$classId])->fetchAll(PDO::FETCH_COLUMN);
        if ($days && $span <= 370) {
            for ($d = $from; $d <= min($to, date('Y-m-d')); $d = date('Y-m-d', strtotime($d . ' +1 day'))) if (in_array(date('w', strtotime($d)), $days)) $dates[] = $d;
            $dates = array_values(array_unique($dates)); sort($dates);
        }
        $present = [];
        foreach (q('SELECT student_id, att_date FROM attendance WHERE class_id = ? AND att_date BETWEEN ? AND ?', [$classId, $from, $to]) as $r) $present[$r['student_id']][$r['att_date']] = 1;
    ?>
    <div class="card">
        <div class="card-head"><h3><?= e($classMap[$classId]['name']) ?> · attendance sheet</h3><span class="small muted"><?= count($dates) ?> sessions · <?= count($students) ?> students</span></div>
        <?php if (!$students): ?><p class="muted">No students in this class.</p><?php else: ?>
        <div class="table-wrap">
        <table class="table matrix">
            <thead><tr><th>Student</th><?php foreach ($dates as $d): ?><th class="rot"><?= date('D d M', strtotime($d)) ?></th><?php endforeach; ?><th class="right">Present</th><th>Rate</th></tr></thead>
            <tbody><?php foreach ($students as $s): $n = count($present[$s['id']] ?? []); $pct = $dates ? round($n / count($dates) * 100) : 0; ?>
                <tr><td class="nowrap"><strong><?= e($s['name']) ?></strong> <span class="muted small">#<?= e(student_code($s)) ?></span></td>
                    <?php foreach ($dates as $d): $on = isset($present[$s['id']][$d]); ?><td class="cell"><span class="heat"><span class="hc <?= $on ? 'on' : '' ?>" title="<?= $d ?>: <?= $on ? 'Present' : 'Absent' ?>"><?= $on ? '✓' : '' ?></span></span></td><?php endforeach; ?>
                    <td class="right"><strong><?= $n ?></strong>/<?= count($dates) ?></td>
                    <td style="min-width:110px"><div class="flex" style="gap:6px;flex-wrap:nowrap"><div class="progress flex-1"><span style="width:<?= $pct ?>%;<?= $pct < 50 ? 'background:var(--bad)' : '' ?>"></span></div><span class="small"><?= $pct ?>%</span></div></td></tr>
            <?php endforeach; ?></tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
    <?php else:
        $perStudent = q("SELECT s.id, s.name, s.student_no, s.custom_id, c.name class_name, x.class_id, COUNT(*) n
                         FROM attendance x JOIN students s ON s.id = x.student_id JOIN classes c ON c.id = x.class_id
                         WHERE x.institute_id = $I AND x.att_date BETWEEN ? AND ? GROUP BY x.student_id, x.class_id ORDER BY c.name, n DESC", [$from, $to])->fetchAll();
    ?>
    <div class="card p0">
        <div class="card-head" style="padding:16px 16px 0"><h3>Attendance by class</h3><span class="small muted">Select a class above for a date-wise sheet</span></div>
        <table class="table rtable">
            <thead><tr><th>Class</th><th class="right">Students</th><th class="right">Sessions</th><th class="right">Attendance</th><th class="right">Avg / session</th></tr></thead>
            <tbody><?php foreach ($classSum as $id => $c): ?>
                <tr><td class="cell-main"><a href="<?= $qs(['class_id' => $id]) ?>"><strong><?= e($c['name']) ?></strong></a></td>
                    <td data-label="Students" class="right"><?= $c['students'] ?></td><td data-label="Sessions" class="right"><?= $c['sessions'] ?></td>
                    <td data-label="Attendance" class="right"><strong><?= $c['att'] ?></strong></td>
                    <td data-label="Avg / session" class="right"><?= $c['sessions'] ? round($c['att'] / $c['sessions'], 1) : 0 ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="card p0">
        <div class="card-head" style="padding:16px 16px 0"><h3>Attendance by student</h3></div>
        <?php if (!$perStudent): ?><div class="empty"><p>No attendance in this range.</p></div><?php else: ?>
        <table class="table rtable">
            <thead><tr><th>Student</th><th>Class</th><th class="right">Days present</th><th>Rate</th></tr></thead>
            <tbody><?php foreach ($perStudent as $r): $sess = $classSum[$r['class_id']]['sessions'] ?? 0; $pct = $sess ? round($r['n'] / $sess * 100) : 0; ?>
                <tr><td class="cell-main"><a href="<?= url('student?id=' . $r['id']) ?>"><strong><?= e($r['name']) ?></strong></a> <span class="muted small">#<?= e(student_code($r)) ?></span></td>
                    <td data-label="Class"><?= e($r['class_name']) ?></td>
                    <td data-label="Days present" class="right"><strong><?= $r['n'] ?></strong> / <?= $sess ?></td>
                    <td data-label="Rate" style="min-width:120px"><div class="flex" style="gap:6px;flex-wrap:nowrap;width:100%"><div class="progress flex-1"><span style="width:<?= $pct ?>%;<?= $pct < 50 ? 'background:var(--bad)' : '' ?>"></span></div><span class="small"><?= $pct ?>%</span></div></td></tr>
            <?php endforeach; ?></tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

<?php elseif ($tab === 'payments'): ?>
    <div class="grid g-3 mb">
        <div class="kpi hero"><div class="k-label">Total collected</div><div class="k-value"><?= money0($collected) ?></div><div class="k-sub"><?= count($payments) ?> payments</div></div>
        <div class="kpi"><div class="k-label">Class fees</div><div class="k-value"><?= money0($collected - $admCollected) ?></div></div>
        <div class="kpi"><div class="k-label">Admission fees</div><div class="k-value"><?= money0($admCollected) ?></div></div>
    </div>
    <div class="card p0">
        <?php if (!$payments): ?><div class="empty"><div class="empty-ico">💸</div><p>No payments in this range.</p></div><?php else: ?>
        <table class="table rtable">
            <thead><tr><th>Date</th><th>Student</th><th>For</th><th>Month</th><th class="right">Amount</th></tr></thead>
            <tbody><?php foreach ($payments as $p): ?>
                <tr><td class="cell-main nowrap"><strong><?= date('d M Y', strtotime($p['paid_at'])) ?></strong> <span class="muted small"><?= date('g:i A', strtotime($p['paid_at'])) ?></span></td>
                    <td data-label="Student"><a href="<?= url('student?id=' . $p['student_id']) ?>"><?= e($p['name']) ?></a> <span class="muted small">#<?= e(student_code($p)) ?></span></td>
                    <td data-label="For"><?= $p['pay_type'] === 'admission' ? '<span class="badge warn">Admission</span>' : e($p['class_name']) ?></td>
                    <td data-label="Month"><?= $p['month'] ? month_label($p['month']) : '—' ?></td>
                    <td data-label="Amount" class="right"><strong><?= money($p['amount']) ?></strong></td></tr>
            <?php endforeach; ?></tbody>
            <tfoot><tr><td colspan="4">Total</td><td class="right"><?= money($collected) ?></td></tr></tfoot>
        </table>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'unpaid'):
    $byStudent = [];
    foreach ($unpaid as $u) {
        $k = $u['student_id'];
        $byStudent[$k] = $byStudent[$k] ?? ['s' => $u, 'items' => [], 'total' => 0];
        $byStudent[$k]['items'][] = $u;
        $byStudent[$k]['total'] += $u['due'];
    }
    uasort($byStudent, fn($a, $b) => $b['total'] <=> $a['total']);
?>
    <div class="grid g-3 mb">
        <div class="kpi" style="border-color:#f3b9b4"><div class="k-label">Class fees not paid</div><div class="k-value" style="color:var(--bad)"><?= money0($unpaidTotal) ?></div><div class="k-sub"><?= count($byStudent) ?> students · <?= count($unpaid) ?> class-months</div></div>
        <div class="kpi"><div class="k-label">Admission pending</div><div class="k-value" style="color:var(--warn)"><?= money0($admPendingTotal) ?></div><div class="k-sub"><?= count($admPending) ?> students (all time)</div></div>
        <div class="kpi"><div class="k-label">Collection rate</div><div class="k-value"><?= $paidPct ?>%</div><div class="progress mt"><span style="width:<?= $paidPct ?>%"></span></div></div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Students with unpaid class fees</h3><span class="small muted"><?= month_label($months[0]) ?> – <?= month_label(end($months)) ?></span></div>
        <?php if (!$byStudent): ?><div class="empty"><div class="empty-ico">🎉</div><p>Everyone has paid for this period.</p></div><?php endif; ?>
        <?php foreach ($byStudent as $sid => $g): ?>
            <div class="list-item" style="align-items:flex-start">
                <div class="avatar"><?= e(initials($g['s']['name'])) ?></div>
                <div class="flex-1">
                    <div class="flex between"><a href="<?= url('student?id=' . $sid) ?>" style="color:inherit"><strong><?= e($g['s']['name']) ?></strong> <span class="muted small">#<?= e(student_code($g['s'])) ?> · <?= e($g['s']['mobile']) ?></span></a><strong style="color:var(--bad)"><?= money0($g['total']) ?></strong></div>
                    <div class="flex" style="gap:6px;margin-top:6px">
                        <?php foreach ($g['items'] as $it): ?><span class="badge bad"><?= e($it['class_name']) ?> · <?= date('M y', strtotime($it['month'])) ?> · <?= money0($it['due']) ?></span><?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($admPending): ?>
    <div class="card p0">
        <div class="card-head" style="padding:16px 16px 0"><h3>Admission fee pending</h3></div>
        <table class="table rtable">
            <thead><tr><th>Student</th><th>Mobile</th><th class="right">Fee</th><th class="right">Balance</th></tr></thead>
            <tbody><?php foreach ($admPending as $a): ?>
                <tr><td class="cell-main"><a href="<?= url('student?id=' . $a['id']) ?>"><strong><?= e($a['name']) ?></strong></a> <span class="muted small">#<?= e(student_code($a)) ?></span></td>
                    <td data-label="Mobile"><?= e($a['mobile']) ?></td><td data-label="Fee" class="right"><?= money0($a['admission_fee']) ?></td>
                    <td data-label="Balance" class="right"><strong style="color:var(--warn)"><?= money0($a['bal']) ?></strong></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <?php endif; ?>

<?php elseif ($tab === 'classes'): ?>
    <div class="grid g-4 mb">
        <div class="kpi hero"><div class="k-label">Class fees collected</div><div class="k-value"><?= money0(array_sum(array_column($classSum, 'collected'))) ?></div></div>
        <div class="kpi"><div class="k-label">Teacher</div><div class="k-value"><?= money0($totComm['teacher']) ?></div></div>
        <div class="kpi"><div class="k-label">Institute</div><div class="k-value"><?= money0($totComm['inst']) ?></div></div>
        <div class="kpi"><div class="k-label">Coordinator</div><div class="k-value"><?= money0($totComm['coord']) ?></div></div>
    </div>
    <div class="card p0">
        <table class="table rtable">
            <thead><tr><th>Class</th><th class="right">Students</th><th>Collection</th><th class="right">Collected</th><th class="right">Teacher</th><th class="right">Institute</th><th class="right">Coordinator</th><th class="right">Balance</th></tr></thead>
            <tbody><?php foreach ($classSum as $id => $c): $pct = $c['expected'] ? round($c['paid_exp'] / $c['expected'] * 100) : 0; $bal = $c['collected'] - $c['teacher'] - $c['inst'] - $c['coord']; ?>
                <tr><td class="cell-main"><strong><?= e($c['name']) ?></strong></td>
                    <td data-label="Students" class="right"><?= $c['students'] ?></td>
                    <td data-label="Collection" style="min-width:120px"><div class="flex" style="gap:6px;flex-wrap:nowrap;width:100%"><div class="progress flex-1"><span style="width:<?= $pct ?>%"></span></div><span class="small"><?= $pct ?>%</span></div></td>
                    <td data-label="Collected" class="right"><strong><?= money0($c['collected']) ?></strong></td>
                    <td data-label="Teacher" class="right"><?= money0($c['teacher']) ?></td>
                    <td data-label="Institute" class="right"><?= money0($c['inst']) ?></td>
                    <td data-label="Coordinator" class="right"><?= money0($c['coord']) ?></td>
                    <td data-label="Balance" class="right"><?= money0($bal) ?></td></tr>
            <?php endforeach; ?></tbody>
            <tfoot><tr><td>Total</td><td></td><td></td><td class="right"><?= money0(array_sum(array_column($classSum, 'collected'))) ?></td><td class="right"><?= money0($totComm['teacher']) ?></td><td class="right"><?= money0($totComm['inst']) ?></td><td class="right"><?= money0($totComm['coord']) ?></td><td class="right"><?= money0(array_sum(array_column($classSum, 'collected')) - array_sum($totComm)) ?></td></tr></tfoot>
        </table>
    </div>
    <p class="small muted">Commission is calculated per payment: a % rate of the amount paid, or a fixed amount per payment (never more than the payment).</p>
<?php endif; ?>
<?php layout_end();
