<?php
q('DELETE FROM attendance WHERE student_id = ? AND class_id = ? AND att_date = ?', [(int)post('student_id'), (int)post('class_id'), post('date') ?: date('Y-m-d')]);
json_out(['ok' => true]);
