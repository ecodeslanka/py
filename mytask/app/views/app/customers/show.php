<?php $wf = workflow(); ?>
<div class="page-head"><h1><?= e($c['name']) ?></h1>
  <div class="flex">
    <?php if (can('bookings.create')): ?><a class="btn btn-primary" href="<?= url('/app/bookings/new?customer_id=' . $c['id']) ?>">+ New <?= e(strtolower(term('booking', 'booking'))) ?></a><?php endif; ?>
    <?php if ($c['phone']): ?><a class="btn" target="_blank" rel="noopener" href="<?= e(PageService::whatsappLink($c['phone'])) ?>">WhatsApp</a><?php endif; ?>
    <?php if (can('customers.edit')): ?><a class="btn" href="<?= url('/app/customers/' . $c['id'] . '/edit') ?>">Edit</a><?php endif; ?>
    <?php if (can('customers.export')): ?><a class="btn" href="<?= url('/app/customers/' . $c['id'] . '/export') ?>">Export data</a><?php endif; ?>
    <?php if (can('customers.delete')): ?><form method="post" class="inline" action="<?= url('/app/customers/' . $c['id'] . '/delete') ?>"><?= csrf_field() ?><button class="btn btn-danger" data-confirm="Delete and anonymise this customer? Financial history is kept.">Delete</button></form><?php endif; ?>
  </div></div>
<?php if (can('bookings.create') && ($pkgs = PackageService::list((int) current_tenant()['id'], true))): ?>
<form class="card" method="get" action="<?= url('/app/packages/0/assign') ?>" id="assign-pkg">
  <div class="card-head"><h3><?= icon('package') ?> Assign a package</h3></div>
  <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
  <div class="flex"><select name="pkg" class="grow" style="margin:0;min-width:200px" required><option value="">Choose package…</option><?php foreach ($pkgs as $pk): ?><option value="<?= $pk['id'] ?>"><?= e($pk['name']) ?> · <?= money((float) $pk['price'] - (float) $pk['discount']) ?></option><?php endforeach; ?></select>
    <button class="btn btn-accent" name="to" value="booking"><?= icon('calendar-plus') ?> Book</button>
    <?php if (module_on('quotations') && can('quotations.create')): ?><button class="btn" name="to" value="quotation"><?= icon('file-text') ?> Quote</button><?php endif; ?></div>
</form>
<?php endif; ?>
<div class="grid" style="grid-template-columns:1fr 2fr;align-items:start">
  <div>
    <div class="card"><h3>Details</h3>
      <p><?= icon('phone') ?> <?= e($c['phone'] ?: '–') ?><br><?= icon('mail') ?> <?= e($c['email'] ?: '–') ?><br>Prefers: <?= e($c['preferred_contact']) ?><br>Source: <?= e($c['source']) ?><br>Since <?= e(nice_date($c['created_at'])) ?></p>
      <?php foreach (array_filter(array_map('trim', explode(',', (string) $c['tags']))) as $tg): ?><span class="tag"><?= e($tg) ?></span> <?php endforeach; ?>
      <?php if ($c['notes']): ?><p class="mt"><?= nl2br(e($c['notes'])) ?></p><?php endif; ?>
      <?php if ($c['sensitive_notes'] && can('customers.sensitive')): ?><div class="alert alert-warn mt"><?= icon('lock') ?> <?= nl2br(e($c['sensitive_notes'])) ?></div><?php endif; ?>
    </div>
    <div class="card"><h3>Stats</h3><p><?= count($bookings) ?> bookings · <?= money(array_sum(array_map(fn($p) => $p['type'] === 'refund' ? -$p['amount'] : $p['amount'], $payments))) ?> paid</p></div>
    <div class="card"><h3>Notes<?= is_industry('salon') ? ' & treatment history' : '' ?></h3>
      <?php if (can('customers.edit')): ?><form method="post" action="<?= url('/app/customers/' . $c['id'] . '/note') ?>"><?= csrf_field() ?><textarea name="note" required placeholder="Add a note…"></textarea>
        <label class="check"><input type="checkbox" name="is_treatment" value="1"> Treatment note (formula, products used…)</label><button class="btn btn-sm">Add note</button></form><?php endif; ?>
      <ul class="timeline mt"><?php foreach ($notes as $n): ?><li><?= $n['is_treatment'] ? icon('heart') . ' ' : '' ?><?= nl2br(e($n['note'])) ?><div class="small muted"><?= e($n['author']) ?> · <?= e(nice_dt($n['created_at'])) ?></div></li><?php endforeach; ?></ul>
    </div>
    <div class="card"><h3>Consent log</h3><ul class="list-plain small"><?php foreach ($consents as $cs): ?><li><?= $cs['granted'] ? icon('check-circle','text-success') : icon('x','text-danger') ?> <?= e($cs['purpose']) ?> · <?= e($cs['source']) ?> · <?= e(nice_dt($cs['created_at'])) ?></li><?php endforeach; ?><?php if (!$consents): ?><li class="muted">No consent records.</li><?php endif; ?></ul></div>
  </div>
  <div>
    <div class="card"><h3><?= e(term('bookings', 'Bookings')) ?></h3><div class="table-wrap"><table class="table">
      <tr><th>Ref</th><th>When</th><th>Services</th><th>Status</th><th class="right">Total</th><th class="right">Paid</th></tr>
      <?php foreach ($bookings as $b): ?><tr><td><a href="<?= url('/app/bookings/' . $b['id']) ?>"><?= e($b['reference']) ?></a></td><td class="small"><?= e(nice_dt($b['start_at'])) ?><br><?= e($b['staff_name']) ?></td>
        <td class="small"><?= e($b['items']) ?></td><td><?= status_badge($b['status'], $wf) ?></td><td class="right"><?= money($b['total']) ?></td><td class="right"><?= money($b['amount_paid']) ?></td></tr><?php endforeach; ?>
      <?php if (!$bookings): ?><tr><td colspan="6" class="empty">No bookings yet.</td></tr><?php endif; ?></table></div></div>
    <?php if ($enquiries): ?><div class="card"><h3>Enquiries</h3><table class="table"><?php foreach ($enquiries as $q): ?><tr><td><a href="<?= url('/app/enquiries/' . $q['id']) ?>"><?= e($q['subject'] ?: $q['event_type'] ?: 'Enquiry #' . $q['id']) ?></a></td><td><?= e($q['event_date']) ?></td><td><span class="badge"><?= e($q['status']) ?></span></td></tr><?php endforeach; ?></table></div><?php endif; ?>
    <div class="card"><h3>Payments</h3><table class="table"><tr><th>Receipt</th><th>Booking</th><th>Date</th><th>Method</th><th class="right">Amount</th></tr>
      <?php foreach ($payments as $p): ?><tr><td><?= e($p['receipt_no']) ?></td><td><?= e($p['booking_ref']) ?></td><td class="small"><?= e(nice_dt($p['received_at'])) ?></td><td><?= e($p['method']) ?> <?= $p['type'] !== 'payment' ? '<span class="tag">' . e($p['type']) . '</span>' : '' ?></td><td class="right"><?= money($p['amount']) ?></td></tr><?php endforeach; ?>
      <?php if (!$payments): ?><tr><td colspan="5" class="empty">No payments.</td></tr><?php endif; ?></table></div>
    <?php if ($reviews): ?><div class="card"><h3>Reviews</h3><?php foreach ($reviews as $r): ?><div class="review"><?= ReviewService::stars((float) $r['rating']) ?> <span class="badge"><?= e($r['status']) ?></span><p><?= e($r['review_text']) ?></p></div><?php endforeach; ?></div><?php endif; ?>
  </div>
</div>
