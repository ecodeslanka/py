<?php
header('Content-Type: application/json; charset=utf-8');
if ($action === 'customers') {
    $s = get('q');
    $r = rows("SELECT id, name, mobile, address, remark FROM customers WHERE name LIKE ? OR mobile LIKE ? ORDER BY name LIMIT 15", ["%$s%", "%$s%"]);
    echo json_encode($r);
    exit;
}
if ($action === 'customer-save' && is_post()) {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) { http_response_code(419); echo json_encode(['error' => 'Session expired, refresh the page']); exit; }
    $cid = (int)post('id');
    $d = [post('name'), post('mobile'), post('address'), post('remark')];
    if ($d[0] === '') { echo json_encode(['error' => 'Customer name is required']); exit; }
    if ($d[1] !== '' && strlen(preg_replace('/\D/', '', $d[1])) < 9) { echo json_encode(['error' => 'Mobile number looks too short']); exit; }
    if ($cid) q("UPDATE customers SET name=?, mobile=?, address=?, remark=? WHERE id=?", [...$d, $cid]);
    else {
        // reuse an existing customer with the same name + mobile instead of creating a duplicate
        $ex = $d[1] !== '' ? val("SELECT id FROM customers WHERE mobile=? AND name=? LIMIT 1", [$d[1], $d[0]]) : false;
        if ($ex) $cid = (int)$ex;
        else { q("INSERT INTO customers (name, mobile, address, remark) VALUES (?,?,?,?)", $d); $cid = (int)db()->lastInsertId(); }
    }
    echo json_encode(row("SELECT id, name, mobile, address, remark FROM customers WHERE id=?", [$cid]));
    exit;
}
if ($action === 'notif-count') {
    echo json_encode(notif_counts());
    exit;
}
http_response_code(404);
echo json_encode(['error' => 'not found']);
