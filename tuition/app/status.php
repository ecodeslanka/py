<?php
/**
 * Payment / attendance status for a student: one entry per enrolled class
 * with month boxes from the join month to next month.
 */
function student_status(int $studentId): array
{
    $student = own('students', $studentId);
    if (!$student) return [];

    $classes = q("SELECT sc.*, c.name class_name, c.fee class_fee, t.name teacher, g.name grade
                  FROM student_classes sc JOIN classes c ON c.id = sc.class_id
                  LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN grades g ON g.id = c.grade_id
                  WHERE sc.student_id = ? AND sc.active = 1 ORDER BY c.name", [$studentId])->fetchAll();

    $paid = [];
    foreach (q("SELECT class_id, month, SUM(amount) amt FROM payments WHERE student_id = ? AND pay_type = 'class' GROUP BY class_id, month", [$studentId]) as $r) {
        $paid[$r['class_id']][$r['month']] = (float)$r['amt'];
    }
    $att = [];
    foreach (q("SELECT class_id, DATE_FORMAT(att_date, '%Y-%m-01') m, COUNT(*) n FROM attendance WHERE student_id = ? GROUP BY class_id, m", [$studentId]) as $r) {
        $att[$r['class_id']][$r['m']] = (int)$r['n'];
    }
    $todayAtt = [];
    foreach (q("SELECT class_id, att_time FROM attendance WHERE student_id = ? AND att_date = CURDATE()", [$studentId]) as $r) {
        $todayAtt[$r['class_id']] = $r['att_time'];
    }

    $current = month_start();
    $next = date('Y-m-01', strtotime($current . ' +1 month'));
    $out = [];
    foreach ($classes as $c) {
        $months = [];
        $m = $c['join_month'];
        $end = max($next, $c['join_month']);
        $guard = 0;
        $due = 0;
        while ($m <= $end && $guard++ < 240) {
            $p = $paid[$c['class_id']][$m] ?? 0;
            $fee = (float)$c['fee'];
            if ($fee <= 0) $st = 'free';
            elseif ($p >= $fee) $st = 'paid';
            elseif ($p > 0) $st = 'partial';
            elseif ($m > $current) $st = 'future';
            else $st = 'unpaid';
            if ($m <= $current && $fee > $p) $due += $fee - $p;
            $months[] = [
                'month' => $m,
                'label' => date('M', strtotime($m)),
                'year' => date('Y', strtotime($m)),
                'paid' => $p,
                'fee' => $fee,
                'status' => $st,
                'att' => $att[$c['class_id']][$m] ?? 0,
                'current' => $m === $current,
            ];
            $m = date('Y-m-01', strtotime($m . ' +1 month'));
        }
        $out[] = [
            'class_id' => (int)$c['class_id'],
            'class_name' => $c['class_name'],
            'teacher' => $c['teacher'],
            'grade' => $c['grade'],
            'fee_type' => $c['fee_type'],
            'fee_label' => fee_type_label($c['fee_type']),
            'fee' => (float)$c['fee'],
            'join_month' => $c['join_month'],
            'due' => $due,
            'today' => isset($todayAtt[$c['class_id']]) ? fmt_time($todayAtt[$c['class_id']]) : null,
            'months' => $months,
        ];
    }

    $admPaid = (float)qv("SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id = ? AND pay_type = 'admission'", [$studentId]);
    $admFee = (float)$student['admission_fee'];

    return [
        'student' => [
            'id' => (int)$student['id'],
            'student_no' => (int)$student['student_no'],
            'code' => student_code($student),
            'custom_id' => $student['custom_id'],
            'name' => $student['name'],
            'mobile' => $student['mobile'],
            'parent_name' => $student['parent_name'],
            'initials' => initials($student['name']),
            'token' => $student['token'],
        ],
        'admission' => [
            'fee' => $admFee,
            'paid' => $admPaid,
            'pending' => $admFee > 0 && $admPaid < $admFee,
            'balance' => max(0, $admFee - $admPaid),
        ],
        'classes' => $out,
    ];
}

/** Mark attendance. Returns [bool newlyMarked, string time]. */
function mark_attendance(int $studentId, int $classId, string $method = 'manual', ?string $date = null): array
{
    $date = $date ?: date('Y-m-d');
    $ex = qv('SELECT att_time FROM attendance WHERE student_id = ? AND class_id = ? AND att_date = ?', [$studentId, $classId, $date]);
    if ($ex) return [false, $ex];
    $time = date('H:i:s');
    q('INSERT INTO attendance (institute_id, student_id, class_id, att_date, att_time, method) VALUES (?,?,?,?,?,?)', [iid(), $studentId, $classId, $date, $time, $method]);
    $s = own('students', $studentId);
    $cname = lookup_name('classes', $classId);
    audit('attendance', 'attendance', (int)db()->lastInsertId(), "Marked {$s['name']} (#" . student_code($s) . ") present for $cname on $date at " . fmt_time($time) . " via $method");
    if ($date === date('Y-m-d')) {
        sms_student($s, 'attendance', ['class' => $cname, 'date' => date('Y-m-d'), 'time' => date('g:i A')]);
    }
    return [true, $time];
}

/** Record a class-month payment or admission payment. Returns payment id. */
function record_payment(int $studentId, ?int $classId, string $type, ?string $month, float $amount, string $note = ''): int
{
    q('INSERT INTO payments (institute_id, student_id, class_id, pay_type, month, amount, paid_at, user_id, note) VALUES (?,?,?,?,?,?,?,?,?)',
        [iid(), $studentId, $classId, $type, $month, $amount, date('Y-m-d H:i:s'), current_user()['id'] ?? null, $note ?: null]);
    $id = (int)db()->lastInsertId();
    $s = own('students', $studentId);
    if ($type === 'admission') {
        audit('payment', 'payment', $id, 'Received admission fee ' . money($amount) . " from {$s['name']} (#" . student_code($s) . ')' . ($note ? " · Note: $note" : ''));
        sms_student($s, 'admission', ['amount' => number_format($amount, 2)]);
    } else {
        $cname = lookup_name('classes', $classId);
        audit('payment', 'payment', $id, 'Received ' . money($amount) . " class fee from {$s['name']} (#" . student_code($s) . ") for $cname - " . month_label($month) . ($note ? " · Note: $note" : ''));
        sms_student($s, 'payment', ['amount' => number_format($amount, 2), 'class' => $cname, 'month' => month_label($month)]);
    }
    return $id;
}
