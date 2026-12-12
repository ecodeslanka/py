<div class="page-head"><h1>Quotations</h1><?php if (can('quotations.create')): ?><a class="btn btn-primary" href="<?= url('/app/quotations/new') ?>">+ New quotation</a><?php endif; ?></div>
<div class="tabs"><a class="<?= !input('status') ? 'active' : '' ?>" href="?">Current</a><?php foreach (['draft', 'sent', 'accepted', 'rejected', 'expired', 'superseded'] as $s): ?><a class="<?= input('status') === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?></div>
<div class="card"><div class="table-wrap"><table class="table">
  <tr><th>Number</th><th>Customer</th><th>Title</th><th>Event date</th><th>Status</th><th>Valid until</th><th class="right">Total</th><th class="right">Deposit</th></tr>
  <?php foreach ($page['items'] as $q): ?><tr><td><a href="<?= url('/app/quotations/' . $q['id']) ?>"><?= e($q['number']) ?></a><?= $q['revision'] > 1 ? ' <span class="tag">rev ' . (int) $q['revision'] . '</span>' : '' ?></td>
    <td><?= e($q['customer_name']) ?></td><td><?= e($q['title']) ?></td><td><?= e($q['event_date']) ?></td><td><span class="badge"><?= e($q['status']) ?></span></td><td><?= e($q['valid_until']) ?></td>
    <td class="right"><?= money($q['total'], $q['currency']) ?></td><td class="right"><?= money($q['deposit_required'], $q['currency']) ?></td></tr><?php endforeach; ?>
  <?php if (!$page['items']): ?><tr><td colspan="8" class="empty">No quotations.</td></tr><?php endif; ?>
</table></div><?php partial('pagination', ['page' => $page]); ?></div>
