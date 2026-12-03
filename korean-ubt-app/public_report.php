<?php
$page_title = "Quiz Results Report";
require_once 'config.php';
include 'header.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    echo "Error: User not authenticated";
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo "Error: Database connection failed";
    exit;
}

// Detect schema - check which columns exist
function getAvailableColumns($conn, $table) {
    $columns = [];
    $result = $conn->query("DESCRIBE $table");
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    return $columns;
}

$quiz_columns = getAvailableColumns($conn, 'quizzes');
$attempt_columns = getAvailableColumns($conn, 'quiz_attempts');

$selected_quiz_id = intval($_GET['quiz_id'] ?? $_POST['quiz_id'] ?? 0);

try {
    // Fetch quiz list - works with any schema
    $quizzes_sql = "SELECT id, title, time_limit, passing_score FROM quizzes q WHERE q.user_id = ? ORDER BY q.created_at DESC";
    
    $quizzes_stmt = $conn->prepare($quizzes_sql);
    $quizzes_stmt->bind_param("i", $user_id);
    $quizzes_stmt->execute();
    $quizzes_result = $quizzes_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $quizzes_stmt->close();

    $quiz_info = [];
    $quiz_stats = [];
    
    if ($selected_quiz_id > 0) {
        // Get basic quiz info - universal
        $quiz_info_sql = "SELECT id, title, description, time_limit, passing_score FROM quizzes WHERE id = ? AND user_id = ?";
        $quiz_info_stmt = $conn->prepare($quiz_info_sql);
        $quiz_info_stmt->bind_param("ii", $selected_quiz_id, $user_id);
        $quiz_info_stmt->execute();
        $quiz_info = $quiz_info_stmt->get_result()->fetch_assoc();
        $quiz_info_stmt->close();

        if (!$quiz_info) {
            throw new Exception("Quiz not found or unauthorized access");
        }

        // Get stats - FIXED to include both public and registered students
        $stats_sql = "
        SELECT 
            COUNT(*) as total_attempts,
            ROUND(AVG(score), 2) as avg_score,
            MAX(score) as highest_score,
            MIN(score) as lowest_score,
            ROUND(AVG(time_taken), 0) as avg_time
        FROM quiz_attempts qa
        WHERE qa.quiz_id = ?
        AND qa.id IN (
            SELECT MAX(qa2.id)
            FROM quiz_attempts qa2
            WHERE qa2.quiz_id = ?
            GROUP BY 
                CASE 
                    WHEN qa2.public_student_id IS NOT NULL THEN CONCAT('P', qa2.public_student_id)
                    WHEN qa2.student_id IS NOT NULL THEN CONCAT('R', qa2.student_id)
                    ELSE CONCAT('C', qa2.student_code)
                END
        )";

        $passing_score = $quiz_info['passing_score'] ?? 70;
        $stats_stmt = $conn->prepare($stats_sql);
        $stats_stmt->bind_param("ii", $selected_quiz_id, $selected_quiz_id);
        $stats_stmt->execute();
        $stats_result = $stats_stmt->get_result()->fetch_assoc();
        $stats_stmt->close();

        if ($stats_result && $stats_result['total_attempts'] > 0) {
            // Get pass count
            $pass_sql = "
            SELECT COUNT(*) as passed_count
            FROM quiz_attempts qa
            WHERE qa.quiz_id = ?
            AND qa.score >= ?
            AND qa.id IN (
                SELECT MAX(qa2.id)
                FROM quiz_attempts qa2
                WHERE qa2.quiz_id = ?
                GROUP BY 
                    CASE 
                        WHEN qa2.public_student_id IS NOT NULL THEN CONCAT('P', qa2.public_student_id)
                        WHEN qa2.student_id IS NOT NULL THEN CONCAT('R', qa2.student_id)
                        ELSE CONCAT('C', qa2.student_code)
                    END
            )";
            
            $pass_stmt = $conn->prepare($pass_sql);
            $pass_stmt->bind_param("idi", $selected_quiz_id, $passing_score, $selected_quiz_id);
            $pass_stmt->execute();
            $pass_result = $pass_stmt->get_result()->fetch_assoc();
            $pass_stmt->close();

            $passed_count = $pass_result['passed_count'] ?? 0;
            $total = $stats_result['total_attempts'];

            $quiz_stats = [
                'total_attempts' => $total,
                'passed_count' => $passed_count,
                'failed_count' => $total - $passed_count,
                'pass_rate' => ($passed_count / $total) * 100,
                'avg_score' => $stats_result['avg_score'],
                'highest_score' => $stats_result['highest_score'],
                'lowest_score' => $stats_result['lowest_score'],
                'avg_time' => $stats_result['avg_time'],
                'passing_score' => $passing_score
            ];
        }
    }

    function getScoreColor($score, $passing_score = 70) {
        if ($score >= 90) return '#10b981';
        if ($score >= $passing_score) return '#3b82f6';
        if ($score >= 50) return '#f59e0b';
        return '#ef4444';
    }

    function formatTimeSeconds($seconds) {
        if (!$seconds) return '—';
        $hours = (int)($seconds / 3600);
        $minutes = (int)(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        
        if ($hours > 0) return "{$hours}h {$minutes}m";
        elseif ($minutes > 0) return "{$minutes}m {$secs}s";
        else return "{$secs}s";
    }

    function formatDateDisplay($date_string) {
        if (!$date_string) return '—';
        return date('Y-m-d H:i', strtotime($date_string));
    }

} catch (Exception $e) {
    echo "Database Error: " . htmlspecialchars($e->getMessage());
    exit;
}

?>

<main class="main-content">
    <div class="container">
        <div class="report-header">
            <h1>📊 Quiz Results Report (All Students)</h1>
            <p>View performance for both public and registered students</p>
        </div>

        <!-- Quiz Selection -->
        <div class="selection-section">
            <form method="GET" class="quiz-selection-form">
                <div class="form-group">
                    <label for="quizSelect">Select Quiz:</label>
                    <select id="quizSelect" name="quiz_id" onchange="loadQuizData(this.value)">
                        <option value="">-- Choose a Quiz --</option>
                        <?php foreach ($quizzes_result as $quiz): ?>
                            <option value="<?php echo $quiz['id']; ?>" 
                                <?php echo $selected_quiz_id == $quiz['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($quiz['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if ($selected_quiz_id > 0): ?>
            <div class="action-section">
                <button onclick="printReport()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button onclick="exportCSV()" class="btn btn-secondary">
                    <i class="fas fa-download"></i> Export CSV
                </button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Results Display -->
        <?php if ($selected_quiz_id > 0 && !empty($quiz_stats)): ?>
            
            <!-- Quiz Info Header -->
            <div class="quiz-info-header">
                <div class="quiz-title-section">
                    <h2><?php echo htmlspecialchars($quiz_info['title']); ?></h2>
                    <p><?php echo htmlspecialchars($quiz_info['description']); ?></p>
                    <div style="margin-top: 0.75rem; font-size: 0.9rem; opacity: 0.9;">
                        ℹ️ Showing latest attempt for each student (Public + Registered)
                    </div>
                </div>
                <div class="quiz-meta">
                    <div class="meta-item">
                        <span class="meta-label">⏱️ Time Limit</span>
                        <span class="meta-value"><?php echo $quiz_info['time_limit']; ?> min</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">✅ Pass Score</span>
                        <span class="meta-value"><?php echo $quiz_stats['passing_score']; ?>%</span>
                    </div>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="stats-container">
                <div class="stats-grid">
                    <div class="stat-card primary">
                        <div class="stat-value"><?php echo $quiz_stats['total_attempts']; ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo $quiz_stats['passed_count']; ?></div>
                        <div class="stat-label">Students Passed</div>
                        <div class="stat-percent"><?php echo number_format($quiz_stats['pass_rate'], 1); ?>%</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-value"><?php echo $quiz_stats['failed_count']; ?></div>
                        <div class="stat-label">Students Failed</div>
                        <div class="stat-percent"><?php echo number_format(100 - $quiz_stats['pass_rate'], 1); ?>%</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-value"><?php echo number_format($quiz_stats['avg_score'], 1); ?>%</div>
                        <div class="stat-label">Average Score</div>
                    </div>
                </div>

                <div class="score-stats-grid">
                    <div class="score-stat-card">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-detail">
                            <div class="stat-name">Highest Score</div>
                            <div class="stat-value-large" style="color: <?php echo getScoreColor($quiz_stats['highest_score'], $quiz_stats['passing_score']); ?>;">
                                <?php echo number_format($quiz_stats['highest_score'], 2); ?>%
                            </div>
                        </div>
                    </div>
                    <div class="score-stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-detail">
                            <div class="stat-name">Average Score</div>
                            <div class="stat-value-large">
                                <?php echo number_format($quiz_stats['avg_score'], 2); ?>%
                            </div>
                        </div>
                    </div>
                    <div class="score-stat-card">
                        <div class="stat-icon">📉</div>
                        <div class="stat-detail">
                            <div class="stat-name">Lowest Score</div>
                            <div class="stat-value-large" style="color: <?php echo getScoreColor($quiz_stats['lowest_score'], $quiz_stats['passing_score']); ?>;">
                                <?php echo number_format($quiz_stats['lowest_score'], 2); ?>%
                            </div>
                        </div>
                    </div>
                    <div class="score-stat-card">
                        <div class="stat-icon">⏰</div>
                        <div class="stat-detail">
                            <div class="stat-name">Average Time</div>
                            <div class="stat-value-large">
                                <?php echo formatTimeSeconds($quiz_stats['avg_time']); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pass-rate-section">
                    <h3>📈 Pass/Fail Distribution</h3>
                    <div class="pass-rate-bar-container">
                        <div class="pass-rate-bar" style="width: <?php echo $quiz_stats['pass_rate']; ?>%; background: #10b981;">
                            <span class="bar-label" style="color: white;">
                                ✓ <?php echo $quiz_stats['passed_count']; ?> (<?php echo number_format($quiz_stats['pass_rate'], 1); ?>%)
                            </span>
                        </div>
                        <div class="pass-rate-bar" style="width: <?php echo (100 - $quiz_stats['pass_rate']); ?>%; background: #ef4444;">
                            <span class="bar-label" style="color: white;">
                                ✗ <?php echo $quiz_stats['failed_count']; ?> (<?php echo number_format(100 - $quiz_stats['pass_rate'], 1); ?>%)
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination & Search -->
            <div class="table-controls">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search student name..." onkeyup="filterTable()">
                </div>
                <div class="pagination-info">
                    <select id="pageSize" onchange="changePageSize(this.value)">
                        <option value="10">Show 10</option>
                        <option value="25" selected>Show 25</option>
                        <option value="50">Show 50</option>
                        <option value="100">Show 100</option>
                    </select>
                </div>
            </div>

            <!-- Results Table -->
            <div class="table-responsive">
                <table class="results-table" id="resultsTable">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student Type</th>
                            <th>Student Name</th>
                            <th>Mobile / Code</th>
                            <th>Score %</th>
                            <th>Correct / Total</th>
                            <th>Status</th>
                            <th>Time Taken</th>
                            <th>Total Attempts</th>
                            <th>Last Submitted</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <!-- Loaded via AJAX -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <div class="pagination-controls">
                <button onclick="previousPage()" id="prevBtn" class="btn btn-sm">← Previous</button>
                <span id="pageInfo" class="page-info">Page 1</span>
                <button onclick="nextPage()" id="nextBtn" class="btn btn-sm">Next →</button>
            </div>

        <?php elseif ($selected_quiz_id > 0): ?>
            <div class="empty-state-box">
                <i class="fas fa-inbox"></i>
                <h3>No Data Available</h3>
                <p>This quiz has no student attempts yet</p>
            </div>
        <?php else: ?>
            <div class="empty-state-box">
                <i class="fas fa-folder-open"></i>
                <h3>Select a Quiz to View Results</h3>
                <p>Choose a quiz from the dropdown to see instant performance analytics</p>
            </div>
        <?php endif; ?>

    </div>
</main>

<style>
.report-header { margin-bottom: 2rem; }
.report-header h1 { font-size: 2rem; margin-bottom: 0.5rem; color: var(--dark); }
.report-header p { color: var(--gray); font-size: 1rem; }
.selection-section { display: flex; gap: 1.5rem; margin-bottom: 2rem; align-items: flex-end; background: var(--light); padding: 1.5rem; border-radius: 8px; flex-wrap: wrap; }
.quiz-selection-form { flex: 1; min-width: 300px; }
.form-group { margin: 0; }
.form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark); }
.form-group select { width: 100%; padding: 0.75rem; border: 1px solid var(--gray-light); border-radius: 4px; font-size: 1rem; background: white; cursor: pointer; }
.form-group select:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1); }
.action-section { display: flex; gap: 0.75rem; }
.quiz-info-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 12px; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: flex-start; gap: 2rem; flex-wrap: wrap; }
.quiz-title-section h2 { font-size: 1.75rem; margin-bottom: 0.5rem; }
.quiz-title-section p { opacity: 0.9; font-size: 0.95rem; }
.quiz-meta { display: flex; gap: 2rem; flex-wrap: wrap; }
.meta-item { display: flex; flex-direction: column; gap: 0.25rem; }
.meta-label { font-size: 0.85rem; opacity: 0.8; }
.meta-value { font-size: 1.25rem; font-weight: 700; }
.stats-container { margin-bottom: 2rem; }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
.stat-card { color: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
.stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-card.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
.stat-card.danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
.stat-card.info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
.stat-value { font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; }
.stat-label { font-size: 0.9rem; opacity: 0.9; }
.stat-percent { font-size: 1.3rem; font-weight: 600; margin-top: 0.5rem; }
.score-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
.score-stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); display: flex; gap: 1rem; align-items: center; }
.stat-icon { font-size: 2rem; }
.stat-detail { flex: 1; }
.stat-name { font-size: 0.85rem; color: var(--gray); margin-bottom: 0.25rem; }
.stat-value-large { font-size: 1.75rem; font-weight: 700; color: var(--dark); }
.pass-rate-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 2rem; }
.pass-rate-section h3 { margin-bottom: 1rem; color: var(--dark); }
.pass-rate-bar-container { display: flex; height: 50px; background: #e5e7eb; border-radius: 8px; overflow: hidden; }
.pass-rate-bar { display: flex; align-items: center; justify-content: center; transition: width 0.5s ease; }
.bar-label { font-weight: 600; font-size: 0.9rem; text-shadow: 0 1px 2px rgba(0,0,0,0.2); }
.table-controls { display: flex; justify-content: space-between; margin-bottom: 1rem; gap: 1rem; flex-wrap: wrap; }
.search-box { flex: 1; min-width: 250px; }
.search-box input { width: 100%; padding: 0.75rem; border: 1px solid var(--gray-light); border-radius: 4px; font-size: 0.95rem; }
.pagination-info select { padding: 0.75rem; border: 1px solid var(--gray-light); border-radius: 4px; cursor: pointer; }
.table-responsive { overflow-x: auto; margin-bottom: 1rem; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.results-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
.results-table thead { background: #f3f4f6; border-bottom: 2px solid var(--gray-light); }
.results-table th { padding: 1rem 0.75rem; text-align: left; font-weight: 600; color: var(--dark); }
.results-table td { padding: 1rem 0.75rem; border-bottom: 1px solid var(--gray-light); }
.result-row:hover { background: #f9fafb; }
.result-row.passed { border-left: 4px solid #10b981; }
.result-row.failed { border-left: 4px solid #ef4444; }
.result-row.hidden { display: none; }
.rank-badge { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: var(--primary-color); color: white; border-radius: 50%; font-weight: 700; }
.rank-cell { text-align: center; }
.name-cell { font-weight: 600; color: var(--dark); }
.score-cell { text-align: center; }
.correct-cell { text-align: center; }
.status-cell { text-align: center; }
.time-cell { text-align: center; }
.attempts-cell { text-align: center; }
.mobile-badge { display: inline-block; background: #f3f4f6; padding: 0.4rem 0.75rem; border-radius: 4px; color: #6b7280; font-size: 0.85rem; }
.type-badge { display: inline-block; padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
.type-badge.public { background: #dbeafe; color: #1e40af; }
.type-badge.registered { background: #dcfce7; color: #166534; }
.attempts-badge { display: inline-block; background: #dbeafe; color: #1e40af; padding: 0.4rem 0.8rem; border-radius: 4px; font-weight: 600; font-size: 0.85rem; }
.badge { display: inline-block; padding: 0.4rem 0.8rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600; }
.badge-success { background: #dcfce7; color: #166534; }
.badge-danger { background: #fee2e2; color: #991b1b; }
.pagination-controls { display: flex; justify-content: center; gap: 1rem; margin-top: 2rem; }
.page-info { padding: 0.5rem 1rem; background: var(--light); border-radius: 4px; display: flex; align-items: center; }
.btn { padding: 0.75rem 1.5rem; background: var(--primary-color); color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; }
.btn:hover { opacity: 0.9; }
.btn-sm { padding: 0.5rem 1rem; font-size: 0.9rem; }
.btn-secondary { background: #6b7280; }
.empty-state-box { text-align: center; padding: 3rem 2rem; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.empty-state-box i { font-size: 4rem; color: var(--gray-light); margin-bottom: 1rem; }
.empty-state-box h3 { font-size: 1.5rem; color: var(--dark); margin-bottom: 0.5rem; }
.empty-state-box p { color: var(--gray); }
.loading { text-align: center; padding: 2rem; }
.spinner { border: 4px solid #f3f4f6; border-top: 4px solid var(--primary-color); border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 0 auto; }
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
@media (max-width: 768px) { 
    .selection-section { flex-direction: column; } 
    .results-table { font-size: 0.8rem; } 
    .results-table th, .results-table td { padding: 0.5rem; } 
    .table-controls { flex-direction: column; }
}
</style>

<script>
const quizId = <?php echo $selected_quiz_id; ?>;
let currentPage = 1;
let pageSize = 25;
let totalRecords = <?php echo !empty($quiz_stats) ? $quiz_stats['total_attempts'] : 0; ?>;

async function loadTableData(page = 1) {
    if (quizId === 0) return;
    
    const tableBody = document.getElementById('tableBody');
    tableBody.innerHTML = '<tr><td colspan="10" class="loading"><div class="spinner"></div></td></tr>';
    
    try {
        const response = await fetch('get_quiz_results_data.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                quiz_id: quizId,
                page: page,
                page_size: pageSize
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            renderTableRows(data.results, data.start_rank);
            updatePaginationControls(data.total, page);
            currentPage = page;
        } else {
            tableBody.innerHTML = '<tr><td colspan="10" style="text-align: center; color: red;">Error: ' + data.error + '</td></tr>';
        }
    } catch (error) {
        console.error('Error:', error);
        tableBody.innerHTML = '<tr><td colspan="10" style="text-align: center; color: red;">Failed to load data</td></tr>';
    }
}

function renderTableRows(results, startRank) {
    const tableBody = document.getElementById('tableBody');
    const passingScore = <?php echo !empty($quiz_stats) ? $quiz_stats['passing_score'] : 70; ?>;
    
    tableBody.innerHTML = results.map((row, idx) => {
        const rank = startRank + idx;
        const isPassed = row.score >= passingScore;
        const rankEmoji = rank === 1 ? '🥇' : rank === 2 ? '🥈' : rank === 3 ? '🥉' : rank;
        const status = isPassed ? '<span class="badge badge-success">PASS</span>' : '<span class="badge badge-danger">FAIL</span>';
        
        const typeClass = row.student_type === 'public' ? 'public' : 'registered';
        const typeLabel = row.student_type === 'public' ? '👤 Public' : '📝 Registered';
        const contactInfo = row.student_type === 'public' ? row.mobile : row.student_code;
        
        return `
            <tr class="result-row ${isPassed ? 'passed' : 'failed'}">
                <td class="rank-cell"><span class="rank-badge">${rankEmoji}</span></td>
                <td><span class="type-badge ${typeClass}">${typeLabel}</span></td>
                <td class="name-cell">${escapeHtml(row.name)}</td>
                <td><span class="mobile-badge">📱 ${escapeHtml(contactInfo)}</span></td>
                <td class="score-cell"><span class="score-badge" style="background: ${getScoreColor(row.score, passingScore)}; color: white; padding: 0.4rem 0.8rem; border-radius: 4px; font-weight: 600;">${parseFloat(row.score).toFixed(2)}%</span></td>
                <td class="correct-cell"><strong style="color: #10b981;">${row.correct_answers}</strong><span style="color: #6b7280;"> / ${row.total_questions}</span></td>
                <td class="status-cell">${status}</td>
                <td class="time-cell">⏱️ ${formatTime(row.time_taken)}</td>
                <td class="attempts-cell"><span class="attempts-badge">${row.total_student_attempts} ${row.total_student_attempts == 1 ? 'attempt' : 'attempts'}</span></td>
                <td class="date-cell"><small>${row.submitted_at}</small></td>
            </tr>
        `;
    }).join('');
}

function updatePaginationControls(total, currentPage) {
    const totalPages = Math.ceil(total / pageSize);
    document.getElementById('pageInfo').textContent = `Page ${currentPage} of ${totalPages}`;
    document.getElementById('prevBtn').disabled = currentPage === 1;
    document.getElementById('nextBtn').disabled = currentPage === totalPages;
}

function nextPage() {
    const totalPages = Math.ceil(totalRecords / pageSize);
    if (currentPage < totalPages) {
        loadTableData(currentPage + 1);
    }
}

function previousPage() {
    if (currentPage > 1) {
        loadTableData(currentPage - 1);
    }
}

function changePageSize(newSize) {
    pageSize = parseInt(newSize);
    loadTableData(1);
}

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#tableBody tr');
    rows.forEach(row => {
        const nameCell = row.querySelector('.name-cell');
        if (nameCell && nameCell.textContent.toLowerCase().includes(searchTerm)) {
            row.classList.remove('hidden');
        } else {
            row.classList.add('hidden');
        }
    });
}

function getScoreColor(score, passingScore) {
    if (score >= 90) return '#10b981';
    if (score >= passingScore) return '#3b82f6';
    if (score >= 50) return '#f59e0b';
    return '#ef4444';
}

function formatTime(seconds) {
    if (!seconds) return '—';
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    
    if (hours > 0) return `${hours}h ${minutes}m`;
    if (minutes > 0) return `${minutes}m ${secs}s`;
    return `${secs}s`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function printReport() {
    window.print();
}

async function exportCSV() {
    if (quizId === 0) return;
    
    try {
        const response = await fetch('export_quiz_results_csv_fixed.php?quiz_id=' + quizId);
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `quiz_results_${quizId}_${Date.now()}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    } catch (error) {
        console.error('Export failed:', error);
    }
}

function loadQuizData(quizId) {
    if (quizId) {
        window.location.href = '?quiz_id=' + quizId;
    }
}

// Load initial data when page loads
if (quizId > 0) {
    loadTableData(1);
}
</script>

<?php
$conn->close();
include 'footer.php';
?>