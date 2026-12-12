<?php
// ============================================================
//  sampath_tax_invoice_upload.php  –  Sampath Uploads: TAX INVOICE PDF
//
//  Tabs:  Upload  |  Uploaded Sets  |  Tax Invoice Report
//
//  • Upload a LeverEDGE "billPrint" PDF (Tax Invoice + Bill Statement
//    pages mixed). The browser reads every page (PDF.js), keeps ONLY the
//    "** TAX INVOICE **" pages (+ their continuation pages), builds a new
//    PDF with just those pages (pdf-lib) and uploads that set.
//    Bill Statements / other documents are never uploaded.
//  • Pages with no text layer (scanned) are read by Gemini AI
//    (key from ai_settings.gemini_api_key).
//  • Per tax invoice it stores: Tax Invoice No, bill no (trailing digits),
//    dates, purchaser, Total Value of Supply, VAT, Total incl. VAT.
//  • Delivery date is optional per upload set (editable later).
//  • GRN link: Tax Invoice No / bill no -> sampath_grn_summary (Ref No),
//    honouring manual links/excludes in sampath_grn_invoice_links
//    (same rule as GRN Summary / Balancing Report).
//    GRN Value includes VAT: Value of Supply = GRN Value / (1 + VAT rate),
//    VAT = Value of Supply x VAT rate, GRN Total = Value of Supply + VAT.
// ============================================================
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
ini_set('display_errors', 0);
include 'config.php';
include_once 'auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$TIP_USER = $_SESSION['username'] ?? ($_SESSION['user'] ?? '');
$TIP_DIR  = __DIR__ . '/uploads/sampath_tax_invoices/';

// ── Tables ──────────────────────────────────────────────────
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS sampath_tax_inv_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_ref VARCHAR(60) NOT NULL UNIQUE,
    delivery_date DATE NULL,
    original_file VARCHAR(255) NULL,
    stored_file VARCHAR(255) NULL,
    file_size INT DEFAULT 0,
    source_pages INT DEFAULT 0,
    invoice_pages INT DEFAULT 0,
    invoice_count INT DEFAULT 0,
    skipped_dup INT DEFAULT 0,
    total_supply DECIMAL(16,2) DEFAULT 0,
    total_vat DECIMAL(16,2) DEFAULT 0,
    total_amount DECIMAL(16,2) DEFAULT 0,
    notes VARCHAR(255) NULL,
    uploaded_by VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS sampath_tax_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id INT NOT NULL,
    tax_invoice_no VARCHAR(100) NOT NULL,
    bill_no VARCHAR(100) NOT NULL,
    invoice_date DATE NULL,
    supply_date DATE NULL,
    supplier_name VARCHAR(255) NULL,
    supplier_tin VARCHAR(50) NULL,
    purchaser_name VARCHAR(255) NULL,
    purchaser_tin VARCHAR(50) NULL,
    place_of_supply VARCHAR(150) NULL,
    total_supply DECIMAL(16,2) NOT NULL DEFAULT 0,
    vat_rate DECIMAL(6,2) NOT NULL DEFAULT 18,
    vat_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
    page_from INT DEFAULT 1,
    page_to INT DEFAULT 1,
    source_pages VARCHAR(255) NULL,
    parse_source VARCHAR(10) DEFAULT 'text',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tax_inv (tax_invoice_no),
    INDEX idx_bill (bill_no),
    INDEX idx_batch (batch_id),
    INDEX idx_inv_date (invoice_date),
    FOREIGN KEY (batch_id) REFERENCES sampath_tax_inv_batches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// ── Helpers ─────────────────────────────────────────────────
function tip_json($a) { while (ob_get_level()) ob_end_clean(); header('Content-Type: application/json'); echo json_encode($a); exit; }
function tip_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tip_n($v) { return number_format((float)$v, 2); }
function tip_table_exists($conn, $t) { $r = mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $t) . "'"); return $r && mysqli_num_rows($r) > 0; }
function tip_col_exists($conn, $t, $c) { $r = mysqli_query($conn, "SHOW COLUMNS FROM `$t` LIKE '" . mysqli_real_escape_string($conn, $c) . "'"); return $r && mysqli_num_rows($r) > 0; }
function tip_date($s) {           // tax invoice uses m/d/Y; if first part > 12 treat as d/m/Y
    $s = trim((string)$s);
    if (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $s, $m)) return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
    if (!preg_match('~^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$~', $s, $m)) return null;
    [$a, $b, $y] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    [$mo, $d] = $a > 12 ? [$b, $a] : [$a, $b];
    return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
}
function tip_bill_no($taxNo) { return preg_match('~(\d+)$~', $taxNo, $m) ? $m[1] : $taxNo; }
function tip_recalc_batch($conn, $bid) {
    $bid = (int)$bid;
    mysqli_query($conn, "UPDATE sampath_tax_inv_batches b SET
        invoice_count = (SELECT COUNT(*) FROM sampath_tax_invoices WHERE batch_id=$bid),
        total_supply  = (SELECT COALESCE(SUM(total_supply),0) FROM sampath_tax_invoices WHERE batch_id=$bid),
        total_vat     = (SELECT COALESCE(SUM(vat_amount),0)   FROM sampath_tax_invoices WHERE batch_id=$bid),
        total_amount  = (SELECT COALESCE(SUM(total_amount),0) FROM sampath_tax_invoices WHERE batch_id=$bid)
        WHERE b.id=$bid");
}
function tip_delete_batch($conn, $dir, $bid) {
    $bid = (int)$bid;
    $b = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stored_file FROM sampath_tax_inv_batches WHERE id=$bid"));
    if (!$b) return false;
    mysqli_query($conn, "DELETE FROM sampath_tax_invoices WHERE batch_id=$bid");
    mysqli_query($conn, "DELETE FROM sampath_tax_inv_batches WHERE id=$bid");
    $f = basename((string)$b['stored_file']);
    if ($f !== '' && is_file($dir . $f)) @unlink($dir . $f);
    return true;
}

/* GRN lookup — SAME RULE AS sampath_age_analysis_report.php / Balancing Report:
     1. Tax invoice -> Secondary invoice bill_no (secondary_invoice_import_details):
        exact Tax Invoice No first, else the trailing bill number (26NOV_UN87_12600231 -> 12600231).
        If no Secondary row exists, the trailing bill number is used as-is.
     2. GRN Value = SUM(grn_value) of every GRN whose EFFECTIVE bill equals that bill_no:
        effective bill = manual link bill_no (sampath_grn_invoice_links 'link'),
                         NULL when excluded ('exclude'), otherwise the GRN Ref No.
     3. GRN date = MAX of the GRN date column (auto-detected like the age report).
   Returns [tax_invoice_no => ['grn_value','grn_nos'[],'grn_date','count','manual','sec_bill']] */
function tip_grn_date_col($conn) {
    static $col = false;
    if ($col !== false) return $col;
    $col = null; $byName = []; $byType = [];
    $res = mysqli_query($conn, "SHOW COLUMNS FROM sampath_grn_summary");
    if ($res) while ($c = mysqli_fetch_assoc($res)) {
        $n = $c['Field']; $t = strtolower($c['Type']);
        if (in_array($n, ['created_at', 'updated_at'], true)) continue;
        if (strpos(strtolower($n), 'date') !== false) $byName[] = $n;
        if (strpos($t, 'date') !== false || strpos($t, 'timestamp') !== false) $byType[] = $n;
    }
    foreach (['grn_date', 'grn_dt', 'date'] as $p) if (in_array($p, $byName, true)) { $col = $p; break; }
    if (!$col && $byName) $col = $byName[0];
    if (!$col && $byType) $col = $byType[0];
    return $col;
}
function tip_grn_map($conn, array $rows) {
    $out = [];
    if (!$rows || !tip_table_exists($conn, 'sampath_grn_summary')) return $out;
    $q = function ($v) use ($conn) { return "'" . mysqli_real_escape_string($conn, (string)$v) . "'"; };
    $up = function ($v) { return strtoupper(trim((string)$v)); };

    // 1) resolve each tax invoice to its Secondary invoice bill_no
    $secBill = [];
    foreach ($rows as $r) $secBill[$r['tax_invoice_no']] = $r['bill_no'];
    if (tip_table_exists($conn, 'secondary_invoice_import_details')) {
        $cands = [];
        foreach ($rows as $r) { $cands[] = $r['tax_invoice_no']; $cands[] = $r['bill_no']; }
        $found = [];
        foreach (array_chunk(array_values(array_unique($cands)), 400) as $chunk) {
            $res = mysqli_query($conn, "SELECT DISTINCT bill_no FROM secondary_invoice_import_details
                                        WHERE bill_no IN (" . implode(',', array_map($q, $chunk)) . ")");
            if ($res) while ($x = mysqli_fetch_row($res)) $found[$up($x[0])] = $x[0];
        }
        foreach ($rows as $r) {
            if (isset($found[$up($r['tax_invoice_no'])])) $secBill[$r['tax_invoice_no']] = $found[$up($r['tax_invoice_no'])];
            elseif (isset($found[$up($r['bill_no'])]))    $secBill[$r['tax_invoice_no']] = $found[$up($r['bill_no'])];
        }
    }

    // 2) effective GRNs per bill (same SQL as the age report)
    $hasLinks = tip_table_exists($conn, 'sampath_grn_invoice_links');
    $dc = tip_grn_date_col($conn);
    $dsel = $dc ? "s.`$dc`" : "NULL";
    $eff = $hasLinks
        ? "SELECT s.id, s.grn_no, s.grn_value, $dsel AS grn_date, l.link_type,
                  CASE WHEN l.link_type = 'link'    THEN l.bill_no COLLATE utf8mb4_general_ci
                       WHEN l.link_type = 'exclude' THEN NULL
                       ELSE s.ref_no COLLATE utf8mb4_general_ci END AS eff_bill
           FROM sampath_grn_summary s LEFT JOIN sampath_grn_invoice_links l ON l.grn_summary_id = s.id"
        : "SELECT s.id, s.grn_no, s.grn_value, $dsel AS grn_date, NULL AS link_type, s.ref_no COLLATE utf8mb4_general_ci AS eff_bill
           FROM sampath_grn_summary s";
    $byBill = [];
    foreach (array_chunk(array_values(array_unique(array_values($secBill))), 400) as $chunk) {
        $res = mysqli_query($conn, "SELECT e.eff_bill, SUM(e.grn_value) AS grn_value, MAX(e.grn_date) AS grn_date,
                                           SUM(e.link_type = 'link') AS manual, COUNT(*) AS cnt,
                                           GROUP_CONCAT(e.grn_no ORDER BY e.id SEPARATOR ', ') AS grn_nos
                                    FROM ($eff) e
                                    WHERE e.eff_bill IN (" . implode(',', array_map($q, $chunk)) . ")
                                    GROUP BY e.eff_bill");
        if ($res) while ($g = mysqli_fetch_assoc($res)) $byBill[$up($g['eff_bill'])] = $g;
    }
    foreach ($secBill as $tax => $bill) {
        $g = $byBill[$up($bill)] ?? null;
        if (!$g) continue;
        $out[$tax] = ['grn_value' => (float)$g['grn_value'], 'grn_nos' => array_filter(explode(', ', (string)$g['grn_nos'])),
                      'grn_date' => $g['grn_date'], 'count' => (int)$g['cnt'], 'manual' => (int)$g['manual'], 'sec_bill' => $bill];
    }
    return $out;
}

/* Build report rows with GRN columns. Returns [rows, totals] */
function tip_report_rows($conn, array $f) {
    $w = ['1=1'];
    $e = function ($v) use ($conn) { return mysqli_real_escape_string($conn, $v); };
    if (!empty($f['batch']))     $w[] = 't.batch_id=' . (int)$f['batch'];
    if (!empty($f['from']))      $w[] = "t.invoice_date >= '" . $e($f['from']) . "'";
    if (!empty($f['to']))        $w[] = "t.invoice_date <= '" . $e($f['to']) . "'";
    if (!empty($f['dfrom']))     $w[] = "b.delivery_date >= '" . $e($f['dfrom']) . "'";
    if (!empty($f['dto']))       $w[] = "b.delivery_date <= '" . $e($f['dto']) . "'";
    if (($f['nodel'] ?? '') === '1') $w[] = "b.delivery_date IS NULL";
    if (!empty($f['purchaser'])) $w[] = "t.purchaser_name = '" . $e($f['purchaser']) . "'";
    if (!empty($f['q'])) {
        $q = $e($f['q']);
        $w[] = "(t.tax_invoice_no LIKE '%$q%' OR t.bill_no LIKE '%$q%' OR t.purchaser_name LIKE '%$q%' OR b.batch_ref LIKE '%$q%')";
    }
    $sql = "SELECT t.*, b.batch_ref, b.delivery_date, b.stored_file
            FROM sampath_tax_invoices t JOIN sampath_tax_inv_batches b ON b.id=t.batch_id
            WHERE " . implode(' AND ', $w) . " ORDER BY t.invoice_date DESC, t.tax_invoice_no DESC LIMIT 5000";
    $res = mysqli_query($conn, $sql);
    $rows = [];
    if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;

    $grn = tip_grn_map($conn, $rows);
    $tot = ['n' => 0, 'supply' => 0, 'vat' => 0, 'total' => 0, 'grn' => 0, 'grn_supply' => 0, 'grn_vat' => 0, 'grn_total' => 0, 'diff' => 0,
            'matched' => 0, 'diff_n' => 0, 'nogrn' => 0];
    $outRows = [];
    foreach ($rows as $r) {
        $g = $grn[$r['tax_invoice_no']] ?? null;
        $rate = (float)$r['vat_rate'] ?: 18;
        $r['grn_value'] = $g ? round($g['grn_value'], 2) : null;
        // GRN value already includes VAT -> back out the supply value, then VAT on it
        $r['grn_supply'] = $g ? round($g['grn_value'] / (1 + $rate / 100), 2) : null;
        $r['grn_vat']    = $g ? round($r['grn_supply'] * $rate / 100, 2) : null;
        $r['grn_total']  = $g ? round($r['grn_supply'] + $r['grn_vat'], 2) : null;
        $r['grn_nos']   = $g ? implode(', ', $g['grn_nos']) : '';
        $r['grn_date']  = $g['grn_date'] ?? null;
        $r['grn_manual'] = $g['manual'] ?? 0;
        $r['sec_bill']   = $g['sec_bill'] ?? '';
        $r['diff']      = $g ? round((float)$r['total_amount'] - $r['grn_total'], 2) : null;
        $r['status']    = !$g ? 'nogrn' : (abs($r['diff']) <= 1 ? 'matched' : 'diff');
        if (!empty($f['status']) && $f['status'] !== $r['status']) continue;
        $outRows[] = $r;
        $tot['n']++;
        $tot['supply'] += $r['total_supply']; $tot['vat'] += $r['vat_amount']; $tot['total'] += $r['total_amount'];
        if ($g) { $tot['grn'] += $r['grn_value']; $tot['grn_supply'] += $r['grn_supply']; $tot['grn_vat'] += $r['grn_vat']; $tot['grn_total'] += $r['grn_total']; $tot['diff'] += $r['diff']; }
        $tot[$r['status'] === 'diff' ? 'diff_n' : $r['status']]++;
    }
    return [$outRows, $tot];
}

$action = $_REQUEST['action'] ?? '';

// ── Serve stored PDF set ────────────────────────────────────
if ($action === 'pdf') {
    $bid = (int)($_GET['batch'] ?? 0);
    $b = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stored_file, original_file FROM sampath_tax_inv_batches WHERE id=$bid"));
    $f = $b ? $TIP_DIR . basename((string)$b['stored_file']) : '';
    if (!$b || !is_file($f)) { http_response_code(404); echo 'File not found'; exit; }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($f));
    header('Content-Disposition: inline; filename="TAX_INVOICES_' . preg_replace('/[^A-Za-z0-9_.\-]/', '_', pathinfo((string)$b['original_file'], PATHINFO_FILENAME)) . '.pdf"');
    readfile($f); exit;
}

// ── Serve the Narrow font (Arial Narrow metrics) used in GRN copies ──
if ($action === 'font') {
    $name = ($_GET['f'] ?? '') === 'bold' ? 'LiberationSansNarrow-Bold.ttf' : 'LiberationSansNarrow-Regular.ttf';
    foreach ([__DIR__ . '/fonts/', __DIR__ . '/sampath_tax_invoice/fonts/', __DIR__ . '/assets/fonts/'] as $dir) {
        if (is_file($dir . $name)) {
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: font/ttf');
            header('Content-Length: ' . filesize($dir . $name));
            header('Cache-Control: private, max-age=86400');
            readfile($dir . $name); exit;
        }
    }
    http_response_code(404); echo 'Font not found: put ' . $name . ' in the fonts folder next to this page'; exit;
}

// ── CSV export of the report ────────────────────────────────
if ($action === 'export') {
    [$rows, $tot] = tip_report_rows($conn, $_GET);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sampath_tax_invoice_report_' . date('Ymd_His') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Tax Invoice No', 'Bill No', 'Invoice Date', 'Delivery Date', 'Purchaser', 'Upload Set',
                 'Value of Supply (PDF)', 'VAT % ', 'VAT (PDF)', 'Total incl VAT (PDF)',
                 'GRN No', 'GRN Date', 'GRN Value (incl VAT)', 'Value of Supply as per GRN (GRN / 1.18)', 'GRN VAT', 'GRN Total', 'Difference (PDF Total - GRN Total)', 'Status']);
    $st = ['matched' => 'Matched', 'diff' => 'Difference', 'nogrn' => 'No GRN'];
    foreach ($rows as $r) fputcsv($o, [$r['tax_invoice_no'], $r['bill_no'], $r['invoice_date'], $r['delivery_date'], $r['purchaser_name'], $r['batch_ref'],
        $r['total_supply'], $r['vat_rate'], $r['vat_amount'], $r['total_amount'],
        $r['grn_nos'], $r['grn_date'], $r['grn_value'], $r['grn_supply'], $r['grn_vat'], $r['grn_total'], $r['diff'], $st[$r['status']]]);
    fputcsv($o, ['TOTAL', '', '', '', '', '', round($tot['supply'], 2), '', round($tot['vat'], 2), round($tot['total'], 2),
                 '', '', round($tot['grn'], 2), round($tot['grn_supply'], 2), round($tot['grn_vat'], 2), round($tot['grn_total'], 2), round($tot['diff'], 2), '']);
    fclose($o); exit;
}

// ── AJAX: which tax invoice numbers are already uploaded ───
if ($action === 'check_dups') {
    $nos = json_decode($_POST['nos'] ?? '[]', true) ?: [];
    $found = [];
    foreach (array_chunk(array_slice($nos, 0, 5000), 400) as $chunk) {
        $in = implode(',', array_map(function ($c) use ($conn) { return "'" . mysqli_real_escape_string($conn, (string)$c) . "'"; }, $chunk));
        $q = mysqli_query($conn, "SELECT t.tax_invoice_no, b.batch_ref FROM sampath_tax_invoices t JOIN sampath_tax_inv_batches b ON b.id=t.batch_id WHERE t.tax_invoice_no IN ($in)");
        if ($q) while ($r = mysqli_fetch_assoc($q)) $found[$r['tax_invoice_no']] = $r['batch_ref'];
    }
    tip_json(['ok' => true, 'dups' => $found]);
}

// ── AJAX: Gemini AI read of one page image (scanned PDFs) ──
if ($action === 'ai_page') {
    $img = (string)($_POST['image'] ?? '');
    if (strpos($img, 'base64,') !== false) $img = substr($img, strpos($img, 'base64,') + 7);
    if ($img === '' || strlen($img) > 8000000) tip_json(['ok' => false, 'error' => 'No page image']);
    $kr = mysqli_query($conn, "SELECT `key`,`value` FROM ai_settings WHERE `key` IN ('gemini_api_key','gemini_model')");
    $cfg = [];
    if ($kr) while ($r = mysqli_fetch_assoc($kr)) $cfg[$r['key']] = trim((string)$r['value']);
    $key = $cfg['gemini_api_key'] ?? '';
    if ($key === '') tip_json(['ok' => false, 'error' => 'Gemini API key not set (AI Settings page)']);
    $model = $cfg['gemini_model'] ?? '' ?: 'gemini-2.5-flash';
    $prompt = "This is one page of a Sri Lankan supplier PDF that mixes documents. Classify it and read it.\n"
        . "doc_type: \"TAX_INVOICE\" if the page has the heading '** TAX INVOICE **'; \"CONTINUATION\" if it has no heading but shows 'Tax Invoice No.' "
        . "in the top header (a later page of a tax invoice); \"OTHER\" for anything else (Bill Statement, credit note, etc.).\n"
        . "Return JSON only: {\"doc_type\":\"\",\"tax_invoice_no\":\"\",\"invoice_date\":\"MM/DD/YYYY\",\"purchaser_name\":\"\",\"supplier_name\":\"\","
        . "\"total_supply\":null,\"vat_rate\":null,\"vat_amount\":null,\"total_amount\":null}. "
        . "total_supply = 'Total Value of Supply', vat_amount = 'VAT Amount', total_amount = 'Total Amount/consideration including VAT'. "
        . "Numbers without commas; null when not on this page. Copy the Tax Invoice No exactly.";
    $payload = json_encode([
        'contents' => [['parts' => [['text' => $prompt], ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => $img]]]]],
        'generationConfig' => ['temperature' => 0, 'responseMimeType' => 'application/json', 'thinkingConfig' => ['thinkingBudget' => 0]],
    ]);
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($key));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $resp = curl_exec($ch); $http = curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
    if ($resp === false || $http !== 200) tip_json(['ok' => false, 'error' => 'Gemini HTTP ' . $http . ' ' . ($cerr ?: substr((string)$resp, 0, 200))]);
    $j = json_decode($resp, true); $txt = '';
    foreach (($j['candidates'][0]['content']['parts'] ?? []) as $p) if (isset($p['text'])) $txt .= $p['text'];
    $txt = trim(preg_replace('/^```(?:json)?|```$/m', '', $txt));
    $data = json_decode($txt, true);
    if (!is_array($data)) tip_json(['ok' => false, 'error' => 'AI reply was not JSON']);
    tip_json(['ok' => true, 'data' => $data]);
}

// ── AJAX: save the uploaded tax-invoice set ─────────────────
if ($action === 'upload') {
    if (empty($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
        $err = $_FILES['pdf']['error'] ?? -1;
        tip_json(['ok' => false, 'error' => $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
            ? 'PDF is larger than the server upload limit (' . ini_get('upload_max_filesize') . ')' : 'PDF upload failed (code ' . $err . ')']);
    }
    $tmp = $_FILES['pdf']['tmp_name'];
    $fh = fopen($tmp, 'rb'); $magic = fread($fh, 5); fclose($fh);
    if ($magic !== '%PDF-') tip_json(['ok' => false, 'error' => 'File is not a PDF']);
    $invs = json_decode($_POST['invoices'] ?? '[]', true);
    if (!is_array($invs) || !$invs) tip_json(['ok' => false, 'error' => 'No tax invoices in this upload']);
    $deliv = tip_date($_POST['delivery_date'] ?? '');
    $orig  = substr(basename((string)($_POST['original_name'] ?? $_FILES['pdf']['name'])), 0, 250);
    $srcPages = (int)($_POST['source_pages'] ?? 0);

    // validate + drop duplicates
    $clean = []; $seen = []; $dups = [];
    foreach ($invs as $iv) {
        $no = trim((string)($iv['tax_invoice_no'] ?? ''));
        if ($no === '' || !preg_match('~^[A-Za-z0-9_\-/]{3,100}$~', $no) || isset($seen[$no])) continue;
        $seen[$no] = 1;
        $esc = mysqli_real_escape_string($conn, $no);
        $q = mysqli_query($conn, "SELECT 1 FROM sampath_tax_invoices WHERE tax_invoice_no='$esc' LIMIT 1");
        if ($q && mysqli_num_rows($q)) { $dups[] = $no; continue; }
        $clean[] = $iv;
    }
    if (!$clean) tip_json(['ok' => false, 'error' => 'All tax invoices in this file are already uploaded', 'dups' => $dups]);

    if (!is_dir($TIP_DIR)) @mkdir($TIP_DIR, 0755, true);
    if (!is_file($TIP_DIR . '.htaccess')) @file_put_contents($TIP_DIR . '.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
    $ref = 'TIV-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 4);
    $stored = $ref . '.pdf';
    if (!move_uploaded_file($tmp, $TIP_DIR . $stored)) tip_json(['ok' => false, 'error' => 'Could not save the PDF on the server (check uploads folder permission)']);

    $size = (int)filesize($TIP_DIR . $stored);
    $invPages = (int)($_POST['invoice_pages'] ?? 0);
    $st = mysqli_prepare($conn, "INSERT INTO sampath_tax_inv_batches (batch_ref, delivery_date, original_file, stored_file, file_size, source_pages, invoice_pages, skipped_dup, uploaded_by)
                                 VALUES (?,?,?,?,?,?,?,?,?)");
    $nd = count($dups);
    mysqli_stmt_bind_param($st, 'ssssiiiis', $ref, $deliv, $orig, $stored, $size, $srcPages, $invPages, $nd, $TIP_USER);
    if (!mysqli_stmt_execute($st)) { @unlink($TIP_DIR . $stored); tip_json(['ok' => false, 'error' => 'DB error: ' . mysqli_error($conn)]); }
    $bid = mysqli_insert_id($conn);

    $ins = mysqli_prepare($conn, "INSERT IGNORE INTO sampath_tax_invoices
        (batch_id, tax_invoice_no, bill_no, invoice_date, supply_date, supplier_name, supplier_tin, purchaser_name, purchaser_tin, place_of_supply,
         total_supply, vat_rate, vat_amount, total_amount, page_from, page_to, source_pages, parse_source)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $saved = 0;
    foreach ($clean as $iv) {
        $no   = trim($iv['tax_invoice_no']);
        $bill = tip_bill_no($no);
        $idt  = tip_date($iv['invoice_date'] ?? '');
        $sdt  = tip_date($iv['supply_date'] ?? '');
        $sn   = substr(trim((string)($iv['supplier_name'] ?? '')), 0, 250);
        $stin = substr(trim((string)($iv['supplier_tin'] ?? '')), 0, 50);
        $pn   = substr(trim((string)($iv['purchaser_name'] ?? '')), 0, 250);
        $ptin = substr(trim((string)($iv['purchaser_tin'] ?? '')), 0, 50);
        $pos  = substr(trim((string)($iv['place_of_supply'] ?? '')), 0, 150);
        $sup  = round((float)($iv['total_supply'] ?? 0), 2);
        $rate = (float)($iv['vat_rate'] ?? 0) ?: 18;
        $vat  = round((float)($iv['vat_amount'] ?? 0), 2);
        $tot  = round((float)($iv['total_amount'] ?? 0), 2);
        if ($tot == 0 && $sup) $tot = round($sup + $vat, 2);
        $pf   = max(1, (int)($iv['page_from'] ?? 1));
        $pt   = max($pf, (int)($iv['page_to'] ?? $pf));
        $sp   = substr(implode(',', array_map('intval', (array)($iv['pages'] ?? []))), 0, 250);
        $src  = ($iv['source'] ?? '') === 'ai' ? 'ai' : 'text';
        mysqli_stmt_bind_param($ins, 'isssssssssddddiiss', $bid, $no, $bill, $idt, $sdt, $sn, $stin, $pn, $ptin, $pos, $sup, $rate, $vat, $tot, $pf, $pt, $sp, $src);
        if (mysqli_stmt_execute($ins) && mysqli_stmt_affected_rows($ins) > 0) $saved++;
    }
    tip_recalc_batch($conn, $bid);
    tip_json(['ok' => true, 'batch_id' => $bid, 'batch_ref' => $ref, 'saved' => $saved, 'dups' => $dups]);
}

// ── POST actions from the lists ─────────────────────────────
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    if ($action === 'delete_batches') {
        $n = 0;
        foreach ((array)($_POST['ids'] ?? []) as $id) if (tip_delete_batch($conn, $TIP_DIR, $id)) $n++;
        $_SESSION['tip_flash'] = $n . ' upload set(s) deleted.';
    } elseif ($action === 'delete_invoice') {
        $id = (int)($_POST['id'] ?? 0);
        $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT batch_id FROM sampath_tax_invoices WHERE id=$id"));
        if ($r) {
            mysqli_query($conn, "DELETE FROM sampath_tax_invoices WHERE id=$id");
            tip_recalc_batch($conn, $r['batch_id']);
            $_SESSION['tip_flash'] = 'Tax invoice removed.';
        }
    } elseif ($action === 'set_delivery') {
        $bid = (int)($_POST['id'] ?? 0);
        $d = tip_date($_POST['delivery_date'] ?? '');
        mysqli_query($conn, "UPDATE sampath_tax_inv_batches SET delivery_date=" . ($d ? "'$d'" : 'NULL') . " WHERE id=$bid");
        $_SESSION['tip_flash'] = 'Delivery date updated.';
    }
    $back = $_POST['back'] ?? 'sampath_tax_invoice_upload.php?tab=sets';
    if (!preg_match('~^sampath_tax_invoice_upload\.php(\?[^\r\n]*)?$~', $back)) $back = 'sampath_tax_invoice_upload.php?tab=sets';
    header('Location: ' . $back); exit;
}
if (!empty($_SESSION['tip_flash'])) { $flash = $_SESSION['tip_flash']; unset($_SESSION['tip_flash']); }

$tab = $_GET['tab'] ?? 'upload';
if (!in_array($tab, ['upload', 'sets', 'report'], true)) $tab = 'upload';
$SELF = 'sampath_tax_invoice_upload.php';

include 'header.php';
?>
<style>
*{box-sizing:border-box;}
:root{--ink:#0f172a;--muted:#64748b;--border:#e2e8f0;--bg:#f8fafc;--accent:#0ea5e9;--accent-dark:#0284c7;--success:#10b981;--warn:#f59e0b;--danger:#ef4444;--radius:10px;--shadow:0 2px 12px rgba(15,23,42,.07);}
.tip-wrap{font-family:'Segoe UI',system-ui,sans-serif;color:var(--ink);}
.tip-title{font-size:22px;font-weight:800;margin:0 0 3px;}
.tip-sub{font-size:13px;color:var(--muted);margin:0 0 16px;}
.tip-nav{display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap;}
.tip-nav a{display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;color:var(--muted);background:#f1f5f9;border:1px solid var(--border);}
.tip-nav a:hover{background:#e2e8f0;color:var(--ink);}
.tip-nav a.active{background:var(--accent);color:#fff;border-color:var(--accent);}
.tip-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);margin-bottom:20px;overflow:hidden;}
.tip-card-h{display:flex;align-items:center;gap:10px;padding:13px 18px;border-bottom:1px solid var(--border);background:#f1f5f9;font-size:14px;font-weight:700;flex-wrap:wrap;}
.tip-card-b{padding:18px;}
.tip-alert{padding:11px 16px;border-radius:8px;font-size:13px;margin-bottom:14px;}
.tip-ok{background:#dcfce7;border:1px solid #bbf7d0;color:#166534;}
.tip-err{background:#fee2e2;border:1px solid #fecaca;color:#991b1b;}
.tip-info{background:#e0f2fe;border:1px solid #bae6fd;color:#075985;}
.tip-warn{background:#fef3c7;border:1px solid #fde68a;color:#92400e;}
.btn{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;font-family:inherit;white-space:nowrap;}
.btn:disabled{opacity:.5;cursor:not-allowed;}
.btn-sm{padding:5px 11px;font-size:12px;}
.btn-primary{background:var(--accent);color:#fff;}.btn-primary:hover{background:var(--accent-dark);}
.btn-success{background:var(--success);color:#fff;}.btn-success:hover{background:#059669;}
.btn-ghost{background:#f1f5f9;color:var(--ink);border:1px solid var(--border);}.btn-ghost:hover{background:#e2e8f0;}
.btn-danger{background:#fee2e2;color:var(--danger);border:1px solid #fecaca;}.btn-danger:hover{background:var(--danger);color:#fff;}
.tip-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;align-items:end;}
.tip-f label{display:block;font-size:11.5px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.3px;margin-bottom:5px;}
.tip-f input,.tip-f select{width:100%;padding:9px 11px;border:1.5px solid var(--border);border-radius:8px;font-size:13px;font-family:inherit;background:#fff;}
.tip-f input:focus,.tip-f select:focus{outline:none;border-color:var(--accent);}
.tip-drop{border:2px dashed #94a3b8;border-radius:12px;padding:30px;text-align:center;background:#f8fafc;cursor:pointer;transition:all .15s;}
.tip-drop:hover,.tip-drop.over{border-color:var(--accent);background:#f0f9ff;}
.tip-drop i{font-size:34px;color:var(--accent);}
.tip-drop .t{font-weight:700;margin-top:8px;}
.tip-drop .s{font-size:12px;color:var(--muted);margin-top:4px;}
.tip-prog{height:8px;background:#e2e8f0;border-radius:6px;overflow:hidden;margin:12px 0 6px;}
.tip-prog div{height:100%;width:0;background:linear-gradient(90deg,#0ea5e9,#10b981);transition:width .2s;}
.tip-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px;}
.tip-stat{background:#fff;border:1px solid var(--border);border-radius:10px;padding:12px 14px;box-shadow:var(--shadow);}
.tip-stat .l{font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase;letter-spacing:.3px;}
.tip-stat .v{font-size:18px;font-weight:800;margin-top:3px;font-variant-numeric:tabular-nums;}
.tip-scroll{overflow:auto;max-height:70vh;}
.tt{width:100%;border-collapse:collapse;font-size:12.5px;}
.tt th{position:sticky;top:0;z-index:1;padding:9px 10px;background:#f1f5f9;text-align:left;font-size:10.5px;text-transform:uppercase;letter-spacing:.3px;color:var(--muted);font-weight:700;white-space:nowrap;border-bottom:1px solid var(--border);}
.tt td{padding:8px 10px;border-top:1px solid #f1f5f9;white-space:nowrap;}
.tt tr:hover td{background:#f8fafc;}
.tt .r{text-align:right;font-variant-numeric:tabular-nums;}
.tt tfoot td{font-weight:800;background:#f8fafc;border-top:2px solid var(--border);}
.tt th.grn,.tt td.grn{background:#f0fdf4;}
.tt tr:hover td.grn{background:#dcfce7;}
.tt tr.dup td{background:#fff7ed;color:#9a3412;}
.tt tr.bad td{background:#fef2f2;}
.bd{display:inline-block;padding:2px 9px;border-radius:10px;font-size:10.5px;font-weight:700;white-space:nowrap;}
.bd-g{background:#dcfce7;color:#166534;}.bd-r{background:#fee2e2;color:#991b1b;}.bd-a{background:#fef3c7;color:#92400e;}.bd-b{background:#dbeafe;color:#1e40af;}.bd-p{background:#ede9fe;color:#6d28d9;}
.neg{color:#dc2626;}.pos{color:#059669;}
.tip-muted{color:var(--muted);font-size:12px;}
.tip-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center;z-index:9999;}
.tip-modal.show{display:flex;}
.tip-modal .box{background:#fff;border-radius:12px;padding:20px;width:340px;max-width:92vw;box-shadow:0 20px 50px rgba(0,0,0,.25);}
</style>

<div class="tip-wrap">
    <h1 class="tip-title"><i class="fa-solid fa-file-invoice-dollar" style="color:var(--accent)"></i> Sampath Tax Invoice Upload</h1>
    <p class="tip-sub">Upload LeverEDGE bill print PDFs. Only <b>TAX INVOICE</b> pages are kept and uploaded, Bill Statements are skipped. Each tax invoice is linked to its GRN.</p>

    <div class="tip-nav">
        <a href="<?= $SELF ?>?tab=upload" class="<?= $tab === 'upload' ? 'active' : '' ?>"><i class="fa-solid fa-cloud-arrow-up"></i> Upload</a>
        <a href="<?= $SELF ?>?tab=sets"   class="<?= $tab === 'sets' ? 'active' : '' ?>"><i class="fa-solid fa-layer-group"></i> Uploaded Sets</a>
        <a href="<?= $SELF ?>?tab=report" class="<?= $tab === 'report' ? 'active' : '' ?>"><i class="fa-solid fa-table-list"></i> Tax Invoice Report</a>
    </div>

    <?php if ($flash): ?><div class="tip-alert tip-ok"><i class="fa-solid fa-circle-check"></i> <?= tip_h($flash) ?></div><?php endif; ?>

<?php if ($tab === 'upload'): ?>
    <div class="tip-card">
        <div class="tip-card-h"><i class="fa-solid fa-file-pdf" style="color:#dc2626"></i> 1. Choose PDF and delivery date</div>
        <div class="tip-card-b">
            <div class="tip-grid" style="margin-bottom:16px">
                <div class="tip-f">
                    <label>Delivery Date (optional)</label>
                    <input type="date" id="tipDelivery">
                </div>
                <div class="tip-f">
                    <label style="text-transform:none;font-weight:600;font-size:12.5px;color:var(--ink)">
                        <input type="checkbox" id="tipForceAi" style="width:auto;vertical-align:middle"> Read every page with Gemini AI (slow – only if text reading fails)
                    </label>
                </div>
            </div>
            <div class="tip-drop" id="tipDrop">
                <i class="fa-solid fa-file-arrow-up"></i>
                <div class="t">Drop the bill print PDF here or click to choose</div>
                <div class="s">Tax Invoice pages are read automatically. Pages without text (scanned) are read with Gemini AI.</div>
                <input type="file" id="tipFile" accept="application/pdf,.pdf" style="display:none">
            </div>
            <div id="tipProgWrap" style="display:none">
                <div class="tip-prog"><div id="tipProg"></div></div>
                <div class="tip-muted" id="tipProgTxt"></div>
            </div>
            <div id="tipMsg" style="margin-top:12px"></div>
        </div>
    </div>

    <div class="tip-card" id="tipPreviewCard" style="display:none">
        <div class="tip-card-h">
            <i class="fa-solid fa-magnifying-glass"></i> 2. Check the tax invoices found
            <span style="margin-left:auto;display:flex;gap:8px">
                <button class="btn btn-ghost btn-sm" type="button" onclick="tipReset()"><i class="fa-solid fa-rotate-left"></i> Clear</button>
                <button class="btn btn-success" type="button" id="tipUploadBtn"><i class="fa-solid fa-upload"></i> Upload Tax Invoice Set</button>
            </span>
        </div>
        <div class="tip-card-b" style="padding-bottom:0">
            <div class="tip-stats" id="tipStats"></div>
        </div>
        <div class="tip-scroll">
            <table class="tt" id="tipPreview">
                <thead><tr>
                    <th>#</th><th>Tax Invoice No</th><th>Bill No</th><th>Invoice Date</th><th>Purchaser</th><th>PDF Pages</th>
                    <th class="r">Value of Supply</th><th class="r">VAT</th><th class="r">Total incl. VAT</th><th>Read by</th><th>Status</th>
                </tr></thead>
                <tbody></tbody>
                <tfoot></tfoot>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'sets'):
    $sets = [];
    $res = mysqli_query($conn, "SELECT * FROM sampath_tax_inv_batches ORDER BY id DESC LIMIT 1000");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $sets[] = $r;
    // GRN match counts per set
    $allInv = [];
    if ($sets) {
        $q = mysqli_query($conn, "SELECT batch_id, tax_invoice_no, bill_no FROM sampath_tax_invoices");
        if ($q) while ($r = mysqli_fetch_assoc($q)) $allInv[] = $r;
    }
    $gm = tip_grn_map($conn, $allInv);
    $setGrn = [];
    foreach ($allInv as $r) if (isset($gm[$r['tax_invoice_no']])) $setGrn[$r['batch_id']] = ($setGrn[$r['batch_id']] ?? 0) + 1;
    $T = ['inv' => 0, 'sup' => 0, 'vat' => 0, 'tot' => 0];
?>
    <form method="post" id="tipSetsForm" onsubmit="return confirm('Delete the selected upload sets, their tax invoices and PDF files?')">
    <input type="hidden" name="action" value="delete_batches">
    <input type="hidden" name="back" value="<?= $SELF ?>?tab=sets">
    <div class="tip-card">
        <div class="tip-card-h">
            <i class="fa-solid fa-layer-group"></i> Uploaded Tax Invoice Sets <span class="bd bd-b"><?= count($sets) ?></span>
            <span style="margin-left:auto;display:flex;gap:8px;align-items:center">
                <input type="text" id="tipSetSearch" placeholder="Search set / file…" style="padding:7px 11px;border:1.5px solid var(--border);border-radius:8px;font-size:13px">
                <button class="btn btn-danger btn-sm" type="submit" id="tipDelSel" disabled><i class="fa-solid fa-trash"></i> Delete selected</button>
            </span>
        </div>
        <div class="tip-scroll">
        <table class="tt" id="tipSets">
            <thead><tr>
                <th><input type="checkbox" id="tipAll"></th><th>Upload Set</th><th>Uploaded</th><th>Delivery Date</th><th>File</th>
                <th class="r">Pages (src → TI)</th><th class="r">Invoices</th><th class="r">Dup skipped</th><th>GRN linked</th>
                <th class="r">Value of Supply</th><th class="r">VAT</th><th class="r">Total incl. VAT</th><th>By</th><th>Actions</th>
            </tr></thead>
            <tbody>
            <?php if (!$sets): ?>
                <tr><td colspan="14" style="text-align:center;padding:30px;color:var(--muted)">No uploads yet. <a href="<?= $SELF ?>?tab=upload">Upload a PDF</a></td></tr>
            <?php endif; foreach ($sets as $s):
                $T['inv'] += $s['invoice_count']; $T['sup'] += $s['total_supply']; $T['vat'] += $s['total_vat']; $T['tot'] += $s['total_amount'];
                $lk = $setGrn[$s['id']] ?? 0; $n = (int)$s['invoice_count']; ?>
                <tr data-s="<?= tip_h(strtolower($s['batch_ref'] . ' ' . $s['original_file'] . ' ' . $s['delivery_date'])) ?>">
                    <td><input type="checkbox" name="ids[]" value="<?= (int)$s['id'] ?>" class="tipChk"></td>
                    <td><b><?= tip_h($s['batch_ref']) ?></b></td>
                    <td><?= tip_h(date('Y-m-d H:i', strtotime($s['created_at']))) ?></td>
                    <td>
                        <?= $s['delivery_date'] ? tip_h($s['delivery_date']) : '<span class="bd bd-a">No date</span>' ?>
                        <a href="#" class="tip-muted" onclick="tipEditDel(<?= (int)$s['id'] ?>,'<?= tip_h($s['delivery_date']) ?>');return false;" title="Set delivery date"><i class="fa-solid fa-pen"></i></a>
                    </td>
                    <td title="<?= tip_h($s['original_file']) ?>"><?= tip_h(mb_strimwidth((string)$s['original_file'], 0, 38, '…')) ?></td>
                    <td class="r"><?= (int)$s['source_pages'] ?> → <?= (int)$s['invoice_pages'] ?></td>
                    <td class="r"><b><?= $n ?></b></td>
                    <td class="r"><?= (int)$s['skipped_dup'] ?></td>
                    <td><span class="bd <?= $lk === $n && $n ? 'bd-g' : ($lk ? 'bd-a' : 'bd-r') ?>"><?= $lk ?> / <?= $n ?></span></td>
                    <td class="r"><?= tip_n($s['total_supply']) ?></td>
                    <td class="r"><?= tip_n($s['total_vat']) ?></td>
                    <td class="r"><b><?= tip_n($s['total_amount']) ?></b></td>
                    <td><?= tip_h($s['uploaded_by']) ?></td>
                    <td style="display:flex;gap:5px">
                        <a class="btn btn-ghost btn-sm" href="<?= $SELF ?>?tab=report&batch=<?= (int)$s['id'] ?>" title="View invoices"><i class="fa-solid fa-eye"></i></a>
                        <a class="btn btn-ghost btn-sm" href="<?= $SELF ?>?action=pdf&batch=<?= (int)$s['id'] ?>" target="_blank" title="Open tax invoice PDF"><i class="fa-solid fa-file-pdf" style="color:#dc2626"></i></a>
                        <button class="btn btn-danger btn-sm" type="button" title="Delete set" onclick="tipDelOne(<?= (int)$s['id'] ?>)"><i class="fa-solid fa-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($sets): ?>
            <tfoot><tr><td colspan="6">TOTAL</td><td class="r"><?= (int)$T['inv'] ?></td><td></td><td></td>
                <td class="r"><?= tip_n($T['sup']) ?></td><td class="r"><?= tip_n($T['vat']) ?></td><td class="r"><?= tip_n($T['tot']) ?></td><td colspan="2"></td></tr></tfoot>
            <?php endif; ?>
        </table>
        </div>
    </div>
    </form>

    <div class="tip-modal" id="tipDelModal">
        <form method="post" class="box">
            <input type="hidden" name="action" value="set_delivery">
            <input type="hidden" name="back" value="<?= $SELF ?>?tab=sets">
            <input type="hidden" name="id" id="tipDelId">
            <div style="font-weight:800;margin-bottom:10px">Set delivery date</div>
            <div class="tip-f"><input type="date" name="delivery_date" id="tipDelDate"></div>
            <div class="tip-muted" style="margin:6px 0 14px">Leave empty for “no date”.</div>
            <div style="display:flex;gap:8px;justify-content:flex-end">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('tipDelModal').classList.remove('show')">Cancel</button>
                <button class="btn btn-primary btn-sm">Save</button>
            </div>
        </form>
    </div>
    <script>
    (function(){
        var all=document.getElementById('tipAll'), del=document.getElementById('tipDelSel');
        function upd(){ del.disabled=!document.querySelector('.tipChk:checked'); }
        if(all) all.addEventListener('change',function(){ document.querySelectorAll('#tipSets tbody tr').forEach(function(tr){ if(tr.style.display!=='none'){ var c=tr.querySelector('.tipChk'); if(c) c.checked=all.checked; } }); upd(); });
        document.querySelectorAll('.tipChk').forEach(function(c){ c.addEventListener('change',upd); });
        var s=document.getElementById('tipSetSearch');
        if(s) s.addEventListener('input',function(){ var q=s.value.toLowerCase().trim(); document.querySelectorAll('#tipSets tbody tr[data-s]').forEach(function(tr){ tr.style.display=!q||tr.dataset.s.indexOf(q)>-1?'':'none'; }); });
    })();
    function tipDelOne(id){
        if(!confirm('Delete this upload set, its tax invoices and the PDF file?')) return;
        document.querySelectorAll('.tipChk').forEach(function(c){ c.checked = (+c.value===id); });
        var f=document.getElementById('tipSetsForm'); f.onsubmit=null; f.submit();
    }
    function tipEditDel(id,d){ document.getElementById('tipDelId').value=id; document.getElementById('tipDelDate').value=d||''; document.getElementById('tipDelModal').classList.add('show'); }
    </script>

<?php else: /* ── REPORT ── */
    $f = [
        'batch' => (int)($_GET['batch'] ?? 0) ?: '', 'from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? '',
        'dfrom' => $_GET['dfrom'] ?? '', 'dto' => $_GET['dto'] ?? '', 'nodel' => $_GET['nodel'] ?? '',
        'purchaser' => $_GET['purchaser'] ?? '', 'status' => $_GET['status'] ?? '', 'q' => trim($_GET['q'] ?? ''),
    ];
    foreach (['from', 'to', 'dfrom', 'dto'] as $k) if ($f[$k] !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $f[$k])) $f[$k] = '';
    if (!in_array($f['status'], ['', 'matched', 'diff', 'nogrn'], true)) $f['status'] = '';
    [$rows, $tot] = tip_report_rows($conn, $f);
    $purchasers = []; $q = mysqli_query($conn, "SELECT DISTINCT purchaser_name FROM sampath_tax_invoices WHERE purchaser_name<>'' ORDER BY purchaser_name");
    if ($q) while ($r = mysqli_fetch_row($q)) $purchasers[] = $r[0];
    $batches = []; $q = mysqli_query($conn, "SELECT id, batch_ref, delivery_date, invoice_count FROM sampath_tax_inv_batches ORDER BY id DESC LIMIT 500");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $batches[] = $r;
    $qs = http_build_query(array_filter($f, function ($v) { return $v !== ''; }));
    $back = $SELF . '?tab=report' . ($qs ? '&' . $qs : '');
    $stName = ['matched' => ['Matched', 'bd-g'], 'diff' => ['Difference', 'bd-a'], 'nogrn' => ['No GRN', 'bd-r']];
?>
    <div class="tip-card">
        <div class="tip-card-h"><i class="fa-solid fa-filter"></i> Filters</div>
        <div class="tip-card-b">
            <form method="get" class="tip-grid">
                <input type="hidden" name="tab" value="report">
                <div class="tip-f"><label>Invoice date from</label><input type="date" name="from" value="<?= tip_h($f['from']) ?>"></div>
                <div class="tip-f"><label>Invoice date to</label><input type="date" name="to" value="<?= tip_h($f['to']) ?>"></div>
                <div class="tip-f"><label>Delivery date from</label><input type="date" name="dfrom" value="<?= tip_h($f['dfrom']) ?>"></div>
                <div class="tip-f"><label>Delivery date to</label><input type="date" name="dto" value="<?= tip_h($f['dto']) ?>"></div>
                <div class="tip-f"><label>Upload set</label>
                    <select name="batch"><option value="">All sets</option>
                    <?php foreach ($batches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (string)$f['batch'] === (string)$b['id'] ? 'selected' : '' ?>><?= tip_h($b['batch_ref'] . ' (' . ($b['delivery_date'] ?: 'no date') . ', ' . $b['invoice_count'] . ')') ?></option><?php endforeach; ?>
                    </select></div>
                <div class="tip-f"><label>Purchaser</label>
                    <select name="purchaser"><option value="">All purchasers</option>
                    <?php foreach ($purchasers as $p): ?><option <?= $f['purchaser'] === $p ? 'selected' : '' ?>><?= tip_h($p) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="tip-f"><label>GRN status</label>
                    <select name="status">
                        <option value="">All</option>
                        <option value="matched" <?= $f['status'] === 'matched' ? 'selected' : '' ?>>Matched (± 1.00)</option>
                        <option value="diff" <?= $f['status'] === 'diff' ? 'selected' : '' ?>>Difference</option>
                        <option value="nogrn" <?= $f['status'] === 'nogrn' ? 'selected' : '' ?>>No GRN</option>
                    </select></div>
                <div class="tip-f"><label>Search</label><input type="text" name="q" value="<?= tip_h($f['q']) ?>" placeholder="Tax invoice / bill no / purchaser"></div>
                <div class="tip-f"><label style="text-transform:none;font-weight:600;font-size:12.5px;color:var(--ink)"><input type="checkbox" name="nodel" value="1" style="width:auto;vertical-align:middle" <?= $f['nodel'] === '1' ? 'checked' : '' ?>> Only sets with no delivery date</label></div>
                <div style="display:flex;gap:8px">
                    <button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
                    <a class="btn btn-ghost" href="<?= $SELF ?>?tab=report">Reset</a>
                    <a class="btn btn-ghost" href="<?= $SELF ?>?action=export&<?= tip_h($qs) ?>"><i class="fa-solid fa-file-excel" style="color:#16a34a"></i> Excel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="tip-stats">
        <div class="tip-stat"><div class="l">Tax invoices</div><div class="v"><?= (int)$tot['n'] ?></div></div>
        <div class="tip-stat"><div class="l">Total incl. VAT (PDF)</div><div class="v"><?= tip_n($tot['total']) ?></div></div>
        <div class="tip-stat"><div class="l">GRN Total (GRN + VAT)</div><div class="v"><?= tip_n($tot['grn_total']) ?></div></div>
        <div class="tip-stat"><div class="l">Difference</div><div class="v <?= abs($tot['diff']) > 1 ? 'neg' : 'pos' ?>"><?= tip_n($tot['diff']) ?></div></div>
        <div class="tip-stat"><div class="l">Matched / Diff / No GRN</div><div class="v"><span class="pos"><?= $tot['matched'] ?></span> / <span style="color:#d97706"><?= $tot['diff_n'] ?></span> / <span class="neg"><?= $tot['nogrn'] ?></span></div></div>
    </div>

    <div class="tip-card">
        <div class="tip-card-h"><i class="fa-solid fa-table-list"></i> Tax Invoice Report — all details <span class="tip-muted" style="font-weight:500">(GRN Value incl. VAT; Value of Supply = GRN ÷ 1.18; VAT = Supply × 18%)</span>
            <span style="margin-left:auto;display:flex;gap:8px;align-items:center">
                <span class="tip-muted" id="tipGcInfo"></span>
                <button class="btn btn-primary btn-sm" type="button" id="tipGcBulk" onclick="tipGcBulk()"><i class="fa-solid fa-file-arrow-down"></i> Download GRN copies (selected / all with GRN)</button>
            </span></div>
        <div class="tip-scroll">
        <table class="tt">
            <thead><tr>
                <th><input type="checkbox" id="tipGcAll" title="Select all with GRN"></th><th>#</th><th>Tax Invoice No</th><th>Bill No</th><th>Invoice Date</th><th>Delivery Date</th><th>Purchaser</th><th>Upload Set</th>
                <th class="r">Value of Supply</th><th class="r">VAT %</th><th class="r">VAT</th><th class="r">Total incl. VAT</th>
                <th class="grn">GRN No</th><th class="grn">GRN Date</th><th class="r grn">GRN Value</th><th class="r grn">Supply (GRN ÷ 1.18)</th><th class="r grn">GRN VAT</th><th class="r grn">GRN Total</th>
                <th class="r">Difference</th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="21" style="text-align:center;padding:30px;color:var(--muted)">No tax invoices for these filters.</td></tr><?php endif; ?>
            <?php foreach ($rows as $i => $r): $sn = $stName[$r['status']]; ?>
                <tr>
                    <td><?php if ($r['grn_value'] !== null): ?><input type="checkbox" class="tipGcChk" value="<?= (int)$r['id'] ?>"><?php endif; ?></td>
                    <td><?= $i + 1 ?></td>
                    <td><b><?= tip_h($r['tax_invoice_no']) ?></b><?= $r['parse_source'] === 'ai' ? ' <span class="bd bd-p" title="Read by Gemini AI">AI</span>' : '' ?></td>
                    <td><?= tip_h($r['bill_no']) ?></td>
                    <td><?= tip_h($r['invoice_date']) ?></td>
                    <td><?= $r['delivery_date'] ? tip_h($r['delivery_date']) : '<span class="tip-muted">–</span>' ?></td>
                    <td title="<?= tip_h($r['purchaser_name']) ?>"><?= tip_h(mb_strimwidth((string)$r['purchaser_name'], 0, 34, '…')) ?></td>
                    <td><a href="<?= $SELF ?>?tab=report&batch=<?= (int)$r['batch_id'] ?>"><?= tip_h($r['batch_ref']) ?></a></td>
                    <td class="r"><?= tip_n($r['total_supply']) ?></td>
                    <td class="r"><?= rtrim(rtrim(number_format((float)$r['vat_rate'], 2), '0'), '.') ?>%</td>
                    <td class="r"><?= tip_n($r['vat_amount']) ?></td>
                    <td class="r"><b><?= tip_n($r['total_amount']) ?></b></td>
                    <td class="grn" title="<?= tip_h($r['grn_nos'] . ($r['sec_bill'] !== '' ? ' | Secondary bill: ' . $r['sec_bill'] : '')) ?>"><?= $r['grn_nos'] !== '' ? tip_h(mb_strimwidth($r['grn_nos'], 0, 28, '…')) : '<span class="tip-muted">–</span>' ?><?= !empty($r['grn_manual']) ? ' <i class="fa-solid fa-hand-pointer" style="color:#6d28d9;font-size:10px" title="Includes GRN(s) linked manually"></i>' : '' ?></td>
                    <td class="grn"><?= tip_h($r['grn_date']) ?></td>
                    <td class="r grn"><?= $r['grn_value'] !== null ? tip_n($r['grn_value']) : '–' ?></td>
                    <td class="r grn"><?= $r['grn_supply'] !== null ? tip_n($r['grn_supply']) : '–' ?></td>
                    <td class="r grn"><?= $r['grn_vat'] !== null ? tip_n($r['grn_vat']) : '–' ?></td>
                    <td class="r grn"><b><?= $r['grn_total'] !== null ? tip_n($r['grn_total']) : '–' ?></b></td>
                    <td class="r <?= $r['diff'] !== null && abs($r['diff']) > 1 ? 'neg' : '' ?>"><?= $r['diff'] !== null ? tip_n($r['diff']) : '–' ?></td>
                    <td><span class="bd <?= $sn[1] ?>"><?= $sn[0] ?></span></td>
                    <td style="display:flex;gap:4px">
                        <a class="btn btn-ghost btn-sm" target="_blank" title="Open PDF at this invoice" href="<?= $SELF ?>?action=pdf&batch=<?= (int)$r['batch_id'] ?>#page=<?= (int)$r['page_from'] ?>"><i class="fa-solid fa-file-pdf" style="color:#dc2626"></i></a>
                        <?php if ($r['grn_value'] !== null): ?><button type="button" class="btn btn-ghost btn-sm" title="Download GRN adjusted copy (not a tax invoice)" onclick="tipGcOne(<?= (int)$r['id'] ?>)"><i class="fa-solid fa-file-arrow-down" style="color:#0284c7"></i> GRN copy</button><?php endif; ?>
                        <form method="post" onsubmit="return confirm('Remove tax invoice <?= tip_h($r['tax_invoice_no']) ?> from its set?')" style="margin:0">
                            <input type="hidden" name="action" value="delete_invoice"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="back" value="<?= tip_h($back) ?>">
                            <button class="btn btn-danger btn-sm" title="Remove"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
            <tfoot><tr>
                <td colspan="8">TOTAL (<?= (int)$tot['n'] ?>)</td>
                <td class="r"><?= tip_n($tot['supply']) ?></td><td></td><td class="r"><?= tip_n($tot['vat']) ?></td><td class="r"><?= tip_n($tot['total']) ?></td>
                <td class="grn" colspan="2"></td><td class="r grn"><?= tip_n($tot['grn']) ?></td><td class="r grn"><?= tip_n($tot['grn_supply']) ?></td><td class="r grn"><?= tip_n($tot['grn_vat']) ?></td><td class="r grn"><?= tip_n($tot['grn_total']) ?></td>
                <td class="r"><?= tip_n($tot['diff']) ?></td><td colspan="2"></td>
            </tr></tfoot>
            <?php endif; ?>
        </table>
        </div>
    </div>
    <script>
    var TIP_GC = <?php
        $gc = [];
        foreach ($rows as $r) if ($r['grn_value'] !== null) $gc[(int)$r['id']] = [
            'batch' => (int)$r['batch_id'], 'pf' => (int)$r['page_from'], 'pt' => (int)$r['page_to'], 'no' => $r['tax_invoice_no'],
            'rate' => (float)$r['vat_rate'], 'inv_total' => (float)$r['total_amount'], 'grn' => (float)$r['grn_value'], 'grn_supply' => (float)$r['grn_supply'], 'grn_vat' => (float)$r['grn_vat'],
            'grn_total' => (float)$r['grn_total'], 'grn_nos' => $r['grn_nos'], 'grn_date' => (string)$r['grn_date'], 'diff' => (float)$r['diff']];
        echo json_encode($gc, JSON_HEX_TAG | JSON_HEX_AMP);
    ?>;
    </script>
<?php endif; ?>
</div>

<?php if ($tab === 'upload' || $tab === 'report'): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>
<?php if ($tab === 'report'): ?><script src="https://unpkg.com/@pdf-lib/fontkit@1.1.1/dist/fontkit.umd.min.js"></script><?php endif; ?>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
var TIP_SELF = 'sampath_tax_invoice_upload.php';

/* ---- Tax invoice PDF parser ---- */
function tipItemsToText(items) {
    var rows = [];
    items.forEach(function (it) {
        if (!it.str || !it.str.trim()) return;
        var y = it.transform[5], x = it.transform[4], row = null;
        for (var i = 0; i < rows.length; i++) { if (Math.abs(rows[i].y - y) < 3) { row = rows[i]; break; } }
        if (!row) { row = { y: y, parts: [] }; rows.push(row); }
        row.parts.push({ x: x, w: it.width || 0, s: it.str });
    });
    rows.sort(function (a, b) { return b.y - a.y; });
    return rows.map(function (r) {
        r.parts.sort(function (a, b) { return a.x - b.x; });
        var out = '', end = null;
        r.parts.forEach(function (p) {
            if (end !== null) out += (p.x - end > 4) ? '  ' : (p.x - end > 0.5 ? ' ' : '');
            out += p.s; end = p.x + p.w;
        });
        return out.replace(/\s+$/, '');
    }).join('\n');
}
function tipNum(s) { return s ? parseFloat(String(s).replace(/,/g, '')) : null; }
function tipField(text, re) { var m = text.match(re); return m ? m[1].trim() : ''; }
function tipParsePages(pages, aiPages) {
    var invoices = [], cur = null, other = 0, DOC_HDR = /\*\*\s*([A-Za-z][A-Za-z ]+?)\s*\*\*/;
    pages.forEach(function (t, idx) {
        var pageNo = idx + 1, hdr = t.match(DOC_HDR);
        var isTax = hdr && /^TAX\s+INVOICE$/i.test(hdr[1].trim());
        var no = tipField(t, /Tax\s+Invoice\s+No\.?\s*:\s*([A-Za-z0-9_\-\/]+)/i);
        if (isTax) {
            cur = {
                tax_invoice_no: no,
                invoice_date: tipField(t, /Date\s+of\s+Invoice\s*:\s*([0-9]{1,2}\/[0-9]{1,2}\/[0-9]{4})/i),
                supply_date: tipField(t, /Date\s+of\s+Supply\s*:\s*([0-9]{1,2}\/[0-9]{1,2}\/[0-9]{4})/i),
                supplier_name: tipField(t, /Supplier'?s\s+Name\s*:\s*(.+?)(?:\s{2,}|\n|$)/i),
                supplier_tin: tipField(t, /Supplier'?s\s+TIN\s*:\s*([0-9A-Za-z\-]+)/i),
                purchaser_name: tipField(t, /Purchaser'?s\s+Name\s*:\s*(.+?)(?:\s{2,}|\n|$)/i),
                purchaser_tin: tipField(t, /Purchaser'?s\s+TIN\s*:\s*([0-9A-Za-z\-]+)/i),
                place_of_supply: tipField(t, /Place\s+of\s+Supply\s*:\s*(.+?)(?:\s{2,}|\n|$)/i),
                pages: [pageNo], total_supply: null, vat_rate: null, vat_amount: null, total_amount: null,
                source: aiPages && aiPages[pageNo] ? 'ai' : 'text'
            };
            invoices.push(cur);
        } else if (hdr) {
            cur = null;
        } else if (cur && no && no === cur.tax_invoice_no) {
            cur.pages.push(pageNo);
        } else {
            cur = null;
        }
        if (cur) {
            var sup = tipField(t, /Total\s+Value\s+of\s+Supply\s*:?\s*([0-9,]+\.[0-9]{2})/i);
            var vm  = t.match(/VAT\s+Amount[^\n]*?Rate\s*([0-9.]+)\s*%\)?\s*:?\s*([0-9,]+\.[0-9]{2})/i);
            var tot = tipField(t, /Total\s+Amount\s*\/?\s*consideration\s+including\s+VAT\s*:?\s*([0-9,]+\.[0-9]{2})/i);
            if (sup) cur.total_supply = tipNum(sup);
            if (vm) { cur.vat_rate = parseFloat(vm[1]); cur.vat_amount = tipNum(vm[2]); }
            if (tot) cur.total_amount = tipNum(tot);
        } else other++;
    });
    invoices.forEach(function (inv) {
        var m = inv.tax_invoice_no.match(/([0-9]+)$/);
        inv.bill_no = m ? m[1] : inv.tax_invoice_no;
        if (inv.total_amount === null && inv.total_supply !== null && inv.vat_amount !== null) inv.total_amount = Math.round((inv.total_supply + inv.vat_amount) * 100) / 100;
        inv.ok = !!(inv.tax_invoice_no && inv.total_supply !== null && inv.total_amount !== null);
    });
    return { invoices: invoices, otherPages: other, totalPages: pages.length };
}
/* AI JSON -> synthetic page text, so the same parser handles scanned pages */
function tipAiToText(d) {
    if (!d || !d.doc_type) return '** UNKNOWN **';
    var t = String(d.doc_type).toUpperCase(), s = '';
    if (t === 'OTHER') return '** OTHER DOCUMENT **';
    if (t === 'TAX_INVOICE') s += '** TAX INVOICE **\n';
    if (d.tax_invoice_no) s += 'Tax Invoice No. : ' + String(d.tax_invoice_no).replace(/\s+/g, '') + '\n';
    if (d.invoice_date) s += 'Date of Invoice : ' + d.invoice_date + '\n';
    if (d.supplier_name) s += "Supplier's Name : " + d.supplier_name + '\n';
    if (d.purchaser_name) s += "Purchaser's Name : " + d.purchaser_name + '\n';
    var f2 = function (v) { return Number(String(v).replace(/,/g, '')).toFixed(2); };
    if (d.total_supply != null) s += 'Total Value of Supply: ' + f2(d.total_supply) + '\n';
    if (d.vat_amount != null) s += 'VAT Amount (Total Value of Supply @ VAT Rate ' + (d.vat_rate || 18) + '%): ' + f2(d.vat_amount) + '\n';
    if (d.total_amount != null) s += 'Total Amount/consideration including VAT: ' + f2(d.total_amount) + '\n';
    return s;
}

</script>
<?php if ($tab === 'upload'): ?>
<script>
/* ---- UI ---- */
var tipState = null;
function tg(id) { return document.getElementById(id); }
function tipFmt(n) { return n == null ? '–' : Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function tipEsc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
function tipProgSet(p, t) { tg('tipProgWrap').style.display = ''; tg('tipProg').style.width = p + '%'; tg('tipProgTxt').textContent = t; }
function tipMsgSet(cls, html) { tg('tipMsg').innerHTML = html ? '<div class="tip-alert ' + cls + '">' + html + '</div>' : ''; }
function tipReset() { tipState = null; tg('tipPreviewCard').style.display = 'none'; tg('tipProgWrap').style.display = 'none'; tg('tipFile').value = ''; tipMsgSet('', ''); }

(function () {
    var drop = tg('tipDrop'), inp = tg('tipFile');
    drop.addEventListener('click', function () { inp.click(); });
    drop.addEventListener('dragover', function (e) { e.preventDefault(); drop.classList.add('over'); });
    drop.addEventListener('dragleave', function () { drop.classList.remove('over'); });
    drop.addEventListener('drop', function (e) { e.preventDefault(); drop.classList.remove('over'); if (e.dataTransfer.files[0]) tipRead(e.dataTransfer.files[0]); });
    inp.addEventListener('change', function () { if (inp.files[0]) tipRead(inp.files[0]); });
    tg('tipUploadBtn').addEventListener('click', tipUpload);
})();

async function tipAiPage(page) {
    var vp = page.getViewport({ scale: 1.6 }), c = document.createElement('canvas');
    c.width = vp.width; c.height = vp.height;
    await page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
    var fd = new FormData(); fd.append('action', 'ai_page'); fd.append('image', c.toDataURL('image/jpeg', 0.82));
    var r = await fetch(TIP_SELF, { method: 'POST', body: fd, credentials: 'same-origin' });
    var j = await r.json();
    if (!j.ok) throw new Error(j.error || 'AI error');
    return j.data;
}

async function tipRead(file) {
    tipReset();
    if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') { tipMsgSet('tip-err', 'Please choose a PDF file.'); return; }
    try {
        var buf = await file.arrayBuffer();
        tipProgSet(2, 'Opening PDF…');
        var doc = await pdfjsLib.getDocument({ data: buf.slice(0) }).promise;
        var n = doc.numPages, pages = [], aiPages = {}, forceAi = tg('tipForceAi').checked, aiErr = '';
        for (var i = 1; i <= n; i++) {
            var page = await doc.getPage(i);
            var txt = tipItemsToText((await page.getTextContent()).items);
            if (forceAi || txt.replace(/\s/g, '').length < 30) {
                tipProgSet(Math.round(i / n * 90), 'Page ' + i + ' / ' + n + ' – reading with Gemini AI…');
                try { txt = tipAiToText(await tipAiPage(page)); aiPages[i] = 1; }
                catch (e) { aiErr = e.message; txt = '** UNREADABLE **'; }
            } else if (i % 5 === 0 || i === n) tipProgSet(Math.round(i / n * 90), 'Reading page ' + i + ' / ' + n + '…');
            pages.push(txt);
        }
        var res = tipParsePages(pages, aiPages);
        if (!res.invoices.length) {
            tipMsgSet('tip-err', '<b>No TAX INVOICE pages found</b> in this PDF (' + n + ' pages). Only tax invoice PDF sets can be uploaded.' + (aiErr ? '<br>AI: ' + tipEsc(aiErr) : ''));
            tg('tipProgWrap').style.display = 'none'; return;
        }
        tipProgSet(94, 'Checking for tax invoices already uploaded…');
        var fd = new FormData(); fd.append('action', 'check_dups'); fd.append('nos', JSON.stringify(res.invoices.map(function (v) { return v.tax_invoice_no; })));
        var dj = await (await fetch(TIP_SELF, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
        var dups = (dj && dj.dups) || {}, seen = {};
        res.invoices.forEach(function (v) {
            v.dup = dups[v.tax_invoice_no] || (seen[v.tax_invoice_no] ? 'this file' : '');
            seen[v.tax_invoice_no] = 1;
            v.vat_warn = v.ok && v.vat_amount != null && Math.abs(v.total_supply + v.vat_amount - v.total_amount) > 0.05;
        });
        tipState = { file: file, buf: buf, res: res, aiErr: aiErr };
        tipProgSet(100, 'Done – ' + res.invoices.length + ' tax invoice(s) on ' + res.invoices.reduce(function (a, v) { return a + v.pages.length; }, 0) + ' page(s); ' + res.otherPages + ' other page(s) skipped.');
        tipRender();
    } catch (e) {
        tipMsgSet('tip-err', 'Could not read the PDF: ' + tipEsc(e.message)); tg('tipProgWrap').style.display = 'none';
    }
}

function tipRender() {
    var res = tipState.res, tb = '', up = 0, sup = 0, vat = 0, tot = 0, upPages = 0, bad = 0, dup = 0;
    res.invoices.forEach(function (v, i) {
        var st, cls = '';
        if (v.dup) { st = '<span class="bd bd-a">Already uploaded (' + tipEsc(v.dup) + ')</span>'; cls = 'dup'; dup++; }
        else if (!v.ok) { st = '<span class="bd bd-r">Totals not found – skipped</span>'; cls = 'bad'; bad++; }
        else { st = '<span class="bd bd-g">Ready</span>' + (v.vat_warn ? ' <span class="bd bd-a" title="Supply + VAT ≠ Total">check total</span>' : ''); up++; sup += v.total_supply; vat += v.vat_amount || 0; tot += v.total_amount; upPages += v.pages.length; }
        tb += '<tr class="' + cls + '"><td>' + (i + 1) + '</td><td><b>' + tipEsc(v.tax_invoice_no) + '</b></td><td>' + tipEsc(v.bill_no) + '</td><td>' + tipEsc(v.invoice_date) +
            '</td><td>' + tipEsc(v.purchaser_name) + '</td><td>' + v.pages[0] + (v.pages.length > 1 ? '–' + v.pages[v.pages.length - 1] : '') + ' (' + v.pages.length + ')' +
            '</td><td class="r">' + tipFmt(v.total_supply) + '</td><td class="r">' + tipFmt(v.vat_amount) + (v.vat_rate ? ' <span class="tip-muted">@' + v.vat_rate + '%</span>' : '') +
            '</td><td class="r"><b>' + tipFmt(v.total_amount) + '</b></td><td>' + (v.source === 'ai' ? '<span class="bd bd-p">Gemini AI</span>' : '<span class="bd bd-b">PDF text</span>') + '</td><td>' + st + '</td></tr>';
    });
    tg('tipPreview').querySelector('tbody').innerHTML = tb;
    tg('tipPreview').querySelector('tfoot').innerHTML = '<tr><td colspan="6">TO UPLOAD (' + up + ')</td><td class="r">' + tipFmt(sup) + '</td><td class="r">' + tipFmt(vat) + '</td><td class="r">' + tipFmt(tot) + '</td><td colspan="2"></td></tr>';
    tg('tipStats').innerHTML =
        '<div class="tip-stat"><div class="l">PDF pages</div><div class="v">' + res.totalPages + '</div></div>' +
        '<div class="tip-stat"><div class="l">Tax invoice pages</div><div class="v">' + (res.totalPages - res.otherPages) + '</div></div>' +
        '<div class="tip-stat"><div class="l">Skipped (Bill Statement etc.)</div><div class="v">' + res.otherPages + '</div></div>' +
        '<div class="tip-stat"><div class="l">Invoices to upload</div><div class="v pos">' + up + '</div></div>' +
        '<div class="tip-stat"><div class="l">Duplicates / unreadable</div><div class="v ' + (dup + bad ? 'neg' : '') + '">' + dup + ' / ' + bad + '</div></div>' +
        '<div class="tip-stat"><div class="l">Total incl. VAT</div><div class="v">' + tipFmt(tot) + '</div></div>';
    tg('tipPreviewCard').style.display = '';
    tg('tipUploadBtn').disabled = up === 0;
    tipMsgSet(up ? 'tip-info' : 'tip-warn', (up ? 'Only the <b>' + upPages + ' tax invoice page(s)</b> of the ' + up + ' new invoice(s) will be uploaded as one PDF set. Click <b>Upload Tax Invoice Set</b>.' : 'Nothing new to upload.') +
        (tipState.aiErr ? '<br>Gemini AI warning: ' + tipEsc(tipState.aiErr) : ''));
}

async function tipUpload() {
    if (!tipState) return;
    var btn = tg('tipUploadBtn'), list = tipState.res.invoices.filter(function (v) { return v.ok && !v.dup; });
    if (!list.length) return;
    btn.disabled = true;
    try {
        tipProgSet(10, 'Building tax-invoice-only PDF…');
        var src = await PDFLib.PDFDocument.load(tipState.buf, { ignoreEncryption: true });
        var out = await PDFLib.PDFDocument.create(), idx = [], pos = 1;
        list.forEach(function (v) {
            v.page_from = pos; v.page_to = pos + v.pages.length - 1; pos += v.pages.length;
            v.pages.forEach(function (p) { idx.push(p - 1); });
        });
        (await out.copyPages(src, idx)).forEach(function (p) { out.addPage(p); });
        var bytes = await out.save();
        tipProgSet(55, 'Uploading ' + (bytes.length / 1048576).toFixed(2) + ' MB…');
        var fd = new FormData();
        fd.append('action', 'upload');
        fd.append('pdf', new Blob([bytes], { type: 'application/pdf' }), 'tax_invoices.pdf');
        fd.append('original_name', tipState.file.name);
        fd.append('source_pages', tipState.res.totalPages);
        fd.append('invoice_pages', idx.length);
        fd.append('delivery_date', tg('tipDelivery').value || '');
        fd.append('invoices', JSON.stringify(list));
        var r = await fetch(TIP_SELF, { method: 'POST', body: fd, credentials: 'same-origin' });
        var j = await r.json();
        if (!j.ok) throw new Error(j.error || 'Upload failed');
        tipProgSet(100, 'Uploaded.');
        tg('tipPreviewCard').style.display = 'none';
        tipMsgSet('tip-ok', '<i class="fa-solid fa-circle-check"></i> Upload set <b>' + tipEsc(j.batch_ref) + '</b> saved – ' + j.saved + ' tax invoice(s).' +
            (j.dups && j.dups.length ? ' ' + j.dups.length + ' duplicate(s) skipped.' : '') +
            ' &nbsp;<a class="btn btn-primary btn-sm" href="' + TIP_SELF + '?tab=report&batch=' + j.batch_id + '">View with GRN</a>' +
            ' <a class="btn btn-ghost btn-sm" href="' + TIP_SELF + '?tab=sets">Uploaded sets</a>');
        tipState = null; tg('tipFile').value = '';
    } catch (e) {
        tipMsgSet('tip-err', 'Upload failed: ' + tipEsc(e.message)); btn.disabled = false;
    }
}
</script>
<?php endif; ?>

<?php if ($tab === 'report'): ?>
<script>
/* ---- GRN adjusted copy: heading "GRN ADJUSTED COPY - NOT A TAX INVOICE", watermark + stamp on every page, totals replaced with GRN figures (labelled as per GRN) ---- */
function tipWords(amount) {
    var ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    var tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    function h(n) {
        var w = [];
        if (n >= 100) { w.push(ones[Math.floor(n / 100)] + ' Hundred'); n %= 100; }
        if (n >= 20) { w.push(tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '')); }
        else if (n > 0) w.push(ones[n]);
        return w.join(' ');
    }
    function big(n) {
        if (n === 0) return 'Zero';
        var parts = [], units = [[1e9, 'Billion'], [1e6, 'Million'], [1e3, 'Thousand']];
        units.forEach(function (u) { if (n >= u[0]) { parts.push(h(Math.floor(n / u[0])) + ' ' + u[1]); n %= u[0]; } });
        if (n > 0) parts.push(h(n));
        return parts.join(' ');
    }
    var c = Math.round(Math.abs(amount) * 100), r = Math.floor(c / 100), ct = c % 100;
    return big(r) + (ct ? ' and ' + h(ct) + ' Cents' : '') + ' Only.';
}
function tipF2(n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
var tipGcCache = {}, tipGcFontBytes = null;
async function tipGcSet(batch) {
    if (!tipGcCache[batch]) {
        var buf = await (await fetch(TIP_SELF + '?action=pdf&batch=' + batch, { credentials: 'same-origin' })).arrayBuffer();
        tipGcCache[batch] = { buf: buf, js: await pdfjsLib.getDocument({ data: buf.slice(0) }).promise, lib: await PDFLib.PDFDocument.load(buf, { ignoreEncryption: true }) };
    }
    return tipGcCache[batch];
}
async function tipGcAppend(out, fonts, d) {
    var set = await tipGcSet(d.batch), rgb = PDFLib.rgb, red = rgb(0.80, 0.07, 0.07), ink = rgb(0, 0, 0), white = rgb(1, 1, 1);
    var idx = []; for (var p = d.pf; p <= d.pt; p++) idx.push(p - 1);
    var pages = await out.copyPages(set.lib, idx);
    var rate = d.rate || 18, rs = (Math.round(rate * 100) / 100) + '%';

    // text items of a source page (PDF.js), positions in PDF points
    async function itemsOf(pageNo) {
        return (await (await set.js.getPage(pageNo)).getTextContent()).items.filter(function (it) { return it.str && it.str.trim(); });
    }
    // white out an item and write new text in the same place / size (size matched to the original glyph width)
    function replace(pg, it, text, opt) {
        opt = opt || {};
        var x = it.transform[4], y = it.transform[5], fsz = Math.hypot(it.transform[0], it.transform[1]) || 9;
        // same face as the original (Arial Narrow -> metric-compatible Liberation Sans Narrow)
        var font = opt.bold ? fonts.nb : fonts.nr;
        var ref = fonts.nr.widthOfTextAtSize(it.str, fsz), scale = ref > 0 ? Math.min(1.1, Math.max(0.85, it.width / ref)) : 1;
        var size = fsz * scale, tw = font.widthOfTextAtSize(text, size);
        if (opt.maxWidth && tw > opt.maxWidth) { size = size * opt.maxWidth / tw; tw = opt.maxWidth; }
        pg.drawRectangle({ x: x - 1.2, y: y - 2.6, width: Math.max(it.width, opt.clearWidth || 0) + 2.4, height: fsz * 1.18, color: white });
        var nx = opt.align === 'right' ? x + it.width - tw : (opt.align === 'center' ? x + it.width / 2 - tw / 2 : x);
        pg.drawText(text, { x: nx, y: y, size: size, font: font, color: opt.color || ink });
    }
    var AMT = /^[0-9,]+\.[0-9]{2}$/;
    function valueOnRow(items, label) {
        var y = label.transform[5], best = null;
        items.forEach(function (it) { if (AMT.test(it.str.trim()) && Math.abs(it.transform[5] - y) < 2 && it.transform[4] > 300) best = it; });
        return best;
    }

    for (var k = 0; k < pages.length; k++) {
        var pg = pages[k], srcNo = d.pf + k, items = await itemsOf(srcNo), w = pg.getWidth(), H = pg.getHeight();
        out.addPage(pg);
        // large diagonal watermark on every page
        pg.drawText('GRN ADJUSTED COPY', { x: w * 0.13, y: H * 0.30, size: 58, font: fonts.b, color: red, opacity: 0.13, rotate: PDFLib.degrees(38) });
        // top stamp
        var t = 'GRN ADJUSTED COPY - NOT THE ORIGINAL TAX INVOICE', fs = 8.5, tw = fonts.b.widthOfTextAtSize(t, fs);
        pg.drawRectangle({ x: w - tw - 18, y: H - 13.5, width: tw + 10, height: 11.5, borderColor: red, borderWidth: 0.8 });
        pg.drawText(t, { x: w - tw - 13, y: H - 10.5, size: fs, font: fonts.b, color: red });
        // heading on the first page
        items.forEach(function (it) {
            if (/\*\*\s*TAX\s+INVOICE\s*\*\*/i.test(it.str)) replace(pg, it, '** GRN ADJUSTED COPY - NOT A TAX INVOICE **', { bold: true, align: 'center', color: red });
        });
        if (k !== pages.length - 1) continue;

        // totals on the last page -> replaced in place with the GRN figures
        var lSup = null, lVat = null, lTot = null, lWords = null;
        items.forEach(function (it) {
            var s = it.str.trim();
            if (/^Total\s+Value\s+of\s+Supply/i.test(s)) lSup = it;
            else if (/^VAT\s+Amount/i.test(s)) lVat = it;
            else if (/^Total\s+Amount\s*\/?\s*consideration/i.test(s)) lTot = it;
            else if (/^Total\s+Amount\s+in\s+Words/i.test(s)) lWords = it;
        });
        var vSup = lSup && valueOnRow(items, lSup), vVat = lVat && valueOnRow(items, lVat), vTot = lTot && valueOnRow(items, lTot);
        if (!(lSup && lVat && lTot && lWords && vSup && vVat && vTot)) throw new Error('Totals not found on the last page of ' + d.no);
        replace(pg, lSup, 'Total Value of Supply (as per GRN: ' + tipF2(d.grn) + ' / ' + (1 + rate / 100).toFixed(2) + '):', { clearWidth: 250 });
        replace(pg, vSup, tipF2(d.grn_supply), { bold: true, align: 'right' });
        replace(pg, lVat, 'VAT Amount (Value of Supply as per GRN @ VAT Rate ' + rs + '):', { clearWidth: 250 });
        replace(pg, vVat, tipF2(d.grn_vat), { bold: true, align: 'right' });
        replace(pg, lTot, 'Total Amount as per GRN including VAT:', { clearWidth: 250 });
        replace(pg, vTot, tipF2(d.grn_total), { bold: true, align: 'right' });
        replace(pg, lWords, 'Total Amount in Words (as per GRN) : ' + tipWords(d.grn_total), { bold: true, clearWidth: 560, maxWidth: w - lWords.transform[4] - 10 });
    }
}
async function tipGcBuild(ids, filename) {
    var btn = document.getElementById('tipGcBulk'), info = document.getElementById('tipGcInfo');
    btn.disabled = true;
    try {
        var out = await PDFLib.PDFDocument.create();
        var fonts = { r: await out.embedFont(PDFLib.StandardFonts.Helvetica), b: await out.embedFont(PDFLib.StandardFonts.HelveticaBold) };
        var fontNote = '';
        try {
            if (typeof fontkit === 'undefined') throw new Error('font helper (fontkit) did not load');
            out.registerFontkit(fontkit);
            if (!tipGcFontBytes) tipGcFontBytes = await Promise.all(['regular', 'bold'].map(function (f) {
                return fetch(TIP_SELF + '?action=font&f=' + f, { credentials: 'same-origin' }).then(function (r) {
                    if (!r.ok) return r.text().then(function (t) { throw new Error(t || ('font HTTP ' + r.status)); });
                    return r.arrayBuffer();
                });
            }));
            fonts.nr = await out.embedFont(tipGcFontBytes[0], { subset: true });
            fonts.nb = await out.embedFont(tipGcFontBytes[1], { subset: true });
        } catch (fe) {
            tipGcFontBytes = null;
            fonts.nr = fonts.r; fonts.nb = fonts.b;           // fall back to the standard font
            fontNote = ' (Narrow font not loaded: ' + fe.message + ' – used standard font)';
        }
        for (var i = 0; i < ids.length; i++) { info.textContent = 'Preparing ' + (i + 1) + ' / ' + ids.length + '…'; await tipGcAppend(out, fonts, TIP_GC[ids[i]]); }
        var bytes = await out.save(), a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' })); a.download = filename;
        document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
        info.textContent = ids.length + ' GRN copy(s) downloaded.' + fontNote;
    } catch (e) { info.textContent = 'Error: ' + e.message; }
    btn.disabled = false;
}
function tipGcOne(id) { tipGcBuild([id], 'GRN_COPY_' + TIP_GC[id].no + '.pdf'); }
function tipGcBulk() {
    var ids = Array.prototype.map.call(document.querySelectorAll('.tipGcChk:checked'), function (c) { return +c.value; });
    if (!ids.length) ids = Array.prototype.map.call(document.querySelectorAll('.tipGcChk'), function (c) { return +c.value; });
    if (!ids.length) { document.getElementById('tipGcInfo').textContent = 'No invoices with GRN in this view.'; return; }
    tipGcBuild(ids, 'GRN_COPIES_' + ids.length + '_' + new Date().toISOString().slice(0, 10) + '.pdf');
}
(function () { var a = document.getElementById('tipGcAll'); if (a) a.addEventListener('change', function () { document.querySelectorAll('.tipGcChk').forEach(function (c) { c.checked = a.checked; }); }); })();
</script>
<?php endif; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>
