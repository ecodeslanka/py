<?php use App\Controllers\CenterController; $qs = $_GET; ?>
<div class="fc-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
 <div><h1><?= e(t('menu.centers')) ?></h1><span class="fc-sub">Centers (kendras) hold customer groups; members' loans are collected together at the center meeting</span></div>
 <div class="d-flex gap-1 flex-wrap">
  <?php if (can('centers.collect') && can('payments.create')): ?><a class="btn btn-sm btn-success" href="<?= url('centers/collect') ?>"><i class="bi bi-collection"></i> <?= e(t('menu.center_collect')) ?></a><?php endif; ?>
  <a class="btn btn-sm btn-light" href="<?= url('centers/meetings') ?>"><i class="bi bi-calendar-day"></i> <?= e(t('menu.center_meetings')) ?></a>
  <?php if (can('reports.export')): $qs['export'] = 'csv'; ?><a class="btn btn-sm btn-light" href="index.php?<?= e(http_build_query($qs)) ?>"><i class="bi bi-download"></i> CSV</a><?php endif; ?>
  <?php if (can('centers.manage')): ?><a class="btn btn-sm btn-primary" href="<?= url('centers/edit') ?>"><i class="bi bi-plus-lg"></i> New center</a><?php endif; ?>
 </div>
</div>
<form class="filter-bar row g-2" method="get"><input type="hidden" name="r" value="centers">
 <div class="col-md-3"><input class="form-control form-control-sm" name="q" value="<?= e(get('q')) ?>" placeholder="Code, name or village"></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="branch"><?= options($branches, get('branch'), true, 'All branches') ?></select></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="officer"><?= options($officers, get('officer'), true, 'All officers') ?></select></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="day"><?= options(CenterController::DAYS, get('day'), true, 'Any meeting day') ?></select></div>
 <div class="col-md-1"><select class="form-select form-select-sm" name="status"><?= options(['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'], $status) ?></select></div>
 <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><?= e(t('common.filter')) ?></button></div>
</form>
<div class="card"><div class="table-wrap"><table class="table table-hover table-sm align-middle"><thead><tr><th>Center</th><th>Branch</th><th>Officer</th><th>Meeting</th><th class="num">Groups</th><th class="num">Members</th><th class="num">Active loans</th><th class="num">Outstanding</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
 <td><a class="fw-semibold" href="<?= url('centers/view', ['id' => $r['id']]) ?>"><?= e($r['name']) ?></a><div class="small text-muted"><?= e($r['code']) ?><?= $r['village'] ? ' · ' . e($r['village']) : '' ?></div></td>
 <td><?= e($r['branch_name']) ?></td><td><?= e($r['officer_name']) ?></td>
 <td><?= e(CenterController::DAYS[(int)$r['meeting_day']] ?? '—') ?> <?= $r['meeting_time'] ? e(substr($r['meeting_time'], 0, 5)) : '' ?></td>
 <td class="num"><?= (int)$r['groups_count'] ?></td><td class="num"><?= (int)$r['members'] ?></td><td class="num"><?= (int)$r['active_loans'] ?></td><td class="num"><?= money($r['outstanding']) ?></td>
 <td><?= status_badge($r['status']) ?></td>
 <td class="text-end"><?php if (can('centers.collect') && can('payments.create') && $r['status'] === 'active'): ?><a class="btn btn-sm btn-success py-0" href="<?= url('centers/collect', ['id' => $r['id']]) ?>">Collect</a><?php endif; ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="10" class="text-muted"><?= e(t('common.no_records')) ?><?php if (can('centers.manage')): ?> · <a href="<?= url('centers/edit') ?>">Create the first center</a><?php endif; ?></td></tr><?php endif; ?>
</tbody></table></div></div>
