<h1 class="center">Create your business</h1>
<form method="post" class="form-grid">
  <?= csrf_field() ?>
  <div class="span-2 grid grid-2">
    <?php foreach ($industries as $ind): ?>
      <label class="svc-pick"><input type="radio" name="industry_id" value="<?= $ind['id'] ?>" required> <span><strong><?= e($ind['icon'] . ' ' . $ind['name']) ?></strong><br><span class="small muted"><?= e($ind['description']) ?></span></span></label>
    <?php endforeach; ?>
  </div>
  <label>Business name<input name="business_name" required></label>
  <label>City<input name="city"></label>
  <label class="span-2">Plan<select name="plan_id"><?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></label>
  <button class="btn btn-accent span-2">Create</button>
</form>
