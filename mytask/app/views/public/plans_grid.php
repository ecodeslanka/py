<div class="grid grid-4">
<?php foreach ($plans as $p): $l = jdec($p['limits']); $f = jdec($p['features']); ?>
  <div class="card price-card">
    <h3><?= e($p['name']) ?></h3>
    <div class="price">
      <?php if ($p['code'] === 'trial' || (float) $p['monthly_price'] + (float) $p['onetime_price'] == 0 && $p['trial_days'] > 0): ?>Free<small class="muted"> / <?= (int) $p['trial_days'] ?> days</small>
      <?php elseif ((float) $p['monthly_price'] > 0): ?><?= e($p['currency']) ?> <?= number_format((float) $p['monthly_price']) ?><small class="muted">/mo</small>
      <?php elseif ((float) $p['onetime_price'] > 0): ?><?= e($p['currency']) ?> <?= number_format((float) $p['onetime_price']) ?><small class="muted"> once</small>
      <?php else: ?>Custom<?php endif; ?>
    </div>
    <?php if ((float) $p['annual_price'] > 0): ?><div class="small muted">or <?= e($p['currency']) ?> <?= number_format((float) $p['annual_price']) ?>/year</div><?php endif; ?>
    <?php if ((float) $p['setup_fee'] > 0): ?><div class="small muted">+ <?= e($p['currency']) ?> <?= number_format((float) $p['setup_fee']) ?> setup</div><?php endif; ?>
    <p class="small muted"><?= e($p['description']) ?></p>
    <ul>
      <li><?= isset($l['max_staff']) && $l['max_staff'] !== null ? (int) $l['max_staff'] . ' staff' : 'Unlimited staff' ?></li>
      <li><?= isset($l['max_bookings_month']) && $l['max_bookings_month'] !== null ? number_format((int) $l['max_bookings_month']) . ' bookings / month' : 'Unlimited bookings' ?></li>
      <?php foreach (EntitlementService::FEATURES as $k => $label) if (!empty($f[$k])) echo '<li>' . e($label) . '</li>'; ?>
    </ul>
    <a class="btn <?= $p['code'] === 'professional' ? 'btn-accent' : 'btn-primary' ?>" href="<?= url('/register?plan=' . $p['id']) ?>"><?= $p['code'] === 'enterprise' ? 'Contact us' : 'Get started' ?></a>
  </div>
<?php endforeach; ?>
</div>
<p class="center small muted mt">Prices shown are set by the platform owner and may change. Trials never delete your data.</p>
