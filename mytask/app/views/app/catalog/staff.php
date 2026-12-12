<div class="page-head"><h1><?= e(term('staff_plural', 'Staff')) ?></h1>
  <div class="flex"><span class="small muted"><?= $usage ?><?= $limit !== null ? ' / ' . $limit : '' ?> used</span><?php if (can('staff.create')): ?><a class="btn btn-primary" href="<?= url('/app/staff/new') ?>">+ Add <?= e(strtolower(term('staff', 'staff'))) ?></a><?php endif; ?></div></div>
<div class="grid grid-3">
<?php foreach ($staff as $s): ?>
  <div class="card" style="border-top:4px solid <?= e($s['color']) ?>">
    <div class="flex"><?php if ($s['photo_media_id']): ?><img src="<?= e(MediaService::url((int) $s['photo_media_id'])) ?>" style="width:48px;height:48px;border-radius:50%;object-fit:cover" alt=""><?php else: ?><span class="avatar" style="width:48px;height:48px"><?= e(mb_substr($s['name'], 0, 1)) ?></span><?php endif; ?>
      <div><strong><?= e($s['name']) ?></strong><div class="small muted"><?= e($s['role_title']) ?></div></div></div>
    <p class="small mt"><?= (int) $s['svc'] ?> services · works <?= $s['days'] ? e(implode(', ', array_map(fn($d) => weekdays()[(int) $d], explode(',', $s['days'])))) : 'business hours' ?>
      <?= $s['login_email'] ? '<br>' . icon('lock') . ' Login: ' . e($s['login_email']) : '' ?><?= !$s['is_active'] ? '<br><span class="badge">inactive</span>' : '' ?><?= !$s['is_bookable'] ? ' <span class="tag">not bookable</span>' : '' ?></p>
    <div class="flex"><?php if (can('staff.edit')): ?><a class="btn btn-sm" href="<?= url('/app/staff/' . $s['id'] . '/edit') ?>">Edit schedule & services</a><?php endif; ?>
      <a class="btn btn-sm" href="<?= url('/app/calendar?view=week&staff_id=' . $s['id']) ?>">Calendar</a>
      <?php if (can('staff.delete')): ?><form method="post" action="<?= url('/app/staff/' . $s['id'] . '/delete') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Remove <?= e($s['name']) ?>?"><?= icon('x') ?></button></form><?php endif; ?></div>
  </div>
<?php endforeach; ?>
<?php if (!$staff): ?><div class="card empty">No <?= e(strtolower(term('staff_plural', 'staff'))) ?> yet.</div><?php endif; ?>
</div>
