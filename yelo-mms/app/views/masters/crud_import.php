<?php
$report = $_SESSION['import_report'] ?? [];
unset($_SESSION['import_report']);
partial('page_head', ['title' => 'Import ' . strtolower($c['title']), 'crumbs' => [$c['title'] => url($c['route']), 'Import' => null]]);
?>
<div class="grid grid-2">
  <form class="card" method="post" enctype="multipart/form-data" action="<?= e(url($c['route'] . '/import')) ?>">
    <?= csrf_field() ?>
    <div class="card-head"><h2>Upload CSV file</h2></div>
    <div class="card-body">
      <p class="muted mt0">Save your Excel sheet as <b>CSV (UTF-8)</b>. The first row must hold the column names from the template. Rows with errors are skipped and listed on the right.</p>
      <div class="field"><label class="req">CSV file</label><input class="input" type="file" name="file" accept=".csv,text/csv" required style="padding-top:5px"></div>
    </div>
    <div class="sticky-actions">
      <button class="btn btn-primary"><?= icon('upload') ?>Import</button>
      <a class="btn" href="<?= e(url($c['route'] . '/template')) ?>"><?= icon('download') ?>Download template</a>
    </div>
  </form>
  <div class="card">
    <div class="card-head"><h2>Row-by-row report</h2></div>
    <div class="card-body">
      <?php if (!$report): ?><p class="muted mt0">No errors from the last import.</p><?php endif; ?>
      <?php foreach ($report as $line): ?><div class="text-red small"><?= e($line) ?></div><?php endforeach; ?>
    </div>
  </div>
</div>
