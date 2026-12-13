<?php partial('page_head', ['title' => 'Change password', 'crumbs' => ['Account' => null]]); ?>
<?php if ($forced): ?><div class="alert alert-warning"><?= icon('lock') ?><span>For security, set your own password before you continue.</span></div><?php endif; ?>
<form method="post" class="card" style="max-width:520px">
  <?= csrf_field() ?>
  <div class="card-body">
    <?php foreach (['current' => 'Current password', 'password' => 'New password', 'password_confirmation' => 'Confirm new password'] as $k => $l): ?>
      <div class="field mb"><label class="req"><?= e($l) ?></label><input class="input <?= isset($errors[$k]) ? 'is-invalid' : '' ?>" type="password" name="<?= $k ?>" required autocomplete="<?= $k === 'current' ? 'current-password' : 'new-password' ?>">
        <?php if (isset($errors[$k])): ?><div class="err"><?= e($errors[$k]) ?></div><?php elseif ($k === 'password'): ?><div class="help">At least 8 characters with a letter and a number.</div><?php endif; ?></div>
    <?php endforeach; ?>
  </div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Change password</button></div>
</form>
