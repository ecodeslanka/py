<?php
/**
 * roi_match_report.php — ROI Match (Payroll Cost Analysis) of a payroll month, as the "ROI Match" Excel:
 *   Total Turnover / Margin / Gross Profit for Unilever | Actual | Variance (one common margin for all three);
 *   payroll cost rows grouped by staff category: Unilever = per head cost × HC (from the settings),
 *   Actual = HC and Σ Total Benefit of the month's employees (Live Salary Sheet), Variance = Unilever − Actual, HC Actual − Unilever.
 * Settings by year (roi_match_settings, every save kept in roi_match_settings_log):
 *   Unilever turnover, variance turnover, margin %, secondary invoice date range of a payroll month, the value basis,
 *   groups and rows (designations | a Live Salary Sheet column | manual amounts) with Unilever per head cost / HC / amount.
 * Per payroll month: turnover, margin and manual amounts are saved as they are typed (roi_match_inputs);
 *   Save keeps a copy of the report (roi_match_reports) shown until it is deleted.
 * Actual turnover = secondary invoice total (secondary_invoice_import_details, one value per bill) of the range set for the month.
 */
define('LS_DATA_ONLY', 1);
include __DIR__ . '/live_salary_sheet.php';            /* login, payroll months ($periods, $pid, $period, $MON, $h), ls_compute() */

function rm_ensure($conn) {
    static $d = false; if ($d) return; $d = true;
    ls_q($conn, "CREATE TABLE IF NOT EXISTS roi_match_settings (year INT NOT NULL PRIMARY KEY, data LONGTEXT NOT NULL, updated_by VARCHAR(100) NULL, updated_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ls_q($conn, "CREATE TABLE IF NOT EXISTS roi_match_settings_log (id INT AUTO_INCREMENT PRIMARY KEY, year INT NOT NULL, data LONGTEXT NOT NULL, saved_by VARCHAR(100) NULL, saved_at DATETIME NULL, KEY k_year (year)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ls_q($conn, "CREATE TABLE IF NOT EXISTS roi_match_inputs (payroll_period_id INT NOT NULL PRIMARY KEY, data LONGTEXT NOT NULL, updated_by VARCHAR(100) NULL, updated_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ls_q($conn, "CREATE TABLE IF NOT EXISTS roi_match_reports (payroll_period_id INT NOT NULL PRIMARY KEY, data LONGTEXT NOT NULL, created_by VARCHAR(100) NULL, created_at DATETIME NULL,
        updated_by VARCHAR(100) NULL, updated_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
const RM_COLS = ['fuel' => 'Fuel Reimb.', 'dlink' => 'D-Link', 'meal' => 'Meal Reimb.', 'travel' => 'Travelling Reimb.', 'mobile' => 'Mobile Reimb.', 'incentive' => 'Incentive',
                 'att_allow' => 'Attendance Allowance', 'arrears' => 'Arrears', 'add_earn' => 'Other Additions', 'earn' => 'Total Earnings', 'net' => 'Net Salary', 'benefit' => 'Total Benefit'];
const RM_BASIS = ['final' => 'Final bill amount', 'bill' => 'Bill value', 'gross' => 'Gross sales'];

/* the designations and staff categories */
function rm_lists($conn) {
    $cats = []; $q = ls_q($conn, "SELECT id, category_code, category_name FROM staff_categories ORDER BY id"); while ($q && ($x = mysqli_fetch_assoc($q))) $cats[(int)$x['id']] = $x;
    $des = []; $q = ls_q($conn, "SELECT id, designation_name, staff_category_id FROM designations ORDER BY designation_name"); while ($q && ($x = mysqli_fetch_assoc($q))) $des[(int)$x['id']] = $x;
    return [$cats, $des];
}
/* settings of a year: saved, else the year before, else one group per staff category with a row per designation */
function rm_settings($conn, $year, &$from = null) {
    rm_ensure($conn); $from = null;
    $q = ls_q($conn, "SELECT * FROM roi_match_settings WHERE year <= " . (int)$year . " ORDER BY year DESC LIMIT 1");
    if ($q && ($x = mysqli_fetch_assoc($q)) && ($d = json_decode((string)$x['data'], true))) { $from = (int)$x['year']; $d['_by'] = $x['updated_by']; $d['_at'] = $x['updated_at']; return $d; }
    [$cats, $des] = rm_lists($conn);
    $g = [];
    foreach ($cats as $cid => $c) {
        $rows = []; foreach ($des as $did => $d) if ((int)$d['staff_category_id'] === $cid) $rows[] = ['id' => 'r' . $did, 'label' => $d['designation_name'], 'type' => 'desig', 'd' => [$did], 'phc' => 0, 'hc' => 0];
        if ($rows) $g[] = ['name' => $c['category_name'] ?: $c['category_code'], 'rows' => $rows];
    }
    return ['turnover' => 0, 'var_turnover' => 0, 'margin' => 0, 'basis' => 'final', 'rng' => ['sd' => 1, 'sm' => 0, 'ed' => 31, 'em' => 0], 'groups' => $g];
}
/* the secondary invoice dates of a payroll month (settings: from day sd of month+sm, to day ed of month+em; 31 = month end) */
function rm_range($S, $period) {
    $mk = function ($day, $off) use ($period) { $t = mktime(0, 0, 0, (int)$period['month'] + (int)$off, 1, (int)$period['year']); return date('Y-m-', $t) . sprintf('%02d', min(max(1, (int)$day), (int)date('t', $t))); };
    $r = $S['rng'] ?? []; return [$mk($r['sd'] ?? 1, $r['sm'] ?? 0), $mk($r['ed'] ?? 31, $r['em'] ?? 0)];
}
function rm_turnover($conn, $from, $to, $basis) {
    $col = ['final' => 'final_bill_amount', 'bill' => 'bill_value', 'gross' => 'gross_sales'][$basis] ?? 'final_bill_amount'; $dc = 'COALESCE(bill_date, delivery_date)';
    $q = ls_q($conn, "SELECT COALESCE(SUM(v), 0) FROM (SELECT MAX($col) v FROM secondary_invoice_import_details WHERE $dc BETWEEN '$from' AND '$to' GROUP BY t_code, bill_no, $dc) z");
    return $q ? round((float)mysqli_fetch_row($q)[0], 2) : 0.0;
}
function rm_inputs($conn, $pid) { rm_ensure($conn); $q = ls_q($conn, "SELECT data FROM roi_match_inputs WHERE payroll_period_id = " . (int)$pid); return $q && ($x = mysqli_fetch_row($q)) ? (json_decode((string)$x[0], true) ?: []) : []; }

/* the report of a month from the live data */
function rm_build($conn, $period, $MON) {
    $S = rm_settings($conn, (int)$period['year'], $sFrom); $I = rm_inputs($conn, (int)$period['id']);
    [$from, $to] = rm_range($S, $period);
    $num = function ($v, $d) { return $v === null || $v === '' ? (float)$d : (float)$v; };
    $T = ['u' => $num($I['turnover'] ?? null, $S['turnover'] ?? 0), 'a' => rm_turnover($conn, $from, $to, $S['basis'] ?? 'final'), 'v' => $num($I['var_turnover'] ?? null, $S['var_turnover'] ?? 0)];
    $mg = $num($I['margin'] ?? null, $S['margin'] ?? 0);
    $emps = ls_compute($conn, $period); $used = [];
    $groups = []; $tot = ['uhc' => 0, 'u' => 0, 'ahc' => 0, 'a' => 0];
    foreach ($S['groups'] ?? [] as $g) {
        $rows = []; $st = ['uhc' => 0, 'u' => 0, 'ahc' => 0, 'a' => 0];
        foreach ($g['rows'] ?? [] as $r) {
            $type = $r['type'] ?? 'desig'; $o = ['id' => $r['id'], 'label' => $r['label'], 'type' => $type, 'phc' => null, 'uhc' => null, 'u' => 0.0, 'ahc' => null, 'a' => 0.0, 'names' => []];
            if ($type === 'desig') {
                $o['phc'] = (float)($r['phc'] ?? 0); $o['uhc'] = (float)($r['hc'] ?? 0); $o['u'] = round($o['phc'] * $o['uhc'], 2); $o['ahc'] = 0;
                $ds = array_map('intval', $r['d'] ?? []);
                foreach ($emps as $i => $e) if (!isset($used[$i]) && in_array((int)$e['did'], $ds, true)) { $used[$i] = 1; $o['ahc']++; $o['a'] += $e['benefit']; $o['names'][] = $e['name']; }
                $o['a'] = round($o['a'], 2); $o['aphc'] = $o['ahc'] ? round($o['a'] / $o['ahc'], 2) : null;
            } else {
                $o['u'] = round($num($I['man'][$r['id']]['u'] ?? null, $r['amt'] ?? 0), 2);
                if ($type === 'col') { $cats = $r['cats'] ?? []; $k = $r['col'] ?? 'fuel';
                    foreach ($emps as $e) if (!$cats || in_array($e['cat'], $cats, true)) $o['a'] += (float)($e[$k] ?? 0);
                    $o['a'] = round($o['a'], 2); $o['src'] = (RM_COLS[$k] ?? $k) . ($cats ? ' of ' . implode(', ', $cats) : ''); }
                else $o['a'] = round((float)($I['man'][$r['id']]['a'] ?? 0), 2);
            }
            $o['v'] = round($o['u'] - $o['a'], 2); $o['vhc'] = $o['ahc'] !== null ? $o['ahc'] - $o['uhc'] : null;
            foreach (['uhc', 'u', 'ahc', 'a'] as $k) $st[$k] += (float)($o[$k] ?? 0);
            $rows[] = $o;
        }
        foreach ($st as $k => $v) $tot[$k] += $v;
        $groups[] = ['name' => $g['name'], 'rows' => $rows, 'st' => $st + ['v' => round($st['u'] - $st['a'], 2), 'vhc' => $st['ahc'] - $st['uhc']]];
    }
    $tot['v'] = round($tot['u'] - $tot['a'], 2); $tot['vhc'] = $tot['ahc'] - $tot['uhc'];
    $un = ['n' => 0, 'a' => 0.0, 'd' => []];
    foreach ($emps as $i => $e) if (!isset($used[$i])) { $un['n']++; $un['a'] += $e['benefit']; $un['d'][$e['desig'] ?: '(no designation)'] = ($un['d'][$e['desig'] ?: '(no designation)'] ?? 0) + 1; }
    $gp = ['u' => round($T['u'] * $mg / 100, 2), 'a' => round($T['a'] * $mg / 100, 2), 'v' => round($T['v'] * $mg / 100, 2)];
    return ['period' => ['id' => (int)$period['id'], 'label' => $MON[(int)$period['month']] . ' ' . $period['year']], 'syear' => $sFrom ?: (int)$period['year'],
            'range' => [$from, $to], 'basis' => $S['basis'] ?? 'final', 'turnover' => $T, 'margin' => $mg, 'gp' => $gp, 'groups' => $groups, 'tot' => $tot,
            'roi' => ['u' => round($gp['u'] - $tot['u'], 2), 'a' => round($gp['a'] - $tot['a'], 2), 'v' => round($gp['v'] - $tot['v'], 2)],
            'unmapped' => ['n' => $un['n'], 'a' => round($un['a'], 2), 'd' => $un['d']], 'at' => date('Y-m-d H:i')];
}

/* ── actions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['set_save', 'in_save', 'rep_save', 'rep_delete'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg, $x = []) { echo json_encode(['ok' => $ok, 'msg' => $msg] + $x); exit; };
    $act = $_POST['action']; rm_ensure($conn);
    if (function_exists('rbac_can') && !rbac_can($act === 'rep_delete' ? 'delete' : 'edit', 'roi_match_report')) $out(false, 'Permission blocked for your role.');
    $by = mysqli_real_escape_string($conn, (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system'));
    if ($act === 'set_save') {
        $y = (int)($_POST['year'] ?? 0); $d = json_decode((string)($_POST['data'] ?? ''), true);
        if ($y < 2000 || $y > 2100 || !is_array($d)) $out(false, 'Settings could not be read.');
        $n = function ($v) { return round((float)str_replace(',', '', (string)$v), 4); };
        $c = ['turnover' => $n($d['turnover'] ?? 0), 'var_turnover' => $n($d['var_turnover'] ?? 0), 'margin' => $n($d['margin'] ?? 0), 'basis' => isset(RM_BASIS[$d['basis'] ?? '']) ? $d['basis'] : 'final',
              'rng' => ['sd' => max(1, min(31, (int)($d['rng']['sd'] ?? 1))), 'sm' => max(-1, min(0, (int)($d['rng']['sm'] ?? 0))), 'ed' => max(1, min(31, (int)($d['rng']['ed'] ?? 31))), 'em' => max(-1, min(1, (int)($d['rng']['em'] ?? 0)))], 'groups' => []];
        foreach ($d['groups'] ?? [] as $g) {
            $gg = ['name' => trim((string)($g['name'] ?? '')) ?: 'Group', 'rows' => []];
            foreach ($g['rows'] ?? [] as $r) {
                $t = in_array($r['type'] ?? '', ['desig', 'col', 'manual'], true) ? $r['type'] : 'desig';
                $id = preg_replace('/[^\w-]/', '', (string)($r['id'] ?? '')) ?: 'r' . substr(md5(uniqid('', true)), 0, 8);
                $rr = ['id' => $id, 'label' => trim((string)($r['label'] ?? '')) ?: 'Row', 'type' => $t];
                if ($t === 'desig') $rr += ['d' => array_values(array_unique(array_map('intval', $r['d'] ?? []))), 'phc' => $n($r['phc'] ?? 0), 'hc' => $n($r['hc'] ?? 0)];
                else $rr += ['amt' => $n($r['amt'] ?? 0)] + ($t === 'col' ? ['col' => isset(RM_COLS[$r['col'] ?? '']) ? $r['col'] : 'fuel', 'cats' => array_values(array_filter(array_map('strval', $r['cats'] ?? [])))] : []);
                $gg['rows'][] = $rr;
            }
            $c['groups'][] = $gg;
        }
        $js = mysqli_real_escape_string($conn, json_encode($c, JSON_UNESCAPED_UNICODE));
        $ok = ls_q($conn, "REPLACE INTO roi_match_settings (year, data, updated_by, updated_at) VALUES ($y, '$js', '$by', NOW())");
        if ($ok) ls_q($conn, "INSERT INTO roi_match_settings_log (year, data, saved_by, saved_at) VALUES ($y, '$js', '$by', NOW())");
        $out((bool)$ok, $ok ? 'Settings saved.' : 'Could not save: ' . mysqli_error($conn));
    }
    $pp = null; foreach ($periods as $p) if ((int)$p['id'] === (int)($_POST['period_id'] ?? 0)) $pp = $p;
    if (!$pp) $out(false, 'Choose a payroll month.'); $ppid = (int)$pp['id'];
    if ($act === 'in_save') {                              /* turnover / margin / manual amounts of the month, saved as typed */
        $I = rm_inputs($conn, $ppid); $f = (string)($_POST['field'] ?? ''); $raw = trim(str_replace(',', '', (string)($_POST['value'] ?? '')));
        if ($raw !== '' && !is_numeric($raw)) $out(false, 'Enter a number.');
        $v = $raw === '' ? null : round((float)$raw, 4);
        if (in_array($f, ['turnover', 'var_turnover', 'margin'], true)) { if ($v === null) unset($I[$f]); else $I[$f] = $v; }
        elseif (preg_match('/^man\.([\w-]+)\.(u|a)$/', $f, $m)) { if ($v === null) unset($I['man'][$m[1]][$m[2]]); else $I['man'][$m[1]][$m[2]] = $v; }
        else $out(false, 'Unknown field.');
        $js = mysqli_real_escape_string($conn, json_encode($I));
        $ok = ls_q($conn, "REPLACE INTO roi_match_inputs (payroll_period_id, data, updated_by, updated_at) VALUES ($ppid, '$js', '$by', NOW())");
        $out((bool)$ok, $ok ? 'Saved.' : 'Could not save: ' . mysqli_error($conn));
    }
    if ($act === 'rep_delete') { $ok = ls_q($conn, "DELETE FROM roi_match_reports WHERE payroll_period_id = $ppid"); $out((bool)$ok, $ok ? 'Deleted.' : 'Could not delete: ' . mysqli_error($conn)); }
    $js = mysqli_real_escape_string($conn, json_encode(rm_build($conn, $pp, $MON), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    $ok = ls_q($conn, "INSERT INTO roi_match_reports (payroll_period_id, data, created_by, created_at, updated_by, updated_at) VALUES ($ppid, '$js', '$by', NOW(), '$by', NOW())
                       ON DUPLICATE KEY UPDATE data = VALUES(data), updated_by = VALUES(updated_by), updated_at = NOW()");
    $out((bool)$ok, $ok ? 'Saved.' : 'Could not save: ' . mysqli_error($conn));
}

/* ── page ── */
$saved = null; $R = null; $live = !empty($_GET['live']);
if ($period) {
    rm_ensure($conn);
    $q = ls_q($conn, "SELECT * FROM roi_match_reports WHERE payroll_period_id = " . (int)$period['id']);
    if ($q && ($x = mysqli_fetch_assoc($q))) { $saved = $x; $saved['d'] = json_decode((string)$x['data'], true) ?: null; }
    $R = $saved && $saved['d'] && !$live ? $saved['d'] : rm_build($conn, $period, $MON);
}
$showSaved = $saved && $saved['d'] && !$live;
$edit = $R && !$showSaved && !($period && strtolower((string)$period['status']) === 'closed');
$locked = $period && strtolower((string)$period['status']) === 'closed';
/* settings window: the year of the month (or ?year=) */
$sYear = (int)($_GET['year'] ?? ($period['year'] ?? date('Y')));
$SET = rm_settings($conn, $sYear, $setFrom); [$CATS, $DES] = rm_lists($conn);
$LOG = []; $q = ls_q($conn, "SELECT id, year, saved_by, saved_at FROM roi_match_settings_log WHERE year = $sYear ORDER BY id DESC LIMIT 15"); while ($q && ($x = mysqli_fetch_assoc($q))) $LOG[] = $x;
$years = range((int)date('Y') + 1, 2024);
$num = function ($v, $dp = 2) { if ($v === null || $v === '') return ''; return abs($v) < 0.005 ? '-' : ($v < 0 ? '(' . number_format(-$v, $dp) . ')' : number_format($v, $dp)); };
$hc = function ($v) { if ($v === null) return ''; return abs($v) < 0.005 ? '-' : ($v < 0 ? '(' . rtrim(rtrim(number_format(-$v, 2), '0'), '.') . ')' : rtrim(rtrim(number_format($v, 2), '0'), '.')); };
$plabel = $R ? $R['period']['label'] : '';
$back = (!empty($_SERVER['HTTP_REFERER']) && strpos((string)$_SERVER['HTTP_REFERER'], 'roi_match_report.php') === false) ? $_SERVER['HTTP_REFERER'] : 'live_salary_sheet.php';
/* an input cell (live, editable month) or the figure */
$inp = function ($field, $v, $pct = false) use ($edit, $num, $h) {
    if (!$edit) return $pct ? $num($v) . '%' : $num($v);
    return '<input class="in" data-f="' . $h($field) . '" value="' . $h($v === null ? '' : number_format((float)$v, 2)) . '"' . ($pct ? ' style="width:48px"' : '') . '>' . ($pct ? '%' : '');   /* 1,234,567.00 */
};
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ROI Match<?= $plabel ? ' — ' . $h($plabel) : '' ?></title>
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
.btn.del{background:linear-gradient(#e8908e,#c0504d 55%,#a33f3c);border-color:#8f3533} .btn:disabled{opacity:.5;cursor:default} .btn.sm{height:22px;padding:0 8px;font-size:10.5px}
.bar{flex:none;display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:5px 8px;background:#f6f5f0;border-bottom:1px solid #a7a9ad}
.bar label{font-weight:bold;color:#55585e} .sp{flex:1}
select,.bar select{font:11px var(--f);height:22px;border:1px solid #8e909a;border-radius:2px;padding:0 4px;background:#fff}
.tag{display:inline-block;padding:2px 8px;border-radius:10px;font-weight:bold} .tag.s{background:#f3e8ff;color:#7c3aed;border:1px solid #c4b5fd} .tag.l{background:#e9f7ec;color:#1e6b34;border:1px solid #9fd4ae}
.kpis{flex:none;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;padding:6px 8px}
.kpi{border:1px solid #a7a9ad;background:#f6f5f0;padding:4px 8px} .kpi .k{font-weight:bold;color:#55585e;font-size:10px;text-transform:uppercase}
.kpi .v{font-size:15px;font-weight:bold;font-variant-numeric:tabular-nums;color:var(--ob-navy);margin-top:1px} .kpi .v.bad{color:var(--neg)} .kpi .v.ok{color:#1e6b34}
.scroll{flex:1;min-height:0;overflow:auto;padding:0 8px 8px}
.title{background:linear-gradient(#e9f0f8,#DCE6F1 50%,#B8CCE4);border:1px solid var(--ob-line);color:var(--ob-navy);font-weight:bold;font-size:13px;text-align:center;padding:4px;letter-spacing:.06em;margin-top:6px}
table{border-collapse:collapse;font-variant-numeric:tabular-nums;font-size:11px;background:#fff}
#rmT{width:auto;margin-top:4px;font-size:10.5px} .rep{display:inline-block;min-width:0;max-width:100%} .rep .title{margin-top:4px;font-size:12px;padding:3px 8px}
#rmT td{padding:1px 6px;height:17px} #rmT th{padding:2px 6px;font-size:10.5px} #rmT td.n{min-width:84px} #rmT td.c{min-width:30px}
th,td{border:1px solid var(--grid);padding:2px 6px;height:20px;white-space:nowrap}
thead th{background:linear-gradient(#3a64a0,var(--ob-navy));color:#fff;border-color:#173a63;text-align:center;position:sticky;top:0;z-index:1}
th.gU{background:linear-gradient(#5b87c6,#2E5A8E)} th.gA{background:linear-gradient(#4fa36a,#2e7d46)} th.gV{background:linear-gradient(#ffd966,#f0b400);color:#3a2c00}
td.n{text-align:right} td.c{text-align:center} td.neg{color:var(--neg)} .pos{color:#1e6b34}
tr.h1 td{background:var(--ob-pale);color:var(--ob-navy);font-weight:bold;font-size:11.5px}
tr.t td{font-weight:bold;background:#eef2f7} tr.g td{font-weight:bold;background:#fff3c4;border-top:2px solid #d9b300;font-size:12px}
tr.r:hover td{background:#fff1a8} td.i{color:#8e909a;font-size:10px}
input.in{width:96px;height:16px;font:bold 10.5px var(--f);text-align:right;border:1px solid var(--ob-line);border-radius:2px;padding:0 4px;background:#fffdf0}
input.in.ok{background:#e9f7ec} input.in.err{background:#fdecea}
.msg{margin:6px 8px 0;padding:4px 8px;border:1px solid #f1c48a;background:#fff7ed;color:#9a3412}
.note{color:#55585e;font-size:10px;margin-top:4px;line-height:1.4;white-space:normal;width:0;min-width:100%}
/* settings window */
.mdl{position:fixed;inset:0;background:rgba(30,32,36,.45);display:none;align-items:center;justify-content:center;z-index:8;padding:12px}.mdl.on{display:flex}
.mbox{width:min(1200px,100%);max-height:94vh;display:flex;flex-direction:column;background:var(--win);border:1px solid #4a4c52;border-radius:7px;box-shadow:0 10px 30px rgba(0,0,0,.4);overflow:hidden}
.mbody{overflow:auto;padding:8px}
.sc{border:1px solid #a7a9ad;background:#fff;margin-bottom:8px} .sc h3{margin:0;padding:4px 8px;font-size:11px;color:#fff;background:linear-gradient(#3a64a0,var(--ob-navy));display:flex;align-items:center;gap:8px}
.sc h3 input{font:bold 11px var(--f);height:20px;border:1px solid #173a63;border-radius:2px;padding:0 4px;width:260px}
.sf{display:flex;flex-wrap:wrap;gap:10px 18px;padding:8px} .sf label{display:flex;flex-direction:column;gap:2px;font-weight:bold;color:#55585e}
.sf input,.sf select,.sc td input,.sc td select{font:11px var(--f);height:22px;border:1px solid #8e909a;border-radius:2px;padding:0 4px;background:#fff}
.sc table{width:100%} .sc td{white-space:normal;vertical-align:middle} .sc td input.nm{width:100%} .sc td input.am{width:100px;text-align:right}
.x{color:var(--neg);cursor:pointer;font-weight:bold;font-size:13px;text-decoration:none}
.select2-container{font:11px var(--f)}
.select2-container--default .select2-selection--single{height:22px;border:1px solid #8e909a;border-radius:2px}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:20px;padding-left:5px}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:20px}
.select2-container--default .select2-selection--multiple{min-height:22px;border:1px solid #8e909a;border-radius:2px;padding:0 2px 2px}
.select2-container--default .select2-selection--multiple .select2-selection__choice{margin-top:2px;font-size:10.5px;background:var(--ob-pale);border-color:var(--ob-acc)}
.select2-container .select2-search--inline .select2-search__field{margin-top:3px;height:16px;font:11px var(--f)}
.select2-dropdown{font:11px var(--f);border-color:var(--ob-line);z-index:20} .select2-results__option{padding:3px 6px}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable{background:var(--ob-acc);color:#fff}
@media (max-width:1000px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))} body{padding:4px}}
@media print{body{background:#fff;padding:0}.win{border:0;box-shadow:none;height:auto}.bar,.tb .btn,.kpis{display:none}.scroll{overflow:visible}thead th{position:static}input.in{border:0;background:none}}
</style></head><body>
<div class="win">
  <div class="tb">
    <a href="<?= $h($back) ?>" class="btn" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1><i class="fa-solid fa-chart-pie"></i> ROI Match — Payroll Cost Analysis<?= $plabel ? ' — ' . $h($plabel) : '' ?></h1>
    <button class="btn" onclick="document.getElementById('rmS').classList.add('on')"><i class="fa-solid fa-gear"></i> Settings</button>
    <?php if ($period): ?>
      <button class="btn pri" id="rmSave" onclick="rmSave()"<?= $locked ? ' disabled title="This payroll month is closed"' : '' ?>><i class="fa-solid fa-floppy-disk"></i> <?= $saved ? 'Save again (live data)' : 'Save' ?></button>
      <?php if ($saved): ?><button class="btn del" onclick="rmDel()"<?= $locked ? ' disabled' : '' ?>><i class="fa-solid fa-trash"></i> Delete saved</button><?php endif; ?>
    <?php endif; ?>
    <button class="btn" onclick="rmExport()"><i class="fa-solid fa-file-excel"></i> Export Excel</button>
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
    <?php if ($R): ?><span style="color:#55585e">Secondary invoices <b><?= $h(date('d M Y', strtotime($R['range'][0]))) ?> – <?= $h(date('d M Y', strtotime($R['range'][1]))) ?></b> (<?= $h(RM_BASIS[$R['basis']] ?? $R['basis']) ?>) · settings of <?= (int)$R['syear'] ?></span><?php endif; ?>
    <span class="sp"></span>
    <span style="color:#55585e"><?php if ($showSaved): ?>Saved <?= $h(date('d M Y H:i', strtotime($saved['updated_at'] ?: $saved['created_at']))) ?> by <b><?= $h($saved['updated_by'] ?: $saved['created_by']) ?></b><?php else: ?>live data <?= $h(date('d M Y H:i')) ?><?php endif; ?></span>
  </form>
  <?php if (!$R): ?><div class="msg">Choose a payroll month.</div><?php else: $T = $R['turnover']; $tt = $R['tot']; ?>
  <?php if ($R['unmapped']['n']): ?><div class="msg"><b><?= (int)$R['unmapped']['n'] ?></b> employee(s) of the month are in no designation row (Total Benefit <?= $num($R['unmapped']['a']) ?>):
    <?= $h(implode(', ', array_map(function ($k, $v) { return $k . ' (' . $v . ')'; }, array_keys($R['unmapped']['d']), $R['unmapped']['d']))) ?> — add them in Settings.</div><?php endif; ?>
  <div class="kpis">
    <div class="kpi"><div class="k">Actual Turnover</div><div class="v"><?= $num($T['a']) ?></div></div>
    <div class="kpi"><div class="k">Gross Profit (Actual)</div><div class="v"><?= $num($R['gp']['a']) ?></div></div>
    <div class="kpi"><div class="k">Payroll Cost (Actual)</div><div class="v"><?= $num($tt['a']) ?></div></div>
    <div class="kpi"><div class="k">Payroll Cost Variance (Unilever − Actual)</div><div class="v <?= $tt['v'] < 0 ? 'bad' : 'ok' ?>"><?= $num($tt['v']) ?></div></div>
    <div class="kpi"><div class="k">Head Count — Unilever / Actual</div><div class="v"><?= $hc($tt['uhc']) ?> / <?= $hc($tt['ahc']) ?></div></div>
  </div>
  <div class="scroll"><div class="rep">
    <div class="title">YELO LOGISTICS — PAYROLL COST ANALYSIS — <?= $h(strtoupper($plabel)) ?></div>
    <table id="rmT">
      <thead><tr><th style="text-align:left">YELO LOGISTICS — ROI</th><th class="gU">Per Head Cost</th><th class="gU">HC</th><th class="gU">Unilever</th><th class="gA">HC</th><th class="gA">Actual</th><th class="gV">HC</th><th class="gV">Variance</th></tr></thead>
      <tbody>
        <tr class="r"><td><b>Total Turnover</b></td><td></td><td></td><td class="n"><?= $inp('turnover', $T['u']) ?></td><td></td>
          <td class="n" title="Secondary invoices <?= $h($R['range'][0] . ' – ' . $R['range'][1]) ?>"><?= $num($T['a']) ?></td><td></td><td class="n"><?= $inp('var_turnover', $T['v']) ?></td></tr>
        <tr class="r"><td><b>Margin</b> <span class="i">(one margin for all three)</span></td><td></td><td></td><td class="n"><?= $inp('margin', $R['margin'], true) ?></td><td></td><td class="n"><?= $num($R['margin']) ?>%</td><td></td><td class="n"><?= $num($R['margin']) ?>%</td></tr>
        <tr class="t"><td>Gross Profit</td><td></td><td></td><td class="n"><?= $num($R['gp']['u']) ?></td><td></td><td class="n"><?= $num($R['gp']['a']) ?></td><td></td><td class="n"><?= $num($R['gp']['v']) ?></td></tr>
        <?php foreach ($R['groups'] as $g): ?>
          <tr class="h1"><td colspan="8"><?= $h($g['name']) ?></td></tr>
          <?php foreach ($g['rows'] as $r): $man = $r['type'] === 'manual'; $cl = $r['type'] !== 'desig'; ?>
          <tr class="r"><td><?= $h($r['label']) ?><?= !empty($r['src']) ? ' <span class="i">' . $h($r['src']) . '</span>' : '' ?></td>
            <td class="n"><?= $r['phc'] !== null ? $num($r['phc']) : '' ?></td><td class="c"><?= $hc($r['uhc']) ?></td>
            <td class="n"><?= $cl ? $inp('man.' . $r['id'] . '.u', $r['u']) : $num($r['u']) ?></td>
            <td class="c"><?= $hc($r['ahc']) ?></td>
            <td class="n"<?= !empty($r['names']) ? ' title="' . $h(implode("\n", $r['names']) . ($r['aphc'] !== null ? "\nPer head: " . number_format($r['aphc'], 2) : '')) . '"' : '' ?>><?= $man ? $inp('man.' . $r['id'] . '.a', $r['a']) : $num($r['a']) ?></td>
            <td class="c<?= ($r['vhc'] ?? 0) < 0 ? ' neg' : '' ?>"><?= $r['vhc'] !== null ? $hc($r['vhc']) : '' ?></td>
            <td class="n<?= $r['v'] < 0 ? ' neg' : '' ?>"><?= $num($r['v']) ?></td></tr>
          <?php endforeach; $s = $g['st']; ?>
          <tr class="t"><td>Total — <?= $h($g['name']) ?></td><td></td><td class="c"><?= $hc($s['uhc']) ?></td><td class="n"><?= $num($s['u']) ?></td><td class="c"><?= $hc($s['ahc']) ?></td><td class="n"><?= $num($s['a']) ?></td>
            <td class="c<?= $s['vhc'] < 0 ? ' neg' : '' ?>"><?= $hc($s['vhc']) ?></td><td class="n<?= $s['v'] < 0 ? ' neg' : '' ?>"><?= $num($s['v']) ?></td></tr>
        <?php endforeach; ?>
        <tr class="g"><td>Total Payroll Cost</td><td></td><td class="c"><?= $hc($tt['uhc']) ?></td><td class="n"><?= $num($tt['u']) ?></td><td class="c"><?= $hc($tt['ahc']) ?></td><td class="n"><?= $num($tt['a']) ?></td>
          <td class="c<?= $tt['vhc'] < 0 ? ' neg' : '' ?>"><?= $hc($tt['vhc']) ?></td><td class="n<?= $tt['v'] < 0 ? ' neg' : '' ?>"><?= $num($tt['v']) ?></td></tr>
        <tr class="t"><td>Gross Profit − Payroll Cost</td><td></td><td></td><td class="n<?= $R['roi']['u'] < 0 ? ' neg' : '' ?>"><?= $num($R['roi']['u']) ?></td><td></td>
          <td class="n<?= $R['roi']['a'] < 0 ? ' neg' : '' ?>"><?= $num($R['roi']['a']) ?></td><td></td><td class="n<?= $R['roi']['v'] < 0 ? ' neg' : '' ?>"><?= $num($R['roi']['v']) ?></td></tr>
      </tbody>
    </table>
    <div class="note">Unilever = per head cost × HC from the Settings · Actual = the month's employees of the row's designations and their Total Benefit (Live Salary Sheet) · Variance = Unilever − Actual, HC = Actual − Unilever.
      <?php if ($edit): ?>Turnover, margin and the manual amounts are saved as you type (this month only; empty = the Settings value).<?php endif; ?></div>
  </div></div>
  <?php endif; ?>
</div>

<!-- settings -->
<div class="mdl" id="rmS"><div class="mbox">
  <div class="tb"><h1><i class="fa-solid fa-gear"></i> ROI Match Settings — <?= (int)$sYear ?></h1>
    <label style="font-weight:bold;color:#55585e">Year</label>
    <select onchange="location.href='?period_id=<?= (int)$pid ?>&year=' + this.value + '#settings'"><?php foreach ($years as $y): ?><option<?= $y === $sYear ? ' selected' : '' ?>><?= $y ?></option><?php endforeach; ?></select>
    <button class="btn pri" onclick="rmSetSave()"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button>
    <button class="btn" onclick="document.getElementById('rmS').classList.remove('on')"><i class="fa-solid fa-xmark"></i> Close</button></div>
  <div class="mbody">
    <?php if ($setFrom !== $sYear): ?><div class="msg" style="margin:0 0 8px"><?= $setFrom ? 'No settings saved for ' . (int)$sYear . ' — showing ' . (int)$setFrom . '; save to keep them for ' . (int)$sYear . '.' : 'No settings saved yet — rows made from the staff categories and designations; enter the Unilever figures and save.' ?></div><?php endif; ?>
    <div class="sc"><h3>Turnover, margin and secondary invoices</h3>
      <div class="sf">
        <label>Unilever Total Turnover <input id="sT" class="am" value="<?= $h($SET['turnover'] ?? 0) ?>" style="width:140px;text-align:right"></label>
        <label>Variance Total Turnover <input id="sV" value="<?= $h($SET['var_turnover'] ?? 0) ?>" style="width:140px;text-align:right"></label>
        <label>Margin % (all three) <input id="sM" value="<?= $h($SET['margin'] ?? 0) ?>" style="width:90px;text-align:right"></label>
        <label>Actual = secondary invoice <select id="sB"><?php foreach (RM_BASIS as $k => $v): ?><option value="<?= $k ?>"<?= ($SET['basis'] ?? 'final') === $k ? ' selected' : '' ?>><?= $h($v) ?></option><?php endforeach; ?></select></label>
        <label>Invoice range of a payroll month
          <span style="font-weight:normal">from day <input id="sSd" value="<?= (int)($SET['rng']['sd'] ?? 1) ?>" style="width:42px"> of
            <select id="sSm"><option value="0"<?= (int)($SET['rng']['sm'] ?? 0) === 0 ? ' selected' : '' ?>>the payroll month</option><option value="-1"<?= (int)($SET['rng']['sm'] ?? 0) === -1 ? ' selected' : '' ?>>the month before</option></select>
            to day <input id="sEd" value="<?= (int)($SET['rng']['ed'] ?? 31) ?>" style="width:42px"> of
            <select id="sEm"><option value="0"<?= (int)($SET['rng']['em'] ?? 0) === 0 ? ' selected' : '' ?>>the payroll month</option><option value="-1"<?= (int)($SET['rng']['em'] ?? 0) === -1 ? ' selected' : '' ?>>the month before</option><option value="1"<?= (int)($SET['rng']['em'] ?? 0) === 1 ? ' selected' : '' ?>>the month after</option></select>
            <span class="i">(31 = month end)</span></span></label>
      </div></div>
    <div id="sG"></div>
    <button class="btn" onclick="rmGroupAdd()"><i class="fa-solid fa-plus"></i> Add group</button>
    <?php if ($LOG): ?><div class="sc" style="margin-top:8px"><h3><i class="fa-solid fa-clock-rotate-left"></i> Saved settings of <?= (int)$sYear ?></h3>
      <div class="sf" style="display:block"><?php foreach ($LOG as $l): ?><div><?= $h(date('d M Y H:i', strtotime($l['saved_at']))) ?> — <?= $h($l['saved_by']) ?></div><?php endforeach; ?></div></div><?php endif; ?>
  </div>
</div></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
var RM_PID = <?= (int)$pid ?>, RM_YEAR = <?= (int)$sYear ?>;
var RM_SET = <?= json_encode($SET, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
var RM_DES = <?= json_encode(array_values(array_map(function ($d) use ($CATS) { return ['id' => (int)$d['id'], 'n' => $d['designation_name'], 'c' => $CATS[(int)$d['staff_category_id']]['category_code'] ?? '']; }, $DES)), JSON_UNESCAPED_UNICODE) ?>;
var RM_CATS = <?= json_encode(array_values(array_filter(array_unique(array_merge(array_map(function ($c) { return strtoupper((string)$c['category_code']); }, $CATS), ['OTH']))))) ?>;
var RM_COLS = <?= json_encode(RM_COLS) ?>;
function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
if (window.jQuery && jQuery.fn.select2) jQuery('.bar select[name=period_id]').select2({width: '200px', minimumResultsForSearch: 8});
function rmPost(data){
  var fd = new FormData(); Object.keys(data).forEach(function(k){ fd.append(k, data[k]); }); if (!data.period_id) fd.append('period_id', RM_PID);
  return fetch(location.pathname + location.search, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); });
}
/* month inputs: saved as typed (on leaving the box / Enter), then the figures are worked out again */
document.querySelectorAll('input.in').forEach(function(i){
  i.dataset.o = i.value.replace(/,/g, '');
  i.addEventListener('focus', function(){ i.value = i.value.replace(/,/g, ''); i.select(); });   /* typed without the thousands commas */
  i.addEventListener('blur', function(){ var v = i.value.replace(/,/g, '').trim(); if (v === i.dataset.o && v !== '' && !isNaN(+v)) i.value = (+v).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); });
  var go = function(){ var v = i.value.replace(/,/g, '').trim(); if (v === i.dataset.o) return; if (v !== '' && isNaN(+v)) { i.classList.add('err'); return; }
    rmPost({action: 'in_save', field: i.dataset.f, value: v}).then(function(j){ if (!j.ok) { i.classList.add('err'); alert(j.msg || 'Could not save.'); return; }
      i.classList.add('ok'); try { sessionStorage.setItem('rmY', document.querySelector('.scroll').scrollTop); } catch (e) {} location.reload(); }).catch(function(){ i.classList.add('err'); }); };
  i.addEventListener('change', go); i.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); i.blur(); } });
});
try { var y = sessionStorage.getItem('rmY'); if (y !== null) { sessionStorage.removeItem('rmY'); var sc = document.querySelector('.scroll'); if (sc) sc.scrollTop = +y; } } catch (e) {}
function rmSave(){
  <?php if ($saved): ?>if (!confirm('Save the report again from the live data? The saved copy is replaced.')) return;<?php endif; ?>
  var b = document.getElementById('rmSave'); b.disabled = true;
  rmPost({action: 'rep_save'}).then(function(j){ if (!j.ok) { alert(j.msg || 'Could not save.'); b.disabled = false; return; } location.href = '?period_id=' + RM_PID; })
    .catch(function(){ alert('Could not save (network / session).'); b.disabled = false; });
}
function rmDel(){
  if (!confirm('Delete the saved ROI Match report of this month?')) return;
  rmPost({action: 'rep_delete'}).then(function(j){ if (!j.ok) { alert(j.msg || 'Could not delete.'); return; } location.href = '?period_id=' + RM_PID; })
    .catch(function(){ alert('Could not delete (network / session).'); });
}
function rmExport(){
  var t = document.getElementById('rmT'); if (!t) return;
  var go = function(){
    var c = t.cloneNode(true); c.querySelectorAll('input.in').forEach(function(i){ var td = i.parentNode; td.textContent = i.value.replace(/,/g, '') + (td.textContent.indexOf('%') >= 0 ? '%' : ''); });
    var wb = XLSX.utils.table_to_book(c, {sheet: 'ROI Match', raw: false}); XLSX.writeFile(wb, 'ROI_Match_<?= $h(preg_replace('/\W+/', '_', $plabel)) ?>.xlsx');
  };
  if (window.XLSX) return go();
  var s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js'; s.onload = go; s.onerror = function(){ alert('Could not load the Excel library (internet needed).'); }; document.head.appendChild(s);
}

/* ── settings editor: groups → rows ── */
function rmRowHtml(r){
  var t = r.type || 'desig';
  var typeSel = '<select class="rT">' + [['desig', 'Designations (HC × per head cost)'], ['col', 'Live Salary Sheet column'], ['manual', 'Manual amount']].map(function(o){ return '<option value="' + o[0] + '"' + (o[0] === t ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>';
  var what;
  if (t === 'desig') what = '<select class="rD" multiple style="width:100%">' + RM_DES.map(function(d){ return '<option value="' + d.id + '"' + ((r.d || []).indexOf(d.id) >= 0 ? ' selected' : '') + '>' + esc(d.n) + (d.c ? ' (' + esc(d.c) + ')' : '') + '</option>'; }).join('') + '</select>';
  else if (t === 'col') what = '<select class="rC">' + Object.keys(RM_COLS).map(function(k){ return '<option value="' + k + '"' + (k === (r.col || 'fuel') ? ' selected' : '') + '>' + esc(RM_COLS[k]) + '</option>'; }).join('') + '</select> of '
       + '<select class="rK" multiple style="width:55%">' + RM_CATS.map(function(c){ return '<option' + ((r.cats || []).indexOf(c) >= 0 ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join('') + '</select>';
  else what = '<span class="i">Actual entered on the report each month</span>';
  var uni = t === 'desig' ? 'Per head <input class="am rP" value="' + esc(r.phc || 0) + '"> HC <input class="am rH" value="' + esc(r.hc || 0) + '" style="width:60px">'
                          : 'Amount <input class="am rA" value="' + esc(r.amt || 0) + '">';
  return '<tr data-id="' + esc(r.id || '') + '"><td style="width:22%"><input class="nm rL" value="' + esc(r.label || '') + '"></td><td style="width:16%">' + typeSel + '</td><td>' + what + '</td><td style="width:270px">' + uni + '</td>'
       + '<td style="width:60px;text-align:center"><a class="x" title="Up" onclick="rmMove(this,-1)">↑</a> <a class="x" title="Down" onclick="rmMove(this,1)">↓</a> <a class="x" title="Remove row" onclick="rmRowDel(this)">✕</a></td></tr>';
}
function rmGroupHtml(g){
  return '<div class="sc rg"><h3>Group <input class="gN" value="' + esc(g.name || '') + '"><span class="sp" style="flex:1"></span>'
       + '<button class="btn sm" onclick="rmRowAdd(this)"><i class="fa-solid fa-plus"></i> Row</button> <a class="x" style="color:#fff" title="Remove group" onclick="rmGroupDel(this)">✕</a></h3>'
       + '<table><thead><tr><th>Row</th><th>Type</th><th>Employees / source</th><th>Unilever</th><th></th></tr></thead><tbody>' + (g.rows || []).map(rmRowHtml).join('') + '</tbody></table></div>';
}
function rmS2(el){ if (window.jQuery && jQuery.fn.select2) jQuery(el).find('select.rD, select.rK').each(function(){ if (!jQuery(this).data('select2')) jQuery(this).select2({width: 'style', dropdownParent: jQuery('#rmS'), placeholder: 'Choose…'}); }); }
function rmRender(){ var b = document.getElementById('sG'); b.innerHTML = (RM_SET.groups || []).map(rmGroupHtml).join(''); rmS2(b); }
function rmGroupAdd(){ var d = document.createElement('div'); d.innerHTML = rmGroupHtml({name: 'New group', rows: [{type: 'desig'}]}); var g = d.firstChild; document.getElementById('sG').appendChild(g); rmS2(g); }
function rmGroupDel(a){ if (confirm('Remove this group and its rows?')) a.closest('.rg').remove(); }
function rmRowAdd(b){ var tb = b.closest('.rg').querySelector('tbody'); var t = document.createElement('tbody'); t.innerHTML = rmRowHtml({type: 'desig'}); var tr = t.firstChild; tb.appendChild(tr); rmS2(tr); }
function rmRowDel(a){ a.closest('tr').remove(); }
function rmMove(a, d){ var tr = a.closest('tr'), o = d < 0 ? tr.previousElementSibling : tr.nextElementSibling; if (!o) return; if (d < 0) o.before(tr); else o.after(tr); }
document.addEventListener('change', function(e){                                  /* row type changed → its fields */
  if (!e.target.classList.contains('rT')) return; var tr = e.target.closest('tr'), r = rmRowRead(tr); r.type = e.target.value;
  var t = document.createElement('tbody'); t.innerHTML = rmRowHtml(r); var n = t.firstChild; tr.replaceWith(n); rmS2(n);
});
function rmVal(tr, c){ var x = tr.querySelector(c); return x ? x.value : ''; }
function rmRowRead(tr){
  var sel = function(c){ var s = tr.querySelector(c); return s ? [].filter.call(s.options, function(o){ return o.selected; }).map(function(o){ return o.value; }) : []; };
  return {id: tr.dataset.id, label: rmVal(tr, '.rL'), type: rmVal(tr, '.rT'), d: sel('.rD').map(Number), phc: rmVal(tr, '.rP'), hc: rmVal(tr, '.rH'), amt: rmVal(tr, '.rA'), col: rmVal(tr, '.rC'), cats: sel('.rK')};
}
function rmSetSave(){
  var d = {turnover: rmVal(document, '#sT'), var_turnover: rmVal(document, '#sV'), margin: rmVal(document, '#sM'), basis: rmVal(document, '#sB'),
           rng: {sd: rmVal(document, '#sSd'), sm: rmVal(document, '#sSm'), ed: rmVal(document, '#sEd'), em: rmVal(document, '#sEm')}, groups: []};
  document.querySelectorAll('#sG .rg').forEach(function(g){ d.groups.push({name: g.querySelector('.gN').value, rows: [].map.call(g.querySelectorAll('tbody tr'), rmRowRead)}); });
  rmPost({action: 'set_save', year: RM_YEAR, data: JSON.stringify(d)}).then(function(j){ if (!j.ok) { alert(j.msg || 'Could not save.'); return; } location.href = '?period_id=' + RM_PID + '&year=' + RM_YEAR; })
    .catch(function(){ alert('Could not save (network / session).'); });
}
rmRender();
if (location.hash === '#settings') document.getElementById('rmS').classList.add('on');
document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && !document.querySelector('.select2-container--open')) document.getElementById('rmS').classList.remove('on'); }, true);
</script>
</body></html>
