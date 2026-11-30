<?php
/**
 * payroll_reconciliation.php — Salary Reconciliation of a payroll month (the "Payroll Rec" Excel), from the Live Salary Sheet data:
 *   1. Basic Salary of the previous month + New Recruitment + Salary Increment − Resignation − No Pay = Basic Salary of the month,
 *      variance with the salary sheet (Σ Basic Adjusted of the month);
 *   2. previous month | month | variance for the Additions, Gross, Deductions and Net Salary, variance with the salary sheet.
 * Employees of each month as payroll_month_employees_lib.php gives them (leavers stay in their exit month, promotions by effective date).
 * Save keeps a copy of the month's reconciliation (payroll_reconciliations) with remarks; the saved copy is shown until it is deleted.
 */
define('LS_DATA_ONLY', 1);
include __DIR__ . '/live_salary_sheet.php';            /* login, payroll months ($periods, $pid, $period, $MON, $h), ls_compute() */

function pr_ensure($conn) {
    ls_q($conn, "CREATE TABLE IF NOT EXISTS payroll_reconciliations (id INT AUTO_INCREMENT PRIMARY KEY, payroll_period_id INT NOT NULL, data LONGTEXT NOT NULL,
        remarks TEXT NULL, created_by VARCHAR(100) NULL, created_at DATETIME NULL, updated_by VARCHAR(100) NULL, updated_at DATETIME NULL,
        UNIQUE KEY uq_period (payroll_period_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
/* the payroll month before $p (from payroll_periods; else the calendar month with no period id) */
function pr_prev($periods, $p) {
    $y = (int)$p['year']; $m = (int)$p['month'] - 1; if ($m < 1) { $m = 12; $y--; }
    foreach ($periods as $x) if ((int)$x['year'] === $y && (int)$x['month'] === $m) return $x;
    return ['id' => 0, 'year' => $y, 'month' => $m, 'status' => ''];
}
const PR_ADD = [['incentive', 'Incentive'], ['att_allow', 'Attendance Allowance'], ['meal', 'Meal Reimbursement'], ['travel', 'Travelling Reimbursement'], ['mobile', 'Mobile Reimbursement'],
                ['fuel', 'Fuel Reimbursement'], ['dlink', 'D-Link'], ['arrears', 'Arrears'], ['add_earn', 'Other Additions']];
const PR_DED = [['epf8', 'EPF 8%'], ['welfare', 'Welfare'], ['w_loan', 'Welfare Loan'], ['w_soc', 'Welfare Society'], ['donations', 'Donations'], ['sal_adv', 'Salary Advance'],
                ['loan_ded', 'Loan Deduction'], ['credit_r', 'Credit Recovery'], ['cash_short', 'Cash Short'], ['good_short', 'Good Short'], ['retention', 'Retention'],
                ['excess_p', 'Excess Payment'], ['payee', 'PAYEE'], ['add_ded', 'Other Deductions']];   /* No Pay is taken off the Basic Salary (part 1) */

/* the reconciliation of a month from the live data */
function pr_build($conn, $periods, $period, $MON) {
    $pv = pr_prev($periods, $period);
    $cur = []; foreach (ls_compute($conn, $period) as $r) $cur[$r['eid']] = $r;
    $prv = []; foreach (ls_compute($conn, $pv) as $r) $prv[$r['eid']] = $r;
    $line = function ($r, $amt, $date, $info) { return ['code' => $r['code'], 'name' => $r['name'], 'desig' => $r['desig'], 'cat' => $r['cat'], 'date' => $date ? date('Y-m-d', strtotime($date)) : '', 'info' => $info, 'amount' => round($amt, 2)]; };
    $new = $inc = $res = $np = [];
    foreach ($cur as $eid => $r) {
        if (!isset($prv[$eid])) { if ($r['basic'] != 0) $new[] = $line($r, $r['basic'], $r['doj'], 'Joined'); continue; }
        $d = round($r['basic'] - $prv[$eid]['basic'], 2);
        if ($d != 0) $inc[] = $line($r, $d, '', number_format($prv[$eid]['basic'], 2) . ' → ' . number_format($r['basic'], 2));
    }
    foreach ($prv as $eid => $r) if (!isset($cur[$eid]) && $r['basic'] != 0) $res[] = $line($r, $r['basic'], $r['left'] ?: '', $r['left'] ? 'Left' : 'Not in this month');
    foreach ($cur as $r) if ($r['no_pay'] > 0) $np[] = $line($r, $r['no_pay'], '', ($r['no_pay_days'] + 0) . ' day(s)');
    $byName = function ($a, $b) { return strcasecmp($a['name'], $b['name']); };
    foreach (['new', 'inc', 'res', 'np'] as $v) usort($$v, $byName);
    $sum = function ($rows, $k) { return round(array_sum(array_column($rows, $k)), 2); };
    $open = $sum($prv, 'basic');
    $calc = round($open + $sum($new, 'amount') + $sum($inc, 'amount') - $sum($res, 'amount') - $sum($np, 'amount'), 2);
    $sheetBasic = $sum($cur, 'basic_adj');
    /* part 2: previous month | month */
    $col = function ($rows) use ($sum) {
        $o = ['basic' => $sum($rows, 'basic_adj')];
        foreach (array_merge(PR_ADD, PR_DED) as $c) $o[$c[0]] = $sum($rows, $c[0]);
        $o['tadd'] = round(array_sum(array_map(function ($c) use ($o) { return $o[$c[0]]; }, PR_ADD)), 2);
        $o['tded'] = round(array_sum(array_map(function ($c) use ($o) { return $o[$c[0]]; }, PR_DED)), 2);
        $o['gross'] = round($o['basic'] + $o['tadd'], 2); $o['net'] = round($o['gross'] - $o['tded'], 2);
        $o['sheet_net'] = $sum($rows, 'net'); $o['n'] = count($rows);
        return $o;
    };
    return ['period' => ['id' => (int)$period['id'], 'label' => $MON[(int)$period['month']] . ' ' . $period['year']],
            'prev' => ['id' => (int)$pv['id'], 'label' => $MON[(int)$pv['month']] . ' ' . $pv['year']],
            'open' => $open, 'new' => $new, 'inc' => $inc, 'res' => $res, 'np' => $np, 'calc' => $calc, 'sheet_basic' => $sheetBasic,
            'cmp' => ['p' => $col($prv), 'c' => $col($cur)], 'at' => date('Y-m-d H:i')];
}

/* ── save / delete ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['rec_save', 'rec_delete'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg) { echo json_encode(['ok' => $ok, 'msg' => $msg]); exit; };
    $act = $_POST['action'];
    if (function_exists('rbac_can') && !rbac_can($act === 'rec_delete' ? 'delete' : 'edit', 'payroll_reconciliation')) $out(false, 'Permission blocked for your role.');
    $pp = null; foreach ($periods as $p) if ((int)$p['id'] === (int)($_POST['period_id'] ?? 0)) $pp = $p;
    if (!$pp) $out(false, 'Choose a payroll month.');
    pr_ensure($conn); $ppid = (int)$pp['id'];
    $by = mysqli_real_escape_string($conn, (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system'));
    if ($act === 'rec_delete') { $ok = ls_q($conn, "DELETE FROM payroll_reconciliations WHERE payroll_period_id = $ppid"); $out((bool)$ok, $ok ? 'Deleted.' : 'Could not delete: ' . mysqli_error($conn)); }
    $data = mysqli_real_escape_string($conn, json_encode(pr_build($conn, $periods, $pp, $MON), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    $rm = mysqli_real_escape_string($conn, trim((string)($_POST['remarks'] ?? '')));
    $ok = ls_q($conn, "INSERT INTO payroll_reconciliations (payroll_period_id, data, remarks, created_by, created_at, updated_by, updated_at) VALUES ($ppid, '$data', '$rm', '$by', NOW(), '$by', NOW())
                       ON DUPLICATE KEY UPDATE data = VALUES(data), remarks = VALUES(remarks), updated_by = VALUES(updated_by), updated_at = NOW()");
    $out((bool)$ok, $ok ? 'Saved.' : 'Could not save: ' . mysqli_error($conn));
}

/* ── the month: the saved copy (if any), else live; ?live=1 shows live next to a saved copy ── */
$saved = null; $R = null; $live = !empty($_GET['live']);
if ($period) {
    pr_ensure($conn);
    $q = ls_q($conn, "SELECT * FROM payroll_reconciliations WHERE payroll_period_id = " . (int)$period['id']);
    if ($q && ($x = mysqli_fetch_assoc($q))) { $saved = $x; $saved['d'] = json_decode((string)$x['data'], true) ?: null; }
    $R = $saved && $saved['d'] && !$live ? $saved['d'] : pr_build($conn, $periods, $period, $MON);
}
$showSaved = $saved && $saved['d'] && !$live;
$num = function ($v) { if ($v === null || $v === '') return ''; return abs($v) < 0.005 ? '-' : ($v < 0 ? '(' . number_format(-$v, 2) . ')' : number_format($v, 2)); };
$plabel = $R ? $R['period']['label'] : ''; $prevL = $R ? $R['prev']['label'] : '';
$back = (!empty($_SERVER['HTTP_REFERER']) && strpos((string)$_SERVER['HTTP_REFERER'], 'payroll_reconciliation.php') === false) ? $_SERVER['HTTP_REFERER'] : 'live_salary_sheet.php';
$locked = $period && strtolower((string)$period['status']) === 'closed';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Salary Reconciliation<?= $plabel ? ' — ' . $h($plabel) : '' ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
:root{ --ob-navy:#1F497D; --ob-acc:#4F81BD; --ob-pale:#DCE6F1; --ob-line:#0070C0; --ink:#1d1f22; --grid:#c9c9c4; --win:#ecebe4; --neg:#b3261e; --f: Tahoma, Verdana, "Segoe UI", Geneva, sans-serif; }
html,body{height:100%} *{box-sizing:border-box}
body{margin:0;background:linear-gradient(160deg,#8a8d93,#6f7278);font:11px/1.3 var(--f);color:var(--ink);padding:8px 10px}
.win{height:100%;display:flex;flex-direction:column;background:var(--win);border:1px solid #4a4c52;border-radius:7px 7px 3px 3px;box-shadow:0 6px 22px rgba(0,0,0,.35);overflow:hidden}
.tb{flex:none;display:flex;align-items:center;gap:8px;padding:5px 8px;background:linear-gradient(#e9f0f8,#DCE6F1 45%,#B8CCE4);border-bottom:2px solid var(--ob-line)}
.tb h1{margin:0;font-size:13px;color:var(--ob-navy);flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.btn{font:bold 11px var(--f);height:24px;padding:0 11px;border:1px solid #385d8a;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;color:#fff;text-decoration:none;
  background:linear-gradient(#86a9db,var(--ob-acc) 55%,#3d6cad);box-shadow:0 2px 3px rgba(0,0,0,.3),inset 0 1px 0 rgba(255,255,255,.4);text-shadow:0 -1px 0 rgba(0,0,0,.25)}
.btn:hover{background:linear-gradient(#9dbbe6,#5f8fcb 55%,#4877b8)} .btn.pri{background:linear-gradient(#5b87c6,#2E5A8E 55%,var(--ob-navy));border-color:#16365e}
.btn.del{background:linear-gradient(#e8908e,#c0504d 55%,#a33f3c);border-color:#8f3533} .btn:disabled{opacity:.5;cursor:default}
.bar{flex:none;display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:5px 8px;background:#f6f5f0;border-bottom:1px solid #a7a9ad}
.bar label{font-weight:bold;color:#55585e} .sp{flex:1}
.bar select{font:11px var(--f);height:22px;border:1px solid #8e909a;border-radius:2px;padding:0 4px;background:#fff}
.tag{display:inline-block;padding:2px 8px;border-radius:10px;font-weight:bold} .tag.s{background:#f3e8ff;color:#7c3aed;border:1px solid #c4b5fd} .tag.l{background:#e9f7ec;color:#1e6b34;border:1px solid #9fd4ae}
.kpis{flex:none;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;padding:6px 8px}
.kpi{border:1px solid #a7a9ad;background:#f6f5f0;padding:4px 8px} .kpi .k{font-weight:bold;color:#55585e;font-size:10px;text-transform:uppercase}
.kpi .v{font-size:15px;font-weight:bold;font-variant-numeric:tabular-nums;color:var(--ob-navy);margin-top:1px} .kpi .v.bad{color:var(--neg)} .kpi .v.ok{color:#1e6b34}
.scroll{flex:1;min-height:0;overflow:auto;padding:0 8px 8px}
.title{background:linear-gradient(#e9f0f8,#DCE6F1 50%,#B8CCE4);border:1px solid var(--ob-line);color:var(--ob-navy);font-weight:bold;font-size:13px;text-align:center;padding:4px;letter-spacing:.06em;margin-top:6px}
.cols{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:8px;align-items:start;margin-top:6px}
table{border-collapse:collapse;font-variant-numeric:tabular-nums;font-size:11px;width:100%;background:#fff}
th,td{border:1px solid var(--grid);padding:2px 5px;height:19px;white-space:nowrap}
thead th{background:linear-gradient(#3a64a0,var(--ob-navy));color:#fff;border-color:#173a63;text-align:center;position:sticky;top:0;z-index:1}
td.n{text-align:right} td.neg{color:var(--neg)} td.b{font-weight:bold}
tr.h1 td{background:var(--ob-pale);color:var(--ob-navy);font-weight:bold;font-size:11.5px}
tr.h2 td{background:#f6f5f0;font-weight:bold;color:#55585e} tr.h2.a td{color:#2e7d46} tr.h2.d td{color:#a33f3c}
tr.t td{font-weight:bold;background:#eef2f7} tr.g td{font-weight:bold;background:#fff3c4;border-top:2px solid #d9b300;font-size:12px}
tr.v td{font-weight:bold} tr.v td.bad{color:var(--neg);background:#fdecea} tr.v td.ok{color:#1e6b34;background:#e9f7ec}
tr.e td{color:#8e909a;font-style:italic} tr.r:hover td{background:#fff1a8}
td.i{color:#55585e;font-size:10.5px}
.rm{margin-top:8px;border:1px solid #a7a9ad;background:#fff} .rm h3{margin:0;padding:3px 8px;font-size:11px;color:#fff;background:linear-gradient(#3a64a0,var(--ob-navy))}
.rm textarea{width:100%;min-height:60px;border:0;padding:6px 8px;font:11.5px var(--f);resize:vertical}
.msg{margin:6px 8px 0;padding:4px 8px;border:1px solid #c4b5fd;background:#f5f0ff;color:#5b21b6}
.select2-container{font:11px var(--f)}
.select2-container--default .select2-selection--single{height:22px;border:1px solid #8e909a;border-radius:2px}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:20px;padding-left:5px}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:20px}
.select2-dropdown{font:11px var(--f);border-color:var(--ob-line)} .select2-results__option{padding:3px 6px}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable{background:var(--ob-acc);color:#fff}
@media (max-width:1000px){.cols{grid-template-columns:1fr}.kpis{grid-template-columns:repeat(2,minmax(0,1fr))} body{padding:4px}}
@media print{body{background:#fff;padding:0}.win{border:0;box-shadow:none;height:auto}.bar,.tb .btn,.kpis{display:none}.scroll{overflow:visible}thead th{position:static}.rm textarea{border:0}}
</style></head><body>
<div class="win">
  <div class="tb">
    <a href="<?= $h($back) ?>" class="btn" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1><i class="fa-solid fa-scale-balanced"></i> Salary Reconciliation<?= $plabel ? ' — ' . $h($plabel) : '' ?></h1>
    <?php if ($period): ?>
      <button class="btn pri" id="prSave" onclick="prSave()"<?= $locked ? ' disabled title="This payroll month is closed"' : '' ?>><i class="fa-solid fa-floppy-disk"></i> <?= $saved ? 'Save again (live data)' : 'Save' ?></button>
      <?php if ($saved): ?><button class="btn del" onclick="prDel()"<?= $locked ? ' disabled' : '' ?>><i class="fa-solid fa-trash"></i> Delete saved</button><?php endif; ?>
    <?php endif; ?>
    <button class="btn" onclick="prExport()"><i class="fa-solid fa-file-excel"></i> Export Excel</button>
    <button class="btn" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
  </div>
  <form class="bar" method="get">
    <label>Payroll Month</label>
    <select name="period_id" onchange="this.form.submit()">
      <?php foreach ($periods as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$p['id'] === $pid ? ' selected' : '' ?>><?= $h($MON[(int)$p['month']] . ' ' . $p['year']) ?><?= $p['status'] ? ' (' . $h($p['status']) . ')' : '' ?></option><?php endforeach; ?>
    </select>
    <?php if ($saved): ?>
      <?php if ($showSaved): ?><span class="tag s"><i class="fa-solid fa-lock"></i> Saved copy</span> <a href="?period_id=<?= (int)$pid ?>&live=1">View live data</a>
      <?php else: ?><span class="tag l"><i class="fa-solid fa-bolt"></i> Live data</span> <a href="?period_id=<?= (int)$pid ?>">View saved copy</a><?php endif; ?>
    <?php else: ?><span class="tag l"><i class="fa-solid fa-bolt"></i> Live data · not saved</span><?php endif; ?>
    <span class="sp"></span>
    <span style="color:#55585e"><?php if ($showSaved): ?>Saved <?= $h(date('d M Y H:i', strtotime($saved['updated_at'] ?: $saved['created_at']))) ?> by <b><?= $h($saved['updated_by'] ?: $saved['created_by']) ?></b><?php else: ?>live data <?= $h(date('d M Y H:i')) ?><?php endif; ?></span>
  </form>
  <?php if (!$R): ?><div class="msg">Choose a payroll month.</div><?php else:
    $vB = round($R['sheet_basic'] - $R['calc'], 2); $C = $R['cmp']; $vNp = round($C['p']['sheet_net'] - $C['p']['net'], 2); $vNc = round($C['c']['sheet_net'] - $C['c']['net'], 2);
    $part = function ($title, $rows, $sign) use ($h, $num) {
        $o = '<tr class="h2"><td colspan="6">' . $h($title) . ' <span style="font-weight:normal">(' . count($rows) . ')</span></td></tr>';
        if (!$rows) return $o . '<tr class="e"><td colspan="6">— none —</td></tr>';
        foreach ($rows as $i => $r) {
            $last = $i === count($rows) - 1; $t = round(array_sum(array_column($rows, 'amount')) * $sign, 2);
            $o .= '<tr class="r"><td>' . $h($r['code']) . '</td><td>' . $h($r['name']) . '</td><td>' . $h($r['desig']) . ' <span class="i">' . $h($r['cat']) . '</span></td><td class="i">' . $h($r['date'] ?: '') . ($r['info'] !== '' ? ($r['date'] ? ' · ' : '') . $h($r['info']) : '') . '</td>'
                . '<td class="n' . ($r['amount'] < 0 ? ' neg' : '') . '">' . $num($r['amount']) . '</td><td class="n b' . ($last && $t < 0 ? ' neg' : '') . '">' . ($last ? $num($t) : '') . '</td></tr>';
        }
        return $o;
    };
    $cmpRow = function ($label, $k, $cls = '') use ($C, $num, $h) {
        $p = $C['p'][$k]; $c = $C['c'][$k]; $v = round($c - $p, 2);
        return '<tr class="' . ($cls ?: 'r') . '"><td>' . $h($label) . '</td><td class="n">' . $num($p) . '</td><td class="n">' . $num($c) . '</td><td class="n' . ($v < 0 ? ' neg' : '') . '">' . $num($v) . '</td></tr>';
    }; ?>
  <div class="kpis">
    <div class="kpi"><div class="k">Basic — <?= $h($prevL) ?></div><div class="v"><?= $num($R['open']) ?></div></div>
    <div class="kpi"><div class="k">Basic — <?= $h($plabel) ?> (reconciled)</div><div class="v"><?= $num($R['calc']) ?></div></div>
    <div class="kpi"><div class="k">Basic variance with salary sheet</div><div class="v <?= abs($vB) < 0.005 ? 'ok' : 'bad' ?>"><?= $num($vB) ?></div></div>
    <div class="kpi"><div class="k">Net Salary — <?= $h($plabel) ?></div><div class="v"><?= $num($C['c']['net']) ?></div></div>
    <div class="kpi"><div class="k">Net change vs <?= $h($prevL) ?></div><div class="v <?= $C['c']['net'] - $C['p']['net'] < 0 ? 'bad' : '' ?>"><?= $num(round($C['c']['net'] - $C['p']['net'], 2)) ?></div></div>
  </div>
  <div class="scroll" id="prBox">
    <div class="title">YELO LOGISTICS — SALARY RECONCILIATION — <?= $h(strtoupper($plabel)) ?></div>
    <div class="cols">
      <table id="prT1">
        <thead><tr><th style="width:90px">Emp Code</th><th>Name</th><th>Designation</th><th>Date / Details</th><th style="width:95px">Amount</th><th style="width:105px">Total</th></tr></thead>
        <tbody>
          <tr class="t"><td colspan="5">Basic Salary — <?= $h($prevL) ?> <span class="i" style="font-weight:normal">(<?= (int)$C['p']['n'] ?> employees)</span></td><td class="n"><?= $num($R['open']) ?></td></tr>
          <tr class="h1"><td colspan="6">Add</td></tr>
          <?= $part('New Recruitment', $R['new'], 1) ?>
          <?= $part('Salary Increment', $R['inc'], 1) ?>
          <tr class="h1"><td colspan="6">Deduction</td></tr>
          <?= $part('Resignation', $R['res'], -1) ?>
          <?= $part('No Pay', $R['np'], -1) ?>
          <tr class="g"><td colspan="5">Basic Salary — <?= $h($plabel) ?></td><td class="n"><?= $num($R['calc']) ?></td></tr>
          <tr class="r"><td colspan="5">Basic Salary in the salary sheet — <?= $h($plabel) ?> (Basic − No Pay, <?= (int)$C['c']['n'] ?> employees)</td><td class="n"><?= $num($R['sheet_basic']) ?></td></tr>
          <tr class="v"><td colspan="5">Variance with Salary Sheet</td><td class="n <?= abs($vB) < 0.005 ? 'ok' : 'bad' ?>"><?= $num($vB) ?></td></tr>
        </tbody>
      </table>
      <table id="prT2">
        <thead><tr><th>Description</th><th style="width:105px"><?= $h($prevL) ?></th><th style="width:105px"><?= $h($plabel) ?></th><th style="width:100px">Variance</th></tr></thead>
        <tbody>
          <?= $cmpRow('Basic Salary (after No Pay)', 'basic', 't') ?>
          <tr class="h2 a"><td colspan="4">Additions</td></tr>
          <?php foreach (PR_ADD as $c) echo $cmpRow($c[1], $c[0]); ?>
          <?= $cmpRow('Total Additions', 'tadd', 't') ?>
          <?= $cmpRow('Gross Salary', 'gross', 'g') ?>
          <tr class="h2 d"><td colspan="4">Deductions</td></tr>
          <?php foreach (PR_DED as $c) echo $cmpRow($c[1], $c[0]); ?>
          <?= $cmpRow('Total Deduction', 'tded', 't') ?>
          <?= $cmpRow('Net Salary', 'net', 'g') ?>
          <tr class="v"><td>Variance with Salary Sheet</td>
            <td class="n <?= abs($vNp) < 0.005 ? 'ok' : 'bad' ?>"><?= $num($vNp) ?></td><td class="n <?= abs($vNc) < 0.005 ? 'ok' : 'bad' ?>"><?= $num($vNc) ?></td>
            <td class="n <?= abs($vNc - $vNp) < 0.005 ? 'ok' : 'bad' ?>"><?= $num(round($vNc - $vNp, 2)) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="rm"><h3><i class="fa-solid fa-comment"></i> Remarks</h3>
      <textarea id="prRm" placeholder="Notes for this reconciliation (saved with it)"<?= $locked ? ' readonly' : '' ?>><?= $h($saved['remarks'] ?? '') ?></textarea></div>
  </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
var PR_PID = <?= (int)$pid ?>;
if (window.jQuery && jQuery.fn.select2) jQuery('select[name=period_id]').select2({width: '200px', minimumResultsForSearch: 8});
function prPost(data){
  var fd = new FormData(); Object.keys(data).forEach(function(k){ fd.append(k, data[k]); }); fd.append('period_id', PR_PID);
  return fetch(location.pathname + location.search, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); });
}
function prSave(){
  <?php if ($saved): ?>if (!confirm('Save the reconciliation again from the live data? The saved copy is replaced.')) return;<?php endif; ?>
  var b = document.getElementById('prSave'); b.disabled = true;
  prPost({action: 'rec_save', remarks: (document.getElementById('prRm') || {}).value || ''}).then(function(j){
    if (!j.ok) { alert(j.msg || 'Could not save.'); b.disabled = false; return; } location.href = '?period_id=' + PR_PID;
  }).catch(function(){ alert('Could not save (network / session).'); b.disabled = false; });
}
function prDel(){
  if (!confirm('Delete the saved reconciliation of this month?')) return;
  prPost({action: 'rec_delete'}).then(function(j){ if (!j.ok) { alert(j.msg || 'Could not delete.'); return; } location.href = '?period_id=' + PR_PID; })
    .catch(function(){ alert('Could not delete (network / session).'); });
}
function prExport(){
  var go = function(){
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, XLSX.utils.table_to_sheet(document.getElementById('prT1'), {raw: false}), 'Basic Reconciliation');
    XLSX.utils.book_append_sheet(wb, XLSX.utils.table_to_sheet(document.getElementById('prT2'), {raw: false}), 'Comparison');
    XLSX.writeFile(wb, 'Salary_Reconciliation_<?= $h(preg_replace('/\W+/', '_', $plabel)) ?>.xlsx');
  };
  if (!document.getElementById('prT1')) return;
  if (window.XLSX) return go();
  var s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js'; s.onload = go; s.onerror = function(){ alert('Could not load the Excel library (internet needed).'); }; document.head.appendChild(s);
}
</script>
</body></html>
