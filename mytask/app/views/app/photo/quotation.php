<div class="page-head"><h1>Quotation <?= e($q['number']) ?> <span class="tag">rev <?= (int) $q['revision'] ?></span> <span class="badge"><?= e($q['status']) ?></span></h1>
  <div class="flex">
    <?php if ($q['status'] === 'draft' && can('quotations.edit')): ?><a class="btn" href="<?= url('/app/quotations/' . $q['id'] . '/edit') ?>">Edit</a><?php endif; ?>
    <?php if (in_array($q['status'], ['draft', 'sent'], true) && can('quotations.edit')): ?><form method="post" class="inline" action="<?= url('/app/quotations/' . $q['id'] . '/send') ?>"><?= csrf_field() ?><button class="btn btn-primary"><?= $q['status'] === 'sent' ? 'Re-send' : 'Send to customer' ?></button></form><?php endif; ?>
    <?php if (!in_array($q['status'], ['accepted', 'superseded'], true) && can('quotations.edit')): ?><form method="post" class="inline" action="<?= url('/app/quotations/' . $q['id'] . '/revise') ?>"><?= csrf_field() ?><button class="btn">New revision</button></form>
      <form method="post" class="inline" action="<?= url('/app/quotations/' . $q['id'] . '/accept') ?>"><?= csrf_field() ?><button class="btn btn-accent" data-confirm="Mark as accepted (e.g. customer confirmed by phone) and create the booking?">Mark accepted</button></form><?php endif; ?>
    <?php if ($q['booking_id']): ?><a class="btn btn-primary" href="<?= url('/app/bookings/' . $q['booking_id']) ?>">View booking</a><?php endif; ?>
  </div></div>
<?php if ($q['status'] !== 'draft'): ?><div class="card flex"><span>Customer link:</span><code><?= e(url('/quote/' . $q['token'])) ?></code><button class="btn btn-sm" data-copy="<?= e(url('/quote/' . $q['token'])) ?>">Copy</button>
  <?php if ($customer['phone']): ?><a class="btn btn-sm" target="_blank" rel="noopener" href="<?= e(PageService::whatsappLink($customer['phone'], 'Hi ' . $customer['name'] . ', here is your quotation: ' . url('/quote/' . $q['token']))) ?>">Share on WhatsApp</a><?php endif; ?></div><?php endif; ?>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="card"><h3><?= e($q['title']) ?></h3><p>For <strong><?= e($customer['name']) ?></strong> · <?= e($q['event_date']) ?><?= $q['event_end_date'] ? ' → ' . e($q['event_end_date']) : '' ?> · <?= e($q['venue']) ?></p>
    <table class="table"><tr><th>Description</th><th>Qty</th><th class="right">Unit</th><th class="right">Total</th></tr>
      <?php foreach ($items as $i): ?><tr><td><?= e($i['description']) ?></td><td><?= (float) $i['qty'] ?></td><td class="right"><?= money($i['unit_price'], $q['currency']) ?></td><td class="right"><?= money($i['total'], $q['currency']) ?></td></tr><?php endforeach; ?>
      <tr><td colspan="3" class="right">Subtotal</td><td class="right"><?= money($q['subtotal'], $q['currency']) ?></td></tr>
      <?php if ((float) $q['discount']): ?><tr><td colspan="3" class="right">Discount</td><td class="right">-<?= money($q['discount'], $q['currency']) ?></td></tr><?php endif; ?>
      <?php if ((float) $q['travel_fee']): ?><tr><td colspan="3" class="right">Travel</td><td class="right"><?= money($q['travel_fee'], $q['currency']) ?></td></tr><?php endif; ?>
      <?php if ((float) $q['tax']): ?><tr><td colspan="3" class="right">Tax (<?= (float) $q['tax_pct'] ?>%)</td><td class="right"><?= money($q['tax'], $q['currency']) ?></td></tr><?php endif; ?>
      <tr><th colspan="3" class="right">Total</th><th class="right"><?= money($q['total'], $q['currency']) ?></th></tr>
      <tr><td colspan="3" class="right">Deposit required</td><td class="right"><?= money($q['deposit_required'], $q['currency']) ?></td></tr></table>
    <?php if ($q['notes']): ?><h4>Notes</h4><p><?= nl2br(e($q['notes'])) ?></p><?php endif; ?>
    <?php if ($q['terms']): ?><h4>Terms</h4><p class="small"><?= nl2br(e($q['terms'])) ?></p><?php endif; ?>
  </div>
  <div class="card"><h3>History</h3><ul class="timeline">
    <li>Created <?= e(nice_dt($q['created_at'])) ?></li><?php if ($q['sent_at']): ?><li>Sent <?= e(nice_dt($q['sent_at'])) ?></li><?php endif; ?><?php if ($q['accepted_at']): ?><li>Accepted <?= e(nice_dt($q['accepted_at'])) ?></li><?php endif; ?></ul>
    <h4>Revisions</h4><ul class="list-plain"><?php foreach ($revisions as $r): ?><li><?= (int) $r['id'] === (int) $q['id'] ? '▶ ' : '' ?><a href="<?= url('/app/quotations/' . $r['id']) ?>">Revision <?= (int) $r['revision'] ?></a> · <?= e($r['status']) ?> · <?= money($r['total']) ?></li><?php endforeach; ?></ul>
    <?php if ($q['valid_until']): ?><p class="small muted">Valid until <?= e($q['valid_until']) ?></p><?php endif; ?></div>
</div>
