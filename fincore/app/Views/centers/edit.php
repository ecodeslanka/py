<?php use App\Controllers\CenterController; $v = fn($k) => e($c[$k] ?? ''); ?>
<div class="fc-page-head"><h1><?= e($title) ?></h1><span class="fc-sub">A center meets on a fixed day; its members are organised into small groups</span></div>
<form method="post" class="card" style="max-width:820px"><div class="card-body"><?= csrf_field() ?>
 <div class="row g-3">
  <div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="code" value="<?= $v('code') ?>" placeholder="Auto" maxlength="30"></div>
  <div class="col-md-5"><label class="form-label req">Center name</label><input class="form-control" name="name" value="<?= $v('name') ?>" required maxlength="150"></div>
  <div class="col-md-4"><label class="form-label">Village / area</label><input class="form-control" name="village" value="<?= $v('village') ?>"></div>
  <div class="col-12"><label class="form-label">Meeting place / address</label><input class="form-control" name="address" value="<?= $v('address') ?>"></div>
  <div class="col-md-4"><label class="form-label req">Branch</label><select class="form-select" name="branch_id" required><?= options($branches, $c['branch_id']) ?></select></div>
  <div class="col-md-4"><label class="form-label">Field / recovery officer</label><select class="form-select" name="officer_id"><?= options($officers, $c['officer_id'], true) ?></select></div>
  <div class="col-md-2"><label class="form-label">Meeting day</label><select class="form-select" name="meeting_day"><?= options(CenterController::DAYS, $c['meeting_day'], true, '—') ?></select></div>
  <div class="col-md-2"><label class="form-label">Time</label><input class="form-control" type="time" name="meeting_time" value="<?= e(substr((string)$c['meeting_time'], 0, 5)) ?>"></div>
  <div class="col-md-4"><label class="form-label">Center leader</label><input class="form-control" name="leader_name" value="<?= $v('leader_name') ?>"></div>
  <div class="col-md-4"><label class="form-label">Leader phone</label><input class="form-control" name="leader_phone" value="<?= $v('leader_phone') ?>"></div>
  <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><?= options(['active' => 'Active', 'inactive' => 'Inactive'], $c['status']) ?></select></div>
 </div>
 <div class="mt-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-check2"></i> <?= e(t('common.save')) ?></button><a class="btn btn-light" href="<?= $c['id'] ? url('centers/view', ['id' => $c['id']]) : url('centers') ?>"><?= e(t('common.cancel')) ?></a></div>
</div></form>
