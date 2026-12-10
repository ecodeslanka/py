<?php /* shared filter bar: expects $route, optional $from, $to, $branches, $extra */ $qs = $_GET; ?>
<form class="filter-bar row g-2 no-print" method="get"><input type="hidden" name="r" value="<?= e($route) ?>"><?= $extra ?? '' ?>
 <?php if (isset($from)): ?><div class="col-auto"><label class="small">From</label><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"></div><?php endif; ?>
 <div class="col-auto"><label class="small"><?= isset($from) ? 'To' : 'As at' ?></label><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"></div>
 <?php if (!empty($branches)): ?><div class="col-auto"><label class="small">Branch</label><select class="form-select form-select-sm" name="branch"><?= options($branches, get('branch'), true, 'All branches') ?></select></div><?php endif; ?>
 <div class="col-auto align-self-end d-flex gap-1"><button class="btn btn-sm btn-primary">Show</button><button type="button" class="btn btn-sm btn-light" onclick="window.print()"><i class="bi bi-printer"></i></button>
 <?php if (can('reports.export')): $qs['export'] = 'csv'; ?><a class="btn btn-sm btn-light" href="index.php?<?= e(http_build_query($qs)) ?>">CSV</a><?php endif; ?></div>
</form>
