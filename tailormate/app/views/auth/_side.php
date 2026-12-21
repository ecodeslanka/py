<aside class="auth-side">
  <div>
    <div class="cover-meta"><?= APP_NAME ?> &nbsp;|&nbsp; Tailor Shop Management System</div>
    <div class="slides" data-slides>
      <?php if ($slides): foreach ($slides as $i => $s): ?>
        <div class="slide<?= $i === 0 ? ' on' : '' ?>">
          <?php if ($s['image']): ?><img src="<?= e(upload_url($s['image'])) ?>" alt=""><?php endif; ?>
          <h2><?= e($s['title']) ?></h2>
          <p><?= e($s['description']) ?></p>
        </div>
      <?php endforeach; else: ?>
        <div class="slide on">
          <h1 class="cover-title"><?= APP_NAME ?></h1>
          <p class="cover-sub">Orders, production, rentals, stock and accounts for every branch, on desktop or mobile.</p>
        </div>
      <?php endif; ?>
    </div>
    <div class="feat">
      <b>Sales &amp; production</b><span>Six invoice types, measurements, dates, status history, payments</span>
      <b>Inventory &amp; rentals</b><span>Branch stock, movement history, bookings, deposits, NIC custody</span>
      <b>Accounts &amp; reports</b><span>Tailor and cutter payments, expenses, daily summary, Excel export</span>
      <b>Shop operations</b><span>Branches, staff, roles, designations and customers</span>
    </div>
  </div>
  <div>
    <?php if ($clients): ?>
      <div class="small" style="color:#93a1bb;text-transform:uppercase;letter-spacing:.1em;font-weight:700">Trusted by</div>
      <div class="clients"><?php foreach ($clients as $c): ?><?= $c['logo'] ? '<img src="' . e(upload_url($c['logo'])) . '" alt="' . e($c['name']) . '" title="' . e($c['name']) . '">' : '<span style="color:#dbe4f6;font-weight:600">' . e($c['name']) . '</span>' ?><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="edition">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener" style="color:#fff"><?= POWERED_BY ?></a></div>
    <div class="edition-lines">Daily workflows &bull; Branch control &bull; Secure cloud access &bull; 0769778608</div>
  </div>
</aside>
