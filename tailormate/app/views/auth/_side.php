<aside class="auth-side">
  <div>
    <div class="slides" data-slides>
      <?php if ($slides): foreach ($slides as $i => $s): ?>
        <div class="slide<?= $i === 0 ? ' on' : '' ?>">
          <?php if ($s['image']): ?><img src="<?= e(upload_url($s['image'])) ?>" alt=""><?php endif; ?>
          <h2><?= e($s['title']) ?></h2>
          <p><?= e($s['description']) ?></p>
        </div>
      <?php endforeach; else: ?>
        <div class="slide on">
          <h2>Run your tailor shop from one clean dashboard.</h2>
          <p>Orders, measurements, production, rentals, stock and accounts &mdash; across every branch, on desktop or mobile.</p>
        </div>
      <?php endif; ?>
    </div>
    <div class="feat">
      <div><b>6 invoice types</b>Sales, sub orders, fit-on, rentout, ready-made &amp; material</div>
      <div><b>Production tracking</b>Status history, tailor &amp; cutter work</div>
      <div><b>Rental calendar</b>Overlap checks, deposits &amp; NIC custody</div>
      <div><b>Accounts &amp; reports</b>Daily summary, settlements, Excel export</div>
    </div>
  </div>
  <div>
    <?php if ($clients): ?>
      <div class="small" style="color:#9fb2d9;text-transform:uppercase;letter-spacing:.08em;font-weight:700">Trusted by</div>
      <div class="clients"><?php foreach ($clients as $c): ?><?= $c['logo'] ? '<img src="' . e(upload_url($c['logo'])) . '" alt="' . e($c['name']) . '" title="' . e($c['name']) . '">' : '<span style="color:#dbe4f6;font-weight:600">' . e($c['name']) . '</span>' ?><?php endforeach; ?></div>
    <?php endif; ?>
    <p class="small" style="margin-top:18px;color:#9fb2d9">Powered by <a href="<?= POWERED_URL ?>" target="_blank" rel="noopener" style="color:#fff;font-weight:700"><?= POWERED_BY ?></a></p>
  </div>
</aside>
