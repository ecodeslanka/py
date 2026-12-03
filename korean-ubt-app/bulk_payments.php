<?php
$page_title = "Bulk Payment Entry";
require_once 'config.php';
include 'header.php';

$conn = getDBConnection();
if (!$conn) {
    die("Error: Database connection failed");
}

// Get current month and year
$current_month = date('F');
$current_year = date('Y');
$current_date = date('Y-m-d');

// Generate months array
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];

// Generate years array (current year to 5 years ahead)
$years = range(date('Y'), date('Y') + 5);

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

    .main-grid {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 2rem;
    }

    /* Student Selection Section */
    .students-section {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .section-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .search-box {
        position: relative;
        margin-bottom: 1rem;
    }

    .search-box input {
        width: 100%;
        padding: 0.75rem 1rem 0.75rem 2.5rem;
        border: 2px solid var(--gray-light);
        border-radius: 6px;
        font-size: 0.875rem;
        transition: all 0.3s;
    }

    .search-box input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .search-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1rem;
        color: var(--gray);
    }

    .select-all-bar {
        background: var(--light);
        padding: 0.75rem 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .select-all-bar input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
    }

    .select-all-bar label {
        font-weight: 600;
        cursor: pointer;
        user-select: none;
    }

    .students-list {
        max-height: 500px;
        overflow-y: auto;
        border: 1px solid var(--gray-light);
        border-radius: 6px;
    }

    .student-item {
        padding: 1rem;
        border-bottom: 1px solid var(--gray-light);
        display: flex;
        align-items: center;
        gap: 1rem;
        cursor: pointer;
        transition: background 0.2s;
    }

    .student-item:hover {
        background: var(--light);
    }

    .student-item:last-child {
        border-bottom: none;
    }

    .student-item input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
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

    .student-code-badge {
        display: inline-block;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .student-name {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 0.25rem;
    }

    .student-mobile {
        color: var(--gray);
        font-size: 0.85rem;
    }

    /* Payment Details Section */
    .payment-section {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        position: sticky;
        top: 2rem;
        max-height: calc(100vh - 4rem);
        overflow-y: auto;
    }

    .selected-count {
        background: linear-gradient(135deg, var(--primary-color) 0%, #764ba2 100%);
        color: white;
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1.5rem;
        text-align: center;
    }

    .count-number {
        font-size: 2rem;
        font-weight: 700;
        display: block;
    }

    .count-label {
        font-size: 0.875rem;
        opacity: 0.9;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--dark);
        font-size: 0.875rem;
    }

    .required {
        color: var(--danger-color);
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid var(--gray-light);
        border-radius: 6px;
        font-size: 0.875rem;
        transition: all 0.3s;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .form-group textarea {
        resize: vertical;
        min-height: 80px;
    }

    .total-calculation {
        background: var(--light);
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1.5rem;
    }

    .calc-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .calc-row:last-child {
        margin-bottom: 0;
        padding-top: 0.5rem;
        border-top: 2px solid var(--gray-light);
        font-weight: 700;
        font-size: 1rem;
        color: var(--success-color);
    }

    .btn {
        width: 100%;
        padding: 1rem;
        border: none;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color) 0%, #764ba2 100%);
        color: white;
    }

    .btn-primary:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-secondary {
        background: var(--gray-light);
        color: var(--dark);
        margin-top: 0.5rem;
    }

    .btn-secondary:hover {
        background: #d1d5db;
    }

    /* Alert */
    .alert {
        padding: 1rem 1.5rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        display: none;
        align-items: center;
        gap: 0.75rem;
        font-weight: 500;
    }

    .alert.show {
        display: flex;
    }

    .alert-success {
        background: #d1fae5;
        color: #065f46;
        border: 2px solid #34d399;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 2px solid #f87171;
    }

    /* Loading Overlay */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.7);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        flex-direction: column;
        gap: 1rem;
    }

    .loading-overlay.show {
        display: flex;
    }

    .loading-spinner {
        width: 50px;
        height: 50px;
        border: 4px solid rgba(255,255,255,0.3);
        border-top-color: white;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    .loading-text {
        color: white;
        font-size: 1rem;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--gray);
    }

    .empty-state-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    @media (max-width: 1024px) {
        .main-grid {
            grid-template-columns: 1fr;
        }

        .payment-section {
            position: relative;
            top: 0;
            max-height: none;
        }
    }

    @media (max-width: 768px) {
        .container {
            padding: 1rem;
        }

        .students-section,
        .payment-section {
            padding: 1rem;
        }
    }
</style>

<div class="container">
    <!-- Alert Message -->
    <div id="alertMessage" class="alert"></div>

    <!-- Page Header -->
    <div class="page-header">
        <h1>💰 Bulk Payment Entry</h1>
        <p>Select multiple students and record payment for all at once</p>
    </div>

    <div class="main-grid">
        <!-- Students Selection -->
        <div class="students-section">
            <div class="section-header">
                <div class="section-title">👥 Select Students</div>
            </div>

            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchStudents" placeholder="Search by name, code, or mobile number...">
            </div>

            <div class="select-all-bar">
                <input type="checkbox" id="selectAll">
                <label for="selectAll">Select All (<span id="visibleCount">0</span> students)</label>
            </div>

            <div class="students-list" id="studentsList">
                <div class="empty-state">
                    <div class="empty-state-icon">📚</div>
                    <p>Loading students...</p>
                </div>
            </div>
        </div>

        <!-- Payment Details -->
        <div class="payment-section">
            <div class="section-title" style="margin-bottom: 1.5rem;">💳 Payment Details</div>

            <div class="selected-count">
                <span class="count-number" id="selectedCount">0</span>
                <span class="count-label">Students Selected</span>
            </div>

            <form id="bulkPaymentForm">
                <div class="form-group">
                    <label>Payment Amount (per student) <span class="required">*</span></label>
                    <input type="number" id="paymentAmount" step="0.01" min="0" required placeholder="Enter amount (e.g., 3000)">
                </div>

                <div class="form-group">
                    <label>Payment Date <span class="required">*</span></label>
                    <input type="date" id="paymentDate" required value="<?php echo $current_date; ?>">
                </div>

                <div class="form-group">
                    <label>Payment Month <span class="required">*</span></label>
                    <select id="paymentMonth" required>
                        <?php foreach ($months as $month): ?>
                            <option value="<?php echo $month; ?>" <?php echo $month === $current_month ? 'selected' : ''; ?>>
                                <?php echo $month; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Payment Year <span class="required">*</span></label>
                    <select id="paymentYear" required>
                        <?php foreach ($years as $year): ?>
                            <option value="<?php echo $year; ?>" <?php echo $year == $current_year ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Notes (Optional)</label>
                    <textarea id="notes" placeholder="Add any notes about this payment..."></textarea>
                </div>

                <div class="total-calculation">
                    <div class="calc-row">
                        <span>Amount per student:</span>
                        <span id="perStudentAmount">LKR 0.00</span>
                    </div>
                    <div class="calc-row">
                        <span>Students selected:</span>
                        <span id="studentCountCalc">0</span>
                    </div>
                    <div class="calc-row">
                        <span>Total Amount:</span>
                        <span id="totalAmount">LKR 0.00</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                    💾 Save Payments
                </button>

                <button type="button" class="btn btn-secondary" onclick="clearAll()">
                    🔄 Clear All
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-spinner"></div>
    <div class="loading-text">Processing payments...</div>
</div>

<script>
let allStudents = [];
let filteredStudents = [];
let selectedStudentIds = new Set();

// Load students on page load
document.addEventListener('DOMContentLoaded', function() {
    loadStudents();
    setupEventListeners();
});

function setupEventListeners() {
    // Search functionality
    document.getElementById('searchStudents').addEventListener('input', function(e) {
        filterStudents(e.target.value);
    });

    // Select all checkbox
    document.getElementById('selectAll').addEventListener('change', function(e) {
        if (e.target.checked) {
            filteredStudents.forEach(student => selectedStudentIds.add(student.id));
        } else {
            filteredStudents.forEach(student => selectedStudentIds.delete(student.id));
        }
        updateUI();
    });

    // Payment amount change
    document.getElementById('paymentAmount').addEventListener('input', updateCalculations);

    // Form submission
    document.getElementById('bulkPaymentForm').addEventListener('submit', handleSubmit);
}

async function loadStudents() {
    try {
        const response = await fetch('get_all_students.php');
        const data = await response.json();
        
        if (data.success) {
            allStudents = data.students;
            filteredStudents = allStudents;
            displayStudents(filteredStudents);
        } else {
            showAlert('❌ Failed to load students: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('❌ Failed to load students', 'error');
    }
}

function displayStudents(students) {
    const listDiv = document.getElementById('studentsList');
    
    if (students.length === 0) {
        listDiv.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">🔍</div>
                <p>No students found</p>
            </div>
        `;
        document.getElementById('visibleCount').textContent = '0';
        return;
    }
    
    document.getElementById('visibleCount').textContent = students.length;
    
    listDiv.innerHTML = students.map(student => {
        const isSelected = selectedStudentIds.has(student.id);
        const photoHtml = student.image_filename
            ? `<img src="uploads/students/${escapeHtml(student.image_filename)}" class="student-photo-small" alt="Photo">`
            : `<div class="no-photo-small">📷</div>`;
        
        return `
            <div class="student-item" onclick="toggleStudent(${student.id})">
                <input type="checkbox" ${isSelected ? 'checked' : ''} onclick="event.stopPropagation(); toggleStudent(${student.id})">
                ${photoHtml}
                <div class="student-info">
                    <span class="student-code-badge">${escapeHtml(student.student_code)}</span>
                    <div class="student-name">${escapeHtml(student.student_name)}</div>
                    <div class="student-mobile">📱 ${escapeHtml(student.mobile_no)}</div>
                </div>
            </div>
        `;
    }).join('');
}

function filterStudents(searchTerm) {
    const term = searchTerm.toLowerCase().trim();
    
    if (!term) {
        filteredStudents = allStudents;
    } else {
        filteredStudents = allStudents.filter(student => 
            student.student_name.toLowerCase().includes(term) ||
            student.student_code.toLowerCase().includes(term) ||
            student.mobile_no.includes(term)
        );
    }
    
    displayStudents(filteredStudents);
    updateSelectAllCheckbox();
}

function toggleStudent(studentId) {
    if (selectedStudentIds.has(studentId)) {
        selectedStudentIds.delete(studentId);
    } else {
        selectedStudentIds.add(studentId);
    }
    updateUI();
}

function updateUI() {
    displayStudents(filteredStudents);
    updateSelectAllCheckbox();
    updateCalculations();
    updateSubmitButton();
}

function updateSelectAllCheckbox() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const visibleIds = filteredStudents.map(s => s.id);
    const allVisibleSelected = visibleIds.length > 0 && visibleIds.every(id => selectedStudentIds.has(id));
    selectAllCheckbox.checked = allVisibleSelected;
}

function updateCalculations() {
    const count = selectedStudentIds.size;
    const amount = parseFloat(document.getElementById('paymentAmount').value) || 0;
    const total = count * amount;
    
    document.getElementById('selectedCount').textContent = count;
    document.getElementById('studentCountCalc').textContent = count;
    document.getElementById('perStudentAmount').textContent = `LKR ${amount.toFixed(2)}`;
    document.getElementById('totalAmount').textContent = `LKR ${total.toFixed(2)}`;
}

function updateSubmitButton() {
    const submitBtn = document.getElementById('submitBtn');
    const hasStudents = selectedStudentIds.size > 0;
    const hasAmount = parseFloat(document.getElementById('paymentAmount').value) > 0;
    
    submitBtn.disabled = !(hasStudents && hasAmount);
}

async function handleSubmit(e) {
    e.preventDefault();
    
    if (selectedStudentIds.size === 0) {
        showAlert('⚠️ Please select at least one student', 'error');
        return;
    }
    
    const amount = parseFloat(document.getElementById('paymentAmount').value);
    if (amount <= 0) {
        showAlert('⚠️ Please enter a valid payment amount', 'error');
        return;
    }
    
    const paymentData = {
        student_ids: Array.from(selectedStudentIds),
        payment_amount: amount,
        payment_date: document.getElementById('paymentDate').value,
        payment_month: document.getElementById('paymentMonth').value,
        payment_year: document.getElementById('paymentYear').value,
        notes: document.getElementById('notes').value
    };
    
    // Confirmation
    const totalAmount = amount * selectedStudentIds.size;
    if (!confirm(`Are you sure you want to record payment of LKR ${amount.toFixed(2)} for ${selectedStudentIds.size} students?\n\nTotal: LKR ${totalAmount.toFixed(2)}`)) {
        return;
    }
    
    document.getElementById('loadingOverlay').classList.add('show');
    
    try {
        const response = await fetch('save_bulk_payments.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(paymentData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(`✅ Successfully recorded ${data.saved_count} payments!`, 'success');
            clearAll();
        } else {
            // Check if it's an "already paid" error
            if (data.already_paid && data.already_paid.length > 0) {
                const studentList = data.already_paid_names.join('\n• ');
                const month = paymentData.payment_month;
                const year = paymentData.payment_year;
                
                showAlert(
                    `❌ ${data.count} student(s) have already paid for ${month} ${year}:\n\n• ${studentList}\n\nPlease deselect these students and try again.`,
                    'error'
                );
                
                // Optionally: Auto-deselect already paid students
                data.already_paid.forEach(student => {
                    selectedStudentIds.delete(student.id);
                });
                updateUI();
            } else {
                showAlert('❌ Error: ' + data.message, 'error');
            }
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('❌ Failed to save payments', 'error');
    } finally {
        document.getElementById('loadingOverlay').classList.remove('show');
    }
}

function clearAll() {
    selectedStudentIds.clear();
    document.getElementById('paymentAmount').value = '';
    document.getElementById('notes').value = '';
    document.getElementById('paymentDate').value = '<?php echo $current_date; ?>';
    document.getElementById('paymentMonth').value = '<?php echo $current_month; ?>';
    document.getElementById('paymentYear').value = '<?php echo $current_year; ?>';
    document.getElementById('searchStudents').value = '';
    
    filterStudents('');
    updateUI();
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

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php include 'footer.php'; ?>
