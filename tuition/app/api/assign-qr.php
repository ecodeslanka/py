<?php
$sid = (int)post('student_id');
$code = trim((string)post('code'));
if ($code === '' || mb_strlen($code) > 190) json_out(['ok' => false, 'error' => 'Invalid card code']);
$s = q1('SELECT * FROM students WHERE id = ?', [$sid]);
if (!$s) json_out(['ok' => false, 'error' => 'Student not found']);
if (preg_match('~[?&]t=([A-Za-z0-9]+)~', $code)) json_out(['ok' => false, 'error' => 'This is a student ID card QR (already linked to a student), not a blank card.']);
$owner = q1('SELECT id, name, student_no, custom_id FROM students WHERE (qr_code = ? OR custom_id = ?) AND id <> ?', [$code, $code, $sid]);
if ($owner) json_out(['ok' => false, 'error' => 'This card is already assigned to ' . $owner['name'] . ' (#' . student_code($owner) . ')']);
q('UPDATE students SET qr_code = ? WHERE id = ?', [$code, $sid]);
$next = q1('SELECT id, name, student_no, custom_id FROM students WHERE qr_code IS NULL AND id <> ? ORDER BY student_no LIMIT 1', [$sid]);
json_out([
    'ok' => true,
    'message' => 'QR card assigned to ' . $s['name'] . ' (#' . student_code($s) . ')',
    'student' => ['name' => $s['name'], 'code' => student_code($s)],
    'next' => $next ? ['id' => $next['id'], 'name' => $next['name'], 'code' => student_code($next)] : null,
]);
