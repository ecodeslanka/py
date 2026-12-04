<?php
require_perm('attendance.remove', true);
$sid = (int)post('student_id');
$cid = (int)post('class_id');
$date = post('date') ?: date('Y-m-d');
$s = own('students', $sid);
$c = own('classes', $cid);
if (!$s || !$c) json_out(['ok' => false, 'error' => 'Student or class not found']);
$at = q1('SELECT * FROM attendance WHERE student_id = ? AND class_id = ? AND att_date = ?', [$sid, $cid, $date]);
if ($at) {
    q('DELETE FROM attendance WHERE id = ?', [$at['id']]);
    audit('delete', 'attendance', $at['id'], "Removed attendance of {$s['name']} (#" . student_code($s) . ") for {$c['name']} on $date (was marked at " . fmt_time($at['att_time']) . ')');
}
json_out(['ok' => true]);
