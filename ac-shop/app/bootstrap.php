<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '7.4.0'); // bump on every release — System Update compares it
$CONFIG = require APP_ROOT . '/config.php';
date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Colombo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('acshop_sess');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ------------------------------------------------------------------ DB
 * SaaS / multi-shop design
 *   Platform tables (shared): tenants, users, platform_settings, tenant_log
 *   Shop tables (one set per shop, prefixed):  t{shopId}_invoices, t{shopId}_items, ...
 * Every query goes through TenantPDO, which adds the current shop's prefix to the
 * shop tables, so one shop can never read or change another shop's data.
 */
class TenantPDO extends PDO
{
    public const TABLES = ['settings', 'warranties', 'items', 'item_warranties', 'item_services', 'item_serials', 'stock_log', 'customers',
        'invoices', 'invoice_items', 'invoice_item_warranties', 'invoice_payments', 'service_schedules', 'warranty_claims', 'sms_log',
        // v5
        'item_types', 'units', 'suppliers', 'grns', 'grn_items', 'supplier_payments', 'third_parties', 'jobs', 'job_items',
        'expense_categories', 'expenses', 'petty_cash',
        // v8
        'agreements', 'agreement_units', 'agreement_visits',
        // v9
        'stock_batches', 'stock_batch_moves',
        // v11
        'tp_payments', 'tp_payment_lines', 'roles'];
    public string $prefix = '';
    /** true = run SQL exactly as written (platform installer / shop deletion only) */
    public bool $raw = false;

    public function t(string $sql): string
    {
        if ($this->raw) return $sql;
        static $re = null;
        $re ??= '/\b(FROM|JOIN|INTO|UPDATE|TABLE|EXISTS)(\s+)`?(' . implode('|', self::TABLES) . ')`?(?![\w`])/i';
        return preg_replace_callback($re, function ($m) {
            if ($this->prefix === '') throw new RuntimeException('No shop selected for query on table "' . $m[3] . '".');
            return $m[1] . $m[2] . '`' . $this->prefix . strtolower($m[3]) . '`';
        }, $sql);
    }
    public function prepare(string $query, array $options = []): PDOStatement|false { return parent::prepare($this->t($query), $options); }
    public function exec(string $statement): int|false { return parent::exec($this->t($statement)); }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return $fetchMode === null ? parent::query($this->t($query)) : parent::query($this->t($query), $fetchMode, ...$fetchModeArgs);
    }
}

function db(): TenantPDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $host = $CONFIG['db_host'];
    $port = (int)($CONFIG['db_port'] ?? 3306);
    $name = $CONFIG['db_name'];
    try {
        $pdo = new TenantPDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $CONFIG['db_user'], $CONFIG['db_pass'], $opts);
    } catch (PDOException $ex) {
        // Database does not exist yet -> create it
        if (str_contains($ex->getMessage(), 'Unknown database')) {
            $tmp = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $CONFIG['db_user'], $CONFIG['db_pass'], $opts);
            $tmp->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new TenantPDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $CONFIG['db_user'], $CONFIG['db_pass'], $opts);
        } else {
            http_response_code(500);
            exit('<h2 style="font-family:sans-serif">Database connection failed</h2><p style="font-family:sans-serif">Check the database settings in <b>config.php</b>.<br><small>' . htmlspecialchars($ex->getMessage()) . '</small></p>');
        }
    }
    // keep MySQL dates (NOW/CURDATE) in the same time zone as PHP
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    $pdo->raw = true;
    try { platform_install($pdo); } finally { $pdo->raw = false; }
    return $pdo;
}

/* ------------------------------------------------------------ platform */
const PLATFORM_DB_VERSION = 1;

/** Create the shared SaaS tables; upgrades an old single-shop database into shop #1 */
function platform_install(PDO $pdo): void
{
    $hasTenants = (bool)$pdo->query("SHOW TABLES LIKE 'tenants'")->fetchColumn();
    if ($hasTenants && (int)$pdo->query("SELECT svalue FROM platform_settings WHERE skey='db_version'")->fetchColumn() >= PLATFORM_DB_VERSION) return;

    $legacy = !$hasTenants && $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn() && $pdo->query("SHOW TABLES LIKE 'settings'")->fetchColumn();

    $pdo->exec("CREATE TABLE IF NOT EXISTS platform_settings (skey VARCHAR(80) NOT NULL PRIMARY KEY, svalue MEDIUMTEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tenants (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(150) NOT NULL,
      owner_name VARCHAR(120) NULL,
      email VARCHAR(150) NULL,
      mobile VARCHAR(30) NULL,
      address VARCHAR(255) NULL,
      status ENUM('trial','active','suspended') NOT NULL DEFAULT 'trial',
      trial_days INT NOT NULL DEFAULT 14,
      expires_on DATE NULL,
      plan_name VARCHAR(80) NULL,
      max_users INT NOT NULL DEFAULT 0,
      notes TEXT NULL,
      last_active DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY (status), KEY (expires_on)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_log (
      id INT AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT NOT NULL,
      user_id INT NULL,
      action VARCHAR(60) NOT NULL,
      details VARCHAR(255) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY (tenant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
      id INT AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT NULL,
      user_type ENUM('superadmin','admin','staff') NOT NULL DEFAULT 'staff',
      username VARCHAR(60) NOT NULL UNIQUE,
      full_name VARCHAR(120) NULL,
      email VARCHAR(150) NULL,
      description VARCHAR(255) NULL,
      password_hash VARCHAR(255) NOT NULL,
      active TINYINT(1) NOT NULL DEFAULT 1,
      last_login DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY (tenant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // users table from the single-shop version
    if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'tenant_id'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE users ADD tenant_id INT NULL AFTER id, ADD email VARCHAR(150) NULL AFTER full_name, ADD KEY (tenant_id)");
    }
    $pdo->exec("ALTER TABLE users MODIFY user_type ENUM('superadmin','admin','staff') NOT NULL DEFAULT 'staff'");

    if ($legacy) {
        // Old single-shop install -> becomes shop #1 (active, no expiry); its data is kept as is.
        $shop = (string)($pdo->query("SELECT svalue FROM settings WHERE skey='shop_name'")->fetchColumn() ?: 'My AC Shop');
        $pdo->prepare("INSERT INTO tenants (id, name, status, trial_days, expires_on, notes) VALUES (1, ?, 'active', 0, NULL, 'Upgraded from the single-shop version')")->execute([$shop]);
        $ren = [];
        foreach (TenantPDO::TABLES as $t) if ($pdo->query("SHOW TABLES LIKE '$t'")->fetchColumn()) $ren[] = "`$t` TO `t1_$t`";
        if ($ren) $pdo->exec('RENAME TABLE ' . implode(', ', $ren));
        $pdo->exec("UPDATE users SET tenant_id = 1 WHERE tenant_id IS NULL AND user_type <> 'superadmin'");
    }

    $defaults = [
        'platform_name' => 'AC Shop Cloud',
        'platform_tagline' => 'AC shop management in your pocket',
        'default_trial_days' => '14',
        'allow_registration' => '1',
        'support_mobile' => '',
        'support_email' => '',
        'expired_message' => 'Your subscription has ended. Please contact us to renew — your data is safe and will be available again as soon as your account is renewed.',
    ];
    $st = $pdo->prepare("INSERT IGNORE INTO platform_settings (skey, svalue) VALUES (?,?)");
    foreach ($defaults as $k => $v) $st->execute([$k, $v]);

    // Super administrator: superadmin / super123  (change it after the first sign-in)
    if (!$pdo->query("SELECT COUNT(*) FROM users WHERE user_type='superadmin'")->fetchColumn()) {
        $un = $pdo->query("SELECT COUNT(*) FROM users WHERE username='superadmin'")->fetchColumn() ? 'superadmin' . random_int(10, 99) : 'superadmin';
        $pdo->prepare("INSERT INTO users (tenant_id, user_type, username, full_name, description, password_hash) VALUES (NULL,'superadmin',?,'Super Administrator','Platform owner',?)")
            ->execute([$un, password_hash('super123', PASSWORD_DEFAULT)]);
    }
    $pdo->exec("INSERT INTO platform_settings (skey, svalue) VALUES ('db_version','" . PLATFORM_DB_VERSION . "') ON DUPLICATE KEY UPDATE svalue='" . PLATFORM_DB_VERSION . "'");
}

function platform_setting(string $k, $d = '')
{
    static $s = null;
    if ($s === null) {
        $s = [];
        foreach (db()->query("SELECT skey, svalue FROM platform_settings") as $r) $s[$r['skey']] = $r['svalue'];
    }
    return ($s[$k] ?? '') !== '' ? $s[$k] : $d;
}
function save_platform_setting(string $k, $v): void
{
    db()->prepare("INSERT INTO platform_settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)")->execute([$k, (string)$v]);
}

/* ------------------------------------------------------------- tenants */
$__tenant = null;

/** Switch every following query to the tables of shop $id (creates / upgrades its tables when needed) */
function set_tenant(int $id): ?array
{
    global $__tenant, $__settings;
    $t = $id > 0 ? row("SELECT * FROM tenants WHERE id=?", [$id]) : null;
    $__tenant = $t;
    $__settings = null;
    db()->prefix = $t ? 't' . (int)$t['id'] . '_' : '';
    if ($t) {
        tenant_install_if_needed(db(), $t);
        migrate(db());
    }
    return $t;
}
function tenant(): ?array { global $__tenant; return $__tenant; }
function tenant_id(): int { return (int)(tenant()['id'] ?? 0); }

/** today .. expiry; null = never expires */
function tenant_days_left(?array $t = null): ?int
{
    $t ??= tenant();
    if (!$t || empty($t['expires_on'])) return null;
    return (int)floor((strtotime($t['expires_on']) - strtotime(date('Y-m-d'))) / 86400);
}
/** trial | active | expired | suspended */
function tenant_state(?array $t = null): string
{
    $t ??= tenant();
    if (!$t) return 'none';
    if ($t['status'] === 'suspended') return 'suspended';
    $left = tenant_days_left($t);
    if ($left !== null && $left < 0) return 'expired';
    return $t['status'];
}
function tenant_can_use(?array $t = null): bool { return in_array(tenant_state($t), ['trial', 'active'], true); }

function tenant_log(int $tenantId, string $action, string $details = ''): void
{
    q("INSERT INTO tenant_log (tenant_id, user_id, action, details) VALUES (?,?,?,?)", [$tenantId, user()['id'] ?? null, $action, mb_substr($details, 0, 255)]);
}

/** Create a new shop with its own tables, default settings and first admin user. Returns the shop id. */
function create_tenant(array $shop, array $admin, int $trialDays, string $status = 'trial'): int
{
    $expires = $status === 'trial' || $trialDays > 0 ? date('Y-m-d', strtotime('+' . max(0, $trialDays) . ' days')) : null;
    q("INSERT INTO tenants (name, owner_name, email, mobile, address, status, trial_days, expires_on) VALUES (?,?,?,?,?,?,?,?)",
        [$shop['name'], $admin['full_name'] ?? '', $shop['email'] ?? '', $shop['mobile'] ?? '', $shop['address'] ?? '', $status, $trialDays, $expires]);
    $tid = (int)db()->lastInsertId();
    q("INSERT INTO users (tenant_id, user_type, username, full_name, email, description, password_hash) VALUES (?,?,?,?,?,?,?)",
        [$tid, 'admin', $admin['username'], $admin['full_name'] ?? '', $shop['email'] ?? '', 'Shop owner', password_hash($admin['password'], PASSWORD_DEFAULT)]);
    $uid = (int)db()->lastInsertId();
    $prev = tenant_id();
    set_tenant($tid); // creates the tables
    foreach (['shop_name' => $shop['name'], 'mobile1' => $shop['mobile'] ?? '', 'email' => $shop['email'] ?? '', 'address' => $shop['address'] ?? ''] as $k => $v) save_setting($k, $v);
    set_tenant($prev);
    tenant_log($tid, 'created', ($status === 'trial' ? "Trial $trialDays days" : ucfirst($status)) . ($expires ? ", expires $expires" : '') . " · admin user #$uid");
    return $tid;
}

/** Drop every table of a shop and remove it */
function delete_tenant(int $id): void
{
    if ($id <= 0) return;
    if (tenant_id() === $id) set_tenant(0);
    db()->raw = true;
    try { foreach (TenantPDO::TABLES as $t) db()->exec("DROP TABLE IF EXISTS `t{$id}_$t`"); } finally { db()->raw = false; }
    q("DELETE FROM users WHERE tenant_id=?", [$id]);
    q("DELETE FROM tenants WHERE id=?", [$id]);
    q("DELETE FROM tenant_log WHERE tenant_id=?", [$id]);
    $dir = APP_ROOT . '/uploads/t' . $id;
    if (is_dir($dir)) { foreach (glob($dir . '/*') ?: [] as $f) @unlink($f); @rmdir($dir); }
}

/** Small upgrades for shop tables created by older versions */
function migrate(PDO $pdo): void
{
    $v = (int)$pdo->query("SELECT svalue FROM settings WHERE skey='db_version'")->fetchColumn();
    if ($v >= 11) return;
    if ($v < 2) migrate_v2($pdo);
    if ($v < 3) migrate_v3($pdo);
    // v4: installation date — services are counted from it
    if (!$pdo->query("SHOW COLUMNS FROM invoices LIKE 'installation_date'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE invoices ADD installation_date DATE NULL AFTER doc_date");
        $pdo->exec("UPDATE invoices SET installation_date = doc_date WHERE doc_type='invoice'");
    }
    if ($v < 5) migrate_v5($pdo);
    migrate_v6($pdo);
    migrate_v7($pdo);
    migrate_v8($pdo);
    migrate_v9($pdo);
    migrate_v10($pdo);
    migrate_v11($pdo);
    $pdo->exec("INSERT INTO settings (skey, svalue) VALUES ('db_version','11') ON DUPLICATE KEY UPDATE svalue='11'");
}

/** v11: third-party company payments (many invoices at once, with deductions) and user roles / permissions */
function migrate_v11(PDO $pdo): void
{
    $col = fn($t, $c) => (bool)$pdo->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetchColumn();
    if (!$col('invoices', 'third_party_id')) {
        $pdo->exec("ALTER TABLE invoices ADD third_party_id INT NULL, ADD KEY (third_party_id)");
        $pdo->exec("UPDATE invoices i JOIN jobs j ON j.id=i.job_id SET i.third_party_id=j.third_party_id WHERE j.third_party_id IS NOT NULL");
        $pdo->exec("UPDATE invoices i JOIN jobs j ON j.invoice_id=i.id SET i.third_party_id=j.third_party_id WHERE i.third_party_id IS NULL AND j.third_party_id IS NOT NULL");
    }
    // deductions (WHT / commission) are stored as invoice payments with method 'deduction'
    $pdo->exec("ALTER TABLE invoice_payments MODIFY method VARCHAR(20) NOT NULL DEFAULT 'cash'");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tp_payments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      pay_no VARCHAR(30) NOT NULL,
      third_party_id INT NOT NULL,
      pay_date DATE NOT NULL,
      method VARCHAR(20) NOT NULL DEFAULT 'bank',
      amount DECIMAL(14,2) NOT NULL DEFAULT 0,
      deduction DECIMAL(14,2) NOT NULL DEFAULT 0,
      ded_type VARCHAR(10) NULL,
      ded_value DECIMAL(14,2) NULL,
      ded_note VARCHAR(150) NULL,
      reference VARCHAR(100) NULL,
      cheque_date DATE NULL,
      remark VARCHAR(255) NULL,
      n_invoices INT NOT NULL DEFAULT 0,
      created_by INT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      KEY (third_party_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tp_payment_lines (
      id INT AUTO_INCREMENT PRIMARY KEY,
      tp_payment_id INT NOT NULL,
      invoice_id INT NOT NULL,
      amount DECIMAL(14,2) NOT NULL DEFAULT 0,
      deduction DECIMAL(14,2) NOT NULL DEFAULT 0,
      KEY (tp_payment_id), KEY (invoice_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(60) NOT NULL,
      description VARCHAR(255) NULL,
      perms TEXT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if (!$col('users', 'role_id')) $pdo->exec("ALTER TABLE users ADD role_id INT NULL");
    $pdo->exec("INSERT IGNORE INTO settings (skey, svalue) VALUES ('tp_pay_prefix','TPP-')");
}

/** v10: item cost / selling price always come from the FIFO batches */
function migrate_v10(PDO $pdo): void
{
    $pdo->exec("UPDATE stock_batches b JOIN items i ON i.id=b.item_id SET b.sell_price=i.selling_price WHERE b.sell_price IS NULL");
    $pdo->exec("UPDATE items i JOIN stock_batches b ON b.id=(SELECT b2.id FROM stock_batches b2 WHERE b2.item_id=i.id AND b2.qty_left>0 ORDER BY b2.received_date, b2.id LIMIT 1)
        SET i.cost_price=b.unit_cost, i.selling_price=COALESCE(b.sell_price, i.selling_price)");
}

/** v9: FIFO stock batches — every receipt at a price is a batch; sales consume the oldest batch first */
function migrate_v9(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_batches (
      id INT AUTO_INCREMENT PRIMARY KEY,
      item_id INT NOT NULL,
      batch_no VARCHAR(30) NULL,
      received_date DATE NOT NULL,
      source VARCHAR(20) NOT NULL DEFAULT 'in',
      grn_id INT NULL,
      ref VARCHAR(150) NULL,
      unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
      sell_price DECIMAL(14,2) NULL,
      qty_in DECIMAL(14,2) NOT NULL DEFAULT 0,
      qty_left DECIMAL(14,2) NOT NULL DEFAULT 0,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      KEY (item_id, qty_left), KEY (grn_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_batch_moves (
      id INT AUTO_INCREMENT PRIMARY KEY,
      batch_id INT NULL,
      item_id INT NOT NULL,
      qty DECIMAL(14,2) NOT NULL,
      unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
      log_type VARCHAR(20) NOT NULL,
      invoice_id INT NULL,
      invoice_item_id INT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      KEY (batch_id), KEY (item_id), KEY (invoice_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $col = fn($t, $c) => (bool)$pdo->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetchColumn();
    if (!$col('item_serials', 'batch_id')) $pdo->exec("ALTER TABLE item_serials ADD batch_id INT NULL, ADD KEY (batch_id)");
    if (!$col('grn_items', 'sell_price')) $pdo->exec("ALTER TABLE grn_items ADD sell_price DECIMAL(14,2) NULL AFTER unit_cost");
    $pdo->exec("INSERT IGNORE INTO settings (skey, svalue) VALUES ('fifo_sell_price','1')");

    // existing stock -> batches: what is left in stock is the newest receipts (FIFO), the rest an opening batch
    if ((int)$pdo->query("SELECT COUNT(*) FROM stock_batches")->fetchColumn()) return;
    $ins = $pdo->prepare("INSERT INTO stock_batches (item_id, received_date, source, grn_id, ref, unit_cost, qty_in, qty_left) VALUES (?,?,?,?,?,?,?,?)");
    $grnQ = $pdo->prepare("SELECT gi.qty, gi.unit_cost, gi.serials, g.id gid, g.grn_no, g.grn_date FROM grn_items gi JOIN grns g ON g.id=gi.grn_id WHERE gi.item_id=? ORDER BY g.grn_date DESC, g.id DESC");
    $ser = $pdo->prepare("UPDATE item_serials SET batch_id=? WHERE item_id=? AND serial_no=? AND status='in_stock'");
    $serAll = $pdo->prepare("UPDATE item_serials SET batch_id=? WHERE item_id=? AND status='in_stock' AND batch_id IS NULL");
    foreach ($pdo->query("SELECT id, stock_qty, cost_price FROM items WHERE is_service=0 AND stock_qty > 0")->fetchAll(PDO::FETCH_ASSOC) as $it) {
        $left = (float)$it['stock_qty'];
        $grnQ->execute([$it['id']]);
        $made = [];
        foreach ($grnQ->fetchAll(PDO::FETCH_ASSOC) as $g) {
            if ($left <= 0.0001) break;
            $q = min($left, (float)$g['qty']);
            $made[] = [$it['id'], $g['grn_date'], 'grn', $g['gid'], $g['grn_no'], $g['unit_cost'], $q, $g['serials']];
            $left -= $q;
        }
        if ($left > 0.0001) $made[] = [$it['id'], date('Y-m-d'), 'opening', null, 'Stock before FIFO', $it['cost_price'], $left, null];
        foreach (array_reverse($made) as $m) {
            $ins->execute([$m[0], $m[1], $m[2], $m[3], $m[4], $m[5], $m[6], $m[6]]);
            $bid = (int)$pdo->lastInsertId();
            foreach (preg_split('/[\r\n,;]+/', (string)$m[7]) as $sn) if (trim($sn) !== '') $ser->execute([$bid, $it['id'], trim($sn)]);
            if ($m[2] === 'opening') $serAll->execute([$bid, $it['id']]);
        }
    }
    $pdo->exec("UPDATE stock_batches SET batch_no=CONCAT('B', LPAD(id, 5, '0')) WHERE batch_no IS NULL");
}

/** v8: AC service / maintenance agreements (units, yearly visit schedule) */
function migrate_v8(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS agreements (
      id INT AUTO_INCREMENT PRIMARY KEY,
      agr_no VARCHAR(30) NOT NULL,
      customer_id INT NULL,
      start_date DATE NOT NULL,
      end_date DATE NOT NULL,
      status VARCHAR(15) NOT NULL DEFAULT 'active',
      total DECIMAL(14,2) NOT NULL DEFAULT 0,
      site VARCHAR(255) NULL,
      contact VARCHAR(120) NULL,
      notes TEXT NULL,
      terms TEXT NULL,
      renewed_from INT NULL,
      created_by INT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL,
      KEY (customer_id), KEY (status), KEY (end_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS agreement_units (
      id INT AUTO_INCREMENT PRIMARY KEY,
      agreement_id INT NOT NULL,
      model_no VARCHAR(120) NOT NULL,
      serial_no VARCHAR(120) NULL,
      location VARCHAR(120) NULL,
      qty INT NOT NULL DEFAULT 1,
      reg_freq INT NOT NULL DEFAULT 0,
      chem_freq INT NOT NULL DEFAULT 0,
      reg_rate DECIMAL(14,2) NOT NULL DEFAULT 0,
      chem_rate DECIMAL(14,2) NOT NULL DEFAULT 0,
      unit_total DECIMAL(14,2) NOT NULL DEFAULT 0,
      sort_order INT NOT NULL DEFAULT 0,
      KEY (agreement_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS agreement_visits (
      id INT AUTO_INCREMENT PRIMARY KEY,
      agreement_id INT NOT NULL,
      visit_no INT NOT NULL DEFAULT 1,
      due_date DATE NOT NULL,
      kind VARCHAR(10) NOT NULL DEFAULT 'regular',
      status VARCHAR(12) NOT NULL DEFAULT 'pending',
      done_date DATE NULL,
      technician VARCHAR(100) NULL,
      remarks VARCHAR(255) NULL,
      KEY (agreement_id), KEY (due_date, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if (!$pdo->query("SHOW COLUMNS FROM invoices LIKE 'agreement_id'")->fetchColumn()) $pdo->exec("ALTER TABLE invoices ADD agreement_id INT NULL, ADD KEY (agreement_id)");
    $pdo->exec("INSERT IGNORE INTO settings (skey, svalue) VALUES ('agreement_prefix','AGR-')");
}

/** v7: invoice / quotation type (Unit + Service, Repair, New AC …), printed terms, quotation validity */
function migrate_v7(PDO $pdo): void
{
    if (!$pdo->query("SHOW COLUMNS FROM invoices LIKE 'doc_kind'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE invoices ADD doc_kind VARCHAR(20) NULL AFTER doc_type, ADD doc_terms TEXT NULL AFTER notes, ADD valid_days INT NULL AFTER doc_terms");
    }
    $pdo->exec("INSERT IGNORE INTO settings (skey, svalue) VALUES ('quotation_valid_days','14')");
}

/** v6: low-stock alert qty per item, "Spare Parts section" flag on item types */
function migrate_v6(PDO $pdo): void
{
    $col = fn($t, $c) => (bool)$pdo->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetchColumn();
    if (!$col('items', 'reorder_level')) $pdo->exec("ALTER TABLE items ADD reorder_level DECIMAL(14,2) NULL AFTER stock_qty");
    if (!$col('item_types', 'is_spare')) {
        $pdo->exec("ALTER TABLE item_types ADD is_spare TINYINT(1) NOT NULL DEFAULT 0 AFTER track_serial");
        $pdo->exec("UPDATE item_types SET is_spare=1 WHERE name LIKE 'Spare%'");
    }
    $pdo->exec("INSERT IGNORE INTO settings (skey, svalue) VALUES ('low_stock_default','2')");
}

/** v5: item types / units / service items, suppliers + GRN, jobs, expenses, petty cash */
function migrate_v5(PDO $pdo): void
{
    $sql = preg_replace('/^--.*$/m', '', file_get_contents(APP_ROOT . '/app/schema_v5.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $pdo->exec($stmt);
    $col = fn($t, $c) => (bool)$pdo->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetchColumn();
    if (!$col('items', 'type_id')) $pdo->exec("ALTER TABLE items ADD type_id INT NULL AFTER description, ADD unit_id INT NULL AFTER type_id, ADD is_service TINYINT(1) NOT NULL DEFAULT 0 AFTER track_serial, ADD KEY (type_id)");
    if (!$col('invoices', 'job_id')) $pdo->exec("ALTER TABLE invoices ADD job_id INT NULL, ADD KEY (job_id)");
    if (!$col('invoice_items', 'unit')) $pdo->exec("ALTER TABLE invoice_items ADD unit VARCHAR(15) NULL AFTER qty");
    if (!$col('stock_log', 'grn_id')) $pdo->exec("ALTER TABLE stock_log ADD grn_id INT NULL AFTER invoice_id, ADD unit_cost DECIMAL(14,2) NULL AFTER qty, ADD KEY (grn_id)");
    $pdo->exec("ALTER TABLE stock_log MODIFY log_type VARCHAR(20) NOT NULL");

    // default item types, units and expense categories (shops can add their own)
    if (!(int)$pdo->query("SELECT COUNT(*) FROM item_types")->fetchColumn()) {
        $st = $pdo->prepare("INSERT INTO item_types (name, is_service, track_serial, sort_order) VALUES (?,?,?,?)");
        foreach ([['Air Conditioner', 0, 1, 1], ['Spare Parts', 0, 0, 2], ['Service', 1, 0, 3]] as $r) $st->execute($r);
    }
    if (!(int)$pdo->query("SELECT COUNT(*) FROM units")->fetchColumn()) {
        $st = $pdo->prepare("INSERT INTO units (name, short_name, allow_decimal) VALUES (?,?,?)");
        foreach ([['Pieces', 'pcs', 0], ['Meters', 'm', 1]] as $r) $st->execute($r);
    }
    if (!(int)$pdo->query("SELECT COUNT(*) FROM expense_categories")->fetchColumn()) {
        $st = $pdo->prepare("INSERT INTO expense_categories (name) VALUES (?)");
        foreach (['Rent', 'Electricity & water', 'Salaries & wages', 'Transport & fuel', 'Third-party charges', 'Tools & consumables', 'Food & refreshments', 'Other'] as $n) $st->execute([$n]);
    }
    // existing items: AC (serial tracked) or spare part, counted in pieces
    $ac = (int)$pdo->query("SELECT id FROM item_types WHERE name='Air Conditioner'")->fetchColumn();
    $sp = (int)$pdo->query("SELECT id FROM item_types WHERE name='Spare Parts'")->fetchColumn();
    $pcs = (int)$pdo->query("SELECT id FROM units WHERE short_name='pcs'")->fetchColumn();
    if ($ac) $pdo->exec("UPDATE items SET type_id=$ac WHERE type_id IS NULL AND track_serial=1");
    if ($sp) $pdo->exec("UPDATE items SET type_id=$sp WHERE type_id IS NULL");
    if ($pcs) $pdo->exec("UPDATE items SET unit_id=$pcs WHERE unit_id IS NULL");
    foreach (['grn_prefix' => 'GRN-', 'job_prefix' => 'JOB-'] as $k => $d) $pdo->prepare("INSERT IGNORE INTO settings (skey, svalue) VALUES (?,?)")->execute([$k, $d]);
}

function migrate_v3(PDO $pdo): void
{
    // v3: several warranties per invoice line
    $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_item_warranties (
      id INT AUTO_INCREMENT PRIMARY KEY, invoice_id INT NOT NULL, invoice_item_id INT NOT NULL, warranty_id INT NULL,
      name VARCHAR(150) NOT NULL, period_count INT NOT NULL DEFAULT 1, period_unit ENUM('days','weeks','months','years') NOT NULL DEFAULT 'years',
      expiry_date DATE NULL, KEY (invoice_item_id), KEY (invoice_id), KEY (expiry_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("INSERT INTO invoice_item_warranties (invoice_id, invoice_item_id, warranty_id, name, period_count, period_unit, expiry_date)
      SELECT ii.invoice_id, ii.id, w.id, w.name, w.period_count, w.period_unit, ii.warranty_expiry
      FROM invoice_items ii JOIN warranties w ON w.id = ii.warranty_id
      WHERE NOT EXISTS (SELECT 1 FROM invoice_item_warranties x WHERE x.invoice_item_id = ii.id)");
}

function migrate_v2(PDO $pdo): void
{
    if (!$pdo->query("SHOW COLUMNS FROM invoices LIKE 'public_token'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE invoices ADD public_token VARCHAR(32) NULL, ADD UNIQUE KEY uq_public_token (public_token)");
    }
    $st = $pdo->prepare("UPDATE invoices SET public_token=? WHERE id=?");
    foreach ($pdo->query("SELECT id FROM invoices WHERE public_token IS NULL")->fetchAll(PDO::FETCH_COLUMN) as $id) $st->execute([new_public_token(), $id]);
    // add the {link} placeholder to existing invoice / quotation SMS templates
    $up = $pdo->prepare("UPDATE settings SET svalue = CONCAT(svalue, ' View: {link}') WHERE skey=? AND svalue NOT LIKE '%{link}%'");
    $up->execute(['sms_tpl_invoice']);
    $up->execute(['sms_tpl_quotation']);
}

function new_public_token(): string { return bin2hex(random_bytes(8)); }

function tenant_install_if_needed(PDO $pdo, array $t): void
{
    $exists = $pdo->query("SHOW TABLES LIKE 't" . (int)$t['id'] . "\\_settings'")->fetchColumn();
    if ($exists) return;
    $sql = file_get_contents(APP_ROOT . '/app/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
    $defaults = [
        'db_version' => '4',
        'shop_name' => $t['name'] ?: 'My AC Shop',
        'tagline' => 'Cool comfort, expert care',
        'address' => (string)($t['address'] ?? ''),
        'mobile1' => (string)($t['mobile'] ?? ''),
        'email' => (string)($t['email'] ?? ''),
        'invoice_prefix' => 'INV-',
        'quotation_prefix' => 'QT-',
        'claim_prefix' => 'WC-',
        'currency' => 'Rs.',
        'service_reminder_days' => '3',
        'sms_enabled' => '0',
        'sms_provider' => 'dialog_url',
        'sms_method' => 'GET',
        'sms_phone_format' => '0',
        'sms_tpl_invoice' => 'Dear {customer}, thank you for shopping at {shop}. Invoice {invoice_no} total {total}, paid {paid}, balance {balance}. View bill: {link}',
        'sms_tpl_quotation' => 'Dear {customer}, your quotation {invoice_no} from {shop} totals {total}. View: {link} Call {shop_mobile}',
        'sms_tpl_service' => 'Dear {customer}, your AC service ({service}) for {item} is due on {due_date}. Please call {shop} on {shop_mobile} to book a time.',
        'sms_tpl_claim' => 'Dear {customer}, your warranty claim {claim_no} for {item} is now {status}. {shop} - {shop_mobile}',
        'invoice_footer' => '<b>Thank you for your business!</b><br>Goods once sold are not returnable. Warranty is void if the unit is damaged by misuse or power fluctuation.',
    ];
    $st = $pdo->prepare("INSERT IGNORE INTO settings (skey, svalue) VALUES (?,?)");
    foreach ($defaults as $k => $v) $st->execute([$k, $v]);
    // the three usual AC warranties (shops can edit them or add their own)
    if (!(int)$pdo->query("SELECT COUNT(*) FROM warranties")->fetchColumn()) {
        $st = $pdo->prepare("INSERT INTO warranties (name, description, period_unit, period_count) VALUES (?,?,?,?)");
        foreach ([['Compressor warranty', 'Compressor replacement', 'years', 5], ['Unit warranty', 'Indoor & outdoor unit (general)', 'years', 1], ['PCB / Inverter warranty', 'PCB board & inverter module', 'years', 2]] as $r) $st->execute($r);
    }
}

/* ------------------------------------------------------------- helpers */
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

function base_path(): string
{
    global $CONFIG;
    static $b = null;
    if ($b !== null) return $b;
    if (!empty($CONFIG['base_url'])) return $b = rtrim($CONFIG['base_url'], '/');
    $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $b;
}
/** Full address (with domain) used in SMS links. Set it in SMS Settings for links to work outside your network. */
function public_url(string $path = ''): string
{
    $root = rtrim((string)setting('public_url'), '/');
    if ($root === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $root = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $root . '/' . ltrim($path, '/');
}
/** Public bill link: /b/{shopId}-{token} */
function bill_link(array $inv): string { return $inv['public_token'] ? public_url('b/' . tenant_id() . '-' . $inv['public_token']) : ''; }

function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $f = APP_ROOT . '/' . ltrim($path, '/');
    return url($path) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session expired. Please go back, refresh the page and try again.');
    }
}

function post(string $k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function get(string $k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function num($v): float { return round((float)str_replace(',', '', (string)$v), 2); }

$__settings = null;
function setting(string $k, $d = '')
{
    global $__settings;
    if (!tenant_id()) return $d; // super admin / no shop selected
    if ($__settings === null) {
        $__settings = [];
        foreach (db()->query("SELECT skey, svalue FROM settings") as $r) $__settings[$r['skey']] = $r['svalue'];
    }
    return ($__settings[$k] ?? '') !== '' ? $__settings[$k] : $d;
}
function save_setting(string $k, $v): void
{
    global $__settings;
    db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)")->execute([$k, (string)$v]);
    $__settings[$k] = (string)$v;
}

function money($v, bool $sym = true): string
{
    $s = number_format((float)$v, 2);
    return $sym ? setting('currency', 'Rs.') . ' ' . $s : $s;
}
function fdate($d): string { return $d ? date('d M Y', strtotime((string)$d)) : '-'; }
function fdatetime($d): string { return $d ? date('d M Y, h:i A', strtotime((string)$d)) : '-'; }

function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

/** Upload an image to /uploads and return the relative path or null */
function upload_image(string $field, string $prefix): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) { flash('error', 'Only PNG, JPG, GIF or WEBP images are allowed.'); return null; }
    if (@getimagesize($_FILES[$field]['tmp_name']) === false) { flash('error', 'Uploaded file is not a valid image.'); return null; }
    if ($_FILES[$field]['size'] > 4 * 1024 * 1024) { flash('error', 'Image must be smaller than 4 MB.'); return null; }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dir = 'uploads/' . (tenant_id() ? 't' . tenant_id() . '/' : '');  // every shop has its own folder
    if (!is_dir(APP_ROOT . '/' . $dir)) mkdir(APP_ROOT . '/' . $dir, 0775, true);
    move_uploaded_file($_FILES[$field]['tmp_name'], APP_ROOT . '/' . $dir . $name);
    return $dir . $name;
}

/** Add a warranty period to a date */
function add_period(string $date, int $count, string $unit): string
{
    $unit = in_array($unit, ['days', 'weeks', 'months', 'years'], true) ? $unit : 'months';
    return date('Y-m-d', strtotime("$date +$count $unit"));
}
function period_text(int $count, string $unit): string
{
    $u = $count == 1 ? rtrim($unit, 's') : $unit;
    return $count . ' ' . ucfirst($u);
}

function next_doc_no(string $type): string
{
    $prefix = $type === 'quotation' ? setting('quotation_prefix', 'QT-') : setting('invoice_prefix', 'INV-');
    $last = val("SELECT doc_no FROM invoices WHERE doc_type=? AND doc_no LIKE ? ORDER BY id DESC LIMIT 1", [$type, $prefix . '%']);
    $n = $last ? ((int)preg_replace('/\D/', '', substr($last, strlen($prefix)))) + 1 : 1;
    do {
        $no = $prefix . str_pad((string)$n, 5, '0', STR_PAD_LEFT);
        $n++;
    } while (val("SELECT COUNT(*) FROM invoices WHERE doc_type=? AND doc_no=?", [$type, $no]));
    return $no;
}

function paginate(int $total, int $per = 25): array
{
    $page = max(1, (int)get('page', 1));
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}
function pager_links(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $qs = $_GET; unset($qs['route']);
    $h = '<nav class="pager">';
    for ($i = max(1, $p['page'] - 3); $i <= min($p['pages'], $p['page'] + 3); $i++) {
        $qs['page'] = $i;
        $h .= '<a class="' . ($i == $p['page'] ? 'on' : '') . '" href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

/* ---------------------------------------------------------------- auth */
function user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return (user()['user_type'] ?? '') === 'admin'; }
function is_super(): bool { return (user()['user_type'] ?? '') === 'superadmin'; }
/** super admin currently signed in to a shop with "Open shop" */
function impersonating(): bool { return !empty($_SESSION['super_user']); }
function require_login(): void { if (!user()) redirect('login'); }
function require_super(): void { if (!is_super()) { flash('error', 'Only the super administrator can access that page.'); redirect(''); } }
/** Sign a user in (stores a copy of the row without the password hash) */
function login_user(array $u): void
{
    session_regenerate_id(true);
    unset($u['password_hash']);
    $_SESSION['user'] = $u;
    q("UPDATE users SET last_login=NOW() WHERE id=?", [$u['id']]);
}
function require_admin(): void
{
    if (!is_admin()) { flash('error', 'Only administrators can access that page.'); redirect(''); }
}

/** Counts for the notification bell */
function notif_counts(): array
{
    static $c = null;
    if ($c !== null) return $c;
    if (!tenant_id()) return ['overdue' => 0, 'today' => 0, 'upcoming' => 0, 'claims' => 0, 'low' => 0, 'agr' => 0, 'total' => 0];
    $days = (int)setting('service_reminder_days', 3);
    $c = [
        'overdue'  => (int)val("SELECT COUNT(*) FROM service_schedules WHERE status='pending' AND due_date < CURDATE()"),
        'today'    => (int)val("SELECT COUNT(*) FROM service_schedules WHERE status='pending' AND due_date = CURDATE()"),
        'upcoming' => (int)val("SELECT COUNT(*) FROM service_schedules WHERE status='pending' AND due_date > CURDATE() AND due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$days]),
        'claims'   => (int)val("SELECT COUNT(*) FROM warranty_claims WHERE status IN ('open','in_progress')"),
        'low'      => low_stock_count(),
        'agr'      => (int)val("SELECT COUNT(*) FROM agreement_visits v JOIN agreements a ON a.id=v.agreement_id WHERE a.status='active' AND v.status='pending' AND v.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$days]),
    ];
    $c['total'] = $c['overdue'] + $c['today'] + $c['upcoming'] + $c['claims'] + $c['low'] + $c['agr'];
    return $c;
}

require __DIR__ . '/layout.php';
require __DIR__ . '/sms.php';
require __DIR__ . '/invoice_lib.php';
require __DIR__ . '/erp_lib.php';
require __DIR__ . '/print_lib.php';
require __DIR__ . '/perm_lib.php';
