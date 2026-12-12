<div class="page-head"><h1>Booking workflow</h1></div>
<?php include __DIR__ . '/_tabs.php'; ?>
<form method="post"><?= csrf_field() ?>
<div class="card"><h3>Statuses</h3><div class="table-wrap"><table class="table">
  <tr><th>Status</th><th>Label</th><th>Colour</th><th>Send message</th><th>Ask for review</th><th>Blocks time</th></tr>
  <?php foreach ($wf['statuses'] as $s): ?><tr><td><code><?= e($s['key']) ?></code><?= !empty($s['final']) ? ' <span class="tag">final</span>' : '' ?></td>
    <td><input name="st[<?= e($s['key']) ?>][label]" value="<?= e($s['label']) ?>" style="margin:0"></td><td><input type="color" name="st[<?= e($s['key']) ?>][color]" value="<?= e($s['color'] ?? '#64748b') ?>" style="margin:0;width:60px"></td>
    <td><select name="st[<?= e($s['key']) ?>][notify]" style="margin:0"><option value="">None</option><?php foreach (NotificationService::EVENTS as $k => $l): ?><option value="<?= $k ?>" <?= selected($s['notify'] ?? '', $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
    <td><input type="checkbox" name="st[<?= e($s['key']) ?>][review]" value="1" <?= checked($s['review'] ?? false) ?>></td><td><?= !empty($s['blocking']) ? icon('check') : '–' ?></td></tr><?php endforeach; ?></table></div></div>
<div class="card"><h3>Allowed status changes</h3><p class="small muted">Rows = current status, columns = next status.</p><div class="table-wrap"><table class="table small">
  <tr><th>From \ To</th><?php foreach ($wf['statuses'] as $s): ?><th><?= e($s['label']) ?></th><?php endforeach; ?></tr>
  <?php foreach ($wf['statuses'] as $from): ?><tr><th><?= e($from['label']) ?></th><?php foreach ($wf['statuses'] as $to): ?><td class="center"><?php if ($to['key'] !== $from['key']): ?><input type="checkbox" name="tr[<?= e($from['key']) ?>][<?= e($to['key']) ?>]" value="1" <?= checked(in_array($to['key'], $wf['transitions'][$from['key']] ?? [], true)) ?>><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></table></div></div>
<button class="btn btn-primary">Save workflow</button>
</form>
