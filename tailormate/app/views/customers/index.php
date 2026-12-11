<div class="page-head">
  <div><h1>Customers</h1><div class="sub">Search by name, mobile or NIC.</div></div>
  <div class="actions"><?php if (can('customers.add')): ?><a class="btn btn-primary" href="<?= url('customers/create') ?>"><?= icon('plus') ?>Add customer</a><?php endif; ?></div>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="customers">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($q) ?>" placeholder="Name, mobile or NIC"></div>
    <button class="btn"><?= icon('search') ?>Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-link" href="<?= url('customers') ?>">Clear</a><?php endif; ?>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Name</th><th>Mobile</th><th>NIC</th><th>Birthday</th><th class="num">Invoices</th><th class="num">Balance</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Name"><a class="strong" href="<?= url('customers/view', ['id' => $r['id']]) ?>"><?= e($r['name']) ?></a></td>
          <td data-label="Mobile"><?= e($r['mobile'] ?: '-') ?></td>
          <td data-label="NIC" class="mono"><?= e(mask_nic($r['nic']) ?: '-') ?></td>
          <td data-label="Birthday"><?= dmy($r['birthday']) ?></td>
          <td data-label="Invoices" class="num"><?= (int)$r['invoices'] ?></td>
          <td data-label="Balance" class="num"><?= (float)$r['balance'] > 0 ? '<b style="color:var(--orange-2)">' . money($r['balance']) . '</b>' : money(0) ?></td>
          <td class="act">
            <a class="btn btn-sm btn-icon" href="<?= url('customers/view', ['id' => $r['id']]) ?>" title="View"><?= icon('eye') ?></a>
            <?php if (can('customers.edit')): ?><a class="btn btn-sm btn-icon" href="<?= url('customers/edit', ['id' => $r['id']]) ?>" title="Edit"><?= icon('edit') ?></a><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="empty">No customers found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($p) ?>
</div>
