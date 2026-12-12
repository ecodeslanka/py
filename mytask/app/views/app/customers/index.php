<div class="page-head"><h1><?= e(term('customers', 'Customers')) ?></h1>
  <div class="flex"><?php if (can('customers.export')): ?><a class="btn" href="?<?= e(http_build_query(array_merge($_GET, ['export' => 1]))) ?>">⬇ CSV</a><?php endif; ?>
  <?php if (can('customers.create')): ?><a class="btn btn-primary" href="<?= url('/app/customers/new') ?>">+ Add</a><?php endif; ?></div></div>
<form class="filters card" method="get"><input name="q" value="<?= e(input('q')) ?>" placeholder="Search name, phone, email"><input name="tag" value="<?= e(input('tag')) ?>" placeholder="Tag (e.g. VIP)">
  <select name="sort"><option value="">Newest</option><option value="name" <?= selected(input('sort'), 'name') ?>>Name</option></select><button class="btn">Filter</button></form>
<div class="card"><div class="table-wrap"><table class="table">
  <tr><th>Name</th><th>Contact</th><th>Tags</th><th>Visits</th><th>Last visit</th><th class="right">Spent</th></tr>
  <?php foreach ($page['items'] as $c): ?><tr>
    <td><a href="<?= url('/app/customers/' . $c['id']) ?>"><strong><?= e($c['name']) ?></strong></a></td>
    <td class="small"><?= e($c['phone']) ?><br><?= e($c['email']) ?></td>
    <td><?php foreach (array_filter(array_map('trim', explode(',', (string) $c['tags']))) as $tg): ?><span class="tag"><?= e($tg) ?></span> <?php endforeach; ?></td>
    <td><?= (int) $c['visits'] ?></td><td class="small"><?= $c['last_visit'] ? e(nice_date($c['last_visit'])) : '–' ?></td><td class="right"><?= money($c['spent']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$page['items']): ?><tr><td colspan="6" class="empty">No customers found.</td></tr><?php endif; ?>
</table></div><?php partial('pagination', ['page' => $page]); ?></div>
