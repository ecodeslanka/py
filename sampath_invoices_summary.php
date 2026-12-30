<?php
// ============================================================
//  sampath_invoices_summary.php  –  SAMPATH INVOICES SUMMARY
//
//  Read-only report. Every secondary invoice with its value, GRN value and "Send to Payments" status,
//  a summary (how many invoices / GRNs / submitted / paid), a month-wise table, Excel + print, and a
//  detailed report for each invoice (click View).
//
//  Data rules are the same as sampath_payment_request.php / sampath_age_analysis_report.php:
//    Secondary value  = secondary_invoice_import_details.final_bill_amount (empty / zero bills left out)
//    GRN value        = sampath_grn_summary by Ref No, manual links / excludes applied (sampath_grn_invoice_links)
//    Submitted        = invoice is in a payment request (sampath_pay_request_items + sampath_pay_requests)
//    Submitted value  = GRN value at send time, or the secondary value when there was no GRN at send time
//    No GRN           = every invoice without a GRN, also when already submitted / paid
//    Paid             = a super payment with a cheque date exists for the invoice
//    Difference       = Secondary value − GRN value − manual adjustments (only when a GRN exists)
//
//  Each invoice is in exactly one stage:
//    nogrn → No GRN yet | ready → GRN received, not submitted | submitted → waiting for payment | paid
//
//  This page never writes to the database.
// ============================================================
ob_start();
include 'config.php';
include_once 'auth.php';
date_default_timezone_set('Asia/Colombo');
mysqli_report(MYSQLI_REPORT_OFF);
if (isset($_GET['ajax']) && !isLoggedIn() && !autoLoginFromCookie()) {
    while (ob_get_level()) ob_end_clean();
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Your session has expired. Please log in again.']); exit;
}
requireLogin();

function sis_rows($conn, $sql, &$err) {
    $out = []; $res = mysqli_query($conn, $sql);
    if (!$res) { $err[] = mysqli_error($conn); return $out; }
    while ($r = mysqli_fetch_assoc($res)) $out[] = $r;
    return $out;
}
function sis_table($conn, $t) {
    $r = mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $t) . "'");
    return $r && mysqli_num_rows($r) > 0;
}
/** Bill numbers are matched like MySQL general_ci does: ignore case and trailing spaces. */
function sis_key($v) { return strtoupper(rtrim((string)$v)); }
function sis_date($v) { return (!$v || strpos($v, '0000') === 0) ? null : substr($v, 0, 10); }
function sis_valid_date($v) { return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }
/** Submitted value = GRN value at send time; if there was no GRN then, the secondary invoice value. */
function sis_sub_val($s, $sec) {
    if (abs((float)$s['grn_value']) >= 0.005) return (float)$s['grn_value'];
    return (float)$s['secondary_value'] ?: (float)$sec;
}
function sis_json($d) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
/** Every GRN with the invoice it really belongs to (Ref No, overridden by manual link / exclude). */
function sis_grn_sql($conn) {
    $eff = "s.ref_no"; $join = ''; $lt = "NULL";
    if (sis_table($conn, 'sampath_grn_invoice_links')) {
        $eff  = "CASE WHEN l.link_type='link' THEN l.bill_no COLLATE utf8mb4_general_ci
                      WHEN l.link_type='exclude' THEN NULL
                      ELSE s.ref_no COLLATE utf8mb4_general_ci END";
        $join = "LEFT JOIN sampath_grn_invoice_links l ON l.grn_summary_id = s.id";
        $lt   = "l.link_type";
    }
    return "SELECT s.id, s.grn_no, s.grn_date, s.supplier, s.ref_no, s.grn_value, $lt AS link_type, $eff AS eff_bill
            FROM sampath_grn_summary s $join";
}

/* ── LIST ── */
if (($_GET['ajax'] ?? '') === 'list') {
    $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? '';
    if (($from !== '' && !sis_valid_date($from)) || ($to !== '' && !sis_valid_date($to))) sis_json(['ok' => false, 'error' => 'Invalid date.']);
    foreach (['secondary_invoice_import_details', 'sampath_grn_summary'] as $t)
        if (!sis_table($conn, $t)) sis_json(['ok' => false, 'error' => "Missing table: $t"]);
    $err = [];
    $w = "d.bill_no IS NOT NULL AND d.bill_no <> '' AND d.final_bill_amount IS NOT NULL AND d.final_bill_amount <> 0";
    if ($from !== '') $w .= " AND d.bill_date >= '$from'";
    if ($to !== '')   $w .= " AND d.bill_date <= '$to'";
    $inv = sis_rows($conn, "SELECT d.bill_no, MAX(d.bill_date) AS bill_date, MAX(d.t_code) AS t_code,
            MAX(COALESCE(NULLIF(d.party_name,''), d.customer_name)) AS party_name, MAX(d.final_bill_amount) AS sec
        FROM secondary_invoice_import_details d JOIN secondary_invoice_imports i ON i.id = d.import_id
        WHERE $w GROUP BY d.bill_no ORDER BY bill_date DESC, d.bill_no DESC", $err);

    $grn = [];
    foreach (sis_rows($conn, sis_grn_sql($conn), $err) as $g) {
        if ($g['eff_bill'] === null) continue;
        $k = sis_key($g['eff_bill']); $gd = sis_date($g['grn_date']);
        if (!isset($grn[$k])) $grn[$k] = ['v' => 0.0, 'n' => 0, 'd' => null, 'no' => []];
        $grn[$k]['v'] += (float)$g['grn_value']; $grn[$k]['n']++; $grn[$k]['no'][] = $g['grn_no'];
        if ($gd && (!$grn[$k]['d'] || $gd < $grn[$k]['d'])) $grn[$k]['d'] = $gd;
    }
    $adj = [];
    if (sis_table($conn, 'sampath_invoice_manual_adjustments'))
        foreach (sis_rows($conn, "SELECT bill_no, SUM(amount) AS a FROM sampath_invoice_manual_adjustments GROUP BY bill_no", $err) as $r) $adj[sis_key($r['bill_no'])] = (float)$r['a'];
    $sub = [];
    if (sis_table($conn, 'sampath_pay_request_items') && sis_table($conn, 'sampath_pay_requests'))
        foreach (sis_rows($conn, "SELECT i.bill_no, i.grn_value, i.secondary_value, i.request_id, r.send_date FROM sampath_pay_request_items i JOIN sampath_pay_requests r ON r.id = i.request_id", $err) as $r) $sub[sis_key($r['bill_no'])] = $r;
    $pay = [];
    if (sis_table($conn, 'sampath_super_payment_invoices') && sis_table($conn, 'sampath_super_payments'))
        foreach (sis_rows($conn, "SELECT spi.bill_no, SUM(spi.amount) AS a, MAX(sp.cheque_date) AS cd, GROUP_CONCAT(DISTINCT sp.cheque_no SEPARATOR ', ') AS cn
            FROM sampath_super_payment_invoices spi JOIN sampath_super_payments sp ON sp.id = spi.payment_id GROUP BY spi.bill_no", $err) as $r) $pay[sis_key($r['bill_no'])] = $r;
    if ($err) sis_json(['ok' => false, 'error' => 'Query error: ' . implode(' | ', array_unique($err))]);

    $rows = [];
    foreach ($inv as $r) {
        $k = sis_key($r['bill_no']); $g = $grn[$k] ?? null; $s = $sub[$k] ?? null; $p = $pay[$k] ?? null;
        $cd = $p ? sis_date($p['cd']) : null;
        $rows[] = [
            'bill' => $r['bill_no'], 'date' => sis_date($r['bill_date']), 'tcode' => $r['t_code'], 'party' => $r['party_name'],
            'sec' => (float)$r['sec'],
            'grn_n' => $g ? $g['n'] : 0, 'grn' => $g ? round($g['v'], 2) : 0, 'grn_date' => $g ? $g['d'] : null, 'grn_no' => $g ? implode(', ', $g['no']) : '',
            'diff' => $g ? round((float)$r['sec'] - $g['v'] - ($adj[$k] ?? 0), 2) : null,
            'req' => $s ? (int)$s['request_id'] : null, 'req_date' => $s ? sis_date($s['send_date']) : null, 'req_val' => $s ? round(sis_sub_val($s, $r['sec']), 2) : 0,
            'chq_date' => $cd, 'chq_no' => $p ? $p['cn'] : null, 'paid' => $cd ? (float)$p['a'] : 0,
            'stage' => $cd ? 'paid' : ($s ? 'submitted' : ($g ? 'ready' : 'nogrn')),
        ];
    }
    sis_json(['ok' => true, 'rows' => $rows]);
}

/* ── DETAILED REPORT FOR ONE INVOICE ── */
if (($_GET['ajax'] ?? '') === 'detail') {
    $bill = trim($_GET['bill'] ?? '');
    if ($bill === '') sis_json(['ok' => false, 'error' => 'Missing bill number.']);
    $b = mysqli_real_escape_string($conn, $bill); $err = [];
    $d = ['ok' => true];
    $d['invoice'] = sis_rows($conn, "SELECT d.*, i.filename AS import_file, i.delivery_date AS import_delivery_date
        FROM secondary_invoice_import_details d JOIN secondary_invoice_imports i ON i.id = d.import_id
        WHERE d.bill_no = '$b' AND d.final_bill_amount <> 0 ORDER BY d.id DESC LIMIT 1", $err)[0] ?? null;
    if (!$d['invoice']) sis_json(['ok' => false, 'error' => $err ? implode(' | ', $err) : 'Invoice not found.']);

    $opt = function ($tables, $sql) use ($conn, &$err) {
        foreach ($tables as $t) if (!sis_table($conn, $t)) return [];
        return sis_rows($conn, $sql, $err);
    };
    $d['grns'] = $opt(['sampath_grn_summary'], "SELECT * FROM (" . sis_grn_sql($conn) . ") e WHERE e.eff_bill = '$b' ORDER BY e.grn_date, e.id");
    $d['request'] = $opt(['sampath_pay_request_items', 'sampath_pay_requests'], "SELECT r.id, r.send_date, r.remark, r.created_by, r.created_at, i.grn_value, i.secondary_value
        FROM sampath_pay_request_items i JOIN sampath_pay_requests r ON r.id = i.request_id WHERE i.bill_no = '$b'")[0] ?? null;
    $d['payments'] = $opt(['sampath_super_payment_invoices', 'sampath_super_payments'], "SELECT p.id, p.payment_date, p.reference, p.cheque_no, p.cheque_date, p.bank_name, i.amount
        FROM sampath_super_payment_invoices i JOIN sampath_super_payments p ON p.id = i.payment_id WHERE i.bill_no = '$b' ORDER BY p.payment_date, p.id");
    $d['credit_notes'] = $opt(['sampath_invoice_credit_notes'], "SELECT grn_no, branch_name, amount, applied_by, applied_at FROM sampath_invoice_credit_notes WHERE bill_no = '$b' ORDER BY id");
    $d['adjustments'] = $opt(['sampath_invoice_manual_adjustments'], "SELECT adjustment_date, amount, note, created_by FROM sampath_invoice_manual_adjustments WHERE bill_no = '$b' ORDER BY id");
    $d['rejected'] = $opt(['grn_headers'], "SELECT grn_ref, delivery_date, total_amount, status FROM grn_headers WHERE TRIM(invoice_no) = '$b' AND status NOT IN ('draft','cancelled') ORDER BY id");
    $d['delivery'] = $opt(['sampath_age_manual_entries'], "SELECT act_delivery_date, doc_submit_date FROM sampath_age_manual_entries WHERE bill_no = '$b'")[0] ?? null;
    // item lines: only the latest upload holding this bill, so a re-uploaded sheet is not counted twice
    $d['items'] = $opt(['invoice_wise_sales_data'], "SELECT product_code, product_description, tur, units, free_qty, gross_sales, total_discount, final_bill_amount
        FROM invoice_wise_sales_data WHERE bill_number = '$b'
          AND upload_id = (SELECT MAX(upload_id) FROM invoice_wise_sales_data WHERE bill_number = '$b') ORDER BY id");
    $d['warnings'] = array_values(array_unique($err));
    sis_json($d);
}

$from = isset($_GET['from']) && ($_GET['from'] === '' || sis_valid_date($_GET['from'])) ? $_GET['from'] : date('Y-m-01', strtotime(date('Y-m-01') . ' -3 months'));
$to   = isset($_GET['to'])   && ($_GET['to'] === ''   || sis_valid_date($_GET['to']))   ? $_GET['to']   : date('Y-m-d');
include 'header.php';
?>
<style>
.sis{padding:0 4px;color:#1f2937} .sis h2{font-size:22px;font-weight:800;margin:0 0 4px} .sis .sub{font-size:12.5px;color:#64748b;margin-bottom:14px}
.sis-card{background:#fff;border:1.5px solid #e2e6f0;border-radius:12px;padding:14px 18px;margin-bottom:16px}
.sis-f{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end} .sis-f label{display:block;font-size:11px;font-weight:700;color:#64748b;margin-bottom:3px}
.sis-in{border:1.5px solid #e2e6f0;border-radius:8px;padding:8px 10px;font-size:13px;box-sizing:border-box;max-width:100%}
.sis-b{display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border:1.5px solid #0a0c14;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:#0a0c14;color:#fff}
.sis-b.l{background:#f7f8fc;color:#475569;border-color:#e2e6f0} .sis-b.g{background:#14532d;border-color:#14532d} .sis-b.s{padding:4px 10px;font-size:12px}
.sis-k{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px;margin-bottom:16px}
.sis-kc{background:#fff;border:1.5px solid #e2e6f0;border-radius:12px;padding:14px 16px;text-align:left;cursor:pointer;font:inherit;color:inherit}
.sis-kc:hover{border-color:#94a3b8} .sis-kc.on{border-color:#0a0c14;box-shadow:0 0 0 1px #0a0c14}
.sis-kc .t{font-size:12px;font-weight:700;color:#64748b} .sis-kc .c{font-size:26px;font-weight:800;line-height:1.25} .sis-kc .v{font-size:13px;font-weight:600;font-variant-numeric:tabular-nums} .sis-kc .x{font-size:11.5px;color:#64748b;margin-top:2px}
.sis h3{font-size:15px;font-weight:800;margin:0 0 10px}
.sis-w{overflow:auto;border:1.5px solid #e2e6f0;border-radius:10px} .sis-w.tall{max-height:68vh}
table.sis-t{width:100%;border-collapse:collapse;font-size:12.5px;background:#fff;color:#1f2937}
table.sis-t th{position:sticky;top:0;background:#0a0c14;color:#fff;font-size:11.5px;padding:8px 10px;text-align:left;white-space:nowrap;z-index:1}
table.sis-t td{padding:7px 10px;border-bottom:1px solid #eef0f6;white-space:nowrap} table.sis-t .n{text-align:right;font-variant-numeric:tabular-nums}
table.sis-t tfoot td{position:sticky;bottom:0;background:#f1f5f9;font-weight:800;border-top:1.5px solid #cbd5e1} table.sis-t td.p{white-space:normal;min-width:170px}
.sis-p{display:inline-block;padding:2px 9px;border-radius:11px;font-size:11px;font-weight:700} .sis-p.nogrn{background:#fee2e2;color:#991b1b} .sis-p.ready{background:#fef3c7;color:#92400e} .sis-p.submitted{background:#dbeafe;color:#1e40af} .sis-p.paid{background:#dcfce7;color:#166534}
.sis-bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px;font-size:13px} .sis-bar .sp{margin-left:auto}
.sis-msg{border-radius:8px;padding:10px 16px;margin-bottom:12px;font-size:13px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.sis-a{background:none;border:0;padding:0;font:inherit;font-weight:700;color:#1d4ed8;text-decoration:underline;cursor:pointer}
.sis-e{text-align:center;padding:26px;color:#64748b}
.sis-m{position:fixed;inset:0;background:rgba(15,23,42,.55);display:none;align-items:flex-start;justify-content:center;z-index:99990;padding:24px 14px;overflow:auto} .sis-m.open{display:flex}
.sis-mb{background:#fff;color:#1f2937;border-radius:12px;width:100%;max-width:980px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
.sis-mh{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:14px 20px;border-bottom:1px solid #e2e6f0} .sis-mh h3{margin:0 auto 0 0;font-size:17px} .sis-md{padding:16px 20px 22px}
@media (max-width:720px){.sis-f>div{flex:1 1 140px}.sis-bar .sp{margin-left:0}}
</style>
<div class="sis">
  <h2><i class="fa-solid fa-file-invoice-dollar"></i> Sampath Invoices Summary</h2>
  <div class="sub">All secondary invoices with GRN value and payment submission. Zero-value bills are left out.</div>

  <form class="sis-card" id="sisForm">
    <div class="sis-f">
      <div><label for="sisFrom">Bill date from</label><input class="sis-in" type="date" id="sisFrom" value="<?php echo htmlspecialchars($from); ?>"></div>
      <div><label for="sisTo">To</label><input class="sis-in" type="date" id="sisTo" value="<?php echo htmlspecialchars($to); ?>"></div>
      <div><button class="sis-b" type="submit"><i class="fa-solid fa-filter"></i> Show</button></div>
      <div><button class="sis-b l" type="button" data-r="this">This month</button></div>
      <div><button class="sis-b l" type="button" data-r="last">Last month</button></div>
      <div><button class="sis-b l" type="button" data-r="all">All dates</button></div>
    </div>
  </form>
  <div id="sisErr"></div>

  <div class="sis-k" id="sisKpi"></div>

  <div class="sis-card">
    <h3>Month-wise summary</h3>
    <div class="sis-w"><table class="sis-t" id="sisMonths"></table></div>
  </div>

  <div class="sis-card">
    <h3>Invoices</h3>
    <div class="sis-bar">
      <input class="sis-in" type="search" id="sisQ" aria-label="Search invoices" placeholder="Search bill, party, T-code, GRN or cheque no" style="flex:1 1 240px;max-width:380px">
      <select class="sis-in" id="sisStage" aria-label="Status">
        <option value="all">All invoices</option><option value="grn">With GRN</option><option value="nogrn">No GRN yet</option>
        <option value="notsub">Not submitted (with all No GRN)</option><option value="ready">GRN received, not submitted</option><option value="sub">All submitted</option>
        <option value="submitted">Submitted, waiting for payment</option><option value="paid">Paid</option>
      </select>
      <span id="sisCount"></span>
      <button class="sis-b g sp" type="button" id="sisXls"><i class="fa-solid fa-file-excel"></i> Excel</button>
      <button class="sis-b l" type="button" id="sisPrint"><i class="fa-solid fa-print"></i> Print</button>
    </div>
    <div class="sis-w tall"><table class="sis-t" id="sisList"></table></div>
    <div class="sis-bar" id="sisPager" style="margin:10px 0 0"></div>
  </div>
</div>

<div class="sis-m" id="sisModal" role="dialog" aria-modal="true" aria-labelledby="sisMT">
  <div class="sis-mb">
    <div class="sis-mh"><h3 id="sisMT"></h3>
      <button class="sis-b l" type="button" id="sisMP"><i class="fa-solid fa-print"></i> Print</button>
      <button class="sis-b l" type="button" id="sisMC">Close</button></div>
    <div class="sis-md" id="sisMB"></div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js" defer></script>
<script>
(function(){
const $ = id => document.getElementById(id), PAGE = 100;
const LBL = {nogrn:'No GRN yet', ready:'Not submitted', submitted:'Submitted', paid:'Paid'};
document.body.appendChild($('sisModal'));   // out of the scrolling page area, so the site header / sidebar cannot cover it
let ROWS = [], view = [], page = 1, loadNo = 0, detNo = 0, shown = {from:'', to:''};
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const m  = v => (Number(v) || 0).toLocaleString('en-LK', {minimumFractionDigits:2, maximumFractionDigits:2});
const i0 = v => (Number(v) || 0).toLocaleString('en-LK');
const dt = s => s && !String(s).startsWith('0000') ? String(s).substr(8,2) + '/' + String(s).substr(5,2) + '/' + String(s).substr(0,4) : '—';
const sum = (a, k) => a.reduce((t, r) => t + (Number(r[k]) || 0), 0);
const IS = { all:()=>true, grn:r=>r.grn_n>0, nogrn:r=>!r.grn_n, ready:r=>r.stage==='ready', notsub:r=>!r.grn_n||r.stage==='ready', sub:r=>r.req!==null, submitted:r=>r.stage==='submitted', paid:r=>r.stage==='paid' };
// Not submitted = GRN received but not submitted (GRN value) + every No GRN invoice (secondary value),
// including No GRN invoices already sent to payments, so those are in both Not submitted and Submitted
const notSubVal = a => a.filter(IS.notsub).reduce((t, r) => t + (r.grn_n ? r.grn : r.sec), 0);
const pill = s => '<span class="sis-p ' + s + '">' + LBL[s] + '</span>';
const period = () => !shown.from && !shown.to ? 'All dates' : (shown.from ? dt(shown.from) : 'Start') + ' to ' + (shown.to ? dt(shown.to) : 'today');

async function getJson(q){
    const r = await fetch('sampath_invoices_summary.php?' + q, {credentials:'same-origin'});
    let d; try { d = await r.json(); } catch (e) { throw new Error('The server did not return a valid answer (HTTP ' + r.status + ').'); }
    if (!d.ok) throw new Error(d.error || 'Unknown error');
    return d;
}
async function load(){
    const my = ++loadNo, f = $('sisFrom').value, t = $('sisTo').value;
    $('sisErr').innerHTML = ''; $('sisCount').textContent = 'Loading…';
    try {
        const d = await getJson(new URLSearchParams({ajax:'list', from:f, to:t}));
        if (my !== loadNo) return;
        ROWS = d.rows; shown = {from:f, to:t};
        history.replaceState(null, '', '?' + new URLSearchParams({from:f, to:t}));
        summary(); filter();
    } catch (e) {
        if (my !== loadNo) return;
        ROWS = []; shown = {from:f, to:t}; summary(); filter();
        $('sisErr').innerHTML = '<div class="sis-msg">' + esc(e.message) + '</div>';
    }
}
function cards(){
    const g = ROWS.filter(IS.grn), s = ROWS.filter(IS.sub), ns = ROWS.filter(IS.notsub), ng = ROWS.filter(IS.nogrn), w = ROWS.filter(IS.submitted), p = ROWS.filter(IS.paid);
    return [
        ['all', 'Secondary invoices', ROWS.length, sum(ROWS,'sec'), 'Secondary value'],
        ['grn', 'Invoices with GRN', g.length, sum(g,'grn'), 'GRN value, ' + i0(sum(g,'grn_n')) + ' GRNs'],
        ['nogrn', 'No GRN yet', ng.length, sum(ng,'sec'), 'Secondary value'],
        ['notsub', 'Not submitted', ns.length, notSubVal(ROWS), 'GRN not submitted + all No GRN value'],
        ['sub', 'Submitted for payment', s.length, sum(s,'req_val'), 'GRN value, or secondary value if no GRN'],
        ['submitted', 'Submitted, waiting for payment', w.length, sum(w,'req_val'), 'GRN value, or secondary value if no GRN'],
        ['paid', 'Paid', p.length, sum(p,'paid'), 'Cheque value'],
    ];
}
function months(){
    const by = {};
    ROWS.forEach(r => { const k = r.date ? r.date.substr(0,7) : 'No date'; (by[k] = by[k] || []).push(r); });
    return Object.keys(by).sort().reverse().map(k => line(k, by[k]));
}
function line(k, a){
    const g = a.filter(IS.grn), s = a.filter(IS.sub), ng = a.filter(IS.nogrn), p = a.filter(IS.paid);
    return [k, a.length, sum(a,'sec'), g.length, sum(g,'grn'), ng.length, sum(ng,'sec'), a.filter(IS.notsub).length, notSubVal(a), s.length, sum(s,'req_val'), p.length, sum(p,'paid')];
}
const MH = ['Month','Secondary invoices','Secondary value','With GRN','GRN value','No GRN','No GRN value','Not submitted','Not submitted value','Submitted','Submitted value','Paid','Paid value'];
const MONEY = [2,4,6,8,10,12];
function monthTable(){
    const tr = (r, i) => '<td>' + esc(r[0]) + '</td>' + r.slice(1).map((v, j) => '<td class="n">' + (MONEY.includes(j + 1) ? m(v) : i0(v)) + '</td>').join('');
    const L = months();
    return '<thead><tr>' + MH.map((h, i) => '<th' + (i ? ' class="n"' : '') + '>' + h + '</th>').join('') + '</tr></thead><tbody>'
        + (L.map(r => '<tr>' + tr(r) + '</tr>').join('') || '<tr><td colspan="13" class="sis-e">No invoices in this period.</td></tr>')
        + '</tbody>' + (L.length ? '<tfoot><tr>' + tr(line('Total', ROWS)) + '</tr></tfoot>' : '');
}
function summary(){
    $('sisKpi').innerHTML = cards().map(c => '<button type="button" class="sis-kc" data-s="' + c[0] + '"><div class="t">' + c[1] + '</div><div class="c">' + i0(c[2]) + '</div><div class="v">Rs. ' + m(c[3]) + '</div><div class="x">' + c[4] + '</div></button>').join('');
    $('sisMonths').innerHTML = monthTable();
}
function filter(){
    const q = $('sisQ').value.trim().toLowerCase(), st = $('sisStage').value;
    view = ROWS.filter(r => IS[st](r) && (!q || [r.bill, r.party, r.tcode, r.grn_no, r.chq_no].some(v => String(v ?? '').toLowerCase().includes(q))));
    document.querySelectorAll('.sis-kc').forEach(b => b.classList.toggle('on', b.dataset.s === st));
    page = 1; list();
}
const LH = [['#'],['Bill no'],['Bill date'],['Party'],['Secondary value',1],['GRNs',1],['GRN date'],['GRN value',1],['Difference',1],['Submitted'],['Submitted value',1],['Cheque date'],['Status']];
function listHtml(rows, start, btn){
    const h = '<thead><tr>' + LH.map(c => '<th' + (c[1] ? ' class="n"' : '') + '>' + c[0] + '</th>').join('') + (btn ? '<th></th>' : '') + '</tr></thead>';
    if (!view.length) return h + '<tbody><tr><td colspan="14" class="sis-e">No invoices match this filter.</td></tr></tbody>';
    return h + '<tbody>' + rows.map((r, i) => '<tr><td>' + (start + i + 1) + '</td><td>' + (btn ? '<button type="button" class="sis-a" title="View invoice" data-bill="' + esc(r.bill) + '">' + esc(r.bill) + '</button>' : '<b>' + esc(r.bill) + '</b>') + '</td><td>' + dt(r.date) + '</td><td class="p">' + esc(r.party) + '</td>'
        + '<td class="n">' + m(r.sec) + '</td><td class="n">' + (r.grn_n || '—') + '</td><td>' + dt(r.grn_date) + '</td><td class="n">' + (r.grn_n ? m(r.grn) : '—') + '</td><td class="n">' + (r.diff === null ? '—' : m(r.diff)) + '</td>'
        + '<td>' + (r.req === null ? '—' : dt(r.req_date) + ' (#' + r.req + ')') + '</td><td class="n">' + (r.req === null ? '—' : m(r.req_val)) + '</td><td>' + dt(r.chq_date) + '</td><td>' + pill(r.stage) + '</td>'
        + (btn ? '<td><button type="button" class="sis-b l s" data-bill="' + esc(r.bill) + '">View</button></td>' : '') + '</tr>').join('')
        + '</tbody><tfoot><tr><td colspan="4">Total (' + i0(view.length) + ' invoices)</td><td class="n">' + m(sum(view,'sec')) + '</td><td class="n">' + i0(sum(view,'grn_n')) + '</td><td></td><td class="n">' + m(sum(view,'grn')) + '</td><td class="n">' + m(sum(view,'diff')) + '</td><td></td><td class="n">' + m(sum(view,'req_val')) + '</td><td></td><td></td>' + (btn ? '<td></td>' : '') + '</tr></tfoot>';
}
function list(){
    const pages = Math.max(1, Math.ceil(view.length / PAGE)); page = Math.min(Math.max(1, page), pages);
    const s = (page - 1) * PAGE;
    $('sisList').innerHTML = listHtml(view.slice(s, s + PAGE), s, true);
    $('sisCount').innerHTML = '<b>' + i0(view.length) + '</b> of ' + i0(ROWS.length) + ' invoices';
    $('sisPager').innerHTML = pages < 2 ? '' : '<button type="button" class="sis-b l s" data-p="-1"' + (page === 1 ? ' disabled' : '') + '>Previous</button><span>Page ' + page + ' of ' + pages + '</span><button type="button" class="sis-b l s" data-p="1"' + (page === pages ? ' disabled' : '') + '>Next</button>';
}

/* ── detailed report ── */
function table(title, heads, rows, foot){
    if (!rows.length) return '';
    return '<h4>' + title + '</h4><div class="sis-w"><table class="sis-t"><thead><tr>' + heads.map(h => '<th' + (h[1] ? ' class="n"' : '') + '>' + h[0] + '</th>').join('') + '</tr></thead><tbody>'
        + rows.map(r => '<tr>' + r.map((v, i) => '<td' + (heads[i][1] ? ' class="n"' : '') + '>' + v + '</td>').join('') + '</tr>').join('') + '</tbody>'
        + (foot ? '<tfoot><tr>' + foot.map((v, i) => '<td' + (heads[i][1] ? ' class="n"' : '') + '>' + v + '</td>').join('') + '</tr></tfoot>' : '') + '</table></div>';
}
const kv = a => '<table class="sis-t"><tbody>' + a.map(r => '<tr><td style="color:#64748b">' + r[0] + '</td><td class="' + (r[2] ? 'n' : 'p') + '"><b>' + r[1] + '</b></td></tr>').join('') + '</tbody></table>';
function detailHtml(d, row){
    const v = d.invoice, g = sum(d.grns,'grn_value'), adj = sum(d.adjustments,'amount');
    let h = d.warnings.length ? '<div class="sis-msg">Some sections could not be read: ' + esc(d.warnings.join(' | ')) + '</div>' : '';
    h += '<div class="sis-g"><div class="sis-w">' + kv([
        ['Status', pill(row.stage)], ['Party', esc(v.party_name || v.customer_name)], ['T-code', esc(v.t_code || '—')], ['Bill date', dt(v.bill_date)],
        ['Delivery date', dt((d.delivery && d.delivery.act_delivery_date) || v.delivery_date || v.import_delivery_date)], ['Document submit date', dt(d.delivery && d.delivery.doc_submit_date)],
        ['Route', esc(v.route_name || v.route_code || '—')], ['Delivery person', esc(v.delivery_person || '—')]])
      + '</div><div class="sis-w">' + kv([
        ['Gross sales', m(v.gross_sales), 1], ['Total discount', m(v.total_discount), 1], ['Bill value', m(v.bill_value), 1], ['Good returns', m(v.good_returns_value), 1], ['Damage / expiry / shortage', m(v.damage_expiry_shortage_value), 1],
        ['Secondary final value', m(row.sec), 1], ['GRN value', d.grns.length ? m(g) : '—', 1], ['Manual adjustment', m(adj), 1], ['Difference', d.grns.length ? m(row.sec - g - adj) : '—', 1]]) + '</div></div>';
    h += d.grns.length ? table('GRNs', [['GRN no'],['GRN date'],['Supplier'],['Ref no'],['Match'],['GRN value',1]], d.grns.map(x => [esc(x.grn_no), dt(x.grn_date), esc(x.supplier), esc(x.ref_no), x.link_type === 'link' ? 'Manual link' : 'Ref no', m(x.grn_value)]), ['Total','','','','',m(g)]) : '<h4>GRNs</h4><p>No GRN received for this invoice yet.</p>';
    const q = d.request, noG = q && Math.abs(q.grn_value) < 0.005;
    h += q ? table('Submitted for payment', [['Request'],['Send date'],['Submitted by'],['Remark'],['Value based on'],['Submitted value',1]], [['#' + esc(q.id), dt(q.send_date), esc(q.created_by), esc(q.remark || '—'), noG ? 'Secondary value (no GRN)' : 'GRN value', m(row.req_val)]]) : '<h4>Submitted for payment</h4><p>Not submitted yet.</p>';
    if (q && Math.abs(q.grn_value - g) >= 0.01) h += '<p><b>Note:</b> ' + (noG ? 'the GRN was received after submission (GRN value ' : 'the GRN value changed after submission (now ') + m(g) + ').</p>';
    h += d.payments.length ? table('Payments', [['Payment'],['Payment date'],['Cheque no'],['Cheque date'],['Bank'],['Amount',1]], d.payments.map(x => ['#' + esc(x.id), dt(x.payment_date), esc(x.cheque_no || '—'), dt(x.cheque_date), esc(x.bank_name || '—'), m(x.amount)]), ['Total','','','','',m(sum(d.payments,'amount'))]) : '<h4>Payments</h4><p>No payment received yet.</p>';
    h += table('Goods rejected', [['Reference'],['Delivery date'],['Status'],['Amount',1]], d.rejected.map(x => [esc(x.grn_ref), dt(x.delivery_date), esc(x.status), m(x.total_amount)]));
    h += table('Credit notes', [['GRN no'],['Branch'],['Applied by'],['Amount',1]], d.credit_notes.map(x => [esc(x.grn_no || '—'), esc(x.branch_name || '—'), esc(x.applied_by || '—'), m(x.amount)]));
    h += table('Manual adjustments', [['Date'],['Note'],['By'],['Amount',1]], d.adjustments.map(x => [dt(x.adjustment_date), esc(x.note || '—'), esc(x.created_by || '—'), m(x.amount)]));
    h += table('Items', [['Code'],['Product'],['Rate',1],['Units',1],['Free',1],['Gross',1],['Discount',1],['Final value',1]], d.items.map(x => [esc(x.product_code), esc(x.product_description), m(x.tur), i0(x.units), i0(x.free_qty), m(x.gross_sales), m(x.total_discount), m(x.final_bill_amount)]),
        ['Total','','',i0(sum(d.items,'units')),i0(sum(d.items,'free_qty')),m(sum(d.items,'gross_sales')),m(sum(d.items,'total_discount')),m(sum(d.items,'final_bill_amount'))]);
    return h;
}
const GCSS = '.sis-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:14px} h4{font-size:14px;margin:18px 0 8px} p{font-size:13px;margin:6px 0}';
document.head.insertAdjacentHTML('beforeend', '<style>' + GCSS.replace(/ h4/, ' .sis-md h4').replace(/ p\{/, ' .sis-md p{') + '</style>');
async function open(bill){
    const my = ++detNo, row = ROWS.find(r => r.bill === bill);
    $('sisMT').textContent = 'Invoice ' + bill; $('sisMB').innerHTML = '<div class="sis-e">Loading…</div>'; $('sisMP').disabled = true;
    $('sisModal').classList.add('open'); $('sisMC').focus();
    try { const d = await getJson(new URLSearchParams({ajax:'detail', bill:bill})); if (my === detNo) { $('sisMB').innerHTML = detailHtml(d, row); $('sisMP').disabled = false; } }
    catch (e) { if (my === detNo) $('sisMB').innerHTML = '<div class="sis-msg">' + esc(e.message) + '</div>'; }
}
function close(){ detNo++; $('sisModal').classList.remove('open'); }

/* ── print + Excel ── */
function printDoc(title, body, land){
    const w = window.open('', '_blank'); if (!w) { alert('Please allow pop-ups to print.'); return; }
    w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + esc(title) + '</title><style>@page{size:A4 ' + (land ? 'landscape' : 'portrait') + ';margin:10mm} body{font-family:Arial,sans-serif;color:#000;margin:0} h1{font-size:17px;margin:0 0 2px} .s{font-size:11px;margin-bottom:10px} table{width:100%;border-collapse:collapse;font-size:' + (land ? '8.5px' : '10px') + '} th,td{border:1px solid #999;padding:3px 5px;text-align:left} th{background:#eee} .n{text-align:right} thead{display:table-header-group} tfoot{display:table-row-group;font-weight:bold} tr{break-inside:avoid} ' + GCSS + '</style></head><body><h1>' + esc(title) + '</h1>' + body + '</body></html>');
    w.document.close(); w.focus(); setTimeout(() => w.print(), 300);
}
const stageText = () => $('sisStage').selectedOptions[0].text + ($('sisQ').value.trim() ? ', search "' + $('sisQ').value.trim() + '"' : '');
$('sisPrint').onclick = () => printDoc('Sampath Invoices Summary', '<div class="s">Bill date: ' + period() + '</div>'
    + '<table><thead><tr><th>Summary</th><th class="n">Invoices</th><th class="n">Value (Rs.)</th><th>Value shown</th></tr></thead><tbody>' + cards().map(c => '<tr><td>' + c[1] + '</td><td class="n">' + i0(c[2]) + '</td><td class="n">' + m(c[3]) + '</td><td>' + c[4] + '</td></tr>').join('') + '</tbody></table>'
    + '<h4>Month-wise summary</h4><table>' + monthTable() + '</table><h4>Invoices: ' + esc(stageText()) + '</h4><table>' + listHtml(view, 0, false) + '</table>', true);
$('sisMP').onclick = () => printDoc($('sisMT').textContent, $('sisMB').innerHTML, false);
$('sisXls').onclick = () => {
    if (!window.XLSX) { alert('The Excel library has not loaded. Check the internet connection and try again.'); return; }
    const fmt = (ws, cols, first) => { const R = XLSX.utils.decode_range(ws['!ref']); for (let r = first; r <= R.e.r; r++) cols.forEach(c => { const x = ws[XLSX.utils.encode_cell({r, c})]; if (x && x.t === 'n') x.z = '#,##0.00'; }); return ws; };
    const wb = XLSX.utils.book_new(), C = cards(), M = months();
    const s1 = XLSX.utils.aoa_to_sheet([['Sampath Invoices Summary'], ['Bill date', period()], [], ['Summary','Invoices','Value (Rs.)','Value shown'], ...C.map(c => [c[1], c[2], c[3], c[4]])]);
    s1['!cols'] = [{wch:34},{wch:24},{wch:18},{wch:30}]; XLSX.utils.book_append_sheet(wb, fmt(s1, [2], 4), 'Summary');
    const s2 = XLSX.utils.aoa_to_sheet([MH, ...M, line('Total', ROWS)]); s2['!cols'] = MH.map(() => ({wch:18})); XLSX.utils.book_append_sheet(wb, fmt(s2, MONEY, 1), 'Month-wise');
    const H = ['Bill no','Bill date','T-code','Party','Secondary value','GRN count','GRN no','GRN date','GRN value','Difference','Request no','Submitted date','Submitted value','Cheque no','Cheque date','Paid value','Status'];
    const D = s => s ? dt(s) : '';
    const s3 = XLSX.utils.aoa_to_sheet([H, ...view.map(r => [r.bill, D(r.date), r.tcode, r.party, r.sec, r.grn_n, r.grn_no, D(r.grn_date), r.grn_n ? r.grn : null, r.diff, r.req, D(r.req_date), r.req === null ? null : r.req_val, r.chq_no, D(r.chq_date), r.stage === 'paid' ? r.paid : null, LBL[r.stage]]),
        ['Total', '', '', '', sum(view,'sec'), sum(view,'grn_n'), '', '', sum(view,'grn'), sum(view,'diff'), '', '', sum(view,'req_val'), '', '', sum(view,'paid'), '']]);
    s3['!cols'] = H.map((h, i) => ({wch: i === 3 ? 34 : 16})); XLSX.utils.book_append_sheet(wb, fmt(s3, [4,8,9,12,15], 1), 'Invoices');
    XLSX.writeFile(wb, 'Sampath_Invoices_Summary_' + (shown.from || 'all') + '_' + (shown.to || 'all') + '.xlsx');
};

/* ── events ── */
$('sisForm').onsubmit = e => { e.preventDefault(); load(); };
document.querySelectorAll('[data-r]').forEach(b => b.onclick = () => {
    const [y, mo] = '<?php echo date('Y-n'); ?>'.split('-').map(Number), iso = (a, b, c) => new Date(Date.UTC(a, b, c)).toISOString().substr(0, 10);
    const r = {this:[iso(y, mo-1, 1), iso(y, mo, 0)], last:[iso(y, mo-2, 1), iso(y, mo-1, 0)], all:['','']}[b.dataset.r];
    $('sisFrom').value = r[0]; $('sisTo').value = r[1]; load();
});
$('sisQ').oninput = filter; $('sisStage').onchange = filter;
$('sisKpi').onclick = e => { const b = e.target.closest('[data-s]'); if (b) { $('sisStage').value = b.dataset.s; filter(); } };
$('sisList').onclick = e => { const b = e.target.closest('[data-bill]'); if (b) open(b.dataset.bill); };
$('sisPager').onclick = e => { const b = e.target.closest('[data-p]'); if (b) { page += +b.dataset.p; list(); } };
$('sisMC').onclick = close; $('sisModal').onclick = e => { if (e.target === $('sisModal')) close(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
load();
})();
</script>
<?php include 'footer.php'; ?>
