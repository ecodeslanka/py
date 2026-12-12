<div class="page-head"><h1>Blocked time, leave & holidays</h1><a class="btn" href="<?= url('/app/calendar') ?>">Calendar</a></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Add block</h3>
    <form method="post"><?= csrf_field() ?>
      <label>Type<select name="type"><option value="block">Manual block</option><option value="leave">Staff leave</option><option value="holiday">Holiday / closure</option><option value="break">Break</option></select></label>
      <div class="form-grid"><label>Start<input type="datetime-local" name="start" required></label><label>End<input type="datetime-local" name="end" required></label></div>
      <strong class="small">Who? (leave empty for the whole business)</strong>
      <div class="checks mb"><?php foreach ($staff as $s): ?><label class="check"><input type="checkbox" name="staff_ids[]" value="<?= $s['id'] ?>"> <?= e($s['name']) ?></label><?php endforeach; ?></div>
      <?php if ($resources): ?><label>Resource (optional)<select name="resource_id"><option value="">–</option><?php foreach ($resources as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <label>Reason<input name="reason" placeholder="e.g. Poya holiday, annual leave"></label>
      <button class="btn btn-primary">Block time</button></form></div>
  <div class="card"><h3>Upcoming blocks</h3>
    <?php if (!$blocks): ?><p class="empty">None</p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($blocks as $b): ?><li class="flex between"><span><strong><?= e(nice_dt($b['start_at'])) ?></strong> → <?= e(local($b['end_at'], 'j M g:i A')) ?><br>
      <span class="small"><span class="tag"><?= e($b['type']) ?></span><?= e($b['staff_name'] ?: ($b['resource_name'] ?: 'Whole business')) ?> · <?= e($b['reason']) ?></span></span>
      <?php if (can('availability.edit')): ?><form method="post" action="<?= url('/app/blocks/' . $b['id'] . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Remove this block?"><?= icon('x') ?></button></form><?php endif; ?></li><?php endforeach; ?></ul></div>
</div>
