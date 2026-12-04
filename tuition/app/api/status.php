<?php
require_perm(['students.view', 'attendance.scan', 'attendance.mark'], true);
$data = student_status((int)get('student_id'));
if (!$data) json_out(['ok' => false, 'error' => 'Student not found']);
json_out(['ok' => true, 'data' => $data]);
