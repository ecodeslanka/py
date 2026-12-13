<?php
declare(strict_types=1);

final class PurchaseOrdersController
{
    public function index(): void
    {
        Auth::authorize('purchase_orders.view');
        $sql = 'SELECT p.*, s.supplier_name, (SELECT SUM(qty) FROM purchase_order_items WHERE po_id=p.id) qty, (SELECT SUM(received_qty) FROM purchase_order_items WHERE po_id=p.id) received
            FROM purchase_orders p JOIN suppliers s ON s.id=p.supplier_id WHERE p.deleted_at IS NULL';
        $prm = [];
        if ($q = input('q')) { $sql .= ' AND (p.po_no LIKE ? OR s.supplier_name LIKE ?)'; array_push($prm, "%$q%", "%$q%"); }
        if ($st = input('f_status')) { $sql .= ' AND p.status=?'; $prm[] = $st; }
        view('purchasing/po_index', ['page' => paginate($sql . ' ORDER BY p.id DESC', $prm, input_int('per', 25)), 'title' => 'Purchase orders']);
    }

    public function create(): void
    {
        Auth::authorize('purchase_orders.create');
        $lines = [];
        if (input('low')) {
            foreach (DB::all('SELECT i.id item_id, GREATEST(i.reorder_qty, 1) qty, i.purchase_price price FROM items i WHERE i.deleted_at IS NULL AND i.is_active=1 AND i.reorder_level>0 AND (SELECT COALESCE(SUM(qty_good),0) FROM batch_locations bl WHERE bl.item_id=i.id AND bl.route_id=0) <= i.reorder_level ORDER BY i.item_code') as $r) {
                $lines[] = $r;
            }
        }
        view('purchasing/po_form', ['po' => ['id' => 0, 'po_no' => '(auto)', 'supplier_id' => input_int('supplier_id') ?: null, 'po_date' => today(), 'expected_date' => '', 'remarks' => '', 'status' => 'draft'], 'lines' => $lines, 'title' => 'New purchase order']);
    }

    public function edit(): void
    {
        Auth::authorize('purchase_orders.edit');
        $po = $this->find(input_int('id'));
        if (!in_array($po['status'], ['draft', 'sent'], true)) redirect('purchase-orders/show', ['id' => $po['id']]);
        view('purchasing/po_form', ['po' => $po, 'lines' => DB::all('SELECT * FROM purchase_order_items WHERE po_id=?', [$po['id']]), 'title' => 'Edit ' . $po['po_no']]);
    }

    private function find(int $id): array
    {
        $po = DB::row('SELECT p.*, s.supplier_name, s.supplier_code, s.address, s.contact1 FROM purchase_orders p JOIN suppliers s ON s.id=p.supplier_id WHERE p.id=? AND p.deleted_at IS NULL', [$id]);
        if (!$po) abort(404);
        return $po;
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'purchase_orders.edit' : 'purchase_orders.create');
        if ($id) {
            $po = $this->find($id);
            if ((int)DB::val('SELECT COALESCE(SUM(received_qty),0) FROM purchase_order_items WHERE po_id=?', [$id]) > 0) throw new UserError('Goods were already received on this PO; it cannot be changed.');
        }
        $sup = input_int('supplier_id');
        if (!$sup) throw new UserError('Choose a supplier.');
        $lines = [];
        $total = 0;
        foreach ((array)($_POST['lines'] ?? []) as $l) {
            if (empty($l['item_id'])) continue;
            $q = (int)$l['qty'];
            $p = round((float)$l['price'], 2);
            if ($q <= 0 || $p < 0) throw new UserError('Each line needs a quantity above zero.');
            $lines[] = ['item_id' => (int)$l['item_id'], 'qty' => $q, 'price' => $p];
            $total += $q * $p;
        }
        if (!$lines) throw new UserError('Add at least one item.');
        $h = ['supplier_id' => $sup, 'po_date' => input('po_date') ?: today(), 'expected_date' => input('expected_date') ?: null, 'remarks' => input('remarks') ?: null, 'total' => round($total, 2), 'updated_by' => Auth::id(), 'updated_at' => now()];
        $id = DB::tx(function () use ($id, $h, $lines) {
            if ($id) {
                DB::update('purchase_orders', $h, 'id=?', [$id]);
                DB::run('DELETE FROM purchase_order_items WHERE po_id=?', [$id]);
            } else {
                $h += ['po_no' => CodeService::monthly('purchase_orders', 'po_no', 'PO', $h['po_date']), 'status' => 'draft', 'created_by' => Auth::id(), 'created_at' => now()];
                $id = DB::insert('purchase_orders', $h);
            }
            foreach ($lines as $l) DB::insert('purchase_order_items', $l + ['po_id' => $id]);
            audit('Saved purchase order', 'purchase_orders', $id, ['total' => $h['total']]);
            return $id;
        });
        flash('success', 'Purchase order saved.');
        redirect('purchase-orders/show', ['id' => $id]);
    }

    public function show(): void
    {
        Auth::authorize('purchase_orders.view');
        $po = $this->find(input_int('id'));
        $lines = DB::all('SELECT poi.*, i.item_code, i.item_name FROM purchase_order_items poi JOIN items i ON i.id=poi.item_id WHERE poi.po_id=?', [$po['id']]);
        if (input('print')) {
            view('purchasing/po_print', ['po' => $po, 'lines' => $lines, 'title' => 'Purchase Order'], 'print');
            return;
        }
        view('purchasing/po_show', ['po' => $po, 'lines' => $lines, 'title' => $po['po_no']]);
    }

    public function approve(): void
    {
        Auth::authorize('purchase_orders.approve');
        $po = $this->find(input_int('id'));
        $to = in_array(input('to'), ['sent', 'cancelled', 'closed'], true) ? input('to') : 'sent';
        DB::run('UPDATE purchase_orders SET status=?, updated_at=NOW(), updated_by=? WHERE id=?', [$to, Auth::id(), $po['id']]);
        audit("PO {$po['po_no']} marked $to", 'purchase_orders', $po['id']);
        flash('success', "Purchase order marked $to.");
        back();
    }

    public function delete(): void
    {
        Auth::authorize('purchase_orders.delete');
        $po = $this->find(input_int('id'));
        if ((int)DB::val('SELECT COALESCE(SUM(received_qty),0) FROM purchase_order_items WHERE po_id=?', [$po['id']]) > 0) throw new UserError('Goods were received on this PO; it cannot be deleted.');
        DB::run('UPDATE purchase_orders SET deleted_at=NOW() WHERE id=?', [$po['id']]);
        audit('Deleted PO ' . $po['po_no'], 'purchase_orders', $po['id']);
        flash('success', 'Purchase order deleted.');
        redirect('purchase-orders');
    }
}
