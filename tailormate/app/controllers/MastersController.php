<?php
declare(strict_types=1);

/** Generic CRUD for shop master data. */
final class MastersController extends Controller
{
    private const STATUS = ['status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'disabled' => 'Disabled'], 'list' => true]];

    public const RESOURCES = [
        'tailoring_items' => ['title' => 'Tailoring items', 'single' => 'tailoring item', 'table' => 'tailoring_items', 'perm' => 'tailoring_items.manage', 'icon' => 'scissors',
            'fields' => [
                'name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 6],
                'code' => ['label' => 'Code', 'list' => true, 'col' => 3],
                'price' => ['label' => 'Selling price', 'type' => 'money', 'list' => true, 'col' => 3],
                'tailor_rate' => ['label' => 'Tailor rate (per qty)', 'type' => 'money', 'list' => true, 'col' => 3],
                'cutter_rate' => ['label' => 'Cutter rate (per qty)', 'type' => 'money', 'list' => true, 'col' => 3],
                'measurements' => ['label' => 'Measurement fields (one per line)', 'type' => 'textarea', 'col' => 6, 'hint' => 'e.g. Neck, Chest, Waist, Sleeve, Length'],
            ],
            'refs' => [['invoice_items', 'ref_id', "item_kind = 'tailoring'"]]],
        'materials' => ['title' => 'Materials', 'single' => 'material', 'table' => 'materials', 'perm' => 'materials.manage', 'icon' => 'layers',
            'fields' => [
                'name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 6],
                'code' => ['label' => 'Code', 'list' => true, 'col' => 3],
                'unit' => ['label' => 'Unit', 'list' => true, 'col' => 3, 'default' => 'm', 'hint' => 'm, yard, pcs, pack'],
                'cost_price' => ['label' => 'Cost price', 'type' => 'money', 'list' => true, 'col' => 4],
                'selling_price' => ['label' => 'Selling price', 'type' => 'money', 'list' => true, 'col' => 4],
                'reorder_level' => ['label' => 'Reorder level', 'type' => 'qty', 'col' => 4],
            ],
            'refs' => [['invoice_materials', 'material_id', null], ['invoice_items', 'ref_id', "item_kind = 'material'"], ['stock_movements', 'item_id', "item_type = 'material'"]]],
        'readymade' => ['title' => 'Ready-made items', 'single' => 'ready-made item', 'table' => 'readymade_items', 'perm' => 'readymade.manage', 'icon' => 'shirt',
            'fields' => [
                'name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 6],
                'code' => ['label' => 'Code', 'list' => true, 'col' => 3],
                'size' => ['label' => 'Size', 'list' => true, 'col' => 3],
                'cost_price' => ['label' => 'Cost price', 'type' => 'money', 'list' => true, 'col' => 4],
                'selling_price' => ['label' => 'Selling price', 'type' => 'money', 'list' => true, 'col' => 4],
                'reorder_level' => ['label' => 'Reorder level', 'type' => 'qty', 'col' => 4],
            ],
            'refs' => [['invoice_items', 'ref_id', "item_kind = 'readymade'"], ['stock_movements', 'item_id', "item_type = 'readymade'"]]],
        'rentout' => ['title' => 'Rentout items', 'single' => 'rentout item', 'table' => 'rentout_items', 'perm' => 'rentout.manage', 'icon' => 'calendar',
            'fields' => [
                'name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 6],
                'code' => ['label' => 'Code', 'list' => true, 'col' => 3],
                'size' => ['label' => 'Size', 'list' => true, 'col' => 3],
                'rent_price' => ['label' => 'Rent price', 'type' => 'money', 'list' => true, 'col' => 3],
                'deposit' => ['label' => 'Default deposit', 'type' => 'money', 'list' => true, 'col' => 3],
                'item_condition' => ['label' => 'Condition', 'list' => true, 'col' => 3],
                'branch_id' => ['label' => 'Home branch', 'type' => 'branch', 'col' => 3],
            ],
            'refs' => [['invoice_items', 'ref_id', "item_kind = 'rentout'"]]],
        'statuses' => ['title' => 'Production statuses', 'single' => 'status', 'table' => 'statuses', 'perm' => 'statuses.manage', 'icon' => 'refresh', 'order' => 'sort_order, id',
            'fields' => [
                'name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 4],
                'color' => ['label' => 'Colour', 'type' => 'color', 'list' => true, 'col' => 2, 'default' => '#3b82f6'],
                'sort_order' => ['label' => 'Order', 'type' => 'int', 'list' => true, 'col' => 2],
                'report_group' => ['label' => 'Report group', 'type' => 'select', 'col' => 4, 'list' => true, 'options' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'ready' => 'Ready', 'delivered' => 'Delivered', 'other' => 'Other']],
                'is_pending' => ['label' => 'Initial "Pending" status (materials not yet consumed)', 'type' => 'bool', 'list' => true, 'col' => 6],
                'is_final' => ['label' => 'Final status (completes the item)', 'type' => 'bool', 'list' => true, 'col' => 6],
                'allowed_next' => ['label' => 'Allowed next statuses (leave empty = any)', 'type' => 'statuses', 'col' => 12],
            ],
            'refs' => [['invoice_items', 'status_id', null]]],
        'designations' => ['title' => 'Designations', 'single' => 'designation', 'table' => 'designations', 'perm' => 'designations.manage', 'icon' => 'user',
            'fields' => [
                'name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 6],
                'work_type' => ['label' => 'Work type', 'type' => 'select', 'list' => true, 'col' => 6, 'options' => ['none' => 'Other / office', 'tailor' => 'Tailor', 'cutter' => 'Cutter']],
            ],
            'refs' => [['shop_users', 'designation_id', null]]],
        'expense_categories' => ['title' => 'Expense categories', 'single' => 'category', 'table' => 'expense_categories', 'perm' => 'expenses.manage', 'icon' => 'tag',
            'fields' => ['name' => ['label' => 'Name', 'required' => true, 'list' => true, 'col' => 12]],
            'refs' => [['expenses', 'category_id', null]]],
        'branches' => ['title' => 'Branches', 'single' => 'branch', 'table' => 'branches', 'perm' => 'branches.view', 'icon' => 'branch',
            'perms' => ['add' => 'branches.add', 'edit' => 'branches.edit', 'delete' => 'branches.delete'],
            'fields' => [
                'name' => ['label' => 'Branch name', 'required' => true, 'list' => true, 'col' => 6],
                'code' => ['label' => 'Code', 'list' => true, 'col' => 2],
                'phone' => ['label' => 'Phone', 'list' => true, 'col' => 4],
                'address' => ['label' => 'Address', 'list' => true, 'col' => 12],
            ],
            'refs' => [['invoices', 'branch_id', null], ['stock_balances', 'branch_id', null], ['expenses', 'branch_id', null]]],
    ];

    private function resource(): array
    {
        $type = (string)input('type', '');
        $res = self::RESOURCES[$type] ?? null;
        if (!$res) {
            View::abort(404);
        }
        $res['key'] = $type;
        $res['fields'] += self::STATUS;
        return $res;
    }

    private function perm(array $res, string $action): string
    {
        return $res['perms'][$action] ?? $res['perm'];
    }

    public function index(): void
    {
        $res = $this->resource();
        $this->authorize($res['perm']);
        $q = trim((string)input('q', ''));
        $params = [$this->shopId()];
        $where = 'shop_id = ?';
        if ($q !== '') {
            $where .= ' AND name LIKE ?';
            $params[] = "%$q%";
        }
        $rows = DB::all('SELECT * FROM `' . $res['table'] . '` WHERE ' . $where . ' ORDER BY ' . ($res['order'] ?? 'status, name'), $params);
        $this->render('masters/index', ['title' => $res['title'], 'res' => $res, 'rows' => $rows, 'q' => $q, 'lookups' => $this->lookups()]);
    }

    private function lookups(): array
    {
        return [
            'branches' => DB::all('SELECT id, name FROM branches WHERE shop_id = ? ORDER BY name', [$this->shopId()]),
            'statuses' => DB::all('SELECT id, name, color FROM statuses WHERE shop_id = ? ORDER BY sort_order, id', [$this->shopId()]),
        ];
    }

    public function form(): void
    {
        $res = $this->resource();
        $id = input_int('id');
        $this->authorize($this->perm($res, $id ? 'edit' : 'add'));
        $row = $id ? Tenant::owned($res['table'], $id) : [];
        $this->render('masters/form', ['title' => ($id ? 'Edit ' : 'New ') . $res['single'], 'res' => $res, 'row' => $row, 'lookups' => $this->lookups()]);
    }

    public function save(): void
    {
        $this->requirePost();
        $res = $this->resource();
        $id = input_int('id');
        $this->authorize($this->perm($res, $id ? 'edit' : 'add'));
        $data = [];
        foreach ($res['fields'] as $name => $fd) {
            $type = $fd['type'] ?? 'text';
            $raw = $_POST[$name] ?? null;
            switch ($type) {
                case 'money':
                    $v = round(max(0, (float)$raw), 2);
                    break;
                case 'qty':
                    $v = round(max(0, (float)$raw), 3);
                    break;
                case 'int':
                    $v = (int)$raw;
                    break;
                case 'bool':
                    $v = $raw === '1' ? 1 : 0;
                    break;
                case 'color':
                    $v = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$raw) ? $raw : '#64748b';
                    break;
                case 'select':
                    $v = isset($fd['options'][(string)$raw]) ? (string)$raw : array_key_first($fd['options']);
                    break;
                case 'branch':
                    $v = Tenant::ref('branches', $raw);
                    break;
                case 'statuses':
                    $ids = array_map('intval', (array)$raw);
                    $valid = $ids ? array_map('intval', array_column(DB::all('SELECT id FROM statuses WHERE shop_id = ? AND id IN ' . DB::in($ids), array_merge([$this->shopId()], $ids)), 'id')) : [];
                    $v = $valid ? implode(',', $valid) : null;
                    break;
                case 'textarea':
                    $v = trim((string)$raw) ?: null;
                    break;
                default:
                    $v = mb_substr(trim((string)$raw), 0, 255);
                    $v = $v === '' ? null : $v;
            }
            if (!empty($fd['required']) && ($v === null || $v === '')) {
                throw new DomainException($fd['label'] . ' is required.');
            }
            $data[$name] = $v;
        }
        if ($res['key'] === 'branches' && $id && $data['status'] === 'disabled') {
            $active = (int)DB::value('SELECT COUNT(*) FROM branches WHERE shop_id = ? AND status = "active" AND id <> ?', [$this->shopId(), $id]);
            if ($active === 0) {
                throw new DomainException('At least one branch must stay active.');
            }
        }
        DB::tx(function () use ($res, $id, $data, &$newId) {
            if ($id) {
                Tenant::owned($res['table'], $id);
                DB::update($res['table'], $data + ['updated_at' => now()], 'id = ? AND shop_id = ?', [$id, $this->shopId()]);
                $newId = $id;
            } else {
                $newId = DB::insert($res['table'], $data + ['shop_id' => $this->shopId(), 'created_at' => now()]);
            }
            if ($res['key'] === 'statuses' && $data['is_pending']) {
                DB::run('UPDATE statuses SET is_pending = 0 WHERE shop_id = ? AND id <> ?', [$this->shopId(), $newId]);
            }
            if ($res['key'] === 'branches' && !$id) {
                // Give "all branches" members access automatically; owners already see all.
            }
        });
        Audit::log('master.' . ($id ? 'updated' : 'created'), $res['table'], (int)$newId, ['name' => $data['name'] ?? '']);
        flash('success', ucfirst($res['single']) . ' saved.');
        redirect(url('masters', ['type' => $res['key']]));
    }

    public function delete(): void
    {
        $this->requirePost();
        $res = $this->resource();
        $this->authorize($this->perm($res, 'delete'));
        $row = Tenant::owned($res['table'], input_int('id'));
        foreach ($res['refs'] ?? [] as [$table, $col, $extra]) {
            $used = DB::value("SELECT 1 FROM `$table` WHERE `$col` = ?" . ($extra ? " AND $extra" : '') . ' LIMIT 1', [$row['id']]);
            if ($used) {
                throw new DomainException('"' . $row['name'] . '" is already used in records. Set it to Disabled instead of deleting.');
            }
        }
        if ($res['key'] === 'branches' && (int)DB::value('SELECT COUNT(*) FROM branches WHERE shop_id = ?', [$this->shopId()]) <= 1) {
            throw new DomainException('A shop needs at least one branch.');
        }
        try {
            DB::run('DELETE FROM `' . $res['table'] . '` WHERE id = ? AND shop_id = ?', [$row['id'], $this->shopId()]);
        } catch (PDOException $e) {
            throw new DomainException('"' . $row['name'] . '" is in use and cannot be deleted. Disable it instead.');
        }
        Audit::log('master.deleted', $res['table'], (int)$row['id'], ['name' => $row['name']]);
        flash('success', ucfirst($res['single']) . ' deleted.');
        redirect(url('masters', ['type' => $res['key']]));
    }
}
