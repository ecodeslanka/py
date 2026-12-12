<div class="wrap" style="padding:4rem 1rem;text-align:center">
  <h1 style="font-size:3rem"><?= (int) $code ?></h1>
  <h2><?= e($title) ?></h2>
  <?php if ($message): ?><p class="muted"><?= e($message) ?></p><?php endif; ?>
  <p><a class="btn btn-primary" href="<?= url('/') ?>">Go home</a> <a class="btn" href="javascript:history.back()">Go back</a></p>
</div>
