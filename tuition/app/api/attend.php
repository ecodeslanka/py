<?php
require_perm(['attendance.mark', 'attendance.scan'], true);
$sid = (int)post('student_id');
$cid = (int)post('class_id');
$date = post('date') ?: date('Y-m-d');
if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $date)) json_out(['ok' => false, 'error' => 'Invalid date']);
if (!own('students', $sid) || !own('classes', $cid)) json_out(['ok' => false, 'error' => 'Student or class not found']);
[$new, $time] = mark_attendance($sid, $cid, 'manual', $date);
json_out(['ok' => true, 'new' => $new, 'time' => fmt_time($time), 'message' => $new ? 'Attendance marked' : 'Already marked at ' . fmt_time($time)]);
