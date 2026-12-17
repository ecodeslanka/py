<?php
/** @var array $inv */
$isInv = $inv['doc_type'] === 'invoice';
$methods = ['cash' => 'Cash', 'card' => 'Card', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'];
$svcs = rows("SELECT * FROM service_schedules WHERE invoice_id=? ORDER BY due_date", [$inv['id']]);
$logo = setting('logo');
$footerMode = setting('footer_mode', 'text');
$contacts = array_filter([
    setting('mobile1') ? 'Mob: ' . setting('mobile1') . (setting('mobile2') ? ' / ' . setting('mobile2') : '') : '',
    setting('landline') ? 'Tel: ' . setting('landline') : '',
    setting('whatsapp') ? 'WhatsApp: ' . setting('whatsapp') : '',
]);
$web = array_filter([setting('email'), setting('website')]);
$hasWarr = (bool)array_filter($inv['lines'], fn($l) => !empty($l['warranties']));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($inv['doc_no']) ?> · <?= e(setting('shop_name')) ?></title>
<style>
  @page { size: A4; margin: 12mm; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: "Segoe UI", Roboto, Arial, sans-serif; color: #111; font-size: 12.5px; background: #e9edf2; }
  .page { background: #fff; max-width: 210mm; margin: 16px auto; padding: 14mm 12mm; box-shadow: 0 4px 30px rgba(0,0,0,.12); }
  .head { display: flex; gap: 16px; align-items: flex-start; border-bottom: 3px solid #0b5cab; padding-bottom: 12px; }
  .head img { max-height: 80px; max-width: 160px; object-fit: contain; }
  .shop { flex: 1; }
  .shop h1 { margin: 0; font-size: 22px; color: #0b5cab; }
  .shop .tag { font-style: italic; color: #555; margin: 2px 0 4px; }
  .shop div { line-height: 1.5; }
  .doc { text-align: right; }
  .doc h2 { margin: 0; font-size: 22px; letter-spacing: .1em; color: #0b5cab; text-transform: uppercase; }
  .doc table td { padding: 1px 0 1px 10px; }
  .parties { display: flex; gap: 16px; margin: 14px 0; }
  .box { flex: 1; border: 1px solid #d7dde5; border-radius: 6px; padding: 8px 10px; }
  .box .lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em; color: #667; font-weight: 700; margin-bottom: 3px; }
  table.items { width: 100%; border-collapse: collapse; }
  table.items th { background: #0b5cab; color: #fff; text-align: left; padding: 7px 8px; font-size: 11.5px; }
  table.items td { padding: 7px 8px; border-bottom: 1px solid #e3e7ec; vertical-align: top; }
  table.items .r { text-align: right; white-space: nowrap; }
  table.items .sub { color: #555; font-size: 11.5px; margin-top: 2px; }
  .sum { display: flex; gap: 16px; margin-top: 12px; align-items: flex-start; }
  .sum .left { flex: 1; }
  .totals { width: 280px; border-collapse: collapse; }
  .totals td { padding: 4px 8px; }
  .totals td.r { text-align: right; }
  .totals .grand td { font-size: 16px; font-weight: 800; border-top: 2px solid #111; border-bottom: 2px solid #111; }
  .section { margin-top: 14px; }
  .section h3 { margin: 0 0 6px; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: #0b5cab; }
  .doc .doc-kind-title { font-size: 15px; line-height: 1.2; max-width: 300px; margin-left: auto; }
  .section.terms ol { margin: 0; padding-left: 18px; font-size: 11.5px; color: #333; } .section.terms li { margin-bottom: 3px; }
  .valid-note { font-size: 12px; margin: 8px 0 0; }
  table.mini { width: 100%; border-collapse: collapse; font-size: 11.5px; }
  table.mini th, table.mini td { border: 1px solid #e3e7ec; padding: 5px 7px; text-align: left; }
  table.mini th { background: #f4f7fa; }
  .footer { margin-top: 18px; border-top: 1px solid #d7dde5; padding-top: 10px; }
  .footer img { max-width: 100%; display: block; margin-top: 8px; }
  .sign { display: flex; justify-content: space-between; margin-top: 46px; }
  .sign div { width: 40%; border-top: 1px dotted #333; text-align: center; padding-top: 4px; font-size: 11.5px; }
  .toolbar { position: sticky; top: 0; background: #0d2340; padding: 10px; display: flex; gap: 8px; justify-content: center; z-index: 5; }
  .toolbar a, .toolbar button { background: #fff; color: #0d2340; border: 0; padding: 9px 16px; border-radius: 8px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
  .toolbar button { background: #10b5c9; color: #fff; }
  @media (max-width: 700px) {
    .page { margin: 0; padding: 14px; box-shadow: none; }
    .head, .parties, .sum { flex-direction: column; }
    .doc { text-align: left; }
    .totals { width: 100%; }
    table.items .hide-m { display: none; }
  }
  @media print {
    body { background: #fff; }
    .toolbar { display: none; }
    .page { box-shadow: none; margin: 0; padding: 0; max-width: none; }
    table.items th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .head { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
</style>
</head>
<body>
<?php if (!empty($public)): ?>
<div class="toolbar"><button onclick="window.print()">Print / Save as PDF</button><?php if (setting('mobile1')): ?><a href="tel:<?= e(setting('mobile1')) ?>">Call <?= e(setting('shop_name')) ?></a><?php endif; ?></div>
<?php else: ?>
<div class="toolbar"><a href="<?= e(url('invoices/view/' . $inv['id'])) ?>">← Back</a><button onclick="window.print()">Print</button></div>
<?php endif; ?>
<div class="page">
  <div class="head">
    <?php if ($logo): ?><img src="<?= e(url($logo)) ?>" alt=""><?php endif; ?>
    <div class="shop">
      <h1><?= e(setting('shop_name')) ?></h1>
      <?php if (setting('tagline')): ?><div class="tag"><?= e(setting('tagline')) ?></div><?php endif; ?>
      <div><?= nl2br(e(setting('address'))) ?></div>
      <?php if ($contacts): ?><div><?= e(implode('  |  ', $contacts)) ?></div><?php endif; ?>
      <?php if ($web): ?><div><?= e(implode('  |  ', $web)) ?></div><?php endif; ?>
    </div>
    <div class="doc">
      <h2 class="doc-kind-title"><?= e(doc_kind_title($inv['doc_type'], $inv['doc_kind'] ?? null)) ?></h2>
      <table style="margin-left:auto"><tr><td>No:</td><td><b><?= e($inv['doc_no']) ?></b></td></tr><tr><td>Date:</td><td><?= fdate($inv['doc_date']) ?></td></tr><?php if ($isInv && !empty($inv['installation_date']) && $inv['installation_date'] !== $inv['doc_date']): ?><tr><td>Installed:</td><td><?= fdate($inv['installation_date']) ?></td></tr><?php endif; ?></table>
    </div>
  </div>

  <div class="parties">
    <div class="box"><div class="lbl"><?= $isInv ? 'Bill to' : 'Quotation for' ?></div>
      <b><?= e($inv['cname'] ?: 'Walk-in Customer') ?></b>
      <?php if ($inv['cmobile']): ?><div><?= e($inv['cmobile']) ?></div><?php endif; ?>
      <?php if ($inv['caddress']): ?><div><?= e($inv['caddress']) ?></div><?php endif; ?>
    </div>
    <?php if ($isInv): ?>
    <div class="box"><div class="lbl">Payment status</div>
      <b><?= $inv['balance'] <= 0.001 ? 'PAID' : ($inv['paid'] > 0 ? 'PARTIALLY PAID' : 'UNPAID') ?></b>
      <div>Balance: <?= money($inv['balance']) ?></div>
    </div>
    <?php endif; ?>
  </div>

  <table class="items">
    <thead><tr><th style="width:28px">#</th><th>Description</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r hide-m">Discount</th><th class="r">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($inv['lines'] as $k => $l): ?>
      <tr>
        <td><?= $k + 1 ?></td>
        <td><b><?= e($l['name']) ?></b><?= $l['item_code'] ? ' <span class="sub">(' . e($l['item_code']) . ')</span>' : '' ?>
          <?php if ($l['description']): ?><div class="sub"><?= e($l['description']) ?></div><?php endif; ?>
          <?php if ($l['serial_nos']): ?><div class="sub">Serial No: <b><?= e($l['serial_nos']) ?></b></div><?php endif; ?>
          <?php foreach ($l['warranties'] as $w): ?><div class="sub">Warranty: <?= e($w['name']) ?> (<?= e(period_text((int)$w['period_count'], $w['period_unit'])) ?>)<?= $isInv && $w['expiry_date'] ? ' — valid until <b>' . fdate($w['expiry_date']) . '</b>' : '' ?></div><?php endforeach; ?>
          <?php if ($l['service_plan']): ?><div class="sub">Service: <?= e(plan_text(plan_decode($l['service_plan']))) ?></div><?php endif; ?>
        </td>
        <td class="r"><?= e(qty_unit($l['qty'], $l['unit'] ?? null)) ?></td>
        <td class="r"><?= money($l['unit_price'], false) ?></td>
        <td class="r hide-m"><?= $l['discount_amount'] > 0 ? money($l['discount_amount'], false) . ($l['discount_type'] === 'percent' ? '<div class="sub">' . (float)$l['discount_value'] . '%</div>' : '') : '-' ?></td>
        <td class="r"><b><?= money($l['line_total'], false) ?></b></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="sum">
    <div class="left">
      <?php if ($isInv && $inv['payments']): ?>
        <div class="section" style="margin-top:0"><h3>Payments</h3>
          <table class="mini"><tr><th>Method</th><th>Reference</th><th>Remark</th><th style="text-align:right">Amount</th></tr>
          <?php foreach ($inv['payments'] as $p): ?><tr><td><?= e($methods[$p['method']]) ?></td><td><?= e($p['reference']) ?><?= $p['cheque_date'] ? ' (' . fdate($p['cheque_date']) . ')' : '' ?></td><td><?= e($p['remark']) ?></td><td style="text-align:right"><?= money($p['amount'], false) ?></td></tr><?php endforeach; ?>
          </table></div>
      <?php endif; ?>
      <?php if ($inv['notes']): ?><div class="section"><h3>Notes</h3><?= nl2br(e($inv['notes'])) ?></div><?php endif; ?>
      <?php $terms = trim((string)($inv['doc_terms'] ?? '')); if ($terms === '' && !$isInv) $terms = trim(setting('invoice_terms'));
      if ($terms !== ''): ?><div class="section terms"><h3>Terms &amp; conditions</h3><ol><?php foreach (array_filter(array_map('trim', explode("\n", $terms))) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ol></div><?php endif; ?>
      <?php if (!$isInv && !empty($inv['valid_days'])): ?><p class="valid-note">This quotation is valid until <b><?= fdate(date('Y-m-d', strtotime($inv['doc_date'] . ' +' . (int)$inv['valid_days'] . ' days'))) ?></b>.</p><?php endif; ?>
    </div>
    <table class="totals">
      <tr><td>Sub total</td><td class="r"><?= money($inv['subtotal'], false) ?></td></tr>
      <?php if ($inv['line_discount'] > 0): ?><tr><td>Item discounts</td><td class="r">-<?= money($inv['line_discount'], false) ?></td></tr><?php endif; ?>
      <?php if ($inv['discount_amount'] > 0): ?><tr><td>Discount<?= $inv['discount_type'] === 'percent' ? ' (' . (float)$inv['discount_value'] . '%)' : '' ?></td><td class="r">-<?= money($inv['discount_amount'], false) ?></td></tr><?php endif; ?>
      <tr class="grand"><td>TOTAL</td><td class="r"><?= money($inv['total']) ?></td></tr>
      <?php if ($isInv): ?>
      <tr><td>Paid</td><td class="r"><?= money($inv['paid'], false) ?></td></tr>
      <tr><td><b>Balance</b></td><td class="r"><b><?= money($inv['balance'], false) ?></b></td></tr>
      <?php endif; ?>
    </table>
  </div>

  <?php if ($isInv && $hasWarr): ?>
  <div class="section"><h3>Warranty details</h3>
    <table class="mini"><tr><th>Item</th><th>Serial No</th><th>Warranty</th><th>Valid until</th></tr>
    <?php foreach ($inv['lines'] as $l): foreach ($l['warranties'] as $w): ?>
      <tr><td><?= e($l['name']) ?></td><td><?= e($l['serial_nos'] ?: '-') ?></td><td><?= e($w['name']) ?> (<?= e(period_text((int)$w['period_count'], $w['period_unit'])) ?>)</td><td><b><?= fdate($w['expiry_date']) ?></b></td></tr>
    <?php endforeach; ?>
    <?php endforeach; ?></table></div>
  <?php endif; ?>

  <?php if ($isInv && $svcs): ?>
  <div class="section"><h3>AC service schedule <span style="text-transform:none;letter-spacing:0;color:#666;font-weight:500">(from installation <?= fdate($inv['installation_date']) ?>)</span></h3>
    <table class="mini"><tr><th>Item</th><th>Service</th><th>Due date</th><th>Status</th></tr>
    <?php foreach ($svcs as $s): ?><tr><td><?= e($s['item_name']) ?></td><td><?= e($s['label']) ?></td><td><?= fdate($s['due_date']) ?></td><td><?= e(ucfirst($s['status'])) ?></td></tr><?php endforeach; ?>
    </table></div>
  <?php endif; ?>

  <div class="sign"><div>Customer signature</div><div>Authorized signature</div></div>

  <div class="footer">
    <?php if (in_array($footerMode, ['text', 'both'], true) && setting('invoice_footer')): ?><div><?= setting('invoice_footer') ?></div><?php endif; ?>
    <?php if (in_array($footerMode, ['image', 'both'], true) && setting('footer_image')): ?><img src="<?= e(url(setting('footer_image'))) ?>" alt=""><?php endif; ?>
  </div>
</div>
<?php if (get('auto')): ?><script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script><?php endif; ?>
</body>
</html>
