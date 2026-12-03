<?php
$page_title = "Quiz Results Report";
require_once 'config.php';
include 'header.php';

// ── Turn on PHP errors so you can see what's wrong ───────────────────────────
ini_set('display_errors', 1);
error_reporting(E_ALL);

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) { echo "Error: User not authenticated"; exit; }

$conn = getDBConnection();
if (!$conn) { echo "Error: Database connection failed"; exit; }

$selected_quiz_id = intval($_GET['quiz_id'] ?? 0);

try {

    // ── 1. Dropdown — created_at in GROUP BY fixes strict mode error ──────────
    $quizzes_sql = "
        SELECT q.id, q.title, q.time_limit, q.passing_score, q.created_at,
               COUNT(qa.id) AS total_attempts
        FROM quizzes q
        LEFT JOIN quiz_attempts qa ON qa.quiz_id = q.id
        WHERE q.user_id = ?
        GROUP BY q.id, q.title, q.time_limit, q.passing_score, q.created_at
        ORDER BY q.created_at DESC";

    $qs = $conn->prepare($quizzes_sql);
    if (!$qs) throw new Exception("Quizzes prepare failed: " . $conn->error);
    $qs->bind_param("i", $user_id);
    if (!$qs->execute()) throw new Exception("Quizzes execute failed: " . $qs->error);
    $quizzes_result = $qs->get_result()->fetch_all(MYSQLI_ASSOC);
    $qs->close();

    $quiz_info     = [];
    $quiz_stats    = [];
    $all_results   = [];
    $passing_score = 70;

    if ($selected_quiz_id > 0) {

        // ── 2. Quiz info — pick from dropdown array (no extra query) ──────────
        foreach ($quizzes_result as $q) {
            if ((int)$q['id'] === $selected_quiz_id) { $quiz_info = $q; break; }
        }
        if (!$quiz_info) {
            $qi = $conn->prepare("SELECT * FROM quizzes WHERE id = ? AND user_id = ?");
            if (!$qi) throw new Exception("Quiz info prepare failed: " . $conn->error);
            $qi->bind_param("ii", $selected_quiz_id, $user_id);
            $qi->execute();
            $quiz_info = $qi->get_result()->fetch_assoc();
            $qi->close();
            if (!$quiz_info) throw new Exception("Quiz not found or access denied");
        }
        $passing_score = (float)($quiz_info['passing_score'] ?? 70);

        // ── 3. Single optimised query — derived table avoids correlated subquery
        //    GROUP BY on indexed columns only (no CASE/CONCAT tricks)
        $results_sql = "
            SELECT
                qa.id,
                qa.score,
                qa.correct_answers,
                qa.total_questions,
                qa.time_taken,
                qa.submitted_at,
                COALESCE(ps.name, s.student_name, 'Unknown')              AS name,
                COALESCE(ps.mobile,  s.mobile_no,  qa.student_code, '')   AS mobile,
                COALESCE(s.student_code, ps.mobile, qa.student_code, '')  AS student_code,
                CASE
                    WHEN qa.public_student_id IS NOT NULL THEN 'public'
                    WHEN qa.student_id        IS NOT NULL THEN 'registered'
                    ELSE 'other'
                END AS student_type,
                atc.attempt_count AS total_student_attempts
            FROM (
                SELECT
                    MAX(id)  AS latest_id,
                    COUNT(*) AS attempt_count
                FROM quiz_attempts
                WHERE quiz_id = ?
                GROUP BY quiz_id, public_student_id, student_id, student_code
            ) AS atc
            INNER JOIN quiz_attempts qa ON qa.id = atc.latest_id
            LEFT JOIN public_students ps ON ps.id = qa.public_student_id
            LEFT JOIN students        s  ON s.id  = qa.student_id
            ORDER BY qa.score DESC, name ASC";

        $rs = $conn->prepare($results_sql);
        if (!$rs) throw new Exception("Results prepare failed: " . $conn->error);
        $rs->bind_param("i", $selected_quiz_id);
        if (!$rs->execute()) throw new Exception("Results execute failed: " . $rs->error);
        $all_results = $rs->get_result()->fetch_all(MYSQLI_ASSOC);
        $rs->close();

        // ── 4. Stats computed in PHP — zero extra DB round-trips ─────────────
        if (!empty($all_results)) {
            $total  = count($all_results);
            $passed = 0; $sum_s = 0.0; $sum_t = 0;
            $high   = -INF; $low = INF;
            foreach ($all_results as $r) {
                $sc = (float)$r['score'];
                $sum_s += $sc;
                $sum_t += (int)($r['time_taken'] ?? 0);
                if ($sc >= $passing_score) $passed++;
                if ($sc > $high) $high = $sc;
                if ($sc < $low)  $low  = $sc;
            }
            $quiz_stats = [
                'total_attempts' => $total,
                'passed_count'   => $passed,
                'failed_count'   => $total - $passed,
                'pass_rate'      => ($passed / $total) * 100,
                'avg_score'      => round($sum_s / $total, 2),
                'highest_score'  => $high,
                'lowest_score'   => $low,
                'avg_time'       => (int)round($sum_t / $total),
                'passing_score'  => $passing_score,
            ];
        }
    }

    function getScoreColor($score, $ps = 70) {
        if ($score >= 90)   return '#10b981';
        if ($score >= $ps)  return '#3b82f6';
        if ($score >= 50)   return '#f59e0b';
        return '#ef4444';
    }
    function fmtTime($s) {
        if (!$s) return '—';
        $h = (int)($s/3600); $m = (int)(($s%3600)/60); $sec = $s%60;
        if ($h) return "{$h}h {$m}m";
        if ($m) return "{$m}m {$sec}s";
        return "{$sec}s";
    }
    function fmtDate($d) { return $d ? date('Y-m-d H:i', strtotime($d)) : '—'; }

} catch (Exception $e) {
    echo "<div style='color:red;padding:1rem;font-family:monospace'>"
       . "<b>Error:</b> " . htmlspecialchars($e->getMessage()) . "</div>";
    $conn->close();
    include 'footer.php';
    exit;
}
?>

<main class="main-content">
<div class="container">

    <div class="report-header">
        <h1>📊 Quiz Results</h1>
        <p>Public &amp; registered students — latest attempt per student</p>
    </div>

    <!-- Quiz Selection -->
    <div class="selection-section">
        <form method="GET" class="quiz-selection-form">
            <div class="form-group">
                <label for="quizSelect">Select Quiz:</label>
                <select id="quizSelect" name="quiz_id" onchange="this.form.submit()">
                    <option value="">-- Choose a Quiz --</option>
                    <?php foreach ($quizzes_result as $quiz): ?>
                        <option value="<?= (int)$quiz['id'] ?>"
                            <?= $selected_quiz_id === (int)$quiz['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($quiz['title']) ?>
                            (<?= (int)$quiz['total_attempts'] ?> attempt<?= $quiz['total_attempts'] != 1 ? 's' : '' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <?php if ($selected_quiz_id > 0): ?>
        <div class="action-section">
            <button onclick="printReport()" class="btn">
                <i class="fas fa-print"></i> Print
            </button>
            <button onclick="exportCSV()" class="btn">
                <i class="fas fa-download"></i> CSV
            </button>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($selected_quiz_id > 0 && !empty($quiz_stats)): ?>

        <!-- Quiz banner -->
        <div class="quiz-info-header">
            <div>
                <h2><?= htmlspecialchars($quiz_info['title']) ?></h2>
                <?php if (!empty($quiz_info['description'])): ?>
                    <p><?= htmlspecialchars($quiz_info['description']) ?></p>
                <?php endif; ?>
            </div>
            <div class="quiz-meta">
                <?php if (!empty($quiz_info['time_limit'])): ?>
                <div class="meta-item">
                    <span class="meta-label">⏱️ Time limit</span>
                    <span class="meta-value"><?= (int)$quiz_info['time_limit'] ?> min</span>
                </div>
                <?php endif; ?>
                <div class="meta-item">
                    <span class="meta-label">✅ Pass score</span>
                    <span class="meta-value"><?= $quiz_stats['passing_score'] ?>%</span>
                </div>
            </div>
        </div>

        <!-- Stats cards -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $quiz_stats['total_attempts'] ?></div>
                <div class="stat-label">Total students</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= $quiz_stats['passed_count'] ?></div>
                <div class="stat-label">Passed</div>
                <div class="stat-pct"><?= number_format($quiz_stats['pass_rate'], 1) ?>%</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value"><?= $quiz_stats['failed_count'] ?></div>
                <div class="stat-label">Failed</div>
                <div class="stat-pct"><?= number_format(100 - $quiz_stats['pass_rate'], 1) ?>%</div>
            </div>
            <div class="stat-card info">
                <div class="stat-value"><?= number_format($quiz_stats['avg_score'], 1) ?>%</div>
                <div class="stat-label">Avg score</div>
            </div>
            <div class="stat-card white">
                <div class="stat-icon">🏆</div>
                <div class="stat-label">Highest</div>
                <div class="stat-value-sm" style="color:<?= getScoreColor($quiz_stats['highest_score'], $quiz_stats['passing_score']) ?>">
                    <?= number_format($quiz_stats['highest_score'], 1) ?>%
                </div>
            </div>
            <div class="stat-card white">
                <div class="stat-icon">📉</div>
                <div class="stat-label">Lowest</div>
                <div class="stat-value-sm" style="color:<?= getScoreColor($quiz_stats['lowest_score'], $quiz_stats['passing_score']) ?>">
                    <?= number_format($quiz_stats['lowest_score'], 1) ?>%
                </div>
            </div>
            <div class="stat-card white">
                <div class="stat-icon">⏰</div>
                <div class="stat-label">Avg time</div>
                <div class="stat-value-sm"><?= fmtTime($quiz_stats['avg_time']) ?></div>
            </div>
        </div>

        <!-- Pass/fail bar -->
        <div class="pf-bar-wrap">
            <div class="pf-bar pass" style="width:<?= $quiz_stats['pass_rate'] ?>%">
                ✓ <?= $quiz_stats['passed_count'] ?> (<?= number_format($quiz_stats['pass_rate'],1) ?>%)
            </div>
            <div class="pf-bar fail" style="width:<?= 100 - $quiz_stats['pass_rate'] ?>%">
                ✗ <?= $quiz_stats['failed_count'] ?> (<?= number_format(100 - $quiz_stats['pass_rate'],1) ?>%)
            </div>
        </div>

        <!-- Filters -->
        <div class="table-controls">
            <input type="text" id="searchInput" placeholder="🔍  Search name…" oninput="filterTable()" autocomplete="off">
            <select id="typeFilter" onchange="filterTable()">
                <option value="">All types</option>
                <option value="public">👤 Public</option>
                <option value="registered">📝 Registered</option>
            </select>
            <select id="statusFilter" onchange="filterTable()">
                <option value="">All status</option>
                <option value="passed">✓ Passed</option>
                <option value="failed">✗ Failed</option>
            </select>
            <span id="rowCount" class="row-count"></span>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="results-table" id="resultsTable">
                <thead>
                    <tr>
                        <th style="width:50px">Rank</th>
                        <th style="width:95px">Type</th>
                        <th>Name</th>
                        <th>Mobile / Code</th>
                        <th style="width:88px">Score</th>
                        <th style="width:95px">Correct</th>
                        <th style="width:78px">Status</th>
                        <th style="width:85px">Time</th>
                        <th style="width:82px">Attempts</th>
                        <th>Submitted</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                <?php if (empty($all_results)): ?>
                    <tr><td colspan="10" class="empty-cell"><i class="fas fa-inbox"></i> No results</td></tr>
                <?php else: ?>
                    <?php foreach ($all_results as $i => $r):
                        $rank    = $i + 1;
                        $passed  = ((float)$r['score']) >= $passing_score;
                        $rankStr = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : $rank));
                        $contact = $r['student_type'] === 'public' ? $r['mobile'] : $r['student_code'];
                        $tLabel  = $r['student_type'] === 'public' ? '👤 Public' : '📝 Registered';
                        $tClass  = $r['student_type'] === 'public' ? 'badge-public' : 'badge-reg';
                    ?>
                    <tr class="result-row <?= $passed ? 'passed' : 'failed' ?>"
                        data-type="<?= htmlspecialchars($r['student_type']) ?>"
                        data-status="<?= $passed ? 'passed' : 'failed' ?>">
                        <td class="rank-cell"><span class="rank-badge"><?= $rankStr ?></span></td>
                        <td><span class="type-badge <?= $tClass ?>"><?= $tLabel ?></span></td>
                        <td class="name-cell"><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                        <td><?= $contact ? '<span class="contact-badge">'.htmlspecialchars($contact).'</span>' : '<span style="color:#9ca3af">—</span>' ?></td>
                        <td><span class="score-badge" style="background:<?= getScoreColor((float)$r['score'], $passing_score) ?>"><?= number_format((float)$r['score'], 1) ?>%</span></td>
                        <td class="cc"><strong style="color:#10b981"><?= (int)$r['correct_answers'] ?></strong><span style="color:#6b7280"> / <?= (int)$r['total_questions'] ?></span></td>
                        <td class="cc"><?= $passed ? '<span class="badge badge-success">PASS</span>' : '<span class="badge badge-danger">FAIL</span>' ?></td>
                        <td class="cc"><?= fmtTime($r['time_taken']) ?></td>
                        <td class="cc"><span class="attempts-badge"><?= (int)$r['total_student_attempts'] ?></span></td>
                        <td><small><?= fmtDate($r['submitted_at']) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div id="noResults" class="no-results" style="display:none">No students match your filter.</div>

    <?php elseif ($selected_quiz_id > 0): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>No attempts yet</h3>
            <p>This quiz has no student submissions.</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-folder-open"></i>
            <h3>Select a quiz</h3>
            <p>Choose a quiz from the dropdown to view results.</p>
        </div>
    <?php endif; ?>

</div>
</main>

<style>
.report-header{margin-bottom:1.5rem}
.report-header h1{font-size:1.75rem;font-weight:700;color:var(--dark,#111827);margin:0 0 .25rem}
.report-header p{color:var(--gray,#6b7280);font-size:.9rem;margin:0}
.selection-section{display:flex;gap:1rem;margin-bottom:1.5rem;align-items:flex-end;background:var(--light,#f9fafb);padding:1rem;border-radius:8px;flex-wrap:wrap}
.quiz-selection-form{flex:1;min-width:250px}
.form-group{margin:0}
.form-group label{display:block;margin-bottom:.4rem;font-weight:600;color:var(--dark,#111827);font-size:.9rem}
.form-group select{width:100%;padding:.6rem;border:1px solid var(--gray-light,#d1d5db);border-radius:4px;font-size:.95rem;background:white;cursor:pointer}
.form-group select:focus{outline:none;border-color:var(--primary-color,#6366f1);box-shadow:0 0 0 3px rgba(99,102,241,.12)}
.action-section{display:flex;gap:.5rem}
.btn{padding:.6rem 1rem;border:1px solid var(--primary-color,#6366f1);background:white;color:var(--primary-color,#6366f1);border-radius:4px;font-size:.9rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:.5rem;transition:all .2s}
.btn:hover{background:var(--primary-color,#6366f1);color:white}
.quiz-info-header{background:linear-gradient(135deg,#667eea,#764ba2);color:white;padding:1.5rem;border-radius:10px;margin-bottom:1.5rem;display:flex;justify-content:space-between;align-items:flex-start;gap:1.5rem;flex-wrap:wrap}
.quiz-info-header h2{font-size:1.4rem;margin:0 0 .3rem}
.quiz-info-header p{margin:0;opacity:.9;font-size:.9rem}
.quiz-meta{display:flex;gap:1.5rem;flex-wrap:wrap}
.meta-item{display:flex;flex-direction:column;gap:.2rem}
.meta-label{font-size:.8rem;opacity:.8}
.meta-value{font-size:1.1rem;font-weight:700}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:1rem;margin-bottom:1rem}
.stat-card{padding:1.1rem;border-radius:8px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.stat-card.primary{background:linear-gradient(135deg,#667eea,#764ba2);color:white}
.stat-card.success{background:linear-gradient(135deg,#10b981,#059669);color:white}
.stat-card.danger{background:linear-gradient(135deg,#ef4444,#dc2626);color:white}
.stat-card.info{background:linear-gradient(135deg,#3b82f6,#2563eb);color:white}
.stat-card.white{background:white;color:var(--dark,#111827);border:1px solid #e5e7eb}
.stat-value{font-size:1.8rem;font-weight:700;line-height:1}
.stat-value-sm{font-size:1.3rem;font-weight:700;margin-top:.2rem}
.stat-label{font-size:.78rem;opacity:.9;margin-top:.35rem}
.stat-pct{font-size:1rem;font-weight:600;margin-top:.25rem}
.stat-icon{font-size:1.4rem}
.pf-bar-wrap{display:flex;height:40px;border-radius:6px;overflow:hidden;margin-bottom:1.5rem;background:#e5e7eb}
.pf-bar{display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:600;color:white;white-space:nowrap;overflow:hidden}
.pf-bar.pass{background:#10b981}
.pf-bar.fail{background:#ef4444}
.table-controls{display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;flex-wrap:wrap}
.table-controls input{flex:1;min-width:180px;padding:.58rem .85rem;border:1px solid #d1d5db;border-radius:6px;font-size:.88rem}
.table-controls select{padding:.58rem .7rem;border:1px solid #d1d5db;border-radius:6px;font-size:.88rem;cursor:pointer;background:white}
.table-controls input:focus,.table-controls select:focus{outline:none;border-color:var(--primary-color,#6366f1);box-shadow:0 0 0 3px rgba(99,102,241,.12)}
.row-count{font-size:.83rem;color:var(--gray,#6b7280);white-space:nowrap;margin-left:auto}
.table-responsive{overflow-x:auto;background:white;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:.5rem}
.results-table{width:100%;border-collapse:collapse;font-size:.88rem}
.results-table thead{background:#f3f4f6;border-bottom:2px solid #e5e7eb}
.results-table th{padding:.7rem;text-align:left;font-weight:600;color:var(--dark,#111827);font-size:.82rem}
.results-table td{padding:.7rem;border-bottom:1px solid #f0f0f0}
.result-row:hover{background:#fafafa}
.result-row.passed{border-left:4px solid #10b981}
.result-row.failed{border-left:4px solid #ef4444}
.result-row.hidden{display:none}
.rank-cell{text-align:center}
.rank-badge{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;background:var(--primary-color,#6366f1);color:white;border-radius:50%;font-weight:700;font-size:.85rem}
.cc{text-align:center}
.score-badge{display:inline-block;padding:.3rem .65rem;border-radius:4px;font-weight:600;color:white;font-size:.84rem}
.contact-badge{display:inline-block;background:#f3f4f6;padding:.27rem .52rem;border-radius:4px;color:#4b5563;font-size:.82rem}
.type-badge{display:inline-block;padding:.27rem .5rem;border-radius:4px;font-size:.74rem;font-weight:600;white-space:nowrap}
.badge-public{background:#dbeafe;color:#1e40af}
.badge-reg{background:#dcfce7;color:#166534}
.badge{display:inline-block;padding:.27rem .5rem;border-radius:4px;font-size:.76rem;font-weight:600}
.badge-success{background:#dcfce7;color:#166534}
.badge-danger{background:#fee2e2;color:#991b1b}
.attempts-badge{display:inline-block;background:#dbeafe;color:#1e40af;padding:.27rem .52rem;border-radius:4px;font-weight:600;font-size:.82rem}
.empty-cell{text-align:center;padding:2rem;color:var(--gray,#6b7280)}
.no-results{text-align:center;padding:1rem;color:var(--gray,#6b7280);font-style:italic;font-size:.9rem}
.empty-state{text-align:center;padding:3rem 2rem;background:white;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.empty-state i{font-size:3rem;color:#d1d5db;margin-bottom:1rem;display:block}
.empty-state h3{font-size:1.3rem;color:var(--dark,#111827);margin:0 0 .5rem}
.empty-state p{color:var(--gray,#6b7280);margin:0}
@media print{.selection-section,.table-controls,.action-section{display:none}}
@media(max-width:768px){
  .selection-section,.quiz-info-header{flex-direction:column}
  .results-table th,.results-table td{padding:.4rem .3rem;font-size:.75rem}
}
</style>

<script>
(function(){
    var rows  = Array.from(document.querySelectorAll('#tableBody .result-row'));
    var total = rows.length;
    var counter = document.getElementById('rowCount');
    var noRes   = document.getElementById('noResults');

    function updateCount(v){
        if(!counter) return;
        counter.textContent = v === total
            ? total + ' student' + (total!==1?'s':'')
            : 'Showing ' + v + ' of ' + total;
        if(noRes) noRes.style.display = (v===0)?'block':'none';
    }

    window.filterTable = function(){
        var term   = document.getElementById('searchInput').value.toLowerCase().trim();
        var type   = document.getElementById('typeFilter').value;
        var status = document.getElementById('statusFilter').value;
        var vis    = 0;
        rows.forEach(function(tr){
            var nm = tr.querySelector('.name-cell');
            var nameOk   = !term   || (nm && nm.textContent.toLowerCase().indexOf(term) !== -1);
            var typeOk   = !type   || tr.dataset.type   === type;
            var statusOk = !status || tr.dataset.status === status;
            var show = nameOk && typeOk && statusOk;
            tr.classList.toggle('hidden', !show);
            if(show) vis++;
        });
        updateCount(vis);
    };

    updateCount(total);
})();

function printReport(){ window.print(); }

function exportCSV(){
    var table = document.getElementById('resultsTable');
    if(!table) return;
    var headers = Array.from(table.querySelectorAll('thead th'))
        .map(function(th){ return '"'+th.textContent.trim().replace(/"/g,'""')+'"'; });
    var dataRows = Array.from(table.querySelectorAll('#tableBody .result-row'))
        .filter(function(tr){ return !tr.classList.contains('hidden'); })
        .map(function(tr){
            return Array.from(tr.querySelectorAll('td'))
                .map(function(td){ return '"'+td.textContent.trim().replace(/"/g,'""')+'"'; })
                .join(',');
        });
    var csv  = [headers.join(',')].concat(dataRows).join('\n');
    var blob = new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8;'});
    var url  = URL.createObjectURL(blob);
    var a    = document.createElement('a');
    a.href = url;
    a.download = 'quiz_results_<?= $selected_quiz_id ?>_'+Date.now()+'.csv';
    a.style.display = 'none';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>

<?php $conn->close(); include 'footer.php'; ?>