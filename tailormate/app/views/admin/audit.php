<div class="page-head"><div><h1>Audit Log</h1><div class="sub">Sign-ins, permission changes, invoices, payments, stock, settlements and settings.</div></div></div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="admin/audit">
    <div class="field"><label>Shop</label><select name="shop_id"><option value="">All</option><?php foreach ($shops as $s): ?><option value="<?= $s['id'] ?>"<?= selected($s['id'], $_GET['shop_id'] ?? '') ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Action, entity or user"></div>
    <button class="btn"><?= icon('filter') ?>Filter</button>
  </form>
  <div class="table-wrap"><table class="table stack">
    <thead><tr><th>Time</th><th>Shop</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td data-label="Time" class="nowrap small"><?= dmy($r['created_at'], true) ?></td><td data-label="Shop"><?= e($r['shop_name'] ?? '-') ?></td><td data-label="User"><?= e($r['user_name'] ?? '-') ?></td>
        <td data-label="Action"><span class="badge badge-primary"><?= e($r['action']) ?></span></td><td data-label="Entity" class="small"><?= e($r['entity'] ?? '') ?> <?= $r['entity_id'] ? '#' . (int)$r['entity_id'] : '' ?></td>
        <td data-label="Details" class="small mono" style="max-width:340px;word-break:break-word"><?= e($r['details'] ?? '') ?></td><td data-label="IP" class="small"><?= e($r['ip']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">No entries.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= pager($p) ?>
</div>
