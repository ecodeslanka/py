<?php
/**
 * Demo shop — a complete, fictional AC business to try every feature:
 * items (AC / spare parts / copper & gas / services), GRNs, suppliers, customers, invoices,
 * quotations, jobs, AC services, warranty claim, expenses, petty cash and low-stock alerts.
 *
 * Load it from Super Admin → Overview → "Demo shop", or on the command line:  php tools/demo.php
 * Logins:  demo / demo123 (shop admin)   ·   kasun / kasun123 (staff, Cashier role)
 * All names, companies and numbers are made up.
 */

const DEMO_ADMIN = ['username' => 'demo', 'password' => 'demo123', 'full_name' => 'Nimal Perera'];
const DEMO_STAFF = ['username' => 'kasun', 'password' => 'kasun123', 'full_name' => 'Kasun Fernando'];

function demo_tenant_id(): int
{
    $id = (int)platform_setting('demo_tenant_id', 0);
    return $id && val("SELECT COUNT(*) FROM tenants WHERE id=?", [$id]) ? $id : 0;
}

/** Remove the old demo shop (if any) and build a fresh one. Returns the new shop id. */
function demo_reset(): int
{
    if ($old = demo_tenant_id()) delete_tenant($old);
    foreach ([DEMO_ADMIN['username'], DEMO_STAFF['username']] as $un) {
        if (val("SELECT COUNT(*) FROM users WHERE username=?", [$un])) throw new RuntimeException("The username \"$un\" is already used by another shop, so the demo shop cannot be created.");
    }
    $prevUser = $_SESSION['user'] ?? null;
    $prevTenant = tenant_id();
    $tid = create_tenant(['name' => 'Cool Breeze Air Conditioning', 'email' => 'info@coolbreeze.example', 'mobile' => '0771234567', 'address' => 'No. 125, Galle Road, Colombo 03'], DEMO_ADMIN, 365, 'active');
    save_platform_setting('demo_tenant_id', $tid);
    q("UPDATE tenants SET status='active', expires_on=? WHERE id=?", [date('Y-m-d', strtotime('+1 year')), $tid]);
    try {
        set_tenant($tid);
        $uid = (int)val("SELECT id FROM users WHERE username=?", [DEMO_ADMIN['username']]);
        $_SESSION['user'] = ['id' => $uid, 'tenant_id' => $tid, 'user_type' => 'admin', 'username' => DEMO_ADMIN['username']];
        db()->beginTransaction();
        demo_fill($tid, $uid);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        $_SESSION['user'] = $prevUser;
        set_tenant($prevTenant);
        throw $e;
    }
    $_SESSION['user'] = $prevUser;
    set_tenant($prevTenant);
    if ($prevUser === null) unset($_SESSION['user']);
    return $tid;
}

function demo_fill(int $tid, int $uid): void
{
    q("INSERT INTO users (tenant_id, user_type, username, full_name, email, description, password_hash) VALUES (?,?,?,?,?,?,?)",
        [$tid, 'staff', DEMO_STAFF['username'], DEMO_STAFF['full_name'], '', 'Sales & billing', password_hash(DEMO_STAFF['password'], PASSWORD_DEFAULT)]);
    $staffId = (int)db()->lastInsertId();
    // sample roles; the demo staff user works as a cashier
    $roleIds = [];
    foreach (['cashier', 'technician', 'store'] as $k) { [$rn, $rd, $rp] = perm_presets()[$k]; q("INSERT INTO roles (name, description, perms) VALUES (?,?,?)", [$rn, $rd, json_encode($rp)]); $roleIds[$k] = (int)db()->lastInsertId(); }
    q("UPDATE users SET role_id=? WHERE id=?", [$roleIds['cashier'], $staffId]);
    foreach ([
        'tagline' => 'Cool comfort, expert care', 'mobile1' => '077 123 4567', 'mobile2' => '071 765 4321', 'landline' => '011 234 5678',
        'whatsapp' => '0771234567', 'website' => 'www.coolbreeze.example', 'address' => 'No. 125, Galle Road, Colombo 03', 'low_stock_default' => '3',
        'invoice_footer' => '<b>Thank you for your business!</b> Goods once sold cannot be returned. Warranty is valid only with this invoice.',
    ] as $k => $v) save_setting($k, $v);

    /* ---------- masters ---------- */
    $W = [];
    foreach ([['Compressor warranty', 'years', 5], ['Unit warranty', 'years', 1], ['Installation warranty', 'months', 6], ['Spare part warranty', 'months', 3]] as [$n, $u, $c]) {
        $W[$n] = (int)val("SELECT id FROM warranties WHERE name=?", [$n]);
        if (!$W[$n]) { q("INSERT INTO warranties (name, description, period_unit, period_count) VALUES (?,?,?,?)", [$n, '', $u, $c]); $W[$n] = (int)db()->lastInsertId(); }
    }
    $W['PCB / Inverter warranty'] = (int)val("SELECT id FROM warranties WHERE name='PCB / Inverter warranty'");
    $T = array_column(rows("SELECT id, name FROM item_types"), 'id', 'name');
    $U = array_column(rows("SELECT id, short_name FROM units"), 'id', 'short_name');
    q("INSERT INTO units (name, short_name, allow_decimal) VALUES ('Kilograms','kg',1)"); $U['kg'] = (int)db()->lastInsertId();
    q("INSERT INTO units (name, short_name, allow_decimal) VALUES ('Jobs','job',0)"); $U['job'] = (int)db()->lastInsertId();
    q("INSERT INTO units (name, short_name, allow_decimal) VALUES ('Rolls','roll',0)"); $U['roll'] = (int)db()->lastInsertId();
    q("INSERT INTO item_types (name, is_service, track_serial, is_spare, sort_order) VALUES ('Copper & Gas',0,0,1,2)"); $T['Copper & Gas'] = (int)db()->lastInsertId();
    q("UPDATE item_types SET is_spare=1 WHERE name='Spare Parts'");

    /* ---------- items ---------- */
    $I = [];
    $item = function ($code, $name, $type, $unit, $cost, $sell, $serial = 0, $warr = [], $svc = [], $desc = '', $alert = null) use (&$I, $T, $U, $W) {
        $isSvc = (int)val("SELECT is_service FROM item_types WHERE id=?", [$T[$type]]);
        q("INSERT INTO items (item_code, name, description, cost_price, selling_price, stock_qty, reorder_level, track_serial, type_id, unit_id, is_service) VALUES (?,?,?,?,?,0,?,?,?,?,?)",
            [$code, $name, $desc, $cost, $sell, $alert, $serial, $T[$type], $U[$unit], $isSvc]);
        $id = (int)db()->lastInsertId();
        foreach ($warr as $w) q("INSERT INTO item_warranties (item_id, warranty_id) VALUES (?,?)", [$id, $W[$w]]);
        foreach ($svc as $m) q("INSERT INTO item_services (item_id, label, after_months, is_free) VALUES (?,?,?,1)", [$id, 'Free service', $m]);
        return $I[$code] = $id;
    };
    $acW = ['Compressor warranty', 'Unit warranty'];
    $invW = ['Compressor warranty', 'Unit warranty', 'PCB / Inverter warranty'];
    $item('INV-12', 'Inverter AC 12000 BTU', 'Air Conditioner', 'pcs', 148000, 185000, 1, $invW, [3, 6, 9, 12], 'R32, energy saving, Wi-Fi ready', 3);
    $item('INV-18', 'Inverter AC 18000 BTU', 'Air Conditioner', 'pcs', 196000, 245000, 1, $invW, [3, 6, 9, 12], '', 2);
    $item('NI-09', 'Non-Inverter AC 9000 BTU', 'Air Conditioner', 'pcs', 92000, 118000, 1, $acW, [3, 6], '', 2);
    $item('CAS-24', 'Cassette AC 24000 BTU', 'Air Conditioner', 'pcs', 298000, 365000, 1, $acW, [3, 6, 9, 12], '', 1);
    $item('CP-1438', 'Copper pipe set 1/4 + 3/8', 'Copper & Gas', 'm', 1250, 1850, 0, [], [], '', 50);
    $item('GAS-R32', 'Refrigerant gas R32', 'Copper & Gas', 'kg', 4200, 6500, 0, [], [], '', 5);
    $item('GAS-410', 'Refrigerant gas R410A', 'Copper & Gas', 'kg', 4800, 7200, 0, [], [], '', 4);
    $item('BRK-01', 'Outdoor wall bracket', 'Spare Parts', 'pcs', 2200, 3500, 0, ['Spare part warranty'], [], '', 8);
    $item('DRN-16', 'Drain pipe 16mm', 'Spare Parts', 'm', 90, 150, 0, [], [], '', 50);
    $item('RMT-U', 'Universal AC remote', 'Spare Parts', 'pcs', 2600, 4500, 0, ['Spare part warranty'], [], '', 5);
    $item('CAP-35', 'Run capacitor 35µF', 'Spare Parts', 'pcs', 950, 1800, 0, ['Spare part warranty'], [], '', 5);
    $item('FAN-IDU', 'Indoor fan motor (split)', 'Spare Parts', 'pcs', 6800, 11500, 0, ['Spare part warranty'], [], '', 3);
    $item('PCB-INV', 'Inverter PCB board (12k/18k)', 'Spare Parts', 'pcs', 18500, 29500, 0, ['Spare part warranty'], [], '', 2);
    $item('FLT-01', 'Air filter mesh (pair)', 'Spare Parts', 'pcs', 450, 950, 0, [], [], '', 10);
    $item('TAPE-PVC', 'PVC insulation tape', 'Spare Parts', 'roll', 180, 350, 0, [], [], '', 20);
    $item('SV-INST', 'Installation (wall split)', 'Service', 'job', 0, 12000, 0, ['Installation warranty']);
    $item('SV-GEN', 'General service', 'Service', 'job', 0, 4500);
    $item('SV-GAS', 'Gas refill & leak test', 'Service', 'job', 0, 8500);
    $item('SV-REP', 'Repair labour', 'Service', 'job', 0, 3500);

    /* ---------- people ---------- */
    $C = [];
    foreach ([
        ['Kamal Jayasinghe', '0772345678', 'Nugegoda'], ['Hotel Seaview Negombo', '0312233445', 'Lewis Place, Negombo'], ['Dr. Sunethra Fernando', '0714567890', 'Rajagiriya'],
        ['Green Leaf Garments (Pvt) Ltd', '0112998877', 'Biyagama EPZ'], ['Ruwan Wickramasinghe', '0759876543', 'Kandy Road, Kadawatha'], ['Nadeesha Silva', '0763456789', 'Dehiwala'],
        ['Saman Kumara', '0701122334', 'Maharagama'], ['Lanka Tea Exports - Office', '0114455667', 'Colombo 02'], ['Chamari Perera', '0778899001', 'Moratuwa'],
        ['Dilan Weerasinghe', '0723344556', 'Battaramulla'], ['Sunrise Dental Clinic', '0112776655', 'Wellawatte'], ['Ishara Bandara', '0745566778', 'Panadura'],
    ] as [$n, $m, $a]) { q("INSERT INTO customers (name, mobile, address) VALUES (?,?,?)", [$n, $m, $a]); $C[$n] = (int)db()->lastInsertId(); }
    $S = [];
    foreach ([['Lanka Cooling Distributors (Pvt) Ltd', 'Mr. Asanka', '0112345000', 250000], ['Metro Copper Traders', 'Mr. Faizal', '0112456111', 0], ['Ceylon Spare Parts Centre', 'Ms. Dilini', '0112567222', 15000]] as [$n, $c, $m, $ob]) {
        q("INSERT INTO suppliers (name, contact_person, mobile, opening_balance, address) VALUES (?,?,?,?,?)", [$n, $c, $m, $ob, 'Colombo']); $S[$n] = (int)db()->lastInsertId();
    }
    $TP = [];
    foreach ([['Skyline Builders (Pvt) Ltd', 'Eng. Pradeep', '0773300111'], ['Green Homes Developers', 'Ms. Hiruni', '0714400222'], ['Orbit Facility Management', 'Mr. Roshan', '0765500333']] as [$n, $c, $m]) {
        q("INSERT INTO third_parties (name, contact_person, mobile) VALUES (?,?,?)", [$n, $c, $m]); $TP[$n] = (int)db()->lastInsertId();
    }

    /* ---------- GRNs ---------- */
    $grn = function ($sup, $date, $lines, $pay = 0, $ref = '') use (&$I, $S, $uid) {
        $no = next_running_no('grn_prefix', 'GRN-', 'grns', 'grn_no');
        $sub = 0; foreach ($lines as $l) $sub += $l[1] * $l[2];
        q("INSERT INTO grns (grn_no, grn_date, supplier_id, supplier_ref, subtotal, discount, total, created_by) VALUES (?,?,?,?,?,0,?,?)", [$no, $date, $S[$sup], $ref, $sub, $sub, $uid]);
        $gid = (int)db()->lastInsertId();
        foreach ($lines as $l) {
            [$code, $qty, $cost] = $l; $ser = $l[3] ?? [];
            if ($ser) add_serials($I[$code], $ser);
            q("INSERT INTO grn_items (grn_id, item_id, qty, unit_cost, line_total, serials) VALUES (?,?,?,?,?,?)", [$gid, $I[$code], $qty, $cost, $qty * $cost, $ser ? implode("\n", $ser) : null]);
            $sell = $l[4] ?? null;
            if ($sell) { q("UPDATE stock_batches SET sell_price=(SELECT selling_price FROM items WHERE id=?) WHERE item_id=? AND qty_left>0 AND sell_price IS NULL", [$I[$code], $I[$code]]); q("UPDATE items SET selling_price=? WHERE id=?", [$sell, $I[$code]]); }
            stock_change($I[$code], 'grn', $qty, $ser, null, "$no · $sup", $gid, $cost, true, $date, $sell);
            q("UPDATE stock_log SET created_at=? WHERE id=?", [$date . ' 10:15:00', db()->lastInsertId()]);
        }
        if ($pay) q("INSERT INTO supplier_payments (supplier_id, grn_id, pay_date, method, amount, reference, created_by) VALUES (?,?,?,?,?,?,?)", [$S[$sup], $gid, $date, 'bank', $pay, 'TT-' . random_int(1000, 9999), $uid]);
        q("UPDATE grns SET created_at=? WHERE id=?", [$date . ' 10:15:00', $gid]);
        return $gid;
    };
    $sn = fn($p, $from, $n) => array_map(fn($i) => $p . str_pad((string)($from + $i), 5, '0', STR_PAD_LEFT), range(0, $n - 1));
    $d = fn($days) => date('Y-m-d', strtotime("-$days days"));
    $f = fn($days) => date('Y-m-d', strtotime("+$days days"));
    $grn('Lanka Cooling Distributors (Pvt) Ltd', $d(120), [['INV-12', 8, 148000, $sn('CB12K', 101, 8)], ['INV-18', 4, 196000, $sn('CB18K', 201, 4)], ['NI-09', 4, 92000, $sn('CB09N', 301, 4)]], 1500000, 'LCD/INV/5521');
    $grn('Metro Copper Traders', $d(118), [['CP-1438', 150, 1250], ['GAS-R32', 20, 4200], ['GAS-410', 6, 4800], ['DRN-16', 200, 90]], 200000, 'MCT-0932');
    $grn('Ceylon Spare Parts Centre', $d(110), [['BRK-01', 12, 2200], ['RMT-U', 6, 2600], ['CAP-35', 8, 950], ['FAN-IDU', 3, 6800], ['PCB-INV', 1, 18500], ['FLT-01', 14, 450], ['TAPE-PVC', 40, 180]], 60000, 'CSP-221');
    $grn('Lanka Cooling Distributors (Pvt) Ltd', $d(40), [['INV-12', 6, 156000, $sn('CB12K', 109, 6)], ['CAS-24', 2, 298000, $sn('CB24C', 401, 2)]], 900000, 'LCD/INV/5790');
    $grn('Metro Copper Traders', $d(12), [['CP-1438', 100, 1380], ['GAS-R32', 10, 4650]], 0, 'MCT-1104');
    q("INSERT INTO supplier_payments (supplier_id, pay_date, method, amount, reference, remark, created_by) VALUES (?,?,?,?,?,?,?)", [$S['Lanka Cooling Distributors (Pvt) Ltd'], $d(20), 'cheque', 500000, 'CHQ 778812', 'On account', $uid]);

    /* ---------- invoices & quotations ---------- */
    $inv = function ($type, $cust, $date, $lines, $pays = [], $install = 'same', $disc = 0) use (&$I, $C, $uid) {
        $no = next_doc_no($type);
        $sub = 0; $L = [];
        foreach ($lines as $k => $l) {
            [$code, $qty] = $l; $it = row("SELECT * FROM items WHERE id=?", [$I[$code]]);
            $price = $l[2] ?? (float)$it['selling_price']; $ser = $l[3] ?? [];
            $plan = array_map(fn($r) => ['label' => $r['label'], 'months' => (int)$r['after_months'], 'free' => (bool)$r['is_free']], rows("SELECT * FROM item_services WHERE item_id=? ORDER BY after_months", [$it['id']]));
            $sub += $qty * $price;
            $L[] = [$it, $qty, $price, $ser, $plan, $k];
        }
        $total = $sub - $disc;
        $paid = array_sum(array_column($pays, 1));
        $inst = $type === 'invoice' ? ($install === 'same' ? $date : $install) : null;
        q("INSERT INTO invoices (doc_type, doc_no, doc_date, installation_date, customer_id, subtotal, line_discount, discount_type, discount_value, discount_amount, total, paid, balance, notes, created_by, public_token, created_at) VALUES (?,?,?,?,?,?,0,'amount',?,?,?,?,?,?,?,?,?)",
            [$type, $no, $date, $inst, $C[$cust], $sub, $disc, $disc, $total, $paid, $total - $paid, '', $uid, new_public_token(), $date . ' 11:30:00']);
        $id = (int)db()->lastInsertId();
        foreach ($L as [$it, $qty, $price, $ser, $plan, $k]) {
            q("INSERT INTO invoice_items (invoice_id, item_id, item_code, name, description, serial_nos, qty, unit, unit_price, cost_price, line_total, service_plan, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [$id, $it['id'], $it['item_code'], $it['name'], '', $ser ? implode(', ', $ser) : null, $qty, unit_short((int)$it['unit_id']), $price, $it['cost_price'], $qty * $price, $plan ? json_encode($plan) : null, $k]);
            $iid = (int)db()->lastInsertId();
            foreach (rows("SELECT w.* FROM item_warranties iw JOIN warranties w ON w.id=iw.warranty_id WHERE iw.item_id=?", [$it['id']]) as $w) {
                $exp = $type === 'invoice' ? date('Y-m-d', strtotime(($inst ?: $date) . " +{$w['period_count']} {$w['period_unit']}")) : null;
                q("INSERT INTO invoice_item_warranties (invoice_id, invoice_item_id, warranty_id, name, period_count, period_unit, expiry_date) VALUES (?,?,?,?,?,?,?)", [$id, $iid, $w['id'], $w['name'], $w['period_count'], $w['period_unit'], $exp]);
            }
        }
        foreach ($pays as $p) {
            [$m, $amt] = $p; $pd = $p[2] ?? $date;
            q("INSERT INTO invoice_payments (invoice_id, method, amount, reference, paid_date) VALUES (?,?,?,?,?)", [$id, $m, $amt, $m === 'cheque' ? 'CHQ ' . random_int(100000, 999999) : ($m === 'bank' ? 'Ref ' . random_int(1000, 9999) : ''), $pd]);
        }
        if ($type === 'invoice') { invoice_apply_stock($id); invoice_build_schedules($id); }
        q("UPDATE stock_log SET created_at=? WHERE invoice_id=?", [$date . ' 11:30:00', $id]);
        return $id;
    };
    $set = fn($code, $n) => array_slice(array_column(rows("SELECT serial_no FROM item_serials WHERE item_id=? AND status='in_stock' ORDER BY serial_no", [$I[$code]]), 'serial_no'), 0, $n);

    $inv('invoice', 'Kamal Jayasinghe', $d(105), [['INV-12', 1, null, $set('INV-12', 1)], ['CP-1438', 4], ['BRK-01', 1], ['SV-INST', 1]], [['cash', 214900]]);
    $inv('invoice', 'Hotel Seaview Negombo', $d(98), [['INV-18', 3, 238000, $set('INV-18', 3)], ['CP-1438', 15], ['BRK-01', 3], ['SV-INST', 3, 11000]], [['bank', 500000], ['cheque', 300000, $d(60)]], 'same', 10000);
    $inv('invoice', 'Dr. Sunethra Fernando', $d(92), [['INV-12', 1, null, $set('INV-12', 1)], ['CP-1438', 5], ['SV-INST', 1]], [['card', 206250]]);
    $inv('invoice', 'Green Leaf Garments (Pvt) Ltd', $d(85), [['NI-09', 3, null, $set('NI-09', 3)], ['CP-1438', 12], ['DRN-16', 20], ['SV-INST', 3]], [['bank', 300000]]);
    $rw = $inv('invoice', 'Ruwan Wickramasinghe', $d(60), [['INV-12', 1, null, $set('INV-12', 1)], ['CP-1438', 3.5], ['SV-INST', 1]], [['cash', 150000]]);
    $inv('invoice', 'Nadeesha Silva', $d(33), [['SV-GAS', 1], ['GAS-R32', 1.5], ['CAP-35', 1], ['FAN-IDU', 1]], [['cash', 31550]]);
    $inv('invoice', 'Saman Kumara', $d(21), [['RMT-U', 1], ['FLT-01', 2], ['SV-GEN', 1]], [['cash', 10900]]);
    $inv('invoice', 'Sunrise Dental Clinic', $d(9), [['INV-12', 2, 182000, $set('INV-12', 2)], ['CP-1438', 9], ['BRK-01', 2], ['SV-INST', 2]], [['bank', 250000]], $f(3));
    $inv('invoice', 'Chamari Perera', $d(4), [['NI-09', 1, null, $set('NI-09', 1)], ['SV-INST', 1], ['BRK-01', 1]], [], null);
    $inv('invoice', 'Ishara Bandara', $d(1), [['SV-GEN', 2], ['SV-REP', 1], ['PCB-INV', 1], ['FLT-01', 4], ['GAS-410', 3]], [['cash', 30000]]);
    $inv('invoice', 'Kamal Jayasinghe', $d(0), [['RMT-U', 2], ['CAP-35', 3], ['TAPE-PVC', 4]], [['cash', 15800]]);
    $qt1 = $inv('quotation', 'Lanka Tea Exports - Office', $d(6), [['CAS-24', 2], ['CP-1438', 20], ['SV-INST', 2, 25000]]);
    $inv('quotation', 'Dilan Weerasinghe', $d(2), [['INV-18', 1], ['CP-1438', 5], ['BRK-01', 1], ['SV-INST', 1]]);

    // a few services already done; the rest stay due / overdue
    foreach (rows("SELECT id FROM service_schedules WHERE due_date < CURDATE() ORDER BY due_date LIMIT 2") as $s)
        q("UPDATE service_schedules SET status='done', done_date=due_date, technician='Sunil' WHERE id=?", [$s['id']]);

    /* ---------- jobs ---------- */
    $job = function ($title, $cust, $tp, $date, $due, $status, $tech, $loc, $items) use (&$I, $C, $TP, $uid) {
        $no = next_running_no('job_prefix', 'JOB-', 'jobs', 'job_no');
        q("INSERT INTO jobs (job_no, job_date, due_date, customer_id, third_party_id, title, description, location, technician, status, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [$no, $date, $due, $cust ? $C[$cust] : null, $tp ? $TP[$tp] : null, $title, '', $loc, $tech, $status, $uid, $date . ' 09:00:00']);
        $id = (int)db()->lastInsertId();
        foreach ($items as $k => $l) {
            $it = row("SELECT * FROM items WHERE id=?", [$I[$l[0]]]);
            q("INSERT INTO job_items (job_id, item_id, name, qty, unit_price, sort_order) VALUES (?,?,?,?,?,?)", [$id, $it['id'], $it['name'], $l[1], $l[2] ?? $it['selling_price'], $k]);
        }
        return $id;
    };
    $j1 = $job('Install 2 × Cassette AC – Tea Exports office', 'Lanka Tea Exports - Office', null, $d(5), $f(6), 'quoted', 'Sunil', 'Colombo 02', [['CAS-24', 2], ['CP-1438', 20], ['SV-INST', 2, 25000]]);
    $j2 = $job('Apartment block – 6 units, floor 3', 'Green Leaf Garments (Pvt) Ltd', 'Skyline Builders (Pvt) Ltd', $d(3), $f(4), 'in_progress', 'Sunil & Ajith', 'Skyline Residencies, Wattala', [['INV-12', 6, 180000], ['CP-1438', 30], ['BRK-01', 6], ['SV-INST', 6, 10000]]);
    $job('Gas leak repair – show house', null, 'Green Homes Developers', $d(1), $f(1), 'open', 'Ajith', 'Green Homes, Kottawa', [['SV-GAS', 1], ['GAS-R32', 1]]);
    $job('Quarterly service – 12 units', 'Hotel Seaview Negombo', 'Orbit Facility Management', $d(0), $f(9), 'open', 'Sunil', 'Negombo', [['SV-GEN', 12, 4000]]);
    $job('Remote & capacitor replacement', 'Kamal Jayasinghe', null, $d(2), $d(0), 'completed', 'Ajith', 'Nugegoda', [['RMT-U', 1], ['CAP-35', 1], ['SV-REP', 1]]);
    $j6 = $job('Install inverter AC – bedroom', 'Ruwan Wickramasinghe', null, $d(62), $d(60), 'open', 'Sunil', 'Kadawatha', []);
    link_job_document($j6, $rw, 'invoice');
    link_job_document($j1, $qt1, 'quotation');

    /* ---------- third-party jobs already billed: outstanding + one bulk payment with WHT ---------- */
    $tpJobs = [
        ['Skyline Builders (Pvt) Ltd', 'Block A – 4 units install', 'Green Leaf Garments (Pvt) Ltd', 58, [['INV-12', 4, 178000], ['CP-1438', 20], ['BRK-01', 4], ['SV-INST', 4, 10000]]],
        ['Skyline Builders (Pvt) Ltd', 'Block A – gas top up & service', 'Green Leaf Garments (Pvt) Ltd', 44, [['SV-GEN', 8, 4000], ['GAS-R32', 2]]],
        ['Skyline Builders (Pvt) Ltd', 'Site office – 2 units', 'Hotel Seaview Negombo', 27, [['INV-12', 2, 180000], ['CP-1438', 8], ['SV-INST', 2, 10000]]],
        ['Skyline Builders (Pvt) Ltd', 'Show flat repair', 'Ruwan Wickramasinghe', 12, [['SV-REP', 2], ['CAP-35', 2], ['FAN-IDU', 1]]],
        ['Orbit Facility Management', 'Monthly service – October', 'Hotel Seaview Negombo', 40, [['SV-GEN', 12, 4000], ['FLT-01', 6]]],
        ['Orbit Facility Management', 'Monthly service – November', 'Hotel Seaview Negombo', 18, [['SV-GEN', 12, 4000], ['GAS-R32', 1]]],
        ['Orbit Facility Management', 'Breakdown – kitchen AC', 'Hotel Seaview Negombo', 6, [['SV-REP', 1], ['PCB-INV', 1]]],
        ['Green Homes Developers', 'Show house – 3 units', 'Chamari Perera', 35, [['NI-09', 3, null], ['CP-1438', 9], ['SV-INST', 3]]],
    ];
    $tpInv = [];
    foreach ($tpJobs as [$tpn, $title, $cust, $ago, $lines]) {
        $jid = $job($title, $cust, $tpn, $d($ago + 2), $d($ago), 'completed', 'Sunil & Ajith', 'Site', array_map(fn($l) => [$l[0], $l[1], $l[2] ?? null], $lines));
        $iid = $inv('invoice', $cust, $d($ago), array_map(fn($l) => !empty($l[2]) ? [$l[0], $l[1], $l[2]] : [$l[0], $l[1]], $lines), []);
        link_job_document($jid, $iid, 'invoice');
        $tpInv[$tpn][] = $iid;
    }
    // Skyline paid the two oldest invoices by cheque, keeping 5 % WHT
    $sky = row("SELECT * FROM third_parties WHERE id=?", [$TP['Skyline Builders (Pvt) Ltd']]);
    $pi = rows("SELECT id, balance FROM invoices WHERE id IN (" . implode(',', array_slice($tpInv['Skyline Builders (Pvt) Ltd'], 0, 2)) . ") ORDER BY doc_date, id");
    $al = tp_allocate($pi, 0, 'percent', 5); $al = tp_allocate($pi, $al['need'], 'percent', 5);
    tp_save_payment($sky, $pi, $al, ['date' => $d(20), 'method' => 'cheque', 'amount' => $al['need'], 'ded_type' => 'percent', 'ded_value' => 5, 'ded_note' => 'WHT 5%', 'reference' => 'CHQ 204518 · BOC', 'cheque_date' => $d(18), 'remark' => 'Block A invoices']);
    // Orbit part-paid October by bank transfer
    $orb = row("SELECT * FROM third_parties WHERE id=?", [$TP['Orbit Facility Management']]);
    $pi = rows("SELECT id, balance FROM invoices WHERE id=?", [$tpInv['Orbit Facility Management'][0]]);
    $al = tp_allocate($pi, 30000, '', 0);
    tp_save_payment($orb, $pi, $al, ['date' => $d(10), 'method' => 'bank', 'amount' => 30000, 'ded_type' => '', 'ded_value' => 0, 'reference' => 'TT 88213', 'remark' => 'Part payment']);

    /* ---------- expenses & petty cash ---------- */
    $cat = array_column(rows("SELECT id, name FROM expense_categories"), 'id', 'name');
    foreach ([
        [$d(16), 'Rent', 'Shop rent – this month', 85000, 'bank', null, null], [$d(14), 'Electricity & water', 'CEB bill', 18450, 'cash', null, null],
        [$d(10), 'Salaries & wages', 'Technician wages – week 2', 42000, 'cash', null, null], [$d(3), 'Third-party charges', 'Scaffolding hire – Skyline site', 15000, 'cash', $j2, 'Skyline Builders (Pvt) Ltd'],
        [$d(2), 'Transport & fuel', 'Lorry hire – Wattala site', 6500, 'cash', $j2, null], [$d(45), 'Rent', 'Shop rent – last month', 85000, 'bank', null, null],
    ] as [$dt, $c, $desc, $amt, $m, $jb, $tp]) save_expense(['exp_date' => $dt, 'category_id' => $cat[$c], 'description' => $desc, 'amount' => $amt, 'method' => $m, 'reference' => '', 'job_id' => $jb, 'third_party_id' => $tp ? $TP[$tp] : null]);
    q("INSERT INTO petty_cash (entry_date, entry_type, amount, description, created_by) VALUES (?,?,?,?,?)", [$d(20), 'in', 10000, 'Petty cash float', $uid]);
    foreach ([[$d(12), 'Food & refreshments', 'Tea & biscuits', 850], [$d(8), 'Transport & fuel', 'Three-wheeler – Dehiwala job', 1200], [$d(5), 'Tools & consumables', 'Insulation tape & cable ties', 1650], [$d(1), 'Transport & fuel', 'Bus fare – technician', 300]] as [$dt, $c, $desc, $amt])
        save_expense(['exp_date' => $dt, 'category_id' => $cat[$c], 'description' => $desc, 'amount' => $amt, 'method' => 'petty_cash', 'reference' => '', 'job_id' => null, 'third_party_id' => null]);

    /* ---------- warranty claim ---------- */
    $w = row("SELECT i.id, ii.id iid, ii.serial_nos FROM invoices i JOIN invoice_items ii ON ii.invoice_id=i.id WHERE i.customer_id=? AND ii.serial_nos IS NOT NULL", [$C['Dr. Sunethra Fernando']]);
    q("INSERT INTO warranty_claims (claim_no, invoice_id, invoice_item_id, customer_id, item_name, serial_no, claim_date, issue, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)",
        ['WC-00001', $w['id'], $w['iid'], $C['Dr. Sunethra Fernando'], 'Inverter AC 12000 BTU', $w['serial_nos'], $d(3), 'Indoor unit making noise at night', 'in_progress', $uid]);

    /* ---------- maintenance agreements ---------- */
    $agr = function (string $no, string $cust, string $start, string $end, string $site, string $contact, array $units, string $status = 'active') use ($C, $uid) {
        $u = array_map(fn($x) => ['model_no' => $x[0], 'serial_no' => $x[1], 'location' => $x[2], 'qty' => $x[3], 'reg_freq' => $x[4], 'chem_freq' => $x[5], 'reg_rate' => $x[6], 'chem_rate' => $x[7]], $units);
        foreach ($u as &$x) $x['unit_total'] = agr_unit_total($x);
        unset($x);
        q("INSERT INTO agreements (agr_no, customer_id, start_date, end_date, status, total, site, contact, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)",
            [$no, $C[$cust], $start, $end, $status, array_sum(array_column($u, 'unit_total')), $site, $contact, $uid, $start . ' 10:00:00']);
        $id = (int)db()->lastInsertId();
        foreach ($u as $k => $x) q("INSERT INTO agreement_units (agreement_id, model_no, serial_no, location, qty, reg_freq, chem_freq, reg_rate, chem_rate, unit_total, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [$id, $x['model_no'], $x['serial_no'], $x['location'], $x['qty'], $x['reg_freq'], $x['chem_freq'], $x['reg_rate'], $x['chem_rate'], $x['unit_total'], $k]);
        foreach (agr_plan($start, $end, $u) as $v) {
            $done = $v['due_date'] < date('Y-m-d', strtotime('-3 days'));
            q("INSERT INTO agreement_visits (agreement_id, visit_no, due_date, kind, status, done_date, technician) VALUES (?,?,?,?,?,?,?)",
                [$id, $v['visit_no'], $v['due_date'], $v['kind'], $done ? 'done' : 'pending', $done ? $v['due_date'] : null, $done ? 'Sunil' : null]);
        }
        return $id;
    };
    $yr = fn(int $daysAgo) => [$d($daysAgo), date('Y-m-d', strtotime($d($daysAgo) . ' +1 year'))];
    [$s1, $e1] = $yr(100);
    $agr('AGR-00001', 'Hotel Seaview Negombo', $s1, $e1, 'Hotel Seaview, Negombo – rooms 101–112', 'Mr. Perera (Maintenance)', [
        ['Inverter AC 12000 BTU', '', 'Guest rooms', 12, 3, 1, 3000, 6500], ['Cassette AC 24000 BTU', 'CS24-77821', 'Restaurant', 2, 3, 1, 4500, 9500]]);
    [$s2, $e2] = $yr(340);
    $agr('AGR-00002', 'Lanka Tea Exports - Office', $s2, $e2, 'Colombo 02 office', 'Ms. Dilani', [['Split AC 18000 BTU', 'SP18-55012', 'Board room', 1, 2, 2, 3500, 6500], ['Split AC 12000 BTU', 'SP12-44120', 'Accounts', 3, 2, 2, 3000, 6000]]);
    $agr('AGR-00003', 'Dr. Sunethra Fernando', $d(20), date('Y-m-d', strtotime($d(20) . ' +1 year')), '', '', [['Inverter AC 12000 BTU', 'CB12K00101', 'Clinic', 1, 2, 1, 3500, 6500]]);
}
