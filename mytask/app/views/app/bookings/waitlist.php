<div class="page-head"><h1>Walk-ins & waitlist</h1><a class="btn btn-accent" href="<?= url('/app/bookings/new?walkin=1') ?>"><?= icon('user-plus') ?> Start walk-in now</a></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Queue</h3>
    <?php if (!$items): ?><p class="empty">Nobody waiting.</p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($items as $w): ?><li class="flex between"><span><strong><?= e($w['customer_name']) ?></strong> <?= status_badge($w['status']) ?><br><span class="small muted"><?= e($w['phone']) ?> · <?= e($w['service_name'] ?: 'Any service') ?> · <?= e($w['preferred_date'] ? nice_date($w['preferred_date']) : '') ?> <?= e($w['notes']) ?></span></span>
      <span class="flex"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>">
        <?php if ($w['status'] !== 'arrived'): ?><button class="btn btn-sm" name="status" value="arrived">Arrived</button><?php endif; ?>
        <button class="btn btn-sm btn-danger" name="status" value="removed">Remove</button></form>
        <a class="btn btn-sm btn-primary" href="<?= url('/app/bookings/new?customer_id=' . $w['customer_id'] . '&waitlist_id=' . $w['id']) ?>">Book</a></span></li><?php endforeach; ?></ul></div>
  <div class="card"><h3>Add to queue / waitlist</h3>
    <form method="post"><?= csrf_field() ?>
      <div class="form-grid"><label>Name<input name="customer_name" required></label><label>Mobile<input name="customer_phone"></label></div>
      <label>Service<select name="service_id"><option value="">Any</option><?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
      <label>Preferred date<input type="date" name="preferred_date" value="<?= today_local() ?>"></label>
      <label>Notes<input name="notes"></label>
      <label class="check"><input type="checkbox" name="arrived" value="1" checked> Customer is here now (mark arrival)</label>
      <button class="btn btn-primary">Add</button></form></div>
</div>
