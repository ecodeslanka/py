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

// Student's batch — they only see recordings assigned to this batch
$student_batch_id = getStudentBatchId($conn, (int)$student_id);

// -----------------------------------------------------------------------
// Payment access gate (moved here from login): a student can now log in
// regardless of monthly payment status, but accessing the Recordings page
// itself still requires the current month's fee to be paid. If it isn't,
// we show a blocking "not paid" notification dialog (English + Sinhala)
// with an OK button instead of the recordings list.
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

// Encryption functions (must match admin side)
function decryptYouTubeLink($encrypted_url) {
    $encryption_key = 'YourSecretKey123!@#'; // Must match admin encryption key
    list($encrypted_data, $iv) = explode('::', base64_decode($encrypted_url), 2);
    return openssl_decrypt($encrypted_data, 'aes-256-cbc', $encryption_key, 0, $iv);
}

// Get filter category
$filter_category = isset($_GET['category']) ? $_GET['category'] : 'all';

// Check the "Show This Month Only" setting from LMS Configuration
$show_current_month_only = getConfigValue('show_current_month_only', 0);

// Determine the student's registration date, used for month-based pacing
// of recordings. This is fetched unconditionally — pacing is driven purely
// by the registration-date cutoff below, not by the LMS "Show This Month
// Only" toggle.
$student_registration_date = null;  // actual DateTime of registration
$registered_month_start = null;     // e.g. '2026-07-01 00:00:00'
$registered_month_label = '';       // e.g. 'July 2026'

$reg_stmt = $conn->prepare("SELECT created_at FROM students WHERE id = ? LIMIT 1");
if ($reg_stmt) {
    $reg_stmt->bind_param("i", $student_id);
    $reg_stmt->execute();
    $reg_result = $reg_stmt->get_result();
    $reg_row = $reg_result->fetch_assoc();
    $reg_stmt->close();

    if ($reg_row && !empty($reg_row['created_at'])) {
        $student_registration_date = new DateTime($reg_row['created_at']);
        $registered_month_start = date('Y-m-01 00:00:00', strtotime($reg_row['created_at']));
        $registered_month_label = date('F Y', strtotime($reg_row['created_at']));
    }
}

// -----------------------------------------------------------------------
// Month-based pacing rule (simplified):
//   - Students who registered BEFORE July 2026 are exempt entirely and
//     always see every recording, regardless of date.
//   - Students who registered FROM July 2026 onward only see recordings
//     created from their registration month onward. Recordings created
//     before their registration month are NOT shown (no catch-up).
//   - This is a one-time cutoff, not a rolling "current month only" view:
//     once a recording unlocks (its month >= their registration month) it
//     stays visible as later months pass. Nothing is hidden again later.
// -----------------------------------------------------------------------
$pacing_rollout_date = new DateTime('2026-07-01 00:00:00');
$pacing_applies = ($student_registration_date !== null && $student_registration_date >= $pacing_rollout_date);

// Get all ACTIVE categories (only categories that have active recordings)
$categories_sql = "SELECT DISTINCT rc.id, rc.category_name 
                   FROM recording_categories rc
                   INNER JOIN recordings r ON r.category_id = rc.id
                   WHERE r.is_active = 1
                   AND " . batchFilterSql('recording', 'r.id', $student_batch_id) . "
                   ORDER BY rc.category_name ASC";
$categories_result = $conn->query($categories_sql);
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Get all ACTIVE recordings with category filter
$sql = "SELECT r.*, rc.category_name 
        FROM recordings r 
        LEFT JOIN recording_categories rc ON r.category_id = rc.id
        WHERE r.is_active = 1
        AND " . batchFilterSql('recording', 'r.id', $student_batch_id);

if ($filter_category !== 'all') {
    if ($filter_category === 'uncategorized') {
        $sql .= " AND r.category_id IS NULL";
    } else {
        $sql .= " AND r.category_id = " . intval($filter_category);
    }
}

$sql .= " ORDER BY r.created_at DESC";

$result = $conn->query($sql);
$all_recordings = $result->fetch_all(MYSQLI_ASSOC);

// Apply the registration-month cutoff described above.
$registered_month_key = $registered_month_start ? date('Y-m', strtotime($registered_month_start)) : null;

$recordings = [];
foreach ($all_recordings as $recording) {
    if ($pacing_applies) {
        $recording_month_key = date('Y-m', strtotime($recording['created_at']));

        if ($recording_month_key < $registered_month_key) {
            continue; // recorded before the student joined - not shown
        }
        // else: recording is from the student's registration month or later -> show it
    }
    $recordings[] = $recording;
}

$total_recordings = count($recordings);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title>Recordings - <?php echo be('site_name'); ?></title>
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
            max-width: 1280px;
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

        .topbar-id { display: flex; align-items: center; gap: 12px; min-width: 0; }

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

        .topbar-text .greeting-code { font-size: 12px; color: var(--muted); font-weight: 600; }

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
            color: var(--gold-dark);
            transition: transform 0.15s ease;
        }

        .icon-btn:active { transform: scale(0.94); }

        /* ---------- Page hero ---------- */
        .page-hero {
            border-radius: var(--radius-lg);
            padding: 24px 26px;
            margin-bottom: 18px;
            background: linear-gradient(135deg, #7a5410 0%, var(--gold-dark) 55%, var(--gold) 100%);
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
            background: rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .page-hero h2 { font-size: 21px; font-weight: 800; margin-bottom: 4px; }
        .page-hero p { font-size: 13px; color: rgba(255, 255, 255, 0.88); }

        /* ---------- Alert / notice ---------- */
        .alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 18px;
            font-size: 13.5px;
            font-weight: 500;
            background: #fdf6e8;
            color: #8a5c10;
            border: 1px solid #f2dfb2;
        }

        .alert i { font-size: 15px; color: var(--gold-dark); }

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
            min-width: 140px;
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
            background: rgba(227, 167, 46, 0.14);
            color: var(--gold-dark);
        }

        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; line-height: 1; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        /* ---------- Filter pills ---------- */
        .section-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin: 6px 4px 12px;
        }

        .filter-row {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 2px 2px 18px;
            scrollbar-width: none;
        }

        .filter-row::-webkit-scrollbar { display: none; }

        .filter-pill {
            flex: 0 0 auto;
            padding: 10px 18px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            background: var(--surface);
            color: var(--ink-soft);
            border: 1px solid var(--line);
            transition: all 0.15s ease;
        }

        .filter-pill.active {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: #fff;
            border-color: transparent;
            box-shadow: 0 6px 16px rgba(227, 167, 46, 0.35);
        }

        /* ---------- Recordings grid ---------- */
        .recordings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .recording-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .recording-card:hover { box-shadow: var(--shadow); transform: translateY(-3px); }

        .recording-thumbnail {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%;
            overflow: hidden;
            background: #0d1330;
        }

        .recording-thumbnail img {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            object-fit: cover;
        }

        .play-overlay {
            position: absolute;
            inset: 0;
            background: rgba(24, 33, 70, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.25s ease;
        }

        .recording-card:hover .play-overlay { opacity: 1; }
        .play-overlay i { font-size: 54px; color: #fff; }

        .category-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            background: rgba(24, 33, 70, 0.72);
            backdrop-filter: blur(6px);
            color: #fff;
            padding: 6px 13px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .recording-content {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .recording-content h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .recording-description {
            color: var(--ink-soft);
            font-size: 13px;
            margin-bottom: 14px;
            line-height: 1.6;
            flex: 1;
        }

        .recording-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 0;
            border-top: 1px solid var(--line);
            margin-bottom: 14px;
            font-size: 12.5px;
            color: var(--muted);
            font-weight: 600;
        }

        .recording-meta i { color: var(--gold-dark); }

        .watch-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 14.5px;
            font-weight: 700;
            transition: transform 0.15s ease;
        }

        .watch-btn:active { transform: scale(0.98); }

        .empty-state {
            grid-column: 1 / -1;
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 60px 30px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }

        .empty-state i { font-size: 56px; color: var(--gold-dark); margin-bottom: 18px; opacity: 0.4; }
        .empty-state h3 { font-size: 19px; color: var(--ink); margin-bottom: 8px; }
        .empty-state p { color: var(--muted); font-size: 13.5px; }

        /* ---------- Footer ---------- */
        .footer {
            margin-top: 24px;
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
            left: 0; right: 0; bottom: 0;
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
        .tab-item.active { color: var(--gold-dark); }

        .tab-item.active .tab-dot {
            width: 4px; height: 4px;
            border-radius: 50%;
            background: var(--gold-dark);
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
            .tabbar { display: none; }
        }

        /* ── Payment-required notification dialog (Recordings access gate) ── */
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
    <!-- Payment-required notification dialog: shown instead of the
         recordings list when the current month's fee has not been paid. -->
    <div id="paygateOverlay" class="paygate-overlay">
        <div class="paygate-box">
            <div class="paygate-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="paygate-title">Payment Required</div>
            <div class="paygate-title-si">ගෙවීම අවශ්‍යයි</div>

            <div class="paygate-badge">📅 <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?></div>

            <div class="paygate-msg">
                You have not paid the fee for <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?>. Please make your payment to access the recordings.
            </div>
            <div class="paygate-msg-si" lang="si">
                ඔබ <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?> මාසයේ ගාස්තුව ගෙවා නොමැත. පටිගත කිරීම් (recordings) වෙත පිවිසීමට කරුණාකර ගාස්තුව ගෙවන්න.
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
            <a href="exam_dashboard.php" class="icon-btn" title="Back to Dashboard">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>

        <!-- Page hero -->
        <div class="page-hero">
            <div class="hero-icon"><i class="fas fa-video"></i></div>
            <div>
                <h2>Class Recordings</h2>
                <p>Watch recorded classes and tutorials anytime</p>
            </div>
        </div>

        <?php if ($pacing_applies): ?>
        <div class="alert">
            <i class="fas fa-calendar-alt"></i>
            <span>
                You joined in <?php echo htmlspecialchars($registered_month_label); ?>, so recordings are shown starting from that month onward.
            </span>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-chip">
                <div class="stat-icon"><i class="fas fa-video"></i></div>
                <div class="stat-number"><?php echo $total_recordings; ?></div>
                <div class="stat-label">Recordings Available</div>
            </div>
            <div class="stat-chip">
                <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
                <div class="stat-number"><?php echo count($categories); ?></div>
                <div class="stat-label">Categories</div>
            </div>
        </div>

        <!-- Filter pills -->
        <div class="section-label">Filter by Category</div>
        <div class="filter-row">
            <a href="?category=all" class="filter-pill <?php echo $filter_category === 'all' ? 'active' : ''; ?>">All</a>
            <?php foreach ($categories as $cat): ?>
                <a href="?category=<?php echo $cat['id']; ?>" class="filter-pill <?php echo $filter_category == $cat['id'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                </a>
            <?php endforeach; ?>
            <a href="?category=uncategorized" class="filter-pill <?php echo $filter_category === 'uncategorized' ? 'active' : ''; ?>">Uncategorized</a>
        </div>

        <!-- Recordings Grid -->
        <div class="recordings-grid">
            <?php if (empty($recordings)): ?>
                <div class="empty-state">
                    <i class="fas fa-video"></i>
                    <h3>No Recordings Available</h3>
                    <p><?php echo $pacing_applies ? 'There are no recordings from ' . htmlspecialchars($registered_month_label) . ' onward yet. Please check back later!' : 'There are no recordings available at the moment. Please check back later!'; ?></p>
                </div>
            <?php else: ?>
                <?php foreach($recordings as $recording): ?>
                <?php 
                    // Decrypt YouTube link
                    $decrypted_link = decryptYouTubeLink($recording['youtube_link']);
                    
                    // Extract YouTube video ID - Updated regex to handle live videos and various formats
                    $video_id = null;
                    
                    // Handle youtube.com/live/ format
                    if (preg_match('/youtube\.com\/live\/([^"&?\/\s]{11})/i', $decrypted_link, $matches)) {
                        $video_id = $matches[1];
                    }
                    // Handle standard formats
                    elseif (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $decrypted_link, $matches)) {
                        $video_id = $matches[1];
                    }
                    
                    $thumbnail = $video_id ? "https://img.youtube.com/vi/{$video_id}/maxresdefault.jpg" : "https://via.placeholder.com/400x225?text=No+Thumbnail";
                    
                    // Encode recording ID for secure viewing
                    $encoded_id = base64_encode($recording['id']);
                ?>
                <div class="recording-card">
                    <div class="recording-thumbnail">
                        <img src="<?php echo $thumbnail; ?>" alt="<?php echo htmlspecialchars($recording['recording_name']); ?>" onerror="this.src='https://via.placeholder.com/400x225?text=Video+Thumbnail'">
                        <div class="play-overlay">
                            <i class="fas fa-play-circle"></i>
                        </div>
                        <?php if ($recording['category_name']): ?>
                            <span class="category-badge">
                                <i class="fas fa-folder"></i> <?php echo htmlspecialchars($recording['category_name']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="recording-content">
                        <h3><?php echo htmlspecialchars($recording['recording_name']); ?></h3>
                        <?php if ($recording['description']): ?>
                            <p class="recording-description"><?php echo htmlspecialchars($recording['description']); ?></p>
                        <?php endif; ?>
                        
                        <div class="recording-meta">
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($recording['created_at'])); ?>
                        </div>
                        
                        <a href="student_video_player.php?id=<?php echo $encoded_id; ?>" class="watch-btn">
                            <i class="fas fa-play"></i> Watch Video
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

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
        <a href="exam_list.php" class="tab-item">
            <i class="fas fa-pen-nib"></i>
            Exams
        </a>
        <a href="student_recordings.php" class="tab-item active">
            <i class="fas fa-video"></i>
            Recordings
            <span class="tab-dot"></span>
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