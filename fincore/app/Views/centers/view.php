<?php
if (!function_exists('self_members_table')) {
function self_members_table(array $gm, array $c, array $groupOpts, bool $canManage): string
{
    ob_start(); ?>
   <div class="table-wrap"><table class="table table-sm mb-0 align-middle"><tbody>
   <?php foreach ($gm as $m): ?><tr><td><a href="<?= url('customers/view', ['id' => $m['id']]) ?>"><?= e($m['full_name']) ?></a><div class="small text-muted"><?= e($m['customer_no']) ?> · <?= e($m['nic']) ?> · <?= e($m['mobile']) ?></div></td>
    <td class="small"><?= (int)$m['active_loans'] ?> active loan(s)</td><td><?= $m['status'] !== 'active' ? status_badge($m['status']) : '' ?></td>
    <td class="text-end"><?php if ($canManage): ?>
     <form method="post" action="<?= url('centers/member') ?>" class="d-inline-flex gap-1"><?= csrf_field() ?><input type="hidden" name="center_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="customer_id" value="<?= (int)$m['id'] ?>">
      <select class="form-select form-select-sm" name="group_id" style="width:auto"><?= options($groupOpts, $m['group_id'], true, 'No group') ?></select>
      <button class="btn btn-sm btn-light" name="do" value="move" title="Move to group"><i class="bi bi-arrow-left-right"></i></button>
      <button class="btn btn-sm btn-light text-danger" name="do" value="remove" title="Remove from center" onclick="return confirm('Remove this member from the center?')"><i class="bi bi-x-lg"></i></button>
     </form><?php endif; ?></td></tr><?php endforeach; ?>
   <?php if (!$gm): ?><tr><td class="text-muted small">No members yet.</td></tr><?php endif; ?>
   </tbody></table></div>
<?php return (string)ob_get_clean();
}
}
?>
<?php use App\Controllers\CenterController; $T = $sheet['totals'];
$groupOpts = []; foreach ($groups as $g) { if ($g['status'] === 'active') $groupOpts[$g['id']] = $g['code'] . ' · ' . $g['name']; }
$byGroup = []; foreach ($members as $m) { $byGroup[(int)$m['group_id']][] = $m; }
$canManage = can('centers.manage') && $c['status'] === 'active';
?>
<div class="fc-page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
 <div><h1><?= e($c['name']) ?> <?= status_badge($c['status']) ?></h1>
  <span class="fc-sub"><?= e($c['code']) ?> · <?= e($c['village']) ?> · <?= e($c['branch_name']) ?> · <?= e(CenterController::DAYS[(int)$c['meeting_day']] ?? 'No meeting day') ?> <?= e(substr((string)$c['meeting_time'], 0, 5)) ?> · Officer: <?= e($c['officer_name'] ?: '—') ?></span></div>
 <div class="d-flex gap-1 flex-wrap">
  <?php if (can('centers.collect') && can('payments.create') && $c['status'] === 'active'): ?><a class="btn btn-success" href="<?= url('centers/collect', ['id' => $c['id']]) ?>"><i class="bi bi-collection"></i> Collect this center</a><?php endif; ?>
  <a class="btn btn-light" href="<?= url('centers/sheet', ['id' => $c['id']]) ?>"><i class="bi bi-printer"></i> Meeting sheet</a>
  <?php if (can('centers.manage')): ?><a class="btn btn-light" href="<?= url('centers/edit', ['id' => $c['id']]) ?>"><i class="bi bi-pencil"></i> Edit</a><?php endif; ?>
 </div>
</div>
<div class="row g-2 mb-3">
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Members / groups</div><div class="kpi-value"><?= count($members) ?> / <?= count($groupOpts) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Active loans</div><div class="kpi-value"><?= (int)$T['loans'] ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi k-orange"><div class="kpi-label">Due this meeting</div><div class="kpi-value"><?= money($T['suggested']) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi k-red"><div class="kpi-label">Arrears</div><div class="kpi-value"><?= money($T['arrears']) ?></div></div></div>
</div>
<div class="row g-3">
 <div class="col-xl-8">
  <?php foreach ($groups as $g): $gm = $byGroup[(int)$g['id']] ?? []; ?>
  <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div><strong><?= e($g['code']) ?> · <?= e($g['name']) ?></strong> <?= $g['status'] !== 'active' ? status_badge($g['status']) : '' ?> <span class="text-muted small"><?= count($gm) ?> member(s)<?= $g['leader_name'] ? ' · Leader: ' . e($g['leader_name']) : '' ?></span></div>
    <?php if ($canManage): ?><button class="btn btn-sm btn-light py-0" type="button" data-bs-toggle="collapse" data-bs-target="#ge<?= (int)$g['id'] ?>"><i class="bi bi-pencil"></i></button><?php endif; ?>
   </div>
   <?php if ($canManage): ?><div class="collapse" id="ge<?= (int)$g['id'] ?>"><form method="post" action="<?= url('centers/group') ?>" class="card-body border-bottom row g-2"><?= csrf_field() ?><input type="hidden" name="center_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="group_id" value="<?= (int)$g['id'] ?>">
    <div class="col-md-4"><input class="form-control form-control-sm" name="name" value="<?= e($g['name']) ?>"></div>
    <div class="col-md-4"><select class="form-select form-select-sm" name="leader_customer_id"><option value="">Leader: none</option><?php foreach ($gm as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)$g['leader_customer_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><select class="form-select form-select-sm" name="status"><?= options(['active' => 'Active', 'inactive' => 'Inactive'], $g['status']) ?></select></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Save</button></div></form></div><?php endif; ?>
   <?= self_members_table($gm, $c, $groupOpts, $canManage) ?>
  </div>
  <?php endforeach; ?>
  <?php if (!empty($byGroup[0])): ?><div class="card mb-3"><div class="card-header"><strong>Not in a group</strong> <span class="text-muted small"><?= count($byGroup[0]) ?> member(s)</span></div><?= self_members_table($byGroup[0], $c, $groupOpts, $canManage) ?></div><?php endif; ?>
 </div>
 <div class="col-xl-4">
  <?php if ($canManage): ?>
  <div class="card mb-3"><div class="card-header"><i class="bi bi-person-plus"></i> Add member</div><div class="card-body"><form method="post" action="<?= url('centers/member') ?>"><?= csrf_field() ?><input type="hidden" name="center_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="do" value="add">
   <input class="form-control mb-2" name="customer" placeholder="Customer no, NIC or mobile" required>
   <select class="form-select mb-2" name="group_id"><?= options($groupOpts, null, true, '-- Group --') ?></select>
   <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="move" value="1" id="mv"><label class="form-check-label small" for="mv">Move from another center if already a member</label></div>
   <button class="btn btn-primary w-100">Add to center</button>
   <p class="small text-muted mt-2 mb-0">New customers can also be registered straight into this center from <a href="<?= url('customers/new', ['center_id' => $c['id']]) ?>">Register customer</a>.</p>
  </form></div></div>
  <div class="card mb-3"><div class="card-header"><i class="bi bi-people"></i> New group</div><div class="card-body"><form method="post" action="<?= url('centers/group') ?>" class="row g-2"><?= csrf_field() ?><input type="hidden" name="center_id" value="<?= (int)$c['id'] ?>">
   <div class="col-4"><input class="form-control" name="code" placeholder="Code"></div><div class="col-8"><input class="form-control" name="name" placeholder="Group name"></div>
   <div class="col-12"><button class="btn btn-outline-primary w-100">Add group</button></div></form></div></div>
  <?php endif; ?>
  <div class="card mb-3"><div class="card-header">Recent center collections</div><ul class="list-group list-group-flush">
   <?php foreach ($batches as $b): ?><a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= url('centers/batch', ['id' => $b['id']]) ?>"><span><?= e($b['batch_no']) ?> · <?= e($b['collection_date']) ?><br><small class="text-muted"><?= e($b['collector']) ?> · <?= e($b['source']) ?> · <?= (int)$b['items_count'] ?> receipts</small></span><strong><?= money($b['total_amount']) ?></strong></a><?php endforeach; ?>
   <?php if (!$batches): ?><li class="list-group-item text-muted small">No collections yet.</li><?php endif; ?>
  </ul></div>
  <div class="card"><div class="card-body small"><div><strong>Leader:</strong> <?= e($c['leader_name'] ?: '—') ?> <?= $c['leader_phone'] ? '· <a href="tel:' . e($c['leader_phone']) . '">' . e($c['leader_phone']) . '</a>' : '' ?></div><div><strong>Place:</strong> <?= e($c['address'] ?: '—') ?></div></div></div>
 </div>
</div>
