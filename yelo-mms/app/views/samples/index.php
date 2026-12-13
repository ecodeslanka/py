<?php
$a = (Auth::can('sample_assign.view') ? '<a class="btn" href="' . e(url('assigned-samples')) . '">' . icon('eye') . 'View assigned</a>' : '')
    . (Auth::can('sample_status.edit') ? '<a class="btn" href="' . e(url('assigned-samples/update')) . '">' . icon('refresh') . 'Update sample</a>' : '')
    . (Auth::can('sample_assign.create') ? '<a class="btn" href="' . e(url('assigned-samples/create')) . '">' . icon('send') . 'Assign sample</a>' : '')
    . (Auth::can('samples.create') ? '<a class="btn btn-primary" href="' . e(url('samples/create')) . '">' . icon('plus') . 'New sample</a>' : '');
partial('page_head', ['title' => 'Samples', 'crumbs' => ['Samples' => null], 'actions' => $a]); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="samples">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Code or name"></div></div>
    <div class="field"><label>Plan</label><select class="input" name="plan_id" data-autosubmit><?= select_options(lookup('plans'), input('plan_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Code</th><th>Name</th><th>Plan</th><th class="num">Items</th><th class="num">Pieces</th><th class="num">Total</th><th class="num">With customers</th><th>Status</th><th></th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 9]); foreach ($page['rows'] as $s): ?>
    <tr><td><a href="<?= e(url('samples/show', ['id' => $s['id']])) ?>"><b><?= e($s['sample_code']) ?></b></a></td><td><?= e($s['sample_name']) ?></td><td><?= e($s['plan_code']) ?></td><td class="num"><?= (int)$s['item_count'] ?></td><td class="num"><?= qty($s['qty_total']) ?></td><td class="num"><?= money($s['total']) ?></td><td class="num"><?= (int)$s['active_count'] ?: '' ?></td><td><?= status_badge($s['is_active'] ? 'active' : 'inactive') ?></td>
      <td><div class="row-actions">
        <?php if (Auth::can('samples.edit')): ?><a class="icon-btn" title="Edit" href="<?= e(url('samples/edit', ['id' => $s['id']])) ?>"><?= icon('edit') ?></a><?php endif; ?>
        <?php if (Auth::can('samples.create')): ?><a class="icon-btn" title="Duplicate" href="<?= e(url('samples/create', ['copy' => $s['id']])) ?>"><?= icon('copy') ?></a><?php endif; ?>
        <?php if (Auth::can('sample_assign.create')): ?><a class="icon-btn" title="Assign to customer" href="<?= e(url('assigned-samples/create', ['sample_id' => $s['id']])) ?>"><?= icon('send') ?></a><?php endif; ?>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
