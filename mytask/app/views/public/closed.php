<section class="pub-section center" style="padding:4rem 1rem">
  <h1><?= e(current_tenant()['name']) ?></h1>
  <p class="muted">This business is temporarily closed. <?= e($profile['holiday_notice'] ?? '') ?></p>
</section>
