<section class="pub-section center" style="padding:3rem 1rem;max-width:600px">
  <div style="font-size:3rem"><?= icon('heart') ?></div>
  <?php if ($already): ?><h1>You have already reviewed this booking</h1><p>Thank you for your feedback!</p>
  <?php else: ?><h1 style="color:var(--primary)">Thank you for your review!</h1><p><?= !empty($auto) ? 'Your review is now live.' : 'Your review will appear once it has been checked.' ?></p><?php endif; ?>
  <a class="btn" href="<?= url('/business/' . current_tenant()['slug']) ?>">Visit <?= e(current_tenant()['name']) ?></a>
</section>
