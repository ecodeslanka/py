<?php
// Quick attendance lookup: find a student by any id/QR, auto-mark running classes.
require_perm(['attendance.scan', 'attendance.mark', 'students.view'], true);
$code = (string)post('code');
if (strpos($code, 'sid:') === 0) {
    $s = own('students', (int)substr($code, 4));
} else {
    $s = find_student_by_code($code);
}
if (!$s) json_out(['ok' => false, 'error' => 'No student found for "' . mb_strimwidth($code, 0, 40, '…') . '"']);

$marked = [];
$already = [];
$notice = null;
if (post('auto') === '1' && can('attendance.scan')) {
    $running = running_classes();
    $enrolled = array_map('intval', q('SELECT class_id FROM student_classes WHERE student_id = ? AND active = 1', [$s['id']])->fetchAll(PDO::FETCH_COLUMN));
    $matched = 0;
    $seen = [];
    foreach ($running as $rc) {
        if (!in_array((int)$rc['id'], $enrolled, true) || isset($seen[$rc['id']])) continue;
        $seen[$rc['id']] = 1;
        $matched++;
        [$new, $time] = mark_attendance((int)$s['id'], (int)$rc['id'], 'scan');
        $item = ['class_id' => (int)$rc['id'], 'class_name' => $rc['name'], 'time' => fmt_time($time)];
        if ($new) $marked[] = $item; else $already[] = $item;
    }
    if (!$matched) {
        $notice = $running
            ? 'This student is not enrolled in the class running now. Use "Mark present" on a class below if needed.'
            : 'No class of this student is running now. Use "Mark present" below to mark manually.';
    }
}
json_out(['ok' => true, 'data' => student_status((int)$s['id']), 'marked' => $marked, 'already' => $already, 'notice' => $notice]);
