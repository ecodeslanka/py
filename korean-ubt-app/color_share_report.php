<?php
$page_title = "Color Test - Attempts Report";
require_once 'config.php';
include 'header.php';

$user_id = getCurrentUser();
if (!$user_id) {
    echo "Error: User not authenticated";
    exit;
}

$conn = getDBConnection();

// Papers belonging to this admin (for the filter dropdown)
$papers_stmt = $conn->prepare("SELECT id, paper_name FROM color_test_papers WHERE user_id = ? ORDER BY paper_name ASC");
$papers_stmt->bind_param("i", $user_id);
$papers_stmt->execute();
$papers = $papers_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$papers_stmt->close();

$selected_paper_id = isset($_GET['paper_id']) ? intval($_GET['paper_id']) : 0;

// The public_attempts table only exists once someone has actually taken a
// standalone color test (it's created on first submit). Check for it first
// so this report doesn't error out on a fresh install.
$table_check = $conn->query("SHOW TABLES LIKE 'color_test_public_attempts'");
$table_exists = $table_check && $table_check->num_rows > 0;

$attempts = [];
$total_attempts = 0;
$total_passed = 0;
$total_failed = 0;
$average_score = 0;

if ($table_exists) {
    $sql = "SELECT cpa.*, ctp.paper_name
            FROM color_test_public_attempts cpa
            INNER JOIN color_test_papers ctp ON cpa.paper_id = ctp.id
            WHERE ctp.user_id = ?";
    $params = [$user_id];
    $types = "i";

    if ($selected_paper_id > 0) {
        $sql .= " AND cpa.paper_id = ?";
        $params[] = $selected_paper_id;
        $types .= "i";
    }

    $sql .= " ORDER BY cpa.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $attempts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $total_attempts = count($attempts);

    $pass_correct_count = 7; // 7 or more correct answers = passed
    $score_sum = 0;

    foreach ($attempts as &$a) {
        $marks_per_q = $a['total_questions'] > 0 ? (100 / $a['total_questions']) : 0;
        $a['obtained_marks'] = round($a['correct_answers'] * $marks_per_q, 2);
        $a['passed'] = (int)$a['correct_answers'] >= $pass_correct_count;
        if ($a['passed']) { $total_passed++; } else { $total_failed++; }
        $score_sum += $a['obtained_marks'];
    }
    unset($a);

    $average_score = $total_attempts > 0 ? round($score_sum / $total_attempts, 1) : 0;
}

$conn->close();
?>

<style>
.color-report-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
    margin: 1.5rem 0;
}
.stat-box {
    background: var(--white);
    border-radius: 12px;
    padding: 1.25rem 1.5rem;
    box-shadow: var(--shadow);
    border-left: 5px solid var(--primary-color);
}
.stat-box.pass { border-left-color: #16a34a; }
.stat-box.fail { border-left-color: #dc2626; }
.stat-box.avg  { border-left-color: #d97706; }
.stat-box .stat-num { font-size: 2rem; font-weight: 800; color: var(--dark); line-height: 1; }
.stat-box .stat-label { font-size: 0.82rem; color: var(--gray); margin-top: 6px; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; }

.filter-bar {
    background: var(--white);
    padding: 1rem 1.25rem;
    border-radius: 10px;
    box-shadow: var(--shadow-sm, var(--shadow));
    margin-bottom: 1.25rem;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.filter-bar select {
    padding: .55rem .9rem;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: .9rem;
    min-width: 220px;
    cursor: pointer;
}

.report-table-wrap {
    background: var(--white);
    border-radius: 12px;
    box-shadow: var(--shadow);
    overflow-x: auto;
}
table.report-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
table.report-table th {
    background: #f8fafc;
    text-align: left;
    padding: .85rem 1rem;
    font-weight: 700;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
    white-space: nowrap;
}
table.report-table td {
    padding: .8rem 1rem;
    border-bottom: 1px solid #f0f0f0;
    white-space: nowrap;
}
table.report-table tr:last-child td { border-bottom: none; }
table.report-table tr:hover { background: #fafafa; }

.badge-pass, .badge-fail {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: .25rem .65rem;
    border-radius: 6px;
    font-size: .78rem;
    font-weight: 700;
}
.badge-pass { background: #dcfce7; color: #15803d; }
.badge-fail { background: #fee2e2; color: #b91c1c; }

.empty-report {
    text-align: center;
    padding: 3.5rem 1rem;
    color: var(--gray);
}
.empty-report i { font-size: 2.5rem; margin-bottom: 1rem; color: #d1d5db; }
</style>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>Color Test - Attempts Report</h1>
                <p>How many people have taken the public color test, and their results</p>
            </div>
            <a href="color.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Papers
            </a>
        </div>

        <div class="color-report-stats">
            <div class="stat-box">
                <div class="stat-num"><?php echo $total_attempts; ?></div>
                <div class="stat-label">Total Attempts</div>
            </div>
            <div class="stat-box pass">
                <div class="stat-num"><?php echo $total_passed; ?></div>
                <div class="stat-label">Passed</div>
            </div>
            <div class="stat-box fail">
                <div class="stat-num"><?php echo $total_failed; ?></div>
                <div class="stat-label">Failed</div>
            </div>
            <div class="stat-box avg">
                <div class="stat-num"><?php echo $average_score; ?></div>
                <div class="stat-label">Average Score / 100</div>
            </div>
        </div>

        <div class="filter-bar">
            <form method="GET" style="display:flex; gap:12px; align-items:center;">
                <label style="font-weight:600; font-size:.88rem;">Filter by Paper:</label>
                <select name="paper_id" onchange="this.form.submit()">
                    <option value="0">All Papers</option>
                    <?php foreach ($papers as $p): ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $selected_paper_id == $p['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['paper_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="report-table-wrap">
            <?php if (empty($attempts)): ?>
                <div class="empty-report">
                    <i class="fas fa-inbox"></i>
                    <h3>No Attempts Yet</h3>
                    <p>Once someone completes the public color test via a shared link, their result will show up here.</p>
                </div>
            <?php else: ?>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Paper</th>
                            <th>Score</th>
                            <th>Correct / Total</th>
                            <th>Time Taken</th>
                            <th>Result</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attempts as $i => $a): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($a['name']); ?></td>
                            <td><?php echo htmlspecialchars($a['mobile']); ?></td>
                            <td><?php echo htmlspecialchars($a['paper_name']); ?></td>
                            <td><strong><?php echo number_format($a['obtained_marks'], 0); ?></strong> / 100</td>
                            <td><?php echo (int)$a['correct_answers']; ?> / <?php echo (int)$a['total_questions']; ?></td>
                            <td><?php echo floor($a['time_taken'] / 60); ?>m <?php echo $a['time_taken'] % 60; ?>s</td>
                            <td>
                                <?php if ($a['passed']): ?>
                                    <span class="badge-pass"><i class="fas fa-check"></i> Pass</span>
                                <?php else: ?>
                                    <span class="badge-fail"><i class="fas fa-xmark"></i> Fail</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($a['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
        <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
