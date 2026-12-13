<?php
/** Two lists for the "Update samples" screen: main samples and samples On & Hold. Needs $rows, $c. */
if (!$c) {
    echo '<div class="card"><div class="pad center muted" style="padding:36px">Choose a customer to see the samples placed there.</div></div>';
    return;
}
$main = array_values(array_filter($rows, fn($r) => (int)$r['sor'] !== 2));
$hold = array_values(array_filter($rows, fn($r) => (int)$r['sor'] === 2));
$canReverse = Auth::can('samples.reverse');
$list = function (array $rows, string $title, bool $isHold) use ($canReverse) { ?>
  <div class="card mb">
    <div class="card-head"><h3><?= e($title) ?></h3><span class="muted small"><?= count($rows) ?> sample(s)</span></div>
    <?php if (!$rows): ?>
      <div class="pad muted">No samples found.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="tbl upd-tbl">
      <thead><tr><th>Sample code</th><th>Status</th><th>Last update</th><th>Update date</th><th>New status</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
        $locked = AssignedSamplesController::isLocked($r);
        $dis = $locked ? ' disabled' : '';
        $st = (string)$r['status']; $d = (string)$r['status2']; ?>
        <tr data-id="<?= (int)$r['id'] ?>" data-code="<?= e($r['customer_sample_code']) ?>" class="<?= $locked ? 'row-locked' : '' ?>">
          <td class="nowrap"><a href="<?= e(url('assigned-samples/show', ['id' => $r['id']])) ?>"><b><?= e($r['customer_sample_code']) ?></b></a><div class="muted small"><?= e($r['sample_code']) ?> · <?= e($r['sample_name']) ?></div></td>
          <td><?= sample_status_badge($st, $d) ?><?= $r['seettu_code'] ? '<div class="muted small">Chit ' . e($r['seettu_code']) . '</div>' : '' ?></td>
          <td class="nowrap"><?= e(fdate($r['last_update'], 'd/m/Y')) ?></td>
          <td><input type="date" class="input input-sm upd-date" value="<?= e(today()) ?>" max="<?= e(today()) ?>"<?= $dis ?>></td>
          <td><div class="upd-pick">
            <span class="seg-group"><?php foreach (['SO', 'SR', 'SH', 'Reason'] as $k): ?><button type="button" class="seg" data-act="<?= $k ?>"<?= $dis ?>><?= $k ?></button><?php endforeach; ?></span>
            <span class="upd-ctl">
              <span class="muted small" data-hint><?= $locked ? 'Locked: reverse to change' : 'Choose SO, SR, SH or Reason' ?></span>
              <select class="input input-sm" data-native data-for="SO" hidden><?php foreach (sample_status_options('SO', $isHold) as $o): ?><option<?= $st === 'SO' && $d === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
              <select class="input input-sm" data-native data-for="SR" hidden><?php foreach (sample_status_options('SR', $isHold) as $o): ?><option<?= $st === 'SR' && $d === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
              <input class="input input-sm" data-for="SH" placeholder="Members, e.g. 5(no) Members" maxlength="60" value="<?= $st === 'SH' ? e($d) : '' ?>" hidden>
              <select class="input input-sm" data-native data-for="Reason" hidden><option value="">— Select reason —</option><?php foreach (sample_reasons() as $k => $v): ?><option value="<?= $k ?>"<?= $st === 'Reason' && $d === (string)$k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
            </span>
          </div></td>
          <td class="right nowrap">
            <button type="button" class="btn btn-sm btn-primary" data-upd<?= $dis ?>><?= icon('check') ?>Update</button>
            <?php if ($canReverse): ?><button type="button" class="btn btn-sm" data-rev<?= $st === 'Assigned' ? ' disabled' : '' ?>><?= icon('undo') ?>Reverse</button><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
<?php };
?>
<div class="card mb"><div class="card-body"><div class="dl">
  <div><span>Customer</span><b><?= e($c['customer_code']) ?> · <?= e($c['customer_name']) ?></b></div>
  <div><span>Route</span><b><?= e(trim(($c['route_code'] ?? '') . ' · ' . ($c['route_name'] ?? ''), ' ·') ?: '—') ?></b></div>
  <div><span>Phone</span><b><?= e($c['phone1'] ?: '—') ?></b></div>
  <div><span>Samples</span><b><?= count($main) ?> main · <?= count($hold) ?> on hold</b></div>
</div></div></div>
<?php $list($main, 'Main samples', false); $list($hold, 'Samples On & Hold', true); ?>
<p class="muted small">Click SO, SR, SH or Reason on a row, choose the option, set the date and press Update. Samples already on SO or SR are locked (grey) until the change is reversed. SO &rarr; On &amp; Hold adds the sample to the On &amp; Hold list.</p>
