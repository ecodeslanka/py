<?php
declare(strict_types=1);

/** Superadmin platform area. */
final class AdminController extends Controller
{
    protected bool $needsShop = false;

    public function __construct()
    {
        if (Auth::user() && !Auth::isSuperadmin()) {
            View::abort(403, 'Superadmin access only.');
        }
    }

    public function index(): void
    {
        $shops = DB::all('SELECT * FROM shops');
        $states = ['active' => 0, 'trial' => 0, 'expired' => 0, 'disabled' => 0];
        foreach ($shops as $s) {
            $states[Tenant::subscriptionState($s)]++;
        }
        $expiring = DB::all('SELECT * FROM shops WHERE status = "active" AND unlimited = 0 AND COALESCE(active_until, trial_ends_at) BETWEEN ? AND ? ORDER BY COALESCE(active_until, trial_ends_at)',
            [today(), date('Y-m-d', strtotime('+14 days'))]);
        $this->render('admin/index', [
            'title' => 'Platform Dashboard', 'states' => $states, 'total' => count($shops), 'expiring' => $expiring,
            'users' => (int)DB::value('SELECT COUNT(*) FROM users WHERE email NOT LIKE "%.invalid"'),
            'invoices' => (int)DB::value('SELECT COUNT(*) FROM invoices'),
            'invoices30' => (int)DB::value('SELECT COUNT(*) FROM invoices WHERE created_at >= ?', [date('Y-m-d', strtotime('-30 days'))]),
            'recent' => DB::all('SELECT s.*, u.name AS owner_name FROM shops s LEFT JOIN users u ON u.id = s.owner_user_id ORDER BY s.id DESC LIMIT 8'),
            'updates' => DB::all('SELECT * FROM system_updates ORDER BY id DESC LIMIT 3'),
        ]);
    }

    public function shops(): void
    {
        $q = trim((string)input('q', ''));
        $params = [];
        $where = '1=1';
        if ($q !== '') {
            $where .= ' AND (s.name LIKE ? OR s.phone LIKE ? OR s.email LIKE ? OR u.email LIKE ?)';
            $params = array_fill(0, 4, "%$q%");
        }
        $p = paginate((int)DB::value("SELECT COUNT(*) FROM shops s LEFT JOIN users u ON u.id = s.owner_user_id WHERE $where", $params));
        $rows = DB::all("SELECT s.*, u.name AS owner_name, u.email AS owner_email,
                                (SELECT COUNT(*) FROM branches b WHERE b.shop_id = s.id) AS branches,
                                (SELECT COUNT(*) FROM shop_users su WHERE su.shop_id = s.id AND su.status = 'active') AS staff,
                                (SELECT COUNT(*) FROM invoices i WHERE i.shop_id = s.id) AS invoices,
                                (SELECT MAX(i.created_at) FROM invoices i WHERE i.shop_id = s.id) AS last_invoice
                         FROM shops s LEFT JOIN users u ON u.id = s.owner_user_id WHERE $where ORDER BY s.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        $state = (string)input('state', '');
        if ($state !== '') {
            $rows = array_values(array_filter($rows, fn($r) => Tenant::subscriptionState($r) === $state));
        }
        $this->render('admin/shops', ['title' => 'Shops', 'rows' => $rows, 'p' => $p, 'q' => $q, 'state' => $state]);
    }

    public function shopNew(): void
    {
        if (is_post()) {
            $name = trim((string)input('shop_name'));
            $owner = trim((string)input('owner_name'));
            $email = strtolower(trim((string)input('email')));
            $pass = (string)($_POST['password'] ?? '');
            if ($name === '' || $owner === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Shop name, owner name and a valid email are required.');
            }
            $existing = DB::value('SELECT id FROM users WHERE email = ?', [$email]);
            if (!$existing && strlen($pass) < 8) {
                throw new DomainException('Set an owner password of at least 8 characters.');
            }
            $id = ShopProvisioner::create(
                ['name' => $name, 'phone' => trim((string)input('phone')), 'address' => trim((string)input('address')), 'unlimited' => input('unlimited') === '1'],
                ['name' => $owner, 'email' => $email, 'mobile' => trim((string)input('phone')), 'password' => $pass ?: bin2hex(random_bytes(8))],
                input('demo') === '1'
            );
            flash('success', 'Shop created.' . ($existing ? ' The existing account ' . $email . ' was linked as owner.' : ''));
            redirect(url('admin/shop', ['id' => $id]));
        }
        $this->render('admin/shop_new', ['title' => 'New Shop']);
    }

    public function shop(): void
    {
        $shop = DB::one('SELECT s.*, u.name AS owner_name, u.email AS owner_email, u.mobile AS owner_mobile FROM shops s LEFT JOIN users u ON u.id = s.owner_user_id WHERE s.id = ?', [input_int('id')]);
        if (!$shop) {
            View::abort(404);
        }
        if (is_post()) {
            $data = [
                'name' => trim((string)input('name')) ?: $shop['name'],
                'status' => input('status') === 'disabled' ? 'disabled' : 'active',
                'trial_ends_at' => input_date('trial_ends_at'),
                'active_until' => input_date('active_until'),
                'unlimited' => input('unlimited') === '1' ? 1 : 0,
                'phone' => trim((string)input('phone')) ?: null,
                'updated_at' => now(),
            ];
            DB::update('shops', $data, 'id = ?', [$shop['id']]);
            if (($np = (string)($_POST['owner_password'] ?? '')) !== '') {
                if (strlen($np) < 8) {
                    throw new DomainException('Owner password must be at least 8 characters.');
                }
                DB::update('users', ['password_hash' => password_hash($np, PASSWORD_DEFAULT)], 'id = ?', [$shop['owner_user_id']]);
                Audit::log('superadmin.owner_password_reset', 'shop', (int)$shop['id'], [], (int)$shop['id']);
            }
            Audit::log('superadmin.shop_updated', 'shop', (int)$shop['id'], array_intersect_key($data, array_flip(['status', 'trial_ends_at', 'active_until', 'unlimited'])), (int)$shop['id']);
            flash('success', 'Shop updated.');
            redirect(url('admin/shop', ['id' => $shop['id']]));
        }
        $this->render('admin/shop', [
            'title' => $shop['name'], 'shop' => $shop,
            'payments' => DB::all('SELECT p.*, u.name AS by_name FROM shop_payment_records p LEFT JOIN users u ON u.id = p.created_by WHERE p.shop_id = ? ORDER BY p.paid_at DESC, p.id DESC', [$shop['id']]),
            'stats' => [
                'branches' => (int)DB::value('SELECT COUNT(*) FROM branches WHERE shop_id = ?', [$shop['id']]),
                'staff' => (int)DB::value('SELECT COUNT(*) FROM shop_users WHERE shop_id = ? AND status = "active"', [$shop['id']]),
                'customers' => (int)DB::value('SELECT COUNT(*) FROM customers WHERE shop_id = ?', [$shop['id']]),
                'invoices' => (int)DB::value('SELECT COUNT(*) FROM invoices WHERE shop_id = ?', [$shop['id']]),
                'receipts' => (float)DB::value('SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE shop_id = ?', [$shop['id']]),
            ],
        ]);
    }

    public function shopPayment(): void
    {
        $this->requirePost();
        $shopId = input_int('shop_id');
        if (!DB::value('SELECT id FROM shops WHERE id = ?', [$shopId])) {
            View::abort(404);
        }
        $to = input_date('period_to');
        DB::insert('shop_payment_records', [
            'shop_id' => $shopId, 'amount' => input_dec('amount'), 'paid_at' => input_date('paid_at', today()),
            'period_from' => input_date('period_from'), 'period_to' => $to,
            'description' => mb_substr(trim((string)input('description', '')), 0, 255) ?: null, 'created_by' => Auth::id(), 'created_at' => now(),
        ]);
        if ($to && input('extend') === '1') {
            DB::update('shops', ['active_until' => $to, 'updated_at' => now()], 'id = ? AND (active_until IS NULL OR active_until < ?)', [$shopId, $to]);
        }
        Audit::log('superadmin.shop_payment', 'shop', $shopId, ['amount' => input_dec('amount'), 'to' => $to], $shopId);
        flash('success', 'Payment record added.');
        redirect(url('admin/shop', ['id' => $shopId]));
    }

    public function content(): void
    {
        $this->render('admin/content', [
            'title' => 'Login Content & Training',
            'slides' => DB::all('SELECT * FROM login_slides ORDER BY sort_order, id'),
            'clients' => DB::all('SELECT * FROM our_clients ORDER BY sort_order, id'),
            'videos' => DB::all('SELECT * FROM training_videos ORDER BY sort_order, id'),
        ]);
    }

    public function contentSave(): void
    {
        $this->requirePost();
        $kind = (string)input('kind');
        $ts = now();
        $sort = input_int('sort_order');
        if ($kind === 'slide') {
            $title = trim((string)input('title'));
            if ($title === '') throw new DomainException('Title is required.');
            DB::insert('login_slides', ['title' => mb_substr($title, 0, 150), 'description' => mb_substr(trim((string)input('description')), 0, 255) ?: null,
                'image' => Uploader::image('image', 'slides'), 'sort_order' => $sort, 'created_at' => $ts]);
        } elseif ($kind === 'client') {
            $name = trim((string)input('name'));
            if ($name === '') throw new DomainException('Name is required.');
            $site = trim((string)input('website'));
            DB::insert('our_clients', ['name' => mb_substr($name, 0, 150), 'website' => filter_var($site, FILTER_VALIDATE_URL) ? $site : null,
                'logo' => Uploader::image('logo', 'clients'), 'sort_order' => $sort, 'created_at' => $ts]);
        } elseif ($kind === 'video') {
            $title = trim((string)input('title'));
            $urlV = trim((string)input('video_url'));
            if ($title === '' || !filter_var($urlV, FILTER_VALIDATE_URL) || !preg_match('#^https://#', $urlV)) throw new DomainException('Title and a valid https video URL are required.');
            DB::insert('training_videos', ['title' => mb_substr($title, 0, 150), 'description' => mb_substr(trim((string)input('description')), 0, 255) ?: null,
                'video_url' => $urlV, 'sort_order' => $sort, 'created_at' => $ts]);
        } else {
            View::abort(404);
        }
        flash('success', 'Saved.');
        redirect(url('admin/content'));
    }

    public function contentAction(): void
    {
        $this->requirePost();
        $tables = ['slide' => 'login_slides', 'client' => 'our_clients', 'video' => 'training_videos'];
        $table = $tables[(string)input('kind')] ?? null;
        if (!$table) View::abort(404);
        $row = DB::one("SELECT * FROM `$table` WHERE id = ?", [input_int('id')]);
        if (!$row) View::abort(404);
        if (input('do') === 'delete') {
            Uploader::delete($row['image'] ?? $row['logo'] ?? null);
            DB::run("DELETE FROM `$table` WHERE id = ?", [$row['id']]);
        } else {
            DB::update($table, ['status' => $row['status'] === 'active' ? 'disabled' : 'active', 'updated_at' => now()], 'id = ?', [$row['id']]);
        }
        flash('success', 'Updated.');
        redirect(url('admin/content'));
    }

    public function settings(): void
    {
        if (is_post()) {
            set_setting('allow_registration', input('allow_registration') === '1' ? '1' : '0');
            set_setting('trial_days', (string)max(0, min(365, input_int('trial_days', 14))));
            set_setting('support_name', mb_substr(trim((string)input('support_name')), 0, 100));
            set_setting('support_phone', mb_substr(trim((string)input('support_phone')), 0, 40));
            Audit::log('superadmin.settings', 'system', null, [], null);
            flash('success', 'Platform settings saved.');
            redirect(url('admin/settings'));
        }
        $this->render('admin/settings', ['title' => 'Platform Settings']);
    }

    public function backups(): void
    {
        if (is_post()) {
            @set_time_limit(300);
            $name = 'db-manual-' . date('Ymd-His') . '.sql';
            Backup::databaseTo(Backup::dir() . '/' . $name);
            Audit::log('superadmin.backup', 'system', null, ['file' => $name], null);
            flash('success', 'Database backup created: ' . $name);
            redirect(url('admin/backups'));
        }
        $this->render('admin/backups', ['title' => 'Backups', 'files' => Backup::list()]);
    }

    public function download(): void
    {
        $name = Backup::safeName((string)input('f', ''));
        if (!$name) View::abort(404);
        Audit::log('superadmin.backup_download', 'system', null, ['file' => $name], null);
        $path = Backup::dir() . '/' . $name;
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function deleteBackup(): void
    {
        $this->requirePost();
        $name = Backup::safeName((string)input('f', ''));
        if (!$name) View::abort(404);
        unlink(Backup::dir() . '/' . $name);
        flash('success', 'Backup deleted.');
        redirect(url('admin/backups'));
    }

    public function audit(): void
    {
        $where = '1=1';
        $params = [];
        if ($s = input_int('shop_id')) {
            $where .= ' AND a.shop_id = ?';
            $params[] = $s;
        }
        if ($q = trim((string)input('q', ''))) {
            $where .= ' AND (a.action LIKE ? OR a.entity LIKE ? OR u.name LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $p = paginate((int)DB::value("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $where", $params), 50);
        $rows = DB::all("SELECT a.*, u.name AS user_name, s.name AS shop_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN shops s ON s.id = a.shop_id
                         WHERE $where ORDER BY a.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        $this->render('admin/audit', ['title' => 'Audit Log', 'rows' => $rows, 'p' => $p, 'shops' => DB::all('SELECT id, name FROM shops ORDER BY name')]);
    }
}
