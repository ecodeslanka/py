<div class="page-head"><h1>Plan & billing</h1></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Current plan</h3>
    <?php if ($sub): ?><p style="font-size:1.3rem"><strong><?= e($sub['plan_name']) ?></strong> <span class="badge"><?= e(str_replace('_', ' ', $sub['status'])) ?></span></p>
      <p><?= $sub['status'] === 'trial' ? 'Trial ends ' . e(nice_date($sub['trial_ends_at'])) . ' (' . (int) $trialLeft . ' days left)' : ($sub['current_period_end'] ? 'Current period ends ' . e(nice_date($sub['current_period_end'])) : ($sub['billing_cycle'] === 'onetime' ? 'One-time licence' : '')) ?>
        <?php if ((float) $sub['price'] > 0): ?><br><?= money($sub['price'], $sub['currency']) ?> / <?= e($sub['billing_cycle']) ?><?php endif; ?></p>
    <?php else: ?><p>No active plan.</p><?php endif; ?>
    <?php if (current_tenant()['status'] === 'read_only'): ?><div class="alert alert-warn">Your account is read-only. Your data is safe – choose a plan to continue taking bookings.</div><?php endif; ?></div>
  <div class="card"><h3>Usage</h3><table class="table small"><?php foreach ($usage as $k => [$l, $used, $lim]): ?><tr><td><?= e($l) ?></td><td class="right"><?= $used ?> / <?= $lim === null ? '∞' : $lim ?></td>
    <td style="width:35%"><?php if ($lim): ?><div class="bar"><span style="width:<?= min(100, round($used / max(1, $lim) * 100)) ?>%"></span></div><?php endif; ?></td></tr><?php endforeach; ?></table></div>
</div>
<h2>Change plan</h2>
<div class="grid grid-4"><?php foreach ($plans as $p): if ($p['code'] === 'trial') continue; $cur = $sub && (int) $sub['plan_id'] === (int) $p['id']; ?>
  <div class="card price-card <?= $cur ? 'featured' : '' ?>"><h3><?= e($p['name']) ?></h3><p class="small muted"><?= e($p['description']) ?></p>
    <?php if ((float) $p['monthly_price'] > 0): ?><p><strong><?= money($p['monthly_price'], $p['currency']) ?></strong>/month<br><span class="small"><?= money($p['annual_price'], $p['currency']) ?>/year</span></p><?php elseif ((float) $p['onetime_price'] > 0): ?><p><strong><?= money($p['onetime_price'], $p['currency']) ?></strong> one-time</p><?php else: ?><p><strong>Custom pricing</strong></p><?php endif; ?>
    <?php if ((float) $p['setup_fee'] > 0): ?><p class="small">+ <?= money($p['setup_fee'], $p['currency']) ?> setup</p><?php endif; ?>
    <?php if (can('billing')): ?><form method="post" action="<?= url('/app/billing/request') ?>"><?= csrf_field() ?><input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
      <select name="cycle"><?php if ((float) $p['monthly_price'] > 0): ?><option value="monthly">Monthly</option><option value="annual">Annual</option><?php endif; ?><?php if ((float) $p['onetime_price'] > 0): ?><option value="onetime">One-time licence</option><?php endif; ?><?php if ((float) $p['monthly_price'] <= 0 && (float) $p['onetime_price'] <= 0): ?><option value="monthly">Request a quote</option><?php endif; ?></select>
      <button class="btn btn-block <?= $cur ? '' : 'btn-primary' ?>" data-confirm="Switch to <?= e($p['name']) ?>? An invoice will be raised."><?= $cur ? 'Renew / change cycle' : 'Choose' ?></button></form><?php endif; ?></div>
<?php endforeach; ?></div>
<div class="card mt"><h3>Invoices</h3><table class="table"><tr><th>Number</th><th>Type</th><th>Date</th><th>Due</th><th>Status</th><th class="right">Total</th><th></th></tr>
  <?php foreach ($invoices as $i): ?><tr><td><a href="<?= url('/app/billing/invoice/' . $i['id']) ?>" target="_blank"><?= e($i['number']) ?></a></td><td><?= e(str_replace('_', ' ', $i['type'])) ?></td><td><?= e(nice_date($i['created_at'])) ?></td><td><?= e($i['due_date']) ?></td><td><span class="badge"><?= e($i['status']) ?></span></td><td class="right"><?= money($i['total'], $i['currency']) ?></td>
    <td><?php if (in_array($i['status'], ['open', 'overdue'], true) && can('billing')): ?><form method="post" action="<?= url('/app/billing/request') ?>" class="flex" style="flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="action" value="reference"><input type="hidden" name="invoice_id" value="<?= $i['id'] ?>"><input name="reference" placeholder="Bank transfer ref." style="margin:0;width:150px" required><button class="btn btn-sm">Submit</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$invoices): ?><tr><td colspan="7" class="empty">No invoices.</td></tr><?php endif; ?></table>
  <?php if ($bank): ?><div class="summary-box small mt"><strong>How to pay:</strong><br><?= nl2br(e($bank)) ?></div><?php endif; ?></div>
