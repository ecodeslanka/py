<?php
$page_title = "Course Payment";
require_once 'config.php';
include 'header.php';

$conn = getDBConnection();
if (!$conn) {
    die("Error: Database connection failed");
}

// Auto-create the course_payments table (safe if it already exists)
$conn->query("CREATE TABLE IF NOT EXISTS course_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    package_id INT NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_month VARCHAR(20) NOT NULL,
    payment_year INT NOT NULL,
    payment_slip LONGBLOB NULL,
    payment_slip_type VARCHAR(50) NULL,
    notes TEXT NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_student (student_id),
    KEY idx_package (package_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Auto-create enrollment link table (records which students are on which package)
$conn->query("CREATE TABLE IF NOT EXISTS course_package_students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    package_id INT NOT NULL,
    student_id INT NOT NULL,
    enrolled_at DATETIME NOT NULL,
    UNIQUE KEY uniq_package_student (package_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$user_id = getCurrentUser();

// Get current month/year for defaults
$current_month = date('F');
$current_year  = date('Y');
$current_date  = date('Y-m-d');

$months = ['January', 'February', 'March', 'April', 'May', 'June',
           'July', 'August', 'September', 'October', 'November', 'December'];
$years  = range(date('Y'), date('Y') + 5);

// Fetch active course packages for selection
$pkg_stmt = $conn->prepare("SELECT id, package_name, price FROM course_packages WHERE user_id = ? AND is_active = 1 ORDER BY package_name ASC");
$pkg_stmt->bind_param("i", $user_id);
$pkg_stmt->execute();
$course_packages = $pkg_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pkg_stmt->close();

$conn->close();
?>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --primary-color: #667eea;
        --secondary-color: #764ba2;
        --success-color: #10b981;
        --warning-color: #f59e0b;
        --danger-color: #ef4444;
        --dark: #2c3e50;
        --gray: #6b7280;
        --gray-light: #e5e7eb;
        --light: #f3f4f6;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f8f9fa;
        color: var(--dark);
    }

    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
    }

    .page-header {
        margin-bottom: 2rem;
    }

    .page-header h1 {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .page-header p {
        color: var(--gray);
        font-size: 1rem;
    }

    /* ---------- Step indicator ---------- */
    .steps-bar {
        display: flex;
        gap: 1rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
    }

    .step-pill {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.6rem 1.1rem;
        border-radius: 999px;
        background: var(--light);
        color: var(--gray);
        font-weight: 600;
        font-size: 0.9rem;
    }

    .step-pill .step-num {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--gray-light);
        color: var(--gray);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
    }

    .step-pill.done {
        background: #d1fae5;
        color: #065f46;
    }

    .step-pill.done .step-num {
        background: var(--success-color);
        color: white;
    }

    .step-pill.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .step-pill.active .step-num {
        background: rgba(255,255,255,0.25);
        color: white;
    }

    /* ---------- Course package selection ---------- */
    .section-card {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
    }

    .change-link {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--primary-color);
        cursor: pointer;
        text-decoration: underline;
    }

    .package-select-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 1rem;
    }

    .package-select-card {
        border: 2px solid var(--gray-light);
        border-radius: 8px;
        padding: 1.1rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .package-select-card:hover {
        border-color: var(--primary-color);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
    }

    .package-select-card.selected {
        border-color: var(--primary-color);
        background: rgba(102, 126, 234, 0.06);
    }

    .package-select-card h4 {
        font-size: 1.05rem;
        margin-bottom: 0.4rem;
        color: var(--dark);
    }

    .package-select-price {
        display: inline-block;
        background: linear-gradient(135deg, #ede9fe 0%, #e0e7ff 100%);
        color: var(--secondary-color);
        font-weight: 700;
        padding: 0.25rem 0.7rem;
        border-radius: 6px;
        font-size: 0.9rem;
    }

    .selected-package-banner {
        display: none;
        align-items: center;
        justify-content: space-between;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.25rem 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
    }

    .selected-package-banner.show {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .selected-package-banner h3 {
        font-size: 1.3rem;
        margin-bottom: 0.2rem;
    }

    .selected-package-banner .price-tag {
        font-size: 1rem;
        opacity: 0.95;
    }

    .selected-package-banner button {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
    }

    .selected-package-banner button:hover {
        background: rgba(255,255,255,0.32);
    }

    .disabled-section {
        opacity: 0.5;
        pointer-events: none;
        filter: grayscale(0.3);
    }

    /* ---------- Student search (reused pattern) ---------- */
    .search-box {
        position: relative;
    }

    .search-box input {
        width: 100%;
        padding: 1rem 1rem 1rem 3rem;
        border: 2px solid var(--gray-light);
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s;
    }

    .search-box input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .search-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.2rem;
        color: var(--gray);
    }

    .student-results {
        margin-top: 1rem;
        max-height: 300px;
        overflow-y: auto;
        border: 1px solid var(--gray-light);
        border-radius: 8px;
        display: none;
        background: white;
    }

    .student-results.show {
        display: block;
    }

    .student-item {
        padding: 1rem;
        border-bottom: 1px solid var(--gray-light);
        cursor: pointer;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .student-item:hover {
        background: var(--light);
    }

    .student-item:last-child {
        border-bottom: none;
    }

    .student-photo-small {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        object-fit: cover;
    }

    .no-photo-small {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }

    .student-info {
        flex: 1;
    }

    .student-code-small {
        display: inline-block;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .student-name-small {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 0.25rem;
    }

    .student-mobile-small {
        color: var(--gray);
        font-size: 0.85rem;
    }

    .selected-student-card {
        display: none;
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
    }

    .selected-student-card.show {
        display: block;
    }

    .student-card-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .student-photo-large {
        width: 80px;
        height: 80px;
        border-radius: 12px;
        object-fit: cover;
        border: 3px solid white;
    }

    .no-photo-large {
        width: 80px;
        height: 80px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        border: 3px solid white;
    }

    .student-card-info h3 {
        font-size: 1.5rem;
        margin-bottom: 0.25rem;
    }

    .student-card-details {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
        opacity: 0.95;
    }

    /* ---------- Balance summary ---------- */
    .balance-strip {
        display: none;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .balance-strip.show { display: grid; }

    .balance-box {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        padding: 1.1rem;
        text-align: center;
    }

    .balance-box .label {
        font-size: 0.8rem;
        color: var(--gray);
        margin-bottom: 0.35rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .balance-box .value {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--dark);
    }

    .balance-box.paid .value { color: var(--success-color); }
    .balance-box.due .value { color: var(--danger-color); }

    /* ---------- Payment form ---------- */
    .payment-form-section {
        display: none;
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .payment-form-section.show {
        display: block;
    }

    .form-header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 0.75rem;
        border: 1px solid var(--gray-light);
        border-radius: 6px;
        font-size: 0.95rem;
        font-family: inherit;
        transition: all 0.3s;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .form-group small {
        margin-top: 0.25rem;
        color: var(--gray);
        font-size: 0.85rem;
    }

    .file-upload-wrapper {
        position: relative;
    }

    .file-upload-label {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 1rem;
        border: 2px dashed var(--gray-light);
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s;
        background: var(--light);
    }

    .file-upload-label:hover {
        border-color: var(--primary-color);
        background: rgba(102, 126, 234, 0.05);
    }

    .file-upload-input {
        display: none;
    }

    .slip-preview {
        margin-top: 1rem;
        text-align: center;
        display: none;
    }

    .slip-preview.show {
        display: block;
    }

    .slip-preview img {
        max-width: 300px;
        max-height: 300px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .slip-info {
        margin-top: 0.5rem;
        color: var(--gray);
        font-size: 0.85rem;
    }

    .btn-group {
        display: flex;
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .btn-success {
        background: var(--success-color);
        color: white;
    }

    .btn-success:hover {
        background: #059669;
        transform: translateY(-2px);
    }

    .btn-secondary {
        background: var(--gray);
        color: white;
    }

    .btn-secondary:hover {
        background: #4b5563;
    }

    /* ---------- Payment history ---------- */
    .payment-history-section {
        display: none;
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .payment-history-section.show {
        display: block;
    }

    .history-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .history-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
    }

    .history-table {
        width: 100%;
        border-collapse: collapse;
    }

    .history-table thead {
        background: var(--light);
    }

    .history-table th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        color: var(--dark);
        border-bottom: 2px solid var(--gray-light);
    }

    .history-table td {
        padding: 1rem 0.75rem;
        border-bottom: 1px solid var(--gray-light);
    }

    .history-table tr:hover {
        background: var(--light);
    }

    .amount-badge {
        display: inline-block;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 4px;
        font-weight: 600;
    }

    .month-badge {
        display: inline-block;
        background: #dbeafe;
        color: #1e40af;
        padding: 0.4rem 0.8rem;
        border-radius: 4px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .date-text {
        color: var(--gray);
        font-size: 0.9rem;
    }

    .slip-link {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .slip-link:hover {
        text-decoration: underline;
    }

    .no-slip-text {
        color: var(--gray);
        font-style: italic;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: var(--gray);
    }

    .empty-state-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .alert {
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
        display: none;
    }

    .alert.show {
        display: block;
    }

    .alert-success {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #10b981;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #ef4444;
    }

    .loading-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }

    .loading-overlay.show {
        display: flex;
    }

    .spinner {
        border: 4px solid #f3f4f6;
        border-top: 4px solid var(--primary-color);
        border-radius: 50%;
        width: 50px;
        height: 50px;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    @media (max-width: 768px) {
        .container {
            padding: 1rem;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .btn-group {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }

        .history-table {
            font-size: 0.85rem;
        }

        .history-table th,
        .history-table td {
            padding: 0.5rem;
        }
    }
</style>

<div class="container">

    <div class="page-header">
        <h1>💳 Course Payment</h1>
        <p>Select a course package, choose a student, and record their payment</p>
    </div>

    <div class="steps-bar">
        <div class="step-pill active" id="stepPill1"><span class="step-num">1</span> Select Course</div>
        <div class="step-pill" id="stepPill2"><span class="step-num">2</span> Select Student</div>
        <div class="step-pill" id="stepPill3"><span class="step-num">3</span> Add Payment</div>
    </div>

    <!-- Alert Messages -->
    <div id="alertMessage" class="alert"></div>

    <!-- Step 1: Course Package Selection -->
    <div class="section-card" id="packageSection">
        <div class="section-header">
            <span>📦 Select Course Package</span>
        </div>
        <div class="package-select-grid">
            <?php if (empty($course_packages)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <p>No active course packages found. Create one in Course Packages first.</p>
                </div>
            <?php else: ?>
                <?php foreach ($course_packages as $pkg): ?>
                    <div class="package-select-card"
                         data-id="<?php echo $pkg['id']; ?>"
                         data-name="<?php echo htmlspecialchars($pkg['package_name'], ENT_QUOTES); ?>"
                         data-price="<?php echo htmlspecialchars($pkg['price']); ?>"
                         onclick="selectPackage(this)">
                        <h4><?php echo htmlspecialchars($pkg['package_name']); ?></h4>
                        <span class="package-select-price">Rs. <?php echo number_format((float)$pkg['price'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Selected Package Banner -->
    <div id="selectedPackageBanner" class="selected-package-banner">
        <div>
            <h3 id="selectedPackageName"></h3>
            <div class="price-tag">Price: Rs. <span id="selectedPackagePrice"></span></div>
        </div>
        <button type="button" onclick="clearPackage()">🔄 Change Course</button>
    </div>

    <!-- Step 2: Student Search -->
    <div class="section-card disabled-section" id="studentSearchSection">
        <div class="section-header">
            🔍 Search Student
        </div>
        <div class="search-box">
            <span class="search-icon">🔍</span>
            <input type="text"
                   id="studentSearch"
                   placeholder="Search by Student Code, Name, or Mobile Number..."
                   autocomplete="off">
        </div>
        <div id="studentResults" class="student-results"></div>
    </div>

    <!-- Selected Student Card -->
    <div id="selectedStudentCard" class="selected-student-card"></div>

    <!-- Balance Summary -->
    <div id="balanceStrip" class="balance-strip">
        <div class="balance-box">
            <div class="label">Package Price</div>
            <div class="value" id="balancePrice">Rs. 0.00</div>
        </div>
        <div class="balance-box paid">
            <div class="label">Total Paid</div>
            <div class="value" id="balancePaid">Rs. 0.00</div>
        </div>
        <div class="balance-box due">
            <div class="label">Balance Due</div>
            <div class="value" id="balanceDue">Rs. 0.00</div>
        </div>
    </div>

    <!-- Step 3: Payment Form -->
    <div id="paymentFormSection" class="payment-form-section">
        <div class="form-header">
            💰 Add New Payment
        </div>
        <form id="paymentForm">
            <input type="hidden" id="student_id" name="student_id">
            <input type="hidden" id="package_id" name="package_id">

            <div class="form-grid">
                <div class="form-group">
                    <label>💵 Payment Amount *</label>
                    <input type="number"
                           id="payment_amount"
                           name="payment_amount"
                           step="0.01"
                           min="0"
                           required
                           placeholder="0.00">
                    <small>Defaults to the package price — adjust for part payments</small>
                </div>

                <div class="form-group">
                    <label>📅 Payment Date *</label>
                    <input type="date"
                           id="payment_date"
                           name="payment_date"
                           value="<?php echo $current_date; ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>📆 Payment Month *</label>
                    <select id="payment_month" name="payment_month" required>
                        <?php foreach ($months as $month): ?>
                            <option value="<?php echo $month; ?>"
                                    <?php echo $month === $current_month ? 'selected' : ''; ?>>
                                <?php echo $month; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>📅 Payment Year *</label>
                    <select id="payment_year" name="payment_year" required>
                        <?php foreach ($years as $year): ?>
                            <option value="<?php echo $year; ?>"
                                    <?php echo $year == $current_year ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>📝 Notes (Optional)</label>
                <textarea id="notes"
                          name="notes"
                          rows="3"
                          placeholder="Add any additional notes..."></textarea>
            </div>

            <div class="form-group">
                <label>📄 Payment Slip (Optional)</label>
                <div class="file-upload-wrapper">
                    <label for="payment_slip" class="file-upload-label">
                        <span>📤</span>
                        <span>Click to upload payment slip</span>
                    </label>
                    <input type="file"
                           id="payment_slip"
                           name="payment_slip"
                           accept="image/*"
                           class="file-upload-input">
                </div>
                <small>Supported: JPG, PNG, GIF (Max 5MB - will be compressed)</small>
            </div>

            <div id="slipPreview" class="slip-preview"></div>

            <div class="btn-group">
                <button type="submit" class="btn btn-success">
                    💾 Save Payment
                </button>
                <button type="button" onclick="clearForm()" class="btn btn-secondary">
                    🔄 Clear Form
                </button>
            </div>
        </form>
    </div>

    <!-- Payment History Section -->
    <div id="paymentHistorySection" class="payment-history-section">
        <div class="history-header">
            <div class="history-title">
                📊 Payment History (this course)
            </div>
        </div>
        <div id="paymentHistoryContent"></div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay">
    <div class="spinner"></div>
</div>

<script>
let selectedStudent = null;
let selectedPackage = null;
let searchTimeout = null;

// ---------- Step 1: Package selection ----------
function selectPackage(el) {
    document.querySelectorAll('.package-select-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');

    selectedPackage = {
        id: el.dataset.id,
        name: el.dataset.name,
        price: el.dataset.price
    };

    document.getElementById('package_id').value = selectedPackage.id;
    document.getElementById('selectedPackageName').textContent = selectedPackage.name;
    document.getElementById('selectedPackagePrice').textContent = parseFloat(selectedPackage.price).toFixed(2);
    document.getElementById('selectedPackageBanner').classList.add('show');
    document.getElementById('payment_amount').value = parseFloat(selectedPackage.price).toFixed(2);

    document.getElementById('packageSection').style.display = 'none';
    document.getElementById('studentSearchSection').classList.remove('disabled-section');

    updateSteps(2);

    // If a student was already picked before changing course, refresh history/balance
    if (selectedStudent) {
        loadPaymentHistory();
    }
}

function clearPackage() {
    selectedPackage = null;
    document.getElementById('package_id').value = '';
    document.getElementById('selectedPackageBanner').classList.remove('show');
    document.getElementById('packageSection').style.display = 'block';
    document.querySelectorAll('.package-select-card').forEach(c => c.classList.remove('selected'));

    document.getElementById('studentSearchSection').classList.add('disabled-section');
    document.getElementById('selectedStudentCard').classList.remove('show');
    document.getElementById('balanceStrip').classList.remove('show');
    document.getElementById('paymentFormSection').classList.remove('show');
    document.getElementById('paymentHistorySection').classList.remove('show');
    selectedStudent = null;

    updateSteps(1);
}

function updateSteps(step) {
    for (let i = 1; i <= 3; i++) {
        const pill = document.getElementById('stepPill' + i);
        pill.classList.remove('active', 'done');
        if (i < step) pill.classList.add('done');
        if (i === step) pill.classList.add('active');
    }
}

// ---------- Step 2: Student search ----------
document.getElementById('studentSearch').addEventListener('input', function(e) {
    const searchTerm = e.target.value.trim();

    clearTimeout(searchTimeout);

    if (searchTerm.length < 2) {
        document.getElementById('studentResults').classList.remove('show');
        return;
    }

    searchTimeout = setTimeout(() => {
        searchStudents(searchTerm);
    }, 300);
});

async function searchStudents(searchTerm) {
    try {
        const response = await fetch('search_students.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ search: searchTerm })
        });

        const data = await response.json();

        if (data.success) {
            displaySearchResults(data.students);
        } else {
            showAlert('Error searching students: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('Failed to search students', 'error');
    }
}

function displaySearchResults(students) {
    const resultsDiv = document.getElementById('studentResults');

    if (students.length === 0) {
        resultsDiv.innerHTML = '<div class="empty-state" style="padding: 1rem;">No students found</div>';
        resultsDiv.classList.add('show');
        return;
    }

    resultsDiv.innerHTML = students.map(student => {
        const photoHtml = student.image_filename
            ? `<img src="uploads/students/${escapeHtml(student.image_filename)}" class="student-photo-small" alt="Photo">`
            : `<div class="no-photo-small">📷</div>`;

        return `
            <div class="student-item" onclick='selectStudent(${JSON.stringify(student)})'>
                ${photoHtml}
                <div class="student-info">
                    <div class="student-code-small">${escapeHtml(student.student_code)}</div>
                    <div class="student-name-small">${escapeHtml(student.student_name)}</div>
                    <div class="student-mobile-small">📱 ${escapeHtml(student.mobile_no)}</div>
                </div>
            </div>
        `;
    }).join('');

    resultsDiv.classList.add('show');
}

function selectStudent(student) {
    selectedStudent = student;

    document.getElementById('studentResults').classList.remove('show');
    document.getElementById('studentSearch').value = '';

    const photoHtml = student.image_filename
        ? `<img src="uploads/students/${escapeHtml(student.image_filename)}" class="student-photo-large" alt="Photo">`
        : `<div class="no-photo-large">📷</div>`;

    document.getElementById('selectedStudentCard').innerHTML = `
        <div class="student-card-header">
            ${photoHtml}
            <div class="student-card-info">
                <h3>${escapeHtml(student.student_name)}</h3>
                <div style="opacity: 0.9;">${escapeHtml(student.student_code)}</div>
            </div>
        </div>
        <div class="student-card-details">
            <div>📱 ${escapeHtml(student.mobile_no)}</div>
            ${student.birthday ? `<div>🎂 ${formatBirthday(student.birthday)}</div>` : ''}
        </div>
    `;
    document.getElementById('selectedStudentCard').classList.add('show');

    document.getElementById('student_id').value = student.id;

    document.getElementById('paymentFormSection').classList.add('show');
    document.getElementById('paymentHistorySection').classList.add('show');

    updateSteps(3);

    loadPaymentHistory();
}

// ---------- Payment history + balance for the selected student/package ----------
async function loadPaymentHistory() {
    if (!selectedStudent || !selectedPackage) return;

    try {
        const response = await fetch('get_course_payment_history.php?student_id=' + selectedStudent.id + '&package_id=' + selectedPackage.id);
        const data = await response.json();

        if (data.success) {
            displayPaymentHistory(data.payments);
            updateBalanceStrip(data.total_paid);
        } else {
            document.getElementById('paymentHistoryContent').innerHTML =
                '<div class="empty-state"><div class="empty-state-icon">💳</div><p>Failed to load payment history</p></div>';
        }
    } catch (error) {
        console.error('Error:', error);
        document.getElementById('paymentHistoryContent').innerHTML =
            '<div class="empty-state"><div class="empty-state-icon">💳</div><p>Failed to load payment history</p></div>';
    }
}

function updateBalanceStrip(totalPaid) {
    const price = parseFloat(selectedPackage.price) || 0;
    const paid = parseFloat(totalPaid) || 0;
    const due = Math.max(price - paid, 0);

    document.getElementById('balancePrice').textContent = 'Rs. ' + price.toFixed(2);
    document.getElementById('balancePaid').textContent = 'Rs. ' + paid.toFixed(2);
    document.getElementById('balanceDue').textContent = 'Rs. ' + due.toFixed(2);
    document.getElementById('balanceStrip').classList.add('show');
}

function displayPaymentHistory(payments) {
    const contentDiv = document.getElementById('paymentHistoryContent');

    if (payments.length === 0) {
        contentDiv.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">💳</div>
                <p>No payment records found for this course yet</p>
            </div>
        `;
        return;
    }

    contentDiv.innerHTML = `
        <table class="history-table">
            <thead>
                <tr>
                    <th>Payment Month</th>
                    <th>Amount</th>
                    <th>Payment Date</th>
                    <th>Payment Slip</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                ${payments.map(payment => `
                    <tr>
                        <td><span class="month-badge">${escapeHtml(payment.payment_month)} ${payment.payment_year}</span></td>
                        <td><span class="amount-badge">LKR ${parseFloat(payment.payment_amount).toFixed(2)}</span></td>
                        <td><span class="date-text">${formatDate(payment.payment_date)}</span></td>
                        <td>
                            ${payment.has_slip
                                ? `<a href="view_course_payment_slip.php?id=${payment.id}" target="_blank" class="slip-link">📄 View Slip</a>`
                                : `<span class="no-slip-text">No slip</span>`
                            }
                        </td>
                        <td>${payment.notes ? escapeHtml(payment.notes) : '—'}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
}

// ---------- Payment slip preview ----------
document.getElementById('payment_slip').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const previewDiv = document.getElementById('slipPreview');

    if (!file) {
        previewDiv.classList.remove('show');
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        showAlert('File size must be less than 5MB', 'error');
        e.target.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        previewDiv.innerHTML = `
            <img src="${e.target.result}" alt="Payment Slip Preview">
            <div class="slip-info">
                📄 ${file.name} (${(file.size / 1024).toFixed(2)} KB)
            </div>
        `;
        previewDiv.classList.add('show');
    };
    reader.readAsDataURL(file);
});

// ---------- Submit payment ----------
document.getElementById('paymentForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!selectedPackage) {
        showAlert('Please select a course package first', 'error');
        return;
    }
    if (!selectedStudent) {
        showAlert('Please select a student first', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('student_id', document.getElementById('student_id').value);
    formData.append('package_id', document.getElementById('package_id').value);
    formData.append('payment_amount', document.getElementById('payment_amount').value);
    formData.append('payment_date', document.getElementById('payment_date').value);
    formData.append('payment_month', document.getElementById('payment_month').value);
    formData.append('payment_year', document.getElementById('payment_year').value);
    formData.append('notes', document.getElementById('notes').value);

    const slipFile = document.getElementById('payment_slip').files[0];
    if (slipFile) {
        const compressedBlob = await compressImage(slipFile);
        formData.append('payment_slip', compressedBlob, 'payment_slip.jpg');
    }

    document.getElementById('loadingOverlay').classList.add('show');

    try {
        const response = await fetch('save_course_payment.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert('✅ Payment saved successfully!', 'success');
            clearForm();
            loadPaymentHistory();
        } else {
            showAlert('❌ Error: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('❌ Failed to save payment', 'error');
    } finally {
        document.getElementById('loadingOverlay').classList.remove('show');
    }
});

// ---------- Image compression ----------
async function compressImage(file) {
    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = new Image();
            img.onload = function() {
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                let width = img.width;
                let height = img.height;
                const maxSize = 800;

                if (width > height && width > maxSize) {
                    height = (height / width) * maxSize;
                    width = maxSize;
                } else if (height > maxSize) {
                    width = (width / height) * maxSize;
                    height = maxSize;
                }

                canvas.width = width;
                canvas.height = height;
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob((blob) => {
                    resolve(blob);
                }, 'image/jpeg', 0.6);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

function clearForm() {
    document.getElementById('payment_amount').value = selectedPackage ? parseFloat(selectedPackage.price).toFixed(2) : '';
    document.getElementById('notes').value = '';
    document.getElementById('payment_slip').value = '';
    document.getElementById('slipPreview').classList.remove('show');
    document.getElementById('payment_date').value = '<?php echo $current_date; ?>';
    document.getElementById('payment_month').value = '<?php echo $current_month; ?>';
    document.getElementById('payment_year').value = '<?php echo $current_year; ?>';
}

function showAlert(message, type) {
    const alertDiv = document.getElementById('alertMessage');
    alertDiv.className = 'alert alert-' + type + ' show';
    alertDiv.textContent = message;
    setTimeout(() => {
        alertDiv.classList.remove('show');
    }, 5000);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function formatBirthday(birthday) {
    if (!birthday) return '';
    const date = new Date(birthday);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function formatDate(dateString) {
    if (!dateString) return '—';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Click outside to close search results
document.addEventListener('click', function(e) {
    if (!e.target.closest('#studentSearchSection')) {
        document.getElementById('studentResults').classList.remove('show');
    }
});
</script>
<?php include 'footer.php'; ?>
