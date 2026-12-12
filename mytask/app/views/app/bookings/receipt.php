<?php $t = current_tenant(); ?>
<div class="print-doc">
  <div class="flex between"><div><h1 class="mb0"><?= e($t['name']) ?></h1><div class="small muted"><?= e(trim($t['address'] . ', ' . $t['city'], ', ')) ?> · <?= e($t['phone']) ?></div></div><div class="right"><h2 class="mb0">Receipt</h2><div><?= e($p['receipt_no']) ?></div></div></div><hr>
  <dl class="meta"><dt>Date</dt><dd><?= e(nice_dt($p['received_at'])) ?></dd><dt>Received from</dt><dd><?= e($b['customer_name']) ?></dd><dt>Booking</dt><dd><?= e($b['reference']) ?> – <?= e($b['services']) ?></dd>
    <dt>Payment type</dt><dd><?= e(ucfirst($p['type'])) ?> · <?= e(ucfirst($p['method'])) ?> <?= e($p['reference'] ? '(' . $p['reference'] . ')' : '') ?></dd>
    <dt>Amount</dt><dd><strong style="font-size:1.3rem"><?= money($p['amount'], $p['currency']) ?></strong></dd>
    <dt>Booking total</dt><dd><?= money($b['total']) ?></dd><dt>Total paid</dt><dd><?= money($b['amount_paid']) ?></dd><dt>Balance</dt><dd><?= money(max(0, $b['total'] - $b['amount_paid'])) ?></dd></dl>
  <p class="no-print mt"><button class="btn" onclick="print()"><?= icon('printer') ?> Print</button> <a class="btn" href="<?= url('/app/bookings/' . $b['id']) ?>">Back</a></p>
</div>
