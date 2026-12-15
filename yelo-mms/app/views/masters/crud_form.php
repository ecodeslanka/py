<?php
/** @var array $c @var array $row @var CrudController $ctrl @var bool $isNew */
$errors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
$hasOld = !empty($_SESSION['_old']);
$val = function (string $k) use ($row, $hasOld) {
    return $hasOld ? old($k, $row[$k] ?? '') : ($row[$k] ?? '');
};
$title = ($isNew ? 'Add ' : 'Edit ') . strtolower($c['singular']);
partial('page_head', ['title' => $title, 'crumbs' => [$c['title'] => url($c['route']), $isNew ? 'Add' : 'Edit' => null]]);
?>
<form method="post" action="<?= e(url($c['route'] . '/save')) ?>" class="card" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
  <div class="card-body">
    <div class="form-grid">
      <?php foreach ($c['fields'] as $k => $f):
        if (!$ctrl->fieldVisible($f)) continue;
        $type = $f['type'] ?? 'text';
        $v = $val($k);
        $ro = !empty($f['readonly']) || $type === 'computed' || (!$isNew && !empty($f['locked']));
        $cls = 'input' . (isset($errors[$k]) ? ' is-invalid' : '');
        $span = $f['span'] ?? 1;
        if (!empty($f['section'])): ?><div class="section-title"><?= e($f['section']) ?></div><?php endif; ?>
        <div class="field <?= $span > 1 ? 'col-' . $span : '' ?>">
          <?php if ($type === 'checkbox'): ?>
            <label>&nbsp;</label>
            <label class="check"><input type="checkbox" name="<?= e($k) ?>" value="1" <?= ((string)$v === '1' || ($isNew && !$hasOld && ($f['default'] ?? 0))) ? 'checked' : '' ?>> <?= e($f['label']) ?></label>
          <?php else: ?>
            <label for="f_<?= e($k) ?>" class="<?= !empty($f['required']) && !$ro ? 'req' : '' ?>"><?= e($f['label']) ?></label>
            <?php if ($type === 'image'): ?>
              <div class="img-field">
                <?php if ($v): ?><img src="<?= e(public_url((string)$v)) ?>" alt="" class="img-thumb" onerror="this.style.display='none'"><?php endif; ?>
                <div><input id="f_<?= e($k) ?>" name="<?= e($k) ?>" type="file" accept="image/*" class="input" style="padding-top:5px">
                <?php if ($v): ?><label class="check small mt-xs"><input type="checkbox" name="<?= e($k) ?>_remove" value="1"> Remove the picture</label><?php endif; ?></div>
              </div>
            <?php elseif ($type === 'select'):
                $opts = is_string($f['options']) ? lookup($f['options']) : $f['options']; ?>
              <select id="f_<?= e($k) ?>" name="<?= e($k) ?>" class="<?= $cls ?>" <?= $ro ? 'disabled' : '' ?> <?= count($opts) > 8 ? 'data-search' : '' ?> <?= !empty($f['attrs']) ? $f['attrs'] : '' ?>><?= select_options($opts, $v, 'id', 'name', ($f['blank'] ?? true)) ?></select>
            <?php elseif ($type === 'textarea'): ?>
              <textarea id="f_<?= e($k) ?>" name="<?= e($k) ?>" class="<?= $cls ?>" rows="2" <?= $ro ? 'readonly' : '' ?>><?= e($v) ?></textarea>
            <?php else:
                $htmlType = ['decimal' => 'number', 'number' => 'number', 'email' => 'email', 'date' => 'date', 'computed' => 'text'][$type] ?? 'text';
                $step = $type === 'decimal' ? ($f['step'] ?? '0.01') : ($type === 'number' ? '1' : null); ?>
              <input id="f_<?= e($k) ?>" name="<?= e($k) ?>" type="<?= $htmlType ?>" class="<?= $cls ?><?= in_array($type, ['decimal', 'number', 'computed'], true) ? ' num' : '' ?>" value="<?= e($v) ?>"
                <?= $step ? 'step="' . $step . '" min="0"' : '' ?> <?= $ro ? 'readonly' : '' ?> <?= !empty($f['max']) ? 'maxlength="' . (int)$f['max'] . '"' : '' ?> <?= !empty($f['placeholder']) ? 'placeholder="' . e($f['placeholder']) . '"' : '' ?> <?= !empty($f['attrs']) ? $f['attrs'] : '' ?>>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (isset($errors[$k])): ?><div class="err"><?= e($errors[$k]) ?></div><?php elseif (!empty($f['help'])): ?><div class="help"><?= e($f['help']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="sticky-actions">
    <button class="btn btn-primary" type="submit"><?= icon('check') ?>Save</button>
    <?php if ($isNew): ?><button class="btn" type="submit" name="save_new" value="1">Save &amp; add another</button><?php endif; ?>
    <a class="btn btn-ghost" href="<?= e(url($c['route'])) ?>">Cancel</a>
  </div>
</form>
<?php if (!empty($c['form_script'])) echo $c['form_script']; clear_old(); ?>
