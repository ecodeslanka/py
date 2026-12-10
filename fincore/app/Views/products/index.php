<div class="fc-page-head"><h1><?= e(t('menu.products')) ?></h1>
  <div class="fc-actions"><?php if (can('products.manage')): ?><a class="btn btn-sm btn-primary" href="<?= url('products/new') ?>"><i class="bi bi-plus-lg"></i> New product</a><?php endif; ?></div></div>
<div class="card"><div class="table-wrap"><table class="table table-hover">
<thead><tr><th>Code</th><th>Product</th><th>Category</th><th>Version</th><th>Method</th><th class="num">Rate</th><th class="num">Amount range</th><th>Term</th><th>Frequencies</th><th class="num">Active loans</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e($r['code']) ?></td><td><a href="<?= url('products/view', ['id' => $r['id']]) ?>"><?= e($r['name']) ?></a></td><td><?= e(ucfirst($r['category'])) ?></td><td>v<?= (int)$r['version_no'] ?></td>
  <td><?= e(ucfirst((string)$r['interest_method'])) ?></td><td class="num"><?= e(rtrim(rtrim((string)$r['interest_rate'], '0'), '.')) ?>% <?= $r['rate_period'] === 'monthly' ? 'p.m.' : 'p.a.' ?></td>
  <td class="num"><?= money($r['min_amount']) ?> – <?= money($r['max_amount']) ?></td><td><?= (int)$r['min_term'] ?>–<?= (int)$r['max_term'] ?></td>
  <td><?= e(implode(', ', array_map('frequency_label', explode(',', (string)$r['frequencies'])))) ?></td><td class="num"><?= (int)$r['active_loans'] ?></td><td><?= status_badge($r['status']) ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="11" class="text-muted text-center py-3">No products yet. Create your first loan product.</td></tr><?php endif; ?>
</tbody></table></div></div>
