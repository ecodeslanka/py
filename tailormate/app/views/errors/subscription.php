<div class="center-page"><div class="center-box">
  <img src="<?= asset('img/logo.png') ?>" alt="TailorMate" style="height:52px;margin-bottom:14px">
  <h2><?= $state === 'disabled' ? 'Shop access disabled' : 'Subscription expired' ?></h2>
  <p class="muted" style="margin-top:8px">
    <?php if ($state === 'disabled'): ?>
      Access to <b><?= e($shop['name'] ?? 'this shop') ?></b> has been disabled. Your data is safe and has not been deleted.
    <?php else: ?>
      The trial or subscription for <b><?= e($shop['name'] ?? 'this shop') ?></b> has ended. Your data is kept safely. Renew to continue.
    <?php endif; ?>
  </p>
  <p class="muted small">Contact <?= e(setting('support_name', POWERED_BY)) ?> &middot; <?= e(setting('support_phone', '0769778608')) ?></p>
  <form method="post" action="<?= url('auth/logout') ?>" style="margin-top:14px"><?= csrf_field() ?><button class="btn btn-primary"><?= icon('logout') ?>Sign out</button></form>
  <p class="powered">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a></p>
</div></div>
