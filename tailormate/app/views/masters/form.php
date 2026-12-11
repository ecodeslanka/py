<div class="page-head"><div><h1><?= e(ucfirst($title)) ?></h1><div class="sub"><?= e($res['title']) ?></div></div>
  <div class="actions"><a class="btn" href="<?= url('masters', ['type' => $res['key']]) ?>"><?= icon('chevron-left') ?>Back</a></div></div>
<form method="post" action="<?= url('masters/save') ?>" class="card" style="max-width:900px">
  <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($res['key']) ?>"><input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
  <div class="card-body">
    <div class="form-grid">
      <?php foreach ($res['fields'] as $name => $fd): $t = $fd['type'] ?? 'text'; $v = $row[$name] ?? ($fd['default'] ?? ''); $col = $fd['col'] ?? 6; if ($name === 'status') $col = 4; ?>
        <div class="field col-<?= $col ?>">
          <?php if ($t === 'bool'): ?>
            <label class="check" style="margin-top:22px"><input type="hidden" name="<?= e($name) ?>" value="0"><input type="checkbox" name="<?= e($name) ?>" value="1"<?= checked(!empty($row[$name])) ?>> <?= e($fd['label']) ?></label>
          <?php else: ?>
            <label class="<?= !empty($fd['required']) ? 'req' : '' ?>"><?= e($fd['label']) ?></label>
            <?php if ($t === 'textarea'): ?>
              <textarea name="<?= e($name) ?>" rows="5"><?= e($v) ?></textarea>
            <?php elseif ($t === 'select'): ?>
              <select name="<?= e($name) ?>"><?php foreach ($fd['options'] as $k => $o): ?><option value="<?= e($k) ?>"<?= selected($k, $v) ?>><?= e($o) ?></option><?php endforeach; ?></select>
            <?php elseif ($t === 'branch'): ?>
              <select name="<?= e($name) ?>"><option value="">Any branch</option><?php foreach ($lookups['branches'] as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $v) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select>
            <?php elseif ($t === 'statuses'): $sel = array_filter(explode(',', (string)$v)); ?>
              <div class="chip-row"><?php foreach ($lookups['statuses'] as $s): if ((int)$s['id'] === (int)($row['id'] ?? 0)) continue; ?>
                <label class="chip"><input type="checkbox" name="<?= e($name) ?>[]" value="<?= $s['id'] ?>"<?= checked(in_array((string)$s['id'], $sel, true)) ?>> <?= e($s['name']) ?></label><?php endforeach; ?></div>
            <?php elseif ($t === 'color'): ?>
              <input type="color" name="<?= e($name) ?>" value="<?= e($v ?: '#3b82f6') ?>" style="padding:2px;height:33px">
            <?php else: ?>
              <input name="<?= e($name) ?>" value="<?= e($t === 'money' && $v !== '' ? number_format((float)$v, 2, '.', '') : $v) ?>"<?= in_array($t, ['money', 'qty', 'int'], true) ? ' type="number" step="' . ($t === 'money' ? '0.01' : ($t === 'qty' ? '0.001' : '1')) . '"' . ($t !== 'int' ? ' min="0"' : '') : '' ?><?= !empty($fd['required']) ? ' required' : '' ?>>
            <?php endif; ?>
            <?php if (!empty($fd['hint'])): ?><div class="hint"><?= e($fd['hint']) ?></div><?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><a class="btn" href="<?= url('masters', ['type' => $res['key']]) ?>">Cancel</a><button class="btn btn-primary"><?= icon('check') ?>Save</button></div>
  </div>
</form>
