<?php
// Offline sync: pull master data to the device, push bills/customers made offline.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

return [
    'sync/pull' => function () {
        auth();
        $sid = shop_id();
        $since = in_str('since');
        $serverTime = now();
        $p = [$sid];
        $w = 'shop_id = ? AND active = 1';
        if ($since !== '' && strtotime($since)) { $w = 'shop_id = ? AND updated_at >= ?'; $p[] = date('Y-m-d H:i:s', strtotime($since) - 60); }
        $items = rows("SELECT id, code, name, name_si, category, unit, cost_price, sell_price, our_price, stock_qty, reorder_level, active, updated_at
                       FROM items WHERE $w", $p);
        $ids = array_column($items, 'id');
        $map = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $in = implode(',', array_map('intval', $chunk));
            foreach (rows("SELECT id, item_id, batch_no, cost_price, sell_price, our_price, qty FROM batches WHERE item_id IN ($in) AND qty <> 0 ORDER BY id") as $b) {
                $map[$b['item_id']][] = $b;
            }
        }
        $showCost = can('profit') || can('grn') || can('price_change');
        foreach ($items as &$it) {
            $it['batches'] = $map[$it['id']] ?? [];
            if (!$showCost) { unset($it['cost_price']); foreach ($it['batches'] as &$b) unset($b['cost_price']); unset($b); }
        }
        unset($it);
        $customers = can('customers') || can('billing') ? rows('SELECT id, client_uuid, name, mobile, address, credit_balance FROM customers WHERE shop_id = ?', [$sid]) : [];
        return [
            'server_time' => $serverTime,
            'full' => $since === '',
            'items' => $items,
            'customers' => $customers,
            'shop' => row('SELECT * FROM shops WHERE id = ?', [$sid]),
        ];
    },

    'sync/push' => function () {
        need('billing');
        $in = input();
        $custResults = [];
        foreach (($in['customers'] ?? []) as $c) {
            try {
                $saved = save_customer($c);
                $custResults[] = ['uuid' => $c['uuid'] ?? null, 'ok' => true, 'id' => (int)$saved['id']];
            } catch (Throwable $e) {
                $custResults[] = ['uuid' => $c['uuid'] ?? null, 'ok' => false, 'error' => $e->getMessage()];
            }
        }
        $saleResults = [];
        foreach (($in['sales'] ?? []) as $s) {
            try {
                $r = create_sale($s, true);
                $saleResults[] = ['uuid' => $r['uuid'], 'ok' => true, 'id' => $r['id'], 'invoice_no' => $r['invoice_no']];
            } catch (Throwable $e) {
                if (db()->inTransaction()) db()->rollBack();
                $saleResults[] = ['uuid' => $s['uuid'] ?? null, 'ok' => false, 'error' => $e->getMessage()];
            }
        }
        return ['customers' => $custResults, 'sales' => $saleResults];
    },
];
