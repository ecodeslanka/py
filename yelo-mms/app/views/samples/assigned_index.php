<?php
$a = '';
if (Auth::can('reports.export')) $a .= '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>';
if (Auth::can('sample_assign.create')) $a .= '<a class="btn btn-primary" href="' . e(url('assigned-samples/create')) . '">' . icon('send') . 'Assign sample</a>';
partial('page_head', ['title' => 'Assigned samples', 'crumbs' => ['Samples' => url('samples'), 'Assigned' => null], 'actions' => $a]);
$removed = (bool)input('removed');
$canStatus = Auth::can('sample_status.edit') && !$removed;
$canRemove = Auth::can('sample_assign.delete') && !$removed;
?>
<div class="flex gap wrap mb">
  <a class="chip <?= !input('status') ? 'active' : '' ?>" href="?<?= e(http_build_query(query_except(['status', 'page']))) ?>">All</a>
  <?php foreach ($counts as $c): ?><a class="chip <?= input('status') === $c['status'] ? 'active' : '' ?>" href="?<?= e(http_build_query(query_except(['page'], ['status' => $c['status']]))) ?>"><?= e($c['status']) ?> <b><?= (int)$c['n'] ?></b></a><?php endforeach; ?>
</div>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="assigned-samples">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="CS code, customer code or name"></div></div>
    <div class="field"><label>Route</label><select class="input" name="route_id" data-search data-autosubmit><?= select_options(lookup('routes'), input('route_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Sample</label><select class="input" name="sample_id" data-search data-autosubmit><?= select_options(lookup('samples'), input('sample_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Rep</label><select class="input" name="rep_id" data-autosubmit><?= select_options(lookup('reps'), input('rep_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <?php if (input('status')): ?><input type="hidden" name="status" value="<?= e(input('status')) ?>"><?php endif; ?>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="removed" value="1" <?= $removed ? 'checked' : '' ?> data-autosubmit> Removed only</label></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <?php if ($canStatus || $canRemove): ?>
  <div class="pad flex gap wrap" id="bulk-bar" style="border-bottom:1px solid var(--line)">
    <span class="muted small"><b id="bulk-n">0</b> ticked</span>
    <?php if ($canStatus): ?>
    <form method="post" action="<?= e(url('assigned-samples/update-status')) ?>" class="flex gap" data-bulk data-confirm="Update status of the ticked samples?" data-tone="info" data-ok="Update status"><?= csrf_field() ?>
      <select class="input input-sm" name="status" required><option value="">New status…</option><?php foreach (sample_statuses() as $s): ?><option><?= e($s) ?></option><?php endforeach; ?></select>
      <select class="input input-sm" name="status2"><option value="">Reason code (optional)</option><?php foreach (sample_reasons() as $k => $v): ?><option value="<?= $k ?>"><?= $k ?> · <?= e($v) ?></option><?php endforeach; ?></select>
      <input class="input input-sm" name="remarks" placeholder="Remarks" maxlength="255">
      <button class="btn btn-sm btn-primary"><?= icon('check') ?>Update</button>
    </form>
    <?php endif; ?>
    <?php if ($canRemove): ?>
    <form method="post" action="<?= e(url('assigned-samples/bulk-remove')) ?>" class="flex gap" data-bulk data-confirm="Remove the ticked samples from customers?" data-reason="1" data-ok="Remove"><?= csrf_field() ?>
      <label class="check small"><input type="checkbox" name="return_stock" value="1" checked> Items came back (return to route stock)</label>
      <button class="btn btn-sm btn-danger"><?= icon('trash') ?>Remove</button>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><?php if ($canStatus || $canRemove): ?><th style="width:28px"><input type="checkbox" data-check-all=".cs-pick"></th><?php endif; ?><th>Code</th><th>Assigned</th><th class="num">Age</th><th>Route</th><th>Customer</th><th>Sample</th><th class="hide-md">Rep / driver</th><th>Status</th><th class="num">Total</th><th class="hide-md">Last update</th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 11]); ?>
    <?php foreach ($page['rows'] as $r): ?>
      <tr><?php if ($canStatus || $canRemove): ?><td><input type="checkbox" class="cs-pick" value="<?= (int)$r['id'] ?>"></td><?php endif; ?>
        <td class="nowrap"><a href="<?= e(url('assigned-samples/show', ['id' => $r['id']])) ?>"><b><?= e($r['customer_sample_code']) ?></b></a></td><td><?= e($r['assigned_date']) ?></td><td class="num <?= $r['age'] > 60 ? 'text-red' : '' ?>"><?= (int)$r['age'] ?>d</td><td><?= e($r['route_code']) ?></td>
        <td><?= e($r['customer_code']) ?> <span class="muted"><?= e($r['customer_name']) ?></span></td><td><?= e($r['sample_code']) ?></td><td class="hide-md small"><?= e(trim($r['rep_code'] . ' / ' . $r['driver_code'], ' /')) ?></td>
        <td><span class="badge badge-<?= $r['status'] === 'Assigned' ? 'blue' : (str_starts_with($r['status'], 'Return') ? 'amber' : 'gray') ?>"><?= e($r['status']) ?></span><?= $r['status2'] ? ' <span class="muted small" title="' . e(sample_reasons()[$r['status2']] ?? '') . '">R' . (int)$r['status2'] . '</span>' : '' ?><?= $r['is_removed'] ? ' ' . status_badge('cancelled') : '' ?></td>
        <td class="num"><?= money($r['total']) ?></td><td class="hide-md small muted"><?= e(fdate($r['last_update'], 'Y-m-d H:i')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
<script>
(() => {
  const picks = () => Yelo.$$('.cs-pick:checked');
  const n = document.getElementById('bulk-n');
  document.addEventListener('change', (e) => { if (e.target.matches('.cs-pick, [data-check-all]') && n) n.textContent = picks().length; });
  Yelo.$$('form[data-bulk]').forEach(f => f.addEventListener('submit', (e) => {
    if (f.dataset.confirmed === '1') return;
    if (!picks().length) { e.preventDefault(); e.stopImmediatePropagation(); Yelo.modal({ title: 'Tick at least one sample first.', okText: 'OK', danger: false }); return; }
    Yelo.$$('input[name="ids[]"]', f).forEach(x => x.remove());
    picks().forEach(c => { const h = document.createElement('input'); h.type = 'hidden'; h.name = 'ids[]'; h.value = c.value; f.appendChild(h); });
  }, true));
})();
</script>
