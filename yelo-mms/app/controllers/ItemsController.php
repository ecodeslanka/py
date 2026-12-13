<?php
declare(strict_types=1);

final class ItemsController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'items', 'module' => 'items', 'route' => 'items', 'title' => 'Items', 'singular' => 'Item', 'import' => true,
            'order' => 't.item_code', 'search' => ['item_code', 'item_name', 'ref_name', 'manufacturer_code'],
            'list_sql' => "SELECT t.*, c.name category,
                (SELECT COALESCE(SUM(qty_good),0) FROM batch_locations bl WHERE bl.item_id=t.id AND bl.route_id=0) wh_qty,
                (SELECT COALESCE(SUM(qty_good),0) FROM batch_locations bl WHERE bl.item_id=t.id AND bl.route_id<>0) route_qty
                FROM items t JOIN categories c ON c.id=t.category_id WHERE 1=1",
            'columns' => [
                'item_code' => ['label' => 'Code', 'render' => fn($r) => '<a href="' . e(url('items/show', ['id' => $r['id']])) . '">' . e($r['item_code']) . '</a>'],
                'item_name' => 'Item name', 'category' => ['label' => 'Category', 'class' => 'hide-md'],
                'carat' => ['label' => 'Carat', 'class' => 'hide-md'], 'weight_grams' => ['label' => 'Weight (g)', 'type' => 'decimal', 'class' => 'hide-md'],
                'cost_price' => ['label' => 'Cost', 'type' => 'money', 'perm' => 'items.price'],
                'assortment_price' => ['label' => 'Assortment', 'type' => 'money'],
                'ready_cash_price' => ['label' => 'Ready cash', 'type' => 'money'],
                'wh_qty' => ['label' => 'Warehouse', 'type' => 'number', 'render' => fn($r) => '<span class="' . ((int)$r['reorder_level'] > 0 && (int)$r['wh_qty'] <= (int)$r['reorder_level'] ? 'text-red strong' : '') . '">' . qty($r['wh_qty']) . '</span>'],
                'route_qty' => ['label' => 'On routes', 'type' => 'number'],
                'is_active' => ['label' => 'Status', 'type' => 'active'],
            ],
            'filters' => ['category_id' => ['label' => 'Category', 'options' => 'categories'], 'is_active' => ['label' => 'Status', 'options' => [1 => 'Active', 0 => 'Inactive']]],
            'row_actions' => fn($r) => '<a class="icon-btn" title="Details, stock card and price history" href="' . e(url('items/show', ['id' => $r['id']])) . '">' . icon('eye') . '</a>',
            'fields' => [
                'category_id' => ['label' => 'Category', 'type' => 'select', 'options' => 'categories', 'required' => true, 'resolve' => 'SELECT id FROM categories WHERE code=? AND deleted_at IS NULL', 'section' => 'Item'],
                'item_code' => ['label' => 'Item code', 'required' => true, 'unique' => true, 'max' => 40, 'help' => 'Next free code is suggested when you pick a category'],
                'item_name' => ['label' => 'Item name', 'required' => true, 'max' => 200, 'span' => 2],
                'ref_name' => ['label' => 'Reference name', 'max' => 200, 'span' => 2],
                'gold_type' => ['label' => 'Gold type', 'max' => 40],
                'carat' => ['label' => 'Carat', 'max' => 20],
                'weight_grams' => ['label' => 'Weight (g)', 'type' => 'decimal', 'step' => '0.001', 'scale' => 3, 'attrs' => 'data-weight'],
                'weight_lb' => ['label' => 'Weight (lb)', 'type' => 'computed', 'help' => 'Auto = g ÷ 453.592'],
                'reorder_level' => ['label' => 'Reorder level', 'type' => 'number'],
                'reorder_qty' => ['label' => 'Reorder qty', 'type' => 'number'],
                'cost_price' => ['label' => 'Cost price', 'type' => 'decimal', 'perm' => 'items.price', 'section' => 'Prices'],
                'purchase_price' => ['label' => 'Purchase price', 'type' => 'decimal', 'perm' => 'items.price'],
                'assortment_price' => ['label' => 'Assortment price', 'type' => 'decimal', 'perm' => 'items.price'],
                'ready_cash_price' => ['label' => 'Ready cash price', 'type' => 'decimal', 'perm' => 'items.price'],
                'assortment_markup_pct' => ['label' => 'Assortment markup %', 'type' => 'decimal', 'perm' => 'items.price', 'nullable' => true, 'help' => 'Used to suggest prices on GRN'],
                'ready_cash_markup_pct' => ['label' => 'Ready cash markup %', 'type' => 'decimal', 'perm' => 'items.price', 'nullable' => true],
                'warranty' => ['label' => 'Warranty', 'max' => 100, 'section' => 'Manufacturer'],
                'manufacturer_name' => ['label' => 'Manufacturer', 'max' => 150],
                'manufacturer_code' => ['label' => 'Manufacturer code', 'max' => 60],
                'manufacturer_item_name' => ['label' => 'Manufacturer item name', 'max' => 150],
                'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => 1],
            ],
            'in_use' => [
                ['SELECT COUNT(*) FROM batch_locations WHERE item_id=? AND (qty_good>0 OR qty_damaged>0)', 'This item has stock and cannot be deleted.'],
                ['SELECT COUNT(*) FROM sample_items si JOIN samples s ON s.id=si.sample_id WHERE si.item_id=? AND s.deleted_at IS NULL', 'This item is used in samples and cannot be deleted.'],
            ],
            'form_script' => '<script>
(function(){const cat=document.getElementById("f_category_id"),code=document.getElementById("f_item_code"),g=document.getElementById("f_weight_grams"),lb=document.getElementById("f_weight_lb");
const calc=()=>{lb.value=((parseFloat(g.value)||0)/453.592).toFixed(3)};if(g){g.addEventListener("input",calc);calc();}
if(cat&&code&&!code.value){cat.addEventListener("change",async()=>{if(code.value&&code.dataset.auto!=="1")return;const j=await Yelo.api("' . url('items/next-code') . '&category_id="+cat.value);if(j.ok){code.value=j.code;code.dataset.auto="1";}});}})();
</script>',
        ];
    }

    protected function beforeSave(array $d, ?array $old, array &$errors): array
    {
        $g = (float)($d['weight_grams'] ?? 0);
        $d['weight_lb'] = round($g / 453.592, 3);
        $this->pendingPrices = [];
        if ($old && setting('price_approval_required', '0') === '1' && !Auth::can('price_log.approve')) {
            $alert = PriceService::alertPct();
            foreach (PriceService::COLUMNS as $col => $label) {
                if (!array_key_exists($col, $d) || (float)$old[$col] <= 0) continue;
                if (abs(((float)$d[$col] - (float)$old[$col]) / (float)$old[$col] * 100) > $alert) {
                    $this->pendingPrices[$col] = (float)$d[$col];
                    $d[$col] = $old[$col]; // keep the old price until a Manager approves
                }
            }
        }
        return $d;
    }

    private array $pendingPrices = [];

    protected function afterSave(int $id, array $d, ?array $old): void
    {
        if (!$old) {
            return;
        }
        foreach (PriceService::COLUMNS as $col => $label) {
            if (isset($this->pendingPrices[$col])) {
                PriceService::log($id, null, $label, (float)$old[$col], $this->pendingPrices[$col], 'manual', $old['item_code'], 'Item edit', 'pending approval');
                flash('warning', "The $label price change is above the alert limit and waits for Manager approval in the price log.");
            } elseif (array_key_exists($col, $d)) {
                PriceService::log($id, null, $label, (float)$old[$col], (float)$d[$col], 'manual', $old['item_code'], 'Item edit');
            }
        }
    }

    public function nextCode(): void
    {
        Auth::authorize('items.create');
        json_out(['ok' => true, 'code' => CodeService::itemForCategory(input_int('category_id'))]);
    }

    public function show(): void
    {
        Auth::authorize('items.view');
        $item = DB::row('SELECT i.*, c.name category FROM items i JOIN categories c ON c.id=i.category_id WHERE i.id=? AND i.deleted_at IS NULL', [input_int('id')]);
        if (!$item) {
            abort(404);
        }
        $tab = (string)input('tab', 'stock');
        $locations = DB::all("SELECT bl.route_id, COALESCE(CONCAT(r.route_code,' - ',r.route_name),'Warehouse') place, SUM(bl.qty_good) good, SUM(bl.qty_damaged) damaged
            FROM batch_locations bl LEFT JOIN routes r ON r.id=bl.route_id WHERE bl.item_id=? GROUP BY bl.route_id HAVING good<>0 OR damaged<>0 ORDER BY bl.route_id", [$item['id']]);
        $batches = DB::all("SELECT b.*, s.supplier_name, (SELECT SUM(qty_good) FROM batch_locations WHERE batch_id=b.id) on_hand, (SELECT SUM(qty_damaged) FROM batch_locations WHERE batch_id=b.id) damaged
            FROM item_batches b LEFT JOIN suppliers s ON s.id=b.supplier_id WHERE b.item_id=? ORDER BY b.received_date DESC, b.id DESC LIMIT 100", [$item['id']]);
        $prices = DB::all('SELECT l.*, u.name user FROM item_price_logs l LEFT JOIN users u ON u.id=l.created_by WHERE l.item_id=? ORDER BY l.id DESC LIMIT 200', [$item['id']]);
        $from = (string)input('from', date('Y-m-01', strtotime('-2 months')));
        $to = (string)input('to', today());
        $opening = (int)DB::val('SELECT COALESCE(SUM(qty_in-qty_out),0) FROM item_movements WHERE item_id=? AND condition_status=\'good\' AND moved_at < ?', [$item['id'], $from . ' 00:00:00']);
        $moves = DB::all("SELECT m.*, b.batch_no, COALESCE(r.route_code,'WH') place, u.name user FROM item_movements m LEFT JOIN item_batches b ON b.id=m.batch_id LEFT JOIN routes r ON r.id=m.route_id LEFT JOIN users u ON u.id=m.created_by
            WHERE m.item_id=? AND m.moved_at BETWEEN ? AND ? ORDER BY m.id", [$item['id'], $from . ' 00:00:00', $to . ' 23:59:59']);
        view('masters/item_show', compact('item', 'tab', 'locations', 'batches', 'prices', 'moves', 'from', 'to', 'opening') + ['title' => $item['item_code']]);
    }
}
