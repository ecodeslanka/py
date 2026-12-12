<div class="page-head"><h1>Contact page</h1><a class="btn" target="_blank" href="<?= url('/contact/' . current_tenant()['slug']) ?>">Open ↗</a></div>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Page</h3>
    <label>Status<select name="status"><?php foreach (['published', 'draft', 'unpublished'] as $s): ?><option <?= selected($cp['status'], $s) ?>><?= $s ?></option><?php endforeach; ?></select></label>
    <label>Heading<input name="heading" value="<?= e($cp['heading'] ?: 'Get in touch') ?>"></label>
    <label>Introduction<textarea name="intro"><?= e($cp['intro']) ?></textarea></label>
    <div class="checks"><?php foreach (['show_phone' => 'Phone', 'show_whatsapp' => 'WhatsApp button', 'show_email' => 'Email', 'show_address' => 'Address & map', 'show_hours' => 'Opening hours'] as $k => $l): ?><label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= checked($cp[$k]) ?>> <?= $l ?></label><?php endforeach; ?></div>
    <label>Send enquiry notifications to<input type="email" name="recipient_email" value="<?= e($cp['recipient_email']) ?>" placeholder="<?= e(current_tenant()['email']) ?>"></label>
    <label>Auto-reply message to customer<textarea name="auto_reply"><?= e($cp['auto_reply'] ?: 'Thank you for contacting us. We will get back to you shortly.') ?></textarea></label>
  </div>
  <div class="card"><h3>Form fields</h3><p class="small muted">Name and phone are always required. Options for dropdowns: comma separated.</p>
    <div class="rows-editor" id="cf-fields"><div class="rows">
      <?php foreach ($fields as $i => $f): ?><div class="row-item card" style="padding:.6rem">
        <div class="form-grid"><input type="hidden" name="fields[<?= $i ?>][key]" value="<?= e($f['key']) ?>"><label>Label<input name="fields[<?= $i ?>][label]" value="<?= e($f['label']) ?>"></label>
          <label>Type<select name="fields[<?= $i ?>][type]"><?php foreach (['text', 'textarea', 'email', 'phone', 'date', 'number', 'select'] as $ty): ?><option <?= selected($f['type'], $ty) ?>><?= $ty ?></option><?php endforeach; ?></select></label>
          <label class="span-2">Options<input name="fields[<?= $i ?>][options]" value="<?= e(implode(', ', $f['options'] ?? [])) ?>"></label></div>
        <div class="flex"><label class="check"><input type="checkbox" name="fields[<?= $i ?>][visible]" value="1" <?= checked($f['visible'] ?? true) ?>> Visible</label><label class="check"><input type="checkbox" name="fields[<?= $i ?>][required]" value="1" <?= checked($f['required'] ?? false) ?>> Required</label>
          <?php if (!in_array($f['key'], ['name', 'phone'], true)): ?><button type="button" class="btn btn-sm" data-remove-row>Remove</button><?php endif; ?></div></div><?php endforeach; ?>
    </div><template><div class="row-item card" style="padding:.6rem"><div class="form-grid"><label>Label<input name="fields[__i__][label]"></label><label>Type<select name="fields[__i__][type]"><option>text</option><option>textarea</option><option>email</option><option>phone</option><option>date</option><option>number</option><option>select</option></select></label><label class="span-2">Options<input name="fields[__i__][options]"></label></div>
      <div class="flex"><label class="check"><input type="checkbox" name="fields[__i__][visible]" value="1" checked> Visible</label><label class="check"><input type="checkbox" name="fields[__i__][required]" value="1"> Required</label><button type="button" class="btn btn-sm" data-remove-row>Remove</button></div></div></template></div>
    <button type="button" class="btn btn-sm" data-add-row="cf-fields">+ Add field</button></div>
</div>
<button class="btn btn-primary btn-lg">Save</button>
</form>
<?php if ($recent): ?><div class="card mt"><h3>Recent contact enquiries</h3><table class="table"><?php foreach ($recent as $r): ?><tr><td><a href="<?= url('/app/enquiries/' . $r['id']) ?>"><?= e($r['name']) ?></a></td><td><?= e($r['subject']) ?></td><td><span class="badge"><?= e($r['status']) ?></span></td><td class="small"><?= e(nice_dt($r['created_at'])) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
