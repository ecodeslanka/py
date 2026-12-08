<?php
/** Public bill / quotation link sent by SMS:  /b/{shopId}-{token}  (old links /b/{token} belong to shop 1) */
$code = strtolower($seg[1] ?? '');
$invId = 0;
if (preg_match('/^(?:(\d+)-)?([a-f0-9]{16,32})$/', $code, $m)) {
    $t = set_tenant($m[1] !== '' ? (int)$m[1] : 1);
    if ($t && $t['status'] !== 'suspended') $invId = (int)val("SELECT id FROM invoices WHERE public_token=?", [$m[2]]);
}
$inv = $invId ? load_invoice_public($invId) : null;
if (!$inv) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
$public = true;
require __DIR__ . '/invoice_print.php';

function load_invoice_public(int $id): ?array
{
    $inv = row("SELECT i.*, c.name cname, c.mobile cmobile, c.address caddress FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE i.id=?", [$id]);
    if (!$inv) return null;
    $inv['lines'] = attach_line_warranties(rows("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order, id", [$id]));
    $inv['payments'] = rows("SELECT * FROM invoice_payments WHERE invoice_id=? ORDER BY id", [$id]);
    return $inv;
}
