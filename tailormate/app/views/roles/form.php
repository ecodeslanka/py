<div class="page-head"><div><h1><?= e($title) ?></h1><div class="sub">Tick the actions this role may perform.</div></div>
  <div class="actions"><a class="btn" href="<?= url('roles') ?>"><?= icon('chevron-left') ?>Back</a></div></div>
<form method="post" action="<?= url('roles/save') ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($role['id'] ?? 0) ?>">
  <div class="card-body">
    <div class="form-grid" style="margin-bottom:14px"><div class="field col-4"><label class="req">Role name</label><input name="name" value="<?= e($role['name'] ?? '') ?>" required></div>
      <div class="col-8" style="align-self:end"><label class="check"><input type="checkbox" data-check-all=".perm-cb"> Select all</label></div></div>
    <div class="perm-grid">
      <?php foreach (Auth::PERMISSIONS as $group => $list): ?>
        <div class="perm-group"><h4><?= e($group) ?></h4>
          <?php foreach ($list as $key => $label): ?><label class="check"><input type="checkbox" class="perm-cb" name="perms[]" value="<?= e($key) ?>"<?= checked(in_array($key, $perms, true)) ?>> <?= e($label) ?> <span class="muted small mono"><?= e($key) ?></span></label><?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><a class="btn" href="<?= url('roles') ?>">Cancel</a><button class="btn btn-primary"><?= icon('check') ?>Save role</button></div>
  </div>
</form>
