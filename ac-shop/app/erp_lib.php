<?php
/* Shared helpers for item types / units, suppliers + GRN, jobs, accounts and petty cash (v5) */

const PAY_METHODS = ['cash' => 'Cash', 'card' => 'Card', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'];
const EXP_METHODS = ['cash' => 'Cash', 'petty_cash' => 'Petty cash', 'bank' => 'Bank transfer', 'card' => 'Card', 'cheque' => 'Cheque'];
const JOB_STATUSES = ['open' => 'Open', 'in_progress' => 'In progress', 'completed' => 'Completed', 'quoted' => 'Quoted', 'billed' => 'Billed', 'cancelled' => 'Cancelled'];

function item_types(): array { static $t = null; return $t ??= rows("SELECT * FROM item_types ORDER BY sort_order, name"); }
function units(): array { static $u = null; return $u ??= rows("SELECT * FROM units ORDER BY id"); }
function item_type_name(?int $id): string { foreach (item_types() as $t) if ((int)$t['id'] === (int)$id) return $t['name']; return ''; }
/** type ids shown in the Spare Parts section (item_types.is_spare) */
function spare_type_ids(): array { return array_map('intval', array_column(array_filter(item_types(), fn($t) => !empty($t['is_spare'])), 'id')); }

/** low-stock alert level of an item: its own "alert qty", or the shop default */
function low_stock_default(): float { return (float)setting('low_stock_default', 2); }
function alert_level(array $it): float { return $it['reorder_level'] !== null && $it['reorder_level'] !== '' ? (float)$it['reorder_level'] : low_stock_default(); }
/** SQL condition for "low stock" (active stock items at/below their alert qty) */
function low_stock_where(string $a = 'i'): string
{
    $d = low_stock_default();
    $a = $a === '' ? '' : "$a.";
    return "{$a}is_active=1 AND {$a}is_service=0 AND {$a}stock_qty <= COALESCE({$a}reorder_level, $d)";
}
function low_stock_count(): int { static $n = null; return $n ??= (int)val("SELECT COUNT(*) FROM items i WHERE " . low_stock_where()); }
/** red = out of stock, amber = at/below alert qty, green = fine */
function stock_badge(array $r): string
{
    if (!empty($r['is_service'])) return '<span class="badge grey">Service</span>';
    $q = (float)$r['stock_qty'];
    $c = $q <= 0 ? 'red' : ($q <= alert_level($r) ? 'amber' : 'green');
    return '<span class="badge ' . $c . '">' . e(qty_unit($q, $r['ushort'] ?? null)) . '</span>';
}

function unit_short(?int $id): string { foreach (units() as $u) if ((int)$u['id'] === (int)$id) return $u['short_name']; return ''; }

/** qty with unit, e.g. "2 pcs", "12.5 m" */
function qty_unit($qty, ?string $unit): string
{
    $q = (float)$qty;
    $s = rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.');
    return $s . ($unit ? ' ' . $unit : '');
}

/** Next running number for a document: prefix from settings + 5 digits */
function next_running_no(string $settingKey, string $default, string $table, string $col): string
{
    $prefix = setting($settingKey, $default);
    $last = val("SELECT $col FROM $table WHERE $col LIKE ? ORDER BY id DESC LIMIT 1", [$prefix . '%']);
    $n = $last ? ((int)preg_replace('/\D/', '', substr($last, strlen($prefix)))) + 1 : 1;
    do { $no = $prefix . str_pad((string)$n, 5, '0', STR_PAD_LEFT); $n++; } while (val("SELECT COUNT(*) FROM $table WHERE $col=?", [$no]));
    return $no;
}

/* --------------------------------------------------------------- suppliers */
/** opening + GRNs − payments (what the shop still owes the supplier) */
function supplier_balance(int $sid): float
{
    $r = row("SELECT s.opening_balance
        + COALESCE((SELECT SUM(total) FROM grns g WHERE g.supplier_id=s.id),0)
        - COALESCE((SELECT SUM(amount) FROM supplier_payments p WHERE p.supplier_id=s.id),0) bal FROM suppliers s WHERE s.id=?", [$sid]);
    return round((float)($r['bal'] ?? 0), 2);
}
function grn_paid(int $grnId): float { return (float)val("SELECT COALESCE(SUM(amount),0) FROM supplier_payments WHERE grn_id=?", [$grnId]); }

/* --------------------------------------------------------------- petty cash */
function petty_cash_balance(): float
{
    return round((float)val("SELECT COALESCE(SUM(CASE WHEN entry_type='in' THEN amount ELSE -amount END),0) FROM petty_cash"), 2);
}

/** Save an expense; paid from petty cash -> also writes the petty cash 'out' entry */
function save_expense(array $d, int $id = 0): int
{
    $vals = [$d['exp_date'], $d['category_id'] ?: null, $d['description'], $d['amount'], $d['method'], $d['reference'] ?? '', $d['job_id'] ?: null, $d['third_party_id'] ?: null];
    if ($id) q("UPDATE expenses SET exp_date=?, category_id=?, description=?, amount=?, method=?, reference=?, job_id=?, third_party_id=? WHERE id=?", [...$vals, $id]);
    else { q("INSERT INTO expenses (exp_date, category_id, description, amount, method, reference, job_id, third_party_id, created_by) VALUES (?,?,?,?,?,?,?,?,?)", [...$vals, user()['id'] ?? null]); $id = (int)db()->lastInsertId(); }
    q("DELETE FROM petty_cash WHERE expense_id=?", [$id]);
    if ($d['method'] === 'petty_cash') {
        q("INSERT INTO petty_cash (entry_date, entry_type, amount, description, expense_id, created_by) VALUES (?,?,?,?,?,?)", [$d['exp_date'], 'out', $d['amount'], $d['description'], $id, user()['id'] ?? null]);
    }
    return $id;
}
function delete_expense(int $id): void
{
    q("DELETE FROM petty_cash WHERE expense_id=?", [$id]);
    q("DELETE FROM expenses WHERE id=?", [$id]);
}

/* --------------------------------------------------------------- jobs */
function job_badge(string $s): string
{
    $c = ['open' => 'blue', 'in_progress' => 'amber', 'completed' => 'green', 'quoted' => 'grey', 'billed' => 'green', 'cancelled' => 'grey'][$s] ?? 'grey';
    return '<span class="badge ' . $c . '">' . e(JOB_STATUSES[$s] ?? ucfirst($s)) . '</span>';
}
/** Open jobs with their items (for "add items from a job" in the invoice / quotation editor) */
function open_jobs_for_editor(int $includeJob = 0): array
{
    $jobs = rows("SELECT j.id, j.job_no, j.title, j.customer_id, c.name cname, c.mobile cmobile, c.address caddress, c.remark cremark, t.name tpname
        FROM jobs j LEFT JOIN customers c ON c.id=j.customer_id LEFT JOIN third_parties t ON t.id=j.third_party_id
        WHERE j.status NOT IN ('billed','cancelled') OR j.id=? ORDER BY j.id DESC LIMIT 200", [$includeJob]);
    if (!$jobs) return [];
    $items = [];
    foreach (rows("SELECT * FROM job_items WHERE job_id IN (" . implode(',', array_map(fn($j) => (int)$j['id'], $jobs)) . ") ORDER BY sort_order, id") as $r) {
        $items[$r['job_id']][] = ['item_id' => (int)$r['item_id'], 'name' => $r['name'], 'description' => (string)$r['description'], 'qty' => (float)$r['qty'], 'unit_price' => (float)$r['unit_price']];
    }
    return array_map(fn($j) => [
        'id' => (int)$j['id'], 'no' => $j['job_no'], 'title' => $j['title'], 'tp' => (string)$j['tpname'],
        'customer' => $j['customer_id'] ? ['id' => (int)$j['customer_id'], 'name' => $j['cname'], 'mobile' => $j['cmobile'], 'address' => $j['caddress'], 'remark' => $j['cremark']] : null,
        'items' => $items[$j['id']] ?? [],
    ], $jobs);
}

/** After an invoice / quotation is saved from a job: link it and move the job on */
function link_job_document(int $jobId, int $docId, string $docType): void
{
    if (!$jobId || !val("SELECT COUNT(*) FROM jobs WHERE id=?", [$jobId])) return;
    q("UPDATE invoices SET job_id=? WHERE id=?", [$jobId, $docId]);
    if ($docType === 'invoice') q("UPDATE jobs SET invoice_id=?, status='billed', updated_at=NOW() WHERE id=?", [$docId, $jobId]);
    else q("UPDATE jobs SET quotation_id=?, status=IF(status IN ('open','in_progress','completed'),'quoted',status), updated_at=NOW() WHERE id=?", [$docId, $jobId]);
}

/** <option> list helper */
function options(array $list, $selected, string $valKey = 'id', string $labelKey = 'name', string $empty = ''): string
{
    $h = $empty !== '' ? '<option value="">' . e($empty) . '</option>' : '';
    foreach ($list as $r) $h .= '<option value="' . e($r[$valKey]) . '"' . ((string)$r[$valKey] === (string)$selected ? ' selected' : '') . '>' . e($r[$labelKey]) . '</option>';
    return $h;
}

/** <option>s for the GRN / job line editors (data-* used by assets/erp.js) */
function item_options_html(bool $stockOnly = false): string
{
    $h = '<option value="">— Select item —</option>';
    $groups = [];
    foreach (rows("SELECT id, item_code, name, cost_price, selling_price, stock_qty, track_serial, type_id, unit_id, is_service FROM items WHERE is_active=1" . ($stockOnly ? " AND is_service=0" : "") . " ORDER BY name") as $i) {
        $groups[item_type_name((int)$i['type_id']) ?: 'Other'][] = $i;
    }
    foreach ($groups as $g => $list) {
        $h .= '<optgroup label="' . e($g) . '">';
        foreach ($list as $i) {
            $h .= '<option value="' . (int)$i['id'] . '" data-oname="' . e($i['name']) . '" data-ocost="' . (float)$i['cost_price'] . '" data-oprice="' . (float)$i['selling_price'] . '" data-ostock="' . (float)$i['stock_qty'] . '" data-ounit="' . e(unit_short((int)$i['unit_id'])) . '" data-oserial="' . ($i['track_serial'] && !$i['is_service'] ? 1 : 0) . '" data-oservice="' . (int)$i['is_service'] . '" data-hint="' . e(($i['is_service'] ? 'Service' : 'Stock ' . qty_unit($i['stock_qty'], unit_short((int)$i['unit_id']))) . ' · ' . number_format((float)($stockOnly ? $i['cost_price'] : $i['selling_price']), 2)) . '">' . e($i['name']) . ($i['item_code'] ? ' (' . e($i['item_code']) . ')' : '') . '</option>';
        }
        $h .= '</optgroup>';
    }
    return $h;
}

function suppliers_list(): array { return rows("SELECT id, name FROM suppliers WHERE is_active=1 ORDER BY name"); }
function third_parties_list(): array { return rows("SELECT id, name FROM third_parties WHERE is_active=1 ORDER BY name"); }

/* ---------------- invoice / quotation types ----------------
   Invoice:   Unit + Service · Unit Only · Service Only · Repair
   Quotation: New AC · Supply Only · Repair · Cleaning
   Each type has a printed title and default terms (Shop Settings → Invoice & quotation types). */
function doc_kinds(string $type): array
{
    return $type === 'quotation' ? [
        'new_ac'      => ['New AC', 'QUOTATION — NEW AIR CONDITIONER'],
        'supply_only' => ['Supply Only', 'QUOTATION — AIR CONDITIONER SUPPLY'],
        'repair'      => ['Repair', 'QUOTATION — REPAIR'],
        'cleaning'    => ['Cleaning / Service', 'QUOTATION — SERVICE & CLEANING'],
    ] : [
        'unit_service' => ['Unit + Service', 'NEW AIR CONDITION INVOICE'],
        'unit_only'    => ['Unit Only', 'AIR CONDITION SUPPLY INVOICE'],
        'service_only' => ['Service Only', 'SERVICE INVOICE'],
        'repair'       => ['Repair', 'REPAIR INVOICE'],
    ];
}
function doc_kind_default(string $type): string { return $type === 'quotation' ? 'new_ac' : 'unit_service'; }
function doc_kind_label(string $type, ?string $k): string { return doc_kinds($type)[$k ?: doc_kind_default($type)][0] ?? ''; }
function doc_kind_title(string $type, ?string $k): string
{
    $k = isset(doc_kinds($type)[$k ?? '']) ? $k : doc_kind_default($type);
    return setting("kind_title_{$type}_{$k}") ?: doc_kinds($type)[$k][1];
}
/** built-in default terms of each type (shops can rewrite them) */
function doc_kind_terms_default(string $type, string $k): string
{
    $q = [
        'new_ac' => "Warranty: {compressor_years} years for the compressor, {pcb_years} years for the PCB / inverter board and {unit_years} year(s) for the full unit.\nPrice includes standard installation. Wall breaking, civil work, electrical wiring, scaffolding and boom trucks are not included.\nThe customer must provide a suitable power supply (230V / 50Hz) close to the unit.\nThis quotation is valid for {validity_days} days.",
        'supply_only' => "Unit supply only. Installation, wiring and fixing are not included.\nWarranty: {compressor_years} years for the compressor, {pcb_years} years for the PCB / inverter board.\nThis quotation is valid for {validity_days} days.",
        'repair' => "Repair work as listed above. Parts replaced carry the warranty stated against each item.\nAny additional fault found during the repair will be informed before work is done.\nThis quotation is valid for {validity_days} days.",
        'cleaning' => "Service / cleaning as listed above.\nIf a water leak occurs within 7 days of the service, it will be repaired free of charge.\nThis quotation is valid for {validity_days} days.",
    ];
    $i = [
        'unit_service' => "Warranty: {compressor_years} years for the compressor, {pcb_years} years for the PCB / inverter board and {unit_years} year(s) for the full unit, from the installation date.\nFree services as listed on this invoice. To keep the warranty, services must be done by {shop}.\nPlease keep this invoice for any warranty claim.",
        'unit_only' => "Unit supplied only. Installation, wiring and fixing are not included.\nWarranty covers the unit as listed on this invoice.\nPlease submit this invoice for any warranty claim.",
        'service_only' => "Thank you for servicing your air conditioner with {shop}.\nIf a water leak occurs within 7 days of the service, it will be repaired free of charge.",
        'repair' => "Warranty for replaced parts is as stated against each item.\nPlease submit this invoice for any warranty claim.\nIf a water leak occurs within 7 days of the repair, it will be repaired free of charge.",
    ];
    return ($type === 'quotation' ? $q : $i)[$k] ?? '';
}
function doc_kind_terms_template(string $type, string $k): string
{
    $t = setting("kind_terms_{$type}_{$k}", "\0");
    return $t === "\0" ? doc_kind_terms_default($type, $k) : $t;
}
/** fill {placeholders} in terms */
function doc_terms_fill(string $text, int $validDays = 0, bool $keepValidity = false): string
{
    $yrs = function (string $re, int $d) {
        foreach (rows("SELECT name, period_count, period_unit FROM warranties") as $w)
            if (preg_match($re, $w['name'])) return $w['period_unit'] === 'years' ? (string)$w['period_count'] : $w['period_count'] . ' ' . $w['period_unit'];
        return (string)$d;
    };
    return strtr($text, [
        '{compressor_years}' => $yrs('/compressor/i', 5), '{pcb_years}' => $yrs('/pcb|inverter|board/i', 2), '{unit_years}' => $yrs('/^(full )?unit|general/i', 1),
        '{validity_days}' => $keepValidity ? '{validity_days}' : (string)($validDays ?: (int)setting('quotation_valid_days', 14)), '{shop}' => setting('shop_name'),
    ]);
}
/** quotation → invoice type */
function doc_kind_convert(?string $k): string { return ['new_ac' => 'unit_service', 'supply_only' => 'unit_only', 'repair' => 'repair', 'cleaning' => 'service_only'][$k ?? ''] ?? 'unit_service'; }
