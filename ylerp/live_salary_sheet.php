<?php
/**
 * live_salary_sheet.php — Live Salary Sheet: every employee's salary for a payroll month in one full-screen table,
 * with the columns of salary_excel_generate.php, worked out from LIVE data (not the saved salary sheets):
 *   attendance + special holidays (norm days), employee profile (basic, no pay days, welfare, donations, retention …),
 *   approved salary advances of the month, approved loans (monthly instalment), EPF / ETF settings,
 *   reimbursements saved for the month in Incentive Entry (else the profile), SR fuel entries.
 * Incentives come from the Incentives Sheet table (incentive_sheet_entries, incentive_sheet_lib.php) by staff category;
 * before November 2026 that table is filled from the old Incentive Entries.
 * Adjustments: click a name → add / edit / remove Payroll Header items (additions or deductions) for the month
 *   (live_salary_adjustments) — added to Other Additions / Other Deductions.
 */
include 'config.php';
@include_once __DIR__ . '/auth.php';
if (function_exists('requireLogin')) requireLogin();
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
date_default_timezone_set('Asia/Colombo');

function ls_q($conn, $sql) { try { return mysqli_query($conn, $sql); } catch (Throwable $e) { return false; } }
function ls_cols($conn, $t) { static $c = []; if (!isset($c[$t])) { $c[$t] = []; $r = ls_q($conn, "SHOW COLUMNS FROM `$t`"); while ($r && ($x = mysqli_fetch_assoc($r))) $c[$t][$x['Field']] = 1; } return $c[$t]; }
function ls_has_table($conn, $t) { $r = ls_q($conn, "SHOW TABLES LIKE '$t'"); return $r && mysqli_num_rows($r) > 0; }
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };

const LS_CATS = ['SR' => 'Sales Representatives', 'MR' => 'Merchandisers', 'CC' => 'Cash Collectors', 'ACC' => 'Assistant Cash Collectors', 'ST' => 'Store Staff', 'OFF' => 'Office Staff', 'OTH' => 'Other Staff (no salary sheet category)'];
const LS_CAT_ALIAS = ['SACC' => 'CC'];          /* the CC salary sheet also pays SACC */

/* ── payroll months ── */
$periods = []; $r = ls_q($conn, "SELECT id, year, month, status FROM payroll_periods ORDER BY year DESC, month DESC");
while ($r && ($x = mysqli_fetch_assoc($r))) $periods[] = $x;
$pid = (int)($_GET['period_id'] ?? 0);
if (!$pid && $periods) { foreach ($periods as $p) if (strtolower((string)$p['status']) === 'open') { $pid = (int)$p['id']; break; } if (!$pid) $pid = (int)$periods[0]['id']; }
$period = null; foreach ($periods as $p) if ((int)$p['id'] === $pid) $period = $p;
$MON = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/* ── adjustments: Payroll Header items added on this sheet for an employee and month ── */
include_once __DIR__ . '/payroll_headers_lib.php';
include_once __DIR__ . '/incentive_sheet_lib.php';
/* D-Link and SR Fuel columns ↔ Payroll Headers (incentive_sheet_headers, section LIVE); no saved link = auto by salary component */
const LS_LINK_COLS = ['dlink' => ['D-Link', 'dlink'], 'fuel' => ['SR Fuel', 'fuel']];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'live_link_save') {
    header('Content-Type: application/json; charset=utf-8');
    if (function_exists('rbac_can') && !rbac_can('edit', 'live_salary_sheet')) { echo json_encode(['ok' => false, 'msg' => 'Permission blocked for your role.']); exit; }
    isl_links_ensure($conn);
    $by = mysqli_real_escape_string($conn, (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system'));
    foreach (LS_LINK_COLS as $k => $x) {
        if (!isset($_POST[$k])) continue;
        $v = (string)$_POST[$k];
        if ($v === 'auto') ls_q($conn, "DELETE FROM incentive_sheet_headers WHERE section = 'LIVE' AND comp_key = '$k'");
        else ls_q($conn, "REPLACE INTO incentive_sheet_headers (section, comp_key, header_id, updated_by, updated_at) VALUES ('LIVE', '$k', " . max(0, (int)$v) . ", '$by', NOW())");
    }
    echo json_encode(['ok' => true, 'msg' => 'Links saved.']); exit;
}
function ls_adj_ensure($conn) {
    static $d = false; if ($d) return; $d = true;
    ls_q($conn, "CREATE TABLE IF NOT EXISTS live_salary_adjustments (
        id INT AUTO_INCREMENT PRIMARY KEY, payroll_period_id INT NOT NULL, employee_id INT NOT NULL,
        header_id INT NULL, header_name VARCHAR(150) NOT NULL, header_type VARCHAR(10) NOT NULL DEFAULT 'addition',
        amount DECIMAL(12,2) NOT NULL DEFAULT 0, note VARCHAR(255) NULL,
        created_by VARCHAR(100) NULL, created_at DATETIME NULL, updated_by VARCHAR(100) NULL, updated_at DATETIME NULL,
        INDEX idx_period_emp (payroll_period_id, employee_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
/* ── edit / remove an Additional Earnings / Deductions row of the saved salary sheet (the sheet's own JSON is changed) ── */
/* ── amounts edited in the employee window (Additions): replace the live figure for the month until reset ── */
const LS_EDIT_FIELDS = ['att_allow', 'meal', 'travel', 'mobile', 'fuel', 'dlink', 'arrears', 'no_pay'];   /* the incentive lines are edited on the Incentives Sheet table (inc_save) */
function ls_ov_ensure($conn) {
    static $d = false; if ($d) return; $d = true;
    ls_q($conn, "CREATE TABLE IF NOT EXISTS live_salary_overrides (payroll_period_id INT NOT NULL, employee_id INT NOT NULL, field VARCHAR(30) NOT NULL,
        amount DECIMAL(12,2) NOT NULL DEFAULT 0, updated_by VARCHAR(100) NULL, updated_at DATETIME NULL,
        PRIMARY KEY (payroll_period_id, employee_id, field)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
/* an incentive line edited in the employee window → the Incentives Sheet (incentive_sheet_lib.php isl_set_amount) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'inc_save') {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg) { echo json_encode(['ok' => $ok, 'msg' => $msg]); exit; };
    if (function_exists('rbac_can') && !rbac_can('edit', 'live_salary_sheet')) $out(false, 'Permission blocked for your role.');
    $pp = null; foreach ($periods as $p) if ((int)$p['id'] === (int)($_POST['period_id'] ?? 0)) $pp = $p;
    if (!$pp) $out(false, 'Choose a payroll month.');
    if (strtolower((string)$pp['status']) === 'closed') $out(false, 'This payroll month is closed.');
    $eid = (int)($_POST['employee_id'] ?? 0); $key = (string)($_POST['comp'] ?? '');
    $es = isl_emp_sections($conn, $pp); $sk = $es[$eid][0] ?? ''; if ($sk === '') $out(false, 'This employee has no Incentives Sheet category this month.');
    $raw = trim(str_replace(',', '', (string)($_POST['amount'] ?? '')));
    if ($raw !== '' && (!is_numeric($raw) || (float)$raw < 0)) $out(false, 'Enter an amount (0 or more).');
    $by = (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system');
    $err = isl_set_amount($conn, $pp, $eid, $sk, $key, $raw === '' ? null : round((float)$raw, 2), $by, $es[$eid][1] ?? null);
    $out($err === '', $err === '' ? 'Saved.' : $err);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ov_save') {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg) { echo json_encode(['ok' => $ok, 'msg' => $msg]); exit; };
    if (function_exists('rbac_can') && !rbac_can('edit', 'live_salary_sheet')) $out(false, 'Permission blocked for your role.');
    $pp = null; foreach ($periods as $p) if ((int)$p['id'] === (int)($_POST['period_id'] ?? 0)) $pp = $p;
    if (!$pp) $out(false, 'Choose a payroll month.');
    if (strtolower((string)$pp['status']) === 'closed') $out(false, 'This payroll month is closed.');
    $f = (string)($_POST['field'] ?? ''); if (!in_array($f, LS_EDIT_FIELDS, true)) $out(false, 'This amount cannot be edited.');
    ls_ov_ensure($conn); $ppid = (int)$pp['id']; $eid = (int)($_POST['employee_id'] ?? 0);
    $raw = trim(str_replace(',', '', (string)($_POST['amount'] ?? '')));
    if ($raw === '') { $ok = ls_q($conn, "DELETE FROM live_salary_overrides WHERE payroll_period_id = $ppid AND employee_id = $eid AND field = '$f'"); $out((bool)$ok, 'Back to the live amount.'); }
    if (!is_numeric($raw) || (float)$raw < 0) $out(false, 'Enter an amount (0 or more).');
    $by = mysqli_real_escape_string($conn, (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system'));
    $ok = ls_q($conn, "REPLACE INTO live_salary_overrides (payroll_period_id, employee_id, field, amount, updated_by, updated_at) VALUES ($ppid, $eid, '$f', " . round((float)$raw, 2) . ", '$by', NOW())");
    $out((bool)$ok, $ok ? 'Saved.' : 'Could not save: ' . mysqli_error($conn));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['sheet_save', 'sheet_delete'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg) { echo json_encode(['ok' => $ok, 'msg' => $msg]); exit; };
    if (function_exists('rbac_can') && !rbac_can('edit', 'live_salary_sheet')) $out(false, 'Permission blocked for your role.');
    $pp = null; foreach ($periods as $p) if ((int)$p['id'] === (int)($_POST['period_id'] ?? 0)) $pp = $p;
    if (!$pp) $out(false, 'Choose a payroll month.');
    if (strtolower((string)$pp['status']) === 'closed') $out(false, 'This payroll month is closed.');
    $tb = ['' => 'salary_sheet_entries', 'ST' => 'st_salary_sheet_entries', 'OFF' => 'off_salary_sheet_entries'][(string)($_POST['src'] ?? '')] ?? null;
    if (!$tb) $out(false, 'Unknown salary sheet.');
    $ppid = (int)$pp['id']; $eid = (int)($_POST['employee_id'] ?? 0); $idx = (int)($_POST['idx'] ?? -1);
    $kind = ($_POST['kind'] ?? '') === 'ded' ? 'ded' : 'earn';
    $q = ls_q($conn, "SELECT id, additional_earnings, additional_deductions FROM `$tb` WHERE payroll_period_id = $ppid AND employee_id = $eid LIMIT 1");
    $row = $q ? mysqli_fetch_assoc($q) : null; if (!$row) $out(false, 'The saved salary sheet row was not found.');
    $L = ['earn' => json_decode((string)$row['additional_earnings'], true) ?: [], 'ded' => json_decode((string)$row['additional_deductions'], true) ?: []];
    if (!isset($L[$kind][$idx])) $out(false, 'This row was changed on the salary sheet. Reload the page.');
    if ($_POST['action'] === 'sheet_delete') array_splice($L[$kind], $idx, 1);
    else {
        $amt = round((float)str_replace(',', '', (string)($_POST['amount'] ?? '')), 2); if ($amt <= 0) $out(false, 'Enter the amount.');
        $item = $L[$kind][$idx]; $item['amount'] = $amt; $to = $kind;
        $hid = (int)($_POST['header_id'] ?? 0);
        if ($hid > 0) {                                                   /* a Payroll Header chosen: its name, and its type decides the side */
            $hq = ls_q($conn, "SELECT name, header_type FROM payroll_headers WHERE id = $hid"); $hd = $hq ? mysqli_fetch_assoc($hq) : null;
            if (!$hd) $out(false, 'Choose a payroll header.');
            $item['desc'] = $hd['name']; $to = $hd['header_type'] === 'deduction' ? 'ded' : 'earn';
        }
        if ($to === $kind) $L[$kind][$idx] = $item; else { array_splice($L[$kind], $idx, 1); $L[$to][] = $item; }
    }
    $je = mysqli_real_escape_string($conn, json_encode(array_values($L['earn']), JSON_UNESCAPED_UNICODE));
    $jd = mysqli_real_escape_string($conn, json_encode(array_values($L['ded']), JSON_UNESCAPED_UNICODE));
    $ok = ls_q($conn, "UPDATE `$tb` SET additional_earnings = '$je', additional_deductions = '$jd' WHERE id = " . (int)$row['id']);
    $out((bool)$ok, $ok ? ($_POST['action'] === 'sheet_delete' ? 'Removed.' : 'Updated.') : 'Could not save: ' . mysqli_error($conn));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['adj_save', 'adj_delete'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg) { echo json_encode(['ok' => $ok, 'msg' => $msg]); exit; };
    if (function_exists('rbac_can') && !rbac_can('edit', 'live_salary_sheet')) $out(false, 'Permission blocked for your role.');
    $pp = null; foreach ($periods as $p) if ((int)$p['id'] === (int)($_POST['period_id'] ?? 0)) $pp = $p;
    if (!$pp) $out(false, 'Choose a payroll month.');
    if (strtolower((string)$pp['status']) === 'closed') $out(false, 'This payroll month is closed.');
    ls_adj_ensure($conn); $ppid = (int)$pp['id'];
    $by = mysqli_real_escape_string($conn, (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system'));
    $id = (int)($_POST['id'] ?? 0); $eid = (int)($_POST['employee_id'] ?? 0);
    if ($_POST['action'] === 'adj_delete') {
        $ok = ls_q($conn, "DELETE FROM live_salary_adjustments WHERE id = $id AND payroll_period_id = $ppid AND employee_id = $eid");
        $out((bool)$ok && mysqli_affected_rows($conn) > 0, $ok ? 'Removed.' : 'Could not remove.');
    }
    $q = ls_q($conn, "SELECT id FROM employees WHERE id = $eid"); if (!$q || !mysqli_num_rows($q)) $out(false, 'Employee not found.');
    if (function_exists('ph_ensure')) ph_ensure($conn);
    $hid = (int)($_POST['header_id'] ?? 0);
    $q = ls_q($conn, "SELECT id, name, header_type FROM payroll_headers WHERE id = $hid"); $hd = $q ? mysqli_fetch_assoc($q) : null;
    if (!$hd) $out(false, 'Choose a payroll header.');
    $amt = round((float)str_replace(',', '', (string)($_POST['amount'] ?? '')), 2);
    if ($amt <= 0) $out(false, 'Enter the amount.');
    $note = mysqli_real_escape_string($conn, mb_substr(trim((string)($_POST['note'] ?? '')), 0, 255));
    $nm = mysqli_real_escape_string($conn, $hd['name']); $tp = $hd['header_type'] === 'deduction' ? 'deduction' : 'addition';
    if ($id > 0) $ok = ls_q($conn, "UPDATE live_salary_adjustments SET header_id = $hid, header_name = '$nm', header_type = '$tp', amount = $amt, note = '$note', updated_by = '$by', updated_at = NOW()
                                    WHERE id = $id AND payroll_period_id = $ppid AND employee_id = $eid");
    else $ok = ls_q($conn, "INSERT INTO live_salary_adjustments (payroll_period_id, employee_id, header_id, header_name, header_type, amount, note, created_by, created_at)
                            VALUES ($ppid, $eid, $hid, '$nm', '$tp', $amt, '$note', '$by', NOW())");
    $out((bool)$ok, $ok ? ($id > 0 ? 'Updated.' : 'Added.') : 'Could not save: ' . mysqli_error($conn));
}
/* active payroll headers with the staff categories they are ticked for */
$PHL = [];
if (function_exists('ph_ensure')) {
    ph_ensure($conn);
    /* every active Payroll Header (the ones ticked for the employee's staff category are listed first) */
    $q = ls_q($conn, "SELECT id, name, header_type FROM payroll_headers WHERE active = 1 ORDER BY header_type, sort_order, name");
    while ($q && ($x = mysqli_fetch_assoc($q))) $PHL[(int)$x['id']] = ['id' => (int)$x['id'], 'name' => $x['name'], 'type' => $x['header_type'] === 'deduction' ? 'deduction' : 'addition', 'cats' => []];
    $q = ls_q($conn, "SELECT header_id, category_code FROM payroll_header_categories"); while ($q && ($x = mysqli_fetch_row($q))) if (isset($PHL[(int)$x[0]])) $PHL[(int)$x[0]]['cats'][] = strtoupper($x[1]);
}

/* the salary of every employee for a payroll month, worked out from live data (also used by payroll_reconciliation.php) */
function ls_compute($conn, $period, &$warn = null) {
    $rows = []; $warn = []; $pid = (int)$period['id'];
    $from = sprintf('%04d-%02d-01', (int)$period['year'], (int)$period['month']); $to = date('Y-m-t', strtotime($from)); $mdays = (int)date('t', strtotime($from));
    $ec = ls_cols($conn, 'employees');
    $col = function ($c, $alias = 'e') use ($ec) { return isset($ec[$c]) ? "$alias.`$c`" : 'NULL'; };

    /* employees of the month as they were then (payroll_month_employees_lib.php): leavers of the month stay in it,
       promotions after the month are undone (designation / category / code of the month), joiners from their join date */
    include_once __DIR__ . '/payroll_month_employees_lib.php';
    $scCode = []; $q = ls_q($conn, "SELECT id, category_code FROM staff_categories"); while ($q && ($x = mysqli_fetch_row($q))) $scCode[(int)$x[0]] = $x[1];
    $dCat = []; $q = ls_q($conn, "SELECT id, staff_category_id FROM designations"); while ($q && ($x = mysqli_fetch_row($q))) $dCat[(int)$x[0]] = (int)$x[1];
    $emps = [];
    foreach (pme_salary_only(pme_employees($conn, $from, $to)) as $eid => $e) {   /* hidden from salary: left out */
        $cat = '';
        foreach ([$scCode[(int)($e['staff_category_id'] ?? 0)] ?? '', $scCode[$dCat[(int)($e['designation_id'] ?? 0)] ?? 0] ?? ''] as $c) { $c = strtoupper(trim((string)$c)); $c = LS_CAT_ALIAS[$c] ?? $c; if (isset(LS_CATS[$c])) { $cat = $c; break; } }
        if ($cat === '') $cat = 'OTH';                                                   /* every employee of the month is listed */
        $e['cat'] = $cat; $emps[(int)$eid] = $e;
    }
    $ids = $emps ? implode(',', array_keys($emps)) : '0';

    /* attendance + special holidays → norm days / days worked */
    /* attendance / leave as the Attendance Summary (attendance_summary_salary.php): attended days, approved Annual + Casual + Medical leave */
    $lv = []; $q = ls_q($conn, "SELECT employee_id, SUM(days_count) FROM leave_applications WHERE status = 'Approved' AND employee_id IN ($ids)
                                 AND leave_type IN ('Annual Leave','Casual Leave','Medical Leave')
                                 AND ((start_date BETWEEN '$from' AND '$to') OR (end_date BETWEEN '$from' AND '$to') OR (start_date <= '$from' AND end_date >= '$to')) GROUP BY employee_id");
    while ($q && ($x = mysqli_fetch_row($q))) $lv[(int)$x[0]] = (float)$x[1];
    $att = []; $q = ls_q($conn, "SELECT employee_id, COUNT(DISTINCT att_date) c FROM attendance WHERE att_date BETWEEN '$from' AND '$to' AND employee_id IN ($ids) GROUP BY employee_id");
    while ($q && ($x = mysqli_fetch_row($q))) $att[(int)$x[0]] = (int)$x[1];
    $shd = []; $q = ls_q($conn, "SELECT * FROM special_holidays WHERE active = 1 AND date_from <= '$to' AND date_to >= '$from'");
    while ($q && ($sh = mysqli_fetch_assoc($q))) {
        for ($d = max($sh['date_from'], $from); $d <= min($sh['date_to'], $to); $d = date('Y-m-d', strtotime($d . ' +1 day'))) $shd[$d][] = $sh;
    }
    $holidays = function ($e) use ($shd) {
        $n = 0;
        foreach ($shd as $list) foreach ($list as $sh) {
            $ok = ($sh['target_type'] ?? '') === 'all'; $tids = json_decode((string)($sh['target_ids'] ?? ''), true) ?: [];
            if (!$ok && ($sh['target_type'] ?? '') === 'employee') $ok = in_array((int)$e['id'], $tids);
            if (!$ok && ($sh['target_type'] ?? '') === 'staff_category') $ok = in_array((int)($e['staff_category_id'] ?? 0), $tids);
            if (!$ok && ($sh['target_type'] ?? '') === 'designation') $ok = in_array((int)($e['designation_id'] ?? 0), $tids);
            if ($ok) { $n++; break; }
        }
        return $n;
    };

    /* EPF / ETF */
    $ep = ls_has_table($conn, 'epf_etf_settings') ? mysqli_fetch_assoc(ls_q($conn, "SELECT * FROM epf_etf_settings LIMIT 1") ?: null) : null;
    $epfE = $ep ? (float)$ep['epf_employee'] : 8; $epfR = $ep ? (float)$ep['epf_employer'] : 12; $etfR = $ep ? (float)$ep['etf_employer'] : 3;

    /* salary configuration by designation (basic for ST, attendance allowance tiers) */
    $cfg = [];
    if (ls_has_table($conn, 'sr_salary_config')) { $q = ls_q($conn, "SELECT * FROM sr_salary_config"); while ($q && ($x = mysqli_fetch_assoc($q))) $cfg[(int)$x['designation_id']] = $x; }

    /* approved salary advances of the month */
    $adv = []; $q = ls_q($conn, "SELECT employee_id, SUM(amount) FROM salary_advances WHERE status = 'Approved' AND employee_id IN ($ids) AND request_date BETWEEN '$from' AND '$to' GROUP BY employee_id");
    while ($q && ($x = mysqli_fetch_row($q))) $adv[(int)$x[0]] = (float)$x[1];

    /* approved loans: this month's instalment (never more than the balance) */
    $loan = [];
    if (ls_has_table($conn, 'loan_requests')) {
        $q = ls_q($conn, "SELECT lr.employee_id, lr.loan_amount, lr.total_repayment, lr.monthly_instalment,
                             COALESCE((SELECT SUM(lp.total_paid) FROM loan_payments lp WHERE lp.loan_request_id = lr.id), 0) paid
                          FROM loan_requests lr WHERE lr.status = 'Approved' AND lr.employee_id IN ($ids)");
        while ($q && ($x = mysqli_fetch_assoc($q))) {
            $bal = round(((float)$x['total_repayment'] ?: (float)$x['loan_amount']) - (float)$x['paid'], 2); if ($bal <= 0) continue;
            $loan[(int)$x['employee_id']] = ($loan[(int)$x['employee_id']] ?? 0) + min((float)$x['monthly_instalment'], $bal);
        }
    }

    /* incentives and reimbursements of the month: incentive_sheet_entries (the old incentive_entries are brought in first) */
    isl_sync($conn, $period);
    $isl = isl_rows($conn, $pid);
    $dlinkMap = isl_dlink($conn, $period, $dlinkAt);      /* D-Link of the month (D-Link Budget Entry) */
    $rmbKeys = ['meal' => ['meal_sr', 'meal_mr', '_meal'], 'travel' => ['travel_sr', 'travel_mr'], 'mobile' => ['mobile_sr']];
    $rmb = function ($eid, $pat, $profile) use ($isl, $rmbKeys) {
        foreach ($rmbKeys[$pat] as $k) if (isset($isl[$eid][$k]) && $isl[$eid][$k]['amount'] !== null) return (float)$isl[$eid][$k]['amount'];
        return (float)$profile;
    };
    /* what the old salary sheets saved for the month (salary_sheet_entries): manual overrides and Additional Earnings / Deductions rows */
    /* the CC / ACC / SR / MR sheets save to salary_sheet_entries, the Stores and Office sheets to their own tables */
    $sse = ['' => [], 'ST' => [], 'OFF' => []];
    foreach (['' => 'salary_sheet_entries', 'ST' => 'st_salary_sheet_entries', 'OFF' => 'off_salary_sheet_entries'] as $sk_ => $tb) {
        if (!ls_has_table($conn, $tb)) continue;
        $q = ls_q($conn, "SELECT * FROM `$tb` WHERE payroll_period_id = $pid AND employee_id IN ($ids)");
        while ($q && ($x = mysqli_fetch_assoc($q))) $sse[$sk_][(int)$x['employee_id']] = $x;
    }
    ls_ov_ensure($conn);
    /* the D-Link entry saved again after a D-Link amount was edited here → the new D-Link data is used (the old edit is dropped) */
    if ($dlinkAt) ls_q($conn, "DELETE FROM live_salary_overrides WHERE payroll_period_id = $pid AND field = 'dlink' AND (updated_at IS NULL OR updated_at < '" . mysqli_real_escape_string($conn, $dlinkAt) . "')");
    $ovr = []; $q = ls_q($conn, "SELECT employee_id, field, amount FROM live_salary_overrides WHERE payroll_period_id = $pid");
    while ($q && ($x = mysqli_fetch_assoc($q))) $ovr[(int)$x['employee_id']][$x['field']] = (float)$x['amount'];
    ls_adj_ensure($conn);
    $adj = []; $q = ls_q($conn, "SELECT * FROM live_salary_adjustments WHERE payroll_period_id = $pid ORDER BY id");
    while ($q && ($x = mysqli_fetch_assoc($q))) $adj[(int)$x['employee_id']][] = $x;
    $addRows = function ($json, $src = '', $kind = 'earn') { $o = []; foreach (array_values(json_decode((string)$json, true) ?: []) as $i => $r) { $a = round((float)($r['amount'] ?? 0), 2); if ($a != 0) $o[] = ['label' => trim((string)($r['desc'] ?? '')) ?: 'Other', 'amount' => $a, 'src' => $src, 'kind' => $kind, 'idx' => $i]; } return $o; };
    $fuel = [];
    if (ls_has_table($conn, 'sr_fuel_entries')) { $q = ls_q($conn, "SELECT employee_id, SUM(fuel_rate * fuel_liter) FROM sr_fuel_entries WHERE payroll_period_id = $pid AND employee_id IN ($ids) GROUP BY employee_id"); while ($q && ($x = mysqli_fetch_row($q))) $fuel[(int)$x[0]] = (float)$x[1]; }

    $f = function ($e, $k) { return (float)($e[$k] ?? 0); };
    foreach ($emps as $eid => $e) {
        $cat = $e['cat']; $c = $cfg[(int)($e['designation_id'] ?? 0)] ?? null;
        $hol = $holidays($e); $norm = max(1, $mdays - $hol); $worked = $att[$eid] ?? 0; $rate = round($worked / $norm * 100, 2);
        $basic = $f($e, 'basic_salary'); if ($cat === 'ST' && $c && (float)($c['basic_salary'] ?? 0) > 0) $basic = (float)$c['basic_salary'];
        if ($basic <= 0 && $c) $basic = (float)($c['basic_salary'] ?? 0);
        /* No Pay as the Attendance Summary: norm days − attended days − leave; amount = basic ÷ norm days × no pay days */
        $leave = $lv[$eid] ?? 0; $no_pay_days = max(0, $norm - $worked - $leave); $no_pay = $basic > 0 ? round($basic / $norm * $no_pay_days, 2) : 0;
        /* attendance allowance: the Salary Configuration tiers of the designation (≥90% / ≥85%), else the employee profile */
        $att_allow = 0.0;
        if ($c && ((float)($c['attendance_90'] ?? 0) > 0 || (float)($c['attendance_85'] ?? 0) > 0)) $att_allow = $rate >= 90 ? (float)($c['attendance_90'] ?? 0) : ($rate >= 85 ? (float)($c['attendance_85'] ?? 0) : 0);
        else $att_allow = $f($e, 'attendance_allowance');
        $meal   = $cat === 'OFF' ? 0.0 : $rmb($eid, 'meal', $e['reimbursement_meal'] ?? 0);
        $travel = in_array($cat, ['SR', 'MR'], true) ? $rmb($eid, 'travel', $e['reimbursement_traveling'] ?? 0) : 0.0;
        $mobile = in_array($cat, ['SR', 'CC'], true) ? $rmb($eid, 'mobile', ($e['reimbursement_mobile'] ?? 0) ?: ($e['mobile_reimbursement'] ?? 0)) : 0.0;
        $fuelA  = $cat === 'SR' ? ($fuel[$eid] ?? $f($e, 'reimbursement_fuel')) : 0.0;
        $dlinkA = (float)($dlinkMap[$eid] ?? 0);           /* as the MR salary sheet: per-day rate × attended days */
        /* saved salary sheet of the month: its overrides replace the profile values, its additional rows are added */
        $svKey = in_array($cat, ['ST', 'OFF'], true) && isset($sse[$cat][$eid]) ? $cat : '';
        $sv = $sse[$svKey][$eid] ?? [];   /* the employee's own sheet */ $ov = function ($k, $live) use ($sv) { return isset($sv[$k]) && $sv[$k] !== null && $sv[$k] !== '' ? (float)$sv[$k] : $live; };
        $fromSheet = [];
        foreach (['override_arrears' => 'arrears', 'override_excess' => 'excess_p', 'override_credit_r' => 'credit_r', 'override_cash_short' => 'cash_short', 'override_good_short' => 'good_short'] as $ok => $ck)
            if (isset($sv[$ok]) && $sv[$ok] !== null && $sv[$ok] !== '') $fromSheet[$ck] = 1;
        $addE = $addRows($sv['additional_earnings'] ?? '', $svKey, 'earn'); $addD = $addRows($sv['additional_deductions'] ?? '', $svKey, 'ded');
        /* the saved salary sheet's rows can be edited / removed from the employee window too */
        $adjList = [];
        foreach (array_merge($addE, $addD) as $it) $adjList[] = ['k' => 's|' . $it['src'] . '|' . $it['kind'] . '|' . $it['idx'], 'sheet' => 1, 'src' => $it['src'], 'kind' => $it['kind'], 'idx' => $it['idx'],
            'hid' => 0, 'name' => $it['label'], 'type' => $it['kind'] === 'ded' ? 'deduction' : 'addition', 'amount' => $it['amount'], 'note' => 'From the saved salary sheet'];
        /* + the Payroll Header items added on this sheet */
        foreach ($adj[$eid] ?? [] as $a) {
            $it = ['label' => $a['header_name'], 'amount' => round((float)$a['amount'], 2), 'adj' => (int)$a['id']];
            if ($a['header_type'] === 'deduction') $addD[] = $it; else $addE[] = $it;
            $adjList[] = ['k' => 'a' . (int)$a['id'], 'id' => (int)$a['id'], 'hid' => (int)$a['header_id'], 'name' => $a['header_name'], 'type' => $a['header_type'], 'amount' => (float)$a['amount'], 'note' => (string)$a['note'], 'by' => (string)($a['updated_by'] ?: $a['created_by'])];
        }
        $addEarn = round(array_sum(array_column($addE, 'amount')), 2); $addDed = round(array_sum(array_column($addD, 'amount')), 2);
        $arrears = $ov('override_arrears', $f($e, 'arrears_salary'));
        /* incentives of the employee's staff category (Incentives Sheet columns; attendance / reimbursements are their own columns here) */
        $incList = $cat === 'OTH' ? [] : isl_incentives($cat, $isl[$eid] ?? [], $e);
        $incAll = $cat === 'OTH' ? [] : array_values(isl_incentives($cat, $isl[$eid] ?? [], $e, true));   /* every incentive column, for editing */
        $incent = round(array_sum(array_column($incList, 'amount')), 2);
        /* amounts edited in the employee window replace the live figure (the live one is kept for the hint) */
        $edited = [];
        foreach (['att_allow' => 'att_allow', 'meal' => 'meal', 'travel' => 'travel', 'mobile' => 'mobile', 'fuel' => 'fuelA', 'dlink' => 'dlinkA', 'arrears' => 'arrears'] as $fk => $var)
            if (isset($ovr[$eid][$fk])) { $edited[$fk] = $$var; $$var = $ovr[$eid][$fk]; }
        if (isset($ovr[$eid]['no_pay'])) { $edited['no_pay'] = $no_pay; $no_pay = $ovr[$eid]['no_pay']; }   /* No Pay edited: EPF 8% and Basic Adjusted follow it */
        $earn = round($basic + $incent + $att_allow + $meal + $travel + $mobile + $fuelA + $dlinkA + $arrears + $addEarn, 2);

        $epf8 = round(max(0, $basic - $no_pay) * $epfE / 100, 2);          /* EPF 8% on the basic after no pay */
        $d = ['epf8' => $epf8, 'welfare' => $f($e, 'welfare_amount'), 'w_loan' => $f($e, 'welfare_loan_deduction'), 'w_soc' => $f($e, 'welfare_society'),
              'donations' => $f($e, 'donations'), 'sal_adv' => $adv[$eid] ?? $f($e, 'salary_advance'), 'loan_ded' => ($loan[$eid] ?? 0) > 0 ? round($loan[$eid], 2) : $f($e, 'loan_deduction'),
              'credit_r' => $ov('override_credit_r', $f($e, 'credit_recovery')), 'cash_short' => in_array($cat, ['CC', 'ACC'], true) ? $ov('override_cash_short', $f($e, 'cash_short')) : 0.0,
              'good_short' => in_array($cat, ['CC', 'ACC'], true) ? $ov('override_good_short', $f($e, 'good_short')) : 0.0, 'no_pay' => $no_pay, 'retention' => $f($e, 'retention'),
              'excess_p' => $ov('override_excess', $f($e, 'excess_payment')), 'payee' => $f($e, 'payee') ?: $f($e, 'income_tax'), 'add_ded' => $addDed];
        $ded = round(array_sum($d), 2);
        $epfR_ = round($basic * $epfR / 100, 2); $etf = round($basic * $etfR / 100, 2); $bonus = $basic > 0 ? round($basic / 12, 2) : 0; $grat = $basic > 0 ? round($basic / 24, 2) : 0; $ins = $f($e, 'insurance_amount');
        /* details shown when the name is clicked (the fields the employee record has) */
        $det = [];
        foreach (['employee_full_name' => 'Full Name', 'name_with_initials' => 'Name with Initials', 'employee_id' => 'Employee Code', 'epf_number' => 'EPF No', 'nic_number' => 'NIC',
                  'date_of_birth' => 'Date of Birth', 'gender' => 'Gender', 'mobile_number' => 'Mobile', 'mobile' => 'Mobile', 'contact_number' => 'Contact No', 'phone' => 'Phone', 'email' => 'Email',
                  'address' => 'Address', 'date_of_join' => 'Date of Join', 'status' => 'Status', 'bank_code' => 'Bank', 'bank_branch_code' => 'Bank Branch', 'account_number' => 'Account No'] as $k => $lb)
            if (isset($e[$k]) && trim((string)$e[$k]) !== '' && !isset($det[$lb])) $det[$lb] = (string)$e[$k];
        $det = ['Designation' => $e['designation_name'] ?? '', 'Category' => $cat . ' — ' . LS_CATS[$cat]] + $det;
        if (!empty($e['pme_note'])) $det['This month'] = $e['pme_note'];
        $rows[] = ['cat' => $cat, 'code' => $e['employee_id'] ?? '', 'epf_no' => $e['epf_number'] ?? ($e['epf_no'] ?? ''), 'name' => $e['employee_full_name'] ?? ($e['name_with_initials'] ?? ''),
            'initials' => trim((string)($e['name_with_initials'] ?? '')) !== '' ? trim($e['name_with_initials']) : ($e['employee_full_name'] ?? ''), 'det' => $det, 'eid' => (int)$eid,
            'desig' => $e['designation_name'] ?? '', 'did' => (int)($e['designation_id'] ?? 0), 'status' => $e['status'] ?? '', 'note' => $e['pme_note'] ?? '', 'left' => $e['pme_exit'] ?? null, 'doj' => $e['date_of_join'] ?? '', 'norm' => $norm, 'worked' => $worked, 'leave' => $leave, 'rate' => $rate,
            'basic' => $basic, 'no_pay_days' => $no_pay_days, 'basic_adj' => round($basic - $no_pay, 2),
            'incentive' => $incent, 'inc_list' => $incList, 'inc_all' => $incAll, 'add_e' => $addE, 'add_d' => $addD, 'adj' => $adjList, 'add_earn' => $addEarn, 'from_sheet' => $fromSheet, 'edited' => $edited, 'att_allow' => $att_allow, 'meal' => $meal, 'travel' => $travel, 'mobile' => $mobile, 'fuel' => $fuelA, 'dlink' => $dlinkA, 'arrears' => $arrears, 'earn' => $earn]
            + $d + ['ded' => $ded, 'net' => round($earn - $ded, 2), 'epf12' => $epfR_, 'etf3' => $etf, 'bonus' => $bonus, 'gratuity' => $grat, 'insurance' => $ins,
            'benefit' => round($earn + $epfR_ + $etf + $bonus + $grat, 2)];   /* insurance is not part of the Total Benefit */
    }
    $order = array_flip(array_keys(LS_CATS));
    usort($rows, function ($a, $b) use ($order) { return ($order[$a['cat']] <=> $order[$b['cat']]) ?: strcasecmp($a['name'], $b['name']); });
    return $rows;
}
if (defined('LS_DATA_ONLY')) return;                      /* included for ls_compute() (payroll_reconciliation.php) */
$rows = []; $warn = [];
if ($period) $rows = ls_compute($conn, $period, $warn);

/* column layout: key, label, group (''=info, A=additions, D=deductions, S=summary, B=benefits), number? */
$COLS = [
    ['code', 'Emp Code', '', 0], ['epf_no', 'EPF No', '', 0], ['name', 'Name', '', 0], ['desig', 'Designation', '', 0], ['status', 'Status', '', 0], ['doj', 'Date of Join', '', 0],
    ['norm', 'Norm Days', '', 1], ['worked', 'Days Worked', '', 1], ['leave', 'Leave Days', '', 1], ['rate', 'Att %', '', 1], ['basic', 'Basic Salary', '', 2], ['no_pay_days', 'No Pay Days', '', 1], ['basic_adj', 'Basic Adjusted', '', 2],
    ['incentive', 'Incentive', 'A', 2], ['att_allow', 'Attendance Allowance', 'A', 2], ['meal', 'Meal Reimb.', 'A', 2], ['travel', 'Travelling Reimb.', 'A', 2], ['mobile', 'Mobile Reimb.', 'A', 2], ['fuel', 'Fuel Reimb.', 'A', 2], ['dlink', 'D-Link', 'A', 2], ['arrears', 'Arrears', 'A', 2], ['add_earn', 'Other Additions', 'A', 2], ['earn', 'Total Earnings', 'A', 2],
    ['epf8', 'EPF 8%', 'D', 2], ['welfare', 'Welfare', 'D', 2], ['w_loan', 'Welfare Loan', 'D', 2], ['w_soc', 'Welfare Society', 'D', 2], ['donations', 'Donations', 'D', 2], ['sal_adv', 'Salary Advance', 'D', 2], ['loan_ded', 'Loan Deduction', 'D', 2],
    ['credit_r', 'Credit Recovery', 'D', 2], ['cash_short', 'Cash Short', 'D', 2], ['good_short', 'Good Short', 'D', 2], ['no_pay', 'No Pay', 'D', 2], ['retention', 'Retention', 'D', 2], ['excess_p', 'Excess Payment', 'D', 2], ['payee', 'PAYEE', 'D', 2], ['add_ded', 'Other Deductions', 'D', 2], ['ded', 'Total Deductions', 'D', 2],
    ['net', 'Net Salary', 'S', 2], ['epf12', 'EPF 12%', 'B', 2], ['etf3', 'ETF 3%', 'B', 2], ['bonus', 'Bonus Prov.', 'B', 2], ['gratuity', 'Gratuity Prov.', 'B', 2], ['insurance', 'Insurance', 'B', 2], ['benefit', 'Total Benefit', 'B', 2],
];
/* D-Link / Fuel columns titled by their Payroll Header */
$LS_LINKS = []; $COLTIP = [];
foreach (LS_LINK_COLS as $k => $x) $LS_LINKS[$k] = isl_header_link($conn, 'LIVE', $k, $x[1]);
foreach ($COLS as &$c_) if (isset($LS_LINKS[$c_[0]]) && $LS_LINKS[$c_[0]]['name'] !== '') {
    $COLTIP[$c_[0]] = 'Linked to Payroll Header: ' . $LS_LINKS[$c_[0]]['name'] . ($LS_LINKS[$c_[0]]['auto'] ? ' (auto)' : '') . ' — ' . $c_[1];
    $c_[1] = $LS_LINKS[$c_[0]]['name'];
}
unset($c_);
$SUMK = array_values(array_map(function ($c) { return $c[0]; }, array_filter($COLS, function ($c) { return $c[3] === 2; })));
$num = function ($v, $dp = 2) { if ($v === null) return ''; return abs($v) < 0.005 ? '-' : ($v < 0 ? '(' . number_format(-$v, $dp) . ')' : number_format($v, $dp)); };
$tot = array_fill_keys($SUMK, 0.0); $byCat = [];
foreach ($rows as $x) { foreach ($SUMK as $k) { $tot[$k] += $x[$k]; $byCat[$x['cat']][$k] = ($byCat[$x['cat']][$k] ?? 0) + $x[$k]; } $byCat[$x['cat']]['n'] = ($byCat[$x['cat']]['n'] ?? 0) + 1; }
$totRow = function ($label, $sums, $cls, $cat = '') use ($COLS, $num, $h) {
    $o = '<tr class="' . $cls . '"' . ($cat !== '' ? ' data-cat="' . $cat . '"' : '') . '><td class="sticky"></td><td colspan="10">' . $h($label) . '</td>';
    foreach (array_slice($COLS, 10) as $c) {
        if ($c[0] === 'net') continue;
        $o .= '<td class="n">' . ($c[3] === 2 ? $num($sums[$c[0]] ?? 0) : '') . '</td>';
        if ($c[0] === 'ded') $o .= '<td class="n net">' . $num($sums['net'] ?? 0) . '</td>';
    }
    return $o . '</tr>';
};
$back = (!empty($_SERVER['HTTP_REFERER']) && strpos((string)$_SERVER['HTTP_REFERER'], 'live_salary_sheet.php') === false) ? $_SERVER['HTTP_REFERER'] : 'salary_excel_generate.php';
$plabel = $period ? $MON[(int)$period['month']] . ' ' . $period['year'] : '';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Live Salary Sheet<?= $plabel ? ' — ' . $h($plabel) : '' ?></title>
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
.bar{flex:none;display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:5px 8px;background:#f6f5f0;border-bottom:1px solid #a7a9ad}
.bar label{font-weight:bold;color:#55585e}
.bar select,.bar input{font:11px var(--f);height:22px;border:1px solid #8e909a;border-radius:2px;padding:0 4px;background:#fff}
.chip{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border:1px solid var(--ob-line);border-radius:10px;background:#fff;color:var(--ob-navy);font-weight:bold;cursor:pointer;user-select:none}
.chip input{margin:0} .chip.off{opacity:.45}
.sp{flex:1}
.kpis{flex:none;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;padding:6px 8px}
.kpi{border:1px solid #a7a9ad;background:#f6f5f0;padding:4px 8px}
.kpi .k{font-weight:bold;color:#55585e;font-size:10px;text-transform:uppercase}
.kpi .v{font-size:15px;font-weight:bold;font-variant-numeric:tabular-nums;color:var(--ob-navy);margin-top:1px}
.title{flex:none;margin:0 8px;background:linear-gradient(#e9f0f8,#DCE6F1 50%,#B8CCE4);border:1px solid var(--ob-line);color:var(--ob-navy);font-weight:bold;font-size:13px;text-align:center;padding:3px;letter-spacing:.06em}
.scroll{flex:1;min-height:0;overflow:auto;margin:4px 8px 8px;border:1px solid #a7a9ad;background:#fff}
table{border-collapse:collapse;font-variant-numeric:tabular-nums;font-size:10.5px;width:auto}
th,td{border:1px solid var(--grid);padding:2px 4px;white-space:nowrap;height:18px}
/* compact columns: the column titles wrap, so small number columns stay narrow */
thead tr:nth-child(2) th{white-space:normal;line-height:1.1;min-width:34px;max-width:66px;vertical-align:middle;font-size:10px;padding:2px 3px}
td.nm a{color:var(--ob-navy);text-decoration:none;border-bottom:1px dotted var(--ob-acc)} td.nm a:hover{color:#0070C0;border-bottom-style:solid}
.mdl{position:fixed;inset:0;background:rgba(30,32,36,.45);display:none;align-items:center;justify-content:center;z-index:8;padding:12px}.mdl.on{display:flex}
.mbox{width:min(1120px,100%);max-height:92vh;display:flex;flex-direction:column;background:var(--win);border:1px solid #4a4c52;border-radius:7px;box-shadow:0 10px 30px rgba(0,0,0,.4);overflow:hidden}
.mbody{overflow:auto;padding:8px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.mcard{border:1px solid #a7a9ad;background:#fff} .mcard h3{margin:0;padding:3px 8px;font-size:11px;color:#fff;background:linear-gradient(#3a64a0,var(--ob-navy))}
.mcard.gA h3{background:linear-gradient(#4fa36a,#2e7d46)} .mcard.gD h3{background:linear-gradient(#df8b89,#c0504d 55%,#a33f3c)} .mcard.gB h3{background:linear-gradient(#9b7fd0,#6b4fa8)}
.mcard table{width:100%} .mcard td{height:19px;white-space:normal} .mcard td.k{color:#55585e;width:44%} .mcard tr.t td{font-weight:bold;background:#f6f5f0}
.mbox{max-height:94vh} .mcard.adj{grid-column:1/-1;font-size:12.5px} .mcard.adj h3{background:linear-gradient(#5b87c6,var(--ob-navy));font-size:13px;padding:6px 10px}
.mcard.adj td{height:30px;padding:4px 8px}
.adjF{display:flex;flex-wrap:wrap;gap:8px;padding:10px;border-top:1px solid #e3e3df;background:#f6f5f0;align-items:center}
.adjF select,.adjF input{font:12.5px var(--f);height:32px;border:1px solid #8e909a;border-radius:4px;padding:0 8px;background:#fff}
.adjF select{flex:2 1 300px} .adjF #adjA{width:150px;text-align:right;font-weight:bold} .adjF #adjN{flex:1 1 200px}
.adjF .btn{height:32px;padding:0 18px;font-size:12.5px}
.adjT{display:inline-block;padding:1px 7px;border-radius:7px;font-size:11px;font-weight:bold} .adjT.a{background:#e9f7ec;color:#1e6b34} .adjT.d{background:#fdecea;color:#b3261e} .adjT.s{background:#f3e8ff;color:#7c3aed}
.btn.sm{height:26px;padding:0 12px;font-size:11.5px} .btn.del{background:linear-gradient(#e8908e,#c0504d 55%,#a33f3c);border-color:#8f3533}
/* Select2 — compact, page style */
.select2-container{font:11px var(--f)}
.select2-container--default .select2-selection--single{height:22px;border:1px solid #8e909a;border-radius:2px;background:#fff}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:20px;padding-left:5px;padding-right:18px;color:var(--ink)}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:20px;width:16px}
.select2-container--default.select2-container--focus .select2-selection--single,.select2-container--default.select2-container--open .select2-selection--single{border-color:var(--ob-line)}
.select2-dropdown{font:11px var(--f);border-color:var(--ob-line);border-radius:2px;z-index:20}
.select2-search--dropdown{padding:3px} .select2-search--dropdown .select2-search__field{font:11px var(--f);height:22px;padding:1px 4px;border-color:#8e909a}
.select2-results__option{padding:3px 6px} .select2-results>.select2-results__options{max-height:260px}
.select2-container--default .select2-results__group{padding:3px 6px;color:var(--ob-navy);background:var(--ob-pale);font-weight:bold}
.select2-container--default .select2-results__option .select2-results__option{padding-left:14px}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable{background:var(--ob-acc);color:#fff}
.select2-container--default .select2-results__option--selected{background:#e9f0f8}
/* the Payroll Header select of the employee window: the larger form size */
.adjF .select2-container{flex:2 1 300px;font-size:12.5px}
.adjF .select2-container--default .select2-selection--single{height:32px;border-radius:4px}
.adjF .select2-container--default .select2-selection--single .select2-selection__rendered{line-height:30px;padding-left:8px}
.adjF .select2-container--default .select2-selection--single .select2-selection__arrow{height:30px}
#lsM .select2-dropdown{font-size:12.5px} #lsM .select2-search__field{height:28px;font-size:12.5px} #lsM .select2-results__option{padding:5px 8px}
td.edc{cursor:pointer} td.edc:hover{background:#fff1a8} .edI{font-size:9px;color:#8e909a;margin-left:3px} tr.edr td{background:#fff7ed}
.edT{display:inline-block;padding:0 5px;border-radius:6px;background:#ffedd5;color:#c2410c;font-size:9.5px;font-weight:bold}
.edR{margin-left:6px;color:#c2410c;text-decoration:none;font-weight:bold;font-size:13px} .edIn{width:110px;height:24px;font:12px var(--f);text-align:right;border:1px solid var(--ob-line);border-radius:3px;padding:0 5px}
.mnet{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center;padding:6px 10px;border:1px solid #d9b300;background:#fff3c4;font-weight:bold;font-size:13px;color:#3a2c00}
@media (max-width:700px){.mbody{grid-template-columns:1fr}}
thead th{position:sticky;z-index:2;background:linear-gradient(#3a64a0,var(--ob-navy));color:#fff;border-color:#173a63;font-weight:bold;text-align:center}
thead tr:first-child th{top:0} thead tr:nth-child(2) th{top:20px}
th.gA{background:linear-gradient(#4fa36a,#2e7d46)} th.gD{background:linear-gradient(#df8b89,#c0504d 55%,#a33f3c)} th.gS{background:linear-gradient(#ffd966,#f0b400);color:#3a2c00} th.gB{background:linear-gradient(#9b7fd0,#6b4fa8)}
td.n{text-align:right} td.neg{color:var(--neg)} td.emp{color:#b9bac2;text-align:center;background:#fafafa}
td.sticky,th.sticky{position:sticky;left:0;z-index:1;background:#fff} thead th.sticky{z-index:3}
td.b{font-weight:bold} td.sv{color:#7c3aed;font-weight:bold} td.ed{color:#c2410c;font-weight:bold;background:#fff7ed} td.lft{color:var(--neg);font-weight:bold} .mv{display:inline-block;padding:0 4px;border-radius:6px;background:#e9f0f8;border:1px solid var(--ob-line);color:var(--ob-navy);font-size:9.5px} td.net{font-weight:bold;background:#fff8d6} td.tE{background:#e9f7ec;font-weight:bold} td.tD{background:#fdecea;font-weight:bold}
tr.grp td{background:var(--ob-pale);color:var(--ob-navy);font-weight:bold;font-size:11px}
tr.sub td{background:#eef2f7;font-weight:bold} tr.grand td{background:#fff3c4;font-weight:bold;border-top:2px solid #d9b300}
tbody tr.r:hover td{background:#fff1a8}
.note{flex:none;padding:3px 10px 6px;color:#55585e;font-size:10.5px}
.msg{margin:6px 8px 0;padding:4px 8px;border:1px solid #f1aeb5;background:#fdecea;color:var(--neg);font-weight:bold}
@media (max-width:900px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))} body{padding:4px}}
@media print{body{background:#fff;padding:0}.win{border:0;box-shadow:none;height:auto}.bar,.tb .btn,.kpis,.note{display:none}.scroll{overflow:visible;border:0}thead th{position:static}}
</style></head><body>
<div class="win">
  <div class="tb">
    <a href="<?= $h($back) ?>" class="btn" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1><i class="fa-solid fa-table"></i> Live Salary Sheet<?= $plabel ? ' — ' . $h($plabel) : '' ?></h1>
    <button class="btn" onclick="document.getElementById('lsL').classList.add('on')" title="Link D-Link / SR Fuel to Payroll Headers"><i class="fa-solid fa-link"></i> Link Headers</button>
    <button class="btn" onclick="lsExport()"><i class="fa-solid fa-file-excel"></i> Export Excel</button>
    <button class="btn" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
  </div>
  <form class="bar" method="get" id="lsForm">
    <label>Payroll Month</label>
    <select name="period_id" onchange="this.form.submit()">
      <?php foreach ($periods as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$p['id'] === $pid ? ' selected' : '' ?>><?= $h($MON[(int)$p['month']] . ' ' . $p['year']) ?><?= $p['status'] ? ' (' . $h($p['status']) . ')' : '' ?></option><?php endforeach; ?>
    </select>
    <?php foreach (LS_CATS as $k => $lbl): ?><label class="chip" title="<?= $h($lbl) ?>"><input type="checkbox" class="lsCat" value="<?= $k ?>" checked onchange="lsApply()"> <?= $k ?> <span style="font-weight:normal">(<?= (int)($byCat[$k]['n'] ?? 0) ?>)</span></label><?php endforeach; ?>
    <input type="search" id="lsQ" placeholder="Search name / code / designation…" oninput="lsApply()" style="width:220px">
    <span class="sp"></span>
    <span style="color:#55585e"><b><?= count($rows) ?></b> employee(s) · live data <?= $h(date('d M Y H:i')) ?></span>
  </form>
  <?php foreach ($warn as $w): ?><div class="msg"><?= $h($w) ?></div><?php endforeach; ?>
  <div class="kpis">
    <div class="kpi"><div class="k">Employees</div><div class="v" id="kN"><?= count($rows) ?></div></div>
    <div class="kpi"><div class="k">Basic Salary</div><div class="v" id="kB"><?= $num($tot['basic'] ?? 0) ?></div></div>
    <div class="kpi"><div class="k">Total Earnings</div><div class="v" id="kE"><?= $num($tot['earn'] ?? 0) ?></div></div>
    <div class="kpi"><div class="k">Total Deductions</div><div class="v" id="kD" style="color:var(--neg)"><?= $num($tot['ded'] ?? 0) ?></div></div>
    <div class="kpi"><div class="k">Net Salary</div><div class="v" id="kNet"><?= $num($tot['net'] ?? 0) ?></div></div>
    <div class="kpi"><div class="k">Total Benefit</div><div class="v" id="kBen"><?= $num($tot['benefit'] ?? 0) ?></div></div>
  </div>
  <div class="title">SALARY SHEET — <?= $h(strtoupper($plabel ?: 'NO PAYROLL MONTH')) ?> (LIVE)</div>
  <div class="scroll">
    <table id="lsTbl">
      <thead>
        <tr><th rowspan="2" class="sticky">#</th><th colspan="13">Employee &amp; Attendance</th><th colspan="10" class="gA">Additions</th><th colspan="16" class="gD">Deductions</th><th rowspan="2" class="gS">Net Salary</th><th colspan="6" class="gB">Employer Benefits</th></tr>
        <tr><?php foreach ($COLS as $c) if ($c[0] !== 'net') echo '<th class="' . ($c[2] ? 'g' . $c[2] : '') . '"' . (isset($COLTIP[$c[0]]) ? ' title="' . $h($COLTIP[$c[0]]) . '"' : '') . '>' . $h($c[1]) . (isset($COLTIP[$c[0]]) ? ' <i class="fa-solid fa-link" style="font-size:8px;opacity:.75"></i>' : '') . '</th>'; ?></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="<?= count($COLS) + 1 ?>" style="text-align:center;padding:20px;color:#8e909a"><?= $period ? 'No employees found for this payroll month.' : 'No payroll month found.' ?></td></tr><?php endif; ?>
      <?php $last = null; $i = 0; foreach ($rows as $x):
        if ($x['cat'] !== $last):
          if ($last !== null): $s = $byCat[$last]; ?>
            <?= $totRow('Sub Total — ' . LS_CATS[$last] . ' (' . (int)$s['n'] . ')', $s, 'sub', $last) ?>
          <?php endif; $last = $x['cat']; ?>
          <tr class="grp" data-cat="<?= $x['cat'] ?>"><td class="sticky"></td><td colspan="<?= count($COLS) ?>"><?= $h($x['cat'] . ' — ' . LS_CATS[$x['cat']]) ?></td></tr>
        <?php endif; $i++; ?>
        <tr class="r" data-cat="<?= $x['cat'] ?>" data-s="<?= $h(mb_strtolower($x['name'] . ' ' . $x['initials'] . ' ' . $x['code'] . ' ' . $x['desig'] . ' ' . $x['epf_no'])) ?>">
          <td class="sticky" style="color:#8e909a"><?= $i ?></td>
          <?php foreach ($COLS as $c) {
              if ($c[0] === 'net') continue;
              $v = $x[$c[0]];
              if ($c[0] === 'incentive') { $tt = implode("\n", array_map(function ($r) use ($num) { return $r['label'] . ': ' . $num($r['amount']); }, $x['inc_list'])); echo '<td class="n"' . ($tt !== '' ? ' title="' . $h($tt) . '"' : '') . '>' . $num($v) . '</td>'; continue; }
              if ($c[0] === 'status' && $x['left']) { echo '<td class="lft" title="' . $h($x['note']) . '">' . $h($v) . ' · left ' . $h(date('d M', strtotime($x['left']))) . '</td>'; continue; }
              if ($c[0] === 'desig' && $x['note'] !== '' && stripos($x['note'], 'moted') !== false) { echo '<td title="' . $h($x['note']) . '">' . $h($v) . ' <span class="mv">' . (stripos($x['note'], 'after this month') !== false ? 'before move' : 'moved') . '</span></td>'; continue; }
              if ($c[0] === 'name') { echo '<td class="b nm" data-full="' . $h($x['name']) . '"><a href="#" onclick="lsShow(' . ($i - 1) . ');return false" title="' . $h($x['name']) . ' — click for full details">' . $h($x['initials']) . '</a></td>'; continue; }
              if ($c[3] === 0) { echo '<td' . ($c[0] === 'name' ? ' class="b"' : '') . '>' . $h($c[0] === 'doj' && $v ? date('Y-m-d', strtotime($v)) : $v) . '</td>'; continue; }
              $isEd = isset($x['edited'][$c[0]]);
              $cls = 'n' . ($isEd ? ' ed' : '') . (is_numeric($v) && $v < 0 ? ' neg' : '') . ($c[0] === 'earn' ? ' tE' : '') . ($c[0] === 'ded' ? ' tD' : '') . (isset($x['from_sheet'][$c[0]]) || (in_array($c[0], ['add_earn', 'add_ded'], true) && $v != 0) ? ' sv' : '');
              $tt = $c[0] === 'add_earn' ? $x['add_e'] : ($c[0] === 'add_ded' ? $x['add_d'] : null);
              $ttl = $tt ? implode("\n", array_map(function ($r) use ($num) { return $r['label'] . ': ' . $num($r['amount']); }, $tt)) : (isset($x['from_sheet'][$c[0]]) ? 'From the saved salary sheet of the month' : '');
              if ($isEd) $ttl = 'Edited — live amount ' . $num($x['edited'][$c[0]]);
              if ($c[0] === 'no_pay' && !($period && strtolower((string)$period['status']) === 'closed')) {   /* No Pay: click to edit in the table too */
                  echo '<td class="' . $cls . ' edc" data-f="no_pay" data-row="' . ($i - 1) . '" data-v="' . (float)$v . '" title="' . $h(($ttl !== '' ? $ttl . "\n" : '') . 'Click to edit No Pay') . '">' . $num($v) . '</td>'; continue; }
              echo '<td class="' . $cls . '"' . ($ttl !== '' ? ' title="' . $h($ttl) . '"' : '') . '>' . ($c[3] === 1 ? ($v + 0) : $num($v)) . '</td>';
              if ($c[0] === 'ded') echo '<td class="n net' . ($x['net'] < 0 ? ' neg' : '') . '">' . $num($x['net']) . '</td>';
          } ?>
        </tr>
      <?php endforeach;
      if ($last !== null): $s = $byCat[$last]; ?>
            <?= $totRow('Sub Total — ' . LS_CATS[$last] . ' (' . (int)$s['n'] . ')', $s, 'sub', $last) ?>
      <?php endif; ?>
      </tbody>
      <?php if ($rows): ?><tfoot><?= $totRow('GRAND TOTAL (' . count($rows) . ')', $tot, 'grand') ?></tfoot><?php endif; ?>
    </table>
  </div>
  <div class="note">Live figures for the chosen payroll month. From the salary sheet saved for the month: the values changed there (Arrears, Excess Payment, Credit Recovery, Cash / Good Short) and its Additional Earnings / Deductions rows (<span style="color:#7c3aed;font-weight:bold">purple</span>, hover for the rows); everything else is live. Employees as they were in that month: an employee who resigned in the month is in it (red "left"), a promotion takes the month's designation (tag on the designation). <b>Incentive</b> = the Incentives Sheet amounts of the employee's staff category (hover for the columns; before November 2026 from the old Incentive Entries). Norm days = days in the month − special holidays; days worked = attendance; EPF 8% on basic − no pay. No Pay as the Attendance Summary: no-pay days = norm days − days worked − approved Annual / Casual / Medical leave; amount = basic ÷ norm days × no-pay days. Attendance allowance from the Salary Configuration tiers (≥90% / ≥85%), else the employee profile. Reimbursements saved for the month in Incentive Entry, else the employee profile; SR fuel from SR Fuel Entry. Salary advance = approved advances of the month; loan = this month's instalment of approved loans. EPF / ETF from the EPF settings.</div>
</div>
<div class="mdl" id="lsL">
  <div class="mbox" style="width:min(620px,100%)">
    <div class="tb"><h1><i class="fa-solid fa-link"></i> Link columns to Payroll Headers</h1><button class="btn" onclick="document.getElementById('lsL').classList.remove('on')"><i class="fa-solid fa-xmark"></i> Close</button></div>
    <div style="padding:10px;background:#fff;margin:8px;border:1px solid #a7a9ad">
      <table style="width:100%"><thead><tr><th style="text-align:left">Column</th><th style="text-align:left">Payroll Header</th></tr></thead><tbody>
      <?php foreach (LS_LINK_COLS as $k => $x): $cur = $LS_LINKS[$k] ?? ['id' => 0, 'auto' => true, 'none' => false, 'name' => '']; ?>
        <tr><td class="b" style="height:34px"><?= $h($x[0]) ?></td><td>
          <select class="lsLink" data-k="<?= $k ?>" style="width:100%;font:12px var(--f);height:30px">
            <option value="auto"<?= $cur['auto'] ? ' selected' : '' ?>>Auto — <?= $h($cur['auto'] && $cur['name'] !== '' ? $cur['name'] : 'the header of the salary component') ?></option>
            <option value="0"<?= !empty($cur['none']) ? ' selected' : '' ?>>— Not linked —</option>
            <?php foreach ($PHL as $ph) if ($ph['type'] === 'addition'): ?><option value="<?= $ph['id'] ?>"<?= (!$cur['auto'] && empty($cur['none']) && (int)$cur['id'] === $ph['id']) ? ' selected' : '' ?>><?= $h($ph['name']) ?></option><?php endif; ?>
          </select></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <div style="color:#55585e;margin-top:6px">Auto links to the Payroll Header made from the salary component (Payroll Headers → Load Salary Components). The linked header's name is shown as the column title.</div>
    </div>
    <div class="bar" style="justify-content:flex-end;gap:6px;border-top:1px solid #a7a9ad"><button class="btn" onclick="document.getElementById('lsL').classList.remove('on')">Cancel</button><button class="btn pri" onclick="lsLinkSave()"><i class="fa-solid fa-floppy-disk"></i> Save Links</button></div>
  </div>
</div>
<div class="mdl" id="lsM">
  <div class="mbox">
    <div class="tb"><h1 id="lsMT"></h1><button class="btn" onclick="lsHide()"><i class="fa-solid fa-xmark"></i> Close</button></div>
    <div class="mbody" id="lsMB"></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
<?php
  $jsCols = array_map(function ($c) { return ['k' => $c[0], 'l' => $c[1], 'g' => $c[2], 't' => $c[3]]; }, $COLS);
  $jsRows = array_map(function ($x) { $v = []; foreach ($GLOBALS['COLS'] as $c) $v[$c[0]] = $x[$c[0]] ?? null; return ['n' => $x['name'], 'i' => $x['initials'], 'd' => $x['det'], 'v' => $v, 'inc' => array_values($x['inc_list']), 'ae' => $x['add_e'], 'ad' => $x['add_d'], 'eid' => $x['eid'], 'cat' => $x['cat'], 'adj' => $x['adj'], 'ed' => (object)$x['edited'], 'incAll' => $x['inc_all']]; }, $rows);
?>
var LS_EDIT = <?= json_encode(LS_EDIT_FIELDS) ?>;
var LS_PH = <?= json_encode(array_values($PHL), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>, LS_PID = <?= (int)$pid ?>, LS_LOCK = <?= ($period && strtolower((string)$period['status']) === 'closed') ? 'true' : 'false' ?>;
var LS_COLS = <?= json_encode($jsCols, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>, LS_ROWS = <?= json_encode($jsRows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
function esc(s){ return String(s == null ? '' : s).replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
function money(v){ v = parseFloat(v) || 0; return Math.abs(v) < 0.005 ? '-' : (v < 0 ? '(' + (-v).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ')' : v.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})); }
/* full details of an employee row */
function lsShow(i){
  var r = LS_ROWS[i]; if (!r) return;
  document.getElementById('lsMT').innerHTML = '<i class="fa-solid fa-id-card"></i> ' + esc(r.n) + (r.i && r.i !== r.n ? ' <span style="font-weight:normal;color:#55585e">(' + esc(r.i) + ')</span>' : '');
  var card = function(title, cls, lines){ return '<div class="mcard ' + cls + '"><h3>' + title + '</h3><table>' + lines.join('') + '</table></div>'; };
  var line = function(k, v, t){ return '<tr' + (t ? ' class="t"' : '') + '><td class="k">' + esc(k) + '</td><td' + (typeof v === 'number' ? ' class="n"' : '') + '>' + (typeof v === 'number' ? money(v) : esc(v)) + '</td></tr>'; };
  var det = Object.keys(r.d).map(function(k){ return line(k, r.d[k]); });
  var att = ['norm', 'worked', 'leave', 'rate', 'no_pay_days'].map(function(k){ var c = LS_COLS.filter(function(x){ return x.k === k; })[0]; return line(c.l, (r.v[k] == null ? '' : r.v[k]) + (k === 'rate' ? '%' : '')); });
  att.push(line('Basic Salary', r.v.basic)); att.push(line('No Pay', -(parseFloat(r.v.no_pay) || 0))); att.push(line('Basic Adjusted', r.v.basic_adj, 1));
  /* Additions amounts: click to edit, saved by itself (Enter / leaving the box); ↺ = back to the live amount */
  var edLine = function(c){
    var on = r.ed && Object.prototype.hasOwnProperty.call(r.ed, c.k);
    return '<tr' + (on ? ' class="edr"' : '') + '><td class="k">' + esc(c.l) + (on ? ' <span class="edT" title="Live amount ' + money(r.ed[c.k]) + '">edited</span>' : '') + '</td>' +
           '<td class="n ' + (LS_LOCK ? '' : 'edc') + '" data-f="' + c.k + '" data-v="' + (parseFloat(r.v[c.k]) || 0) + '"' + (LS_LOCK ? '' : ' title="Click to edit"') + '>' + money(r.v[c.k]) + (LS_LOCK ? '' : ' <i class="fa-solid fa-pen edI"></i>') +
           (on && !LS_LOCK ? ' <a href="#" class="edR" title="Back to the live amount ' + money(r.ed[c.k]) + '" onclick="lsOvSave(\'' + c.k + '\', \'\');return false">↺</a>' : '') + '</td></tr>';
  };
  var grp = function(g, skip){ return LS_COLS.filter(function(c){ return c.g === g && c.t === 2; }).map(function(c){
      if (g === 'A' && c.k === 'incentive' && r.incAll && r.incAll.length)   /* every incentive line: click to edit (saved to the Incentives Sheet) */
        return line(c.l + ' (Incentives Sheet)', r.v[c.k]) + r.incAll.map(function(x){
          return '<tr><td class="k" style="padding-left:14px">· ' + esc(x.label) + '</td><td class="n ' + (LS_LOCK ? '' : 'edc') + '" data-comp="' + x.key + '" data-v="' + (parseFloat(x.amount) || 0) + '"' + (LS_LOCK ? '' : ' title="Click to edit — saved to the Incentives Sheet"') + '>' +
                 money(x.amount) + (LS_LOCK ? '' : ' <i class="fa-solid fa-pen edI"></i>') + (x.set && !LS_LOCK ? ' <a href="#" class="edR" title="Clear this amount on the Incentives Sheet" onclick="lsIncSave(\'' + x.key + '\', \'\');return false">↺</a>' : '') + '</td></tr>'; }).join('');
      if ((g === 'A' || c.k === 'no_pay') && LS_EDIT.indexOf(c.k) >= 0) return edLine(c);   /* No Pay: shown even when 0, editable */
      var sub = c.k === 'add_earn' ? r.ae : (c.k === 'add_ded' ? r.ad : null);
      if (sub && sub.length) return line(c.l, r.v[c.k]) + sub.map(function(x){ return '<tr><td class="k" style="padding-left:14px">· ' + esc(x.label) + '</td><td class="n">' + money(x.amount) + '</td></tr>'; }).join('');
      if (c.k === 'incentive' && r.inc && r.inc.length) return line(c.l, r.v[c.k]) + r.inc.map(function(x){ return '<tr><td class="k" style="padding-left:14px">· ' + esc(x.label) + '</td><td class="n">' + money(x.amount) + '</td></tr>'; }).join('');
      if (c.k === skip) return line(c.l, r.v[c.k], 1);
      return (parseFloat(r.v[c.k]) || 0) === 0 ? '' : line(c.l, r.v[c.k]); }); };
  document.getElementById('lsMB').innerHTML = lsAdjCard(r) + card('Employee', '', det) + card('Attendance & Basic', '', att)
    + card('Additions', 'gA', grp('A', 'earn')) + card('Deductions', 'gD', grp('D', 'ded'))
    + '<div class="mnet"><span>Net Salary</span><span>' + money(r.v.net) + '</span></div>'
    + card('Employer Benefits', 'gB', grp('B', 'benefit'));
  document.getElementById('lsM').classList.add('on');
  LS_CUR = r;
  if (window.jQuery && jQuery.fn.select2 && document.getElementById('adjH'))   /* searchable Payroll Header select */
    jQuery('#adjH').select2({width: 'style', dropdownParent: jQuery('#lsM'), placeholder: '— Payroll Header —'});
  lsAdjReset();
  try { history.replaceState(null, '', '#emp=' + r.eid); } catch (e) {}
}
/* ── adjustments: Payroll Header items of the month (add / edit / remove) ── */
var LS_CUR = null;
function lsAdjCard(r){
  var cats = r.cat === 'CC' ? ['CC', 'SACC'] : [r.cat];
  var mine = function(h){ return h.cats.some(function(c){ return cats.indexOf(c) >= 0; }); };
  var opt = function(list){ return list.map(function(h){ return '<option value="' + h.id + '">' + esc(h.name) + '</option>'; }).join(''); };
  var groups = [['Additions — ' + r.cat, LS_PH.filter(function(h){ return h.type === 'addition' && mine(h); })], ['Deductions — ' + r.cat, LS_PH.filter(function(h){ return h.type === 'deduction' && mine(h); })],
                ['Other additions', LS_PH.filter(function(h){ return h.type === 'addition' && !mine(h); })], ['Other deductions', LS_PH.filter(function(h){ return h.type === 'deduction' && !mine(h); })]];
  var sel = '<select id="adjH"><option value="">— Payroll Header —</option>' + groups.filter(function(g){ return g[1].length; }).map(function(g){ return '<optgroup label="' + esc(g[0]) + '">' + opt(g[1]) + '</optgroup>'; }).join('') + '</select>';
  var list = (r.adj || []).map(function(a){
    return '<tr data-k="' + esc(a.k) + '"' + (a.id ? ' data-id="' + a.id + '"' : '') + '><td><span class="adjT ' + (a.type === 'deduction' ? 'd' : 'a') + '">' + (a.type === 'deduction' ? 'Deduction' : 'Addition') + '</span> ' +
           (a.sheet ? '<span class="adjT s" title="A row of the saved salary sheet — edits change that sheet">Salary sheet</span> ' : '') + esc(a.name) + (a.note && !a.sheet ? '<div style="color:#55585e;font-size:10px">' + esc(a.note) + '</div>' : '') + '</td>' +
           '<td class="n">' + money(a.amount) + '</td><td style="white-space:nowrap;text-align:right">' + (LS_LOCK ? '' : '<button class="btn sm" onclick="lsAdjEdit(\'' + a.k + '\')">Edit</button> <button class="btn sm del" onclick="lsAdjDel(\'' + a.k + '\')">Remove</button>') + '</td></tr>';
  }).join('') || '<tr><td colspan="3" style="color:#8e909a;text-align:center">No items added for this month.</td></tr>';
  var form = LS_LOCK ? '<div style="padding:6px 8px;color:#b3261e;font-weight:bold">Closed month — view only</div>' :
    '<div class="adjF"><input type="hidden" id="adjId"><input type="hidden" id="adjK">' + sel + '<input id="adjA" type="text" inputmode="decimal" placeholder="Amount"><input id="adjN" type="text" maxlength="255" placeholder="Note (optional)">' +
    '<button class="btn pri" id="adjS" onclick="lsAdjSave()">Add</button><button class="btn" id="adjC" onclick="lsAdjReset()" style="display:none">Cancel</button></div>' +
    (LS_PH.length ? '' : '<div style="padding:0 8px 6px;color:#b45309">No Payroll Headers yet — create them in <a href="payroll_headers.php" target="_blank">Payroll Headers</a>.</div>');
  return '<div class="mcard adj"><h3><i class="fa-solid fa-pen-to-square"></i> Additions / Deductions for this month (Payroll Headers)</h3><table>' + list + '</table>' + form + '</div>';
}
function lsS2(el){ if (window.jQuery && jQuery(el).data('select2')) jQuery(el).trigger('change.select2'); }   /* keep the Select2 box in step */
function lsAdjReset(){ var f = document.getElementById('adjId'); if (!f) return; f.value = ''; document.getElementById('adjK').value = ''; document.getElementById('adjN').disabled = false;
  var kp = document.querySelector('#adjH option[value="keep"]'); if (kp) kp.remove();
  document.getElementById('adjH').value = ''; lsS2(document.getElementById('adjH')); document.getElementById('adjA').value = ''; document.getElementById('adjN').value = '';
  document.getElementById('adjS').textContent = 'Add'; document.getElementById('adjC').style.display = 'none'; }
function lsAdjEdit(k){ var a = (LS_CUR.adj || []).filter(function(x){ return x.k === String(k) || x.id === k; })[0]; if (!a) return;
  lsAdjReset();
  var sel = document.getElementById('adjH');
  if (a.sheet) {                                         /* a salary sheet row: the header of the same name, else keep its name */
    var hit = LS_PH.filter(function(h){ return h.name.trim().toLowerCase() === a.name.trim().toLowerCase(); })[0];
    if (hit) a.hid = hit.id; else { var kp = document.createElement('option'); kp.value = 'keep'; kp.textContent = a.name + ' (keep this name)'; sel.options[0].after(kp); a.hid = 'keep'; }
    document.getElementById('adjK').value = a.k; document.getElementById('adjN').value = ''; document.getElementById('adjN').disabled = true;
    sel.value = a.hid; lsS2(sel); document.getElementById('adjA').value = a.amount;
    document.getElementById('adjS').textContent = 'Update'; document.getElementById('adjC').style.display = ''; document.getElementById('adjA').focus(); return;
  }
  if (a.hid && !sel.querySelector('option[value="' + a.hid + '"]')) { var o = document.createElement('option'); o.value = a.hid; o.textContent = a.name; sel.appendChild(o); }   /* a header not offered any more */
  document.getElementById('adjId').value = a.id; sel.value = a.hid || ''; lsS2(sel); document.getElementById('adjA').value = a.amount; document.getElementById('adjN').value = a.note || '';
  document.getElementById('adjS').textContent = 'Update'; document.getElementById('adjC').style.display = ''; document.getElementById('adjA').focus(); }
function lsAdjPost(data){
  var fd = new FormData(); Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
  fd.append('period_id', LS_PID); fd.append('employee_id', LS_CUR.eid);
  return fetch(location.pathname + location.search, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); });
}
var LS_TBL = 0;
function lsAdjDone(j){
  if (!j.ok) { alert(j.msg || 'Could not save.'); if (LS_TBL) location.reload(); return; }
  if (LS_TBL) { try { var sc = document.querySelector('.scroll'); sessionStorage.setItem('lsY', sc ? sc.scrollTop + ',' + sc.scrollLeft : '0,0'); } catch (e) {} location.reload(); return; }   /* edited in the table: reload at the same place */
  location.hash = 'emp=' + LS_CUR.eid; location.reload(); }   /* the sheet is worked out again */
function lsAdjSave(){
  var h = document.getElementById('adjH').value, a = document.getElementById('adjA').value.replace(/,/g, '').trim();
  if (!h) { alert('Choose a payroll header.'); return; } if (!(parseFloat(a) > 0)) { alert('Enter the amount.'); return; }
  document.getElementById('adjS').disabled = true;
  var sk = document.getElementById('adjK').value;
  if (sk) {                                              /* salary sheet row */
    var p = sk.split('|');
    return lsAdjPost({action: 'sheet_save', src: p[1], kind: p[2], idx: p[3], header_id: h === 'keep' ? 0 : h, amount: a})
      .then(lsAdjDone).catch(function(){ alert('Could not save (network / session).'); }).then(function(){ var b = document.getElementById('adjS'); if (b) b.disabled = false; });
  }
  lsAdjPost({action: 'adj_save', id: document.getElementById('adjId').value, header_id: h, amount: a, note: document.getElementById('adjN').value})
    .then(lsAdjDone).catch(function(){ alert('Could not save (network / session).'); }).then(function(){ var b = document.getElementById('adjS'); if (b) b.disabled = false; });
}
function lsAdjDel(k){
  k = String(k);
  if (k.charAt(0) === 's') { if (!confirm('Remove this row from the saved salary sheet?')) return; var p = k.split('|'); lsAdjPost({action: 'sheet_delete', src: p[1], kind: p[2], idx: p[3]}).then(lsAdjDone).catch(function(){ alert('Could not remove.'); }); return; }
  if (!confirm('Remove this item?')) return; lsAdjPost({action: 'adj_delete', id: k.replace(/^a/, '')}).then(lsAdjDone).catch(function(){ alert('Could not remove.'); });
}
function lsLinkSave(){
  var fd = new FormData(); fd.append('action', 'live_link_save');
  document.querySelectorAll('.lsLink').forEach(function(s){ fd.append(s.dataset.k, s.value); });
  fetch(location.pathname + location.search, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); })
    .then(function(j){ if (!j.ok) { alert(j.msg || 'Could not save.'); return; } location.reload(); }).catch(function(){ alert('Could not save the links.'); });
}
/* click an editable amount → box; Enter / leaving the box saves, Esc cancels */
document.addEventListener('click', function(e){
  var td = e.target.closest && e.target.closest('td.edc'); if (!td || td.querySelector('input') || e.target.classList.contains('edR')) return;
  var old = td.dataset.v, inp = document.createElement('input'); inp.type = 'text'; inp.inputMode = 'decimal'; inp.className = 'edIn'; inp.value = parseFloat(old) ? old : '';
  td.innerHTML = ''; td.appendChild(inp); inp.focus(); inp.select();
  var done = false, finish = function(save){
    if (done) return; done = true;
    var v = inp.value.replace(/,/g, '').trim();
    var inTbl = td.dataset.row != null;                  /* a cell of the main table (No Pay) */
    if (!save || v === '' && !parseFloat(old) || parseFloat(v) === parseFloat(old)) { td.innerHTML = money(old) + (inTbl ? '' : ' <i class="fa-solid fa-pen edI"></i>'); return; }
    td.innerHTML = '<span style="color:#8e909a">Saving…</span>';
    if (inTbl) { LS_CUR = LS_ROWS[+td.dataset.row]; LS_TBL = 1; }
    if (td.dataset.comp) lsIncSave(td.dataset.comp, v === '' ? '0' : v); else lsOvSave(td.dataset.f, v === '' ? '0' : v);
  };
  inp.addEventListener('keydown', function(k){ if (k.key === 'Enter') { k.preventDefault(); finish(true); } else if (k.key === 'Escape') { k.preventDefault(); k.stopPropagation(); finish(false); } });
  inp.addEventListener('blur', function(){ finish(true); });
});
function lsIncSave(k, v){
  if (v !== '' && !(parseFloat(v) >= 0)) { alert('Enter an amount (0 or more).'); return; }
  if (v === '' && !confirm('Clear this incentive amount on the Incentives Sheet?')) return;
  lsAdjPost({action: 'inc_save', comp: k, amount: v}).then(lsAdjDone).catch(function(){ alert('Could not save (network / session).'); });
}
function lsOvSave(f, v){
  if (v !== '' && !(parseFloat(v) >= 0)) { alert('Enter an amount (0 or more).'); return; }
  lsAdjPost({action: 'ov_save', field: f, amount: v}).then(lsAdjDone).catch(function(){ alert('Could not save (network / session).'); });
}
/* Select2 on the Payroll Month select */
if (window.jQuery && jQuery.fn.select2) jQuery('select[name=period_id]').select2({width: '200px', minimumResultsForSearch: 8});
/* back on the page after a save: open the same employee again */
window.addEventListener('load', function(){ try { var y = sessionStorage.getItem('lsY'); if (y !== null) { sessionStorage.removeItem('lsY'); var sc = document.querySelector('.scroll'), a = y.split(','); if (sc) { sc.scrollTop = +a[0]; sc.scrollLeft = +a[1]; } } } catch (e) {} });
window.addEventListener('load', function(){ var m = /#emp=(\d+)/.exec(location.hash); if (!m) return; for (var i = 0; i < LS_ROWS.length; i++) if (String(LS_ROWS[i].eid) === m[1]) { lsShow(i); break; } });
function lsHide(){ if (window.jQuery && jQuery('#adjH').data('select2')) jQuery('#adjH').select2('close'); document.getElementById('lsM').classList.remove('on'); try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {} }
document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && !document.querySelector('.select2-container--open') && !(document.activeElement && document.activeElement.classList.contains('edIn'))) lsHide(); }, true);   /* capture: checked before Select2 closes its list */   /* Esc in an open Select2 only closes the list */
function lsApply(){
  var cats = [].filter.call(document.querySelectorAll('.lsCat'), function(c){ c.parentElement.classList.toggle('off', !c.checked); return c.checked; }).map(function(c){ return c.value; });
  var q = (document.getElementById('lsQ').value || '').trim().toLowerCase();
  document.querySelectorAll('#lsTbl tbody tr[data-cat]').forEach(function(tr){
    var on = cats.indexOf(tr.dataset.cat) >= 0;
    if (on && q && tr.classList.contains('r')) on = tr.dataset.s.indexOf(q) >= 0;
    if (on && q && !tr.classList.contains('r')) on = false;          /* group / sub total rows hidden while searching */
    tr.style.display = on ? '' : 'none';
  });
}
function lsExport(){
  var go = function(){
    var t = document.getElementById('lsTbl').cloneNode(true);
    t.querySelectorAll('tr').forEach(function(tr){ if (tr.style.display === 'none') tr.remove(); });
    t.querySelectorAll('td.nm').forEach(function(td){ td.textContent = td.dataset.full || td.textContent; });   /* full name in the Excel */
    var wb = XLSX.utils.table_to_book(t, {sheet: 'Live Salary', raw: false});
    XLSX.writeFile(wb, 'Live_Salary_<?= $h(preg_replace('/\W+/', '_', $plabel)) ?>.xlsx');
  };
  if (window.XLSX) return go();
  var s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js'; s.onload = go; s.onerror = function(){ alert('Could not load the Excel library (internet needed).'); }; document.head.appendChild(s);
}
</script>
</body></html>
