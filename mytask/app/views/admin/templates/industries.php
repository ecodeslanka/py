<div class="page-head"><h1>Industries</h1></div>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
  <div><?php foreach ($items as $i): ?><form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i['id'] ?>">
    <div class="flex between"><h3><?= e($i['icon']) ?> <?= e($i['name']) ?> <code><?= e($i['code']) ?></code></h3><span class="small muted"><?= (int) $i['tenants'] ?> tenants · <?= (int) $i['templates'] ?> templates</span></div>
    <div class="form-grid"><label>Name<input name="name" value="<?= e($i['name']) ?>"></label><input type="hidden" name="code" value="<?= e($i['code']) ?>"><label>Icon<input name="icon" value="<?= e($i['icon']) ?>"></label>
      <label>Status<select name="status"><?php foreach (['draft', 'published', 'archived'] as $s): ?><option <?= selected($i['status'], $s) ?>><?= $s ?></option><?php endforeach; ?></select></label><label>Order<input type="number" name="display_order" value="<?= (int) $i['display_order'] ?>"></label>
      <label class="span-2">Description<input name="description" value="<?= e($i['description']) ?>"></label></div>
    <div class="flex"><button class="btn btn-sm">Save</button><?php if ($i['default_template_id']): ?><a class="btn btn-sm" href="<?= url('/admin/templates/' . $i['default_template_id']) ?>">Edit template</a><?php endif; ?></div></form><?php endforeach; ?></div>
  <form method="post" class="card"><?= csrf_field() ?><h3>Add industry</h3><p class="small muted">Creates a draft template you can configure without code (e.g. clinics, tutors, spas, car service).</p>
    <label>Name<input name="name" required></label><label>Code<input name="code" required pattern="[a-z0-9_]+" placeholder="clinic"></label><label>Icon (emoji)<input name="icon"></label><label>Description<input name="description"></label>
    <label>Start from<select name="base"><option value="salon">Appointment business (salon-like)</option><option value="photography">Event / project business (photography-like)</option></select></label><input type="hidden" name="status" value="draft"><button class="btn btn-primary">Create</button></form>
</div>
