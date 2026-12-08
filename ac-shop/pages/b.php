<?php
/** Public bill / quotation link sent by SMS:  /b/{token}  (no login needed) */
$token = strtolower($seg[1] ?? '');
$invId = preg_match('/^[a-f0-9]{16,32}$/', $token) ? (int)val("SELECT id FROM invoices WHERE public_token=?", [$token]) : 0;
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
