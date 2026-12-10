<?php
use App\Core\Money;
$kpi = function (string $label, string $value, ?string $href = null, string $cls = '', string $sub = '') {
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    return '<div class="col-6 col-md-4 col-xl-2"><' . $tag . ' class="kpi ' . $cls . '"><div class="kpi-label">' . e($label) . '</div><div class="kpi-value">' . e($value) . '</div>' . ($sub ? '<div class="kpi-sub">' . e($sub) . '</div>' : '') . '</' . ($href ? 'a' : 'div') . '></div>';
};
?>
<div class="fc-page-head">
  <h1><?= e(t('menu.dashboard')) ?></h1>
  <form class="fc-actions" method="get">
    <input type="hidden" name="r" value="dashboard">
    <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>" style="width:140px">
    <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>" style="width:140px">
    <select class="form-select form-select-sm" name="branch" style="width:160px"><?= options(['' => t('common.all_branches')] + $branchOptions, $branch ?: '') ?></select>
    <button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> <?= e(t('common.filter')) ?></button>
  </form>
</div>

<?php if ($alerts): ?>
<div class="card mb-3"><div class="card-body py-2">
  <?php foreach ($alerts as [$type, $msg, $href]): ?>
    <div class="small py-1"><i class="bi bi-circle-fill text-<?= e($type) ?>" style="font-size:7px;vertical-align:middle"></i>&nbsp; <?= $href ? '<a href="' . e($href) . '">' . e($msg) . '</a>' : e($msg) ?></div>
  <?php endforeach; ?>
</div></div>
<?php endif; ?>

<div class="row g-2 mb-2">
  <?= $kpi(t('dash.customers'), number_format($k['customers']), url('customers'), '', t('dash.new_customers') . ': ' . $k['new_customers']) ?>
  <?= $kpi(t('dash.active_loans'), number_format($k['active_loans']), url('loans', ['status' => 'active']), 'k-violet') ?>
  <?= $kpi(t('dash.pending_approval'), number_format($k['pending']), url('applications', ['status' => 'pending']), 'k-orange') ?>
  <?= $kpi(t('dash.disbursed_today'), money($dis['d_today']), url('reports/view', ['type' => 'disbursements', 'from' => today(), 'to' => today()]), 'k-green', t('dash.disbursed_month') . ': ' . money($dis['d_month'])) ?>
  <?= $kpi(t('dash.disbursed_period'), money($dis['d_period']), url('reports/view', ['type' => 'disbursements', 'from' => $from, 'to' => $to]), 'k-green') ?>
  <?= $kpi(t('dash.outstanding_principal'), money($port['prin']), url('reports/view', ['type' => 'outstanding']), '', t('dash.total_receivable') . ': ' . money($port['recv'])) ?>
</div>
<div class="row g-2 mb-3">
  <?= $kpi(t('dash.due_today'), money($port['due_today']), url('collections'), 'k-orange') ?>
  <?= $kpi(t('dash.collected_today'), money($collectedToday), url('reports/view', ['type' => 'collections', 'from' => today(), 'to' => today()]), 'k-green', t('dash.collection_rate') . ': ' . ($rate === null ? '—' : $rate . '%')) ?>
  <?= $kpi(t('dash.overdue_loans'), number_format((int)$port['overdue_loans']), url('recovery'), 'k-red', (int)$port['overdue_inst'] . ' overdue instalments') ?>
  <?= $kpi(t('dash.arrears'), money($port['arrears']), url('reports/view', ['type' => 'arrears']), 'k-red') ?>
  <?= $kpi(t('dash.interest_income'), money($inc['i']), url('reports/view', ['type' => 'income', 'from' => $from, 'to' => $to]), 'k-violet', t('dash.fee_income') . ': ' . money(Money::toCents($inc['f']) + Money::toCents($upfront)) . ' · ' . t('dash.penalty_income') . ': ' . money($inc['pn'])) ?>
  <?= $kpi(t('dash.expenses'), money($expenses), url('accounting/expenses', ['from' => $from, 'to' => $to]), '') ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header"><?= e(t('dash.collection_trend')) ?></div><div class="card-body"><canvas id="chColl" height="150"></canvas></div></div></div>
  <div class="col-lg-3"><div class="card h-100"><div class="card-header"><?= e(t('dash.disbursement_trend')) ?></div><div class="card-body"><canvas id="chDis" height="230"></canvas></div></div></div>
  <div class="col-lg-3"><div class="card h-100"><div class="card-header"><?= e(t('dash.portfolio_quality')) ?></div><div class="card-body"><canvas id="chQ" height="230"></canvas></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-6"><div class="card"><div class="card-header"><?= e(t('dash.branch_performance')) ?></div>
    <div class="table-wrap"><table class="table table-hover"><thead><tr><th><?= e(t('common.branch')) ?></th><th class="num">Active</th><th class="num">Disbursed</th><th class="num">Collected</th><th class="num">Arrears</th></tr></thead><tbody>
    <?php foreach ($branchPerf as $b): ?><tr><td><?= e($b['name']) ?></td><td class="num"><?= (int)$b['active'] ?></td><td class="num"><?= money($b['disbursed']) ?></td><td class="num"><?= money($b['collected']) ?></td><td class="num text-danger"><?= money($b['arrears']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header"><?= e(t('dash.officer_performance')) ?></div>
    <div class="table-wrap"><table class="table table-hover"><thead><tr><th><?= e(t('common.officer')) ?></th><th class="num">Active</th><th class="num">Disbursed</th><th class="num">Collected</th><th class="num">Arrears</th></tr></thead><tbody>
    <?php foreach ($officerPerf as $o): ?><tr><td><?= e($o['full_name']) ?></td><td class="num"><?= (int)$o['active'] ?></td><td class="num"><?= money($o['disbursed']) ?></td><td class="num"><?= money($o['collected']) ?></td><td class="num text-danger"><?= money($o['arrears']) ?></td></tr><?php endforeach; ?>
    <?php if (!$officerPerf): ?><tr><td colspan="5" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>
<?php
$labels = []; $vals = [];
for ($i = 29; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $labels[] = date('d M', strtotime($d)); $vals[$d] = 0; }
foreach ($trend as $r) { if (isset($vals[$r['d']])) $vals[$r['d']] = (float)$r['amt']; }
push_script('<script src="' . asset('vendor/chartjs/chart.umd.min.js') . '"></script><script>
Chart.defaults.font.family = "Inter"; Chart.defaults.font.size = 11;
new Chart(document.getElementById("chColl"), {type:"line", data:{labels:' . json_encode($labels) . ', datasets:[{label:"Collected", data:' . json_encode(array_values($vals)) . ', borderColor:"#244E91", backgroundColor:"rgba(36,78,145,.12)", fill:true, tension:.3, pointRadius:2}]}, options:{plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}});
new Chart(document.getElementById("chDis"), {type:"bar", data:{labels:' . json_encode(array_column($disTrend, 'm')) . ', datasets:[{label:"Disbursed", data:' . json_encode(array_map('floatval', array_column($disTrend, 'amt'))) . ', backgroundColor:"#6750C8"}]}, options:{plugins:{legend:{display:false}}}});
new Chart(document.getElementById("chQ"), {type:"doughnut", data:{labels:' . json_encode(array_map(fn($q) => substr($q['bucket'], 2), $quality)) . ', datasets:[{data:' . json_encode(array_map('floatval', array_column($quality, 'prin'))) . ', backgroundColor:["#16A36A","#F7C948","#F7931E","#E8590C","#C92A2A"]}]}, options:{plugins:{legend:{position:"bottom", labels:{boxWidth:10}}}}});
</script>');
?>
