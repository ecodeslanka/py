<div class="wrap print-doc">
  <div class="flex between"><img src="<?= asset('img/logo.webp') ?>" alt="MyTask" style="height:60px"><div class="right"><h1>Invoice</h1><p><?= e($inv['number']) ?><br><?= e(nice_date($inv['created_at'])) ?><br>Due <?= e($inv['due_date']) ?></p></div></div>
  <p><strong>Bill to:</strong> <?= e($t['name']) ?><br><?= e($t['address']) ?> <?= e($t['city']) ?><br><?= e($t['email']) ?></p>
  <table class="table"><tr><th>Description</th><th>Qty</th><th class="right">Unit</th><th class="right">Total</th></tr>
    <?php foreach ($items as $i): ?><tr><td><?= e($i['description']) ?></td><td><?= (float) $i['qty'] ?></td><td class="right"><?= money($i['unit_price'], $inv['currency']) ?></td><td class="right"><?= money($i['total'], $inv['currency']) ?></td></tr><?php endforeach; ?>
    <?php if ((float) $inv['discount']): ?><tr><td colspan="3" class="right">Discount</td><td class="right">-<?= money($inv['discount'], $inv['currency']) ?></td></tr><?php endif; ?>
    <?php if ((float) $inv['tax']): ?><tr><td colspan="3" class="right">Tax</td><td class="right"><?= money($inv['tax'], $inv['currency']) ?></td></tr><?php endif; ?>
    <tr><th colspan="3" class="right">Total</th><th class="right"><?= money($inv['total'], $inv['currency']) ?></th></tr>
    <tr><td colspan="3" class="right">Paid</td><td class="right"><?= money($inv['amount_paid'], $inv['currency']) ?></td></tr>
    <tr><th colspan="3" class="right">Balance</th><th class="right"><?= money($inv['total'] - $inv['amount_paid'], $inv['currency']) ?></th></tr></table>
  <p>Status: <strong><?= e(strtoupper($inv['status'])) ?></strong></p>
  <?php if ($bank && $inv['status'] !== 'paid'): ?><p class="small"><strong>Payment details:</strong><br><?= nl2br(e($bank)) ?></p><?php endif; ?>
  <p class="no-print"><button class="btn" onclick="window.print()">Print / save PDF</button></p>
</div>
