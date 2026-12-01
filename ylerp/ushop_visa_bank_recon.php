<?php
/**
 * ushop_visa_bank_recon.php — U Shop VISA (card) settlements ↔ bank statement reconciliation.
 *
 *  Data      : the BOC EDC settlement rows of the U Shop system (U Shop database: visa_reconciliations + visa_reconciliation_rows,
 *              invoice from ushop_invoices) are copied into this database (usv_rows) with "Get U Shop data".
 *              The U Shop database is reached with the USHOP_DB_HOST / USHOP_DB_USER / USHOP_DB_PASS / USHOP_DB_NAME constants
 *              of config.php when they are set, else with the login in Settings, else through this connection (`db name`.table).
 *  Reconcile : bank credits whose description has the settlement text (Settings, default EDC-BOC-MID-) and the MID,
 *              dated on / after the transaction date (within the days of Settings), amount within the tolerance:
 *              the settlement rows of one MID and day (or several days together) ↔ one bank credit.
 *              What is not found automatically is reconciled by hand from the bank credit (tick settlement rows, see the difference).
 *  Save      : ticked matches are saved (usv_matches); the bank statement line gets the reconcile status / category / remark.
 *  Delete    : a saved match is deleted → its rows are open again and the bank line is cleared.
 */
date_default_timezone_set('Asia/Colombo');
ob_start();
include_once 'config.php';
ob_end_clean();
@include_once __DIR__ . '/auth.php';
if (function_exists('requireLogin')) requireLogin();
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

const USV_SOURCE = 'ushop_visa';
const USV_CATEGORY = 'U Shop Visa Reconcile';
function usv_q($conn, $sql) { try { return mysqli_query($conn, $sql); } catch (Throwable $e) { return false; } }
function usv_e($conn, $v) { return mysqli_real_escape_string($conn, (string)$v); }
function usv_digits($s) { return preg_replace('/\D+/', '', (string)$s); }
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$USER = (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'system');
$CAN_EDIT = !function_exists('rbac_can') || rbac_can('edit', 'ushop_visa_bank_recon');
$CAN_DEL  = !function_exists('rbac_can') || rbac_can('delete', 'ushop_visa_bank_recon');

/* ── tables ── */
function usv_ensure($conn) {
    static $d = false; if ($d) return; $d = true;
    usv_q($conn, "CREATE TABLE IF NOT EXISTS usv_settings (k VARCHAR(40) NOT NULL PRIMARY KEY, v TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    usv_q($conn, "CREATE TABLE IF NOT EXISTS usv_rows (id INT AUTO_INCREMENT PRIMARY KEY, src_id INT NOT NULL, src_recon_id INT NULL, mid VARCHAR(100) NULL, location VARCHAR(100) NULL,
        statement_date DATE NULL, filename VARCHAR(255) NULL, trx_date DATE NULL, card_number VARCHAR(30) NULL, terminal VARCHAR(30) NULL, auth_code VARCHAR(30) NULL,
        amount DECIMAL(14,2) NULL, comm DECIMAL(14,2) NULL, net DECIMAL(14,2) NULL, invoice_no VARCHAR(100) NULL, customer VARCHAR(255) NULL,
        match_id INT NULL, synced_at DATETIME NULL, UNIQUE KEY uq_src (src_id), KEY k_mid_date (mid, trx_date), KEY k_match (match_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    usv_q($conn, "CREATE TABLE IF NOT EXISTS usv_matches (id INT AUTO_INCREMENT PRIMARY KEY, bank_txn_id INT NOT NULL, mid VARCHAR(100) NULL, bank_date DATE NULL,
        bank_amount DECIMAL(14,2) NULL, rows_total DECIMAL(14,2) NULL, diff DECIMAL(14,2) NULL, method VARCHAR(10) NULL, remark VARCHAR(255) NULL,
        created_by VARCHAR(100) NULL, created_at DATETIME NULL, KEY k_txn (bank_txn_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach (['recon_status' => 'VARCHAR(20) NULL', 'recon_source' => 'VARCHAR(30) NULL', 'recon_category' => 'VARCHAR(60) NULL', 'recon_ref_id' => 'INT NULL',
              'recon_remark' => 'VARCHAR(500) NULL', 'recon_by' => 'VARCHAR(100) NULL', 'recon_at' => 'DATETIME NULL'] as $c => $def)
        usv_q($conn, "ALTER TABLE bank_statement_transactions ADD COLUMN IF NOT EXISTS `$c` $def");
}
usv_ensure($conn);

/* ── settings ── */
$DEF = ['ushop_db' => 'u645685294_ushop', 'db_host' => '', 'db_user' => '', 'db_pass' => '', 'prefix' => 'EDC-BOC-MID-', 'days' => '3', 'tol' => '1', 'basis' => 'net', 'account_id' => '0'];
$S = $DEF; $q = usv_q($conn, "SELECT k, v FROM usv_settings"); while ($q && ($x = mysqli_fetch_row($q))) if (array_key_exists($x[0], $S)) $S[$x[0]] = (string)$x[1];
$DAYS = max(0, min(15, (int)$S['days'])); $TOL = max(0, (float)$S['tol']); $BASIS = $S['basis'] === 'amount' ? 'amount' : 'net';

/* the U Shop database: [link, table prefix, label] */
function usv_src($conn, $S) {
    if (defined('USHOP_DB_NAME') && defined('USHOP_DB_USER')) {
        $l = @mysqli_connect(defined('USHOP_DB_HOST') ? USHOP_DB_HOST : 'localhost', USHOP_DB_USER, defined('USHOP_DB_PASS') ? USHOP_DB_PASS : '', USHOP_DB_NAME);
        return $l ? [$l, '', 'config.php login'] : [null, '', 'config.php login failed: ' . mysqli_connect_error()];
    }
    if (trim($S['db_user']) !== '') {
        $l = @mysqli_connect(trim($S['db_host']) ?: 'localhost', trim($S['db_user']), $S['db_pass'], trim($S['ushop_db']));
        return $l ? [$l, '', 'Settings login'] : [null, '', 'Settings login failed: ' . mysqli_connect_error()];
    }
    $db = preg_replace('/[^\w$]/', '', $S['ushop_db']);
    return [$conn, $db !== '' ? "`$db`." : '', 'same connection'];
}

/* ── open rows / bank credits ── */
function usv_open_rows($conn, $from, $to) {
    $o = []; $q = usv_q($conn, "SELECT * FROM usv_rows WHERE match_id IS NULL AND trx_date BETWEEN '$from' AND '$to' ORDER BY mid, trx_date, id");
    while ($q && ($x = mysqli_fetch_assoc($q))) $o[(int)$x['id']] = $x; return $o;
}
function usv_open_credits($conn, $S, $from, $to) {
    $pre = usv_e($conn, trim($S['prefix'])); $acc = (int)$S['account_id'];
    $o = []; $q = usv_q($conn, "SELECT t.id, t.transaction_date, t.description, t.reference, t.credit, u.account_id, u.account_number
        FROM bank_statement_transactions t LEFT JOIN bank_statement_uploads u ON u.id = t.upload_id
        WHERE t.credit > 0 AND t.description LIKE '%$pre%' AND t.transaction_date BETWEEN '$from' AND '$to'
          AND (t.recon_status IS NULL OR t.recon_status = '')" . ($acc ? " AND u.account_id = $acc" : '') . " ORDER BY t.transaction_date, t.id");
    while ($q && ($x = mysqli_fetch_assoc($q))) { $x['mid'] = usv_desc_mid($x['description'], $S['prefix']); $o[(int)$x['id']] = $x; }
    return $o;
}
/* the MID in a bank description: the digits after the prefix (EDC-BOC-MID-3000154111408 → 3000154111408) */
function usv_desc_mid($desc, $prefix) {
    $p = stripos((string)$desc, trim($prefix)); if ($p === false) return '';
    return preg_match('/^\s*([0-9]{4,})/', substr($desc, $p + strlen(trim($prefix))), $m) ? $m[1] : '';
}
function usv_mid_eq($a, $b) { $a = usv_digits($a); $b = usv_digits($b); if ($a === '' || $b === '') return false; return $a === $b || substr($a, -strlen($b)) === $b || substr($b, -strlen($a)) === $a; }

/* groups of open rows: one per MID and transaction day */
function usv_units($rows, $basis) {
    $u = [];
    foreach ($rows as $id => $r) {
        $k = usv_digits($r['mid']) . '|' . $r['trx_date'];
        if (!isset($u[$k])) $u[$k] = ['k' => $k, 'mid' => $r['mid'], 'date' => $r['trx_date'], 'location' => $r['location'], 'ids' => [], 'total' => 0.0, 'n' => 0];
        $u[$k]['ids'][] = $id; $u[$k]['total'] = round($u[$k]['total'] + (float)$r[$basis], 2); $u[$k]['n']++;
    }
    return $u;
}
/* automatic matching: 1 day ↔ 1 credit, then several days of the MID ↔ 1 credit (up to 5 days) */
function usv_match($units, $credits, $days, $tol) {
    $pairs = []; $usedU = []; $usedC = [];
    $dd = function ($a, $b) { return (int)round((strtotime($b) - strtotime($a)) / 86400); };
    foreach ($units as $k => $u) {
        $best = null; $bd = 99;
        foreach ($credits as $cid => $c) {
            if (isset($usedC[$cid]) || !usv_mid_eq($u['mid'], $c['mid'])) continue;
            $d = $dd($u['date'], $c['transaction_date']); if ($d < 0 || $d > $days) continue;
            if (abs((float)$c['credit'] - $u['total']) > $tol + 0.0001) continue;
            if ($d < $bd) { $bd = $d; $best = $cid; }
        }
        if ($best !== null) { $usedU[$k] = 1; $usedC[$best] = 1; $pairs[] = ['cid' => $best, 'units' => [$k], 'how' => 'same day total']; }
    }
    foreach ($credits as $cid => $c) {
        if (isset($usedC[$cid])) continue;
        $cand = [];
        foreach ($units as $k => $u) { if (isset($usedU[$k]) || !usv_mid_eq($u['mid'], $c['mid'])) continue; $d = $dd($u['date'], $c['transaction_date']); if ($d >= 0 && $d <= $days + 4) $cand[] = $k; }
        if (count($cand) < 2) continue; $cand = array_slice($cand, 0, 12); $n = count($cand); $hit = null;
        for ($m = 1; $m < (1 << $n) && $hit === null; $m++) {
            $bits = substr_count(decbin($m), '1'); if ($bits < 2 || $bits > 5) continue;
            $s = 0.0; $pick = []; for ($i = 0; $i < $n; $i++) if ($m & (1 << $i)) { $s += $units[$cand[$i]]['total']; $pick[] = $cand[$i]; }
            if (abs((float)$c['credit'] - $s) <= $tol + 0.0001) $hit = $pick;
        }
        if ($hit) { foreach ($hit as $k) $usedU[$k] = 1; $usedC[$cid] = 1; $pairs[] = ['cid' => $cid, 'units' => $hit, 'how' => count($hit) . ' days together']; }
    }
    return $pairs;
}
/* save one match: bank credit ↔ settlement rows */
function usv_save_match($conn, $cid, $rowIds, $method, $remark, $by, $basis) {
    $cid = (int)$cid; $rowIds = array_values(array_unique(array_map('intval', $rowIds))); if (!$cid || !$rowIds) return 'Nothing to save.';
    $t = usv_q($conn, "SELECT * FROM bank_statement_transactions WHERE id = $cid"); $t = $t ? mysqli_fetch_assoc($t) : null;
    if (!$t) return 'Bank line not found.'; if (!in_array((string)$t['recon_status'], ['', 'NULL'], true) && $t['recon_status'] !== null) return 'The bank line is already reconciled.';
    $in = implode(',', $rowIds);
    $q = usv_q($conn, "SELECT id, mid, $basis v, match_id FROM usv_rows WHERE id IN ($in)"); $tot = 0.0; $mid = ''; $n = 0;
    while ($q && ($x = mysqli_fetch_assoc($q))) { if ($x['match_id']) return 'A settlement row is already reconciled.'; $tot += (float)$x['v']; $mid = $mid ?: $x['mid']; $n++; }
    if ($n !== count($rowIds)) return 'Settlement rows not found.';
    $tot = round($tot, 2); $diff = round((float)$t['credit'] - $tot, 2); $by_ = usv_e($conn, $by);
    if (!usv_q($conn, "INSERT INTO usv_matches (bank_txn_id, mid, bank_date, bank_amount, rows_total, diff, method, remark, created_by, created_at)
        VALUES ($cid, '" . usv_e($conn, $mid) . "', '" . usv_e($conn, $t['transaction_date']) . "', " . (float)$t['credit'] . ", $tot, $diff, '" . usv_e($conn, $method) . "', '" . usv_e($conn, mb_substr($remark, 0, 250)) . "', '$by_', NOW())")) return 'Could not save: ' . mysqli_error($conn);
    $mId = (int)mysqli_insert_id($conn);
    usv_q($conn, "UPDATE usv_rows SET match_id = $mId WHERE id IN ($in) AND match_id IS NULL");
    $rm = usv_e($conn, mb_substr("U Shop VISA MID $mid | $n settlement row(s) Rs " . number_format($tot, 2) . ($diff != 0 ? ' | difference Rs ' . number_format($diff, 2) : '') . ($remark !== '' ? ' | ' . $remark : ''), 0, 490));
    usv_q($conn, "UPDATE bank_statement_transactions SET recon_status = 'reconciled', recon_source = '" . USV_SOURCE . "', recon_category = '" . USV_CATEGORY . "', recon_ref_id = $mId,
        recon_remark = '$rm', recon_by = '$by_', recon_at = NOW() WHERE id = $cid");
    return '';
}

/* ── actions ── */
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'settings' && $CAN_EDIT) {
        foreach ($DEF as $k => $v) {
            if (!array_key_exists($k, $_POST)) continue; $val = trim((string)$_POST[$k]);
            if ($k === 'db_pass' && $val === '' && empty($_POST['db_pass_clear'])) continue;     /* empty = keep the saved password */
            usv_q($conn, "REPLACE INTO usv_settings (k, v) VALUES ('" . usv_e($conn, $k) . "', '" . usv_e($conn, $val) . "')");
        }
        header('Location: ?' . http_build_query(array_intersect_key($_GET, ['tab' => 1, 'from' => 1, 'to' => 1]) + ['msg' => 'Settings saved.'])); exit;
    }
    if ($act === 'sync' && $CAN_EDIT) {
        [$L, $P, $how] = usv_src($conn, $S);
        if (!$L) $err = 'Could not reach the U Shop database (' . $how . ').';
        else {
            $sql = "SELECT rr.id, rr.reconciliation_id, rr.trx_date, rr.card_number, rr.terminal, rr.auth_code, rr.amount, rr.comm, rr.net,
                           vr.mid, vr.location, vr.statement_date, vr.filename, inv.doc_no, inv.customer_name
                    FROM {$P}visa_reconciliation_rows rr JOIN {$P}visa_reconciliations vr ON vr.id = rr.reconciliation_id
                    LEFT JOIN {$P}ushop_invoices inv ON inv.id = rr.invoice_id";
            $r = usv_q($L, $sql);
            if (!$r) $err = 'Could not read the U Shop VISA settlements (' . $how . '): ' . mysqli_error($L);
            else {
                $n = 0; $seen = [];
                while ($x = mysqli_fetch_assoc($r)) {
                    $seen[] = (int)$x['id']; $v = function ($k) use ($conn, $x) { return $x[$k] === null ? 'NULL' : "'" . usv_e($conn, $x[$k]) . "'"; };
                    usv_q($conn, "INSERT INTO usv_rows (src_id, src_recon_id, mid, location, statement_date, filename, trx_date, card_number, terminal, auth_code, amount, comm, net, invoice_no, customer, synced_at)
                        VALUES (" . (int)$x['id'] . ", " . (int)$x['reconciliation_id'] . ", {$v('mid')}, {$v('location')}, {$v('statement_date')}, {$v('filename')}, {$v('trx_date')}, {$v('card_number')}, {$v('terminal')},
                                {$v('auth_code')}, {$v('amount')}, {$v('comm')}, {$v('net')}, {$v('doc_no')}, {$v('customer_name')}, NOW())
                        ON DUPLICATE KEY UPDATE src_recon_id = VALUES(src_recon_id), mid = VALUES(mid), location = VALUES(location), statement_date = VALUES(statement_date), filename = VALUES(filename),
                            trx_date = IF(match_id IS NULL, VALUES(trx_date), trx_date), card_number = VALUES(card_number), terminal = VALUES(terminal), auth_code = VALUES(auth_code),
                            amount = IF(match_id IS NULL, VALUES(amount), amount), comm = IF(match_id IS NULL, VALUES(comm), comm), net = IF(match_id IS NULL, VALUES(net), net),
                            invoice_no = VALUES(invoice_no), customer = VALUES(customer), synced_at = NOW()");
                    $n++;
                }
                /* rows removed in U Shop and not reconciled here: removed here too */
                $gone = 0;
                if ($seen) { usv_q($conn, "DELETE FROM usv_rows WHERE match_id IS NULL AND src_id NOT IN (" . implode(',', $seen) . ")"); $gone = mysqli_affected_rows($conn); }
                header('Location: ?' . http_build_query(array_intersect_key($_GET, ['tab' => 1, 'from' => 1, 'to' => 1]) + ['msg' => "U Shop data received: $n settlement row(s)" . ($gone > 0 ? ", $gone removed" : '') . " ($how)."])); exit;
            }
        }
    }
    if ($act === 'save' && $CAN_EDIT) {
        $items = json_decode((string)($_POST['items'] ?? ''), true); $ok = 0; $bad = [];
        foreach (is_array($items) ? $items : [] as $it) {
            $e_ = usv_save_match($conn, (int)($it['cid'] ?? 0), (array)($it['rows'] ?? []), ($it['m'] ?? '') === 'manual' ? 'manual' : 'auto', trim((string)($it['remark'] ?? '')), $USER, $BASIS);
            if ($e_ === '') $ok++; else $bad[] = $e_;
        }
        header('Content-Type: application/json'); echo json_encode(['ok' => $ok > 0 || !$bad, 'msg' => "$ok match(es) saved." . ($bad ? ' ' . implode(' ', array_unique($bad)) : '')]); exit;
    }
    if ($act === 'delete' && $CAN_DEL) {
        $id = (int)($_POST['id'] ?? 0); $t = usv_q($conn, "SELECT bank_txn_id FROM usv_matches WHERE id = $id"); $t = $t ? mysqli_fetch_row($t) : null;
        if ($t) {
            usv_q($conn, "UPDATE usv_rows SET match_id = NULL WHERE match_id = $id");
            usv_q($conn, "DELETE FROM usv_matches WHERE id = $id");
            usv_q($conn, "UPDATE bank_statement_transactions SET recon_status = NULL, recon_source = NULL, recon_category = NULL, recon_ref_id = NULL, recon_remark = NULL, recon_by = NULL, recon_at = NULL
                          WHERE id = " . (int)$t[0] . " AND recon_source = '" . USV_SOURCE . "'");
        }
        header('Content-Type: application/json'); echo json_encode(['ok' => (bool)$t, 'msg' => $t ? 'Match deleted — the rows and the bank line are open again.' : 'Not found.']); exit;
    }
    if (in_array($act, ['settings', 'sync', 'save', 'delete'], true) && $err === '') $err = 'Permission blocked for your role.';
}
if (isset($_GET['msg'])) $msg = (string)$_GET['msg'];

/* ── page data ── */
$tab = in_array($_GET['tab'] ?? '', ['run', 'open', 'saved'], true) ? $_GET['tab'] : 'run';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-t');
if ($to < $from) $to = $from;
$bankTo = date('Y-m-d', strtotime("$to +" . ($DAYS + 4) . ' days'));
$ROWS = usv_open_rows($conn, $from, $to);
$CRED = usv_open_credits($conn, $S, $from, $bankTo);
$UNITS = usv_units($ROWS, $BASIS);
$PAIRS = $tab === 'run' ? usv_match($UNITS, $CRED, $DAYS, $TOL) : [];
$pairedU = []; $pairedC = []; foreach ($PAIRS as $p) { $pairedC[$p['cid']] = 1; foreach ($p['units'] as $k) $pairedU[$k] = 1; }
$last = usv_q($conn, "SELECT MAX(synced_at), COUNT(*), SUM(match_id IS NULL) FROM usv_rows"); $last = $last ? mysqli_fetch_row($last) : [null, 0, 0];
$SAVED = [];
if ($tab === 'saved') {
    $q = usv_q($conn, "SELECT m.*, t.description, t.transaction_date FROM usv_matches m LEFT JOIN bank_statement_transactions t ON t.id = m.bank_txn_id
                        WHERE m.bank_date BETWEEN '$from' AND '$bankTo' ORDER BY m.bank_date DESC, m.id DESC");
    while ($q && ($x = mysqli_fetch_assoc($q))) { $x['rows'] = []; $SAVED[(int)$x['id']] = $x; }
    if ($SAVED) { $q = usv_q($conn, "SELECT * FROM usv_rows WHERE match_id IN (" . implode(',', array_keys($SAVED)) . ") ORDER BY trx_date, id"); while ($q && ($x = mysqli_fetch_assoc($q))) $SAVED[(int)$x['match_id']]['rows'][] = $x; }
}
$ACCS = []; $q = usv_q($conn, "SELECT DISTINCT u.account_id, u.account_number, u.bank_type FROM bank_statement_uploads u ORDER BY u.account_number"); while ($q && ($x = mysqli_fetch_assoc($q))) $ACCS[] = $x;
$num = function ($v) { return abs((float)$v) < 0.005 ? '-' : ((float)$v < 0 ? '(' . number_format(-(float)$v, 2) . ')' : number_format((float)$v, 2)); };
$dt = function ($d) { return $d ? date('d M Y', strtotime($d)) : ''; };
$qs = function ($x) use ($tab, $from, $to) { return '?' . http_build_query($x + ['tab' => $tab, 'from' => $from, 'to' => $to]); };
$srcHow = defined('USHOP_DB_NAME') && defined('USHOP_DB_USER') ? 'config.php login (USHOP_DB_*)' : (trim($S['db_user']) !== '' ? 'Settings login' : 'this connection, database `' . $S['ushop_db'] . '`');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>U Shop Visa Reconciliation</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
:root{ --ob-navy:#1F497D; --ob-acc:#4F81BD; --ob-pale:#DCE6F1; --ob-line:#0070C0; --ink:#1d1f22; --grid:#c9c9c4; --win:#ecebe4; --neg:#b3261e; --ok:#1e6b34; --f: Tahoma, Verdana, "Segoe UI", Geneva, sans-serif; }
html,body{height:100%} *{box-sizing:border-box}
body{margin:0;background:linear-gradient(160deg,#8a8d93,#6f7278);font:11px/1.3 var(--f);color:var(--ink);padding:8px 10px}
.win{height:100%;display:flex;flex-direction:column;background:var(--win);border:1px solid #4a4c52;border-radius:7px 7px 3px 3px;box-shadow:0 6px 22px rgba(0,0,0,.35);overflow:hidden}
.tb{flex:none;display:flex;align-items:center;gap:8px;padding:5px 8px;background:linear-gradient(#e9f0f8,#DCE6F1 45%,#B8CCE4);border-bottom:2px solid var(--ob-line)}
.tb h1{margin:0;font-size:13px;color:var(--ob-navy);flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.btn{font:bold 11px var(--f);height:24px;padding:0 11px;border:1px solid #385d8a;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;color:#fff;text-decoration:none;
  background:linear-gradient(#86a9db,var(--ob-acc) 55%,#3d6cad);box-shadow:0 2px 3px rgba(0,0,0,.3),inset 0 1px 0 rgba(255,255,255,.4);text-shadow:0 -1px 0 rgba(0,0,0,.25)}
.btn:hover{background:linear-gradient(#9dbbe6,#5f8fcb 55%,#4877b8)} .btn.pri{background:linear-gradient(#5b87c6,#2E5A8E 55%,var(--ob-navy));border-color:#16365e}
.btn.del{background:linear-gradient(#e8908e,#c0504d 55%,#a33f3c);border-color:#8f3533} .btn.sm{height:20px;padding:0 7px;font-size:10px} .btn:disabled{opacity:.5;cursor:default}
.bar{flex:none;display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:5px 8px;background:#f6f5f0;border-bottom:1px solid #a7a9ad}
.bar label{font-weight:bold;color:#55585e} .sp{flex:1}
.bar input,.bar select,.mf input,.mf select{font:11px var(--f);height:22px;border:1px solid #8e909a;border-radius:2px;padding:0 4px;background:#fff}
.tabs{display:flex;gap:3px} .tab{padding:3px 10px;border:1px solid var(--ob-line);border-radius:10px;background:#fff;color:var(--ob-navy);font-weight:bold;text-decoration:none} .tab.on{background:var(--ob-navy);color:#fff}
.kpis{flex:none;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;padding:6px 8px}
.kpi{border:1px solid #a7a9ad;background:#f6f5f0;padding:4px 8px} .kpi .k{font-weight:bold;color:#55585e;font-size:10px;text-transform:uppercase}
.kpi .v{font-size:15px;font-weight:bold;font-variant-numeric:tabular-nums;color:var(--ob-navy);margin-top:1px}
.scroll{flex:1;min-height:0;overflow:auto;padding:0 8px 8px}
h2{margin:8px 0 4px;font-size:12px;color:#fff;background:linear-gradient(#3a64a0,var(--ob-navy));padding:3px 8px;display:flex;align-items:center;gap:8px}
h2.g{background:linear-gradient(#4fa36a,#2e7d46)} h2.r{background:linear-gradient(#df8b89,#c0504d 55%,#a33f3c)} h2 .sp{flex:1}
table{border-collapse:collapse;font-variant-numeric:tabular-nums;font-size:10.5px;background:#fff;width:auto}
th,td{border:1px solid var(--grid);padding:1px 6px;height:18px;white-space:nowrap;vertical-align:top}
thead th{background:#eef2f7;color:var(--ob-navy);text-align:center;position:sticky;top:0;z-index:1}
td.n{text-align:right} td.c{text-align:center} td.neg{color:var(--neg)} td.okc{color:var(--ok);font-weight:bold} td.i{color:#8e909a}
tr.sub td{background:#fafaf7;color:#55585e} tr.grp td{border-top:2px solid #b8cce4}
tr:hover td{background:#fff8d6}
.msg{margin:6px 8px 0;padding:4px 8px;border:1px solid #9fd4ae;background:#e9f7ec;color:var(--ok);font-weight:bold} .msg.err{border-color:#f1aeb5;background:#fdecea;color:var(--neg)}
.note{color:#55585e;font-size:10px;margin:6px 0;max-width:1000px;line-height:1.45}
.mdl{position:fixed;inset:0;background:rgba(30,32,36,.45);display:none;align-items:center;justify-content:center;z-index:8;padding:12px}.mdl.on{display:flex}
.mbox{width:min(980px,100%);max-height:92vh;display:flex;flex-direction:column;background:var(--win);border:1px solid #4a4c52;border-radius:7px;box-shadow:0 10px 30px rgba(0,0,0,.4);overflow:hidden}
.mbody{overflow:auto;padding:8px} .mf{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px 14px;padding:8px} .mf label{display:flex;flex-direction:column;gap:2px;font-weight:bold;color:#55585e}
.tally{padding:5px 8px;font-weight:bold} .tally.ok{color:var(--ok)} .tally.bad{color:var(--neg)}
@media (max-width:900px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))} body{padding:4px}}
</style></head><body>
<div class="win">
  <div class="tb">
    <a href="<?= $h(!empty($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'ushop_visa_bank_recon') === false ? $_SERVER['HTTP_REFERER'] : 'bank_statements.php') ?>" class="btn"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1><i class="fa-brands fa-cc-visa"></i> U Shop Visa Reconciliation</h1>
    <?php if ($CAN_EDIT): ?><form method="post" action="<?= $h($qs([])) ?>" style="margin:0"><input type="hidden" name="action" value="sync"><button class="btn" title="Copy the U Shop VISA settlement rows into this database"><i class="fa-solid fa-cloud-arrow-down"></i> Get U Shop data</button></form><?php endif; ?>
    <button class="btn" onclick="document.getElementById('mS').classList.add('on')"><i class="fa-solid fa-gear"></i> Settings</button>
  </div>
  <form class="bar" method="get">
    <div class="tabs"><?php foreach (['run' => 'Reconcile', 'open' => 'Not reconciled', 'saved' => 'Saved'] as $k => $l): ?><a class="tab<?= $tab === $k ? ' on' : '' ?>" href="?<?= $h(http_build_query(['tab' => $k, 'from' => $from, 'to' => $to])) ?>"><?= $l ?></a><?php endforeach; ?></div>
    <input type="hidden" name="tab" value="<?= $h($tab) ?>">
    <label>Transaction date</label><input type="date" name="from" value="<?= $h($from) ?>"> – <input type="date" name="to" value="<?= $h($to) ?>">
    <button class="btn" type="submit"><i class="fa-solid fa-rotate"></i> Load</button>
    <span class="sp"></span>
    <span style="color:#55585e">U Shop data: <b><?= (int)$last[1] ?></b> rows, <?= (int)$last[2] ?> open · received <?= $last[0] ? $h(date('d M Y H:i', strtotime($last[0]))) : 'never' ?> · bank text "<?= $h($S['prefix']) ?>" · ±<?= $h($TOL) ?> · <?= $DAYS ?> day(s) · <?= $BASIS === 'net' ? 'net (after commission)' : 'gross amount' ?></span>
  </form>
  <?php if ($msg !== ''): ?><div class="msg"><?= $h($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="msg err"><?= $h($err) ?></div><?php endif; ?>
  <div class="kpis">
    <div class="kpi"><div class="k">Open settlement rows</div><div class="v"><?= count($ROWS) ?></div></div>
    <div class="kpi"><div class="k">Open rows total (<?= $BASIS ?>)</div><div class="v"><?= $num(array_sum(array_map(function ($r) use ($BASIS) { return (float)$r[$BASIS]; }, $ROWS))) ?></div></div>
    <div class="kpi"><div class="k">Open EDC bank credits</div><div class="v"><?= count($CRED) ?></div></div>
    <div class="kpi"><div class="k">Open credits total</div><div class="v"><?= $num(array_sum(array_column($CRED, 'credit'))) ?></div></div>
    <div class="kpi"><div class="k"><?= $tab === 'saved' ? 'Saved matches' : 'Found now' ?></div><div class="v" style="color:var(--ok)"><?= $tab === 'saved' ? count($SAVED) : count($PAIRS) ?></div></div>
  </div>
  <div class="scroll">
  <?php if ($tab === 'run'): ?>
    <h2 class="g"><i class="fa-solid fa-link"></i> Tallied — <?= count($PAIRS) ?><span class="sp"></span><?php if ($CAN_EDIT && $PAIRS): ?><label style="font-weight:normal"><input type="checkbox" id="allP" checked onclick="document.querySelectorAll('.pk').forEach(function(c){c.checked=this.checked}.bind(this))"> all</label><button class="btn pri sm" onclick="usvSaveAuto()"><i class="fa-solid fa-floppy-disk"></i> Save ticked</button><?php endif; ?></h2>
    <?php if (!$PAIRS): ?><div class="note">Nothing tallied automatically for this range<?= !$ROWS ? ' — no open U Shop settlement rows (use Get U Shop data)' : '' ?>.</div><?php else: ?>
    <table><thead><tr><th></th><th>Bank date</th><th>Bank description</th><th>Credit</th><th>MID</th><th>Settlement days</th><th>Rows</th><th>Settlement total</th><th>Difference</th><th>How</th></tr></thead><tbody>
    <?php foreach ($PAIRS as $i => $p): $c = $CRED[$p['cid']]; $ids = []; $tot = 0; $n = 0; $days = [];
        foreach ($p['units'] as $k) { $ids = array_merge($ids, $UNITS[$k]['ids']); $tot += $UNITS[$k]['total']; $n += $UNITS[$k]['n']; $days[] = date('d M', strtotime($UNITS[$k]['date'])); } $df = round((float)$c['credit'] - $tot, 2); ?>
      <tr><td class="c"><input type="checkbox" class="pk" data-cid="<?= (int)$p['cid'] ?>" data-rows="<?= $h(implode(',', $ids)) ?>" checked<?= $CAN_EDIT ? '' : ' disabled' ?>></td>
        <td><?= $h($dt($c['transaction_date'])) ?></td><td><?= $h($c['description']) ?></td><td class="n"><?= $num($c['credit']) ?></td><td><?= $h($UNITS[$p['units'][0]]['mid']) ?></td>
        <td><?= $h(implode(', ', $days)) ?></td><td class="c"><?= $n ?></td><td class="n"><?= $num($tot) ?></td><td class="n <?= abs($df) < 0.005 ? 'okc' : 'neg' ?>"><?= $num($df) ?></td><td class="i"><?= $h($p['how']) ?></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>

    <?php $leftC = array_diff_key($CRED, $pairedC); ?>
    <h2 class="r"><i class="fa-solid fa-building-columns"></i> Bank EDC credits not tallied — <?= count($leftC) ?><span class="sp"></span><span style="font-weight:normal">click Reconcile to pick the settlement rows</span></h2>
    <?php if ($leftC): ?><table><thead><tr><th>Bank date</th><th>Description</th><th>Credit</th><th>MID read</th><th>Account</th><th></th></tr></thead><tbody>
      <?php foreach ($leftC as $cid => $c): ?><tr><td><?= $h($dt($c['transaction_date'])) ?></td><td><?= $h($c['description']) ?></td><td class="n"><?= $num($c['credit']) ?></td><td><?= $h($c['mid'] ?: '—') ?></td><td class="i"><?= $h($c['account_number']) ?></td>
        <td><?php if ($CAN_EDIT): ?><button class="btn sm" onclick="usvManual(<?= (int)$cid ?>)"><i class="fa-solid fa-hand-pointer"></i> Reconcile</button><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><div class="note">None.</div><?php endif; ?>

    <?php $leftU = array_diff_key($UNITS, $pairedU); ?>
    <h2 class="r"><i class="fa-brands fa-cc-visa"></i> U Shop settlements not tallied — <?= count($leftU) ?> day(s)</h2>
    <?php if ($leftU): ?><table><thead><tr><th>MID</th><th>Location</th><th>Transaction date</th><th>Rows</th><th>Total (<?= $BASIS ?>)</th><th>Expected bank date</th></tr></thead><tbody>
      <?php foreach ($leftU as $u): ?><tr><td><?= $h($u['mid']) ?></td><td><?= $h($u['location']) ?></td><td><?= $h($dt($u['date'])) ?></td><td class="c"><?= $u['n'] ?></td><td class="n"><?= $num($u['total']) ?></td><td class="i"><?= $h($dt($u['date'])) ?> – <?= $h($dt(date('Y-m-d', strtotime($u['date'] . " +$DAYS days")))) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><div class="note">None.</div><?php endif; ?>

  <?php elseif ($tab === 'open'): ?>
    <h2 class="r"><i class="fa-brands fa-cc-visa"></i> U Shop settlement rows not reconciled — <?= count($ROWS) ?></h2>
    <?php if ($ROWS): ?><table><thead><tr><th>Transaction date</th><th>MID</th><th>Location</th><th>Card</th><th>Terminal</th><th>Auth code</th><th>Invoice</th><th>Customer</th><th>Amount</th><th>Comm.</th><th>Net</th></tr></thead><tbody>
      <?php foreach ($ROWS as $r): ?><tr><td><?= $h($dt($r['trx_date'])) ?></td><td><?= $h($r['mid']) ?></td><td><?= $h($r['location']) ?></td><td><?= $h($r['card_number']) ?></td><td><?= $h($r['terminal']) ?></td><td><?= $h($r['auth_code']) ?></td>
        <td><?= $h($r['invoice_no']) ?></td><td><?= $h($r['customer']) ?></td><td class="n"><?= $num($r['amount']) ?></td><td class="n"><?= $num($r['comm']) ?></td><td class="n"><?= $num($r['net']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><div class="note">None in this range.</div><?php endif; ?>
    <h2 class="r"><i class="fa-solid fa-building-columns"></i> EDC bank credits not reconciled — <?= count($CRED) ?></h2>
    <?php if ($CRED): ?><table><thead><tr><th>Bank date</th><th>Description</th><th>Credit</th><th>MID read</th><th>Account</th><th></th></tr></thead><tbody>
      <?php foreach ($CRED as $cid => $c): ?><tr><td><?= $h($dt($c['transaction_date'])) ?></td><td><?= $h($c['description']) ?></td><td class="n"><?= $num($c['credit']) ?></td><td><?= $h($c['mid'] ?: '—') ?></td><td class="i"><?= $h($c['account_number']) ?></td>
        <td><?php if ($CAN_EDIT): ?><button class="btn sm" onclick="usvManual(<?= (int)$cid ?>)"><i class="fa-solid fa-hand-pointer"></i> Reconcile</button><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><div class="note">None in this range.</div><?php endif; ?>

  <?php else: ?>
    <h2 class="g"><i class="fa-solid fa-list-check"></i> Saved matches — <?= count($SAVED) ?> (bank date <?= $h($dt($from)) ?> – <?= $h($dt($bankTo)) ?>)</h2>
    <?php if ($SAVED): ?><table><thead><tr><th>Bank date</th><th>Bank description</th><th>Credit</th><th>MID</th><th>Rows</th><th>Settlement total</th><th>Difference</th><th>How</th><th>Remark</th><th>By</th><th></th></tr></thead><tbody>
      <?php foreach ($SAVED as $id => $m): ?>
        <tr class="grp"><td><?= $h($dt($m['bank_date'])) ?></td><td><?= $h($m['description']) ?></td><td class="n"><?= $num($m['bank_amount']) ?></td><td><?= $h($m['mid']) ?></td><td class="c"><?= count($m['rows']) ?></td><td class="n"><?= $num($m['rows_total']) ?></td>
          <td class="n <?= abs((float)$m['diff']) < 0.005 ? 'okc' : 'neg' ?>"><?= $num($m['diff']) ?></td><td class="i"><?= $h($m['method']) ?></td><td><?= $h($m['remark']) ?></td><td class="i"><?= $h($m['created_by']) ?> · <?= $h(date('d M H:i', strtotime($m['created_at']))) ?></td>
          <td><?php if ($CAN_DEL): ?><button class="btn del sm" onclick="usvDel(<?= (int)$id ?>)"><i class="fa-solid fa-trash"></i> Delete</button><?php endif; ?></td></tr>
        <?php foreach ($m['rows'] as $r): ?><tr class="sub"><td></td><td><?= $h($dt($r['trx_date'])) ?> · card <?= $h($r['card_number']) ?> · auth <?= $h($r['auth_code']) ?><?= $r['invoice_no'] ? ' · ' . $h($r['invoice_no']) : '' ?></td><td></td><td></td><td></td><td class="n"><?= $num($r[$BASIS]) ?></td><td colspan="5"></td></tr><?php endforeach; ?>
      <?php endforeach; ?>
    </tbody></table><?php else: ?><div class="note">No saved matches in this range.</div><?php endif; ?>
  <?php endif; ?>
    <div class="note">A bank credit is matched when its description has "<?= $h($S['prefix']) ?>" and the MID of the U Shop settlement, its date is on the transaction date or up to <?= $DAYS ?> day(s) after it,
      and its amount equals the <?= $BASIS === 'net' ? 'net (amount − commission)' : 'gross amount' ?> of the settlement rows of that MID and day — or of several days together — within Rs <?= $h($TOL) ?>.
      U Shop data source: <?= $h($srcHow) ?>.</div>
  </div>
</div>

<!-- manual reconcile -->
<div class="mdl" id="mM"><div class="mbox">
  <div class="tb"><h1 id="mMt">Reconcile bank credit</h1><button class="btn" onclick="usvClose()"><i class="fa-solid fa-xmark"></i></button></div>
  <div class="bar"><label>Show</label><select id="mMf" onchange="usvRows()"><option value="mid">same MID</option><option value="all">all MIDs</option></select>
    <label><input type="checkbox" id="mMd" checked onchange="usvRows()"> near the bank date only</label><span class="sp"></span><span class="tally" id="mMtally"></span></div>
  <div class="mbody"><table style="width:100%"><thead><tr><th></th><th>Transaction date</th><th>MID</th><th>Location</th><th>Card</th><th>Auth</th><th>Invoice</th><th><?= $h($BASIS) ?></th></tr></thead><tbody id="mMrows"></tbody></table></div>
  <div class="bar" style="border-top:1px solid #a7a9ad;border-bottom:0"><label>Remark</label><input id="mMr" style="flex:1" placeholder="optional (e.g. commission difference)"><button class="btn" onclick="usvClose()">Cancel</button><button class="btn pri" onclick="usvSaveManual()"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
</div></div>

<!-- settings -->
<div class="mdl" id="mS"><div class="mbox" style="width:min(760px,100%)">
  <div class="tb"><h1><i class="fa-solid fa-gear"></i> Settings</h1><button class="btn" onclick="document.getElementById('mS').classList.remove('on')"><i class="fa-solid fa-xmark"></i></button></div>
  <form method="post" action="<?= $h($qs([])) ?>"><input type="hidden" name="action" value="settings">
    <div class="mf">
      <label>Bank description text <input name="prefix" value="<?= $h($S['prefix']) ?>"></label>
      <label>Days after the transaction date <input name="days" type="number" min="0" max="15" value="<?= $DAYS ?>"></label>
      <label>Amount tolerance (Rs) <input name="tol" type="number" min="0" step="0.01" value="<?= $h($TOL) ?>"></label>
      <label>Compare with <select name="basis"><option value="net"<?= $BASIS === 'net' ? ' selected' : '' ?>>Net (amount − commission)</option><option value="amount"<?= $BASIS === 'amount' ? ' selected' : '' ?>>Gross amount</option></select></label>
      <label>Bank account <select name="account_id"><option value="0">All accounts</option><?php foreach ($ACCS as $a): ?><option value="<?= (int)$a['account_id'] ?>"<?= (int)$S['account_id'] === (int)$a['account_id'] ? ' selected' : '' ?>><?= $h(trim($a['bank_type'] . ' ' . $a['account_number'])) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="mf" style="border-top:1px solid #c9c9c4">
      <label>U Shop database name <input name="ushop_db" value="<?= $h($S['ushop_db']) ?>"></label>
      <label>U Shop DB host <input name="db_host" value="<?= $h($S['db_host']) ?>" placeholder="localhost"></label>
      <label>U Shop DB user <input name="db_user" value="<?= $h($S['db_user']) ?>" placeholder="empty = this connection" autocomplete="off"></label>
      <label>U Shop DB password <input name="db_pass" type="password" value="" placeholder="<?= $S['db_pass'] !== '' ? 'saved — empty keeps it' : '' ?>" autocomplete="new-password"></label>
    </div>
    <div class="note" style="padding:0 8px">Leave the user empty when this login can read the U Shop database (same server). Or set USHOP_DB_HOST / USHOP_DB_USER / USHOP_DB_PASS / USHOP_DB_NAME in config.php (used first).</div>
    <div class="bar" style="border-top:1px solid #a7a9ad;border-bottom:0"><span class="sp"></span><button type="button" class="btn" onclick="document.getElementById('mS').classList.remove('on')">Cancel</button><?php if ($CAN_EDIT): ?><button class="btn pri"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button><?php endif; ?></div>
  </form>
</div></div>

<script>
var USV_CRED = <?= json_encode(array_map(function ($c) { return ['d' => $c['transaction_date'], 'desc' => $c['description'], 'a' => (float)$c['credit'], 'mid' => $c['mid']]; }, $CRED), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
var USV_ROWS = <?= json_encode(array_values(array_map(function ($r) use ($BASIS) { return ['id' => (int)$r['id'], 'd' => $r['trx_date'], 'mid' => (string)$r['mid'], 'loc' => (string)$r['location'], 'card' => (string)$r['card_number'], 'auth' => (string)$r['auth_code'], 'inv' => (string)$r['invoice_no'], 'v' => (float)$r[$BASIS]]; }, $ROWS)), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
var USV_DAYS = <?= $DAYS ?>, USV_TOL = <?= json_encode($TOL) ?>, USV_CID = 0;
function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function fmt(v){ return (+v).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
function dig(s){ return String(s || '').replace(/\D+/g, ''); }
function midEq(a, b){ a = dig(a); b = dig(b); if (!a || !b) return false; return a === b || a.slice(-b.length) === b || b.slice(-a.length) === a; }
function post(data){ var fd = new FormData(); Object.keys(data).forEach(function(k){ fd.append(k, data[k]); }); return fetch(location.href, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); }); }
function done(j){ alert(j.msg || (j.ok ? 'Saved.' : 'Could not save.')); if (j.ok) location.reload(); }
function usvSaveAuto(){
  var items = [].filter.call(document.querySelectorAll('.pk'), function(c){ return c.checked; }).map(function(c){ return {cid: +c.dataset.cid, rows: c.dataset.rows.split(',').map(Number), m: 'auto'}; });
  if (!items.length) { alert('Tick the matches to save.'); return; }
  post({action: 'save', items: JSON.stringify(items)}).then(done).catch(function(){ alert('Could not save (network / session).'); });
}
function usvManual(cid){
  USV_CID = cid; var c = USV_CRED[cid];
  document.getElementById('mMt').textContent = 'Reconcile ' + c.d + ' · Rs ' + fmt(c.a) + ' · ' + c.desc;
  document.getElementById('mMf').value = c.mid ? 'mid' : 'all'; document.getElementById('mMr').value = '';
  usvRows(); document.getElementById('mM').classList.add('on');
}
function usvRows(){
  var c = USV_CRED[USV_CID], f = document.getElementById('mMf').value, near = document.getElementById('mMd').checked, cd = new Date(c.d + 'T00:00:00');
  var list = USV_ROWS.filter(function(r){
    if (f === 'mid' && !midEq(r.mid, c.mid)) return false;
    if (near) { var d = (cd - new Date(r.d + 'T00:00:00')) / 86400000; if (d < 0 || d > USV_DAYS + 7) return false; }
    return true;
  });
  document.getElementById('mMrows').innerHTML = list.length ? list.map(function(r){
    return '<tr><td class="c"><input type="checkbox" class="mk" value="' + r.id + '" data-v="' + r.v + '" onchange="usvTally()"></td><td>' + esc(r.d) + '</td><td>' + esc(r.mid) + '</td><td>' + esc(r.loc) + '</td><td>' + esc(r.card) + '</td><td>' + esc(r.auth) + '</td><td>' + esc(r.inv) + '</td><td class="n">' + fmt(r.v) + '</td></tr>';
  }).join('') : '<tr><td colspan="8" class="i" style="text-align:center;padding:10px">No open settlement rows — change the filter.</td></tr>';
  usvTally();
}
function usvTally(){
  var c = USV_CRED[USV_CID], s = 0, n = 0; document.querySelectorAll('.mk:checked').forEach(function(k){ s += +k.dataset.v; n++; });
  var d = Math.round((c.a - s) * 100) / 100, t = document.getElementById('mMtally');
  t.className = 'tally ' + (n && Math.abs(d) <= USV_TOL + 0.0001 ? 'ok' : 'bad');
  t.textContent = n + ' row(s) Rs ' + fmt(s) + ' · bank Rs ' + fmt(c.a) + ' · difference Rs ' + fmt(d);
}
function usvSaveManual(){
  var rows = [].map.call(document.querySelectorAll('.mk:checked'), function(k){ return +k.value; });
  if (!rows.length) { alert('Tick the settlement rows.'); return; }
  var c = USV_CRED[USV_CID], s = 0; document.querySelectorAll('.mk:checked').forEach(function(k){ s += +k.dataset.v; });
  var d = Math.round((c.a - s) * 100) / 100, rm = document.getElementById('mMr').value.trim();
  if (Math.abs(d) > USV_TOL + 0.0001 && !confirm('The amounts differ by Rs ' + fmt(d) + '. Save anyway?')) return;
  post({action: 'save', items: JSON.stringify([{cid: USV_CID, rows: rows, m: 'manual', remark: rm}])}).then(done).catch(function(){ alert('Could not save (network / session).'); });
}
function usvClose(){ document.getElementById('mM').classList.remove('on'); }
function usvDel(id){ if (!confirm('Delete this match? The settlement rows and the bank line become open again.')) return; post({action: 'delete', id: id}).then(done).catch(function(){ alert('Could not delete (network / session).'); }); }
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') { usvClose(); document.getElementById('mS').classList.remove('on'); } });
</script>
</body></html>
