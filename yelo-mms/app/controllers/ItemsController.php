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
                'category' => ['label' => 'Category', 'class' => 'hide-md'],
                'item_code' => ['label' => 'Item code', 'render' => fn($r) => '<a href="' . e(url('items/show', ['id' => $r['id']])) . '">' . e($r['item_code']) . '</a>'],
                'item_name' => ['label' => 'Item name', 'render' => fn($r) => e($r['item_name']) . (($r['ref_name'] ?? '') !== '' ? '<div><span class="ref-si">' . e($r['ref_name']) . '</span></div>' : '')],
                'purchase_price' => ['label' => 'Price', 'type' => 'money', 'perm' => 'items.price'],
                'assortment_price' => ['label' => 'Assortment price', 'type' => 'money'],
                'ready_cash_price' => ['label' => 'Ready cash price', 'type' => 'money'],
                'warranty' => ['label' => 'Warranty', 'class' => 'hide-md'],
                'wh_qty' => ['label' => 'Warehouse', 'type' => 'number'],
                'route_qty' => ['label' => 'On routes', 'type' => 'number'],
                'is_active' => ['label' => 'Status', 'type' => 'active'],
            ],
            'filters' => ['category_id' => ['label' => 'Category', 'options' => 'categories'], 'is_active' => ['label' => 'Status', 'options' => [1 => 'Active', 0 => 'Inactive']]],
            'row_actions' => fn($r) => '<a class="icon-btn" title="Details, stock card and price history" href="' . e(url('items/show', ['id' => $r['id']])) . '">' . icon('eye') . '</a>',
            // Same fields as the old system's item screen.
            'fields' => [
                'category_id' => ['label' => 'Category', 'type' => 'select', 'options' => 'categories', 'required' => true, 'resolve' => 'SELECT id FROM categories WHERE code=? AND deleted_at IS NULL'],
                'item_code' => ['label' => 'Item code', 'required' => true, 'auto' => true, 'unique' => true, 'max' => 40, 'attrs' => 'readonly', 'help' => 'Made from the category: CODE-001, CODE-002 …'],
                'item_name' => ['label' => 'Item name', 'required' => true, 'max' => 200, 'span' => 2],
                'ref_name' => ['label' => 'Reference name (Sinhala)', 'max' => 200, 'span' => 2, 'help' => 'Type in Sinhala. Typed with the FM keys like in the old system? Press "FM → Sinhala".'],
                'purchase_price' => ['label' => 'Purchase price', 'type' => 'decimal', 'required' => true, 'perm' => 'items.price'],
                'assortment_price' => ['label' => 'Assortment price', 'type' => 'decimal', 'perm' => 'items.price'],
                'ready_cash_price' => ['label' => 'Ready cash price', 'type' => 'decimal', 'perm' => 'items.price'],
                'warranty' => ['label' => 'Warranty', 'type' => 'select', 'options' => ['No' => 'No', 'Yes' => 'Yes'], 'blank' => false],
                'manufacturer_name' => ['label' => 'Manufacturer name', 'max' => 150, 'section' => 'Manufacturer'],
                'manufacturer_code' => ['label' => 'Manufacturer code', 'max' => 60],
                'manufacturer_item_name' => ['label' => 'Manufacturer item name', 'max' => 150, 'span' => 2],
                'item_image' => ['label' => 'Upload image', 'type' => 'image', 'dir' => 'uploads/items', 'span' => 2],
                'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => 1],
            ],
            'in_use' => [
                ['SELECT COUNT(*) FROM batch_locations WHERE item_id=? AND (qty_good>0 OR qty_damaged>0)', 'This item has stock and cannot be deleted.'],
                ['SELECT COUNT(*) FROM sample_items si JOIN samples s ON s.id=si.sample_id WHERE si.item_id=? AND s.deleted_at IS NULL', 'This item is used in samples and cannot be deleted.'],
            ],
            'form_script' => '<script>
(function(){const cat=document.getElementById("f_category_id"),code=document.getElementById("f_item_code"),id=document.querySelector("input[name=id]");
if(!cat||!code||+id.value)return;const fill=async()=>{if(!cat.value){code.value="";return;}const j=await Yelo.api("' . url('items/next-code') . '&category_id="+cat.value);if(j.ok)code.value=j.code;};
cat.addEventListener("change",fill);if(cat.value&&!code.value)fill();})();
</script>
<script src="' . e(asset('js/fm-sinhala.js')) . '"></script>
<script>
(function(){const ref=document.getElementById("f_ref_name");if(!ref||!window.FmSinhala)return;ref.classList.add("si");
const box=document.createElement("div");box.className="fm-help mt-xs small";box.innerHTML="<button type=\\"button\\" class=\\"btn btn-sm\\">FM → Sinhala</button><span class=\\"muted\\"></span>";
ref.insertAdjacentElement("afterend",box);const btn=box.querySelector("button"),prev=box.querySelector("span");
const show=()=>{const v=ref.value.trim();const fm=v!==""&&!FmSinhala.isUnicode(v);box.hidden=!fm;prev.textContent=fm?"will be: "+FmSinhala.toUnicode(v):"";prev.classList.add("si");};
btn.addEventListener("click",()=>{ref.value=FmSinhala.toUnicode(ref.value);show();ref.focus();});ref.addEventListener("input",show);show();})();
</script>',
        ];
    }

    protected function beforeSave(array $d, ?array $old, array &$errors): array
    {
        if (!$old && !empty($d['category_id'])) {
            // the code follows the category (old rule); made again here when it is empty, from another
            // category, or was taken meanwhile by another user
            $prefix = (string)DB::val('SELECT code FROM categories WHERE id=?', [$d['category_id']]) . '-';
            $code = (string)($d['item_code'] ?? '');
            if ($code === '' || !str_starts_with($code, $prefix) || DB::val('SELECT id FROM items WHERE item_code=?', [$code])) {
                $d['item_code'] = CodeService::itemForCategory((int)$d['category_id']);
            }
        }
        if (array_key_exists('warranty', $d) && !in_array($d['warranty'], ['Yes', 'No'], true)) {
            $d['warranty'] = in_array(strtolower((string)$d['warranty']), ['yes', 'y', '1'], true) ? 'Yes' : 'No';
        }
        if (array_key_exists('purchase_price', $d) && (!$old || (float)$old['cost_price'] <= 0)) {
            $d['cost_price'] = $d['purchase_price']; // cost starts at the purchase price; GRNs keep it up to date
        }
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
