<div class="fc-page-head d-flex justify-content-between flex-wrap gap-2"><div><h1>Recovery case · <?= e($l['loan_no']) ?> <?= status_badge($c['status']) ?></h1><span class="fc-sub"><?= e($l['full_name']) ?> · <?= e($l['customer_no']) ?> · opened <?= e($c['opened_at']) ?></span></div>
 <div class="d-flex gap-1"><a class="btn btn-sm btn-light" href="<?= url('loans/view', ['id' => $l['id']]) ?>">Loan</a><?php if (can('payments.create') && in_array($l['status'], ['active', 'written_off'], true)): ?><a class="btn btn-sm btn-success" href="<?= url('loans/pay', ['id' => $l['id']]) ?>">Receive payment</a><?php endif; ?></div></div>
<div class="row g-2 mb-3">
 <div class="col-6 col-md-3"><div class="kpi k-red"><div class="kpi-label">Arrears</div><div class="kpi-value"><?= money($pos['arrears']) ?></div><div class="kpi-sub"><?= (int)$pos['days_overdue'] ?> days · <?= (int)$pos['overdue_count'] ?> instalments</div></div></div>
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Total outstanding</div><div class="kpi-value"><?= money($pos['total']) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi k-orange"><div class="kpi-label">Penalties</div><div class="kpi-value"><?= money($pos['penalty']) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Loan status</div><div class="kpi-value"><?= status_badge($l['status']) ?></div></div></div>
</div>
<div class="row g-3">
 <div class="col-lg-8">
  <?php if (can('recovery.manage')): ?><div class="card mb-3"><div class="card-header">Log follow-up</div><div class="card-body"><form class="row g-2" method="post" action="<?= url('recovery/action', ['loan_id' => $l['id']]) ?>"><?= csrf_field() ?>
   <div class="col-md-3"><select class="form-select form-select-sm" name="action_type"><?= options(['call' => 'Phone call', 'visit' => 'Visit', 'sms' => 'SMS', 'letter' => 'Letter / notice', 'legal' => 'Legal action', 'other' => 'Other']) ?></select></div>
   <div class="col-md-9"><input class="form-control form-control-sm" name="outcome" required placeholder="Outcome / customer response"></div>
   <div class="col-md-4"><label class="small">Promise-to-pay date</label><input class="form-control form-control-sm" type="date" name="ptp_date" min="<?= today() ?>"></div>
   <div class="col-md-4"><label class="small">Promised amount</label><input class="form-control form-control-sm" name="ptp_amount" inputmode="decimal"></div>
   <div class="col-md-4"><label class="small">Next follow-up</label><input class="form-control form-control-sm" type="date" name="next_followup"></div>
   <div class="col-12"><button class="btn btn-sm btn-primary">Save follow-up</button></div></form></div></div><?php endif; ?>
  <div class="card mb-3"><div class="card-header">Follow-up history</div><div class="table-wrap"><table class="table table-sm"><thead><tr><th>Date</th><th>Action</th><th>Outcome</th><th>PTP</th><th>By</th></tr></thead><tbody>
  <?php foreach ($actions as $a): ?><tr><td class="text-nowrap"><?= e($a['created_at']) ?></td><td><?= e(ucfirst($a['action_type'])) ?></td><td><?= e($a['outcome']) ?></td><td class="text-nowrap"><?= $a['ptp_date'] ? e($a['ptp_date']) . ' · ' . money($a['ptp_amount']) . ' ' . status_badge($a['ptp_status']) : '' ?></td><td class="small"><?= e($a['by_name']) ?></td></tr><?php endforeach; ?>
  <?php if (!$actions): ?><tr><td colspan="5" class="text-muted">No follow-ups yet.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card"><div class="card-header">Field visits</div><div class="table-wrap"><table class="table table-sm"><thead><tr><th>Date</th><th>Outcome</th><th>Note</th><th>Location</th><th>Officer</th></tr></thead><tbody>
  <?php foreach ($visits as $v): ?><tr><td><?= e($v['visit_date']) ?></td><td><?= status_badge($v['outcome']) ?></td><td><?= e($v['note']) ?></td><td class="small"><?= $v['lat'] ? '<a target="_blank" rel="noopener" href="https://maps.google.com/?q=' . e($v['lat']) . ',' . e($v['lng']) . '">map</a>' : '' ?></td><td class="small"><?= e($v['by_name']) ?></td></tr><?php endforeach; ?>
  <?php if (!$visits): ?><tr><td colspan="5" class="text-muted">No field visits recorded.</td></tr><?php endif; ?></tbody></table></div></div>
 </div>
 <div class="col-lg-4">
  <div class="card mb-3"><div class="card-header">Contact</div><div class="card-body small">
   <div><strong><?= e($l['full_name']) ?></strong> · <?= e($l['nic']) ?></div>
   <div><i class="bi bi-telephone"></i> <a href="tel:<?= e($l['mobile']) ?>"><?= e($l['mobile']) ?></a> <?= $l['mobile2'] ? ' / ' . e($l['mobile2']) : '' ?></div>
   <div><i class="bi bi-geo-alt"></i> <?= e($l['curr_address']) ?></div><div>Employer: <?= e($l['employer']) ?></div>
   <div>Emergency: <?= e($l['emergency_name']) ?> <?= e($l['emergency_phone']) ?></div>
   <?php foreach ($guarantors as $g): ?><div class="mt-1">Guarantor: <?= e($g['full_name']) ?> (<?= e($g['relationship']) ?>) <a href="tel:<?= e($g['mobile']) ?>"><?= e($g['mobile']) ?></a></div><?php endforeach; ?>
  </div></div>
  <?php if (can('recovery.manage')): ?><div class="card"><div class="card-header">Case management</div><div class="card-body"><form method="post" action="<?= url('recovery/update') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
   <label class="form-label">Status</label><select class="form-select form-select-sm mb-2" name="status"><?= options(['open' => 'Open', 'dispute' => 'Dispute', 'hardship' => 'Hardship', 'escalated' => 'Escalated', 'legal' => 'Legal', 'closed' => 'Closed'], $c['status']) ?></select>
   <label class="form-label">Priority</label><select class="form-select form-select-sm mb-2" name="priority"><?= options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'], $c['priority']) ?></select>
   <label class="form-label">Assigned to</label><select class="form-select form-select-sm mb-2" name="assigned_to"><?= options($officers, $c['assigned_to'], true) ?></select>
   <label class="form-label">Next follow-up</label><input class="form-control form-control-sm mb-2" type="date" name="next_followup" value="<?= e($c['next_followup']) ?>">
   <label class="form-label">Case notes</label><textarea class="form-control form-control-sm mb-2" name="notes" rows="4"><?= e($c['notes']) ?></textarea>
   <?php $pend = array_filter($actions, fn($a) => $a['ptp_status'] === 'pending'); if ($pend): $a = reset($pend); ?>
   <label class="form-label">Promise of <?= e($a['ptp_date']) ?> (<?= money($a['ptp_amount']) ?>)</label><input type="hidden" name="ptp_action_id" value="<?= (int)$a['id'] ?>"><select class="form-select form-select-sm mb-2" name="ptp_status"><?= options(['pending' => 'Pending', 'kept' => 'Kept', 'broken' => 'Broken'], 'pending') ?></select><?php endif; ?>
   <button class="btn btn-primary btn-sm">Update case</button></form></div></div><?php endif; ?>
 </div>
</div>
