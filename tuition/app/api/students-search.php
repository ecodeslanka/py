<?php
// Select2 AJAX source
$term = get('q');
$noQr = get('no_qr');
require_perm(['students.view', 'qr.assign', 'idcards.print'], true);
$params = [iid()];
$sql = 'SELECT id, name, student_no, custom_id, qr_code FROM students WHERE institute_id = ?';
if ($term !== '') {
    $sql .= ' AND (name LIKE ? OR mobile LIKE ? OR custom_id = ? OR student_no = ?)';
    array_push($params, "%$term%", "%$term%", $term, ctype_digit($term) ? (int)$term : -1);
}
$sql .= ' ORDER BY qr_code IS NULL DESC, student_no DESC LIMIT 30';
$out = [];
foreach (q($sql, $params) as $s) {
    $out[] = ['id' => $s['id'], 'text' => '#' . student_code($s) . ' · ' . $s['name'] . ($s['qr_code'] ? ' (QR ✓)' : '')];
}
json_out(['results' => $out]);
