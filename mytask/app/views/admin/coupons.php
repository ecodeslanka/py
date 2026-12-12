<div class="page-head"><h1>Coupons</h1></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><table class="table"><tr><th>Code</th><th>Discount</th><th>Valid until</th><th>Uses</th><th></th></tr><?php foreach ($items as $c): ?><tr><td><code><?= e($c['code']) ?></code></td><td><?= $c['discount_type'] === 'percent' ? (float) $c['discount_value'] . '%' : money($c['discount_value']) ?></td><td><?= e($c['valid_until']) ?></td><td><?= (int) $c['used_count'] ?><?= $c['max_uses'] ? ' / ' . (int) $c['max_uses'] : '' ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="delete" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger"><?= icon('x') ?></button></form></td></tr><?php endforeach; ?></table></div>
  <form method="post" class="card"><?= csrf_field() ?><h3>New coupon</h3><label>Code<input name="code" required></label><div class="form-grid"><label>Type<select name="discount_type"><option value="percent">%</option><option value="fixed">Fixed</option></select></label><label>Value<input type="number" step="0.01" name="discount_value" required></label>
    <label>Valid until<input type="date" name="valid_until"></label><label>Max uses<input type="number" name="max_uses"></label></div><button class="btn btn-primary">Create</button></form>
</div>
