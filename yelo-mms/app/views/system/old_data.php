<?php
/** @var ?array $src, $preview, $result; ?string $error */
partial('page_head', ['title' => 'Import old data', 'crumbs' => ['Administration' => null, 'Import old data' => null]]); ?>
<?php if ($error): ?><div class="alert alert-error mb"><span><?= e($error) ?></span></div><?php endif; ?>

<?php if ($result): ?>
<div class="card mb"><div class="card-head"><h3><?= icon('check') ?> Import result</h3></div><div class="card-body">
  <ul class="import-log"><?php foreach ($result['log'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  <p class="muted small mb0">A database backup was made first: <b><?= e($result['backup']) ?></b> (System update → Backups). Check Items, Customers, Samples, Assigned samples and Stock balance now.</p>
</div></div>
<?php endif; ?>

<?php if (!$src): ?>
<div class="grid grid-2" style="align-items:start">
  <form class="card" method="post" action="<?= e(url('old-data/check')) ?>" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="source" value="db">
    <div class="card-head"><h3><?= icon('database') ?> 1. Connect to the old database</h3></div>
    <div class="card-body">
      <p class="mt0 muted small">Use the database details of the old system (its <code>connect.php</code>). They are used only for this import and are not saved.</p>
      <div class="form-grid">
        <div class="field col-3"><label>Host</label><input class="input" name="host" value="localhost"></div>
        <div class="field"><label>Port</label><input class="input num" name="port" value="3306"></div>
        <div class="field col-2"><label class="req">Database name</label><input class="input" name="db" required></div>
        <div class="field col-2"><label class="req">Database user</label><input class="input" name="user" required></div>
        <div class="field col-full"><label>Password</label><input class="input" type="password" name="pass" autocomplete="new-password"></div>
      </div>
    </div>
    <div class="sticky-actions"><button class="btn btn-primary"><?= icon('search') ?>Connect and check</button></div>
  </form>
  <form class="card" method="post" action="<?= e(url('old-data/check')) ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="source" value="file">
    <div class="card-head"><h3><?= icon('upload') ?> or upload an export (.sql)</h3></div>
    <div class="card-body">
      <p class="mt0 muted small">In hPanel open phpMyAdmin for the old database → <b>Export</b> → Quick → SQL, and upload that file here (up to <?= e(ini_get('upload_max_filesize')) ?>). Only the tables the import needs are read.</p>
      <div class="field"><label class="req">Export file</label><input class="input" type="file" name="sqlfile" accept=".sql,.gz" required style="padding-top:5px"></div>
    </div>
    <div class="sticky-actions"><button class="btn btn-primary"><?= icon('upload') ?>Upload and check</button></div>
  </form>
</div>
<div class="card mt"><div class="card-body small muted">
  <b>What is imported:</b> categories, plans, employees, routes, customers, suppliers, items (with their category), samples and their items,
  samples placed with customers with their SO / SR / SH / Reason status and history, sales orders, old order sheets (as completed history), and
  the stock balances of the warehouse and the routes as opening stock. Ids are kept, so all links stay the same. Users are not imported (create them with new passwords).
  Nothing is changed until you review the counts and confirm with your password; a database backup is made first.
</div></div>

<?php else: ?>
<form class="card" method="post" action="<?= e(url('old-data/run')) ?>" data-confirm="Import the ticked data from the old system?" data-tone="info" data-ok="Import now"><?= csrf_field() ?>
  <div class="card-head"><h3><?= icon('database') ?> 2. Choose what to import</h3>
    <span class="muted small">Source: <b><?= $src['type'] === 'file' ? e($src['name']) . ' (uploaded export)' : e($src['db'] . ' @ ' . $src['host']) ?></b></span></div>
  <?php if ($preview['notes']): ?><div class="pad"><?php foreach ($preview['notes'] as $n): ?><div class="alert alert-warning mb-sm"><span><?= e($n) ?></span></div><?php endforeach; ?></div><?php endif; ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th style="width:30px"><input type="checkbox" data-check-all=".part-pick" checked></th><th>Data</th><th class="num">In old system</th><th class="num">In new system now</th><th>What happens</th></tr></thead>
    <tbody>
    <?php foreach ($preview['parts'] as $k => $p):
      $can = $p['available'] && $p['old'] > 0; ?>
      <tr>
        <td><input type="checkbox" class="part-pick" name="parts[]" value="<?= e($k) ?>" <?= $can ? 'checked' : 'disabled' ?>></td>
        <td><b><?= e($p['label']) ?></b></td>
        <td class="num"><?= $p['available'] ? qty($p['old']) : '<span class="muted">not found</span>' ?></td>
        <td class="num <?= $p['new'] ? 'text-amber strong' : 'muted' ?>"><?= qty($p['new']) ?></td>
        <td class="small"><?php if (!$can): ?><span class="muted">Nothing to import</span><?php elseif ($p['new']): ?><span class="text-amber">Skipped unless "delete first" is ticked</span><?php else: ?><span class="text-green">Will be imported</span><?php endif; ?>
          <?php if ($k === 'stock' && $can): ?><div class="muted">Warehouse: <?= qty($preview['stock']['warehouse_qty']) ?> pcs of <?= (int)$preview['stock']['warehouse_items'] ?> item(s) · Routes: <?= qty($preview['stock']['route_qty']) ?> pcs (<?= (int)$preview['stock']['route_items'] ?> route/item lines)</div><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="card-body">
    <label class="check"><input type="checkbox" name="wipe" value="1" id="wipe"> <b>Delete the data in the new system first</b> (test data: items, categories, customers, routes, samples, orders, GRNs, stock …). Users, roles, settings and branches are kept.</label>
    <div class="form-grid mt" id="wipe-box" hidden>
      <div class="field col-2"><label class="req">Type DELETE to confirm</label><input class="input" name="confirm" autocomplete="off"></div>
    </div>
    <div class="form-grid mt">
      <div class="field col-2"><label class="req">Confirm with your password</label><input class="input" type="password" name="password" required autocomplete="current-password"></div>
    </div>
    <p class="muted small mb0">Order: masters → items → samples → samples with customers → orders → stock. Large data can take a few minutes; keep this page open.</p>
  </div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('download') ?>Import now</button>
    <button class="btn btn-ghost" type="submit" form="od-discard">Cancel</button></div>
</form>
<form id="od-discard" method="post" action="<?= e(url('old-data/discard')) ?>"><?= csrf_field() ?></form>
<script>document.getElementById('wipe').addEventListener('change', e => { document.getElementById('wipe-box').hidden = !e.target.checked; });</script>
<?php endif; ?>
