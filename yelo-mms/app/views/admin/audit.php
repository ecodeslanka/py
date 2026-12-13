<?php
$actions = Auth::can('audit_log.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>' : '';
partial('page_head', ['title' => 'Audit log', 'crumbs' => ['Administration' => null, 'Audit log' => null], 'actions' => $actions]);
$fmt = function ($props): string {
    $p = json_decode((string)$props, true);
    if (!$p) return '';
    $out = [];
    if (isset($p['old']) || isset($p['new'])) {
        $keys = array_unique(array_merge(array_keys((array)($p['old'] ?? [])), array_keys((array)($p['new'] ?? []))));
        foreach (array_slice($keys, 0, 12) as $k) {
            $o = $p['old'][$k] ?? null; $n = $p['new'][$k] ?? null;
            if (is_array($o) || is_array($n)) continue;
            $out[] = '<b>' . e($k) . '</b>: ' . (isset($p['old']) && array_key_exists($k, (array)$p['old']) ? '<span class="text-red">' . e($o) . '</span> → ' : '') . '<span class="text-green">' . e($n) . '</span>';
        }
        unset($p['old'], $p['new']);
    }
    foreach ($p as $k => $v) $out[] = '<b>' . e($k) . '</b>: ' . e(is_array($v) ? implode(', ', array_map(fn($x) => is_array($x) ? json_encode($x) : (string)$x, $v)) : $v);
    return implode(' · ', $out);
};
?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="audit">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Action or changed value"></div></div>
    <div class="field"><label>User</label><select class="input" name="user"><?= select_options($users, input('user'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Record type</label><select class="input" name="type"><option value="">All</option><?php foreach ($types as $t): ?><option <?= input('type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Changes (old → new)</th><th class="hide-md">IP</th></tr></thead>
    <tbody>
      <?php if (!$page['rows']) partial('empty', ['cols' => 6]); ?>
      <?php foreach ($page['rows'] as $r): ?>
        <tr><td class="nowrap"><?= e(fdate($r['created_at'], 'Y-m-d H:i:s')) ?></td><td><?= e($r['user_name'] ?? 'system') ?></td><td><?= e($r['description']) ?></td><td class="nowrap"><?= e($r['subject_type']) ?><?= $r['subject_id'] ? ' #' . (int)$r['subject_id'] : '' ?></td><td class="wrap small"><?= $fmt($r['properties']) ?></td><td class="hide-md small muted"><?= e($r['ip']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
