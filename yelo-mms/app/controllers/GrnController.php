<?php
declare(strict_types=1);

/** Goods received against a supplier invoice. Draft → Posted (batches + logs) → Cancelled (reversal). */
final class GrnController
{
    public function index(): void
    {
        Auth::authorize('grn.view');
        $sql = 'SELECT g.*, s.supplier_name, s.supplier_code, u.name posted_by_name FROM grns g JOIN suppliers s ON s.id=g.supplier_id LEFT JOIN users u ON u.id=g.posted_by WHERE g.deleted_at IS NULL';
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (g.grn_no LIKE ? OR g.supplier_invoice_no LIKE ? OR s.supplier_name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($s = input_int('f_supplier')) { $sql .= ' AND g.supplier_id=?'; $p[] = $s; }
        if ($st = input('f_status')) { $sql .= ' AND g.status=?'; $p[] = $st; }
        if ($ps = input('f_pay')) { $sql .= ' AND g.payment_status=?'; $p[] = $ps; }
        if ($f = input('from')) { $sql .= ' AND g.grn_date>=?'; $p[] = $f; }
        if ($t = input('to')) { $sql .= ' AND g.grn_date<=?'; $p[] = $t; }
        $sql .= ' ORDER BY g.grn_date DESC, g.id DESC';
        if (input('export') && Auth::can('grn.export')) {
            csv_download('grn_register_' . date('Ymd') . '.csv', ['GRN no', 'Date', 'Supplier', 'Supplier invoice', 'Gross', 'Discount', 'Tax', 'Other', 'Net', 'Paid', 'Balance', 'Status', 'Payment'],
                array_map(fn($r) => [$r['grn_no'], $r['grn_date'], $r['supplier_name'], $r['supplier_invoice_no'], $r['gross_amount'], $r['discount_amount'], $r['tax_amount'], $r['other_charges'], $r['net_amount'], $r['paid_amount'], $r['balance_amount'], $r['status'], $r['payment_status']], DB::all($sql, $p)));
        }
        view('purchasing/grn_index', ['page' => paginate($sql, $p, input_int('per', 25)), 'title' => 'GRN']);
    }

    private function find(int $id): array
    {
        $g = DB::row('SELECT g.*, s.supplier_name, s.supplier_code, s.credit_days FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.id=? AND g.deleted_at IS NULL', [$id]);
        if (!$g) abort(404);
        return $g;
    }

    private function lines(int $id): array
    {
        return DB::all('SELECT gi.*, i.item_code, i.item_name, b.batch_no FROM grn_items gi JOIN items i ON i.id=gi.item_id LEFT JOIN item_batches b ON b.id=gi.batch_id WHERE gi.grn_id=? ORDER BY gi.id', [$id]);
    }

    private function itemData(): array
    {
        $rows = DB::all("SELECT i.id, i.item_code, i.item_name, i.purchase_price, i.assortment_price, i.ready_cash_price, i.assortment_markup_pct, i.ready_cash_markup_pct,
            (SELECT gi.purchase_price FROM grn_items gi JOIN grns g ON g.id=gi.grn_id WHERE gi.item_id=i.id AND g.status='posted' ORDER BY g.grn_date DESC, gi.id DESC LIMIT 1) last_price
            FROM items i WHERE i.deleted_at IS NULL AND i.is_active=1 ORDER BY i.item_code");
        $out = [];
        foreach ($rows as $r) {
            $out[$r['id']] = ['c' => $r['item_code'], 'n' => $r['item_name'], 'lp' => (float)($r['last_price'] ?? $r['purchase_price']), 'ap' => (float)$r['assortment_price'], 'rp' => (float)$r['ready_cash_price'],
                'am' => $r['assortment_markup_pct'] !== null ? (float)$r['assortment_markup_pct'] : null, 'rm' => $r['ready_cash_markup_pct'] !== null ? (float)$r['ready_cash_markup_pct'] : null];
        }
        return $out;
    }

    public function create(): void
    {
        Auth::authorize('grn.create');
        $g = ['id' => 0, 'grn_no' => '(auto)', 'supplier_id' => input_int('supplier_id') ?: null, 'grn_date' => today(), 'supplier_invoice_date' => today(), 'status' => 'draft',
            'supplier_invoice_no' => '', 'supplier_invoice_total' => '', 'po_id' => null, 'po_ref' => '', 'received_by' => Auth::user()['name'], 'remarks' => '',
            'discount_amount' => 0, 'tax_pct' => 0, 'other_charges' => 0, 'attachment_path' => null];
        $lines = [];
        if ($po = input_int('po_id')) {
            $p = DB::row("SELECT * FROM purchase_orders WHERE id=? AND deleted_at IS NULL AND status IN ('sent','draft')", [$po]);
            if ($p) {
                $g['supplier_id'] = $p['supplier_id'];
                $g['po_id'] = $p['id'];
                $g['po_ref'] = $p['po_no'];
                foreach (DB::all('SELECT poi.*, i.item_code, i.item_name FROM purchase_order_items poi JOIN items i ON i.id=poi.item_id WHERE poi.po_id=? AND poi.qty > poi.received_qty', [$po]) as $l) {
                    $lines[] = ['item_id' => $l['item_id'], 'qty' => $l['qty'] - $l['received_qty'], 'free_qty' => 0, 'purchase_price' => $l['price'], 'discount' => 0, 'assortment_price' => '', 'ready_cash_price' => ''];
                }
            }
        }
        view('purchasing/grn_form', ['g' => $g, 'lines' => $lines, 'items' => $this->itemData(), 'title' => 'New GRN']);
    }

    public function edit(): void
    {
        Auth::authorize('grn.edit');
        $g = $this->find(input_int('id'));
        if ($g['status'] !== 'draft') {
            redirect('grn/show', ['id' => $g['id']]);
        }
        view('purchasing/grn_form', ['g' => $g, 'lines' => $this->lines((int)$g['id']), 'items' => $this->itemData(), 'title' => 'Edit GRN ' . $g['grn_no']]);
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'grn.edit' : 'grn.create');
        $old = $id ? $this->find($id) : null;
        if ($old && $old['status'] !== 'draft') {
            throw new UserError('Only draft GRNs can be changed.');
        }
        $sup = input_int('supplier_id');
        $inv = trim((string)input('supplier_invoice_no'));
        $grnDate = (string)input('grn_date');
        if (!$sup || $inv === '' || !$grnDate || !input('supplier_invoice_date')) {
            throw new UserError('Supplier, supplier invoice number, invoice date and GRN date are required.');
        }
        ensure_month_open($grnDate);
        if ((int)DB::val('SELECT COUNT(*) FROM grns WHERE supplier_id=? AND supplier_invoice_no=? AND id<>? AND deleted_at IS NULL AND status<>\'cancelled\'', [$sup, $inv, $id])) {
            throw new UserError("Supplier invoice $inv is already entered for this supplier.");
        }
        $canPrice = Auth::can('items.price');
        $lines = [];
        $gross = 0.0;
        foreach ((array)($_POST['lines'] ?? []) as $l) {
            $item = (int)($l['item_id'] ?? 0);
            if (!$item) continue;
            $qty = (int)($l['qty'] ?? 0);
            $free = (int)($l['free_qty'] ?? 0);
            $price = round((float)($l['purchase_price'] ?? 0), 2);
            $disc = round((float)($l['discount'] ?? 0), 2);
            if ($qty < 0 || $free < 0 || $price < 0 || $disc < 0 || ($qty + $free) === 0) {
                throw new UserError('Each line needs a quantity above zero and prices of zero or more.');
            }
            $total = round($qty * $price - $disc, 2);
            if ($total < 0) throw new UserError('A line discount is larger than the line value.');
            $sug = PriceService::suggest($item, $price);
            $ap = ($canPrice && isset($l['assortment_price']) && $l['assortment_price'] !== '') ? round((float)$l['assortment_price'], 2) : $sug['assortment_price'];
            $rp = ($canPrice && isset($l['ready_cash_price']) && $l['ready_cash_price'] !== '') ? round((float)$l['ready_cash_price'], 2) : $sug['ready_cash_price'];
            $last = (float)(DB::val("SELECT gi.purchase_price FROM grn_items gi JOIN grns g ON g.id=gi.grn_id WHERE gi.item_id=? AND g.status='posted' ORDER BY g.grn_date DESC, gi.id DESC LIMIT 1", [$item]) ?? DB::val('SELECT purchase_price FROM items WHERE id=?', [$item]));
            $lines[] = ['item_id' => $item, 'qty' => $qty, 'free_qty' => $free, 'purchase_price' => $price, 'discount' => $disc, 'line_total' => $total, 'last_purchase_price' => $last, 'assortment_price' => $ap, 'ready_cash_price' => $rp];
            $gross += $total;
        }
        if (!$lines) {
            throw new UserError('Add at least one item line.');
        }
        $discount = input_dec('discount_amount');
        $taxPct = input_dec('tax_pct');
        $other = input_dec('other_charges');
        $taxAmt = round(($gross - $discount) * $taxPct / 100, 2);
        $net = round($gross - $discount + $taxAmt + $other, 2);
        // Landed cost: line value share of (other charges - invoice discount), per unit incl. free qty
        $extra = $other - $discount;
        foreach ($lines as &$l) {
            $share = $gross > 0 ? $extra * ($l['line_total'] / $gross) : 0;
            $units = max(1, $l['qty'] + $l['free_qty']);
            $l['landed_cost'] = round(($l['line_total'] + $share) / $units, 2);
        }
        unset($l);
        $hdr = [
            'supplier_id' => $sup, 'supplier_invoice_no' => $inv, 'supplier_invoice_date' => input('supplier_invoice_date'), 'supplier_invoice_total' => input_dec('supplier_invoice_total'),
            'grn_date' => $grnDate, 'po_id' => nullable_id(input('po_id')), 'po_ref' => input('po_ref') ?: null, 'received_by' => input('received_by') ?: null, 'remarks' => input('remarks') ?: null,
            'gross_amount' => round($gross, 2), 'discount_amount' => $discount, 'tax_pct' => $taxPct, 'tax_amount' => $taxAmt, 'other_charges' => $other, 'net_amount' => $net, 'balance_amount' => $net,
            'updated_by' => Auth::id(), 'updated_at' => now(),
        ];
        if (!empty($_FILES['attachment']['tmp_name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $hdr['attachment_path'] = $this->storeAttachment($_FILES['attachment']);
        }
        $id = DB::tx(function () use ($id, $hdr, $lines, $old) {
            if ($id) {
                DB::update('grns', $hdr, 'id=?', [$id]);
                DB::run('DELETE FROM grn_items WHERE grn_id=?', [$id]);
            } else {
                $hdr['grn_no'] = CodeService::monthly('grns', 'grn_no', 'GRN', $hdr['grn_date']);
                $hdr['status'] = 'draft';
                $hdr['created_by'] = Auth::id();
                $hdr['created_at'] = now();
                $id = DB::insert('grns', $hdr);
            }
            foreach ($lines as $l) {
                DB::insert('grn_items', $l + ['grn_id' => $id]);
            }
            audit(($old ? 'Updated' : 'Created') . ' GRN draft', 'grns', $id, ['net' => $hdr['net_amount'], 'lines' => count($lines)]);
            return $id;
        });
        $diff = round($net - (float)$hdr['supplier_invoice_total'], 2);
        flash($diff == 0.0 ? 'success' : 'warning', 'GRN saved as draft.' . ($diff != 0.0 ? ' Net total ' . money($net) . ' does not match the supplier invoice total ' . money($hdr['supplier_invoice_total']) . ' yet — it must match before posting.' : ''));
        if (input('post_after') && Auth::can('grn.approve') && $diff == 0.0) {
            $_POST['id'] = $id;
            $this->post();
            return;
        }
        redirect('grn/show', ['id' => $id]);
    }

    private function storeAttachment(array $f): string
    {
        if ($f['size'] > 5 * 1024 * 1024) throw new UserError('Attachment must be 5 MB or less.');
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true) || !in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            throw new UserError('Attachment must be a PDF, JPG or PNG file.');
        }
        $dir = STORAGE_PATH . '/uploads/grn';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = date('Ym') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        move_uploaded_file($f['tmp_name'], "$dir/$name");
        return 'grn/' . $name;
    }

    public function attachment(): void
    {
        Auth::authorize('grn.view');
        $g = $this->find(input_int('id'));
        $p = STORAGE_PATH . '/uploads/' . $g['attachment_path'];
        if (!$g['attachment_path'] || !is_file($p) || str_contains($g['attachment_path'], '..')) abort(404);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($p);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $g['grn_no'] . '.' . pathinfo($p, PATHINFO_EXTENSION) . '"');
        readfile($p);
        exit;
    }

    public function show(): void
    {
        Auth::authorize('grn.view');
        $g = $this->find(input_int('id'));
        $lines = $this->lines((int)$g['id']);
        $alert = PriceService::alertPct();
        $payments = DB::all('SELECT a.amount, p.payment_no, p.payment_date, p.method FROM supplier_payment_allocations a JOIN supplier_payments p ON p.id=a.payment_id WHERE a.grn_id=? AND p.deleted_at IS NULL', [$g['id']]);
        view('purchasing/grn_show', compact('g', 'lines', 'alert', 'payments') + ['title' => $g['grn_no']]);
    }

    public function print(): void
    {
        Auth::authorize('grn.view');
        $g = $this->find(input_int('id'));
        view('purchasing/grn_print', ['g' => $g, 'lines' => $this->lines((int)$g['id']), 'title' => 'Goods Received Note'], 'print');
    }

    /** Post: creates one batch per line, writes item movements, price log and supplier ledger. */
    public function post(): void
    {
        Auth::authorize('grn.approve');
        $id = input_int('id');
        $notices = DB::tx(function () use ($id) {
            $g = DB::row('SELECT g.*, s.credit_days FROM grns g JOIN suppliers s ON s.id=g.supplier_id WHERE g.id=? AND g.deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$g) throw new UserError('GRN not found.');
            if ($g['status'] !== 'draft') throw new UserError('This GRN is already ' . $g['status'] . '.');
            ensure_month_open($g['grn_date']);
            if (round((float)$g['net_amount'], 2) !== round((float)$g['supplier_invoice_total'], 2)) {
                throw new UserError('Net total ' . money($g['net_amount']) . ' must match the supplier invoice total ' . money($g['supplier_invoice_total']) . ' before posting.');
            }
            $lines = DB::all('SELECT gi.*, i.item_code FROM grn_items gi JOIN items i ON i.id=gi.item_id WHERE gi.grn_id=?', [$id]);
            $alert = PriceService::alertPct();
            if (setting('price_approval_required', '0') === '1' && !Auth::can('price_log.approve')) {
                foreach ($lines as $l) {
                    if ((float)$l['last_purchase_price'] > 0 && abs(($l['purchase_price'] - $l['last_purchase_price']) / $l['last_purchase_price'] * 100) > $alert) {
                        throw new UserError("Price of {$l['item_code']} changed more than $alert%. A Manager (price log approve) must post this GRN.");
                    }
                }
            }
            $notices = [];
            foreach ($lines as $l) {
                $batchId = StockService::createBatch((int)$l['item_id'], [
                    'supplier_id' => $g['supplier_id'], 'grn_item_id' => $l['id'], 'source' => 'grn', 'received_date' => $g['grn_date'],
                    'qty' => (int)$l['qty'], 'free_qty' => (int)$l['free_qty'], 'purchase_price' => $l['purchase_price'], 'landed_cost' => $l['landed_cost'],
                    'assortment_price' => $l['assortment_price'], 'ready_cash_price' => $l['ready_cash_price'],
                ], 'grn_in', 'grn', (int)$g['id'], $g['grn_no']);
                DB::run('UPDATE grn_items SET batch_id=? WHERE id=?', [$batchId, $l['id']]);
                PriceService::log((int)$l['item_id'], $batchId, 'purchase', (float)$l['last_purchase_price'], (float)$l['purchase_price'], 'GRN', $g['grn_no']);
                $notices = array_merge($notices, PriceService::refreshItem((int)$l['item_id'], 'GRN', $g['grn_no']));
                if ($g['po_id']) {
                    DB::run('UPDATE purchase_order_items SET received_qty = received_qty + ? WHERE po_id=? AND item_id=?', [(int)$l['qty'], $g['po_id'], $l['item_id']]);
                }
            }
            if ($g['po_id'] && !(int)DB::val('SELECT COUNT(*) FROM purchase_order_items WHERE po_id=? AND received_qty < qty', [$g['po_id']])) {
                DB::run("UPDATE purchase_orders SET status='closed' WHERE id=?", [$g['po_id']]);
            }
            $due = date('Y-m-d', strtotime($g['supplier_invoice_date'] . ' +' . (int)$g['credit_days'] . ' days'));
            DB::run("UPDATE grns SET status='posted', posted_by=?, posted_at=NOW(), due_date=?, paid_amount=0, balance_amount=net_amount, payment_status='unpaid' WHERE id=?", [Auth::id(), $due, $id]);
            SupplierService::entry((int)$g['supplier_id'], $g['grn_date'], 'grn', (int)$g['id'], $g['grn_no'], 0, (float)$g['net_amount'], 'Supplier invoice ' . $g['supplier_invoice_no']);
            audit('Posted GRN ' . $g['grn_no'], 'grns', $id, ['net' => $g['net_amount'], 'lines' => count($lines)]);
            return $notices;
        });
        flash('success', 'GRN posted. Stock and batches created.' . ($notices ? ' ' . implode('. ', array_slice($notices, 0, 5)) . '.' : ''));
        redirect('grn/show', ['id' => $id]);
    }

    public function reverse(): void
    {
        Auth::authorize('grn.reverse');
        $id = input_int('id');
        $reason = trim((string)input('reason'));
        if ($reason === '') throw new UserError('Enter a reason to cancel this GRN.');
        DB::tx(function () use ($id, $reason) {
            $g = DB::row('SELECT * FROM grns WHERE id=? FOR UPDATE', [$id]);
            if (!$g || $g['status'] !== 'posted') throw new UserError('Only posted GRNs can be cancelled.');
            ensure_month_open($g['grn_date']);
            if ((float)$g['paid_amount'] > 0) throw new UserError('Payments are allocated to this GRN. Remove the payment first.');
            $lines = DB::all('SELECT gi.*, i.item_code FROM grn_items gi JOIN items i ON i.id=gi.item_id WHERE gi.grn_id=?', [$id]);
            foreach ($lines as $l) {
                $bid = (int)$l['batch_id'];
                $wh = DB::row('SELECT * FROM batch_locations WHERE batch_id=? AND route_id=0 FOR UPDATE', [$bid]);
                $elsewhere = (int)DB::val('SELECT COALESCE(SUM(qty_good+qty_damaged),0) FROM batch_locations WHERE batch_id=? AND route_id<>0', [$bid]);
                $outs = (int)DB::val("SELECT COUNT(*) FROM item_movements WHERE batch_id=? AND movement_type NOT IN ('grn_in')", [$bid]);
                if ($elsewhere > 0 || $outs > 0 || (int)$wh['qty_good'] !== (int)$l['qty'] + (int)$l['free_qty']) {
                    throw new UserError("Stock from batch of {$l['item_code']} has already been used (loaded, sold or adjusted). This GRN cannot be cancelled.");
                }
                StockService::takeFrom($bid, (int)$l['item_id'], 0, 'good', (int)$wh['qty_good'], 'grn_reverse', 'grn', $id, $g['grn_no'], 'GRN cancelled: ' . $reason);
                DB::run("UPDATE item_batches SET status='blocked' WHERE id=?", [$bid]);
                PriceService::refreshItem((int)$l['item_id'], 'GRN cancel', $g['grn_no']);
                if ($g['po_id']) {
                    DB::run('UPDATE purchase_order_items SET received_qty = GREATEST(0, received_qty - ?) WHERE po_id=? AND item_id=?', [(int)$l['qty'], $g['po_id'], $l['item_id']]);
                    DB::run("UPDATE purchase_orders SET status='sent' WHERE id=? AND status='closed'", [$g['po_id']]);
                }
            }
            SupplierService::entry((int)$g['supplier_id'], today(), 'grn cancel', $id, $g['grn_no'], (float)$g['net_amount'], 0, 'Cancelled: ' . $reason);
            DB::run("UPDATE grns SET status='cancelled', balance_amount=0, remarks=CONCAT(COALESCE(remarks,''), ' [Cancelled: ', ?, ']'), updated_at=NOW(), updated_by=? WHERE id=?", [$reason, Auth::id(), $id]);
            audit('Cancelled GRN ' . $g['grn_no'], 'grns', $id, ['reason' => $reason]);
        });
        flash('success', 'GRN cancelled and its stock reversed.');
        redirect('grn/show', ['id' => $id]);
    }

    public function delete(): void
    {
        Auth::authorize('grn.delete');
        $g = $this->find(input_int('id'));
        if ($g['status'] !== 'draft') throw new UserError('Only draft GRNs can be deleted. Cancel a posted GRN instead.');
        DB::run('UPDATE grns SET deleted_at=NOW(), supplier_invoice_no=CONCAT(supplier_invoice_no, "#del", id), updated_by=? WHERE id=?', [Auth::id(), $g['id']]);
        audit('Deleted GRN draft ' . $g['grn_no'], 'grns', $g['id']);
        flash('success', 'Draft deleted.');
        redirect('grn');
    }
}
