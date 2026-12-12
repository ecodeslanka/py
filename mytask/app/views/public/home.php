<section class="hero">
  <div class="wrap">
    <img src="<?= asset('img/logo.webp') ?>" alt="MyTask" style="height:140px;margin-bottom:1rem">
    <h1>Smarter bookings for <span class="grad-text">every business</span></h1>
    <p class="lead">Your own booking page, staff calendar, payments, WhatsApp/SMS reminders, reviews and reports – ready-made for salons and photography studios. No developer needed.</p>
    <div class="flex" style="justify-content:center">
      <a class="btn btn-accent btn-lg" href="<?= url('/register') ?>">Start free trial</a>
      <a class="btn btn-lg" href="<?= url('/business/glow-salon') ?>">See a demo page</a>
    </div>
  </div>
</section>
<section class="wrap" style="padding:2rem 1.2rem">
  <div class="grid grid-2">
    <?php foreach ($industries as $i): ?>
      <div class="card">
        <h2><?= ind_icon($i['icon']) ?> <?= e($i['name']) ?></h2>
        <p class="muted"><?= e($i['description']) ?></p>
        <?php if ($i['code'] === 'salon'): ?>
          <ul><li>Online appointments with staff choice & multi-service visits</li><li>Staff shifts, breaks, buffers & deposits</li><li>Walk-ins, waitlist, packages & vouchers</li><li>Rebooking prompts and client history</li></ul>
        <?php else: ?>
          <ul><li>Studio sessions, packages and multi-day events</li><li>Enquiries → quotations → deposits → confirmed jobs</li><li>Team assignment & equipment availability</li><li>Editing pipeline and deliverable tracking</li></ul>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="grid grid-3 mt">
    <?php foreach ([['globe', 'Public business page', 'A mini-website with services, gallery, team, reviews and a Book Now button. Share via WhatsApp, Facebook or QR code.'],
                    ['bell', 'Automatic reminders', 'Confirmation, reminder, reschedule and payment messages by WhatsApp, SMS and email – with consent and delivery logs.'],
                    ['calendar', 'No double bookings', 'One shared booking engine checks hours, staff, resources and buffers and re-validates every booking safely.'],
                    ['star', 'Verified reviews', 'Invite customers after completed bookings, moderate and reply publicly.'],
                    ['bar-chart', 'Reports', 'Revenue, balances, service performance, staff utilisation, no-shows and repeat customers.'],
                    ['shield', 'Roles & permissions', 'Owner, manager, receptionist, staff and accountant roles – enforced on the server.']] as [$ico, $h, $p]): ?>
      <div class="card feature"><div class="icon"><?= icon($ico) ?></div><h3><?= e($h) ?></h3><p class="muted mb0"><?= e($p) ?></p></div>
    <?php endforeach; ?>
  </div>
  <h2 class="center mt" style="margin-top:2rem">Simple plans</h2>
  <?php include __DIR__ . '/plans_grid.php'; ?>
</section>
