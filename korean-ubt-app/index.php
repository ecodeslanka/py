<?php
$page_title = "Dashboard";
require_once 'config.php';
require_once 'batch_helper.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();
ensureBatchSchema($conn);

/** Run a scalar query safely (returns $default if a table is missing). */
function dashScalar($conn, $sql, $default = 0) {
    try {
        $r = $conn->query($sql);
        if ($r && ($row = $r->fetch_row())) return $row[0] ?? $default;
    } catch (Throwable $e) { /* table may not exist yet */ }
    return $default;
}

$uid        = (int)$user_id;
$month_name = date('F');
$year       = (int)date('Y');
$month_key  = date('Y-m');
$m_esc      = $conn->real_escape_string($month_name);

// ── LMS overview ───────────────────────────────────────────────
$total_students = (int)dashScalar($conn, "SELECT COUNT(*) FROM students");
$new_students   = (int)dashScalar($conn, "SELECT COUNT(*) FROM students WHERE DATE_FORMAT(created_at,'%Y-%m') = '$month_key'");
$total_batches  = (int)dashScalar($conn, "SELECT COUNT(*) FROM batches WHERE is_active = 1");
$paid_students  = (int)dashScalar($conn, "SELECT COUNT(DISTINCT student_id) FROM payments WHERE payment_month = '$m_esc' AND payment_year = $year");
$paid_amount    = (float)dashScalar($conn, "SELECT COALESCE(SUM(payment_amount),0) FROM payments WHERE payment_month = '$m_esc' AND payment_year = $year");
$unpaid_students = max(0, $total_students - $paid_students);
$live_this_month = (int)dashScalar($conn, "SELECT COUNT(*) FROM live_classes WHERE class_month = '$month_key' AND status = 'active'");
$total_recordings = (int)dashScalar($conn, "SELECT COUNT(*) FROM recordings WHERE is_active = 1");
$total_packages  = (int)dashScalar($conn, "SELECT COUNT(*) FROM course_packages WHERE is_active = 1");
$paid_pct = $total_students > 0 ? round($paid_students / $total_students * 100) : 0;

// Students per batch
$batch_rows = [];
try {
    $r = $conn->query("SELECT b.id, b.batch_name, b.is_default, COUNT(s.id) AS cnt
                       FROM batches b LEFT JOIN students s ON s.batch_id = b.id
                       WHERE b.is_active = 1
                       GROUP BY b.id, b.batch_name, b.is_default
                       ORDER BY b.batch_name DESC");
    if ($r) $batch_rows = $r->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {}
$batch_max = max(1, ...array_map(fn($b) => (int)$b['cnt'], $batch_rows ?: [['cnt' => 1]]));

// ── Quiz statistics ────────────────────────────────────────────
$stats = ['total_quizzes' => 0, 'total_attempts' => 0, 'avg_score' => 0, 'avg_time' => 0];
try {
    $stats_stmt = $conn->prepare("SELECT
        (SELECT COUNT(*) FROM quizzes WHERE user_id = ?) as total_quizzes,
        (SELECT COUNT(*) FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id WHERE q.user_id = ?) as total_attempts,
        (SELECT COALESCE(AVG(score), 0) FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id WHERE q.user_id = ? AND qa.status = 'completed') as avg_score,
        (SELECT COALESCE(AVG(time_taken), 0) FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id WHERE q.user_id = ? AND qa.status = 'completed') as avg_time");
    $stats_stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
    $stats_stmt->execute();
    $stats = $stats_stmt->get_result()->fetch_assoc();
    $stats_stmt->close();
} catch (Throwable $e) {}
$avg_time_minutes = round($stats['avg_time'] / 60, 1);
$stats['avg_time_formatted'] = $avg_time_minutes > 0 ? $avg_time_minutes . 'm' : '0m';

// Recent quizzes
$quizzes = [];
try {
    $quizzes_stmt = $conn->prepare("SELECT q.*,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count,
        (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id) as attempt_count
        FROM quizzes q WHERE q.user_id = ? ORDER BY q.created_at DESC LIMIT 4");
    $quizzes_stmt->bind_param("i", $user_id);
    $quizzes_stmt->execute();
    $quizzes = $quizzes_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $quizzes_stmt->close();
} catch (Throwable $e) {}
$paper_batches = getBatchMap($conn, 'paper');

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>

<main class="main-content dash">
    <div class="container">

        <!-- Header -->
        <div class="dash-head">
            <div>
                <h1><?php echo $greeting; ?>, <?php echo htmlspecialchars($user['name']); ?></h1>
                <p><i class="far fa-calendar"></i> <?php echo date('l, j F Y'); ?></p>
            </div>
            <div class="dash-head-actions">
                <a href="payments.php" class="dash-btn dash-btn-light"><i class="fas fa-money-bill-wave"></i> Add Payment</a>
                <a href="quizzes.php" class="dash-btn"><i class="fas fa-plus"></i> New Quiz</a>
            </div>
        </div>

        <!-- Overview -->
        <div class="dash-stats">
            <a href="students_list.php" class="dash-stat">
                <span class="dash-ico c-indigo"><i class="fas fa-user-graduate"></i></span>
                <div><strong><?php echo number_format($total_students); ?></strong><span>Students</span>
                <?php if ($new_students): ?><em class="up">+<?php echo $new_students; ?> this month</em><?php endif; ?></div>
            </a>
            <a href="payments_report.php" class="dash-stat">
                <span class="dash-ico c-green"><i class="fas fa-circle-check"></i></span>
                <div><strong><?php echo number_format($paid_students); ?></strong><span>Paid · <?php echo $month_name; ?></span>
                <em>Rs. <?php echo number_format($paid_amount, 2); ?></em></div>
            </a>
            <a href="payments.php" class="dash-stat">
                <span class="dash-ico c-red"><i class="fas fa-hourglass-half"></i></span>
                <div><strong><?php echo number_format($unpaid_students); ?></strong><span>Not paid yet</span>
                <em><?php echo $paid_pct; ?>% collected</em></div>
            </a>
            <a href="batches.php" class="dash-stat">
                <span class="dash-ico c-violet"><i class="fas fa-layer-group"></i></span>
                <div><strong><?php echo $total_batches; ?></strong><span>Active batches</span></div>
            </a>
            <a href="live_classes.php" class="dash-stat">
                <span class="dash-ico c-sky"><i class="fas fa-tower-broadcast"></i></span>
                <div><strong><?php echo $live_this_month; ?></strong><span>Live classes · <?php echo $month_name; ?></span></div>
            </a>
            <a href="recordings.php" class="dash-stat">
                <span class="dash-ico c-amber"><i class="fas fa-circle-play"></i></span>
                <div><strong><?php echo $total_recordings; ?></strong><span>Recordings</span></div>
            </a>
        </div>

        <div class="dash-cols">
            <!-- Students by batch -->
            <section class="dash-card">
                <div class="dash-card-head">
                    <h2><i class="fas fa-layer-group"></i> Students by batch</h2>
                    <a href="batches.php">Manage <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (!$batch_rows): ?>
                    <p class="dash-empty">No batches yet.</p>
                <?php else: foreach ($batch_rows as $b): ?>
                <a class="dash-bar" href="students_list.php?batch=<?php echo urlencode($b['batch_name']); ?>">
                    <span class="dash-bar-label"><?php echo htmlspecialchars($b['batch_name']); ?><?php if ((int)$b['is_default']): ?> <small>default</small><?php endif; ?></span>
                    <span class="dash-bar-track"><span style="width: <?php echo max(2, round((int)$b['cnt'] / $batch_max * 100)); ?>%"></span></span>
                    <span class="dash-bar-val"><?php echo (int)$b['cnt']; ?></span>
                </a>
                <?php endforeach; endif; ?>

                <div class="dash-pay">
                    <div class="dash-pay-top"><span><?php echo $month_name; ?> fee collection</span><strong><?php echo $paid_pct; ?>%</strong></div>
                    <div class="dash-pay-track"><span style="width: <?php echo $paid_pct; ?>%"></span></div>
                    <small><?php echo $paid_students; ?> of <?php echo $total_students; ?> students paid</small>
                </div>
            </section>

            <!-- Quick actions -->
            <section class="dash-card">
                <div class="dash-card-head"><h2><i class="fas fa-bolt"></i> Quick actions</h2></div>
                <div class="dash-quick">
                    <a href="quizzes.php"><i class="fas fa-list-check"></i><span>Quizzes</span></a>
                    <a href="live_classes.php"><i class="fas fa-tower-broadcast"></i><span>Live Classes</span></a>
                    <a href="recordings.php"><i class="fas fa-circle-play"></i><span>Recordings</span></a>
                    <a href="course_packages.php"><i class="fas fa-box-open"></i><span>Packages</span></a>
                    <a href="students_list.php"><i class="fas fa-users"></i><span>Students</span></a>
                    <a href="batches.php"><i class="fas fa-link"></i><span>Register Links</span></a>
                    <a href="payments.php"><i class="fas fa-money-bill-wave"></i><span>Payments</span></a>
                    <a href="bulk_payments.php"><i class="fas fa-money-bills"></i><span>Bulk Pay</span></a>
                    <a href="documents.php"><i class="fas fa-file-pdf"></i><span>Documents</span></a>
                </div>

                <div class="dash-mini">
                    <div><strong><?php echo (int)$stats['total_quizzes']; ?></strong><span>Quizzes</span></div>
                    <div><strong><?php echo (int)$stats['total_attempts']; ?></strong><span>Attempts</span></div>
                    <div><strong><?php echo round($stats['avg_score'], 1); ?>%</strong><span>Avg. score</span></div>
                    <div><strong><?php echo $stats['avg_time_formatted']; ?></strong><span>Avg. time</span></div>
                </div>
            </section>
        </div>

        <!-- Recent Quizzes -->
        <div class="dash-section-head">
            <h2>Recent quizzes</h2>
            <a href="quizzes.php">View all <i class="fas fa-arrow-right"></i></a>
        </div>

        <?php if (empty($quizzes)): ?>
            <div class="dash-card dash-empty-card">
                <i class="fas fa-clipboard-list"></i>
                <h3>No quizzes yet</h3>
                <a href="quizzes.php" class="dash-btn"><i class="fas fa-plus"></i> Create Quiz</a>
            </div>
        <?php else: ?>
        <div class="dash-quiz-grid">
            <?php foreach ($quizzes as $quiz): ?>
            <div class="dash-quiz">
                <div class="dash-quiz-top">
                    <span class="dash-status s-<?php echo htmlspecialchars($quiz['status']); ?>"><?php echo ucfirst($quiz['status']); ?></span>
                    <?php echo renderBatchBadges($paper_batches[(int)$quiz['id']]['names'] ?? []); ?>
                </div>
                <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                <div class="dash-quiz-meta">
                    <span><i class="fas fa-circle-question"></i> <?php echo (int)$quiz['question_count']; ?> questions</span>
                    <span><i class="fas fa-users"></i> <?php echo (int)$quiz['attempt_count']; ?> attempts</span>
                </div>
                <div class="dash-quiz-foot">
                    <span><i class="far fa-calendar"></i> <?php echo formatDate($quiz['created_at']); ?></span>
                    <div>
                        <a href="add_questions.php?quiz_id=<?php echo $quiz['id']; ?>" title="Add questions" aria-label="Add questions"><i class="fas fa-circle-plus"></i></a>
                        <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" title="Edit" aria-label="Edit"><i class="fas fa-pen"></i></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<style>
.dash { padding-top: 1.5rem; }
.dash-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.4rem; }
.dash-head h1 { margin: 0; font-size: 1.65rem; color: #0f172a; line-height: 1.25; }
.dash-head p { margin: .3rem 0 0; color: #64748b; font-size: .92rem; }
.dash-head-actions { display: flex; gap: .5rem; flex-wrap: wrap; }
.dash-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; padding: .65rem 1.05rem; border-radius: 10px; background: var(--primary-color,#6366f1); color: #fff; font-weight: 600; font-size: .9rem; text-decoration: none; white-space: nowrap; }
.dash-btn:hover { filter: brightness(1.07); }
.dash-btn-light { background: #fff; color: #334155; border: 1px solid #e2e8f0; }

.dash-stats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .9rem; margin-bottom: 1.25rem; }
.dash-stat { display: flex; gap: .8rem; align-items: center; background: #fff; border: 1px solid #eef2f7; border-radius: 14px; padding: 1rem; text-decoration: none; color: inherit; min-width: 0; transition: border-color .15s, transform .15s; }
.dash-stat:hover { border-color: #c7d2fe; transform: translateY(-1px); }
.dash-stat > div { min-width: 0; display: flex; flex-direction: column; }
.dash-stat strong { font-size: 1.45rem; line-height: 1.15; color: #0f172a; }
.dash-stat span { font-size: .8rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dash-stat em { font-style: normal; font-size: .74rem; color: #64748b; margin-top: .15rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dash-stat em.up { color: #059669; font-weight: 600; }
.dash-ico { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; font-size: 1.05rem; flex-shrink: 0; }
.c-indigo { background: #eef2ff; color: #4f46e5; } .c-green { background: #dcfce7; color: #16a34a; }
.c-red { background: #fee2e2; color: #dc2626; }    .c-violet { background: #f3e8ff; color: #9333ea; }
.c-sky { background: #e0f2fe; color: #0284c7; }    .c-amber { background: #fef3c7; color: #d97706; }

.dash-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.6rem; }
.dash-card { background: #fff; border: 1px solid #eef2f7; border-radius: 14px; padding: 1.15rem; min-width: 0; }
.dash-card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: .9rem; gap: .5rem; }
.dash-card-head h2 { margin: 0; font-size: 1.02rem; color: #0f172a; display: flex; gap: .5rem; align-items: center; }
.dash-card-head h2 i { color: var(--primary-color,#6366f1); }
.dash-card-head a, .dash-section-head a { font-size: .85rem; font-weight: 600; color: var(--primary-color,#6366f1); text-decoration: none; white-space: nowrap; }

.dash-bar { display: grid; grid-template-columns: minmax(70px, 120px) 1fr 40px; gap: .7rem; align-items: center; padding: .45rem .3rem; border-radius: 8px; text-decoration: none; color: inherit; }
.dash-bar:hover { background: #f8fafc; }
.dash-bar-label { font-weight: 600; font-size: .88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dash-bar-label small { font-weight: 600; font-size: .68rem; color: #7c3aed; background: #f3e8ff; padding: .05rem .35rem; border-radius: 4px; }
.dash-bar-track, .dash-pay-track { height: 8px; background: #f1f5f9; border-radius: 99px; overflow: hidden; }
.dash-bar-track span, .dash-pay-track span { display: block; height: 100%; background: var(--primary-color,#6366f1); border-radius: 99px; }
.dash-bar-val { text-align: right; font-weight: 700; font-size: .9rem; }
.dash-pay { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; }
.dash-pay-top { display: flex; justify-content: space-between; font-size: .88rem; margin-bottom: .45rem; }
.dash-pay-track span { background: #16a34a; }
.dash-pay small { display: block; margin-top: .4rem; color: #64748b; font-size: .8rem; }
.dash-empty { color: #94a3b8; font-size: .9rem; }

.dash-quick { display: grid; grid-template-columns: repeat(3, 1fr); gap: .55rem; }
.dash-quick a { display: flex; flex-direction: column; align-items: center; gap: .4rem; padding: .85rem .4rem; border-radius: 12px; background: #f8fafc; border: 1px solid #eef2f7; text-decoration: none; color: #334155; font-size: .8rem; font-weight: 600; text-align: center; transition: all .15s; }
.dash-quick a i { font-size: 1.15rem; color: var(--primary-color,#6366f1); }
.dash-quick a:hover { background: #eef2ff; border-color: #c7d2fe; }
.dash-mini { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; text-align: center; }
.dash-mini strong { display: block; font-size: 1.1rem; color: #0f172a; }
.dash-mini span { font-size: .74rem; color: #64748b; }

.dash-section-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: .8rem; }
.dash-section-head h2 { margin: 0; font-size: 1.15rem; color: #0f172a; }
.dash-quiz-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
.dash-quiz { background: #fff; border: 1px solid #eef2f7; border-radius: 14px; padding: 1rem; display: flex; flex-direction: column; gap: .6rem; min-width: 0; }
.dash-quiz-top { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; }
.dash-quiz h3 { margin: 0; font-size: 1rem; color: #0f172a; overflow-wrap: anywhere; }
.dash-status { font-size: .7rem; font-weight: 700; text-transform: uppercase; padding: .2rem .55rem; border-radius: 6px; background: #f1f5f9; color: #475569; }
.dash-status.s-active { background: #dcfce7; color: #15803d; }
.dash-status.s-draft  { background: #fef3c7; color: #b45309; }
.dash-status.s-closed { background: #fee2e2; color: #b91c1c; }
.dash-quiz-meta { display: flex; flex-wrap: wrap; gap: .3rem .9rem; font-size: .8rem; color: #64748b; }
.dash-quiz-foot { margin-top: auto; padding-top: .6rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; font-size: .78rem; color: #64748b; }
.dash-quiz-foot a { display: inline-grid; place-items: center; width: 32px; height: 32px; border-radius: 8px; color: #475569; text-decoration: none; }
.dash-quiz-foot a:hover { background: #eef2ff; color: var(--primary-color,#6366f1); }
.dash-empty-card { text-align: center; padding: 2rem; color: #64748b; }
.dash-empty-card i { font-size: 2rem; color: #cbd5e1; }
.dash-empty-card h3 { margin: .5rem 0 1rem; }

/* Responsive */
@media (max-width: 1280px) { .dash-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 1024px) { .dash-quiz-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 900px)  { .dash-cols { grid-template-columns: 1fr; } }
@media (max-width: 640px) {
    .dash-head h1 { font-size: 1.3rem; }
    .dash-head-actions { width: 100%; }
    .dash-head-actions .dash-btn { flex: 1; }
    .dash-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
    .dash-stat { flex-direction: column; align-items: flex-start; gap: .55rem; padding: .85rem; }
    .dash-ico { width: 36px; height: 36px; font-size: .95rem; }
    .dash-stat strong { font-size: 1.25rem; }
    .dash-quiz-grid { grid-template-columns: 1fr; }
    .dash-mini { grid-template-columns: repeat(2, 1fr); row-gap: .8rem; }
}
</style>
<?php echo renderBatchAssets(); ?>

<?php
$conn->close();
include 'footer.php';
?>
