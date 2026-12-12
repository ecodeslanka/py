<div class="page-head"><h1>Packages, offers & vouchers</h1></div>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="card"><table class="table"><tr><th>Name</th><th>Type</th><th>Code</th><th>Value</th><th>Valid</th><th></th></tr>
    <?php foreach ($items as $o): ?><tr><td><?= e($o['name']) ?><?= $o['is_active'] ? '' : ' <span class="badge">inactive</span>' ?><br><span class="small muted"><?= e($o['description']) ?></span></td><td><?= e(str_replace('_', ' ', $o['type'])) ?></td><td><code><?= e($o['code']) ?></code></td>
      <td><?= $o['discount_type'] === 'percent' ? (float) $o['discount_value'] . '%' : money($o['discount_value']) ?><?= $o['price'] ? '<br><span class="small">Price ' . money($o['price']) . '</span>' : '' ?><?= $o['sessions'] ? '<br><span class="small">' . (int) $o['sessions'] . ' sessions</span>' : '' ?></td>
      <td class="small"><?= e($o['valid_from'] ?: '') ?> → <?= e($o['valid_until'] ?: '∞') ?></td>
      <td><?php if (can('offers.edit')): ?><form method="post" action="<?= url('/app/offers/' . $o['id'] . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Delete?"><?= icon('x') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6" class="empty">No offers yet.</td></tr><?php endif; ?></table></div>
  <?php if (can('offers.edit')): ?><form method="post" class="card"><?= csrf_field() ?><h3>New offer</h3>
    <label>Type<select name="type"><option value="promo_code">Promo code</option><option value="voucher">Gift voucher</option><option value="bundle">Bundle</option><option value="prepaid">Prepaid sessions</option></select></label>
    <label>Name<input name="name" required></label><label>Code (for promo codes / vouchers)<input name="code"></label><label>Description<input name="description"></label>
    <div class="form-grid"><label>Discount<select name="discount_type"><option value="percent">%</option><option value="fixed">Amount</option></select></label><label>Value<input type="number" step="0.01" name="discount_value" value="0"></label>
      <label>Price (bundles)<input type="number" step="0.01" name="price"></label><label>Sessions<input type="number" name="sessions"></label>
      <label>Valid from<input type="date" name="valid_from"></label><label>Valid until<input type="date" name="valid_until"></label></div>
    <label class="check"><input type="checkbox" name="is_active" value="1" checked> Active</label><button class="btn btn-primary">Save</button></form><?php endif; ?>
</div>
