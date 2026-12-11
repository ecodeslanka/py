<?php $isOwner = !empty($su['is_owner']); $login = $su ? (bool)$su['can_login'] : true; ?>
<div class="page-head"><div><h1><?= e($title) ?></h1><div class="sub">Tailors and cutters do not need a login; they can still be assigned work and paid.</div></div>
  <div class="actions"><a class="btn" href="<?= url('staff') ?>"><?= icon('chevron-left') ?>Back</a></div></div>
<form method="post" action="<?= url('staff/save') ?>" class="card" style="max-width:900px" autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($su['id'] ?? 0) ?>">
  <div class="card-body">
    <div class="form-grid">
      <div class="field col-6"><label class="req">Full name</label><input name="name" value="<?= e($su['name'] ?? '') ?>" required></div>
      <div class="field col-3"><label>Mobile</label><input name="mobile" value="<?= e($su['mobile'] ?? '') ?>"></div>
      <div class="field col-3"><label>Designation</label><select name="designation_id"><option value="">-</option><?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"<?= selected($d['id'], $su['designation_id'] ?? '') ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><label class="check"><input type="hidden" name="can_login" value="0"><input type="checkbox" name="can_login" value="1" id="canLogin"<?= checked($login) ?><?= $isOwner ? ' disabled' : '' ?>> Can sign in to TailorMate</label><?php if ($isOwner): ?><input type="hidden" name="can_login" value="1"><?php endif; ?></div>
      <div class="field col-4" data-login><label>Email (sign-in)</label><input type="email" name="email" value="<?= e(str_ends_with((string)($su['email'] ?? ''), '.invalid') ? '' : ($su['email'] ?? '')) ?>" autocomplete="off"></div>
      <div class="field col-4" data-login><label><?= $su ? 'Reset password' : 'Password' ?></label><input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="<?= $su ? 'Leave empty to keep' : 'At least 8 characters' ?>"></div>
      <div class="field col-4" data-login><label>Role</label>
        <?php if ($isOwner): ?><input value="Owner (full access)" disabled><?php else: ?>
        <select name="role_id"><option value="">-</option><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>"<?= selected($r['id'], $su['role_id'] ?? '') ?>><?= e($r['name']) ?></option><?php endforeach; ?></select><?php endif; ?></div>
    </div>
    <hr>
    <h3 style="margin-bottom:8px">Branch access</h3>
    <label class="check"><input type="hidden" name="all_branches" value="0"><input type="checkbox" name="all_branches" value="1"<?= checked($isOwner || !empty($su['all_branches'])) ?><?= $isOwner ? ' disabled' : '' ?>> All branches (including future branches)</label>
    <div class="chip-row" style="margin-top:8px">
      <?php foreach ($branches as $b): ?><label class="chip"><input type="checkbox" name="branches[]" value="<?= $b['id'] ?>"<?= checked(in_array((int)$b['id'], $branchIds, true) || (!$su && count($branches) === 1)) ?>> <?= e($b['name']) ?></label><?php endforeach; ?>
    </div>
    <div class="form-actions"><a class="btn" href="<?= url('staff') ?>">Cancel</a><button class="btn btn-primary"><?= icon('check') ?>Save</button></div>
  </div>
</form>
<script>
(function(){var c=document.getElementById('canLogin');function t(){document.querySelectorAll('[data-login]').forEach(function(x){x.style.display=c.checked?'':'none';});}c.addEventListener('change',t);t();})();
</script>
