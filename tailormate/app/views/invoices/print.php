<?php
$inv = $invoice;
$type = $inv['invoice_type'];
$isRent = $type === 'RO';
$isTailor = in_array($type, ['SO', 'SUB', 'FF'], true);
$cur = $shop['currency'] ?: 'LKR';
$kind = invoice_type_label($type);
$cancelled = $inv['status'] === 'cancelled';
$paidFull = !$cancelled && (float)$inv['total'] > 0 && (float)$inv['balance'] <= 0;
$address = $inv['branch_address'] ?: $shop['address'];
$phone = $inv['branch_phone'] ?: $shop['phone'];
$methods = InvoiceService::PAYMENT_METHODS;
$activePayments = array_values(array_filter($payments, fn($p) => $p['status'] !== 'reversed' && $p['kind'] !== 'reversal'));
$hasReversals = count($activePayments) !== count($payments);
$itemNo = [];
foreach ($items as $i => $it) { $itemNo[$it['id']] = $i + 1; }
$sizeUrl = fn($s) => url('invoices/print', ['id' => $inv['id'], 'size' => $s]);
$dates = [];
if ($isRent) {
    if ($inv['rent_date']) $dates[] = ['Rent date', dmy($inv['rent_date'])];
    if ($inv['return_date']) $dates[] = ['Return date', dmy($inv['return_date'])];
} else {
    if ($inv['delivery_date']) $dates[] = ['Delivery', dmy($inv['delivery_date'])];
}
if ($inv['fitting_date'] && ($isTailor || $isRent)) $dates[] = ['Fit-on', dmy($inv['fitting_date'])];
?>
<link rel="stylesheet" href="<?= asset('css/print.css') ?>">
<style>@page{size:<?= $size === '80' ? '80mm auto' : 'A4' ?>;margin:<?= $size === '80' ? '3mm' : '11mm 12mm' ?>}</style>

<div class="pbar no-print">
  <a class="btn" href="<?= url('invoices/view', ['id' => $inv['id']]) ?>"><?= icon('chevron-left') ?>Back to invoice</a>
  <div class="seg" role="group" aria-label="Paper size">
    <a href="<?= $sizeUrl('a4') ?>" class="<?= $size === 'a4' ? 'on' : '' ?>">A4</a>
    <a href="<?= $sizeUrl('80') ?>" class="<?= $size === '80' ? 'on' : '' ?>">80mm</a>
  </div>
  <button class="btn btn-primary" onclick="window.print()"><?= icon('printer') ?>Print / Save PDF</button>
</div>

<?php if ($size === '80'): /* ================= 80mm thermal receipt ================= */ ?>
<article class="rcpt">
  <header class="r-head">
    <?php if ($shop['logo']): ?><img src="<?= e(upload_url($shop['logo'])) ?>" alt=""><?php endif; ?>
    <h1><?= e($shop['name']) ?></h1>
    <div><?= e($inv['branch_name']) ?></div>
    <?php if ($address): ?><div><?= e($address) ?></div><?php endif; ?>
    <?php if ($phone): ?><div>Tel: <?= e($phone) ?></div><?php endif; ?>
  </header>
  <div class="r-kind"><?= e(strtoupper($kind)) ?></div>
  <div class="r-no"><?= e($inv['invoice_no']) ?></div>
  <?php if ($cancelled): ?><div class="r-flag">*** CANCELLED ***</div><?php endif; ?>
  <div class="r-rule"></div>
  <dl class="r-kv">
    <dt>Date</dt><dd><?= dmy($inv['invoice_date']) ?></dd>
    <?php foreach ($dates as [$l, $v]): ?><dt><?= e($l) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?>
    <dt>Customer</dt><dd><?= e($inv['customer_name'] ?? 'Walk-in') ?></dd>
    <?php if (!empty($inv['customer_mobile'])): ?><dt>Mobile</dt><dd><?= e($inv['customer_mobile']) ?></dd><?php endif; ?>
    <?php if ($inv['salesperson_name']): ?><dt>Served by</dt><dd><?= e($inv['salesperson_name']) ?></dd><?php endif; ?>
  </dl>
  <div class="r-rule"></div>
  <div class="r-items">
    <?php foreach ($items as $i => $it): ?>
      <div class="r-item">
        <div class="r-name"><?= $i + 1 ?>. <?= e($it['description']) ?></div>
        <?php if ($isRent && $it['rent_from']): ?><div class="r-note"><?= dmy($it['rent_from']) ?> &rarr; <?= dmy($it['rent_to']) ?></div><?php endif; ?>
        <?php if (!$isRent && $it['item_date']): ?><div class="r-note"><?= $isTailor ? 'Delivery' : 'Date' ?> <?= dmy($it['item_date']) ?></div><?php endif; ?>
        <?php if (($isTailor || $isRent) && $it['fit_date']): ?><div class="r-note">Fit-on <?= dmy($it['fit_date']) ?></div><?php endif; ?>
        <div class="r-line"><span><?= qty($it['qty']) ?> x <?= money($it['unit_price']) ?></span><b><?= money($it['amount']) ?></b></div>
      </div>
    <?php endforeach; ?>
    <?php foreach ($materials as $m): ?>
      <div class="r-item">
        <div class="r-name"><?= e($m['material_name']) ?><?= $m['invoice_item_id'] && isset($itemNo[$m['invoice_item_id']]) ? ' <span class="r-note">(item ' . $itemNo[$m['invoice_item_id']] . ')</span>' : '' ?></div>
        <div class="r-line"><span><?= qty($m['qty']) ?> <?= e($m['unit']) ?> x <?= money($m['unit_price']) ?></span><b><?= money($m['amount']) ?></b></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="r-rule"></div>
  <table class="r-tot">
    <tr><td>Subtotal</td><td><?= money($inv['subtotal']) ?></td></tr>
    <?php if ((float)$inv['discount_amount'] > 0): ?><tr><td>Discount</td><td>-<?= money($inv['discount_amount']) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>TOTAL <?= e($cur) ?></td><td><?= money($inv['total']) ?></td></tr>
    <?php foreach ($activePayments as $p): ?><tr><td><?= e($methods[$p['method']] ?? $p['method']) ?> <?= date('d/m', strtotime($p['paid_at'])) ?></td><td><?= money($p['amount']) ?></td></tr><?php endforeach; ?>
    <tr><td>Paid</td><td><?= money($inv['paid']) ?></td></tr>
    <tr class="bal"><td>BALANCE</td><td><?= money($inv['balance']) ?></td></tr>
  </table>
  <?php if ($isRent && ((float)$inv['deposit_total'] > 0 || $custody['nic_held'])): ?>
    <div class="r-rule"></div>
    <div class="r-custody">
      <?php if ((float)$inv['deposit_total'] > 0): ?><div class="r-line"><span>Refundable deposit</span><b><?= money($inv['deposit_total']) ?></b></div><?php endif; ?>
      <?php if ($custody['deposit_held'] > 0): ?><div class="r-line"><span>Deposit held</span><b><?= money($custody['deposit_held']) ?></b></div><?php endif; ?>
      <?php if ($custody['nic_held']): ?><div class="r-note">NIC held by shop until return</div><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($paidFull): ?><div class="r-paid">PAID IN FULL</div><?php endif; ?>
  <?php if ($shop['invoice_footer']): ?><div class="r-thanks"><?= nl2br(e($shop['invoice_footer'])) ?></div><?php endif; ?>
  <footer class="r-foot">
    <div>Printed <?= date('d/m/Y h:i A') ?></div>
    <div>Powered by <?= POWERED_BY ?> &middot; 0769778608</div>
  </footer>
</article>

<?php else: /* ================= A4 invoice ================= */ ?>
<article class="inv">
  <div class="inv-accent"><i></i></div>
  <div class="inv-run"><span><?= e($shop['name']) ?> &nbsp;|&nbsp; <?= e($kind) ?></span><span><?= e($inv['invoice_no']) ?></span></div>

  <header class="inv-head">
    <div class="inv-brand">
      <?php if ($shop['logo']): ?>
        <img src="<?= e(upload_url($shop['logo'])) ?>" alt="">
      <?php else: ?>
        <div class="inv-mono"><?= e(mb_strtoupper(mb_substr($shop['name'], 0, 1))) ?></div>
      <?php endif; ?>
      <div>
        <h1><?= e($shop['name']) ?></h1>
        <div class="inv-addr"><?= e($inv['branch_name']) ?><?= $address ? ' &middot; ' . e($address) : '' ?></div>
        <div class="inv-addr"><?= implode(' &middot; ', array_map('e', array_filter([$phone ? 'Tel ' . $phone : '', $shop['email']]))) ?></div>
      </div>
    </div>
    <div class="inv-title">
      <div class="inv-code"><?= e($type) ?></div>
      <h2><?= e($kind) ?></h2>
      <div class="inv-no"><?= e($inv['invoice_no']) ?></div>
      <?php if ($inv['parent_no']): ?><div class="inv-ref">Linked to <?= e($inv['parent_no']) ?></div><?php endif; ?>
    </div>
  </header>

  <section class="inv-band">
    <div class="b-cust">
      <label>Bill to</label>
      <strong><?= e($inv['customer_name'] ?? 'Walk-in customer') ?></strong>
      <?php if (!empty($inv['customer_mobile'])): ?><span><?= e($inv['customer_mobile']) ?></span><?php endif; ?>
      <?php if (!empty($inv['customer_address'])): ?><span><?= e($inv['customer_address']) ?></span><?php endif; ?>
    </div>
    <div><label>Invoice date</label><strong><?= dmy($inv['invoice_date']) ?></strong></div>
    <?php foreach ($dates as [$l, $v]): ?><div><label><?= e($l) ?></label><strong><?= e($v) ?></strong></div><?php endforeach; ?>
    <?php if ($inv['salesperson_name']): ?><div><label>Served by</label><strong><?= e($inv['salesperson_name']) ?></strong></div><?php endif; ?>
  </section>

  <table class="inv-table">
    <thead><tr>
      <th class="c-no">#</th><th>Item</th>
      <?php if ($isRent): ?><th>Rental period</th><th class="r">Deposit</th><?php endif; ?>
      <th class="r">Qty</th><th class="r">Price</th><th class="r">Amount (<?= e($cur) ?>)</th>
    </tr></thead>
    <tbody>
    <?php $n = 0; foreach ($items as $it): ?>
      <tr>
        <td class="c-no"><?= str_pad((string)++$n, 2, '0', STR_PAD_LEFT) ?></td>
        <td>
          <div class="i-name"><?= e($it['description']) ?></div>
          <?php $meta = array_filter([
              !$isRent && $it['item_date'] ? ($isTailor ? 'Delivery ' : 'Date ') . dmy($it['item_date']) : '',
              ($isTailor || $isRent) && $it['fit_date'] ? 'Fit-on ' . dmy($it['fit_date']) : '',
              $it['notes'] ? $it['notes'] : '',
          ]); if ($meta): ?><div class="i-meta"><?= e(implode(' · ', $meta)) ?></div><?php endif; ?>
        </td>
        <?php if ($isRent): ?><td class="nowrap"><?= $it['rent_from'] ? dmy($it['rent_from']) . ' &rarr; ' . dmy($it['rent_to']) : '-' ?></td><td class="r"><?= (float)$it['deposit'] > 0 ? money($it['deposit']) : '-' ?></td><?php endif; ?>
        <td class="r"><?= qty($it['qty']) ?></td><td class="r"><?= money($it['unit_price']) ?></td><td class="r b"><?= money($it['amount']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php foreach ($materials as $m): ?>
      <tr class="is-mat">
        <td class="c-no"><?= str_pad((string)++$n, 2, '0', STR_PAD_LEFT) ?></td>
        <td><div class="i-name"><?= e($m['material_name']) ?></div><div class="i-meta"><?= $m['invoice_item_id'] && isset($itemNo[$m['invoice_item_id']]) ? 'Material for item ' . str_pad((string)$itemNo[$m['invoice_item_id']], 2, '0', STR_PAD_LEFT) : 'Material' ?></div></td>
        <?php if ($isRent): ?><td></td><td></td><?php endif; ?>
        <td class="r"><?= qty($m['qty']) ?> <?= e($m['unit']) ?></td><td class="r"><?= money($m['unit_price']) ?></td><td class="r b"><?= money($m['amount']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <section class="inv-sum">
    <div class="s-left">
      <div class="s-block">
        <h3>Payments received</h3>
        <?php if ($activePayments): ?>
          <table class="s-pay">
            <?php foreach ($activePayments as $p): ?>
              <tr><td><?= dmy($p['paid_at']) ?></td><td><?= e($methods[$p['method']] ?? ucfirst($p['method'])) ?><?= $p['reference'] ? ' <span>' . e($p['reference']) . '</span>' : '' ?></td><td class="r"><?= money($p['amount']) ?></td></tr>
            <?php endforeach; ?>
          </table>
          <?php if ($hasReversals): ?><p class="s-small">Reversed payments are not shown.</p><?php endif; ?>
        <?php else: ?>
          <p class="s-small">No payment recorded yet.</p>
        <?php endif; ?>
      </div>
      <?php if ($isRent && ((float)$inv['deposit_total'] > 0 || $custody['nic_held'])): ?>
        <div class="s-block s-custody">
          <h3>Rental custody</h3>
          <?php if ((float)$inv['deposit_total'] > 0): ?><div class="s-row"><span>Refundable deposit</span><b><?= money($inv['deposit_total']) ?></b></div><?php endif; ?>
          <?php if ($custody['deposit_held'] > 0): ?><div class="s-row"><span>Deposit held by shop</span><b><?= money($custody['deposit_held']) ?></b></div><?php endif; ?>
          <?php if ($custody['deposit_returned'] > 0): ?><div class="s-row"><span>Deposit returned</span><b><?= money($custody['deposit_returned']) ?></b></div><?php endif; ?>
          <div class="s-row"><span>Customer NIC</span><b><?= $custody['nic_held'] ? 'Held until return' : ($inv['nic_returned_at'] ? 'Returned ' . dmy($inv['nic_returned_at']) : 'Not held') ?></b></div>
          <p class="s-small">The deposit is refunded when the items are returned in good condition. It is not part of the invoice total.</p>
        </div>
      <?php endif; ?>
      <?php if ($inv['notes']): ?>
        <div class="s-block"><h3>Notes</h3><p><?= nl2br(e($inv['notes'])) ?></p></div>
      <?php endif; ?>
    </div>
    <div class="s-right">
      <table class="s-tot">
        <tr><td>Subtotal</td><td><?= money($inv['subtotal']) ?></td></tr>
        <?php if ((float)$inv['discount_amount'] > 0): ?><tr><td>Discount<?= $inv['discount_type'] === 'percent' ? ' (' . rtrim(rtrim(number_format((float)$inv['discount_value'], 2), '0'), '.') . '%)' : '' ?></td><td>&minus; <?= money($inv['discount_amount']) ?></td></tr><?php endif; ?>
        <tr class="grand"><td>Total <?= e($cur) ?></td><td><?= money($inv['total']) ?></td></tr>
        <tr><td>Paid</td><td><?= money($inv['paid']) ?></td></tr>
        <tr class="bal"><td>Balance due</td><td><?= money($inv['balance']) ?></td></tr>
      </table>
      <?php if ($paidFull): ?><div class="stamp stamp-ok">Paid in full</div><?php endif; ?>
    </div>
  </section>

  <section class="inv-sign">
    <div><i></i>Customer signature</div>
    <div><i></i>Authorised by <?= e($shop['name']) ?></div>
  </section>

  <?php if ($shop['invoice_footer']): ?><div class="inv-thanks"><?= nl2br(e($shop['invoice_footer'])) ?></div><?php endif; ?>

  <footer class="inv-foot">
    <span><?= POWERED_BY ?> &bull; Tailor Shop Management System &bull; 0769778608</span>
    <span>Printed <?= date('d M Y, h:i A') ?></span>
  </footer>
  <?php if ($cancelled): ?><div class="stamp stamp-void">Cancelled</div><?php endif; ?>
</article>
<?php endif; ?>
<script>if (location.hash === '#auto') window.print();</script>
