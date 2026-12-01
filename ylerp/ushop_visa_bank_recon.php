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
        header('Location: ?' . http_build_query(['tab' => 'settings', 'msg' => 'Settings saved.'])); exit;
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
$tab = in_array($_GET['tab'] ?? '', ['run', 'open', 'saved', 'settings'], true) ? $_GET['tab'] : 'run';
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
include 'header.php';
?>
<style>
.dbr { font-family: 'Inter', system-ui, sans-serif; font-size: 13px; color: #111; padding: 22px 26px 70px; }
.dbr *, .dbr *::before, .dbr *::after { box-sizing: border-box; }
.dbr [hidden] { display: none !important; }
.dbr h1 { margin: 0; font-size: 21px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
.dbr h1 i { color: #0f766e; }
.dbr .sub { margin: 4px 0 16px; color: #666; }
.dbr h2 { font-size: 15px; margin: 26px 0 10px; display: flex; align-items: center; gap: 8px; }
.dbr h2 .count { background: #f3f4f6; color: #444; border-radius: 999px; padding: 2px 9px; font-size: 12px; }
.dbr .btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 16px; border: 1px solid transparent; border-radius: 8px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
.dbr .btn-dark { background: #0f766e; color: #fff; } .dbr .btn-dark:hover { background: #115e59; }
.dbr .btn-light { background: #fff; color: #333; border-color: #e5e5e5; } .dbr .btn-light:hover { background: #f5f5f5; }
.dbr .btn-danger { background: #fff; color: #b91c1c; border-color: #fecaca; } .dbr .btn-danger:hover { background: #fef2f2; }
.dbr .btn-sm { height: 30px; padding: 0 11px; font-size: 12.5px; }
.dbr .btn:disabled { opacity: .4; cursor: not-allowed; }
.dbr .tabs { display: flex; gap: 4px; border-bottom: 1px solid #e5e5e5; margin-bottom: 16px; flex-wrap: wrap; }
.dbr .tabs a { padding: 10px 14px; color: #555; text-decoration: none; font-weight: 600; border-bottom: 2px solid transparent; margin-bottom: -1px; display: inline-flex; gap: 7px; align-items: center; }
.dbr .tabs a.on { color: #111; border-bottom-color: #0f766e; }
.dbr .filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; align-items: end; background: #fff; border: 1px solid #e5e5e5; border-radius: 12px; padding: 16px; }
.dbr label.f { display: block; font-size: 12px; font-weight: 600; color: #444; margin-bottom: 5px; }
.dbr input[type=date], .dbr input[type=text], .dbr input[type=number], .dbr input[type=password], .dbr input[type=search], .dbr select { width: 100%; height: 36px; padding: 0 10px; border: 1px solid #ddd; border-radius: 8px; font: inherit; background: #fff; }
.dbr .alert { padding: 11px 14px; border-radius: 10px; margin: 14px 0; }
.dbr .alert.err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.dbr .alert.info { background: #f0fdfa; color: #134e4a; border: 1px solid #99f6e4; }
.dbr .alert.ok { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.dbr .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin: 18px 0 6px; }
.dbr .stat { background: #fff; border: 1px solid #e5e5e5; border-radius: 12px; padding: 13px 15px; }
.dbr .stat .lbl { color: #666; font-size: 12px; }
.dbr .stat .val { font-size: 19px; font-weight: 700; margin-top: 3px; font-variant-numeric: tabular-nums; }
.dbr .stat .cnt { color: #777; font-size: 12px; margin-top: 2px; }
.dbr .stat.g .val { color: #15803d; } .dbr .stat.r .val { color: #b91c1c; }
.dbr .card { background: #fff; border: 1px solid #e5e5e5; border-radius: 12px; overflow-x: auto; }
.dbr table { width: 100%; border-collapse: collapse; }
.dbr th { white-space: nowrap; padding: 10px 12px; text-align: left; font-size: 12px; font-weight: 600; color: #555; background: #fafafa; border-bottom: 1px solid #e5e5e5; }
.dbr td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
.dbr tbody tr:last-child td { border-bottom: 0; }
.dbr tr.sub td { background: #fafafa; padding-top: 5px; padding-bottom: 5px; font-size: 12px; color: #555; }
.dbr .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.dbr .muted { color: #777; font-size: 12px; }
.dbr .desc { color: #444; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 11.5px; display: block; }
.dbr .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
.dbr .b-ok { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.dbr .b-man { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
.dbr .b-auto { background: #f5f5f5; color: #555; border: 1px solid #e5e5e5; }
.dbr .diff-pos { color: #15803d; font-weight: 700; } .dbr .diff-neg { color: #b91c1c; font-weight: 700; }
.dbr .savebar { position: sticky; bottom: 0; z-index: 5; margin-top: 18px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; background: #fff; border: 1px solid #e5e5e5; border-radius: 12px; padding: 12px 14px; box-shadow: 0 -6px 20px rgba(0,0,0,.06); }
.dbr .savebar .grow { flex: 1 1 240px; }
.dbr .empty { padding: 26px 16px; text-align: center; color: #666; }
.dbr .setbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; background: #f0fdfa; border: 1px solid #99f6e4; color: #134e4a; border-radius: 12px; padding: 10px 14px; margin-bottom: 12px; }
.dbr .setbar .pill { background: #fff; border: 1px solid #99f6e4; border-radius: 999px; padding: 2px 10px; font-size: 12px; font-weight: 600; }
.dbr .setbar .setlink { margin-left: auto; color: #0f766e; font-weight: 600; text-decoration: none; }
.dbr .setcard { background: #fff; border: 1px solid #e5e5e5; border-radius: 12px; padding: 18px; max-width: 860px; margin-bottom: 14px; }
.dbr .setcard h3 { margin: 0 0 4px; font-size: 16px; }
.dbr .setgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 12px; }
.dbr .setgrid .wide { grid-column: 1 / -1; }
.dbr .modal { position: fixed; inset: 0; z-index: 2000; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(0,0,0,.5); }
.dbr .modal[hidden] { display: none; }
.dbr .dialog { width: 100%; max-width: 1040px; max-height: 92vh; display: flex; flex-direction: column; background: #fff; border-radius: 14px; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
.dbr .dhead { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid #e5e5e5; }
.dbr .dhead h3 { margin: 0; font-size: 16px; }
.dbr .xbtn { border: 0; background: none; font-size: 18px; cursor: pointer; color: #555; width: 34px; height: 34px; border-radius: 8px; }
.dbr .xbtn:hover { background: #f3f4f6; }
.dbr .dbody { padding: 14px 18px; overflow: auto; flex: 1; }
.dbr .mr-dep { display: flex; flex-wrap: wrap; gap: 8px 22px; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px; padding: 10px 14px; margin-bottom: 12px; }
.dbr .mr-dep div { display: flex; flex-direction: column; }
.dbr .mr-dep b { font-size: 14px; }
.dbr .mr-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 10px; }
.dbr .mr-filter .grow { flex: 1 1 200px; }
.dbr .chk { display: flex; gap: 7px; align-items: center; font-weight: 500; cursor: pointer; height: 36px; }
.dbr .chk input { width: 16px; height: 16px; accent-color: #0f766e; }
.dbr .mr-list { max-height: 46vh; overflow: auto; }
.dbr .mr-list th { position: sticky; top: 0; z-index: 1; }
.dbr .mr-list tr { cursor: pointer; }
.dbr .mr-list tr.pick td { background: #f0fdfa; }
.dbr .dfoot { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 18px; border-top: 1px solid #e5e5e5; background: #fafafa; border-radius: 0 0 14px 14px; }
.dbr .tally { display: flex; gap: 18px; margin-right: auto; }
.dbr .tally div { display: flex; flex-direction: column; }
.dbr .tally b { font-size: 15px; font-variant-numeric: tabular-nums; }
.dbr .tally .ok { color: #15803d; } .dbr .tally .bad { color: #b91c1c; }
@media (max-width: 760px) { .dbr .setgrid { grid-template-columns: 1fr; } }
</style>

<div class="dbr">
    <h1><i class="fa-brands fa-cc-visa"></i> U Shop VISA ↔ Bank Reconciliation</h1>
    <p class="sub">Match the U Shop BOC EDC card settlements to the bank statement credits (<code><?= $h($S['prefix']) ?>…</code>) by MID, date and amount.</p>

    <div class="tabs">
        <?php foreach (['run' => ['fa-wand-magic-sparkles', 'Reconcile'], 'open' => ['fa-hourglass-half', 'Not reconciled'], 'saved' => ['fa-layer-group', 'Saved'], 'settings' => ['fa-gear', 'Settings']] as $k => $t): ?>
        <a href="?<?= $h(http_build_query(['tab' => $k, 'from' => $from, 'to' => $to])) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><i class="fa-solid <?= $t[0] ?>"></i> <?= $t[1] ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($msg !== ''): ?><div class="alert ok"><?= $h($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert err"><?= $h($err) ?>
        <?php if (stripos($err, 'denied') !== false || stripos($err, 'could not reach') !== false): ?><br>This login cannot read the U Shop database. Add the U Shop database login to <code>config.php</code>
        (<code>USHOP_DB_HOST</code>, <code>USHOP_DB_USER</code>, <code>USHOP_DB_PASS</code>, <code>USHOP_DB_NAME</code>) or enter it in <a href="?tab=settings"><b>Settings</b></a>.<?php endif; ?></div><?php endif; ?>

<?php if ($tab === 'settings'): /* ═══════════ SETTINGS ═══════════ */ ?>
    <form method="post" action="?tab=settings">
        <input type="hidden" name="action" value="settings">
        <div class="setcard">
            <h3>Matching</h3>
            <div class="muted">How a bank credit is matched with the U Shop settlements.</div>
            <div class="setgrid">
                <div><label class="f">Bank description text</label><input type="text" name="prefix" value="<?= $h($S['prefix']) ?>"></div>
                <div><label class="f">Bank account</label><select name="account_id"><option value="0">All accounts</option><?php foreach ($ACCS as $a): ?><option value="<?= (int)$a['account_id'] ?>"<?= (int)$S['account_id'] === (int)$a['account_id'] ? ' selected' : '' ?>><?= $h(trim($a['bank_type'] . ' ' . $a['account_number'])) ?></option><?php endforeach; ?></select></div>
                <div><label class="f">Days after the transaction date</label><input type="number" name="days" min="0" max="15" value="<?= $DAYS ?>"></div>
                <div><label class="f">Amount tolerance (Rs)</label><input type="number" name="tol" min="0" step="0.01" value="<?= $h($TOL) ?>"></div>
                <div class="wide"><label class="f">Compare the bank credit with</label><select name="basis"><option value="net"<?= $BASIS === 'net' ? ' selected' : '' ?>>Net of the settlement (amount − commission)</option><option value="amount"<?= $BASIS === 'amount' ? ' selected' : '' ?>>Gross amount of the settlement</option></select></div>
            </div>
        </div>
        <div class="setcard">
            <h3>U Shop database</h3>
            <div class="muted">Used by <b>Get U Shop data</b>. <?php if (defined('USHOP_DB_NAME') && defined('USHOP_DB_USER')): ?>The login in <code>config.php</code> (USHOP_DB_*) is used — the fields below are not needed.<?php else: ?>Leave the user empty only when this login can read the U Shop database. Better: put <code>USHOP_DB_HOST</code>, <code>USHOP_DB_USER</code>, <code>USHOP_DB_PASS</code>, <code>USHOP_DB_NAME</code> in <code>config.php</code>.<?php endif; ?></div>
            <div class="setgrid">
                <div><label class="f">Database name</label><input type="text" name="ushop_db" value="<?= $h($S['ushop_db']) ?>"></div>
                <div><label class="f">Host</label><input type="text" name="db_host" value="<?= $h($S['db_host']) ?>" placeholder="localhost"></div>
                <div><label class="f">User</label><input type="text" name="db_user" value="<?= $h($S['db_user']) ?>" autocomplete="off" placeholder="empty = this connection"></div>
                <div><label class="f">Password</label><input type="password" name="db_pass" value="" autocomplete="new-password" placeholder="<?= $S['db_pass'] !== '' ? 'saved — leave empty to keep it' : '' ?>"></div>
            </div>
        </div>
        <?php if ($CAN_EDIT): ?><button class="btn btn-dark"><i class="fa-solid fa-floppy-disk"></i> Save settings</button><?php endif; ?>
    </form>

<?php else: ?>
    <div class="setbar">
        <span class="pill">Bank text: <?= $h($S['prefix']) ?></span><span class="pill">± Rs <?= $h($TOL) ?></span><span class="pill"><?= $DAYS ?> day(s) after</span><span class="pill"><?= $BASIS === 'net' ? 'Net (after commission)' : 'Gross amount' ?></span>
        <span class="pill">U Shop rows: <?= (int)$last[1] ?> · <?= (int)$last[2] ?> open · received <?= $last[0] ? $h(date('d M Y H:i', strtotime($last[0]))) : 'never' ?></span>
        <a class="setlink" href="?tab=settings"><i class="fa-solid fa-gear"></i> Settings</a>
    </div>
    <form class="filters" method="get">
        <input type="hidden" name="tab" value="<?= $h($tab) ?>">
        <div><label class="f" for="from">Transaction date from</label><input type="date" id="from" name="from" value="<?= $h($from) ?>"></div>
        <div><label class="f" for="to">Transaction date to</label><input type="date" id="to" name="to" value="<?= $h($to) ?>"></div>
        <div><button class="btn btn-dark" type="submit" style="width:100%;justify-content:center;"><i class="fa-solid fa-magnifying-glass"></i> Show</button></div>
        <?php if ($CAN_EDIT): ?><div><button class="btn btn-light" type="submit" form="syncF" style="width:100%;justify-content:center;" title="Copy the U Shop VISA settlement rows into this database"><i class="fa-solid fa-cloud-arrow-down"></i> Get U Shop data</button></div><?php endif; ?>
    </form>
    <form id="syncF" method="post" action="<?= $h($qs([])) ?>"><input type="hidden" name="action" value="sync"></form>

    <div class="stats">
        <div class="stat r"><div class="lbl">Open settlement rows</div><div class="val"><?= count($ROWS) ?></div><div class="cnt"><?= count($UNITS) ?> MID-day(s)</div></div>
        <div class="stat r"><div class="lbl">Open rows total</div><div class="val"><?= $num(array_sum(array_map(function ($r) use ($BASIS) { return (float)$r[$BASIS]; }, $ROWS))) ?></div><div class="cnt"><?= $BASIS === 'net' ? 'net' : 'gross' ?> LKR</div></div>
        <div class="stat"><div class="lbl">Open EDC bank credits</div><div class="val"><?= count($CRED) ?></div><div class="cnt">up to <?= $h($dt($bankTo)) ?></div></div>
        <div class="stat"><div class="lbl">Open credits total</div><div class="val"><?= $num(array_sum(array_column($CRED, 'credit'))) ?></div><div class="cnt">LKR</div></div>
        <div class="stat g"><div class="lbl"><?= $tab === 'saved' ? 'Saved matches' : 'Tallied now' ?></div><div class="val"><?= $tab === 'saved' ? count($SAVED) : count($PAIRS) ?></div><div class="cnt"><?= $tab === 'saved' ? 'in this range' : 'ready to save' ?></div></div>
    </div>

  <?php if ($tab === 'run'): $leftC = array_diff_key($CRED, $pairedC); $leftU = array_diff_key($UNITS, $pairedU); ?>
    <h2><i class="fa-solid fa-link" style="color:#15803d"></i> Tallied <span class="count"><?= count($PAIRS) ?></span></h2>
    <?php if (!$PAIRS): ?><div class="card"><div class="empty">Nothing tallied automatically for this range<?= !$ROWS ? ' — no open U Shop settlement rows (click <b>Get U Shop data</b>)' : '' ?>.</div></div>
    <?php else: ?><div class="card"><table>
        <thead><tr><th><input type="checkbox" id="allP" checked onclick="document.querySelectorAll('.pk').forEach(function(c){ c.checked = this.checked; }.bind(this)); usvCount();"></th><th>Bank date</th><th>Bank description</th><th class="num">Credit</th><th>MID</th><th>Settlement day(s)</th><th class="num">Rows</th><th class="num">Settlement total</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($PAIRS as $p): $c = $CRED[$p['cid']]; $ids = []; $tot = 0; $n = 0; $days = [];
            foreach ($p['units'] as $k) { $ids = array_merge($ids, $UNITS[$k]['ids']); $tot += $UNITS[$k]['total']; $n += $UNITS[$k]['n']; $days[] = date('d M', strtotime($UNITS[$k]['date'])); } $df = round((float)$c['credit'] - $tot, 2); ?>
            <tr><td><input type="checkbox" class="pk" data-cid="<?= (int)$p['cid'] ?>" data-rows="<?= $h(implode(',', $ids)) ?>" checked onchange="usvCount()"<?= $CAN_EDIT ? '' : ' disabled' ?>></td>
                <td><?= $h($dt($c['transaction_date'])) ?></td><td><span class="desc"><?= $h($c['description']) ?></span></td><td class="num"><?= $num($c['credit']) ?></td><td><?= $h($UNITS[$p['units'][0]]['mid']) ?><div class="muted"><?= $h($UNITS[$p['units'][0]]['location']) ?></div></td>
                <td><?= $h(implode(', ', $days)) ?><div class="muted"><?= $h($p['how']) ?></div></td><td class="num"><?= $n ?></td><td class="num"><?= $num($tot) ?></td>
                <td><?= abs($df) < 0.005 ? '<span class="badge b-ok">Tallied</span>' : '<span class="' . ($df > 0 ? 'diff-pos' : 'diff-neg') . '">' . ($df > 0 ? '+' : '') . $num($df) . '</span>' ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>

    <h2><i class="fa-solid fa-building-columns" style="color:#b91c1c"></i> Bank EDC credits not tallied <span class="count"><?= count($leftC) ?></span></h2>
    <?php if (!$leftC): ?><div class="card"><div class="empty">None.</div></div>
    <?php else: ?><div class="card"><table>
        <thead><tr><th>Bank date</th><th>Description</th><th class="num">Credit</th><th>MID read</th><th>Account</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody><?php foreach ($leftC as $cid => $c): ?><tr><td><?= $h($dt($c['transaction_date'])) ?></td><td><span class="desc"><?= $h($c['description']) ?></span></td><td class="num"><?= $num($c['credit']) ?></td><td><?= $h($c['mid'] ?: '—') ?></td><td class="muted"><?= $h($c['account_number']) ?></td>
            <td style="text-align:right;"><?php if ($CAN_EDIT): ?><button type="button" class="btn btn-light btn-sm" onclick="usvManual(<?= (int)$cid ?>)"><i class="fa-solid fa-hand-pointer"></i> Reconcile</button><?php endif; ?></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>

    <h2><i class="fa-brands fa-cc-visa" style="color:#b91c1c"></i> U Shop settlements not tallied <span class="count"><?= count($leftU) ?></span></h2>
    <?php if (!$leftU): ?><div class="card"><div class="empty">None.</div></div>
    <?php else: ?><div class="card"><table>
        <thead><tr><th>MID</th><th>Location</th><th>Transaction date</th><th class="num">Rows</th><th class="num">Total (<?= $BASIS ?>)</th><th>Bank credit expected</th></tr></thead>
        <tbody><?php foreach ($leftU as $u): ?><tr><td><?= $h($u['mid']) ?></td><td><?= $h($u['location']) ?></td><td><?= $h($dt($u['date'])) ?></td><td class="num"><?= $u['n'] ?></td><td class="num"><?= $num($u['total']) ?></td>
            <td class="muted"><?= $h($dt($u['date'])) ?> – <?= $h($dt(date('Y-m-d', strtotime($u['date'] . " +$DAYS days")))) ?></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>

    <?php if ($PAIRS && $CAN_EDIT): ?><div class="savebar"><div class="grow"><b id="usvSel"><?= count($PAIRS) ?></b> tallied match(es) ticked</div><button type="button" class="btn btn-dark" onclick="usvSaveAuto()"><i class="fa-solid fa-floppy-disk"></i> Save ticked</button></div><?php endif; ?>

  <?php elseif ($tab === 'open'): ?>
    <h2><i class="fa-brands fa-cc-visa" style="color:#b91c1c"></i> U Shop settlement rows not reconciled <span class="count"><?= count($ROWS) ?></span></h2>
    <?php if (!$ROWS): ?><div class="card"><div class="empty">None in this range.</div></div>
    <?php else: ?><div class="card"><table>
        <thead><tr><th>Transaction date</th><th>MID</th><th>Location</th><th>Card</th><th>Terminal</th><th>Auth code</th><th>Invoice</th><th>Customer</th><th class="num">Amount</th><th class="num">Comm.</th><th class="num">Net</th></tr></thead>
        <tbody><?php foreach ($ROWS as $r): ?><tr><td><?= $h($dt($r['trx_date'])) ?></td><td><?= $h($r['mid']) ?></td><td><?= $h($r['location']) ?></td><td><?= $h($r['card_number']) ?></td><td><?= $h($r['terminal']) ?></td><td><?= $h($r['auth_code']) ?></td>
            <td><?= $h($r['invoice_no']) ?></td><td><?= $h($r['customer']) ?></td><td class="num"><?= $num($r['amount']) ?></td><td class="num"><?= $num($r['comm']) ?></td><td class="num"><?= $num($r['net']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
    <h2><i class="fa-solid fa-building-columns" style="color:#b91c1c"></i> EDC bank credits not reconciled <span class="count"><?= count($CRED) ?></span></h2>
    <?php if (!$CRED): ?><div class="card"><div class="empty">None in this range.</div></div>
    <?php else: ?><div class="card"><table>
        <thead><tr><th>Bank date</th><th>Description</th><th class="num">Credit</th><th>MID read</th><th>Account</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody><?php foreach ($CRED as $cid => $c): ?><tr><td><?= $h($dt($c['transaction_date'])) ?></td><td><span class="desc"><?= $h($c['description']) ?></span></td><td class="num"><?= $num($c['credit']) ?></td><td><?= $h($c['mid'] ?: '—') ?></td><td class="muted"><?= $h($c['account_number']) ?></td>
            <td style="text-align:right;"><?php if ($CAN_EDIT): ?><button type="button" class="btn btn-light btn-sm" onclick="usvManual(<?= (int)$cid ?>)"><i class="fa-solid fa-hand-pointer"></i> Reconcile</button><?php endif; ?></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>

  <?php else: ?>
    <h2><i class="fa-solid fa-layer-group" style="color:#0f766e"></i> Saved matches <span class="count"><?= count($SAVED) ?></span> <span class="muted">bank date <?= $h($dt($from)) ?> – <?= $h($dt($bankTo)) ?></span></h2>
    <?php if (!$SAVED): ?><div class="card"><div class="empty">No saved matches in this range.</div></div>
    <?php else: ?><div class="card"><table>
        <thead><tr><th>Bank date</th><th>Bank description</th><th class="num">Credit</th><th>MID</th><th class="num">Rows</th><th class="num">Settlement total</th><th>Status</th><th>Saved</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody><?php foreach ($SAVED as $id => $m): ?>
            <tr><td><?= $h($dt($m['bank_date'])) ?></td><td><span class="desc"><?= $h($m['description']) ?></span><?= $m['remark'] !== '' && $m['remark'] !== null ? '<div class="muted">' . $h($m['remark']) . '</div>' : '' ?></td><td class="num"><?= $num($m['bank_amount']) ?></td><td><?= $h($m['mid']) ?></td>
                <td class="num"><?= count($m['rows']) ?></td><td class="num"><?= $num($m['rows_total']) ?></td>
                <td><?= abs((float)$m['diff']) < 0.005 ? '<span class="badge b-ok">Tallied</span>' : '<span class="' . ((float)$m['diff'] > 0 ? 'diff-pos' : 'diff-neg') . '">' . ((float)$m['diff'] > 0 ? '+' : '') . $num($m['diff']) . '</span>' ?> <span class="badge <?= $m['method'] === 'manual' ? 'b-man' : 'b-auto' ?>"><?= $h($m['method']) ?></span></td>
                <td class="muted"><?= $h($m['created_by']) ?><br><?= $h(date('d M Y H:i', strtotime($m['created_at']))) ?></td>
                <td style="text-align:right;"><?php if ($CAN_DEL): ?><button type="button" class="btn btn-danger btn-sm" onclick="usvDel(<?= (int)$id ?>)"><i class="fa-solid fa-trash"></i> Delete</button><?php endif; ?></td></tr>
            <?php foreach ($m['rows'] as $r): ?><tr class="sub"><td></td><td colspan="4"><?= $h($dt($r['trx_date'])) ?> · card <?= $h($r['card_number']) ?> · auth <?= $h($r['auth_code']) ?><?= $r['invoice_no'] ? ' · ' . $h($r['invoice_no']) : '' ?><?= $r['customer'] ? ' · ' . $h($r['customer']) : '' ?></td><td class="num"><?= $num($r[$BASIS]) ?></td><td colspan="3"></td></tr><?php endforeach; ?>
        <?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

    <!-- manual reconcile -->
    <div class="modal" id="mM" hidden>
        <div class="dialog">
            <div class="dhead"><h3><i class="fa-solid fa-hand-pointer"></i> Reconcile bank credit</h3><button type="button" class="xbtn" onclick="usvClose()" aria-label="Close">×</button></div>
            <div class="dbody">
                <div class="mr-dep" id="mMinfo"></div>
                <div class="mr-filter">
                    <div><label class="f">Show</label><select id="mMf" onchange="usvRows()"><option value="mid">Same MID</option><option value="all">All MIDs</option></select></div>
                    <label class="chk"><input type="checkbox" id="mMd" checked onchange="usvRows()"> Near the bank date only</label>
                    <div class="grow"><label class="f">Remark</label><input type="text" id="mMr" placeholder="optional (e.g. commission / bank charge)"></div>
                </div>
                <div class="card mr-list"><table>
                    <thead><tr><th></th><th>Transaction date</th><th>MID</th><th>Location</th><th>Card</th><th>Auth</th><th>Invoice</th><th class="num"><?= $BASIS === 'net' ? 'Net' : 'Amount' ?></th></tr></thead>
                    <tbody id="mMrows"></tbody>
                </table></div>
            </div>
            <div class="dfoot">
                <div class="tally"><div><span class="muted">Bank credit</span><b id="tB">0.00</b></div><div><span class="muted">Ticked rows</span><b id="tR">0.00</b></div><div><span class="muted">Difference</span><b id="tD">0.00</b></div></div>
                <button type="button" class="btn btn-light" onclick="usvClose()">Cancel</button>
                <button type="button" class="btn btn-dark" onclick="usvSaveManual()"><i class="fa-solid fa-floppy-disk"></i> Save</button>
            </div>
        </div>
    </div>
</div>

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
function usvCount(){ var e = document.getElementById('usvSel'); if (e) e.textContent = document.querySelectorAll('.pk:checked').length; }
function usvSaveAuto(){
  var items = [].filter.call(document.querySelectorAll('.pk'), function(c){ return c.checked; }).map(function(c){ return {cid: +c.dataset.cid, rows: c.dataset.rows.split(',').map(Number), m: 'auto'}; });
  if (!items.length) { alert('Tick the matches to save.'); return; }
  post({action: 'save', items: JSON.stringify(items)}).then(done).catch(function(){ alert('Could not save (network / session).'); });
}
function usvManual(cid){
  USV_CID = cid; var c = USV_CRED[cid];
  document.getElementById('mMinfo').innerHTML = '<div><span class="muted">Bank date</span><b>' + esc(c.d) + '</b></div><div><span class="muted">Credit</span><b>' + fmt(c.a) + '</b></div><div><span class="muted">MID read</span><b>' + esc(c.mid || '—') + '</b></div><div><span class="muted">Description</span><b style="font-size:12px">' + esc(c.desc) + '</b></div>';
  document.getElementById('mMf').value = c.mid ? 'mid' : 'all'; document.getElementById('mMr').value = '';
  usvRows(); document.getElementById('mM').hidden = false;
}
function usvRows(){
  var c = USV_CRED[USV_CID], f = document.getElementById('mMf').value, near = document.getElementById('mMd').checked, cd = new Date(c.d + 'T00:00:00');
  var list = USV_ROWS.filter(function(r){
    if (f === 'mid' && !midEq(r.mid, c.mid)) return false;
    if (near) { var d = (cd - new Date(r.d + 'T00:00:00')) / 86400000; if (d < 0 || d > USV_DAYS + 7) return false; }
    return true;
  });
  document.getElementById('mMrows').innerHTML = list.length ? list.map(function(r){
    return '<tr onclick="if(event.target.tagName!==\'INPUT\'){var k=this.querySelector(\'.mk\');k.checked=!k.checked;usvTally();}"><td><input type="checkbox" class="mk" value="' + r.id + '" data-v="' + r.v + '" onchange="usvTally()"></td><td>' + esc(r.d) + '</td><td>' + esc(r.mid) + '</td><td>' + esc(r.loc) + '</td><td>' + esc(r.card) + '</td><td>' + esc(r.auth) + '</td><td>' + esc(r.inv) + '</td><td class="num">' + fmt(r.v) + '</td></tr>';
  }).join('') : '<tr><td colspan="8"><div class="empty">No open settlement rows — change the filter.</div></td></tr>';
  usvTally();
}
function usvTally(){
  var c = USV_CRED[USV_CID], s = 0, n = 0;
  document.querySelectorAll('.mk').forEach(function(k){ k.closest('tr').classList.toggle('pick', k.checked); if (k.checked) { s += +k.dataset.v; n++; } });
  var d = Math.round((c.a - s) * 100) / 100;
  document.getElementById('tB').textContent = fmt(c.a); document.getElementById('tR').textContent = fmt(s) + ' (' + n + ')';
  var td = document.getElementById('tD'); td.textContent = fmt(d); td.className = n && Math.abs(d) <= USV_TOL + 0.0001 ? 'ok' : 'bad';
}
function usvSaveManual(){
  var rows = [].map.call(document.querySelectorAll('.mk:checked'), function(k){ return +k.value; });
  if (!rows.length) { alert('Tick the settlement rows.'); return; }
  var c = USV_CRED[USV_CID], s = 0; document.querySelectorAll('.mk:checked').forEach(function(k){ s += +k.dataset.v; });
  var d = Math.round((c.a - s) * 100) / 100, rm = document.getElementById('mMr').value.trim();
  if (Math.abs(d) > USV_TOL + 0.0001 && !confirm('The amounts differ by Rs ' + fmt(d) + '. Save anyway?')) return;
  post({action: 'save', items: JSON.stringify([{cid: USV_CID, rows: rows, m: 'manual', remark: rm}])}).then(done).catch(function(){ alert('Could not save (network / session).'); });
}
function usvClose(){ document.getElementById('mM').hidden = true; }
function usvDel(id){ if (!confirm('Delete this match? The settlement rows and the bank line become open again.')) return; post({action: 'delete', id: id}).then(done).catch(function(){ alert('Could not delete (network / session).'); }); }
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') usvClose(); });
</script>
<?php include 'footer.php'; ?>
