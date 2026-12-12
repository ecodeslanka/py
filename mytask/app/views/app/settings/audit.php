<div class="page-head"><h1>Audit log</h1></div>
<?php include __DIR__ . '/_tabs.php'; ?>
<form class="filters card"><input name="q" value="<?= e(input('q')) ?>" placeholder="Filter by action (e.g. booking, payment)"><button class="btn">Filter</button></form>
<div class="card"><div class="table-wrap"><table class="table small"><tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Details</th><th>IP</th></tr>
  <?php foreach ($page['items'] as $a): ?><tr><td class="nowrap"><?= e(nice_dt($a['created_at'])) ?></td><td><?= e($a['user_name'] ?: 'System / customer') ?><?= $a['imp_name'] ? '<br><span class="text-danger">via support: ' . e($a['imp_name']) . '</span>' : '' ?></td>
    <td><code><?= e($a['action']) ?></code></td><td><?= e($a['entity']) ?> <?= $a['entity_id'] ? '#' . (int) $a['entity_id'] : '' ?></td><td style="max-width:320px;word-break:break-word"><?= e(mb_substr((string) $a['meta'], 0, 200)) ?></td><td><?= e($a['ip']) ?></td></tr><?php endforeach; ?>
</table></div><?php partial('pagination', ['page' => $page]); ?></div>
