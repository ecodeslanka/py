<?php if (Auth::user() && Tenant::shopId()): ?>
<div class="card"><div class="card-body empty-state">
  <?= icon('alert') ?>
  <h2><?= e($code) ?> &middot; <?= e($title) ?></h2>
  <p class="muted" style="margin-top:6px"><?= e($message ?: 'The page you requested could not be shown.') ?></p>
  <p style="margin-top:12px"><a class="btn" href="javascript:history.back()"><?= icon('chevron-left') ?>Go back</a> <a class="btn btn-primary" href="<?= url('dashboard') ?>">Dashboard</a></p>
</div></div>
<?php else: ?>
<div class="center-page"><div class="center-box">
  <img src="<?= asset('img/logo.png') ?>" alt="TailorMate" style="height:52px;margin-bottom:14px">
  <div class="code"><?= e($code) ?></div>
  <h2><?= e($title) ?></h2>
  <p class="muted" style="margin-top:6px"><?= e($message ?: 'The page you requested could not be shown.') ?></p>
  <p style="margin-top:14px"><a class="btn btn-primary" href="<?= url('auth/login') ?>">Go to sign in</a></p>
  <p class="powered">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a></p>
</div></div>
<?php endif; ?>
