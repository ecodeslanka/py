<?php
partial('page_head', ['title' => $cs['customer_sample_code'], 'crumbs' => ['Assigned samples' => url('assigned-samples'), $cs['customer_sample_code'] => null]]);
$canReverse = Auth::can('samples.reverse') && !$cs['is_removed'] && array_filter($history, fn($h) => !$h['is_reversed'] && $h['previous_status'] !== null);
?>
<div class="card mb"><div class="card-body"><div class="dl">
  <div><span>Customer</span><b><?= e($cs['customer_code']) ?> · <?= e($cs['customer_name']) ?></b></div>
  <div><span>Route</span><b><?= e($cs['route_code']) ?> · <?= e($cs['route_name']) ?></b></div>
  <div><span>Sample</span><b><a href="<?= e(url('samples/show', ['id' => $cs['sample_id']])) ?>"><?= e($cs['sample_code']) ?></a> · <?= e($cs['sample_name']) ?></b></div>
  <div><span>Assigned</span><b><?= e($cs['assigned_date']) ?></b></div>
  <div><span>Sales rep</span><b><?= e($cs['rep'] ?: '—') ?></b></div>
  <div><span>Driver</span><b><?= e($cs['driver'] ?: '—') ?></b></div>
  <div><span>Status</span><b><?= sample_status_badge($cs['status'], $cs['status2']) ?><?= $cs['seettu_code'] ? ' <span class="muted small">' . e($cs['seettu_code']) . '</span>' : '' ?></b></div>
  <div><span>Total</span><b><?= money($cs['total']) ?></b></div>
  <?php if ($cs['is_removed']): ?><div style="grid-column:span 4"><span>Removed</span><b class="text-red"><?= e(fdate($cs['removed_at'], 'Y-m-d H:i')) ?> by <?= e($cs['removed_user']) ?> · <?= e($cs['removed_reason']) ?></b></div><?php endif; ?>
</div></div></div>
<div class="grid grid-2">
  <div>
    <?php if (!$cs['is_removed'] && (Auth::can('sample_status.edit') || Auth::can('sample_assign.delete'))): ?>
    <div class="card mb"><div class="card-head"><h3>Update</h3></div><div class="card-body">
      <?php if (Auth::can('sample_status.edit')): ?>
      <form method="post" action="<?= e(url('assigned-samples/update-status')) ?>" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$cs['id'] ?>">
        <?php if (AssignedSamplesController::isLocked($cs)): ?><div class="field col-full"><div class="alert alert-info"><span>This sample is on <?= e($cs['status']) ?>. Reverse the last status to change it.</span></div></div><?php else: ?>
        <div class="field col-2"><label class="req">New status</label><select class="input" name="choice" required data-search><option value="">— Select —</option><?= sample_status_choices((int)$cs['sor'] === 2) ?></select></div>
        <div class="field"><label>SH members</label><input class="input" name="members" maxlength="60" placeholder="5(no) Members"></div>
        <div class="field"><label class="req">Update date</label><input class="input" type="date" name="update_date" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></div>
        <div class="field col-2"><label>Remarks</label><input class="input" name="remarks" maxlength="255"></div><?php endif; ?>
        <?php if (!AssignedSamplesController::isLocked($cs)): ?><div class="field"><label>&nbsp;</label><button class="btn btn-primary"><?= icon('check') ?>Save status</button></div><?php endif; ?>
      </form>
      <?php endif; ?>
      <div class="flex gap mt">
        <?php if ($canReverse): ?><form method="post" action="<?= e(url('assigned-samples/reverse-status')) ?>" data-confirm="Reverse the last status change?" data-reason="1" data-ok="Reverse"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$cs['id'] ?>"><button class="btn btn-sm"><?= icon('undo') ?>Reverse last status</button></form><?php endif; ?>
        <?php if (Auth::can('sample_assign.delete')): ?><form method="post" action="<?= e(url('assigned-samples/bulk-remove')) ?>" data-confirm="Remove this sample from the customer?" data-reason="1" data-ok="Remove" class="flex gap"><?= csrf_field() ?><input type="hidden" name="ids[]" value="<?= (int)$cs['id'] ?>"><label class="check small"><input type="checkbox" name="return_stock" value="1" checked> Items came back</label><button class="btn btn-sm btn-danger"><?= icon('trash') ?>Remove</button></form><?php endif; ?>
      </div>
    </div></div>
    <?php endif; ?>
    <div class="card"><div class="card-head"><h3>Items placed</h3></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th>Batch</th><th class="num">Qty</th><th class="num">Price</th></tr></thead><tbody>
    <?php foreach ($items as $i): ?><tr><td><?= e($i['item_code']) ?> <span class="muted"><?= e($i['item_name']) ?></span><?= ref_si($i['ref_name'] ?? '') ?></td><td><?= e($i['batch_no']) ?></td><td class="num"><?= qty($i['qty']) ?></td><td class="num"><?= money($i['price']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
  </div>
  <div class="card"><div class="card-head"><h3>Status history</h3></div><div class="table-wrap"><table class="tbl"><thead><tr><th>When</th><th>Status</th><th>From</th><th>Remarks</th><th>By</th></tr></thead><tbody>
  <?php foreach ($history as $h): ?><tr style="<?= $h['is_reversed'] && $h['status'] !== 'Removed' && !str_starts_with((string)$h['remarks'], 'Reversed') ? 'text-decoration:line-through;color:var(--muted)' : '' ?>"><td class="nowrap"><?= e(fdate($h['updated_at'], 'Y-m-d H:i')) ?></td><td><b><?= e(sample_status_label($h['status'], $h['status2'])) ?></b><?= $h['status_date'] && $h['status_date'] !== substr((string)$h['updated_at'], 0, 10) ? ' <span class="muted small">for ' . e($h['status_date']) . '</span>' : '' ?></td><td class="muted"><?= e($h['previous_status'] ? sample_status_label($h['previous_status'], $h['previous_status2']) : '') ?></td><td class="small"><?= e($h['remarks']) ?></td><td><?= e($h['user']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
</div>
