<div class="page-head"><h1>Booking form</h1><a class="btn" target="_blank" href="<?= url('/book/' . current_tenant()['slug']) ?>">Preview ↗</a></div>
<?php include __DIR__ . '/_tabs.php'; ?>
<p class="muted">Name, phone, service, date and time are always collected. Add extra questions here.</p>
<form method="post"><?= csrf_field() ?>
<div class="rows-editor" id="bf-fields"><div class="rows">
  <?php foreach ($fields as $i => $f): ?><div class="row-item card">
    <div class="form-grid"><input type="hidden" name="fields[<?= $i ?>][key]" value="<?= e($f['key']) ?>">
      <label>Question<input name="fields[<?= $i ?>][label]" value="<?= e($f['label']) ?>"></label>
      <label>Type<select name="fields[<?= $i ?>][type]"><?php foreach (TemplateProvisioner::FIELD_TYPES as $ty): ?><option <?= selected($f['type'], $ty) ?>><?= $ty ?></option><?php endforeach; ?></select></label>
      <label>Options (for select / radio / multiselect, comma separated)<input name="fields[<?= $i ?>][options]" value="<?= e(implode(', ', $f['options'] ?? [])) ?>"></label>
      <label>Help text<input name="fields[<?= $i ?>][help]" value="<?= e($f['help'] ?? '') ?>"></label></div>
    <div class="flex"><label class="check"><input type="checkbox" name="fields[<?= $i ?>][visible]" value="1" <?= checked($f['visible'] ?? true) ?>> Visible</label><label class="check"><input type="checkbox" name="fields[<?= $i ?>][required]" value="1" <?= checked($f['required'] ?? false) ?>> Required</label><button type="button" class="btn btn-sm" data-remove-row>Remove</button></div></div>
  <?php endforeach; ?></div>
  <template><div class="row-item card"><div class="form-grid"><label>Question<input name="fields[__i__][label]"></label><label>Type<select name="fields[__i__][type]"><?php foreach (TemplateProvisioner::FIELD_TYPES as $ty): ?><option><?= $ty ?></option><?php endforeach; ?></select></label><label>Options<input name="fields[__i__][options]"></label><label>Help text<input name="fields[__i__][help]"></label></div>
    <div class="flex"><label class="check"><input type="checkbox" name="fields[__i__][visible]" value="1" checked> Visible</label><label class="check"><input type="checkbox" name="fields[__i__][required]" value="1"> Required</label><button type="button" class="btn btn-sm" data-remove-row>Remove</button></div></div></template></div>
<div class="flex"><button type="button" class="btn" data-add-row="bf-fields">+ Add question</button><button class="btn btn-primary">Save form</button></div>
</form>
