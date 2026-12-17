<?php
/** @var array $a  agreement with units + visits (agr_load) */
$logo = setting('logo');
$contacts = array_filter([
    setting('mobile1') ? 'Mob: ' . setting('mobile1') . (setting('mobile2') ? ' / ' . setting('mobile2') : '') : '',
    setting('landline') ? 'Tel: ' . setting('landline') : '',
    setting('whatsapp') ? 'WhatsApp: ' . setting('whatsapp') : '',
]);
$web = array_filter([setting('email'), setting('website')]);
$terms = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $a['terms'] ?: agr_text('terms'))))));
$intro = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', agr_text('intro'))))));
$visits = array_values(array_filter($a['visits'], fn($v) => $v['status'] !== 'cancelled'));
$sumQty = array_sum(array_column($a['units'], 'qty'));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($a['agr_no']) ?> · <?= e(setting('shop_name')) ?></title>
<style>
  @page { size: A4; margin: 12mm; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: "Segoe UI", Roboto, Arial, sans-serif; color: #111; font-size: 12.5px; background: #e9edf2; line-height: 1.45; }
  .page { background: #fff; max-width: 210mm; margin: 16px auto; padding: 14mm 12mm; box-shadow: 0 4px 30px rgba(0,0,0,.12); }
  .head { display: flex; gap: 16px; align-items: flex-start; border-bottom: 3px solid #0b5cab; padding-bottom: 12px; }
  .head img { max-height: 80px; max-width: 160px; object-fit: contain; }
  .shop { flex: 1; } .shop h1 { margin: 0; font-size: 22px; color: #0b5cab; } .shop .tag { font-style: italic; color: #555; margin: 2px 0 4px; }
  .doc { text-align: right; } .doc table td { padding: 1px 0 1px 10px; }
  h2.title { text-align: center; font-size: 16px; letter-spacing: .04em; margin: 16px 0 10px; color: #0b5cab; text-decoration: underline; text-underline-offset: 4px; }
  .intro p { margin: 0 0 6px; text-align: justify; }
  .parties { display: flex; gap: 16px; margin: 12px 0; }
  .box { flex: 1; border: 1px solid #d7dde5; border-radius: 6px; padding: 8px 10px; }
  .box .lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em; color: #667; font-weight: 700; margin-bottom: 3px; }
  h3 { margin: 16px 0 6px; font-size: 12.5px; text-transform: uppercase; letter-spacing: .05em; color: #0b5cab; }
  table.items { width: 100%; border-collapse: collapse; font-size: 11.5px; }
  table.items th { background: #0b5cab; color: #fff; text-align: left; padding: 6px 7px; }
  table.items td { padding: 6px 7px; border-bottom: 1px solid #e3e7ec; vertical-align: top; }
  table.items .r { text-align: right; white-space: nowrap; } table.items .c { text-align: center; }
  table.items tfoot td { font-weight: 800; font-size: 13px; border-top: 2px solid #111; border-bottom: 2px solid #111; }
  .visits { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
  .visits div { border: 1px solid #d7dde5; border-radius: 6px; padding: 5px 8px; font-size: 11.5px; }
  .visits b { display: block; } .visits .chem { border-color: #7c3aed; } .visits .done { background: #ecfdf5; }
  ol.terms { margin: 0; padding-left: 20px; } ol.terms li { margin-bottom: 4px; text-align: justify; }
  .decl { border: 1px solid #d7dde5; border-radius: 6px; padding: 10px 12px; margin-top: 6px; }
  .sign { display: flex; justify-content: space-between; gap: 30px; margin-top: 44px; }
  .sign div { flex: 1; border-top: 1px dotted #333; text-align: center; padding-top: 4px; font-size: 11.5px; }
  .toolbar { position: sticky; top: 0; background: #0d2340; padding: 10px; display: flex; gap: 8px; justify-content: center; z-index: 5; }
  .toolbar a, .toolbar button { background: #fff; color: #0d2340; border: 0; padding: 9px 16px; border-radius: 8px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
  .toolbar button { background: #10b5c9; color: #fff; }
  @media (max-width: 700px) {
    .page { margin: 0; padding: 14px; box-shadow: none; }
    .head, .parties { flex-direction: column; } .doc { text-align: left; }
    .visits { grid-template-columns: repeat(2, 1fr); }
    table.items .hide-m { display: none; }
  }
  @media print {
    body { background: #fff; } .toolbar { display: none; }
    .page { box-shadow: none; margin: 0; padding: 0; max-width: none; }
    table.items th, .head, .visits .done { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-break { break-inside: avoid; }
  }
</style>
</head>
<body>
<div class="toolbar"><a href="<?= e(url('agreements/view/' . $a['id'])) ?>">← Back</a><button onclick="window.print()">Print / Save as PDF</button></div>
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
    <div class="doc"><table style="margin-left:auto">
      <tr><td>Agreement No:</td><td><b><?= e($a['agr_no']) ?></b></td></tr>
      <tr><td>Date:</td><td><?= fdate(substr((string)$a['created_at'], 0, 10) ?: $a['start_date']) ?></td></tr>
      <tr><td>Period:</td><td><b><?= fdate($a['start_date']) ?> – <?= fdate($a['end_date']) ?></b></td></tr>
    </table></div>
  </div>

  <h2 class="title"><?= e(agr_text('title')) ?></h2>
  <div class="intro"><?php foreach ($intro as $p): ?><p><?= agr_render($p) ?></p><?php endforeach; ?></div>

  <div class="parties">
    <div class="box"><div class="lbl">Customer</div>
      <b><?= e($a['cname'] ?: '-') ?></b>
      <?php if ($a['contact']): ?><div>Attn: <?= e($a['contact']) ?></div><?php endif; ?>
      <?php if ($a['cmobile']): ?><div><?= e($a['cmobile']) ?></div><?php endif; ?>
      <?php if ($a['caddress']): ?><div><?= e($a['caddress']) ?></div><?php endif; ?>
    </div>
    <div class="box"><div class="lbl">Installation site</div>
      <div><?= e($a['site'] ?: ($a['caddress'] ?: '-')) ?></div>
      <div><?= (int)$sumQty ?> unit(s) · <?= count($visits) ?> scheduled visit(s)</div>
    </div>
  </div>

  <h3>1.0 Schedule of equipment &amp; charges</h3>
  <table class="items">
    <thead><tr><th>#</th><th>Model No</th><th>Serial No</th><th class="hide-m">Location</th><th class="c">Qty</th><th class="c">Regular / yr</th><th class="r">Rate</th><th class="c">Chemical / yr</th><th class="r">Rate</th><th class="r">Total</th></tr></thead>
    <tbody><?php foreach ($a['units'] as $k => $u): ?>
      <tr><td><?= $k + 1 ?></td><td><b><?= e($u['model_no']) ?></b></td><td><?= e($u['serial_no'] ?: '-') ?></td><td class="hide-m"><?= e($u['location'] ?: '-') ?></td>
        <td class="c"><?= (int)$u['qty'] ?></td><td class="c"><?= (int)$u['reg_freq'] ?></td><td class="r"><?= money($u['reg_rate'], false) ?></td>
        <td class="c"><?= (int)$u['chem_freq'] ?></td><td class="r"><?= money($u['chem_rate'], false) ?></td><td class="r"><b><?= money($u['unit_total'], false) ?></b></td></tr>
    <?php endforeach; ?></tbody>
    <tfoot><tr><td colspan="9" class="r">TOTAL PAYABLE (annually in advance)</td><td class="r"><?= money($a['total']) ?></td></tr></tfoot>
  </table>

  <?php if ($visits): ?>
  <div class="no-break">
  <h3>Service visit schedule</h3>
  <div class="visits"><?php foreach ($visits as $v): ?>
    <div class="<?= $v['kind'] === 'chemical' ? 'chem' : '' ?> <?= $v['status'] === 'done' ? 'done' : '' ?>"><b>Visit <?= (int)$v['visit_no'] ?> · <?= fdate($v['due_date']) ?></b><?= $v['kind'] === 'chemical' ? 'Chemical service' : 'Regular service' ?><?= $v['status'] === 'done' ? ' ✓ ' . fdate($v['done_date']) : '' ?></div>
  <?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <h3>2.0 Terms &amp; conditions</h3>
  <ol class="terms"><?php foreach ($terms as $t): ?><li><?= agr_render($t) ?></li><?php endforeach; ?></ol>

  <div class="no-break">
    <h3><?= e(setting('agr_decl_title', '') ?: '3.0 Declaration by customer') ?></h3>
    <div class="decl"><?= agr_render(agr_text('declaration')) ?></div>
    <div class="sign">
      <div>Customer signature &amp; date<br><small><?= e($a['cname'] ?: '') ?></small></div>
      <div>For <?= e(setting('shop_name')) ?><br><small>Authorized signature &amp; date</small></div>
    </div>
  </div>
</div>
</body>
</html>
