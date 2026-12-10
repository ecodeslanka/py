<div class="fc-page-head"><h1><?= e($title) ?></h1><span class="fc-sub"><?= count($rows) ?> shown</span>
  <div class="fc-actions"><?php if (can('applications.create')): ?><a class="btn btn-sm btn-primary" href="<?= url('applications/new') ?>"><i class="bi bi-plus-lg"></i> New application</a><?php endif; ?></div></div>
<form class="filter-bar d-flex flex-wrap gap-2" method="get"><input type="hidden" name="r" value="applications">
  <input class="form-control form-control-sm" style="max-width:220px" name="q" value="<?= e(get('q')) ?>" placeholder="App no, customer, NIC">
  <select class="form-select form-select-sm" style="max-width:170px" name="status"><?= options(['' => 'All statuses', 'pending' => 'Awaiting approval', 'draft' => 'Draft', 'returned' => 'Returned', 'info_requested' => 'Info requested', 'approved' => 'Approved', 'disbursed' => 'Disbursed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'], $status) ?></select>
  <select class="form-select form-select-sm" style="max-width:170px" name="branch"><?= options(['' => t('common.all_branches')] + $branches, get('branch')) ?></select>
  <select class="form-select form-select-sm" style="max-width:170px" name="product"><?= options(['' => 'All products'] + $products, get('product')) ?></select>
  <button class="btn btn-sm btn-primary"><?= e(t('common.filter')) ?></button></form>
<div class="card"><div class="table-wrap"><table class="table table-hover table-sticky">
<thead><tr><th>Application</th><th>Date</th><th><?= e(t('common.customer')) ?></th><th>Product</th><th><?= e(t('common.branch')) ?></th><th class="num">Requested</th><th>Term</th><th class="num">Approved</th><th>Approvals</th><th>Created by</th><th><?= e(t('common.status')) ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
 <td><a href="<?= url('applications/view', ['id' => $r['id']]) ?>"><?= e($r['application_no']) ?></a></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td>
 <td><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['customer_no']) ?></div></td><td><?= e($r['product']) ?></td><td><?= e($r['branch']) ?></td>
 <td class="num"><?= money($r['requested_amount']) ?></td><td><?= (int)$r['requested_term'] ?> <?= e(frequency_label($r['frequency'])) ?></td>
 <td class="num"><?= $r['approved_amount'] ? money($r['approved_amount']) : '' ?></td><td><?= (int)$r['approvals_done'] ?>/<?= (int)$r['approval_levels'] ?></td><td><?= e($r['creator']) ?></td><td><?= status_badge($r['status']) ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="11" class="text-muted text-center py-3"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
