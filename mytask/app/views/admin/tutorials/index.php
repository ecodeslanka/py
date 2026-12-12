<div class="page-head"><h1>Tutorials & help centre</h1><a class="btn btn-primary" href="<?= url('/admin/tutorials/new') ?>">+ New tutorial</a></div>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="card"><table class="table"><tr><th>Title</th><th>Category</th><th>Lang</th><th>Type</th><th>Audience</th><th>Status</th><th>Completions</th></tr>
    <?php foreach ($items as $t): ?><tr><td><a href="<?= url('/admin/tutorials/' . $t['id']) ?>"><?= e($t['title']) ?></a></td><td><?= e($t['category']) ?></td><td><?= e($t['language']) ?></td><td><?= e($t['type']) ?></td><td><?= e($t['audience']) ?></td><td><span class="badge"><?= e($t['status']) ?></span></td><td><?= (int) $t['completions'] ?></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h3>Categories</h3><ul class="list-plain"><?php foreach ($categories as $c): ?><li><?= e($c['name']) ?> <span class="small muted">(<?= e($c['audience']) ?>)</span></li><?php endforeach; ?></ul>
    <form method="post" class="mt"><?= csrf_field() ?><label>New category<input name="category_name" required></label><label>Audience<select name="audience"><option value="all">All</option><option value="salon">Salon</option><option value="photography">Photography</option><option value="customer">Customers</option></select></label><button class="btn btn-sm">Add</button></form></div>
</div>
