<?php
$listFields = array_filter($res['fields'], fn($f) => !empty($f['list']));
$canAdd = can($res['perms']['add'] ?? $res['perm']);
$canEdit = can($res['perms']['edit'] ?? $res['perm']);
$canDel = can($res['perms']['delete'] ?? $res['perm']);
$branchNames = array_column($lookups['branches'], 'name', 'id');
?>
<div class="page-head">
  <div><h1>Master Data</h1><div class="sub">Items, prices, statuses and lists used across invoices.</div></div>
  <div class="actions"><?php if ($canAdd): ?><a class="btn btn-primary" href="<?= url('masters/form', ['type' => $res['key']]) ?>"><?= icon('plus') ?>Add <?= e($res['single']) ?></a><?php endif; ?></div>
</div>
<div class="tabs">
  <?php foreach (MastersController::RESOURCES as $k => $r): if (!can($r['perm'])) continue; ?>
    <a class="<?= $k === $res['key'] ? 'active' : '' ?>" href="<?= url('masters', ['type' => $k]) ?>"><?= e($r['title']) ?></a>
  <?php endforeach; ?>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="masters"><input type="hidden" name="type" value="<?= e($res['key']) ?>">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($q) ?>" placeholder="Name"></div>
    <button class="btn"><?= icon('search') ?>Search</button>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><?php foreach ($listFields as $name => $fd): ?><th class="<?= in_array($fd['type'] ?? '', ['money', 'qty', 'int'], true) ? 'num' : '' ?>"><?= e($fd['label']) ?></th><?php endforeach; ?><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= ($r['status'] ?? '') === 'disabled' ? 'is-cancelled' : '' ?>">
          <?php foreach ($listFields as $name => $fd): $t = $fd['type'] ?? 'text'; $v = $r[$name] ?? null; ?>
            <td data-label="<?= e($fd['label']) ?>" class="<?= in_array($t, ['money', 'qty', 'int'], true) ? 'num' : '' ?><?= $name === 'name' ? ' strong' : '' ?>">
              <?php if ($t === 'money'): ?><?= money($v) ?>
              <?php elseif ($t === 'qty'): ?><?= qty($v) ?>
              <?php elseif ($t === 'bool'): ?><?= $v ? '<span class="badge badge-success">Yes</span>' : '<span class="muted">-</span>' ?>
              <?php elseif ($t === 'color'): ?><?= color_badge($r['name'], $v) ?>
              <?php elseif ($name === 'status'): ?><?= status_badge((string)$v) ?>
              <?php elseif ($t === 'select'): ?><?= e($fd['options'][$v] ?? ($v ?: '-')) ?>
              <?php elseif ($t === 'branch'): ?><?= e($branchNames[$v] ?? '-') ?>
              <?php else: ?><?= e($v ?? '-') ?><?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="act">
            <?php if ($canEdit): ?><a class="btn btn-sm btn-icon" href="<?= url('masters/form', ['type' => $res['key'], 'id' => $r['id']]) ?>" title="Edit"><?= icon('edit') ?></a><?php endif; ?>
            <?php if ($canDel): ?><form method="post" action="<?= url('masters/delete') ?>" style="display:inline" data-confirm="Delete <?= e($r['name']) ?>? Items already used in records cannot be deleted; disable them instead."><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($res['key']) ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-icon btn-danger" title="Delete"><?= icon('trash') ?></button></form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="<?= count($listFields) + 1 ?>" class="empty">Nothing here yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
