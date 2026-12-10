<div class="fc-page-head"><h1>Reschedule / restructure</h1><span class="fc-sub"><a href="<?= url('loans/view', ['id' => $l['id']]) ?>"><?= e($l['loan_no']) ?></a> · <?= e($l['full_name']) ?></span></div>
<div class="row g-3"><div class="col-lg-5"><div class="card"><div class="card-body">
 <p class="small">Outstanding principal <strong><?= money($pos['principal']) ?></strong> will be scheduled on the new terms from today. Overdue interest, fees and penalties (<?= money($pos['arrears'] - 0) ?> arrears incl. principal) are carried into the first new instalment. The current schedule is preserved as a historical version.</p>
 <form method="post" data-confirm="Create a new schedule version for this loan?"><?= csrf_field() ?>
  <div class="row g-2">
   <div class="col-4"><label class="form-label">Instalments</label><input class="form-control" type="number" min="1" name="term" required value="<?= (int)$l['term'] ?>"></div>
   <div class="col-4"><label class="form-label">Frequency</label><select class="form-select" name="frequency"><?= options(['daily' => t('freq.daily'), 'weekly' => t('freq.weekly'), 'fortnightly' => t('freq.fortnightly'), 'monthly' => t('freq.monthly')], $l['frequency']) ?></select></div>
   <div class="col-4"><label class="form-label">Rate %</label><input class="form-control" name="rate" required value="<?= e((float)$l['interest_rate']) ?>"></div>
   <div class="col-6"><label class="form-label">Method</label><select class="form-select" name="method"><?= options(['flat' => 'Flat', 'reducing' => 'Reducing balance'], $l['interest_method']) ?></select></div>
   <div class="col-12"><label class="form-label req">Reason & approval reference</label><textarea class="form-control" name="reason" required rows="2"></textarea></div>
  </div><button class="btn btn-primary mt-3">Create new schedule version</button></form>
</div></div></div></div>
