<?php
ob_start();
include 'config.php';
include_once 'auth.php';
requireLogin();                    // must run before the save below, not only in header.php
mysqli_report(MYSQLI_REPORT_OFF);  // a failed query shows its message on the page instead of a blank / 500 error page

/** Rows of a SELECT; an empty list if the query fails. */
function ec_rows($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
}

$upload_dir = 'uploads/customers/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Validate ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id && !empty($_GET['t_code'])) {   // the credit risk report links here with the T-Code
    $found = ec_rows($conn, "SELECT id FROM customers WHERE t_code = '" . mysqli_real_escape_string($conn, trim($_GET['t_code'])) . "' LIMIT 1");
    $id = $found ? intval($found[0]['id']) : 0;
}
if (!$id) {
    header('Location: customers.php');
    exit;
}

// Fetch customer
$customer_res = mysqli_query($conn, "SELECT * FROM customers WHERE id = $id");
if (!$customer_res || mysqli_num_rows($customer_res) === 0) {
    header('Location: customers.php');
    exit;
}
$customer = mysqli_fetch_assoc($customer_res);

// Fetch bank accounts
$bank_accounts = ec_rows($conn, "SELECT * FROM customer_bank_accounts WHERE customer_id = $id ORDER BY id");

// ── Auto-detect route from loading_summary_import_details if not set ──────────
$auto_route = '';
if (empty($customer['route']) && !empty($customer['t_code'])) {
    $t_code_esc = mysqli_real_escape_string($conn, $customer['t_code']);
    $route_lookup = mysqli_query($conn,
        "SELECT route_name FROM loading_summary_import_details
         WHERE t_code = '$t_code_esc' AND route_name IS NOT NULL AND route_name != ''
         ORDER BY id DESC LIMIT 1"
    );
    if ($route_lookup && mysqli_num_rows($route_lookup) > 0) {
        $rl = mysqli_fetch_assoc($route_lookup);
        $auto_route = $rl['route_name'];
    }
}

// Handle file upload
function uploadFile($file, $upload_dir, $prefix = '') {
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = $prefix . '_' . time() . '_' . uniqid() . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            return $file_path;
        }
    }
    return '';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = function ($k) { return trim((string)($_POST[$k] ?? '')); };
    $q    = function ($v) use ($conn) { return "'" . mysqli_real_escape_string($conn, (string)$v) . "'"; };
    $errors = [];

    $t_code       = $post('t_code');
    $credit_limit = str_replace([',', ' '], '', $post('credit_limit'));
    if ($credit_limit === '') $credit_limit = '0';
    if (!is_numeric($credit_limit)) $errors[] = 'Credit Limit must be a number.';
    if ($t_code === '')             $errors[] = 'T-Code is required.';
    if ($post('shop_name') === '')  $errors[] = 'Shop Name is required.';
    if (!in_array($post('payment_mode'), ['cash', 'credit', 'cheque'], true)) $errors[] = 'Please select a Payment Mode.';
    $dup = ec_rows($conn, "SELECT shop_name FROM customers WHERE t_code = " . $q($t_code) . " AND id <> $id LIMIT 1");
    if ($dup) $errors[] = "T-Code $t_code is already used by another customer (" . $dup[0]['shop_name'] . ').';

    $set = [
        't_code'                     => $q($t_code),
        'shop_name'                  => $q($post('shop_name')),
        'company_id'                 => $post('company_id') !== '' ? intval($post('company_id')) : 'NULL',
        'branch_id'                  => $post('branch_id') !== '' ? intval($post('branch_id')) : 'NULL',
        'route'                      => $post('route') !== '' ? $q($post('route')) : 'NULL',
        'address'                    => $q($post('address')),
        'telephone_number'           => $q($post('telephone_number')),
        'primary_channel'            => $q($post('primary_channel')),
        'channel'                    => $q($post('channel')),
        'payment_mode'               => $q($post('payment_mode')),
        'credit_limit'               => $q($credit_limit),
        'credit_days'                => intval($post('credit_days')),
        'special_credit_policy_days' => $q($post('special_credit_policy_days')),
    ];

    // Columns added to `customers` later: if this database does not have one, save the rest,
    // but stop with a clear message when the user actually entered something for it.
    $later = [
        'payee_name'          => ['Payee Name', $post('payee_name')],
        'is_sampath_customer' => ['Sampath Customer', isset($_POST['is_sampath_customer']) ? 1 : 0],
        'sampath_outlet_code' => ['Sampath Outlet Code', $post('sampath_outlet_code')],
        'sampath_outlet_name' => ['Sampath Outlet Name', $post('sampath_outlet_name')],
        'cheques_will_delay'  => ['Cheques Will Delay', isset($_POST['cheques_will_delay']) ? 1 : 0],
    ];
    foreach ($later as $col => [$label, $val]) {
        if (array_key_exists($col, $customer)) $set[$col] = is_int($val) ? $val : $q($val);
        elseif ($val !== '' && $val !== 0)     $errors[] = "$label cannot be saved: the column customers.$col is missing in the database.";
    }

    // File uploads — keep old if no new file; old files are removed only after a successful save
    $old_files = []; $new_files = [];
    if (!$errors) {
        foreach (['customer_seal' => 'seal', 'customer_signature' => 'signature'] as $col => $prefix) {
            if (empty($_FILES[$col]['name'])) continue;
            $new = uploadFile($_FILES[$col], $upload_dir, $prefix);
            if (!$new) { $errors[] = 'The ' . $prefix . ' image could not be uploaded. Please try a smaller file.'; continue; }
            $set[$col] = $q($new); $new_files[] = $new;
            if (!empty($customer[$col])) $old_files[] = $customer[$col];
        }
    }

    // Save the customer and bank accounts together: if one part fails, nothing is changed
    if (!$errors) {
        mysqli_begin_transaction($conn);
        $pairs = [];
        foreach ($set as $col => $val) $pairs[] = "$col = $val";
        $ok = mysqli_query($conn, "UPDATE customers SET " . implode(', ', $pairs) . " WHERE id = $id")
           && mysqli_query($conn, "DELETE FROM customer_bank_accounts WHERE customer_id = $id");
        foreach ($ok && is_array($_POST['bank_accounts'] ?? null) ? $_POST['bank_accounts'] : [] as $account) {
            if (empty($account['account_holder_name']) || empty($account['account_number'])) continue;
            $ok = $ok && mysqli_query($conn, "INSERT INTO customer_bank_accounts
                (customer_id, account_holder_name, bank_code, branch_code, account_number)
                VALUES ($id, " . $q($account['account_holder_name']) . ", " . $q($account['bank_code'] ?? '') . ", " . $q($account['branch_code'] ?? '') . ", " . $q($account['account_number']) . ")");
        }
        if (!$ok) $errors[] = 'Not saved: ' . mysqli_error($conn);
        if ($ok && !mysqli_commit($conn)) { $ok = false; $errors[] = 'Not saved: ' . mysqli_error($conn); }
        if ($ok) {
            foreach ($old_files as $f) if (file_exists($f)) unlink($f);
            header('Location: customers.php?success=1');
            exit;
        }
        mysqli_rollback($conn);
    }

    // Not saved: show the reason and keep what the user typed
    foreach ($new_files as $f) if (file_exists($f)) unlink($f);
    $error_message = implode("\n", $errors);
    $saved_shop = $customer['shop_name']; $saved_tcode = $customer['t_code'];
    foreach (['t_code', 'shop_name', 'company_id', 'branch_id', 'route', 'address', 'telephone_number', 'primary_channel', 'channel', 'payment_mode',
              'credit_limit', 'credit_days', 'special_credit_policy_days', 'payee_name', 'sampath_outlet_code', 'sampath_outlet_name'] as $k) $customer[$k] = $post($k);
    $customer['is_sampath_customer'] = isset($_POST['is_sampath_customer']) ? 1 : 0;
    $customer['cheques_will_delay']  = isset($_POST['cheques_will_delay']) ? 1 : 0;
    $bank_accounts = [];
    foreach (is_array($_POST['bank_accounts'] ?? null) ? array_values($_POST['bank_accounts']) : [] as $n => $account)
        $bank_accounts[] = ['id' => "p$n"] + array_map('strval', $account) + ['account_holder_name' => '', 'bank_code' => '', 'branch_code' => '', 'account_number' => ''];
}

// Get banks for dropdown
$banks_sql    = "SELECT id, bank_code, bank_name FROM banks WHERE active = 1 ORDER BY bank_name";
$banks        = ec_rows($conn, $banks_sql);

// Determine effective company/branch — default to 2 if not set
$effective_company_id = !empty($customer['company_id']) ? $customer['company_id'] : 2;
$effective_branch_id  = !empty($customer['branch_id'])  ? $customer['branch_id']  : 2;

// Determine effective route — customer's saved route, or auto-detected from loading summary
$effective_route = !empty($customer['route']) ? $customer['route'] : $auto_route;

// Is customer non-approved?
$is_non_approved = ($customer['active'] == 0);

// Sampath current values
$is_sampath_checked  = !empty($customer['is_sampath_customer']);
$sampath_outlet_code = htmlspecialchars($customer['sampath_outlet_code'] ?? '');
$sampath_outlet_name = htmlspecialchars($customer['sampath_outlet_name'] ?? '');

// Cheques Will Delay current value
$cheques_will_delay_checked = !empty($customer['cheques_will_delay']);

include 'header.php';
?>

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="page-header">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h2 class="page-title">Edit Customer</h2>
            <p class="page-subtitle">
                Update details for <strong><?php echo htmlspecialchars($saved_shop ?? $customer['shop_name']); ?></strong>
                &nbsp;<span class="tcode-badge"><?php echo htmlspecialchars($saved_tcode ?? $customer['t_code']); ?></span>
                <?php if ($is_non_approved): ?>
                    &nbsp;<span class="badge badge-non-approved"><i class="fa-solid fa-circle-xmark"></i> Non-Approved</span>
                <?php endif; ?>
                <?php if ($is_sampath_checked): ?>
                    &nbsp;<span class="badge badge-sampath"><i class="fa-solid fa-building-columns"></i> Sampath Customer</span>
                <?php endif; ?>
                <?php if ($cheques_will_delay_checked): ?>
                    &nbsp;<span class="badge badge-cheque-delay"><i class="fa-solid fa-clock"></i> Cheques Will Delay</span>
                <?php endif; ?>
            </p>
        </div>
        <a href="customers.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back to List
        </a>
    </div>
</div>

<?php if ($is_non_approved): ?>
<div class="alert alert-warning">
    <i class="fa-solid fa-triangle-exclamation"></i>
    This customer is <strong>not approved</strong>. Please review and set a valid payment mode and credit policy before saving.
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-error">
    <i class="fa-solid fa-circle-exclamation"></i> <?php echo nl2br(htmlspecialchars($error_message)); ?>
</div>
<?php endif; ?>

<?php if (!empty($auto_route) && empty($customer['route'])): ?>
<div class="alert alert-info">
    <i class="fa-solid fa-circle-info"></i>
    Route auto-detected from loading summary data: <strong><?php echo htmlspecialchars($auto_route); ?></strong>
</div>
<?php endif; ?>

<form method="POST" action="" id="editCustomerForm" enctype="multipart/form-data">

    <!-- Customer Details -->
    <div class="content-card">
        <h3 class="card-title"><i class="fa-solid fa-store"></i> Customer Details</h3>

        <div class="form-row">
            <div class="form-group required-field">
                <label class="form-label">T-Code <span class="required">*</span></label>
                <input type="text" name="t_code" class="form-input" required
                       value="<?php echo htmlspecialchars($customer['t_code']); ?>" placeholder="Enter T-Code">
            </div>
            <div class="form-group required-field">
                <label class="form-label">Shop Name <span class="required">*</span></label>
                <input type="text" name="shop_name" class="form-input" required
                       value="<?php echo htmlspecialchars($customer['shop_name']); ?>" placeholder="Enter shop name">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">
                    Company
                    <?php if (empty($customer['company_id'])): ?>
                        <span class="auto-default-badge"><i class="fa-solid fa-magic-wand-sparkles"></i> Auto-set to default</span>
                    <?php endif; ?>
                </label>
                <select name="company_id" id="company_id" class="form-input select2" onchange="loadCompanyBranches()">
                    <option value="">Select Company</option>
                    <?php
                    $companies_sql = "SELECT id, company_code, company_name FROM companies WHERE active = 1 ORDER BY company_name";
                    foreach (ec_rows($conn, $companies_sql) as $co):
                    ?>
                        <option value="<?php echo $co['id']; ?>"
                            <?php echo $effective_company_id == $co['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($co['company_code'] . ' - ' . $co['company_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">
                    Branch
                    <?php if (empty($customer['branch_id'])): ?>
                        <span class="auto-default-badge"><i class="fa-solid fa-magic-wand-sparkles"></i> Auto-set to default</span>
                    <?php endif; ?>
                </label>
                <select name="branch_id" id="branch_id" class="form-input select2">
                    <option value="">Select Branch</option>
                    <?php
                    $br_sql = "SELECT id, branch_code, branch_name FROM branches WHERE company_id = " . intval($effective_company_id) . " AND active = 1 ORDER BY branch_name";
                    foreach (ec_rows($conn, $br_sql) as $br):
                    ?>
                        <option value="<?php echo $br['id']; ?>"
                            <?php echo $effective_branch_id == $br['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($br['branch_code'] . ' - ' . $br['branch_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group required-field">
                <label class="form-label">
                    Route <span class="required">*</span>
                    <?php if (!empty($auto_route) && empty($customer['route'])): ?>
                        <span class="auto-default-badge"><i class="fa-solid fa-bolt"></i> Auto-detected</span>
                    <?php endif; ?>
                </label>
                <select name="route" id="route" class="form-input select2" required>
                    <option value="">Select Route</option>
                    <?php
                    $routes_sql = "SELECT id, route_code, route_name FROM routes WHERE active = 1 ORDER BY route_name";
                    $has_route = $effective_route === '';
                    foreach (ec_rows($conn, $routes_sql) as $rt):
                    ?>
                        <option value="<?php echo htmlspecialchars($rt['route_name']); ?>"
                            <?php if ($effective_route === $rt['route_name']) { $has_route = true; echo 'selected'; } ?>>
                            <?php echo htmlspecialchars($rt['route_code'] . ' - ' . $rt['route_name']); ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (!$has_route): /* saved route is inactive or renamed: keep it selected */ ?>
                        <option value="<?php echo htmlspecialchars($effective_route); ?>" selected><?php echo htmlspecialchars($effective_route); ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group required-field">
                <label class="form-label">Telephone Number <span class="required">*</span></label>
                <input type="text" name="telephone_number" class="form-input" required
                       value="<?php echo htmlspecialchars($customer['telephone_number'] ?? ''); ?>"
                       placeholder="Enter telephone number">
            </div>
        </div>

        <div class="form-group required-field">
            <label class="form-label">Address <span class="required">*</span></label>
            <textarea name="address" class="form-input" rows="2" placeholder="Enter full address" required><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group required-field">
                <label class="form-label">Primary Channel <span class="required">*</span></label>
                <select name="primary_channel" class="form-input select2" required>
                    <option value="">Select Primary Channel</option>
                    <?php
                    $primary_channels = ['Distributive Grocery', 'Distributive Other Channels', 'Out of Home'];
                    if (!empty($customer['primary_channel']) && !in_array($customer['primary_channel'], $primary_channels, true)) $primary_channels[] = $customer['primary_channel'];
                    foreach ($primary_channels as $pc):
                    ?>
                        <option value="<?php echo htmlspecialchars($pc); ?>" <?php echo $customer['primary_channel'] === $pc ? 'selected' : ''; ?>><?php echo htmlspecialchars($pc); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group required-field">
                <label class="form-label">Channel <span class="required">*</span></label>
                <select name="channel" class="form-input select2" required>
                    <option value="">Select Channel</option>
                    <?php
                    $channels = [
                        'Book shops and Hardware','Cosmetic Standard Large','Cosmetic Standard Small',
                        'DUMMY','Emergency Top up Upper','Estate outlets','ETUP LARGE','ETUP LITE',
                        'ETUP MEDIUM','ETUP SMALL','Family Grocery Large','Family Grocery Small',
                        'INDEPENDENT SUPER MARKER LARGE','INDEPENDENT SUPER MARKER MEDIUM','INDEPENDENT SUPER MARKER SMALL',
                        'Institutions Forces','Institutions Private','Out of home Others',
                        'Pharmacy General Large','Pharmacy General Small','Saubhagya Entrepreneurs',
                        'Textile Premium','Textile Standard','Wholesale Dominant'
                    ];
                    if (!empty($customer['channel']) && !in_array($customer['channel'], $channels, true)) $channels[] = $customer['channel'];
                    foreach ($channels as $ch):
                    ?>
                        <option value="<?php echo htmlspecialchars($ch); ?>" <?php echo $customer['channel'] === $ch ? 'selected' : ''; ?>><?php echo htmlspecialchars($ch); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Payee Name</label>
                <input type="text" name="payee_name" class="form-input"
                       value="<?php echo htmlspecialchars($customer['payee_name'] ?? ''); ?>"
                       placeholder="Enter payee name">
            </div>
        </div>

        <!-- ── Sampath Customer ── -->
        <div class="form-group" style="margin-top:4px;">
            <div class="sampath-checkbox-wrap">
                <label class="sampath-toggle-label">
                    <input type="checkbox" name="is_sampath_customer" id="is_sampath_customer" value="1"
                           onchange="toggleSampathFields(this)"
                           <?php echo $is_sampath_checked ? 'checked' : ''; ?>>
                    <span class="sampath-checkmark"></span>
                    <span class="sampath-label-text">
                        <img src="https://upload.wikimedia.org/wikipedia/en/thumb/5/52/Sampath_Bank_logo.svg/200px-Sampath_Bank_logo.svg.png"
                             alt="Sampath" class="sampath-bank-logo" onerror="this.style.display='none'">
                        Sampath Customer
                    </span>
                </label>
            </div>
        </div>

        <div id="sampath_fields" class="sampath-fields-panel"
             style="display:<?php echo $is_sampath_checked ? 'block' : 'none'; ?>;">
            <div class="sampath-fields-inner">
                <div class="sampath-fields-header">
                    <i class="fa-solid fa-building-columns"></i> Sampath Outlet Details
                </div>
                <div class="form-row">
                    <div class="form-group required-field">
                        <label class="form-label">Sampath Outlet Code <span class="required">*</span></label>
                        <input type="text" name="sampath_outlet_code" id="sampath_outlet_code"
                               class="form-input" placeholder="Enter Sampath outlet code"
                               value="<?php echo $sampath_outlet_code; ?>"
                               <?php echo $is_sampath_checked ? 'required' : ''; ?>>
                    </div>
                    <div class="form-group required-field">
                        <label class="form-label">Sampath Outlet Name <span class="required">*</span></label>
                        <input type="text" name="sampath_outlet_name" id="sampath_outlet_name"
                               class="form-input" placeholder="Enter Sampath outlet name"
                               value="<?php echo $sampath_outlet_name; ?>"
                               <?php echo $is_sampath_checked ? 'required' : ''; ?>>
                    </div>
                </div>
            </div>
        </div>
        <!-- ── /Sampath Customer ── -->

    </div>

    <!-- Payment & Credit -->
    <div class="content-card">
        <h3 class="card-title"><i class="fa-solid fa-credit-card"></i> Payment & Credit Settings</h3>

        <?php if ($is_non_approved && empty($customer['payment_mode'])): ?>
        <div class="alert alert-warning" style="margin-bottom:12px;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            Payment mode was not set for this customer. Please select one below.
        </div>
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group required-field">
                <label class="form-label">Payment Mode <span class="required">*</span></label>
                <select name="payment_mode" id="payment_mode" class="form-input select2" required>
                    <option value=""
                        <?php echo ($is_non_approved && empty($customer['payment_mode'])) ? 'selected' : ''; ?>>
                        -- Select Payment Mode --
                    </option>
                    <option value="">-- Select Payment Mode --</option>
                    <?php foreach (['cash','credit','cheque'] as $pm): ?>
                        <option value="<?php echo $pm; ?>"
                            <?php echo ((!$is_non_approved || isset($error_message)) && $customer['payment_mode'] === $pm) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($pm); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Credit Limit (Rs.)</label>
                <input type="number" name="credit_limit" class="form-input" step="0.01"
                       value="<?php echo htmlspecialchars($customer['credit_limit'] ?? '0'); ?>" placeholder="0.00">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group required-field">
                <label class="form-label">Credit Policy Days <span class="required">*</span></label>
                <input type="number" name="credit_days" id="credit_days" class="form-input" min="0" required
                       value="<?php echo intval($customer['credit_days'] ?? 0); ?>"
                       placeholder="Enter credit policy days">
            </div>
            <div class="form-group">
                <label class="form-label">Special Credit Policy Days</label>
                <input type="text" name="special_credit_policy_days" class="form-input"
                       value="<?php echo htmlspecialchars($customer['special_credit_policy_days'] ?? ''); ?>"
                       placeholder="Enter special credit policy days">
            </div>
        </div>

        <!-- ── Cheques Will Delay ── -->
        <div class="form-group" style="margin-top:4px;">
            <div class="sampath-checkbox-wrap">
                <label class="sampath-toggle-label">
                    <input type="checkbox" name="cheques_will_delay" id="cheques_will_delay" value="1"
                           <?php echo $cheques_will_delay_checked ? 'checked' : ''; ?>>
                    <span class="sampath-checkmark"></span>
                    <span class="sampath-label-text">
                        <i class="fa-solid fa-clock" style="color:#b45309;"></i>
                        Cheques Will Delay
                    </span>
                </label>
            </div>
        </div>
        <!-- ── /Cheques Will Delay ── -->
    </div>

    <!-- Bank Accounts -->
    <div class="content-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 class="card-title" style="margin:0;"><i class="fa-solid fa-building-columns"></i> Bank Accounts</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="addBankAccount()">
                <i class="fa-solid fa-plus"></i> Add Bank Account
            </button>
        </div>
        <div id="bankAccountsContainer">
            <?php foreach ($bank_accounts as $i => $ba): ?>
            <div class="bank-account-item" id="bank-account-existing-<?php echo $ba['id']; ?>">
                <div class="bank-account-header">
                    <span class="bank-account-title"><i class="fa-solid fa-building-columns"></i> Bank Account #<?php echo $i+1; ?></span>
                    <button type="button" class="btn-remove-account" onclick="this.closest('.bank-account-item').remove()">
                        <i class="fa-solid fa-trash"></i> Remove
                    </button>
                </div>
                <div class="form-group">
                    <label class="form-label">Account Holder Name</label>
                    <input type="text" name="bank_accounts[<?php echo $i; ?>][account_holder_name]" class="form-input"
                           value="<?php echo htmlspecialchars($ba['account_holder_name']); ?>"
                           placeholder="Enter account holder name">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Bank</label>
                        <select name="bank_accounts[<?php echo $i; ?>][bank_code]" class="form-input bank-select"
                                data-counter="e<?php echo $i; ?>"
                                data-selected="<?php echo htmlspecialchars($ba['bank_code']); ?>"
                                onchange="loadBankBranches(this)">
                            <option value="">Select Bank</option>
                            <?php
                            foreach ($banks as $bank):
                            ?>
                                <option value="<?php echo $bank['bank_code']; ?>"
                                    <?php echo $ba['bank_code'] === $bank['bank_code'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($bank['bank_code'] . ' - ' . $bank['bank_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Branch</label>
                        <select name="bank_accounts[<?php echo $i; ?>][branch_code]"
                                id="branch-select-e<?php echo $i; ?>" class="form-input"
                                data-selected="<?php echo htmlspecialchars($ba['branch_code']); ?>">
                            <option value="">Select Bank Branch</option>
                            <?php
                            if ($ba['bank_code']) {
                                foreach (ec_rows($conn, "SELECT branch_code, branch_name FROM bank_branches WHERE bank_code = '" . mysqli_real_escape_string($conn, $ba['bank_code']) . "' ORDER BY branch_name") as $bb):
                            ?>
                                <option value="<?php echo $bb['branch_code']; ?>"
                                    <?php echo $ba['branch_code'] === $bb['branch_code'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($bb['branch_code'] . ' - ' . $bb['branch_name']); ?>
                                </option>
                            <?php
                                endforeach;
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="bank_accounts[<?php echo $i; ?>][account_number]" class="form-input"
                           value="<?php echo htmlspecialchars($ba['account_number']); ?>"
                           placeholder="Enter account number">
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Documents & Signatures -->
    <div class="content-card">
        <h3 class="card-title"><i class="fa-solid fa-file-signature"></i> Documents & Signatures</h3>
        <div class="form-row">
            <!-- Seal -->
            <div class="form-group">
                <label class="form-label">Customer Seal</label>
                <?php if (!empty($customer['customer_seal']) && file_exists($customer['customer_seal'])): ?>
                <div class="current-file">
                    <img src="<?php echo htmlspecialchars($customer['customer_seal']); ?>" alt="Current seal">
                    <small>Current seal — upload a new file to replace</small>
                </div>
                <?php endif; ?>
                <div class="file-upload-wrapper">
                    <input type="file" name="customer_seal" id="customer_seal" class="file-input"
                           accept="image/*" onchange="previewFile(this, 'seal_preview')">
                    <label for="customer_seal" class="file-label">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span><?php echo !empty($customer['customer_seal']) ? 'Upload new seal (replaces current)' : 'Click to upload seal image'; ?></span>
                        <small>PNG, JPG, GIF up to 10MB</small>
                    </label>
                    <div id="seal_preview" class="file-preview"></div>
                </div>
            </div>
            <!-- Signature -->
            <div class="form-group">
                <label class="form-label">Customer Signature</label>
                <?php if (!empty($customer['customer_signature']) && file_exists($customer['customer_signature'])): ?>
                <div class="current-file">
                    <img src="<?php echo htmlspecialchars($customer['customer_signature']); ?>" alt="Current signature">
                    <small>Current signature — upload a new file to replace</small>
                </div>
                <?php endif; ?>
                <div class="file-upload-wrapper">
                    <input type="file" name="customer_signature" id="customer_signature" class="file-input"
                           accept="image/*" onchange="previewFile(this, 'signature_preview')">
                    <label for="customer_signature" class="file-label">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span><?php echo !empty($customer['customer_signature']) ? 'Upload new signature (replaces current)' : 'Click to upload signature image'; ?></span>
                        <small>PNG, JPG, GIF up to 10MB</small>
                    </label>
                    <div id="signature_preview" class="file-preview"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="form-actions">
        <a href="customers.php" class="btn btn-secondary">
            <i class="fa-solid fa-xmark"></i> Cancel
        </a>
        <a href="view_customer.php?id=<?php echo $id; ?>" class="btn btn-secondary">
            <i class="fa-solid fa-eye"></i> View Customer
        </a>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-check"></i> Update Customer
        </button>
    </div>
</form>

<style>
.tcode-badge {
    background:#f3f4f6;color:#374151;font-size:12px;font-weight:600;
    padding:2px 10px;border-radius:20px;
}
.auto-default-badge {
    background:#eff6ff;color:#1d4ed8;font-size:10px;font-weight:600;
    padding:1px 7px;border-radius:20px;margin-left:4px;vertical-align:middle;
    display:inline-flex;align-items:center;gap:3px;
}
.required-field .form-input,
.required-field .select2-container--default .select2-selection--single {
    background-color:#fffbeb !important;
}
.required { color:#ef4444; }

.content-card {
    background:#fff;border:1px solid #e5e5e5;border-radius:8px;
    padding:16px;margin-bottom:16px;
}
.card-title {
    font-size:15px;font-weight:600;margin-bottom:12px;color:#1f2937;
    display:flex;align-items:center;gap:8px;
}
.card-title i { color:#6b7280;font-size:14px; }

.form-row { display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px; }
.form-group { margin-bottom:12px; }
.form-label { display:block;font-size:11px;font-weight:600;margin-bottom:6px;color:#374151; }
.form-input {
    width:100%;padding:8px 12px;border:1px solid #e5e5e5;border-radius:6px;
    font-size:13px;font-family:'Inter',sans-serif;transition:all 0.3s;box-sizing:border-box;
}
.form-input:focus { outline:none;border-color:#000;box-shadow:0 0 0 2px rgba(0,0,0,0.05); }
textarea.form-input { resize:vertical;min-height:60px; }

/* ── Sampath Customer Checkbox (also reused for Cheques Will Delay) ── */
.sampath-checkbox-wrap {
    display: inline-block;
}

.sampath-toggle-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
    padding: 8px 14px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    transition: all 0.2s;
}

.sampath-toggle-label:hover {
    border-color: #7c3aed;
    background: #faf5ff;
}

.sampath-toggle-label input[type="checkbox"] {
    display: none;
}

.sampath-checkmark {
    width: 18px;
    height: 18px;
    border: 2px solid #d1d5db;
    border-radius: 4px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}

.sampath-toggle-label input[type="checkbox"]:checked ~ .sampath-checkmark {
    background: #7c3aed;
    border-color: #7c3aed;
}

.sampath-toggle-label input[type="checkbox"]:checked ~ .sampath-checkmark::after {
    content: '';
    display: block;
    width: 5px;
    height: 9px;
    border: 2px solid #fff;
    border-top: none;
    border-left: none;
    transform: rotate(45deg) translate(-1px, -1px);
}

.sampath-toggle-label input[type="checkbox"]:checked ~ .sampath-label-text {
    color: #5b21b6;
    font-weight: 700;
}

.sampath-label-text {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: color 0.2s;
}

.sampath-bank-logo {
    height: 18px;
    width: auto;
    object-fit: contain;
}

/* Sampath Fields Panel */
.sampath-fields-panel {
    margin-top: 4px;
    margin-bottom: 4px;
    border-radius: 8px;
    overflow: hidden;
    border: 1.5px solid #ddd6fe;
    animation: sampathSlideDown 0.22s ease;
}

@keyframes sampathSlideDown {
    from { opacity: 0; transform: translateY(-8px); }
    to   { opacity: 1; transform: translateY(0); }
}

.sampath-fields-inner {
    background: #faf5ff;
    padding: 14px 16px 4px 16px;
}

.sampath-fields-header {
    font-size: 12px;
    font-weight: 700;
    color: #6d28d9;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.sampath-fields-panel .form-input {
    background: #fff;
    border-color: #ddd6fe;
}

.sampath-fields-panel .form-input:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 2px rgba(124,58,237,0.08);
}
/* ── /Sampath ── */

.current-file {
    display:flex;align-items:center;gap:10px;background:#f9fafb;
    border:1px solid #e5e7eb;border-radius:6px;padding:8px;margin-bottom:8px;
}
.current-file img { width:48px;height:40px;object-fit:contain;border-radius:4px; }
.current-file small { font-size:11px;color:#6b7280; }

.file-upload-wrapper { position:relative; }
.file-input { position:absolute;opacity:0;width:0;height:0; }
.file-label {
    display:block;padding:20px 16px;background:#f9fafb;border:2px dashed #d1d5db;
    border-radius:6px;text-align:center;cursor:pointer;transition:all 0.3s;
}
.file-label:hover { border-color:#000;background:#fff; }
.file-label i { display:block;font-size:20px;color:#6b7280;margin-bottom:6px; }
.file-label span { display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:2px; }
.file-label small { display:block;font-size:10px;color:#9ca3af; }
.file-preview { margin-top:8px;text-align:center; }
.file-preview img { max-width:150px;max-height:100px;border-radius:6px;border:1px solid #e5e5e5; }

.bank-account-item {
    background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;
    padding:12px;margin-bottom:12px;position:relative;
}
.bank-account-header { display:flex;justify-content:space-between;align-items:center;margin-bottom:12px; }
.bank-account-title { font-size:12px;font-weight:600;color:#374151; }
.btn-remove-account {
    background:#ef4444;color:#fff;border:none;padding:4px 10px;border-radius:4px;
    font-size:11px;cursor:pointer;transition:all 0.3s;
    display:inline-flex;align-items:center;gap:4px;
}
.btn-remove-account:hover { background:#dc2626; }

.form-actions {
    display:flex;gap:10px;justify-content:flex-end;margin-top:16px;
    padding:12px;background:#f9fafb;border-radius:6px;
}
.btn {
    display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border:none;
    border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;
    transition:all 0.3s;text-decoration:none;font-family:'Inter',sans-serif;
}
.btn-primary { background:#000;color:#fff; }
.btn-primary:hover { background:#333; }
.btn-secondary { background:#f5f5f5;color:#333;border:1px solid #e5e5e5; }
.btn-secondary:hover { background:#e5e5e5; }
.btn-sm { padding:6px 12px;font-size:12px; }

.alert { padding:10px 14px;border-radius:6px;margin-bottom:16px;display:flex;align-items:center;gap:8px;font-size:12px;font-weight:500; }
.alert-error   { background:#fef2f2;color:#991b1b;border:1px solid #fecaca; }
.alert-warning { background:#fffbeb;color:#92400e;border:1px solid #fde68a; }
.alert-info    { background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe; }

.badge { display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600; }
.badge-non-approved { background:#fee2e2;color:#991b1b; }
.badge-sampath { background:#f3e8ff;color:#6d28d9; }
.badge-cheque-delay { background:#fef3c7;color:#92400e; }

/* Select2 */
.select2-container--default .select2-selection--single {
    height:34px !important;border:1px solid #e5e5e5 !important;border-radius:6px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height:32px !important;padding-left:12px !important;font-size:13px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow { height:32px !important; }
.select2-container--default.select2-container--focus .select2-selection--single { border-color:#000 !important; }
.required-field .select2-container--default .select2-selection--single { background-color:#fffbeb !important; }

@media(max-width:768px){
    .form-row { grid-template-columns:1fr; }
    .form-actions { flex-direction:column; }
    .form-actions .btn { width:100%;justify-content:center; }
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
let bankAccountCounter = 1000; // offset from existing

$(document).ready(function() {
    $('.select2').select2({ width:'100%' });
    $('#route').select2({ width:'100%', placeholder:'Select Route' });

    // Client-side validation before submit
    $('#editCustomerForm').on('submit', function(e) {
        const paymentMode = $('#payment_mode').val();
        const creditDays  = $('#credit_days').val().trim();
        const route       = $('#route').val();
        const telephone   = $('input[name="telephone_number"]').val().trim();
        const address     = $('textarea[name="address"]').val().trim();

        let errors = [];

        if (!route)       errors.push('Route is required.');
        if (!telephone)   errors.push('Telephone Number is required.');
        if (!address)     errors.push('Address is required.');
        if (!paymentMode) errors.push('Payment Mode is required.');
        if (creditDays === '' || isNaN(creditDays)) errors.push('Credit Policy Days is required.');

        // Sampath validation
        const sampathChecked = document.getElementById('is_sampath_customer').checked;
        if (sampathChecked) {
            const outletCode = document.getElementById('sampath_outlet_code').value.trim();
            const outletName = document.getElementById('sampath_outlet_name').value.trim();
            if (!outletCode) errors.push('Sampath Outlet Code is required.');
            if (!outletName) errors.push('Sampath Outlet Name is required.');
        }

        if (errors.length > 0) {
            e.preventDefault();
            alert('Please fix the following:\n\n' + errors.join('\n'));
        }
    });
});

// ── Sampath toggle ──
function toggleSampathFields(checkbox) {
    const panel = document.getElementById('sampath_fields');
    const codeInput = document.getElementById('sampath_outlet_code');
    const nameInput = document.getElementById('sampath_outlet_name');

    if (checkbox.checked) {
        panel.style.display = 'block';
        codeInput.required = true;
        nameInput.required = true;
    } else {
        panel.style.display = 'none';
        codeInput.required = false;
        nameInput.required = false;
        codeInput.value = '';
        nameInput.value = '';
    }
}

function loadCompanyBranches() {
    const companyId = document.getElementById('company_id').value;
    const branchSelect = document.getElementById('branch_id');
    branchSelect.innerHTML = '<option value="">Select Branch</option>';
    if (companyId) {
        fetch('get_branches.php?company_id=' + companyId)
            .then(r => r.json())
            .then(data => {
                data.forEach(b => {
                    const o = document.createElement('option');
                    o.value = b.id;
                    o.textContent = b.branch_code + ' - ' + b.branch_name;
                    branchSelect.appendChild(o);
                });
                $('#branch_id').select2('destroy').select2({ width:'100%' });
            });
    }
}

function addBankAccount() {
    bankAccountCounter++;
    const container = document.getElementById('bankAccountsContainer');
    const div = document.createElement('div');
    div.className = 'bank-account-item';
    div.id = 'bank-account-' + bankAccountCounter;

    div.innerHTML = `
        <div class="bank-account-header">
            <span class="bank-account-title"><i class="fa-solid fa-building-columns"></i> New Bank Account</span>
            <button type="button" class="btn-remove-account" onclick="this.closest('.bank-account-item').remove()">
                <i class="fa-solid fa-trash"></i> Remove
            </button>
        </div>
        <div class="form-group">
            <label class="form-label">Account Holder Name</label>
            <input type="text" name="bank_accounts[${bankAccountCounter}][account_holder_name]" class="form-input" placeholder="Enter account holder name">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Bank</label>
                <select name="bank_accounts[${bankAccountCounter}][bank_code]" class="form-input bank-select"
                        data-counter="${bankAccountCounter}" onchange="loadBankBranches(this)">
                    <option value="">Select Bank</option>
                    <?php
                    foreach ($banks as $bank):
                    ?>
                        <option value="<?php echo $bank['bank_code']; ?>">
                            <?php echo htmlspecialchars($bank['bank_code'] . ' - ' . $bank['bank_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Branch</label>
                <select name="bank_accounts[${bankAccountCounter}][branch_code]"
                        id="branch-select-${bankAccountCounter}" class="form-input">
                    <option value="">Select Bank Branch</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Account Number</label>
            <input type="text" name="bank_accounts[${bankAccountCounter}][account_number]" class="form-input" placeholder="Enter account number">
        </div>`;

    container.appendChild(div);
    $(div).find('.bank-select').select2({ width:'100%' });
}

function loadBankBranches(sel) {
    const bankCode    = sel.value;
    const counter     = sel.getAttribute('data-counter');
    const branchSel   = document.getElementById('branch-select-' + counter);
    branchSel.innerHTML = '<option value="">Select Bank Branch</option>';
    if (bankCode) {
        fetch('get_bank_branches.php?bank_code=' + bankCode)
            .then(r => r.json())
            .then(data => {
                data.forEach(b => {
                    const o = document.createElement('option');
                    o.value = b.branch_code;
                    o.textContent = b.branch_code + ' - ' + b.branch_name;
                    branchSel.appendChild(o);
                });
            });
    }
}

function previewFile(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => { preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`; };
        reader.readAsDataURL(file);
    }
}
</script>

<?php include 'footer.php'; ?>