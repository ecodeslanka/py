<?php
$page_title = "Payments Report";
require_once 'config.php';
include 'header.php';

$conn = getDBConnection();
if (!$conn) {
    die("Error: Database connection failed");
}

// Generate months array
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];

// Generate years array (5 years back to 2 years ahead)
$current_year = date('Y');
$years = range($current_year - 5, $current_year + 2);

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
        max-width: 1600px;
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

    /* Filters Section */
    .filters-section {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .filters-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .filters-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .filter-group label {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--dark);
    }

    .filter-group input,
    .filter-group select {
        padding: 0.625rem;
        border: 2px solid var(--gray-light);
        border-radius: 6px;
        font-size: 0.875rem;
        transition: all 0.3s;
    }

    .filter-group input:focus,
    .filter-group select:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .filter-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }

    .btn {
        padding: 0.625rem 1.5rem;
        border: none;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color) 0%, #764ba2 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .btn-secondary {
        background: var(--gray-light);
        color: var(--dark);
    }

    .btn-secondary:hover {
        background: #d1d5db;
    }

    .btn-success {
        background: var(--success-color);
        color: white;
    }

    .btn-success:hover {
        background: #059669;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
    }

    /* Statistics Cards */
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border-left: 4px solid var(--primary-color);
    }

    .stat-card.success {
        border-left-color: var(--success-color);
    }

    .stat-card.warning {
        border-left-color: var(--warning-color);
    }

    .stat-label {
        font-size: 0.875rem;
        color: var(--gray);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--dark);
    }

    /* Report Table */
    .report-section {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .report-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
    }

    .table-container {
        overflow-x: auto;
    }

    .report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.875rem;
    }

    .report-table thead {
        background: var(--light);
    }

    .report-table th {
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        color: var(--dark);
        border-bottom: 2px solid var(--gray-light);
        white-space: nowrap;
    }

    .report-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--gray-light);
    }

    .report-table tbody tr {
        transition: background 0.2s;
    }

    .report-table tbody tr:hover {
        background: var(--light);
    }

    .student-photo-mini {
        width: 40px;
        height: 40px;
        border-radius: 6px;
        object-fit: cover;
    }

    .no-photo-mini {
        width: 40px;
        height: 40px;
        border-radius: 6px;
        background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .student-info-cell {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .student-details {
        display: flex;
        flex-direction: column;
    }

    .student-code {
        display: inline-block;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 0.125rem 0.375rem;
        border-radius: 3px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
        width: fit-content;
    }

    .student-name {
        font-weight: 600;
        color: var(--dark);
    }

    .student-mobile {
        color: var(--gray);
        font-size: 0.75rem;
    }

    .amount-badge {
        background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        color: white;
        padding: 0.375rem 0.75rem;
        border-radius: 6px;
        font-weight: 600;
        display: inline-block;
    }

    .month-badge {
        background: linear-gradient(135deg, var(--primary-color) 0%, #764ba2 100%);
        color: white;
        padding: 0.375rem 0.75rem;
        border-radius: 6px;
        font-weight: 600;
        display: inline-block;
    }

    .date-text {
        color: var(--gray);
        font-size: 0.875rem;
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

    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-icon {
        padding: 0.5rem;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 1rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-danger {
        background: var(--danger-color);
        color: white;
    }

    .btn-danger:hover {
        background: #dc2626;
        transform: scale(1.1);
    }

    .btn-info {
        background: var(--primary-color);
        color: white;
    }

    .btn-info:hover {
        background: #5568d3;
        transform: scale(1.1);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
    }

    .empty-state-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .empty-state p {
        color: var(--gray);
        font-size: 1rem;
    }

    /* Loading Overlay */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 10000;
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

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Alert Message */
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

    /* Modal */
    .modal {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .modal.show {
        display: flex;
    }

    .modal-content {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        max-width: 500px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }

    .modal-header {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 1rem;
        color: var(--dark);
    }

    .modal-body {
        margin-bottom: 1.5rem;
        color: var(--gray);
        line-height: 1.6;
    }

    .modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }

    @media (max-width: 768px) {
        .container {
            padding: 1rem;
        }

        .filters-grid {
            grid-template-columns: 1fr;
        }

        .stats-container {
            grid-template-columns: 1fr;
        }

        .filter-actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }

        .report-table {
            font-size: 0.75rem;
        }

        .report-table th,
        .report-table td {
            padding: 0.5rem;
        }
    }
</style>

<div class="container">
    <!-- Alert Message -->
    <div id="alertMessage" class="alert"></div>

    <!-- Page Header -->
    <div class="page-header">
        <h1>📊 Payments Report</h1>
        <p>View and manage all payment records with advanced filtering</p>
    </div>

    <!-- Filters Section -->
    <div class="filters-section">
        <div class="filters-header">
            <div class="filters-title">🔍 Filters</div>
            <button class="btn btn-success" onclick="exportToExcel()">
                📥 Export to Excel
            </button>
        </div>

        <div class="filters-grid">
            <div class="filter-group">
                <label for="filterStudentCode">Student Code</label>
                <input type="text" id="filterStudentCode" placeholder="Enter student code">
            </div>

            <div class="filter-group">
                <label for="filterStudentName">Student Name</label>
                <input type="text" id="filterStudentName" placeholder="Enter student name">
            </div>

            <div class="filter-group">
                <label for="filterMonth">Payment Month</label>
                <select id="filterMonth">
                    <option value="">All Months</option>
                    <?php foreach ($months as $month): ?>
                        <option value="<?php echo $month; ?>"><?php echo $month; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="filterYear">Payment Year</label>
                <select id="filterYear">
                    <option value="">All Years</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="filterDateFrom">Date From</label>
                <input type="date" id="filterDateFrom">
            </div>

            <div class="filter-group">
                <label for="filterDateTo">Date To</label>
                <input type="date" id="filterDateTo">
            </div>
        </div>

        <div class="filter-actions">
            <button class="btn btn-secondary" onclick="clearFilters()">
                🔄 Clear Filters
            </button>
            <button class="btn btn-primary" onclick="applyFilters()">
                🔍 Apply Filters
            </button>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-label">💳 Total Payments</div>
            <div class="stat-value" id="statTotalPayments">0</div>
        </div>
        <div class="stat-card success">
            <div class="stat-label">💰 Total Amount</div>
            <div class="stat-value" id="statTotalAmount">LKR 0.00</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-label">👥 Unique Students</div>
            <div class="stat-value" id="statUniqueStudents">0</div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="report-section">
        <div class="report-header">
            <div class="report-title">Payment Records</div>
            <div style="color: var(--gray); font-size: 0.875rem;">
                Showing <span id="recordCount">0</span> records
            </div>
        </div>

        <div class="table-container">
            <table class="report-table" id="paymentsTable">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Payment Month</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Payment Slip</th>
                        <th>Notes</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="paymentsTableBody">
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div class="empty-state-icon">📊</div>
                                <p>Loading payment records...</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">⚠️ Confirm Deletion</div>
        <div class="modal-body">
            Are you sure you want to delete this payment record? This action cannot be undone.
            <div style="margin-top: 1rem; padding: 1rem; background: var(--light); border-radius: 6px;">
                <strong>Payment Details:</strong><br>
                <span id="deletePaymentDetails"></span>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" onclick="confirmDelete()">Delete</button>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-spinner"></div>
</div>

<script>
let allPayments = [];
let filteredPayments = [];
let deletePaymentId = null;

// Load payments on page load
document.addEventListener('DOMContentLoaded', function() {
    loadPayments();
});

async function loadPayments() {
    document.getElementById('loadingOverlay').classList.add('show');
    
    try {
        const response = await fetch('get_all_payments.php');
        const data = await response.json();
        
        if (data.success) {
            allPayments = data.payments;
            filteredPayments = allPayments;
            displayPayments(filteredPayments);
            updateStatistics(filteredPayments);
        } else {
            showAlert('❌ Failed to load payments: ' + data.message, 'error');
            displayEmptyState();
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('❌ Failed to load payments', 'error');
        displayEmptyState();
    } finally {
        document.getElementById('loadingOverlay').classList.remove('show');
    }
}

function displayPayments(payments) {
    const tbody = document.getElementById('paymentsTableBody');
    document.getElementById('recordCount').textContent = payments.length;
    
    if (payments.length === 0) {
        displayEmptyState();
        return;
    }
    
    tbody.innerHTML = payments.map(payment => {
        const photoHtml = payment.image_filename
            ? `<img src="uploads/students/${escapeHtml(payment.image_filename)}" class="student-photo-mini" alt="Photo">`
            : `<div class="no-photo-mini">📷</div>`;
        
        return `
            <tr>
                <td>
                    <div class="student-info-cell">
                        ${photoHtml}
                        <div class="student-details">
                            <span class="student-code">${escapeHtml(payment.student_code)}</span>
                            <div class="student-name">${escapeHtml(payment.student_name)}</div>
                            <div class="student-mobile">📱 ${escapeHtml(payment.mobile_no)}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="month-badge">${escapeHtml(payment.payment_month)} ${payment.payment_year}</span>
                </td>
                <td>
                    <span class="amount-badge">LKR ${parseFloat(payment.payment_amount).toFixed(2)}</span>
                </td>
                <td>
                    <span class="date-text">${formatDate(payment.payment_date)}</span>
                </td>
                <td>
                    ${payment.has_slip 
                        ? `<a href="view_payment_slip.php?id=${payment.id}" target="_blank" class="slip-link">📄 View Slip</a>`
                        : `<span class="no-slip-text">No slip</span>`
                    }
                </td>
                <td>${payment.notes ? escapeHtml(payment.notes) : '—'}</td>
                <td>
                    <span style="color: var(--gray); font-size: 0.75rem;">
                        ${escapeHtml(payment.created_by_name || 'Unknown')}<br>
                        ${formatDateTime(payment.created_at)}
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon btn-info" onclick="viewPaymentDetails(${payment.id})" title="View Details">
                            👁️
                        </button>
                        <button class="btn-icon btn-danger" onclick="openDeleteModal(${payment.id})" title="Delete">
                            🗑️
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function displayEmptyState() {
    const tbody = document.getElementById('paymentsTableBody');
    tbody.innerHTML = `
        <tr>
            <td colspan="8">
                <div class="empty-state">
                    <div class="empty-state-icon">📊</div>
                    <p>No payment records found</p>
                </div>
            </td>
        </tr>
    `;
    document.getElementById('recordCount').textContent = '0';
}

function updateStatistics(payments) {
    const totalPayments = payments.length;
    const totalAmount = payments.reduce((sum, payment) => sum + parseFloat(payment.payment_amount), 0);
    const uniqueStudents = new Set(payments.map(p => p.student_id)).size;
    
    document.getElementById('statTotalPayments').textContent = totalPayments;
    document.getElementById('statTotalAmount').textContent = `LKR ${totalAmount.toFixed(2)}`;
    document.getElementById('statUniqueStudents').textContent = uniqueStudents;
}

function applyFilters() {
    const studentCode = document.getElementById('filterStudentCode').value.toLowerCase().trim();
    const studentName = document.getElementById('filterStudentName').value.toLowerCase().trim();
    const month = document.getElementById('filterMonth').value;
    const year = document.getElementById('filterYear').value;
    const dateFrom = document.getElementById('filterDateFrom').value;
    const dateTo = document.getElementById('filterDateTo').value;
    
    filteredPayments = allPayments.filter(payment => {
        // Student code filter
        if (studentCode && !payment.student_code.toLowerCase().includes(studentCode)) {
            return false;
        }
        
        // Student name filter
        if (studentName && !payment.student_name.toLowerCase().includes(studentName)) {
            return false;
        }
        
        // Month filter
        if (month && payment.payment_month !== month) {
            return false;
        }
        
        // Year filter
        if (year && payment.payment_year != year) {
            return false;
        }
        
        // Date from filter
        if (dateFrom && payment.payment_date < dateFrom) {
            return false;
        }
        
        // Date to filter
        if (dateTo && payment.payment_date > dateTo) {
            return false;
        }
        
        return true;
    });
    
    displayPayments(filteredPayments);
    updateStatistics(filteredPayments);
    showAlert('✅ Filters applied successfully', 'success');
}

function clearFilters() {
    document.getElementById('filterStudentCode').value = '';
    document.getElementById('filterStudentName').value = '';
    document.getElementById('filterMonth').value = '';
    document.getElementById('filterYear').value = '';
    document.getElementById('filterDateFrom').value = '';
    document.getElementById('filterDateTo').value = '';
    
    filteredPayments = allPayments;
    displayPayments(filteredPayments);
    updateStatistics(filteredPayments);
    showAlert('✅ Filters cleared', 'success');
}

function openDeleteModal(paymentId) {
    const payment = allPayments.find(p => p.id == paymentId);
    if (!payment) return;
    
    deletePaymentId = paymentId;
    document.getElementById('deletePaymentDetails').innerHTML = `
        Student: <strong>${escapeHtml(payment.student_name)}</strong><br>
        Month: <strong>${escapeHtml(payment.payment_month)} ${payment.payment_year}</strong><br>
        Amount: <strong>LKR ${parseFloat(payment.payment_amount).toFixed(2)}</strong>
    `;
    document.getElementById('deleteModal').classList.add('show');
}

function closeDeleteModal() {
    deletePaymentId = null;
    document.getElementById('deleteModal').classList.remove('show');
}

async function confirmDelete() {
    if (!deletePaymentId) return;
    
    closeDeleteModal();
    document.getElementById('loadingOverlay').classList.add('show');
    
    try {
        const formData = new FormData();
        formData.append('payment_id', deletePaymentId);
        
        console.log('Deleting payment ID:', deletePaymentId);
        
        const response = await fetch('delete_payment.php', {
            method: 'POST',
            body: formData
        });
        
        const responseText = await response.text();
        console.log('Response text:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (e) {
            console.error('Failed to parse JSON:', e);
            showAlert('❌ Server error: Invalid response format', 'error');
            return;
        }
        
        if (data.success) {
            showAlert('✅ Payment deleted successfully', 'success');
            await loadPayments(); // Reload the payments
        } else {
            console.error('Delete failed:', data);
            showAlert('❌ Failed to delete payment: ' + data.message, 'error');
            
            // Show debug info if available
            if (data.debug) {
                console.log('Debug info:', data.debug);
            }
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('❌ Failed to delete payment: ' + error.message, 'error');
    } finally {
        document.getElementById('loadingOverlay').classList.remove('show');
    }
}

function viewPaymentDetails(paymentId) {
    // You can implement a detailed view modal here
    const payment = allPayments.find(p => p.id == paymentId);
    if (!payment) return;
    
    alert(`Payment Details:\n\nStudent: ${payment.student_name}\nCode: ${payment.student_code}\nMonth: ${payment.payment_month} ${payment.payment_year}\nAmount: LKR ${parseFloat(payment.payment_amount).toFixed(2)}\nDate: ${formatDate(payment.payment_date)}\nNotes: ${payment.notes || 'None'}`);
}

function exportToExcel() {
    if (filteredPayments.length === 0) {
        showAlert('⚠️ No records to export', 'error');
        return;
    }
    
    // Create CSV content
    let csvContent = "Student Code,Student Name,Mobile No,Payment Month,Payment Year,Amount,Payment Date,Notes,Created By,Created At\n";
    
    filteredPayments.forEach(payment => {
        csvContent += `"${payment.student_code}","${payment.student_name}","${payment.mobile_no}","${payment.payment_month}",${payment.payment_year},${payment.payment_amount},"${payment.payment_date}","${payment.notes || ''}","${payment.created_by_name || ''}","${payment.created_at}"\n`;
    });
    
    // Create download link
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `payments_report_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showAlert('✅ Report exported successfully', 'success');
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

function formatDate(dateString) {
    if (!dateString) return '—';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatDateTime(dateString) {
    if (!dateString) return '—';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal when clicking outside
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});
</script>

<?php include 'footer.php'; ?>