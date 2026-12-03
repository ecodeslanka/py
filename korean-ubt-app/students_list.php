<?php
$page_title = "Students List";
require_once 'config.php';
require_once 'batch_helper.php';
include 'header.php';

$conn = getDBConnection();
if (!$conn) die("Error: Database connection failed");
ensureBatchSchema($conn);
$all_batches = getAllBatches($conn);

try {
    // Initial stats (all categories)
    $stats_result = $conn->query("
        SELECT 
            COUNT(*) as total_students,
            COUNT(DISTINCT mobile_no) as unique_mobiles,
            SUM(CASE WHEN image_filename IS NOT NULL AND image_filename != '' THEN 1 ELSE 0 END) as with_photos
        FROM students");
    $stats = $stats_result->fetch_assoc();

    $recent_result = $conn->query("
        SELECT COUNT(*) as recent_registrations
        FROM students
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recent = $recent_result->fetch_assoc();
    $stats['recent_registrations'] = $recent['recent_registrations'];
    $stats['photo_percent'] = $stats['total_students'] > 0
        ? round(($stats['with_photos'] / $stats['total_students']) * 100, 1) : 0;

    // Categories from DB
    // Batches (stored in students.category, kept in sync with batches table)
    $cat_result = $conn->query("
        SELECT b.batch_name AS category, COUNT(s.id) as cnt
        FROM batches b
        LEFT JOIN students s ON s.batch_id = b.id
        GROUP BY b.id, b.batch_name ORDER BY b.batch_name DESC");
    $categories = [];
    while ($row = $cat_result->fetch_assoc()) $categories[] = $row;

} catch (Exception $e) {
    die("Database Error: " . htmlspecialchars($e->getMessage()));
}
?>
<style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary-color: #667eea;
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

        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }

        .report-header { margin-bottom: 2rem; }
        .report-header h1 { font-size: 2rem; margin-bottom: 0.5rem; color: var(--dark); }
        .report-header p  { color: var(--gray); font-size: 1rem; }

        .stats-container { margin-bottom: 2rem; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-card.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-card.info    { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        .stat-card.warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }

        .stat-card.loading-stats {
            opacity: 0.6;
            pointer-events: none;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            transition: all 0.3s;
        }

        .stat-label   { font-size: 0.9rem; opacity: 0.9; }
        .stat-percent { font-size: 1.3rem; font-weight: 600; margin-top: 0.5rem; transition: all 0.3s; }

        /* Animated count update flash */
        @keyframes statFlash {
            0%   { transform: scale(1); }
            50%  { transform: scale(1.08); }
            100% { transform: scale(1); }
        }
        .stat-value.updated { animation: statFlash 0.35s ease; }

        .action-section { display: flex; gap: 0.75rem; margin-bottom: 2rem; flex-wrap: wrap; }

        .filters-section {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-box { flex: 1; min-width: 300px; }
        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-light);
            border-radius: 4px;
            font-size: 0.95rem;
        }
        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }

        .filter-controls { display: flex; gap: 0.75rem; align-items: center; }
        .filter-controls select {
            padding: 0.75rem;
            border: 1px solid var(--gray-light);
            border-radius: 4px;
            cursor: pointer;
            background: white;
        }
        .filter-controls select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        #categoryFilter {
            border: 2px solid #667eea;
            font-weight: 600;
            color: #764ba2;
            background: linear-gradient(to bottom, #f8f5ff, #ffffff);
        }

        .category-badge {
            display: inline-block;
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }

        /* Active category label under stats */
        .category-label {
            text-align: center;
            font-size: 0.85rem;
            color: #764ba2;
            font-weight: 600;
            margin-bottom: 0.5rem;
            min-height: 1.2rem;
            transition: all 0.3s;
        }

        .table-responsive {
            overflow-x: auto;
            margin-bottom: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .results-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .results-table thead { background: #f3f4f6; border-bottom: 2px solid var(--gray-light); }
        .results-table th { padding: 1rem 0.75rem; text-align: left; font-weight: 600; color: var(--dark); }
        .results-table td { padding: 1rem 0.75rem; border-bottom: 1px solid var(--gray-light); vertical-align: middle; }
        .student-row:hover { background: #f9fafb; }
        .student-row.hidden { display: none; }

        .student-photo { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .no-photo {
            width: 50px; height: 50px; border-radius: 8px;
            background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; color: #9ca3af;
        }

        .student-code-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; padding: 0.4rem 0.8rem;
            border-radius: 4px; font-weight: 600; font-size: 0.85rem;
        }

        .student-name { font-weight: 600; color: var(--dark); }

        .mobile-badge {
            display: inline-block; background: #f3f4f6;
            padding: 0.4rem 0.75rem; border-radius: 4px;
            color: #6b7280; font-size: 0.85rem;
        }

        .date-badge {
            display: inline-block; background: #dbeafe;
            color: #1e40af; padding: 0.4rem 0.75rem;
            border-radius: 4px; font-size: 0.85rem;
        }

        .action-buttons { display: flex; gap: 0.5rem; }
        .btn-action { padding: 0.4rem 0.8rem; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: all 0.3s; }
        .btn-edit   { background: #10b981; color: white; } .btn-edit:hover   { background: #059669; }
        .btn-view   { background: #3b82f6; color: white; } .btn-view:hover   { background: #2563eb; }
        .btn-delete { background: #ef4444; color: white; } .btn-delete:hover { background: #dc2626; }

        .pagination-controls { display: flex; justify-content: center; gap: 1rem; margin-top: 2rem; }
        .page-info { padding: 0.5rem 1rem; background: var(--light); border-radius: 4px; display: flex; align-items: center; }

        .btn {
            padding: 0.75rem 1.5rem; background: var(--primary-color);
            color: white; border: none; border-radius: 4px; cursor: pointer;
            font-weight: 600; text-decoration: none; display: inline-block; transition: all 0.3s;
        }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-sm    { padding: 0.5rem 1rem; font-size: 0.9rem; }
        .btn-primary   { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-secondary { background: #6b7280; }
        .btn:disabled  { opacity: 0.5; cursor: not-allowed; transform: none; }

        .loading { text-align: center; padding: 2rem; }
        .spinner {
            border: 4px solid #f3f4f6; border-top: 4px solid var(--primary-color);
            border-radius: 50%; width: 40px; height: 40px;
            animation: spin 1s linear infinite; margin: 0 auto;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* Modal */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); animation: fadeIn 0.3s; }
        .modal.show { display: block; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        .modal-content {
            background-color: #fefefe; margin: 3% auto; padding: 0;
            border-radius: 8px; width: 90%; max-width: 600px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3); animation: slideDown 0.3s;
        }
        @keyframes slideDown { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .modal-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; border-radius: 8px 8px 0 0;
            display: flex; justify-content: space-between; align-items: center;
        }
        .modal-header h2 { margin: 0; font-size: 1.5rem; }
        .close { color: white; font-size: 2rem; font-weight: bold; cursor: pointer; background: none; border: none; padding: 0; line-height: 1; }
        .close:hover { opacity: 0.8; }

        .modal-body { padding: 2rem; max-height: 70vh; overflow-y: auto; }

        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark); }
        .form-group input, .form-group textarea {
            width: 100%; padding: 0.75rem;
            border: 1px solid var(--gray-light); border-radius: 4px;
            font-size: 0.95rem; font-family: inherit;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none; border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        .form-group input[readonly] { background-color: #f9fafb; cursor: not-allowed; }
        .form-group small { display: block; margin-top: 0.25rem; color: var(--gray); font-size: 0.85rem; }

        .photo-preview-container { margin-top: 1rem; text-align: center; }
        .photo-preview { max-width: 200px; max-height: 200px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }

        .modal-footer {
            padding: 1.5rem; background: #f9fafb; border-radius: 0 0 8px 8px;
            display: flex; justify-content: flex-end; gap: 1rem;
        }
        .btn-cancel { background: #6b7280; } .btn-cancel:hover { background: #4b5563; }
        .btn-save   { background: linear-gradient(135deg, #10b981 0%, #059669 100%); } .btn-save:hover { opacity: 0.9; }

        .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .alert-success { background-color: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .alert-error   { background-color: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }

        @media print {
            .action-section, .filters-section, .pagination-controls, .btn-action { display: none !important; }
        }

        @media (max-width: 768px) {
            .container { padding: 1rem; }
            .filters-section { flex-direction: column; }
            .search-box { min-width: 100%; }
            .filter-controls { width: 100%; flex-wrap: wrap; }
            .filter-controls select { flex: 1; min-width: 120px; }
            .results-table { font-size: 0.8rem; }
            .results-table th, .results-table td { padding: 0.5rem; }
            .action-section { flex-direction: column; }
            .btn { width: 100%; }
            .modal-content { width: 95%; margin: 5% auto; }
            .modal-body { padding: 1.5rem; }
            .action-buttons { flex-direction: column; }
            .btn-action { width: 100%; }
        }
    </style>

    <div class="container">
        <div class="report-header">
            <h1>👥 Students List</h1>
            <p>View and manage all registered students</p>
        </div>

        <!-- Summary Statistics -->
        <div class="stats-container">
            <div id="categoryLabel" class="category-label"></div>
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-value" id="stat_total"><?php echo number_format($stats['total_students']); ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-value" id="stat_photos"><?php echo number_format($stats['with_photos']); ?></div>
                    <div class="stat-label">With Photos</div>
                    <div class="stat-percent" id="stat_photo_pct"><?php echo $stats['photo_percent']; ?>%</div>
                </div>
                <div class="stat-card info">
                    <div class="stat-value" id="stat_mobiles"><?php echo number_format($stats['unique_mobiles']); ?></div>
                    <div class="stat-label">Unique Mobile Numbers</div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-value" id="stat_recent"><?php echo number_format($stats['recent_registrations']); ?></div>
                    <div class="stat-label">New (Last 7 Days)</div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-section">
            <a href="register_student.html" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Register New Student
            </a>
            <button onclick="exportCSV()" class="btn btn-secondary">
                <i class="fas fa-download"></i> Export CSV
            </button>
            <button onclick="printList()" class="btn btn-secondary">
                <i class="fas fa-print"></i> Print List
            </button>
        </div>

        <!-- Filters and Search -->
        <div class="filters-section">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="🔍 Search by name, code, or mobile..." onkeyup="filterTable()">
            </div>
            <div class="filter-controls">
                <select id="categoryFilter" onchange="applyFilters()" title="Filter by Batch">
                    <option value="all">🏷️ All Batches</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo (isset($_GET['batch']) && $_GET['batch'] === $cat['category']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['category']); ?> (<?php echo $cat['cnt']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <select id="photoFilter" onchange="applyFilters()">
                    <option value="all">All Students</option>
                    <option value="with_photo">With Photo</option>
                    <option value="without_photo">Without Photo</option>
                </select>
                <select id="pageSize" onchange="changePageSize(this.value)">
                    <option value="10">Show 10</option>
                    <option value="25" selected>Show 25</option>
                    <option value="50">Show 50</option>
                    <option value="100">Show 100</option>
                </select>
            </div>
        </div>

        <!-- Students Table -->
        <div class="table-responsive">
            <table class="results-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Student Code</th>
                        <th>Name</th>
                        <th>Mobile Number</th>
                        <th>Birthday</th>
                        <th>Batch</th>
                        <th>Registered Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="tableBody"></tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <div class="pagination-controls">
            <button onclick="previousPage()" id="prevBtn" class="btn btn-sm">← Previous</button>
            <span id="pageInfo" class="page-info">Page 1</span>
            <button onclick="nextPage()" id="nextBtn" class="btn btn-sm">Next →</button>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ Edit Student</h2>
                <button class="close" onclick="closeEditModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="editAlert"></div>
                <form id="editStudentForm">
                    <input type="hidden" id="edit_student_id">
                    <input type="hidden" id="original_student_code">
                    <div class="form-group">
                        <label>Student Code *</label>
                        <input type="text" id="edit_student_code" required placeholder="Enter student code">
                        <small>Unique identifier for the student</small>
                    </div>
                    <div class="form-group">
                        <label>Student Name *</label>
                        <input type="text" id="edit_student_name" required placeholder="Enter student name">
                    </div>
                    <div class="form-group">
                        <label>Mobile Number *</label>
                        <input type="tel" id="edit_mobile_no" required pattern="[0-9]{10}" placeholder="0771234567">
                        <small>10-digit mobile number</small>
                    </div>
                    <div class="form-group">
                        <label>Birthday</label>
                        <input type="date" id="edit_birthday">
                    </div>
                    <div class="form-group">
                        <label>Batch *</label>
                        <select id="edit_batch_id">
                            <?php foreach ($all_batches as $b): ?>
                            <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['batch_name']); ?><?php echo (int)$b['is_active'] ? '' : ' (inactive)'; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small>Student sees recordings and live classes of this batch</small>
                    </div>
                    <div class="form-group">
                        <label>Current Photo</label>
                        <div class="photo-preview-container">
                            <img id="edit_current_photo" class="photo-preview" style="display:none;">
                            <div id="edit_no_photo" class="no-photo" style="display:none; margin:0 auto;">📷</div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Change Photo (Optional)</label>
                        <input type="file" id="edit_new_photo" accept="image/*">
                        <small>JPG, PNG, or GIF (Max 5MB)</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeEditModal()" class="btn btn-cancel">Cancel</button>
                <button type="button" onclick="saveStudent()" class="btn btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>

    <script>
    let currentPage     = 1;
    let pageSize        = 25;
    let totalRecords    = <?php echo $stats['total_students']; ?>;
    let currentFilter   = 'all';
    let currentCategory = 'all';
    let currentSearch   = '';

    // ── Stats ────────────────────────────────────────────────────────────────
    async function loadStats(category) {
        // Dim cards while loading
        document.querySelectorAll('.stat-card').forEach(c => c.classList.add('loading-stats'));

        try {
            const response = await fetch('get_students_stats.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ category: category })
            });
            const data = await response.json();

            if (data.success) {
                animateStatValue('stat_total',      formatNumber(data.total_students));
                animateStatValue('stat_photos',     formatNumber(data.with_photos));
                animateStatValue('stat_mobiles',    formatNumber(data.unique_mobiles));
                animateStatValue('stat_recent',     formatNumber(data.recent_registrations));
                document.getElementById('stat_photo_pct').textContent = data.photo_percent + '%';

                // Label under heading
                const label = document.getElementById('categoryLabel');
                if (category !== 'all' && category !== '') {
                    label.textContent = '📊 Showing stats for batch: ' + category;
                } else {
                    label.textContent = '';
                }
            }
        } catch (e) {
            console.error('Stats load error:', e);
        } finally {
            document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('loading-stats'));
        }
    }

    function animateStatValue(id, newVal) {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = newVal;
        el.classList.remove('updated');
        // Force reflow to restart animation
        void el.offsetWidth;
        el.classList.add('updated');
    }

    function formatNumber(n) {
        return Number(n).toLocaleString();
    }

    // ── Table ────────────────────────────────────────────────────────────────
    async function loadTableData(page = 1) {
        const tableBody = document.getElementById('tableBody');
        tableBody.innerHTML = '<tr><td colspan="8" class="loading"><div class="spinner"></div></td></tr>';

        try {
            const response = await fetch('get_students_data.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    page:      page,
                    page_size: pageSize,
                    filter:    currentFilter,
                    category:  currentCategory,
                    search:    currentSearch
                })
            });
            const data = await response.json();

            if (data.success) {
                renderTableRows(data.students);
                updatePaginationControls(data.total, page);
                totalRecords = data.total;
                currentPage  = page;
            } else {
                tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:red;">Error: ' + data.error + '</td></tr>';
            }
        } catch (error) {
            console.error('Error:', error);
            tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:red;">Failed to load data</td></tr>';
        }
    }

    function renderTableRows(students) {
        const tableBody = document.getElementById('tableBody');

        if (students.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:2rem;color:#6b7280;">No students found</td></tr>';
            return;
        }

        tableBody.innerHTML = students.map(student => {
            const photoHtml = student.student_image
                ? `<img src="${escapeHtml(student.student_image)}" alt="Student Photo" class="student-photo">`
                : `<div class="no-photo">📷</div>`;

            const categoryHtml = student.category
                ? `<span class="category-badge">${escapeHtml(student.category)}</span>`
                : `<span style="color:#adb5bd;">—</span>`;

            return `
                <tr class="student-row">
                    <td>${photoHtml}</td>
                    <td><span class="student-code-badge">${escapeHtml(student.student_code)}</span></td>
                    <td class="student-name">${escapeHtml(student.student_name)}</td>
                    <td><span class="mobile-badge">📱 ${escapeHtml(student.mobile_no)}</span></td>
                    <td>${formatBirthday(student.birthday)}</td>
                    <td>${categoryHtml}</td>
                    <td><span class="date-badge">📅 ${formatDate(student.created_at)}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button onclick="editStudent(${student.id})" class="btn-action btn-edit" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="viewStudent(${student.id})" class="btn-action btn-view" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="deleteStudent(${student.id}, '${escapeHtml(student.student_name).replace(/'/g, "\\'")}' )" class="btn-action btn-delete" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function formatBirthday(birthday) {
        if (!birthday) return '—';
        if (birthday.includes('-')) {
            return new Date(birthday).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        }
        return birthday;
    }

    function formatDate(dateString) {
        if (!dateString) return '—';
        return new Date(dateString).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function updatePaginationControls(total, page) {
        const totalPages = Math.ceil(total / pageSize);
        document.getElementById('pageInfo').textContent = `Page ${page} of ${totalPages} (${total} students)`;
        document.getElementById('prevBtn').disabled = page === 1;
        document.getElementById('nextBtn').disabled = page === totalPages || totalPages === 0;
    }

    function nextPage()     { if (currentPage < Math.ceil(totalRecords / pageSize)) loadTableData(currentPage + 1); }
    function previousPage() { if (currentPage > 1) loadTableData(currentPage - 1); }

    function changePageSize(newSize) {
        pageSize = parseInt(newSize);
        loadTableData(1);
    }

    function applyFilters() {
        currentFilter   = document.getElementById('photoFilter').value;
        currentCategory = document.getElementById('categoryFilter').value;
        // Reload both table AND stats
        loadTableData(1);
        loadStats(currentCategory);
    }

    function filterTable() {
        currentSearch = document.getElementById('searchInput').value;
        clearTimeout(window.searchTimeout);
        window.searchTimeout = setTimeout(() => loadTableData(1), 300);
    }

    // ── Edit / Save / Delete ─────────────────────────────────────────────────
    async function editStudent(studentId) {
        try {
            const response = await fetch('get_student_details.php?id=' + studentId);
            const data = await response.json();
            if (data.success) {
                const s = data.student;
                document.getElementById('edit_student_id').value       = s.id;
                document.getElementById('edit_student_code').value     = s.student_code;
                document.getElementById('original_student_code').value = s.student_code;
                document.getElementById('edit_student_name').value     = s.student_name;
                document.getElementById('edit_mobile_no').value        = s.mobile_no;
                document.getElementById('edit_birthday').value         = s.birthday || '';
                if (s.batch_id) document.getElementById('edit_batch_id').value = s.batch_id;

                if (s.image_filename) {
                    document.getElementById('edit_current_photo').src          = 'uploads/students/' + s.image_filename;
                    document.getElementById('edit_current_photo').style.display = 'block';
                    document.getElementById('edit_no_photo').style.display      = 'none';
                } else {
                    document.getElementById('edit_current_photo').style.display = 'none';
                    document.getElementById('edit_no_photo').style.display      = 'flex';
                }

                document.getElementById('edit_new_photo').value = '';
                document.getElementById('editAlert').innerHTML  = '';
                document.getElementById('editModal').classList.add('show');
            } else {
                alert('Error loading student data: ' + data.message);
            }
        } catch (e) { console.error(e); alert('Failed to load student data'); }
    }

    function closeEditModal() { document.getElementById('editModal').classList.remove('show'); }

    async function saveStudent() {
        const alertDiv    = document.getElementById('editAlert');
        const studentCode = document.getElementById('edit_student_code').value.trim();
        const studentName = document.getElementById('edit_student_name').value.trim();
        const mobileNo    = document.getElementById('edit_mobile_no').value.trim();

        if (!studentCode) { alertDiv.innerHTML = '<div class="alert alert-error">Student code is required</div>'; return; }
        if (!studentName) { alertDiv.innerHTML = '<div class="alert alert-error">Student name is required</div>'; return; }
        if (!mobileNo || !/^[0-9]{10}$/.test(mobileNo)) { alertDiv.innerHTML = '<div class="alert alert-error">Valid 10-digit mobile number is required</div>'; return; }

        const formData = new FormData();
        formData.append('student_id',           document.getElementById('edit_student_id').value);
        formData.append('student_code',          studentCode);
        formData.append('original_student_code', document.getElementById('original_student_code').value);
        formData.append('student_name',          studentName);
        formData.append('mobile_no',             mobileNo);
        formData.append('birthday',              document.getElementById('edit_birthday').value);
        formData.append('batch_id',              document.getElementById('edit_batch_id').value);

        const photoFile = document.getElementById('edit_new_photo').files[0];
        if (photoFile) formData.append('new_photo', photoFile);

        try {
            const response = await fetch('update_student.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                alertDiv.innerHTML = '<div class="alert alert-success">✅ Student updated successfully!</div>';
                setTimeout(() => { closeEditModal(); loadTableData(currentPage); }, 1500);
            } else {
                alertDiv.innerHTML = '<div class="alert alert-error">❌ Error: ' + data.message + '</div>';
            }
        } catch (e) { console.error(e); alertDiv.innerHTML = '<div class="alert alert-error">❌ Failed to update student</div>'; }
    }

    function viewStudent(studentId) { window.location.href = 'view_student.php?id=' + studentId; }

    async function deleteStudent(studentId, studentName) {
        if (!confirm(`Are you sure you want to delete student "${studentName}"?\n\nThis action cannot be undone.`)) return;

        try {
            const response = await fetch('delete_student.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ student_id: studentId })
            });
            const data = await response.json();
            if (data.success) {
                alert('✅ Student deleted successfully');
                const totalPages = Math.ceil(totalRecords / pageSize);
                if (currentPage > 1 && totalRecords % pageSize === 1 && currentPage === totalPages) {
                    loadTableData(currentPage - 1);
                } else {
                    loadTableData(currentPage);
                }
                // Refresh stats after delete
                loadStats(currentCategory);
            } else {
                alert('❌ Error: ' + data.message);
            }
        } catch (e) { console.error(e); alert('❌ Failed to delete student'); }
    }

    async function exportCSV() {
        try {
            const response = await fetch('export_students_csv.php');
            const blob = await response.blob();
            const url  = window.URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href = url;
            a.download = `students_list_${Date.now()}.csv`;
            document.body.appendChild(a); a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        } catch (e) { console.error(e); alert('Failed to export CSV'); }
    }

    function printList() { window.print(); }

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    window.onclick = e => { if (e.target == document.getElementById('editModal')) closeEditModal(); };
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEditModal(); });

    // Init
    document.addEventListener('DOMContentLoaded', () => {
        // Opened from Batches page (students_list.php?batch=2026) -> pre-filter
        const preBatch = document.getElementById('categoryFilter').value;
        if (preBatch && preBatch !== 'all') {
            applyFilters();
        } else {
            loadTableData(1);
        }
        // Stats already rendered server-side on load; no extra fetch needed
    });
    </script>

<?php
$conn->close();
include 'footer.php';
?>