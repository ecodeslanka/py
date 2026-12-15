<?php
/** @var ?array $src, $preview, $result, $job, $progress; array $runs, $serverFiles, $fmRefs; ?string $error */
partial('page_head', ['title' => 'Import old data', 'crumbs' => ['Administration' => null, 'Import old data' => null]]);
$runBadge = ['running' => 'blue', 'done' => 'green', 'stopped' => 'amber', 'undone' => 'gray', 'restored' => 'gray', 'replaced' => 'gray'];
$runLabel = ['replaced' => 'Replaced by a later import'];
?>
<?php if ($error): ?><div class="alert alert-error mb"><span><?= e($error) ?></span></div><?php endif; ?>

<?php if ($job): ?>
<?php $titles = ['stage' => 'Reading the export file', 'import' => 'Importing the old data', 'restore' => 'Putting back the backup']; ?>
<div class="card" id="od-runner" data-step="<?= e(url('old-data/step')) ?>">
  <div class="card-head"><h3><?= icon('database') ?> <?= e($titles[$job['kind']]) ?></h3><span class="muted small">Keep this page open until it says Finished.</span></div>
  <div class="card-body">
    <div class="progress"><div class="progress-bar" id="od-bar" style="width:<?= (int)$progress[0] ?>%"></div></div>
    <div class="mt-xs small"><b id="od-pct"><?= (int)$progress[0] ?>%</b> · <span id="od-text"><?= e($progress[1]) ?></span></div>
    <div class="alert alert-error mt" id="od-error" hidden><span></span></div>
    <ul class="import-log mt" id="od-log"><?php foreach ($job['log'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  </div>
  <div class="sticky-actions">
    <button class="btn btn-primary" type="button" id="od-retry" hidden><?= icon('refresh') ?>Try again</button>
    <?php if ($job['kind'] !== 'restore'): ?>
      <form method="post" action="<?= e(url('old-data/cancel')) ?>" class="inline" id="od-stop" data-confirm="Stop now?" data-confirm-text="<?= $job['kind'] === 'import' ? 'What was imported so far stays; you can undo it from the list of imports.' : 'The file reading stops.' ?>"><?= csrf_field() ?><button class="btn btn-ghost"><?= icon('x') ?>Stop</button></form>
    <?php endif; ?>
  </div>
</div>
<script>
(function () {
  const box = document.getElementById('od-runner'), bar = document.getElementById('od-bar'), pct = document.getElementById('od-pct'), txt = document.getElementById('od-text');
  const log = document.getElementById('od-log'), err = document.getElementById('od-error'), retry = document.getElementById('od-retry'), stop = document.getElementById('od-stop');
  let busy = true, stopping = false;
  if (stop) stop.addEventListener('submit', () => { stopping = true; busy = false; });
  window.addEventListener('beforeunload', (e) => { if (busy) { e.preventDefault(); e.returnValue = ''; } });
  const add = (lines) => (lines || []).forEach((l) => { const li = document.createElement('li'); li.textContent = l; log.appendChild(li); });
  async function run() {
    err.hidden = true; retry.hidden = true; busy = true;
    while (!stopping) {
      let j;
      try { j = await Yelo.api(box.dataset.step, { method: 'POST' }); } catch (e) { j = { ok: false, message: 'No answer from the server (' + e.message + ').' }; }
      if (stopping) return;
      add(j.log);
      if (!j.ok) { busy = false; err.querySelector('span').textContent = (j.message || 'The step stopped.') + ' Nothing is lost: press "Try again" to go on from here.'; err.hidden = false; retry.hidden = false; return; }
      if (j.pct !== undefined) { bar.style.width = j.pct + '%'; pct.textContent = j.pct + '%'; }
      if (j.text) txt.textContent = j.text;
      if (j.done) { busy = false; location.href = location.pathname + '?r=old-data'; return; }
    }
  }
  retry.addEventListener('click', run);
  run();
})();
</script>

<?php else: ?>

<?php if ($result): ?>
<div class="card mb"><div class="card-head"><h3><?= icon('check') ?> <?= e($result['title'] ?? 'Import result') ?></h3></div><div class="card-body">
  <ul class="import-log"><?php foreach ($result['log'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  <?php if (!empty($result['backup'])): ?><p class="muted small mb0">A database backup was made first: <b><?= e($result['backup']) ?></b>. Check Items, Customers, Samples, Assigned samples and Stock balance now. If something is wrong, use <b>Undo</b> in the list of imports below.</p><?php endif; ?>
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
  <div>
    <form class="card" method="post" action="<?= e(url('old-data/check')) ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="source" value="file">
      <div class="card-head"><h3><?= icon('upload') ?> or upload an export (.sql)</h3></div>
      <div class="card-body">
        <p class="mt0 muted small">In hPanel open phpMyAdmin for the old database → <b>Export</b> → Quick → SQL, and upload that file here (up to <?= e(ini_get('upload_max_filesize')) ?>; a <code>.sql.gz</code> file is smaller). Only the tables the import needs are read.</p>
        <div class="field"><label class="req">Export file</label><input class="input" type="file" name="sqlfile" accept=".sql,.gz" required style="padding-top:5px"></div>
      </div>
      <div class="sticky-actions"><button class="btn btn-primary"><?= icon('upload') ?>Upload and check</button></div>
    </form>
    <form class="card mt" method="post" action="<?= e(url('old-data/check')) ?>"><?= csrf_field() ?><input type="hidden" name="source" value="server">
      <div class="card-head"><h3><?= icon('package') ?> or use a file already on the server</h3></div>
      <div class="card-body">
        <p class="mt0 muted small">For a file bigger than the upload limit: put it with the hPanel <b>File Manager</b> in the folder <code>storage/import</code> of this system, then reload this page.</p>
        <?php if ($serverFiles): ?>
          <div class="field"><label class="req">File</label><select class="input" name="file" required><?php foreach ($serverFiles as $f): ?><option value="<?= e($f['name']) ?>"><?= e($f['name']) ?> (<?= e(number_format($f['size'] / 1048576, 1)) ?> MB)</option><?php endforeach; ?></select></div>
        <?php else: ?><p class="muted small mb0">No .sql or .sql.gz file in storage/import yet.</p><?php endif; ?>
      </div>
      <?php if ($serverFiles): ?><div class="sticky-actions"><button class="btn btn-primary"><?= icon('database') ?>Read this file</button></div><?php endif; ?>
    </form>
  </div>
</div>
<div class="card mt"><div class="card-body small muted">
  <b>What is imported:</b> categories, plans, employees, routes, customers, suppliers, items (with their category; Sinhala reference names typed with the FM font become Unicode Sinhala), samples and their items,
  samples placed with customers with their SO / SR / SH / Reason status and history, sales orders, old order sheets (as completed history), and
  the stock balances of the warehouse and the routes as opening stock. Ids are kept, so all links stay the same. Users are not imported (create them with new passwords).
  The work runs in short steps, so big data does not time out. A database backup is made first, and every import can be undone.
</div></div>

<?php else: ?>
<form class="card" method="post" action="<?= e(url('old-data/start')) ?>" data-confirm="Import the ticked data from the old system?" data-tone="info" data-ok="Import now"><?= csrf_field() ?>
  <div class="card-head"><h3><?= icon('database') ?> 2. Choose what to import</h3>
    <span class="muted small">Source: <b><?= $src['type'] === 'file' ? e($src['name']) . ' (export file)' : e($src['db'] . ' @ ' . $src['host']) ?></b></span></div>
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
    <p class="muted small mb0">Order: backup → masters → items → samples → samples with customers → orders → stock. It runs in short steps; keep the page open until it says Finished.</p>
  </div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('download') ?>Import now</button>
    <button class="btn btn-ghost" type="submit" form="od-discard">Cancel</button></div>
</form>
<form id="od-discard" method="post" action="<?= e(url('old-data/discard')) ?>"><?= csrf_field() ?></form>
<script>document.getElementById('wipe').addEventListener('change', e => { document.getElementById('wipe-box').hidden = !e.target.checked; });</script>
<?php endif; ?>

<?php if ($fmRefs): ?>
<form class="card mt" method="post" action="<?= e(url('old-data/fix-ref-names')) ?>" data-confirm="Change the ticked reference names to Sinhala?" data-tone="info" data-ok="Change"><?= csrf_field() ?>
  <div class="card-head"><h3><?= icon('edit') ?> Reference names still in FM letters (<?= count($fmRefs) ?>)</h3></div>
  <div class="pad small muted">The old system showed these with the FM-Gangani font. Tick the ones that are Sinhala to change them to Unicode Sinhala (untick names that really are English).</div>
  <div class="table-wrap" style="max-height:360px;overflow:auto"><table class="tbl">
    <thead><tr><th style="width:30px"><input type="checkbox" data-check-all=".fm-pick" checked></th><th>Item code</th><th>Now</th><th>Becomes</th></tr></thead>
    <tbody><?php foreach ($fmRefs as $r): ?><tr><td><input type="checkbox" class="fm-pick" name="ids[]" value="<?= (int)$r['id'] ?>" checked></td><td><?= e($r['code']) ?></td><td class="muted"><?= e($r['old']) ?></td><td class="strong si"><?= e($r['new']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Change to Sinhala</button></div>
</form>
<?php endif; ?>

<?php if ($runs): ?>
<div class="card mt">
  <div class="card-head"><h3><?= icon('log') ?> Imports</h3></div>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>#</th><th>Started</th><th>By</th><th>Source</th><th>Parts</th><th class="num">Rows added</th><th>Status</th><th class="right">Reverse</th></tr></thead>
    <tbody>
    <?php foreach ($runs as $r): $live = in_array($r['status'], ['done', 'stopped', 'running'], true); ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td class="nowrap"><?= e(fdate($r['started_at'], 'Y-m-d H:i')) ?></td>
        <td><?= e($r['user'] ?? '') ?></td>
        <td class="small"><?= e($r['source']) ?><?= $r['wiped'] ? '<div class="text-amber">deleted existing data first</div>' : '' ?></td>
        <td class="small"><?= e(str_replace(',', ', ', (string)$r['parts'])) ?></td>
        <td class="num"><?= qty($r['rows_added']) ?></td>
        <td><span class="badge badge-<?= $runBadge[$r['status']] ?? 'gray' ?>"><?= e($runLabel[$r['status']] ?? ucfirst($r['status'])) ?></span><?php if ($r['reversed_at']): ?><div class="small muted"><?= e(fdate($r['reversed_at'], 'Y-m-d H:i')) ?></div><?php endif; ?></td>
        <td class="right">
          <?php if ($live): ?>
            <details class="od-rev"><summary class="btn btn-sm"><?= icon('undo') ?>Undo</summary>
              <form method="post" action="<?= e(url('old-data/undo')) ?>" class="od-rev-form" data-confirm="Undo import #<?= (int)$r['id'] ?>?" data-confirm-text="The data this import added is deleted (with status updates made on it later). Data that was there before stays."><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <p class="small muted mt0">Deletes only what this import added<?= $r['wiped'] ? '. The data deleted before the import does not come back: use Restore for that' : '' ?>.</p>
                <input class="input" type="password" name="password" placeholder="Your password" required autocomplete="current-password">
                <button class="btn btn-sm btn-danger mt-xs">Undo this import</button>
              </form>
            </details>
          <?php endif; ?>
          <?php if ($r['backup_file'] && $r['status'] !== 'restored'): ?>
            <details class="od-rev"><summary class="btn btn-sm"><?= icon('database') ?>Restore</summary>
              <form method="post" action="<?= e(url('old-data/restore')) ?>" class="od-rev-form"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <p class="small muted mt0">Puts back items, customers, samples, orders, stock … as they were before this import (backup <?= e($r['backup_file']) ?>). Anything entered in those since then is lost. Users and settings are not touched.</p>
                <input class="input" name="confirm" placeholder="Type RESTORE" required autocomplete="off">
                <input class="input mt-xs" type="password" name="password" placeholder="Your password" required autocomplete="current-password">
                <button class="btn btn-sm btn-danger mt-xs">Restore the backup</button>
              </form>
            </details>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php endif; ?>
