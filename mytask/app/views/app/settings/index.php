<div class="page-head"><h1>Settings</h1></div>
<?php include __DIR__ . '/_tabs.php'; ?>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Business</h3>
    <label>Business name<input name="name" value="<?= e($t['name']) ?>" required></label>
    <label>Page address<div class="flex" style="flex-wrap:nowrap"><span class="small muted nowrap"><?= e(url('/business/')) ?></span><input name="slug" value="<?= e($t['slug']) ?>" pattern="[a-z0-9-]+"></div><span class="help">Changing this breaks old links and QR codes.</span></label>
    <div class="form-grid">
      <label>Timezone<select name="timezone"><?php foreach (['Asia/Colombo', 'Asia/Kolkata', 'Asia/Dubai', 'Asia/Singapore', 'Europe/London', 'Australia/Sydney', 'America/New_York', 'UTC'] as $z): ?><option <?= selected($t['timezone'], $z) ?>><?= $z ?></option><?php endforeach; ?></select></label>
      <label>Currency<input name="currency" value="<?= e($t['currency']) ?>" maxlength="3"></label>
      <label>Language<select name="language"><option value="en">English</option><option value="si" <?= selected($t['language'], 'si') ?>>සිංහල</option><option value="ta" <?= selected($t['language'], 'ta') ?>>தமிழ்</option></select></label>
    </div>
    <?php if (EntitlementService::feature('custom_domain')): ?><label>Custom domain<input name="custom_domain" value="<?= e($t['custom_domain']) ?>" placeholder="book.mysalon.lk"><span class="help">Point a CNAME/A record to this server, then enter the domain here.</span></label>
    <?php else: ?><p class="small muted"><?= icon('lock') ?> Custom domains are available on higher plans.</p><?php endif; ?>
    <p class="small muted">Template: <?= e($tpl['name'] ?? '–') ?> v<?= (int) ($tpl['version_no'] ?? 0) ?><?= ($tpl['latest'] ?? 0) > ($tpl['version_no'] ?? 0) ? ' · a newer version is available – ask support to upgrade.' : '' ?></p>
  </div>
  <div class="card"><h3>Words used in your app</h3><p class="small muted">Rename things to suit your business (e.g. "Stylist", "Photographer", "Client").</p>
    <div class="form-grid"><?php foreach (['staff' => 'Staff (singular)', 'staff_plural' => 'Staff (plural)', 'service' => 'Service', 'services' => 'Services', 'booking' => 'Booking', 'bookings' => 'Bookings', 'customer' => 'Customer', 'customers' => 'Customers'] as $k => $l): ?>
      <label><?= $l ?><input name="term[<?= $k ?>]" value="<?= e($terms[$k] ?? '') ?>"></label><?php endforeach; ?></div></div>
</div>
<button class="btn btn-primary">Save</button>
</form>
