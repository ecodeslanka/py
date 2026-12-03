<?php
session_start();
require_once 'config.php';
require_once 'lms_config_helper.php';
require_once 'batch_helper.php';

// Check if user is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: exams.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$student_code = $_SESSION['student_code'];
$student_image = $_SESSION['student_image'] ?? null;

$conn = getDBConnection();

// -----------------------------------------------------------------------
// Payment access gate (moved here from login): a student can now log in
// regardless of monthly payment status, but accessing the Exams page
// itself still requires the current month's fee to be paid. If it isn't,
// we show a blocking "not paid" notification dialog (English + Sinhala)
// with an OK button instead of the exam list.
// -----------------------------------------------------------------------
$gate_month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
$gate_current_month_name = $gate_month_names[(int)date('n')];
$gate_current_year        = (int)date('Y');

$has_paid_this_month = false;
$gate_stmt = $conn->prepare(
    "SELECT id FROM payments WHERE student_id = ? AND payment_month = ? AND payment_year = ? LIMIT 1"
);
if ($gate_stmt) {
    $gate_stmt->bind_param("isi", $student_id, $gate_current_month_name, $gate_current_year);
    $gate_stmt->execute();
    $has_paid_this_month = ($gate_stmt->get_result()->num_rows > 0);
    $gate_stmt->close();
}

// Get all active quizzes with student attempt information
$sql = "SELECT q.*, 
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count,
        (SELECT COUNT(*) FROM quiz_attempts 
         WHERE quiz_id = q.id AND student_code = ?) as student_attempts,
        (SELECT MAX(score) FROM quiz_attempts 
         WHERE quiz_id = q.id AND student_code = ?) as best_score,
        (SELECT submitted_at FROM quiz_attempts 
         WHERE quiz_id = q.id AND student_code = ? 
         ORDER BY submitted_at DESC LIMIT 1) as last_attempt_date
        FROM quizzes q 
        WHERE q.status = 'active'
        AND " . batchFilterSql('paper', 'q.id', getStudentBatchId($conn, (int)$student_id)) . "
        ORDER BY q.valid_from DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $student_code, $student_code, $student_code);
$stmt->execute();
$result = $stmt->get_result();
$all_quizzes = $result->fetch_all(MYSQLI_ASSOC);

// -----------------------------------------------------------------------
// Fetch the student's registration date, used for month-based exam pacing.
// Uses `students.created_at` (confirmed against your actual schema via the
// recordings page, which already used this column correctly).
// -----------------------------------------------------------------------
$student_registration_date = null;
try {
    $reg_sql = "SELECT created_at FROM students WHERE id = ? LIMIT 1";
    $reg_stmt = $conn->prepare($reg_sql);
    if ($reg_stmt) {
        $reg_stmt->bind_param("i", $student_id);
        $reg_stmt->execute();
        $reg_result = $reg_stmt->get_result();
        if ($reg_row = $reg_result->fetch_assoc()) {
            if (!empty($reg_row['created_at'])) {
                $student_registration_date = new DateTime($reg_row['created_at']);
            }
        }
        $reg_stmt->close();
    }
} catch (\Throwable $e) {
    // Wrong table/column name, or any other DB error — don't crash the page,
    // just fall back to showing everything (pacing simply won't apply).
    $student_registration_date = null;
}
$registered_month_key = $student_registration_date ? $student_registration_date->format('Y-m') : null;

// Function to check if quiz is available
function isQuizAvailable($quiz) {
    $now = new DateTime();
    $valid_from = new DateTime($quiz['valid_from']);
    $valid_to = new DateTime($quiz['valid_to']);
    
    return ($now >= $valid_from && $now <= $valid_to);
}

// Function to get quiz status
function getQuizStatus($quiz) {
    $now = new DateTime();
    $valid_from = new DateTime($quiz['valid_from']);
    $valid_to = new DateTime($quiz['valid_to']);
    
    if ($now < $valid_from) {
        return ['status' => 'upcoming', 'text' => 'Upcoming', 'color' => 'info'];
    } elseif ($now > $valid_to) {
        return ['status' => 'expired', 'text' => 'Expired', 'color' => 'danger'];
    } elseif ($quiz['student_attempts'] >= $quiz['can_do_paper']) {
        return ['status' => 'completed', 'text' => 'Completed', 'color' => 'success'];
    } else {
        return ['status' => 'available', 'text' => 'Available', 'color' => 'success'];
    }
}

// Function to get time until exam
function getTimeUntil($datetime) {
    $now = new DateTime();
    $target = new DateTime($datetime);
    $interval = $now->diff($target);
    
    if ($interval->days > 0) {
        return $interval->days . ' day' . ($interval->days > 1 ? 's' : '');
    } elseif ($interval->h > 0) {
        return $interval->h . ' hour' . ($interval->h > 1 ? 's' : '');
    } else {
        return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
    }
}

// Function to get time remaining
function getTimeRemaining($datetime) {
    $now = new DateTime();
    $target = new DateTime($datetime);
    
    if ($now > $target) {
        return 'Expired';
    }
    
    $interval = $now->diff($target);
    
    if ($interval->days > 0) {
        return $interval->days . ' day' . ($interval->days > 1 ? 's' : '') . ' left';
    } elseif ($interval->h > 0) {
        return $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' left';
    } else {
        return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' left';
    }
}

// Check the "Show This Month Only" setting from LMS Configuration.
// This remains the master on/off switch for pacing — if the admin turns
// it off, every student sees every paper regardless of registration date.
$show_current_month_only = getConfigValue('show_current_month_only', 0);

// -----------------------------------------------------------------------
// Month-based pacing rule (simplified, same rule as the recordings page):
//   - Students who registered BEFORE July 2026 are exempt entirely and
//     always see every paper, regardless of date.
//   - Students who registered FROM July 2026 onward only see papers dated
//     from their registration month onward. Papers dated before their
//     registration month are NOT shown (no catch-up).
//   - This is a one-time cutoff, not a rolling "current month only" view:
//     once a paper unlocks (its month >= their registration month) it
//     stays visible as later months pass. Nothing is hidden again later.
//   - All of this only takes effect if the admin has "Show This Month
//     Only" turned on in LMS Configuration; otherwise everyone sees
//     everything.
// -----------------------------------------------------------------------
$pacing_rollout_date = new DateTime('2026-07-01 00:00:00');
$pacing_applies = ($show_current_month_only
    && $student_registration_date !== null
    && $student_registration_date >= $pacing_rollout_date);

// Filter all available active papers
$quizzes = [];
$now = new DateTime();

foreach ($all_quizzes as $quiz) {
    $valid_from = new DateTime($quiz['valid_from']);
    $valid_to = new DateTime($quiz['valid_to']);
    
    // Skip expired quizzes
    if ($now > $valid_to) {
        continue;
    }
    
    // Skip completed quizzes (all attempts used)
    if ($quiz['student_attempts'] >= $quiz['can_do_paper']) {
        continue;
    }
    
    // Skip quizzes with no questions
    if ($quiz['question_count'] == 0) {
        continue;
    }
    
    // Registration-month cutoff (see comment block above).
    if ($pacing_applies) {
        $quiz_month_key = $valid_from->format('Y-m');

        if ($quiz_month_key < $registered_month_key) {
            continue; // dated before the student joined - not shown
        }
        // else: paper is from the student's registration month or later -> show it
    }
    
    // Add to available quizzes
    $quizzes[] = $quiz;
}

// Calculate statistics from all quizzes
$total_exams = count($all_quizzes);
$available_exams = 0;
$completed_exams = 0;
$upcoming_exams = 0;

foreach ($all_quizzes as $quiz) {
    $status = getQuizStatus($quiz);
    if ($status['status'] === 'available') $available_exams++;
    if ($status['status'] === 'completed') $completed_exams++;
    if ($status['status'] === 'upcoming') $upcoming_exams++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title>My Exams - <?php echo be('site_name'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ink: #182146;
            --ink-soft: #4b5578;
            --muted: #8891ab;
            --surface: #ffffff;
            --canvas-1: #eef1fb;
            --canvas-2: #e3e8f9;
            --blue: #2f5de3;
            --blue-dark: #1f45c4;
            --red: #ef5c74;
            --red-dark: #d6435b;
            --gold: #e3a72e;
            --gold-dark: #c98d16;
            --teal: #17a398;
            --teal-dark: #0f857b;
            --violet: #7c6ce0;
            --violet-dark: #5f4fc4;
            --line: #e7eaf6;
            --radius-lg: 22px;
            --radius-md: 16px;
            --radius-sm: 12px;
            --shadow: 0 10px 30px rgba(24, 33, 70, 0.08);
            --shadow-soft: 0 4px 14px rgba(24, 33, 70, 0.06);
            --tab-h: 76px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: linear-gradient(180deg, var(--canvas-1) 0%, var(--canvas-2) 100%);
            color: var(--ink);
            min-height: 100vh;
            padding-bottom: calc(var(--tab-h) + 24px + env(safe-area-inset-bottom));
        }

        h1, h2, h3 { font-family: 'Manrope', sans-serif; }

        a { text-decoration: none; color: inherit; }

        .app-shell {
            max-width: 1240px;
            margin: 0 auto;
            padding: 18px 18px 0;
        }

        /* ---------- Top bar (shared chrome) ---------- */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 18px;
            margin: -18px -18px 20px;
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(24, 33, 70, 0.06);
        }

        .topbar-id {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .avatar-img, .avatar-fallback {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            flex-shrink: 0;
        }

        .avatar-img { object-fit: cover; border: 2px solid var(--surface); box-shadow: var(--shadow-soft); }

        .avatar-fallback {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #fff;
            background: linear-gradient(135deg, var(--blue) 0%, var(--ink) 100%);
        }

        .topbar-text { min-width: 0; }

        .topbar-text .greeting-name {
            font-weight: 700;
            font-size: 15.5px;
            color: var(--ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .topbar-text .greeting-code {
            font-size: 12px;
            color: var(--muted);
            font-weight: 600;
        }

        .topbar-actions { display: flex; gap: 8px; flex-shrink: 0; }

        .icon-btn {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--ink-soft);
            transition: transform 0.15s ease;
        }

        .icon-btn:active { transform: scale(0.94); }
        .icon-btn.back { color: var(--blue); }

        /* ---------- Page hero (compact) ---------- */
        .page-hero {
            border-radius: var(--radius-lg);
            padding: 24px 26px;
            margin-bottom: 18px;
            background: linear-gradient(135deg, var(--ink) 0%, #2a3a75 55%, var(--blue) 100%);
            color: #fff;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .page-hero .hero-icon {
            width: 52px;
            height: 52px;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .page-hero h2 {
            font-size: 21px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .page-hero p {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.8);
        }

        /* ---------- Alert ---------- */
        .alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 18px;
            font-size: 13.5px;
            font-weight: 500;
            background: #eef2ff;
            color: var(--blue-dark);
            border: 1px solid #d7e0fb;
        }

        .alert i { font-size: 15px; }

        /* ---------- Stat chips ---------- */
        .stats-row {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding: 2px 2px 16px;
            scrollbar-width: none;
        }

        .stats-row::-webkit-scrollbar { display: none; }

        .stat-chip {
            flex: 0 0 auto;
            min-width: 132px;
            background: var(--surface);
            border-radius: var(--radius-md);
            padding: 16px 18px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }

        .stat-chip .stat-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            margin-bottom: 10px;
        }

        .stat-chip.total .stat-icon { background: rgba(47, 93, 227, 0.1); color: var(--blue); }
        .stat-chip.available .stat-icon { background: rgba(23, 163, 152, 0.12); color: var(--teal); }
        .stat-chip.completed .stat-icon { background: rgba(227, 167, 46, 0.14); color: var(--gold-dark); }
        .stat-chip.upcoming .stat-icon { background: rgba(124, 108, 224, 0.14); color: var(--violet-dark); }

        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; line-height: 1; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        /* ---------- Exam cards ---------- */
        .section-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin: 6px 4px 12px;
        }

        .exam-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin-bottom: 18px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
            transition: box-shadow 0.2s ease;
        }

        .exam-card:hover { box-shadow: var(--shadow); }

        .exam-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
        }

        .exam-title {
            font-size: 19px;
            font-weight: 700;
            color: var(--ink);
            flex: 1;
        }

        .exam-description {
            font-size: 13.5px;
            color: var(--ink-soft);
            margin-bottom: 18px;
            line-height: 1.6;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .status-badge.available { background: rgba(23, 163, 152, 0.12); color: var(--teal-dark); }
        .status-badge.completed { background: rgba(47, 93, 227, 0.12); color: var(--blue-dark); }
        .status-badge.upcoming { background: rgba(124, 108, 224, 0.14); color: var(--violet-dark); }
        .status-badge.expired { background: rgba(239, 92, 116, 0.14); color: var(--red-dark); }

        .exam-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
            margin-bottom: 18px;
            padding: 16px 18px;
            background: var(--canvas-1);
            border-radius: var(--radius-sm);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            color: var(--ink-soft);
        }

        .meta-item i { color: var(--blue); width: 18px; font-size: 15px; }

        .attempts-progress { margin: 18px 0; }

        .attempts-label {
            font-size: 12.5px;
            color: var(--muted);
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            font-weight: 700;
        }

        .attempts-label strong { color: var(--ink); }

        .progress-bar {
            height: 9px;
            background: var(--canvas-1);
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--teal) 0%, var(--teal-dark) 100%);
            transition: width 0.3s;
        }

        .progress-fill.full {
            background: linear-gradient(90deg, var(--red) 0%, var(--red-dark) 100%);
        }

        .exam-dates {
            background: #fdf6e8;
            padding: 14px 16px;
            border-radius: var(--radius-sm);
            margin-bottom: 16px;
            font-size: 12.5px;
        }

        .date-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 7px;
        }

        .date-item:last-child { margin-bottom: 0; }
        .date-label { color: #8a7a52; font-weight: 600; }
        .date-value { color: #4a3f22; font-weight: 700; }

        .exam-actions {
            display: flex;
            gap: 12px;
            margin-top: 18px;
        }

        .btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
        }

        .btn:active { transform: scale(0.98); }

        .btn-primary { background: linear-gradient(135deg, var(--teal) 0%, var(--teal-dark) 100%); color: #fff; }

        .btn-secondary {
            background: #fff;
            color: var(--blue);
            border: 2px solid var(--blue);
        }

        .btn:disabled {
            background: var(--canvas-2);
            color: var(--muted);
            cursor: not-allowed;
        }

        .empty-state {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 70px 30px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }

        .empty-state i { font-size: 60px; margin-bottom: 20px; opacity: 0.35; color: var(--blue); }
        .empty-state h3 { font-size: 20px; margin-bottom: 10px; color: var(--ink); }
        .empty-state p { font-size: 14px; color: var(--muted); }

        /* ---------- Footer ---------- */
        .footer {
            margin-top: 26px;
            background: var(--surface);
            border-radius: var(--radius-md);
            padding: 22px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }

        .footer-text { font-size: 13px; color: var(--muted); margin: 4px 0; }
        .footer-text a { color: var(--blue); font-weight: 700; }

        /* ---------- Bottom tab bar ---------- */
        .tabbar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 30;
            display: flex;
            justify-content: space-around;
            align-items: center;
            height: var(--tab-h);
            padding-bottom: env(safe-area-inset-bottom);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-top: 1px solid rgba(24, 33, 70, 0.08);
        }

        .tab-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            font-size: 10.5px;
            font-weight: 700;
            color: var(--muted);
            padding: 6px 10px;
            border-radius: 12px;
        }

        .tab-item i { font-size: 18px; }
        .tab-item.active { color: var(--blue); }

        .tab-item.active .tab-dot {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: var(--blue);
            margin-top: -2px;
        }

        /* ---------- Desktop enhancement ---------- */
        @media (min-width: 900px) {
            body { padding-bottom: 40px; }
            .app-shell { padding: 24px 32px 0; }
            .topbar { margin: -24px -32px 24px; padding: 18px 32px; }
            .page-hero { padding: 30px 36px; }
            .stats-row { overflow: visible; flex-wrap: wrap; }
            .stat-chip { flex: 1 1 220px; }
            .exam-meta { grid-template-columns: repeat(4, 1fr); }
            .tabbar { display: none; }
        }

        @media (max-width: 480px) {
            .exam-meta { grid-template-columns: 1fr; }
            .exam-actions { flex-direction: column; }
        }

        /* ── Payment-required notification dialog (Exams access gate) ── */
        .paygate-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(24, 33, 70, 0.55);
            backdrop-filter: blur(3px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .paygate-box {
            width: 100%;
            max-width: 420px;
            background: var(--surface);
            border-radius: 20px;
            padding: 28px 24px 24px;
            box-shadow: 0 20px 50px rgba(24, 33, 70, 0.35);
            text-align: center;
            animation: paygateIn 0.25s ease;
        }
        @keyframes paygateIn {
            from { opacity: 0; transform: translateY(10px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .paygate-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: #fef3c7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #d97706;
        }
        .paygate-title {
            font-family: 'Manrope', sans-serif;
            font-size: 19px;
            font-weight: 800;
            color: var(--ink);
            margin-bottom: 4px;
        }
        .paygate-title-si {
            font-size: 15px;
            font-weight: 700;
            color: var(--ink-soft);
            margin-bottom: 16px;
        }
        .paygate-msg {
            font-size: 14px;
            color: var(--ink-soft);
            line-height: 1.6;
            margin-bottom: 10px;
        }
        .paygate-msg-si {
            font-size: 14px;
            color: var(--ink-soft);
            line-height: 1.7;
            margin-bottom: 14px;
        }
        .paygate-badge {
            display: inline-block;
            background: #fde68a;
            color: #92400e;
            font-weight: 700;
            font-size: 13px;
            padding: 4px 12px;
            border-radius: 8px;
            margin-bottom: 14px;
        }
        .paygate-contact {
            font-size: 12.5px;
            color: var(--muted);
            border-top: 1px solid var(--line);
            padding-top: 12px;
            margin-bottom: 18px;
            line-height: 1.6;
        }
        .paygate-ok-btn {
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 13px;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%);
            cursor: pointer;
        }
        .paygate-ok-btn:active { transform: scale(0.98); }
    </style>
<?php echo brand_head(); ?>
</head>
<body>
    <?php if (!$has_paid_this_month): ?>
    <!-- Payment-required notification dialog: shown instead of the exam list
         when the current month's fee has not been paid. -->
    <div id="paygateOverlay" class="paygate-overlay">
        <div class="paygate-box">
            <div class="paygate-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="paygate-title">Payment Required</div>
            <div class="paygate-title-si">ගෙවීම අවශ්‍යයි</div>

            <div class="paygate-badge">📅 <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?></div>

            <div class="paygate-msg">
                You have not paid the fee for <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?>. Please make your payment to access the exams.
            </div>
            <div class="paygate-msg-si" lang="si">
                ඔබ <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?> මාසයේ ගාස්තුව ගෙවා නොමැත. විභාග වෙත පිවිසීමට කරුණාකර ගාස්තුව ගෙවන්න.
            </div>

            <div class="paygate-contact">
                <i class="fas fa-phone"></i> Please contact the academy to complete your payment.<br>
                ගෙවීම සම්පූර්ණ කිරීමට කරුණාකර ඇකඩමිය අමතන්න.
            </div>

            <button type="button" id="paygateOkBtn" class="paygate-ok-btn">OK</button>
        </div>
    </div>
    <script>
        document.body.style.overflow = 'hidden';
        document.getElementById('paygateOkBtn').addEventListener('click', function () {
            window.location.href = 'exam_dashboard.php';
        });
    </script>
    <?php endif; ?>
    <div class="app-shell">

        <!-- Top bar -->
        <div class="topbar">
            <div class="topbar-id">
                <?php if ($student_image): ?>
                    <img src="<?php echo getStudentImageURL($student_image); ?>" alt="<?php echo htmlspecialchars($student_name); ?>" class="avatar-img">
                <?php else: ?>
                    <div class="avatar-fallback"><i class="fas fa-user"></i></div>
                <?php endif; ?>
                <div class="topbar-text">
                    <div class="greeting-name"><?php echo htmlspecialchars($student_name); ?></div>
                    <div class="greeting-code">ID: <?php echo htmlspecialchars($student_code); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <a href="exam_dashboard.php" class="icon-btn back" title="Back to Dashboard">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
        </div>

        <!-- Page hero -->
        <div class="page-hero">
            <div class="hero-icon"><i class="fas fa-clipboard-list"></i></div>
            <div>
                <h2>My Exams</h2>
                <p>Every paper you're eligible to take, right now</p>
            </div>
        </div>

        <?php if ($pacing_applies): ?>
        <div class="alert">
            <i class="fas fa-calendar-alt"></i>
            <span>
                You joined in <?php echo $student_registration_date->format('F Y'); ?>, so papers are shown starting from that month onward.
            </span>
        </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-row">
            <div class="stat-chip total">
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-number"><?php echo $total_exams; ?></div>
                <div class="stat-label">Total Exams</div>
            </div>
            <div class="stat-chip available">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-number"><?php echo $available_exams; ?></div>
                <div class="stat-label">Available Now</div>
            </div>
            <div class="stat-chip completed">
                <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                <div class="stat-number"><?php echo $completed_exams; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-chip upcoming">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-number"><?php echo $upcoming_exams; ?></div>
                <div class="stat-label">Upcoming</div>
            </div>
        </div>

        <div class="section-label">Available Papers</div>

        <!-- Exam Cards -->
        <?php if (empty($quizzes)): ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-check"></i>
                <h3>No Available Exams</h3>
                <p>You have either completed all available exams or there are no active exams at this time.</p>
            </div>
        <?php else: 
            foreach ($quizzes as $quiz):
                $status = getQuizStatus($quiz);
                $attempts_remaining = $quiz['can_do_paper'] - $quiz['student_attempts'];
                $can_take_exam = isQuizAvailable($quiz) && $attempts_remaining > 0 && $quiz['question_count'] > 0;
        ?>
            <div class="exam-card">
                <div class="exam-header">
                    <h3 class="exam-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                    <span class="status-badge <?php echo $status['status']; ?>">
                        <?php echo $status['text']; ?>
                    </span>
                </div>

                <p class="exam-description"><?php echo htmlspecialchars($quiz['description']); ?></p>

                <!-- Exam Meta Information -->
                <div class="exam-meta">
                    <div class="meta-item">
                        <i class="fas fa-question-circle"></i>
                        <span><strong><?php echo $quiz['question_count']; ?></strong> Questions</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-clock"></i>
                        <span><strong><?php echo $quiz['time_limit']; ?></strong> Minutes</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-certificate"></i>
                        <span>Pass Mark: <strong><?php echo $quiz['passing_score']; ?>%</strong></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-trophy"></i>
                        <span>Best Score: <strong><?php echo $quiz['best_score'] ? number_format($quiz['best_score'], 1) . '%' : 'N/A'; ?></strong></span>
                    </div>
                </div>

                <!-- Attempts Progress -->
                <div class="attempts-progress">
                    <div class="attempts-label">
                        <span>Exam Attempts</span>
                        <span><strong><?php echo $quiz['student_attempts']; ?></strong> / <?php echo $quiz['can_do_paper']; ?> used</span>
                    </div>
                    <div class="progress-bar">
                        <?php 
                        $progress = $quiz['can_do_paper'] > 0 ? ($quiz['student_attempts'] / $quiz['can_do_paper']) * 100 : 0;
                        $progressClass = ($quiz['student_attempts'] >= $quiz['can_do_paper']) ? 'full' : '';
                        ?>
                        <div class="progress-fill <?php echo $progressClass; ?>" style="width: <?php echo $progress; ?>%"></div>
                    </div>
                </div>

                <!-- Exam Dates -->
                <div class="exam-dates">
                    <div class="date-item">
                        <span class="date-label">📅 Available From:</span>
                        <span class="date-value"><?php echo formatDateTime($quiz['valid_from']); ?></span>
                    </div>
                    <div class="date-item">
                        <span class="date-label">⏰ Available Until:</span>
                        <span class="date-value"><?php echo formatDateTime($quiz['valid_to']); ?></span>
                    </div>
                    <?php if ($status['status'] === 'available'): ?>
                    <div class="date-item">
                        <span class="date-label">⏳ Time Remaining:</span>
                        <span class="date-value" style="color: #d6435b;"><?php echo getTimeRemaining($quiz['valid_to']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($quiz['last_attempt_date']): ?>
                <div class="alert">
                    <i class="fas fa-info-circle"></i>
                    <span>Last attempt: <?php echo formatDateTime($quiz['last_attempt_date']); ?></span>
                </div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="exam-actions">
                    <?php if ($can_take_exam): ?>
                        <a href="exam_start.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-play-circle"></i> Start Exam (<?php echo $attempts_remaining; ?> attempt<?php echo $attempts_remaining > 1 ? 's' : ''; ?> left)
                        </a>
                    <?php elseif ($status['status'] === 'upcoming'): ?>
                        <button class="btn" disabled>
                            <i class="fas fa-clock"></i> Starts in <?php echo getTimeUntil($quiz['valid_from']); ?>
                        </button>
                    <?php else: ?>
                        <button class="btn" disabled>
                            <i class="fas fa-ban"></i> Not Available
                        </button>
                    <?php endif; ?>

                    <?php if ($quiz['student_attempts'] > 0): ?>
                        <a href="exam_results.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-chart-bar"></i> View Results
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php 
            endforeach;
        endif; 
        ?>

        <!-- Footer -->
        <div class="footer">
            <?php echo brand_footer_lines(true); ?>
        </div>
    </div>

    <!-- Bottom tab bar -->
    <nav class="tabbar">
        <a href="exam_dashboard.php" class="tab-item">
            <i class="fas fa-house"></i>
            Home
        </a>
        <a href="exam_list.php" class="tab-item active">
            <i class="fas fa-pen-nib"></i>
            Exams
            <span class="tab-dot"></span>
        </a>
        <a href="student_recordings.php" class="tab-item">
            <i class="fas fa-video"></i>
            Recordings
        </a>
        <a href="course_packages.php" class="tab-item">
            <i class="fas fa-box-open"></i>
            Packages
        </a>
        <a href="exam_logout.php" class="tab-item">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>
    </nav>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>