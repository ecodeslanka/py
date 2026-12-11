<div class="page-head no-print">
  <div><h1>Reports</h1><div class="sub">Screen, Excel and print totals come from the same filtered data.</div></div>
  <div class="actions">
    <a class="btn" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'xlsx']))) ?>"><?= icon('download') ?>Excel</a>
    <button class="btn" onclick="window.print()"><?= icon('printer') ?>Print / PDF</button>
  </div>
</div>
<div class="tabs no-print">
  <a class="<?= $tab === 'daily' ? 'active' : '' ?>" href="<?= url('reports/daily') ?>">Daily Transaction Summary</a>
  <a class="<?= $tab === 'invoices' ? 'active' : '' ?>" href="<?= url('reports/invoices') ?>">Invoice Search</a>
  <a class="<?= $tab === 'rentouts' ? 'active' : '' ?>" href="<?= url('reports/rentouts') ?>">Rentout Search</a>
</div>
<?php $branchSel = count(Tenant::branches()) > 1; ?>
