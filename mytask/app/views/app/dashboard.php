<?php $t = current_tenant(); $wf = workflow($t); $isPhoto = is_industry('photography'); ?>
<div class="page-head">
  <div><h1>Good <?= (int) local(now_utc(), 'H') < 12 ? 'morning' : ((int) local(now_utc(), 'H') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', current_user()['name'])[0]) ?></h1>
    <div class="muted"><?= e(local(now_utc(), 'l, j F Y')) ?></div></div>
  <div class="flex">
    <?php if (can('bookings.create')): ?><a class="btn btn-primary" href="<?= url('/app/bookings/new') ?>">+ <?= e(term('booking', 'Booking')) ?></a>
      <?php if (module_on('walk_ins')): ?><a class="btn" href="<?= url('/app/bookings/new?walkin=1') ?>"><?= icon('user-plus') ?> Walk-in</a><?php endif; ?><?php endif; ?>
    <?php if (can('availability.edit')): ?><a class="btn" href="<?= url('/app/blocks') ?>"><?= icon('lock') ?> Block time</a><?php endif; ?>
    <?php if (can('customers.create')): ?><a class="btn" href="<?= url('/app/customers/new') ?>">+ Customer</a><?php endif; ?>
    <?php if (can('services.create') && !$isPhoto): ?><a class="btn" href="<?= url('/app/services/new') ?>">+ Service</a><?php endif; ?>
    <?php if ($isPhoto && can('quotations.create')): ?><a class="btn" href="<?= url('/app/quotations/new') ?>">+ Quotation</a><?php endif; ?>
  </div>
</div>

<?php if (($onboarding['step'] ?? 'done') !== 'done' && can('settings')): $done = count($onboarding['done'] ?? []); ?>
  <div class="card" style="border-left:4px solid var(--green)"><div class="flex between"><div><strong><?= icon('rocket') ?> Finish setting up your booking system</strong><div class="small muted"><?= $done ?> of <?= count(DashboardController::WIZARD) ?> steps complete</div></div>
    <a class="btn btn-accent" href="<?= url('/app/setup') ?>">Continue setup</a></div>
    <div class="bar mt"><span style="width:<?= round($done / count(DashboardController::WIZARD) * 100) ?>%"></span></div></div>
<?php endif; ?>

<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Today's <?= e(strtolower(term('bookings', 'bookings'))) ?></div><div class="value"><?= $stats['today_total'] ?></div><div class="sub"><?= $stats['checked_in'] ?> checked in · <?= $stats['completed_today'] ?> completed</div></div>
  <div class="stat"><div class="label">Waiting confirmation</div><div class="value"><?= $stats['pending'] ?></div><div class="sub"><a href="<?= url('/app/bookings?status=pending') ?>">Review now →</a></div></div>
  <?php if (can('payments.view')): ?>
  <div class="stat"><div class="label">Revenue (collected)</div><div class="value" style="font-size:1.25rem"><?= money($stats['revenue_today']) ?></div><div class="sub">Week <?= money($stats['revenue_week']) ?> · Month <?= money($stats['revenue_month']) ?></div></div>
  <div class="stat"><div class="label">Outstanding balances</div><div class="value" style="font-size:1.25rem"><?= money($stats['outstanding']) ?></div><div class="sub">Deposits due: <?= money($stats['deposits_due']) ?></div></div>
  <?php endif; ?>
</div>

<?php if ($isPhoto && $photo): ?>
<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Quotations awaiting client</div><div class="value"><?= $photo['quotes_waiting'] ?></div></div>
  <div class="stat"><div class="label">Awaiting deposit</div><div class="value"><?= $photo['awaiting_deposit'] ?></div></div>
  <div class="stat"><div class="label">In editing / production</div><div class="value"><?= $photo['editing'] ?></div></div>
  <div class="stat"><div class="label">New enquiries</div><div class="value"><?= $photo['pipeline']['New Enquiry'] ?? 0 ?></div><div class="sub"><a href="<?= url('/app/enquiries') ?>">Open pipeline →</a></div></div>
</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns: 2fr 1fr">
  <div>
    <div class="card">
      <div class="card-head"><h2>Today</h2><a href="<?= url('/app/calendar') ?>" class="small">Open calendar →</a></div>
      <?php if (!$today): ?><p class="empty">No <?= e(strtolower(term('bookings', 'bookings'))) ?> today.</p><?php else: ?>
      <div class="table-wrap"><table class="table">
        <?php foreach ($today as $b): ?>
          <tr><td class="nowrap"><strong><?= e(local($b['start_at'], 'g:i A')) ?></strong></td>
            <td><a href="<?= url('/app/bookings/' . $b['id']) ?>"><strong><?= e($b['customer_name']) ?></strong></a><br><span class="small muted"><?= e($b['services']) ?></span></td>
            <td><?php if ($b['staff_name']): ?><span class="tag" style="border-left:3px solid <?= e($b['staff_color']) ?>"><?= e($b['staff_name']) ?></span><?php endif; ?></td>
            <td><?= status_badge($b['status'], $wf) ?></td>
            <td class="right"><?= (float) $b['total'] > (float) $b['amount_paid'] ? '<span class="small text-danger">Due ' . money($b['total'] - $b['amount_paid']) . '</span>' : '<span class="small text-success">Paid</span>' ?></td></tr>
        <?php endforeach; ?>
      </table></div><?php endif; ?>
    </div>

    <?php if ($isPhoto && $photo): ?>
      <div class="card"><div class="card-head"><h2>Upcoming shoots & events</h2></div>
        <?php if (!$photo['upcoming']): ?><p class="empty">Nothing scheduled.</p><?php endif; ?>
        <ul class="list-plain"><?php foreach ($photo['upcoming'] as $b): ?>
          <li class="flex between"><span><strong><?= e(local($b['start_at'], 'D j M, g:i A')) ?></strong> · <a href="<?= url('/app/bookings/' . $b['id']) ?>"><?= e($b['customer_name']) ?></a> <span class="small muted"><?= e($b['event_type'] ?: '') ?> <?= e($b['venue'] ? '· ' . $b['venue'] : '') ?></span></span>
            <span><?= $b['staff_name'] ? '<span class="tag">' . e($b['staff_name']) . '</span>' : '<span class="tag text-danger">Unassigned</span>' ?> <?= status_badge($b['status'], $wf) ?></span></li>
        <?php endforeach; ?></ul></div>
      <div class="card"><div class="card-head"><h2>Delivery deadlines</h2><a class="small" href="<?= url('/app/deliverables') ?>">All deliverables →</a></div>
        <?php if (!$photo['deliverables']): ?><p class="empty">No open deliverables.</p><?php endif; ?>
        <table class="table"><?php foreach ($photo['deliverables'] as $d): ?>
          <tr><td><?= e($d['title']) ?><br><span class="small muted"><?= e($d['customer_name']) ?> · <?= e($d['reference']) ?></span></td><td><?= status_badge($d['status']) ?></td>
            <td class="right <?= $d['due_date'] && $d['due_date'] < today_local() ? 'text-danger' : '' ?>"><?= e($d['due_date'] ? nice_date($d['due_date']) : '–') ?></td></tr>
        <?php endforeach; ?></table></div>
    <?php endif; ?>
  </div>

  <div>
    <?php if ($isPhoto && $photo): ?>
      <div class="card"><h3>Enquiry → booking pipeline</h3>
        <?php $max = max(1, max($photo['pipeline'] ?: [1])); foreach ($photo['pipeline'] as $label => $n): ?>
          <div class="small flex between"><span><?= e($label) ?></span><strong><?= $n ?></strong></div><div class="bar mb" style="margin-bottom:.5rem"><span style="width:<?= round($n / $max * 100) ?>%"></span></div>
        <?php endforeach; ?>
        <?php if ($photo['tentative']): ?><h4 class="mt">Tentative date holds</h4><ul class="list-plain small"><?php foreach ($photo['tentative'] as $e): ?><li><?= e(nice_date($e['event_date'])) ?> · <a href="<?= url('/app/enquiries/' . $e['id']) ?>"><?= e($e['customer_name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="card"><h3><?= e(term('staff_plural', 'Staff')) ?> today</h3>
      <?php if (!$staffToday): ?><p class="small muted">No staff yet. <a href="<?= url('/app/staff/new') ?>">Add staff</a></p><?php endif; ?>
      <ul class="list-plain"><?php foreach ($staffToday as $s): ?>
        <li class="flex between"><span><span class="tag" style="border-left:3px solid <?= e($s['color']) ?>"><?= e($s['name']) ?></span><br><span class="small muted"><?= $s['on_leave'] ? icon('lock') . ' Blocked / leave' : e($s['shift'] ?: 'Business hours') ?></span></span><strong><?= (int) $s['n'] ?></strong></li>
      <?php endforeach; ?></ul></div>
    <div class="card"><h3>Popular <?= e(strtolower(term('services', 'services'))) ?> (90 days)</h3>
      <?php if (!$popular): ?><p class="small muted">No data yet.</p><?php endif; ?>
      <ul class="list-plain"><?php foreach ($popular as $p): ?><li class="flex between"><span><?= e($p['name']) ?></span><strong><?= (int) $p['n'] ?></strong></li><?php endforeach; ?></ul></div>
    <div class="card"><h3>Last 30 days</h3>
      <dl class="meta"><dt>Cancellations</dt><dd><?= $stats['cancel_30'] ?></dd><dt>No-shows</dt><dd><?= $stats['noshow_30'] ?></dd><dt>Repeat customers</dt><dd><?= $stats['repeat'] ?> of <?= $stats['customers'] ?></dd></dl></div>
    <?php if ($isPhoto && !empty($photo['by_package'])): ?>
      <div class="card"><h3>Revenue by package</h3><ul class="list-plain small"><?php foreach ($photo['by_package'] as $r): ?><li class="flex between"><span><?= e($r['name']) ?></span><strong><?= money($r['revenue']) ?></strong></li><?php endforeach; ?></ul>
        <h4 class="mt">By photographer</h4><ul class="list-plain small"><?php foreach ($photo['by_photographer'] as $r): ?><li class="flex between"><span><?= e($r['name']) ?></span><strong><?= money($r['revenue']) ?></strong></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
  </div>
</div>
<style>@media (max-width:1000px){.content .grid[style*="2fr 1fr"]{grid-template-columns:1fr!important}}</style>
