<div class="page-head">
  <div><h1>Platform Dashboard</h1><div class="sub">TailorMate SaaS &middot; version <?= e(APP_VERSION) ?></div></div>
  <div class="actions"><a class="btn btn-primary" href="<?= url('admin/shop_new') ?>"><?= icon('plus') ?>New shop</a><a class="btn" href="<?= url('updates') ?>"><?= icon('upload') ?>System updates</a></div>
</div>
<?= View::partial('admin/_version') ?>
<div class="grid g4" style="margin-bottom:14px">
  <a class="stat" href="<?= url('admin/shops') ?>" style="color:inherit"><div class="si"><?= icon('store') ?></div><div><div class="lbl">Shops</div><div class="val"><?= $total ?></div></div></a>
  <a class="stat" href="<?= url('admin/shops', ['state' => 'active']) ?>" style="color:inherit"><div class="si g"><?= icon('check') ?></div><div><div class="lbl">Active (paid)</div><div class="val"><?= $states['active'] ?></div></div></a>
  <a class="stat" href="<?= url('admin/shops', ['state' => 'trial']) ?>" style="color:inherit"><div class="si o"><?= icon('clock') ?></div><div><div class="lbl">On trial</div><div class="val"><?= $states['trial'] ?></div></div></a>
  <a class="stat" href="<?= url('admin/shops', ['state' => 'expired']) ?>" style="color:inherit"><div class="si r"><?= icon('alert') ?></div><div><div class="lbl">Expired / disabled</div><div class="val"><?= $states['expired'] + $states['disabled'] ?></div></div></a>
  <div class="stat"><div class="si"><?= icon('users') ?></div><div><div class="lbl">User logins</div><div class="val"><?= $users ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('file') ?></div><div><div class="lbl">Invoices (all time)</div><div class="val"><?= number_format($invoices) ?></div></div></div>
  <div class="stat"><div class="si g"><?= icon('activity') ?></div><div><div class="lbl">Invoices (30 days)</div><div class="val"><?= number_format($invoices30) ?></div></div></div>
  <a class="stat" href="<?= url('updates') ?>" style="color:inherit"><div class="si o"><?= icon('package') ?></div><div><div class="lbl">Installed version</div><div class="val">v<?= e(APP_VERSION) ?></div></div></a>
</div>
<div class="split">
  <div class="card"><div class="card-head"><h2>Newest shops</h2><a class="btn btn-sm" href="<?= url('admin/shops') ?>">All shops</a></div>
    <div class="table-wrap"><table class="table stack"><thead><tr><th>Shop</th><th>Owner</th><th>Created</th><th>Subscription</th><th></th></tr></thead><tbody>
    <?php foreach ($recent as $s): $st = Tenant::subscriptionState($s); ?>
      <tr><td data-label="Shop"><a class="strong" href="<?= url('admin/shop', ['id' => $s['id']]) ?>"><?= e($s['name']) ?></a></td><td data-label="Owner"><?= e($s['owner_name'] ?? '-') ?></td>
        <td data-label="Created"><?= dmy($s['created_at']) ?></td><td data-label="Subscription"><?= View::partial('admin/_state', ['st' => $st]) ?></td>
        <td class="act"><form method="post" action="<?= url('context/shop') ?>"><?= csrf_field() ?><input type="hidden" name="shop_id" value="<?= $s['id'] ?>"><button class="btn btn-sm"><?= icon('login') ?>Enter</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="empty">No shops yet.</td></tr><?php endif; ?>
    </tbody></table></div></div>
  <div>
    <div class="card"><div class="card-head"><h2>Expiring in 14 days</h2></div><div class="card-body tight"><table class="table"><tbody>
      <?php foreach ($expiring as $s): ?><tr><td><a class="strong" href="<?= url('admin/shop', ['id' => $s['id']]) ?>"><?= e($s['name']) ?></a></td><td class="num"><?= dmy($s['active_until'] ?: $s['trial_ends_at']) ?></td></tr><?php endforeach; ?>
      <?php if (!$expiring): ?><tr><td class="empty">Nothing expiring soon.</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <div class="card"><div class="card-head"><h2>Recent updates</h2></div><div class="card-body tight"><table class="table"><tbody>
      <?php foreach ($updates as $u): ?><tr><td><b><?= e($u['version_from']) ?> &rarr; <?= e($u['version_to']) ?></b><span class="sub"><?= dmy($u['created_at'], true) ?></span></td><td class="num"><?= status_badge($u['status']) ?></td></tr><?php endforeach; ?>
      <?php if (!$updates): ?><tr><td class="empty">No updates installed yet.</td></tr><?php endif; ?>
    </tbody></table></div></div>
  </div>
</div>
