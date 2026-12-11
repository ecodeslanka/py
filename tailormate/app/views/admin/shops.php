<div class="page-head">
  <div><h1>Shops</h1><div class="sub">Manage tenants, subscriptions and support access.</div></div>
  <div class="actions"><a class="btn btn-primary" href="<?= url('admin/shop_new') ?>"><?= icon('plus') ?>New shop</a></div>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="admin/shops">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($q) ?>" placeholder="Shop, phone or email"></div>
    <div class="field"><label>Subscription</label><select name="state"><option value="">Any</option><?php foreach (['active' => 'Active', 'trial' => 'Trial', 'expired' => 'Expired', 'disabled' => 'Disabled'] as $k => $v): ?><option value="<?= $k ?>"<?= selected($k, $state) ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <button class="btn"><?= icon('search') ?>Search</button>
  </form>
  <div class="table-wrap"><table class="table stack">
    <thead><tr><th>Shop</th><th>Owner</th><th class="num">Branches</th><th class="num">Staff</th><th class="num">Invoices</th><th>Last invoice</th><th>Valid until</th><th>Subscription</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td data-label="Shop"><a class="strong" href="<?= url('admin/shop', ['id' => $s['id']]) ?>"><?= e($s['name']) ?></a><span class="sub"><?= e($s['phone'] ?? '') ?></span></td>
        <td data-label="Owner"><?= e($s['owner_name'] ?? '-') ?><span class="sub"><?= e($s['owner_email'] ?? '') ?></span></td>
        <td data-label="Branches" class="num"><?= (int)$s['branches'] ?></td>
        <td data-label="Staff" class="num"><?= (int)$s['staff'] ?></td>
        <td data-label="Invoices" class="num"><?= number_format((int)$s['invoices']) ?></td>
        <td data-label="Last invoice" class="nowrap"><?= dmy($s['last_invoice']) ?></td>
        <td data-label="Valid until" class="nowrap"><?= $s['unlimited'] ? 'Unlimited' : dmy($s['active_until'] ?: $s['trial_ends_at']) ?></td>
        <td data-label="Subscription"><?= View::partial('admin/_state', ['st' => Tenant::subscriptionState($s)]) ?></td>
        <td class="act">
          <a class="btn btn-sm btn-icon" href="<?= url('admin/shop', ['id' => $s['id']]) ?>" title="Manage"><?= icon('edit') ?></a>
          <form method="post" action="<?= url('context/shop') ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="shop_id" value="<?= $s['id'] ?>"><button class="btn btn-sm" title="Enter shop for support"><?= icon('login') ?>Enter</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="empty">No shops found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= pager($p) ?>
</div>
