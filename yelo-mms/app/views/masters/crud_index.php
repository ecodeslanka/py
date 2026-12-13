<?php
/** @var array $c @var array $page @var array $cols @var CrudController $ctrl */
$title = $c['title'];
$actions = '';
if (Auth::can($c['module'] . '.export')) {
    $actions .= '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>';
}
if (Auth::can($c['module'] . '.create')) {
    if (!empty($c['import'])) {
        $actions .= '<a class="btn" href="' . e(url($c['route'] . '/import')) . '">' . icon('upload') . 'Import</a>';
    }
    $actions .= '<a class="btn btn-primary" href="' . e(url($c['route'] . '/create')) . '">' . icon('plus') . 'Add ' . e(strtolower($c['singular'])) . '</a>';
}
partial('page_head', ['title' => $title, 'crumbs' => [$c['group'] ?? 'Master data' => null, $title => null], 'actions' => $actions]);
?>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="<?= e($c['route']) ?>">
    <div class="field grow"><label>Search</label>
      <div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Search <?= e(strtolower($c['title'])) ?>…"></div></div>
    <?php foreach ($c['filters'] as $k => $f): ?>
      <div class="field"><label><?= e($f['label']) ?></label>
        <select class="input" name="f_<?= e($k) ?>" data-autosubmit><?= select_options(is_string($f['options']) ? lookup($f['options']) : $f['options'], input('f_' . $k), 'id', 'name', true, 'All') ?></select></div>
    <?php endforeach; ?>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button> <?php if (input('q') || array_filter(array_map(fn($k) => input('f_' . $k), array_keys($c['filters'])))): ?><a class="btn btn-ghost" href="<?= e(url($c['route'])) ?>">Clear</a><?php endif; ?></div>
  </form>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr>
        <?php foreach ($cols as $k => $col): ?><th class="<?= in_array($col['type'] ?? '', ['decimal', 'number', 'money'], true) ? 'num' : '' ?> <?= e($col['class'] ?? '') ?>"><?= e($col['label']) ?></th><?php endforeach; ?>
        <th class="right">Actions</th>
      </tr></thead>
      <tbody>
      <?php if (!$page['rows']) partial('empty', ['cols' => count($cols) + 1]); ?>
      <?php foreach ($page['rows'] as $r): ?>
        <tr>
          <?php foreach ($cols as $k => $col): $t = $col['type'] ?? 'text'; $v = $r[$k] ?? null; ?>
            <td class="<?= in_array($t, ['decimal', 'number', 'money'], true) ? 'num' : '' ?> <?= e($col['class'] ?? '') ?>"><?php
              if (isset($col['render'])) echo ($col['render'])($r);
              elseif ($t === 'checkbox' || $t === 'active') echo (int)$v ? status_badge('active') : status_badge('inactive');
              elseif ($t === 'decimal' || $t === 'money') echo money($v);
              elseif ($t === 'number') echo qty($v);
              else echo e($v);
            ?></td>
          <?php endforeach; ?>
          <td><div class="row-actions"><?= $ctrl->rowActions($r) ?></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
<?php if (!empty($c['help'])): ?><p class="help"><?= e($c['help']) ?></p><?php endif; ?>
