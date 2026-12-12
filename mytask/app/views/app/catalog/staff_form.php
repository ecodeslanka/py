<?php $v = fn($k, $d = '') => e($s[$k] ?? $d); $bh = []; foreach ($hours as $h) $bh[(int) $h['weekday']][] = $h; ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/app/staff') ?>">Back</a></div>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Profile</h3><div class="form-grid">
    <label>Name<input name="name" value="<?= $v('name') ?>" required></label><label>Role / title<input name="role_title" value="<?= $v('role_title') ?>" placeholder="<?= e(term('staff', 'Stylist')) ?>"></label>
    <label>Email<input type="email" name="email" value="<?= $v('email') ?>"></label><label>Phone<input name="phone" value="<?= $v('phone') ?>"></label>
    <label>Calendar colour<input type="color" name="color" value="<?= $v('color', '#16a34a') ?>"></label><label>Commission %<input type="number" step="0.01" name="commission_pct" value="<?= $v('commission_pct', '0') ?>"></label>
    <label>Photo<input type="file" name="photo" accept="image/*"></label><label>Display order<input type="number" name="display_order" value="<?= $v('display_order', '0') ?>"></label>
    <?php if ($branches): ?><label>Branch<select name="branch_id"><option value="">All</option><?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>" <?= selected($s['branch_id'] ?? '', $b['id']) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <label class="span-2">Short bio<textarea name="bio"><?= $v('bio') ?></textarea></label>
    <div class="span-2"><label class="check"><input type="checkbox" name="is_active" value="1" <?= checked($s['is_active'] ?? 1) ?>> Active</label>
      <label class="check"><input type="checkbox" name="is_bookable" value="1" <?= checked($s['is_bookable'] ?? 1) ?>> Can be booked</label>
      <label class="check"><input type="checkbox" name="is_public" value="1" <?= checked($s['is_public'] ?? 1) ?>> Show on public profile</label>
      <?php if (can('team') && empty($s['user_id'])): ?><label class="check"><input type="checkbox" name="create_login" value="1"> Invite a login so they can see their own schedule (uses the email above)</label><?php endif; ?></div>
  </div></div>
  <div>
    <div class="card"><h3>Services they perform</h3><div class="checks">
      <?php foreach ($services as $sv): ?><label class="check"><input type="checkbox" name="service_ids[]" value="<?= $sv['id'] ?>" <?= checked($assigned === null || in_array((int) $sv['id'], $assigned, true)) ?>> <?= e($sv['name']) ?></label><?php endforeach; ?></div></div>
    <div class="card"><h3>Working hours</h3>
      <p class="small muted">Use the second range for split shifts – the gap is treated as a break. Leave a day empty for a day off. Leave the whole table empty to follow business hours. Use <a href="<?= url('/app/blocks') ?>">Block time</a> for leave.</p>
      <table class="table"><?php foreach (weekdays() as $d => $name): $r = $sched[$d] ?? ($s ? [] : ($bh[$d] ?? [])); ?>
        <tr><td><strong><?= $name ?></strong></td><?php for ($i = 0; $i < 2; $i++): $x = $r[$i] ?? null; ?>
          <td><div class="flex" style="gap:.2rem;flex-wrap:nowrap"><input type="time" name="sched[<?= $d ?>][<?= $i ?>][start]" value="<?= e($x ? substr($x['start_time'] ?? $x['open_time'], 0, 5) : '') ?>" style="margin:0"><input type="time" name="sched[<?= $d ?>][<?= $i ?>][end]" value="<?= e($x ? substr($x['end_time'] ?? $x['close_time'], 0, 5) : '') ?>" style="margin:0"></div></td><?php endfor; ?></tr>
      <?php endforeach; ?></table></div>
  </div>
</div>
<button class="btn btn-primary btn-lg">Save</button>
</form>
