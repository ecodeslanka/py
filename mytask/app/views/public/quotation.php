<?php $t = current_tenant(); ?>
<div class="print-doc">
  <div class="flex between"><div><h1 class="mb0"><?= e($t['name']) ?></h1><div class="small muted"><?= e(trim($t['address'] . ', ' . $t['city'], ', ')) ?> · <?= e($t['phone']) ?> · <?= e($t['email']) ?></div></div>
    <div class="right"><h2 class="mb0">Quotation</h2><div><?= e($q['number']) ?><?= $q['revision'] > 1 ? ' (rev ' . (int) $q['revision'] . ')' : '' ?></div><?= status_badge($q['status']) ?></div></div>
  <hr>
  <div class="grid grid-2">
    <div><strong>For:</strong><br><?= e($customer['name']) ?><br><span class="small"><?= e($customer['email']) ?> <?= e($customer['phone']) ?></span></div>
    <div class="right small"><?php if ($q['event_date']): ?>Event date: <strong><?= e(nice_date($q['event_date'])) ?></strong><?= $q['event_end_date'] && $q['event_end_date'] !== $q['event_date'] ? ' – ' . e(nice_date($q['event_end_date'])) : '' ?><br><?php endif; ?>
      <?php if ($q['venue']): ?>Venue: <?= e($q['venue']) ?><br><?php endif; ?>Valid until: <?= e(nice_date($q['valid_until'])) ?></div>
  </div>
  <?php if ($q['title']): ?><h3 class="mt"><?= e($q['title']) ?></h3><?php endif; ?>
  <table class="table mt"><tr><th>Description</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Total</th></tr>
    <?php foreach ($items as $i): ?><tr><td><?= nl2br(e($i['description'])) ?></td><td class="right"><?= (float) $i['qty'] ?></td><td class="right"><?= money($i['unit_price'], $q['currency']) ?></td><td class="right"><?= money($i['total'], $q['currency']) ?></td></tr><?php endforeach; ?>
    <tr><td colspan="3" class="right">Subtotal</td><td class="right"><?= money($q['subtotal'], $q['currency']) ?></td></tr>
    <?php if ((float) $q['discount'] > 0): ?><tr><td colspan="3" class="right">Discount</td><td class="right">-<?= money($q['discount'], $q['currency']) ?></td></tr><?php endif; ?>
    <?php if ((float) $q['travel_fee'] > 0): ?><tr><td colspan="3" class="right">Travel</td><td class="right"><?= money($q['travel_fee'], $q['currency']) ?></td></tr><?php endif; ?>
    <?php if ((float) $q['tax'] > 0): ?><tr><td colspan="3" class="right">Tax (<?= (float) $q['tax_pct'] ?>%)</td><td class="right"><?= money($q['tax'], $q['currency']) ?></td></tr><?php endif; ?>
    <tr><th colspan="3" class="right">Total</th><th class="right"><?= money($q['total'], $q['currency']) ?></th></tr>
    <?php if ((float) $q['deposit_required'] > 0): ?><tr><td colspan="3" class="right">Deposit to confirm</td><td class="right"><strong><?= money($q['deposit_required'], $q['currency']) ?></strong></td></tr><?php endif; ?>
  </table>
  <?php if ($q['notes']): ?><p class="mt"><?= nl2br(e($q['notes'])) ?></p><?php endif; ?>
  <?php if ($q['terms']): ?><h4>Terms</h4><p class="small"><?= nl2br(e($q['terms'])) ?></p><?php endif; ?>
  <div class="no-print mt">
    <?php if ($q['status'] === 'sent' && !$expired): ?>
      <form method="post" class="card"><?= csrf_field() ?>
        <label class="check"><input type="checkbox" name="accept_terms" value="1"> I accept this quotation and its terms.</label>
        <div class="flex"><button class="btn btn-accent" name="action" value="accept"><?= icon('check') ?> Accept quotation</button>
          <input name="reason" placeholder="Reason (if declining)" style="max-width:260px;margin:0"><button class="btn btn-danger" name="action" value="reject" data-confirm="Decline this quotation?">Decline</button></div>
      </form>
    <?php elseif ($expired && $q['status'] === 'sent'): ?><div class="alert alert-warn">This quotation has expired. Please contact <?= e($t['name']) ?> for an updated quote.</div><?php endif; ?>
    <button class="btn" onclick="print()"><?= icon('printer') ?> Print / Save as PDF</button>
  </div>
</div>
