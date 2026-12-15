<?php
partial('page_head', ['title' => 'Pricing', 'crumbs' => ['Master data' => null, 'Pricing' => null]]);
$ed = Auth::can('pricing.edit');
?>
<div class="card">
  <div class="tabs">
    <a class="<?= $tab === 'range' ? 'active' : '' ?>" href="<?= e(url('pricing')) ?>">Update by cost range</a>
    <a class="<?= $tab === 'bulk' ? 'active' : '' ?>" href="<?= e(url('pricing', ['tab' => 'bulk'])) ?>">Bulk / single item prices</a>
  </div>
  <?php if ($tab === 'range'): ?>
  <form method="get" class="filters"><input type="hidden" name="r" value="pricing">
    <div class="field"><label class="req">Cost from</label><input class="input num" type="number" step="0.01" min="0" name="range_start" value="<?= e(input('range_start')) ?>" required></div>
    <div class="field"><label class="req">Cost to</label><input class="input num" type="number" step="0.01" min="0" name="range_end" value="<?= e(input('range_end')) ?>" required></div>
    <div class="field"><label>Assortment markup %</label><input class="input num" type="number" step="0.01" min="0" name="assortment_pct" value="<?= e(input('assortment_pct')) ?>"></div>
    <div class="field"><label>Ready cash markup %</label><input class="input num" type="number" step="0.01" min="0" name="ready_cash_pct" value="<?= e(input('ready_cash_pct')) ?>"></div>
    <div class="field"><label>&nbsp;</label><button class="btn"><?= icon('eye') ?>Preview</button></div>
  </form>
  <?php if ($preview !== null): $ap = (float)input('assortment_pct'); $rp = (float)input('ready_cash_pct'); ?>
    <div class="pad"><b><?= count($preview) ?></b> item(s) found with cost between <?= money(input('range_start')) ?> and <?= money(input('range_end')) ?>.</div>
    <div class="table-wrap scroll-y"><table class="tbl"><thead><tr><th>Code</th><th>Item</th><th class="num">Cost</th><th class="num">Assortment now</th><th class="num">Assortment new</th><th class="num">Ready cash now</th><th class="num">Ready cash new</th></tr></thead><tbody>
      <?php if (!$preview) partial('empty', ['cols' => 7]); ?>
      <?php foreach ($preview as $i): ?><tr><td><?= e($i['item_code']) ?></td><td><?= e($i['item_name']) ?><?= ref_si($i['ref_name']) ?></td><td class="num"><?= money($i['cost_price']) ?></td><td class="num"><?= money($i['assortment_price']) ?></td><td class="num strong"><?= money($i['cost_price'] * (1 + $ap / 100)) ?></td><td class="num"><?= money($i['ready_cash_price']) ?></td><td class="num strong"><?= money($i['cost_price'] * (1 + $rp / 100)) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if ($ed && $preview): ?>
    <form method="post" action="<?= e(url('pricing/apply-range')) ?>" class="sticky-actions" data-confirm="Update prices of <?= count($preview) ?> item(s)?" data-confirm-text="Every change is written to the price log." data-tone="info"><?= csrf_field() ?>
      <?php foreach (['range_start', 'range_end', 'assortment_pct', 'ready_cash_pct'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e(input($k)) ?>"><?php endforeach; ?>
      <button class="btn btn-primary"><?= icon('check') ?>Apply to <?= count($preview) ?> item(s)</button>
    </form>
    <?php endif; ?>
  <?php endif; ?>
  <?php else: ?>
  <form method="get" class="filters"><input type="hidden" name="r" value="pricing"><input type="hidden" name="tab" value="bulk">
    <div class="field"><label>Category</label><select class="input" name="category_id"><?= select_options(lookup('categories'), input('category_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Item code from</label><input class="input" name="code_from" value="<?= e(input('code_from')) ?>"></div>
    <div class="field"><label>to</label><input class="input" name="code_to" value="<?= e(input('code_to')) ?>"></div>
    <div class="field grow"><label>Search</label><input class="input" name="q" value="<?= e(input('q')) ?>" placeholder="Code or name"></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Load items</button></div>
  </form>
  <?php if ($bulk !== null): ?>
  <form method="post" action="<?= e(url('pricing/apply-bulk')) ?>"><?= csrf_field() ?>
    <div class="table-wrap scroll-y"><table class="tbl"><thead><tr><th>Code</th><th>Item</th><?php if (Auth::can('items.price')): ?><th class="num">Cost</th><?php endif; ?><th class="num">Assortment</th><th class="num">Ready cash</th></tr></thead><tbody>
      <?php if (!$bulk) partial('empty', ['cols' => 5]); ?>
      <?php foreach ($bulk as $i): ?><tr><td><?= e($i['item_code']) ?></td><td><?= e($i['item_name']) ?><?= ref_si($i['ref_name']) ?></td>
        <?php if (Auth::can('items.price')): ?><td class="num" style="width:140px"><input class="input input-sm num" type="number" step="0.01" min="0" name="p[<?= (int)$i['id'] ?>][cost_price]" value="<?= e($i['cost_price']) ?>" <?= $ed ? '' : 'readonly' ?>></td><?php endif; ?>
        <td class="num" style="width:140px"><input class="input input-sm num" type="number" step="0.01" min="0" name="p[<?= (int)$i['id'] ?>][assortment_price]" value="<?= e($i['assortment_price']) ?>" <?= $ed ? '' : 'readonly' ?>></td>
        <td class="num" style="width:140px"><input class="input input-sm num" type="number" step="0.01" min="0" name="p[<?= (int)$i['id'] ?>][ready_cash_price]" value="<?= e($i['ready_cash_price']) ?>" <?= $ed ? '' : 'readonly' ?>></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if ($ed && $bulk): ?><div class="sticky-actions"><input class="input" name="reason" placeholder="Reason (optional, saved in the price log)" style="max-width:360px"><button class="btn btn-primary"><?= icon('check') ?>Save changed prices</button></div><?php endif; ?>
  </form>
  <?php endif; ?>
  <?php endif; ?>
</div>
<div class="card"><div class="card-head"><h3>Cost-range update history</h3></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Date</th><th class="num">Cost from</th><th class="num">Cost to</th><th class="num">Assortment %</th><th class="num">Ready cash %</th><th class="num">Items</th><th>By</th></tr></thead><tbody>
  <?php if (!$history) partial('empty', ['cols' => 7, 'text' => 'No cost-range updates yet.']); ?>
  <?php foreach ($history as $h): ?><tr><td><?= e(fdate($h['updated_at'], 'Y-m-d H:i')) ?></td><td class="num"><?= money($h['range_start']) ?></td><td class="num"><?= money($h['range_end']) ?></td><td class="num"><?= e($h['assortment_pct']) ?></td><td class="num"><?= e($h['ready_cash_pct']) ?></td><td class="num"><?= (int)$h['items_count'] ?></td><td><?= e($h['user']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
