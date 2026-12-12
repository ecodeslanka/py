<?php $t = current_tenant(); $wf = workflow(); $tz = new DateTimeZone($t['timezone']); $prev = (clone $start)->modify('-' . $days . ' days')->format('Y-m-d'); $next = (clone $start)->modify('+' . $days . ' days')->format('Y-m-d'); $nb = AvailabilityService::nonBlockingStatuses($t); ?>
<div class="page-head"><h1>Calendar</h1>
  <div class="flex">
    <a class="btn btn-sm" href="?<?= e(http_build_query(array_merge($_GET, ['date' => $prev]))) ?>">←</a>
    <a class="btn btn-sm" href="?<?= e(http_build_query(array_merge($_GET, ['date' => today_local()]))) ?>">Today</a>
    <a class="btn btn-sm" href="?<?= e(http_build_query(array_merge($_GET, ['date' => $next]))) ?>">→</a>
    <a class="btn btn-sm <?= $view === 'day' ? 'btn-primary' : '' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['view' => 'day']))) ?>">Day</a>
    <a class="btn btn-sm <?= $view === 'week' ? 'btn-primary' : '' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['view' => 'week']))) ?>">Week</a>
    <?php if ($staff && can('bookings.view')): ?><form class="inline"><input type="hidden" name="view" value="<?= e($view) ?>"><input type="hidden" name="date" value="<?= e($date) ?>"><select name="staff_id" onchange="this.form.submit()" style="margin:0;padding:.3rem"><option value="">All <?= e(strtolower(term('staff_plural', 'staff'))) ?></option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= selected(input('staff_id'), $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></form><?php endif; ?>
    <?php if (can('availability.edit')): ?><a class="btn btn-sm" href="<?= url('/app/blocks') ?>"><?= icon('lock') ?> Block time</a><?php endif; ?>
  </div></div>
<?php if ($view === 'day' && $staff && !input('staff_id') && can('bookings.view')): /* staff columns for the day */ $cols = array_merge($staff, [['id' => 0, 'name' => 'Unassigned', 'color' => '#94a3b8']]); ?>
  <h3><?= e($start->format('l, j F Y')) ?></h3>
  <div class="cal" style="grid-template-columns:repeat(<?= count($cols) ?>, minmax(150px,1fr));overflow-x:auto">
    <?php foreach ($cols as $c): ?><div class="cal-head" style="border-bottom:3px solid <?= e($c['color']) ?>"><?= e($c['name']) ?></div><?php endforeach; ?>
    <?php foreach ($cols as $c): ?><div class="cal-col">
      <?php foreach ($blocks as $bl): if ((int) $bl['staff_id'] !== (int) $c['id'] && $bl['staff_id'] !== null) continue; ?><div class="cal-ev block"><?= e(local($bl['start_at'], 'g:i A')) ?>–<?= e(local($bl['end_at'], 'g:i A')) ?> <?= icon('lock') ?> <?= e($bl['reason'] ?: $bl['type']) ?></div><?php endforeach; ?>
      <?php foreach ($bookings as $b): if ((int) $b['staff_id'] !== (int) $c['id']) continue; ?>
        <a class="cal-ev <?= in_array($b['status'], $nb, true) ? 'cancelled' : '' ?>" style="--c:<?= e($b['color'] ?: '#0b2d6b') ?>" href="<?= url('/app/bookings/' . $b['id']) ?>"><strong><?= e(local($b['start_at'], 'g:i')) ?>–<?= e(local($b['end_at'], 'g:i A')) ?></strong> <?= e($b['customer_name']) ?><br><span class="muted"><?= e($b['services']) ?></span> <?= status_badge($b['status'], $wf) ?></a>
      <?php endforeach; ?></div><?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="cal" style="grid-template-columns:repeat(<?= $days ?>, minmax(130px,1fr));overflow-x:auto">
    <?php for ($i = 0; $i < $days; $i++): $d = (clone $start)->modify("+$i days"); ?><div class="cal-head <?= $d->format('Y-m-d') === today_local() ? 'today' : '' ?>"><a href="?view=day&date=<?= $d->format('Y-m-d') ?>"><?= $d->format('D j M') ?></a></div><?php endfor; ?>
    <?php for ($i = 0; $i < $days; $i++): $d = (clone $start)->modify("+$i days"); $ds = $d->getTimestamp(); $de = $ds + 86400; ?>
      <div class="cal-col">
        <?php foreach ($blocks as $bl): if (strtotime($bl['start_at'] . ' UTC') >= $de || strtotime($bl['end_at'] . ' UTC') <= $ds) continue; ?><div class="cal-ev block"><?= icon('lock') ?> <?= e($bl['staff_name'] ?: 'All') ?> · <?= e($bl['reason'] ?: $bl['type']) ?></div><?php endforeach; ?>
        <?php foreach ($bookings as $b): if (strtotime($b['start_at'] . ' UTC') >= $de || strtotime($b['end_at'] . ' UTC') <= $ds) continue; ?>
          <a class="cal-ev <?= in_array($b['status'], $nb, true) ? 'cancelled' : '' ?>" style="--c:<?= e($b['color'] ?: '#0b2d6b') ?>" href="<?= url('/app/bookings/' . $b['id']) ?>"><strong><?= e(local($b['start_at'], 'g:i A')) ?></strong> <?= e($b['customer_name']) ?><br><span class="muted"><?= e(mb_strimwidth((string) $b['services'], 0, 40, '…')) ?><?= $b['staff_name'] ? ' · ' . e($b['staff_name']) : '' ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
<?php endif; ?>
