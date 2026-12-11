<?php $inv = $invoice; $isRent = $inv['invoice_type'] === 'RO'; ?>
<div class="print-bar no-print">
  <a class="btn" href="<?= url('invoices/view', ['id' => $inv['id']]) ?>"><?= icon('chevron-left') ?>Back</a>
  <button class="btn btn-primary" onclick="window.print()"><?= icon('printer') ?>Print / Save as PDF</button>
</div>
<div class="doc">
  <div class="doc-head">
    <div>
      <?php if ($shop['logo']): ?><img src="<?= e(upload_url($shop['logo'])) ?>" alt=""><br><?php endif; ?>
      <h2 style="margin-top:4px"><?= e($shop['name']) ?></h2>
      <div class="muted small"><?= e($inv['branch_name']) ?><?= $inv['branch_address'] ? ' &middot; ' . e($inv['branch_address']) : ($shop['address'] ? ' &middot; ' . e($shop['address']) : '') ?></div>
      <div class="muted small"><?= implode(' &middot; ', array_map('e', array_filter([$inv['branch_phone'] ?: $shop['phone'], $shop['email']]))) ?></div>
    </div>
    <div class="doc-title">
      <h1><?= e(strtoupper(invoice_type_label($inv['invoice_type']))) ?></h1>
      <div style="font-size:14px;font-weight:700;color:var(--navy)"><?= e($inv['invoice_no']) ?></div>
      <div class="small">Date: <?= dmy($inv['invoice_date']) ?></div>
      <?php if ($inv['status'] === 'cancelled'): ?><div style="color:var(--danger);font-weight:800;margin-top:4px">CANCELLED</div><?php endif; ?>
    </div>
  </div>
  <div class="grid g2" style="margin-bottom:12px">
    <div><div class="muted small">Bill to</div><b><?= e($inv['customer_name'] ?? 'Walk-in customer') ?></b><div class="small"><?= e($inv['customer_mobile'] ?? '') ?></div><div class="small"><?= e($inv['customer_address'] ?? '') ?></div></div>
    <div class="text-right small">
      <?php if ($inv['delivery_date']): ?><div>Delivery date: <b><?= dmy($inv['delivery_date']) ?></b></div><?php endif; ?>
      <?php if ($inv['fitting_date']): ?><div>Fit-on date: <b><?= dmy($inv['fitting_date']) ?></b></div><?php endif; ?>
      <?php if ($isRent): ?><div>Rent: <b><?= dmy($inv['rent_date']) ?></b> &middot; Return: <b><?= dmy($inv['return_date']) ?></b></div><?php endif; ?>
      <?php if ($inv['salesperson_name']): ?><div>Served by: <?= e($inv['salesperson_name']) ?></div><?php endif; ?>
    </div>
  </div>
  <table class="table">
    <thead><tr><th>#</th><th>Description</th><?php if ($isRent): ?><th>Period</th><th class="num">Deposit</th><?php endif; ?><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th></tr></thead>
    <tbody>
    <?php $n = 0; foreach ($items as $it): ?>
      <tr><td><?= ++$n ?></td><td><?= e($it['description']) ?><?= $it['item_date'] && !$isRent ? '<span class="sub">Due ' . dmy($it['item_date']) . '</span>' : '' ?></td>
        <?php if ($isRent): ?><td class="nowrap"><?= dmy($it['rent_from']) ?> - <?= dmy($it['rent_to']) ?></td><td class="num"><?= money($it['deposit']) ?></td><?php endif; ?>
        <td class="num"><?= qty($it['qty']) ?></td><td class="num"><?= money($it['unit_price']) ?></td><td class="num"><?= money($it['amount']) ?></td></tr>
    <?php endforeach; ?>
    <?php foreach ($materials as $m): ?>
      <tr><td><?= ++$n ?></td><td><?= e($m['material_name']) ?></td><?php if ($isRent): ?><td></td><td></td><?php endif; ?>
        <td class="num"><?= qty($m['qty']) ?> <?= e($m['unit']) ?></td><td class="num"><?= money($m['unit_price']) ?></td><td class="num"><?= money($m['amount']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div style="display:flex;justify-content:space-between;gap:20px;margin-top:12px;flex-wrap:wrap">
    <div class="small" style="flex:1;min-width:220px">
      <?php if ($inv['notes']): ?><b>Notes</b><br><?= nl2br(e($inv['notes'])) ?><br><br><?php endif; ?>
      <?php if ($payments): ?><b>Payments</b><br><?php foreach ($payments as $p): ?><?= dmy($p['paid_at']) ?> &middot; <?= e(InvoiceService::PAYMENT_METHODS[$p['method']] ?? $p['method']) ?><?= $p['kind'] === 'reversal' ? ' (reversal)' : '' ?> &middot; <?= money($p['amount']) ?><br><?php endforeach; ?><?php endif; ?>
    </div>
    <table class="totals" style="width:260px">
      <tr><td>Subtotal</td><td><?= money($inv['subtotal']) ?></td></tr>
      <?php if ((float)$inv['discount_amount'] > 0): ?><tr><td>Discount</td><td>- <?= money($inv['discount_amount']) ?></td></tr><?php endif; ?>
      <tr class="grand"><td>Total (<?= e($shop['currency']) ?>)</td><td><?= money($inv['total']) ?></td></tr>
      <tr><td>Paid</td><td><?= money($inv['paid']) ?></td></tr>
      <tr class="bal"><td>Balance</td><td><?= money($inv['balance']) ?></td></tr>
      <?php if ($isRent && (float)$inv['deposit_total'] > 0): ?><tr><td>Refundable deposit</td><td><?= money($inv['deposit_total']) ?></td></tr><?php endif; ?>
    </table>
  </div>
  <?php if ($shop['invoice_footer']): ?><div class="small" style="margin-top:18px;text-align:center"><?= nl2br(e($shop['invoice_footer'])) ?></div><?php endif; ?>
  <div class="foot"><span>Printed <?= date('d M Y, h:i A') ?></span><span>Software by <?= POWERED_BY ?> &middot; ecodes.lk</span></div>
</div>
<script>if (location.hash === '#auto') window.print();</script>
