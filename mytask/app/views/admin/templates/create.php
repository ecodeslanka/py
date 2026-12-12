<div class="page-head"><h1>New template</h1><a class="btn" href="<?= url('/admin/templates') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?>
  <label>Industry<select name="industry_id"><?php foreach ($industries as $i): ?><option value="<?= $i['id'] ?>"><?= e($i['name']) ?></option><?php endforeach; ?></select></label>
  <label>Template name<input name="name" placeholder="e.g. Bridal salon (premium)"></label>
  <label>Copy configuration from<select name="copy_from"><option value="">Default appointment template</option><?php foreach ($templates as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></label>
  <button class="btn btn-primary">Create draft</button></form>
