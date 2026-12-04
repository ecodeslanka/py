<?php
require_perm('payments.collect', true);
$sid = (int)post('student_id');
$type = post('pay_type') === 'admission' ? 'admission' : 'class';
$amount = round((float)post('amount'), 2);
$s = own('students', $sid);
if (!$s) json_out(['ok' => false, 'error' => 'Student not found']);
if ($amount <= 0) json_out(['ok' => false, 'error' => 'Enter an amount greater than 0']);
if ($type === 'admission') {
    record_payment($sid, null, 'admission', null, $amount, post('note'));
    json_out(['ok' => true, 'message' => 'Admission fee ' . money0($amount) . ' recorded']);
}
$cid = (int)post('class_id');
$month = post('month');
if (!preg_match('~^\d{4}-\d{2}-01$~', $month)) json_out(['ok' => false, 'error' => 'Invalid month']);
if (!own('classes', $cid) || !qv('SELECT id FROM student_classes WHERE student_id = ? AND class_id = ?', [$sid, $cid])) json_out(['ok' => false, 'error' => 'Student is not in this class']);
record_payment($sid, $cid, 'class', $month, $amount, post('note'));
json_out(['ok' => true, 'message' => money0($amount) . ' recorded for ' . month_label($month)]);
