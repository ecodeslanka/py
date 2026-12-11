<div class="auth">
  <?= View::partial('auth/_side', ['slides' => $slides, 'clients' => $clients]) ?>
  <section class="auth-form">
    <img class="logo" src="<?= asset('img/logo.png') ?>" alt="TailorMate">
    <h1>Forgot your password?</h1>
    <p class="muted" style="margin:6px 0 16px">For security, passwords are reset by an authorised person:</p>
    <ul style="padding-left:18px;margin:0 0 18px;font-size:13.5px;line-height:1.8">
      <li><b>Staff:</b> ask your shop owner or manager to reset it from <i>Staff &rarr; Edit</i>.</li>
      <li><b>Shop owners:</b> contact <?= e(setting('support_name', POWERED_BY)) ?> on <b><?= e(setting('support_phone', '0769778608')) ?></b>.</li>
    </ul>
    <a class="btn btn-primary" href="<?= url('auth/login') ?>"><?= icon('chevron-left') ?>Back to sign in</a>
    <p class="powered">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener"><?= POWERED_BY ?></a></p>
  </section>
</div>
