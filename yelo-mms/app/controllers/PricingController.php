<?php
declare(strict_types=1);

final class PricingController
{
    public function index(): void
    {
        Auth::authorize('pricing.view');
        $history = DB::all('SELECT h.*, u.name user FROM price_update_history h LEFT JOIN users u ON u.id=h.updated_by ORDER BY h.id DESC LIMIT 20');
        $preview = null;
        $start = input('range_start');
        $end = input('range_end');
        if ($start !== null && $start !== '' && $end !== null && $end !== '') {
            $preview = DB::all('SELECT id, item_code, item_name, ref_name, cost_price, assortment_price, ready_cash_price FROM items WHERE deleted_at IS NULL AND is_active=1 AND cost_price BETWEEN ? AND ? ORDER BY cost_price, item_code', [(float)$start, (float)$end]);
        }
        $bulk = null;
        if (input('tab') === 'bulk' && (input('category_id') || input('code_from') || input('q'))) {
            $sql = 'SELECT id, item_code, item_name, ref_name, cost_price, purchase_price, assortment_price, ready_cash_price FROM items WHERE deleted_at IS NULL';
            $p = [];
            if ($c = input_int('category_id')) { $sql .= ' AND category_id=?'; $p[] = $c; }
            if ($f = input('code_from')) { $sql .= ' AND item_code >= ?'; $p[] = $f; }
            if ($t = input('code_to')) { $sql .= ' AND item_code <= ?'; $p[] = $t; }
            if ($q = input('q')) { $sql .= ' AND (item_code LIKE ? OR item_name LIKE ? OR ref_name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
            $bulk = DB::all($sql . ' ORDER BY item_code LIMIT 500', $p);
        }
        view('masters/pricing', compact('history', 'preview', 'bulk') + ['title' => 'Pricing', 'tab' => (string)input('tab', 'range')]);
    }

    public function applyRange(): void
    {
        Auth::authorize('pricing.edit');
        $s = input_dec('range_start');
        $e = input_dec('range_end');
        $ap = input_dec('assortment_pct');
        $rp = input_dec('ready_cash_pct');
        if ($e < $s || $ap < 0 || $rp < 0) {
            throw new UserError('Check the cost range and the markup percentages.');
        }
        $n = DB::tx(function () use ($s, $e, $ap, $rp) {
            $items = DB::all('SELECT id, item_code, cost_price, assortment_price, ready_cash_price FROM items WHERE deleted_at IS NULL AND is_active=1 AND cost_price BETWEEN ? AND ? FOR UPDATE', [$s, $e]);
            $hid = DB::insert('price_update_history', ['range_start' => $s, 'range_end' => $e, 'assortment_pct' => $ap, 'ready_cash_pct' => $rp, 'items_count' => count($items), 'updated_by' => Auth::id(), 'updated_at' => now()]);
            foreach ($items as $i) {
                $na = round((float)$i['cost_price'] * (1 + $ap / 100), 2);
                $nr = round((float)$i['cost_price'] * (1 + $rp / 100), 2);
                DB::run('UPDATE items SET assortment_price=?, ready_cash_price=?, assortment_markup_pct=?, ready_cash_markup_pct=?, updated_at=NOW(), updated_by=? WHERE id=?', [$na, $nr, $ap, $rp, Auth::id(), $i['id']]);
                PriceService::log((int)$i['id'], null, 'assortment', (float)$i['assortment_price'], $na, 'cost-range update', 'PUH-' . $hid);
                PriceService::log((int)$i['id'], null, 'ready cash', (float)$i['ready_cash_price'], $nr, 'cost-range update', 'PUH-' . $hid);
            }
            audit("Cost-range price update $s–$e (+$ap% / +$rp%)", 'price_update_history', $hid, ['items' => count($items)]);
            return count($items);
        });
        flash('success', "$n item(s) updated.");
        redirect('pricing');
    }

    public function applyBulk(): void
    {
        Auth::authorize('pricing.edit');
        $rows = (array)($_POST['p'] ?? []);
        $n = DB::tx(function () use ($rows) {
            $n = 0;
            foreach ($rows as $id => $r) {
                $i = DB::row('SELECT * FROM items WHERE id=? FOR UPDATE', [(int)$id]);
                if (!$i) continue;
                $upd = [];
                foreach (['assortment_price' => 'assortment', 'ready_cash_price' => 'ready cash', 'cost_price' => 'cost'] as $col => $label) {
                    if (!isset($r[$col]) || $r[$col] === '') continue;
                    if ($col === 'cost_price' && !Auth::can('items.price')) continue;
                    $v = round((float)$r[$col], 2);
                    if ($v < 0) throw new UserError('Prices cannot be negative (' . $i['item_code'] . ').');
                    if (round((float)$i[$col], 2) !== $v) {
                        $upd[$col] = $v;
                        PriceService::log((int)$i['id'], null, $label, (float)$i[$col], $v, 'bulk update', null, input('reason') ?: null);
                    }
                }
                if ($upd) {
                    $upd['updated_at'] = now();
                    $upd['updated_by'] = Auth::id();
                    DB::update('items', $upd, 'id=?', [$i['id']]);
                    $n++;
                }
            }
            audit("Bulk price update ($n items)", 'items');
            return $n;
        });
        flash('success', "$n item(s) changed. Old and new prices are in the price log.");
        back();
    }
}
