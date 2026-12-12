<?php $t = current_tenant(); ?>
<div class="print-doc">
  <div class="flex between"><div><h1 class="mb0"><?= e($t['name']) ?></h1><div class="small muted"><?= e(trim($t['address'] . ', ' . $t['city'], ', ')) ?> <?= e($t['phone']) ?></div></div>
    <div class="right"><h2 class="mb0">Receipt</h2><div class="small">Booking <?= e($b['reference']) ?></div></div></div>
  <hr><p><strong><?= e($b['customer_name']) ?></strong><br><?= e(nice_dt($b['start_at'])) ?></p>
  <table class="table"><tr><th>Item</th><th class="right">Amount</th></tr>
    <?php foreach ($items as $i): ?><tr><td><?= e($i['name']) ?></td><td class="right"><?= money($i['price'], $b['currency']) ?></td></tr><?php endforeach; ?>
    <?php if ((float) $b['discount'] > 0): ?><tr><td>Discount</td><td class="right">-<?= money($b['discount'], $b['currency']) ?></td></tr><?php endif; ?>
    <?php if ((float) $b['travel_fee'] > 0): ?><tr><td>Travel fee</td><td class="right"><?= money($b['travel_fee'], $b['currency']) ?></td></tr><?php endif; ?>
    <?php if ((float) $b['tax'] > 0): ?><tr><td>Tax</td><td class="right"><?= money($b['tax'], $b['currency']) ?></td></tr><?php endif; ?>
    <tr><th>Total</th><th class="right"><?= money($b['total'], $b['currency']) ?></th></tr></table>
  <h3 class="mt">Payments</h3>
  <table class="table"><tr><th>Receipt #</th><th>Date</th><th>Method</th><th class="right">Amount</th></tr>
    <?php foreach ($payments as $p): ?><tr><td><?= e($p['receipt_no']) ?></td><td><?= e(local($p['received_at'], 'j M Y')) ?></td><td><?= e(ucfirst($p['method']) . ' · ' . $p['type']) ?></td><td class="right"><?= money($p['amount'], $p['currency']) ?></td></tr><?php endforeach; ?>
    <tr><th colspan="3">Balance due</th><th class="right"><?= money(max(0, $b['total'] - $b['amount_paid']), $b['currency']) ?></th></tr></table>
  <p class="no-print mt"><button class="btn" onclick="print()"><?= icon('printer') ?> Print / Save PDF</button></p>
</div>
