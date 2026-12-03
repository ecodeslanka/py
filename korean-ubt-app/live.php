<?php
session_start();
require_once 'config.php';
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
// Payment access gate: a student can log in regardless of monthly payment
// status, but accessing the Live Classes page itself still requires the
// current month's fee to be paid. If it isn't, we show a blocking
// "not paid" notification dialog (English + Sinhala) with an OK button
// instead of the live classes list.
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

// Get current month (for the class list filter — independent of the gate above)
$current_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Get all live classes for selected month with active status
$live_classes = [];
if ($has_paid_this_month) {
    $student_batch_id = getStudentBatchId($conn, (int)$student_id);
    $sql = "SELECT * FROM live_classes 
            WHERE class_month = ? 
            AND status = 'active'
            AND " . batchFilterSql('live', 'live_classes.id', $student_batch_id) . "
            ORDER BY class_date ASC, time_from ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $current_month);
    $stmt->execute();
    $result = $stmt->get_result();
    $live_classes = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Enhanced function to extract YouTube video ID from ANY YouTube URL format
function getYouTubeVideoId($url) {
    $patterns = [
        '/(?:youtube\.com\/watch\?v=)([^&\s]+)/',
        '/(?:youtube\.com\/live\/)([^&\s?]+)/',
        '/(?:youtu\.be\/)([^&\s?]+)/',
        '/(?:youtube\.com\/embed\/)([^&\s?]+)/',
        '/(?:youtube\.com\/v\/)([^&\s?]+)/',
        '/(?:youtube\.com\/shorts\/)([^&\s?]+)/',
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
    }
    
    return null;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title>Live Classes - <?php echo be('site_name'); ?></title>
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

        h1, h2, h3, h4 { font-family: 'Manrope', sans-serif; }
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
            color: var(--blue-dark);
            transition: transform 0.15s ease;
        }

        .icon-btn:active { transform: scale(0.94); }

        /* ---------- Page hero ---------- */
        .page-hero {
            border-radius: var(--radius-lg);
            padding: 24px 26px;
            margin-bottom: 18px;
            background: linear-gradient(135deg, #14205e 0%, var(--blue-dark) 55%, var(--blue) 100%);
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
            min-width: 160px;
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
            background: rgba(47, 93, 227, 0.12);
            color: var(--blue-dark);
        }

        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; line-height: 1; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        /* ---------- Section label / month filter ---------- */
        .section-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin: 6px 4px 12px;
        }

        .filter-section {
            display: flex;
            align-items: center;
            gap: 16px;
            background: var(--surface);
            border-radius: var(--radius-md);
            padding: 16px 20px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
            flex-wrap: wrap;
        }

        .filter-section label {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-section label i { color: var(--blue-dark); }

        .filter-select {
            padding: 11px 16px;
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            min-width: 220px;
            cursor: pointer;
            background: #fbfcff;
            color: var(--ink);
            transition: all 0.15s ease;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(47, 93, 227, 0.12);
        }

        /* ---------- Classes grid ---------- */
        .classes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .class-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .class-card:hover { box-shadow: var(--shadow); transform: translateY(-3px); }

        .class-header {
            padding: 20px 22px;
            background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%);
            color: #fff;
        }

        .class-name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 14px;
            font-family: 'Manrope', sans-serif;
        }

        .class-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 12.5px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 7px;
            background: rgba(255, 255, 255, 0.18);
            padding: 6px 11px;
            border-radius: 999px;
            font-weight: 600;
        }

        .class-body {
            padding: 20px 22px 22px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .class-info {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 16px;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            color: var(--ink-soft);
            font-weight: 600;
        }

        .info-row i { width: 20px; color: var(--blue-dark); font-size: 15px; }

        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 700;
        }

        .type-both {
            background: linear-gradient(135deg, #dbeafe 0%, #fde2e6 100%);
            color: var(--ink);
        }

        .type-zoom { background: #e3ebfd; color: var(--blue-dark); }
        .type-youtube { background: #fde2e6; color: var(--red-dark); }

        .join-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: auto;
        }

        .join-btn {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 14.5px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: transform 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            text-decoration: none;
        }

        .join-zoom { background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%); color: #fff; }
        .join-youtube { background: linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%); color: #fff; }

        .join-btn:active { transform: scale(0.98); }

        /* ---------- Empty state ---------- */
        .empty-state {
            grid-column: 1 / -1;
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 60px 30px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }

        .empty-state i { font-size: 56px; color: var(--blue-dark); margin-bottom: 18px; opacity: 0.4; }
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
        .tab-item.active { color: var(--blue-dark); }

        .tab-item.active .tab-dot {
            width: 4px; height: 4px;
            border-radius: 50%;
            background: var(--blue-dark);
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

        /* ── Payment-required notification dialog (Live Classes access gate) ── */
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

        /* ---------- Enhanced YouTube Modal - Side Panel Design ---------- */
        .youtube-modal {
            display: none;
            position: fixed;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            z-index: 10000;
            animation: fadeIn 0.3s ease;
        }

        .youtube-modal.show { display: block; }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }

        @keyframes slideOutRight {
            from { transform: translateX(0); }
            to { transform: translateX(100%); }
        }

        .youtube-side-panel {
            position: fixed;
            top: 0;
            right: 0;
            width: 65%;
            max-width: 900px;
            height: 100%;
            background: #181818;
            box-shadow: -5px 0 30px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            animation: slideInRight 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }

        .youtube-modal.closing .youtube-side-panel {
            animation: slideOutRight 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .youtube-header {
            background: #282828;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #3f3f3f;
            flex-shrink: 0;
            z-index: 10;
        }

        .youtube-title {
            color: #fff;
            font-size: 18px;
            font-weight: 500;
            flex: 1;
            margin-right: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .youtube-title i { color: #ff0000; font-size: 24px; flex-shrink: 0; }

        .youtube-controls { display: flex; gap: 10px; align-items: center; }

        .youtube-btn {
            background: transparent;
            border: none;
            color: #fff;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .youtube-btn:hover { background: rgba(255, 255, 255, 0.1); }
        .youtube-btn:active { background: rgba(255, 255, 255, 0.2); transform: scale(0.95); }

        .youtube-content {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            background: #181818;
            position: relative;
        }

        .youtube-content::-webkit-scrollbar { width: 12px; }
        .youtube-content::-webkit-scrollbar-track { background: #0f0f0f; }
        .youtube-content::-webkit-scrollbar-thumb { background: #3f3f3f; border-radius: 6px; border: 2px solid #0f0f0f; }
        .youtube-content::-webkit-scrollbar-thumb:hover { background: #555; }

        .youtube-video-container { position: sticky; top: 0; z-index: 5; background: #000; }

        .youtube-video-wrapper {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%;
            background: #000;
            overflow: hidden;
        }

        .youtube-video-wrapper iframe {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            border: none;
        }

        .button-blocker-overlay {
            position: absolute;
            top: 0; right: 0;
            width: 250px; height: 80px;
            z-index: 9999;
            pointer-events: auto;
            cursor: default;
            background: transparent;
        }

        .logo-blocker-overlay {
            position: absolute;
            top: 0; left: 0;
            width: 200px; height: 80px;
            z-index: 9999;
            pointer-events: auto;
            cursor: default;
            background: transparent;
        }

        .bottom-blocker-overlay {
            position: absolute;
            bottom: 0; left: 0; right: 60px;
            height: 48px;
            z-index: 9999;
            pointer-events: auto;
            cursor: default;
            background: transparent;
        }

        .center-blocker-overlay {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 300px; height: 80px;
            z-index: 9998;
            pointer-events: auto;
            cursor: default;
            background: transparent;
        }

        .share-blocker-overlay {
            position: absolute;
            bottom: 10px; right: 60px;
            width: 120px; height: 40px;
            z-index: 9999;
            pointer-events: auto;
            cursor: default;
            background: transparent;
        }

        @media (max-width: 768px) {
            .button-blocker-overlay { width: 180px; height: 60px; }
            .logo-blocker-overlay { width: 150px; height: 60px; }
            .bottom-blocker-overlay { right: 50px; height: 44px; }
            .share-blocker-overlay { right: 50px; width: 100px; height: 36px; }
            .center-blocker-overlay { width: 250px; height: 70px; }
        }

        .youtube-loading {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            color: #fff;
            font-size: 48px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: translate(-50%, -50%) rotate(0deg); }
            to { transform: translate(-50%, -50%) rotate(360deg); }
        }

        .youtube-info-section { padding: 25px; background: #181818; }
        .video-details { color: #fff; margin-bottom: 20px; }
        .video-details h3 { font-size: 20px; margin-bottom: 15px; color: #fff; }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            color: #aaa;
            font-size: 14px;
        }

        .detail-item i { color: var(--blue); width: 20px; }

        .notice-box {
            background: #282828;
            border-left: 4px solid var(--blue);
            padding: 20px;
            border-radius: 8px;
            color: #ccc;
            margin-top: 20px;
        }

        .notice-box h4 {
            color: #fff;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notice-box p { font-size: 14px; line-height: 1.6; color: #aaa; }

        /* Responsive - Tablet */
        @media (max-width: 1024px) {
            .youtube-side-panel { width: 75%; max-width: none; }
        }

        /* Responsive - Mobile */
        @media (max-width: 768px) {
            .classes-grid { grid-template-columns: 1fr; gap: 16px; }
            .filter-section { flex-direction: column; align-items: stretch; }
            .filter-select { width: 100%; min-width: unset; }
            .youtube-side-panel { width: 100%; max-width: 100%; }
            .youtube-header { padding: 15px 20px; }
            .youtube-title { font-size: 16px; gap: 10px; }
            .youtube-info-section { padding: 20px; }
            .video-details h3 { font-size: 18px; }
        }

        @media (max-width: 480px) {
            .youtube-header { padding: 12px 15px; }
            .youtube-title { font-size: 14px; }
            .youtube-title i { font-size: 20px; }
            .youtube-btn { width: 38px; height: 38px; font-size: 18px; }
            .youtube-info-section { padding: 15px; }
        }
    </style>
<?php echo brand_head(); ?>
</head>
<body>
    <?php if (!$has_paid_this_month): ?>
    <!-- Payment-required notification dialog: shown instead of the
         live classes list when the current month's fee has not been paid. -->
    <div id="paygateOverlay" class="paygate-overlay">
        <div class="paygate-box">
            <div class="paygate-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="paygate-title">Payment Required</div>
            <div class="paygate-title-si">ගෙවීම අවශ්‍යයි</div>

            <div class="paygate-badge">📅 <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?></div>

            <div class="paygate-msg">
                You have not paid the fee for <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?>. Please make your payment to access the live classes.
            </div>
            <div class="paygate-msg-si" lang="si">
                ඔබ <?php echo htmlspecialchars($gate_current_month_name . ' ' . $gate_current_year); ?> මාසයේ ගාස්තුව ගෙවා නොමැත. සජීවී පන්ති (Live Classes) වෙත පිවිසීමට කරුණාකර ගාස්තුව ගෙවන්න.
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
            <div class="hero-icon"><i class="fas fa-broadcast-tower"></i></div>
            <div>
                <h2>Live Classes</h2>
                <p>Join live sessions and watch class recordings</p>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-chip">
                <div class="stat-icon"><i class="fas fa-broadcast-tower"></i></div>
                <div class="stat-number"><?php echo count($live_classes); ?></div>
                <div class="stat-label">Classes This Month</div>
            </div>
            <div class="stat-chip">
                <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-number" style="font-size:16px;"><?php echo date('F Y', strtotime($current_month . '-01')); ?></div>
                <div class="stat-label">Selected Month</div>
            </div>
        </div>

        <!-- Month Filter -->
        <div class="filter-section">
            <label><i class="fas fa-calendar-alt"></i> Select Month:</label>
            <select class="filter-select" onchange="filterByMonth(this.value)">
                <?php
                $current_year = date('Y');
                for ($m = 1; $m <= 12; $m++) {
                    $month_value = $current_year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
                    $month_name = date('F Y', strtotime($month_value . '-01'));
                    $selected = ($month_value === $current_month) ? 'selected' : '';
                    echo "<option value='{$month_value}' {$selected}>{$month_name}</option>";
                }
                ?>
            </select>
        </div>

        <!-- Classes Grid -->
        <div class="classes-grid">
            <?php if (empty($live_classes)): ?>
                <div class="empty-state">
                    <i class="fas fa-broadcast-tower"></i>
                    <h3>No Live Classes Available</h3>
                    <p>There are no active classes for <?php echo date('F Y', strtotime($current_month . '-01')); ?></p>
                </div>
            <?php else: ?>
                <?php foreach($live_classes as $class): ?>
                <div class="class-card">
                    <div class="class-header">
                        <div class="class-name"><?php echo htmlspecialchars($class['class_name']); ?></div>
                        <div class="class-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('M d, Y', strtotime($class['class_date'])); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo date('h:i A', strtotime($class['time_from'])); ?> - <?php echo date('h:i A', strtotime($class['time_to'])); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-hourglass-half"></i>
                                <?php echo number_format($class['duration_hours'], 2); ?> hrs
                            </div>
                        </div>
                    </div>
                    <div class="class-body">
                        <div class="class-info">
                            <div class="info-row">
                                <i class="fas fa-info-circle"></i>
                                <span>Class Type:
                                    <?php if ($class['class_type'] === 'both'): ?>
                                        <span class="type-badge type-both">
                                            <i class="fas fa-video"></i> <i class="fab fa-youtube"></i> Both
                                        </span>
                                    <?php elseif ($class['class_type'] === 'zoom'): ?>
                                        <span class="type-badge type-zoom">
                                            <i class="fas fa-video"></i> Zoom
                                        </span>
                                    <?php else: ?>
                                        <span class="type-badge type-youtube">
                                            <i class="fab fa-youtube"></i> YouTube Live
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="join-buttons">
                            <?php if (!empty($class['zoom_link'])): ?>
                                <a href="<?php echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="join-btn join-zoom">
                                    <i class="fas fa-video"></i> Join Zoom Meeting
                                </a>
                            <?php endif; ?>

                            <?php if (!empty($class['youtube_link'])): ?>
                                <?php $video_id = getYouTubeVideoId($class['youtube_link']); ?>
                                <button class="join-btn join-youtube"
                                    onclick='openYouTubeVideo(<?php echo json_encode([
                                        "videoId" => $video_id,
                                        "className" => $class['class_name'],
                                        "date" => date('M d, Y', strtotime($class['class_date'])),
                                        "time" => date('h:i A', strtotime($class['time_from'])) . ' - ' . date('h:i A', strtotime($class['time_to'])),
                                        "duration" => number_format($class['duration_hours'], 2) . ' hours'
                                    ]); ?>)'>
                                    <i class="fab fa-youtube"></i> Watch on YouTube
                                </button>
                            <?php endif; ?>
                        </div>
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

    <!-- Enhanced YouTube Modal - Side Panel -->
    <div class="youtube-modal" id="youtubeModal" onclick="closeOnBackdrop(event)">
        <div class="youtube-side-panel">
            <div class="youtube-header">
                <div class="youtube-title">
                    <i class="fab fa-youtube"></i>
                    <span id="youtubeTitle">Live Class</span>
                </div>
                <div class="youtube-controls">
                    <button class="youtube-btn" onclick="closeYouTubeVideo()" title="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <div class="youtube-content">
                <div class="youtube-video-container">
                    <div class="youtube-video-wrapper" id="youtubeWrapper">
                        <div class="youtube-loading">
                            <i class="fas fa-spinner"></i>
                        </div>
                    </div>
                </div>

                <div class="youtube-info-section">
                    <div class="video-details">
                        <h3 id="detailsTitle">Class Details</h3>
                        <div class="detail-item">
                            <i class="fas fa-calendar"></i>
                            <span id="detailsDate">Loading...</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-clock"></i>
                            <span id="detailsTime">Loading...</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-hourglass-half"></i>
                            <span id="detailsDuration">Loading...</span>
                        </div>
                    </div>

                    <div class="notice-box">
                        <h4><i class="fas fa-info-circle"></i> Notice</h4>
                        <p>This video player is for educational purposes only. Please watch the full class to get the best learning experience. If you have any questions, feel free to ask your instructor during office hours.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function filterByMonth(month) {
            window.location.href = '?month=' + month;
        }

        function openYouTubeVideo(classData) {
            const modal = document.getElementById('youtubeModal');
            const wrapper = document.getElementById('youtubeWrapper');
            const title = document.getElementById('youtubeTitle');

            title.textContent = classData.className;

            document.getElementById('detailsTitle').textContent = classData.className;
            document.getElementById('detailsDate').textContent = classData.date;
            document.getElementById('detailsTime').textContent = classData.time;
            document.getElementById('detailsDuration').textContent = classData.duration;

            wrapper.innerHTML = '<div class="youtube-loading"><i class="fas fa-spinner"></i></div>';

            modal.classList.add('show');
            document.body.style.overflow = 'hidden';

            setTimeout(() => {
                const iframe = document.createElement('iframe');
                iframe.src = `https://www.youtube.com/embed/${classData.videoId}?autoplay=1&rel=0&modestbranding=1&fs=1&playsinline=1&controls=1&disablekb=0&iv_load_policy=3&showinfo=0&enablejsapi=1`;
                iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen';
                iframe.allowFullscreen = true;
                iframe.setAttribute('frameborder', '0');
                iframe.id = 'youtubePlayer';

                wrapper.innerHTML = '';
                wrapper.appendChild(iframe);

                createButtonBlocker(wrapper);
            }, 100);
        }

        function createButtonBlocker(wrapper) {
            const topRightBlocker = document.createElement('div');
            topRightBlocker.className = 'button-blocker-overlay';
            addBlockerEvents(topRightBlocker);
            wrapper.appendChild(topRightBlocker);

            const logoBlocker = document.createElement('div');
            logoBlocker.className = 'logo-blocker-overlay';
            addBlockerEvents(logoBlocker);
            wrapper.appendChild(logoBlocker);

            const bottomBlocker = document.createElement('div');
            bottomBlocker.className = 'bottom-blocker-overlay';
            addBlockerEvents(bottomBlocker);
            wrapper.appendChild(bottomBlocker);

            const shareBlocker = document.createElement('div');
            shareBlocker.className = 'share-blocker-overlay';
            addBlockerEvents(shareBlocker);
            wrapper.appendChild(shareBlocker);

            const centerBlocker = document.createElement('div');
            centerBlocker.className = 'center-blocker-overlay';
            addBlockerEvents(centerBlocker);
            wrapper.appendChild(centerBlocker);

            preventYouTubeNavigation();
        }

        function addBlockerEvents(element) {
            element.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }, true);

            element.addEventListener('touchstart', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }, {passive: false, capture: true});

            element.addEventListener('mousedown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }, true);

            element.addEventListener('touchend', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }, {passive: false, capture: true});

            element.addEventListener('pointerdown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }, true);

            element.addEventListener('pointerup', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }, true);

            element.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            }, true);

            element.addEventListener('dragstart', function(e) {
                e.preventDefault();
                return false;
            }, true);
        }

        function preventYouTubeNavigation() {
            window.addEventListener('beforeunload', function(e) {
                console.log('Navigation blocked');
            });

            const iframe = document.getElementById('youtubePlayer');
            if (iframe) {
                iframe.sandbox = 'allow-scripts allow-same-origin allow-presentation';
            }
        }

        function closeYouTubeVideo() {
            const modal = document.getElementById('youtubeModal');
            const wrapper = document.getElementById('youtubeWrapper');

            modal.classList.add('closing');

            setTimeout(() => {
                modal.classList.remove('show', 'closing');
                wrapper.innerHTML = '<div class="youtube-loading"><i class="fas fa-spinner"></i></div>';
                document.body.style.overflow = 'auto';
            }, 300);
        }

        function closeOnBackdrop(e) {
            if (e.target === document.getElementById('youtubeModal')) {
                closeYouTubeVideo();
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('youtubeModal');
                if (modal.classList.contains('show')) {
                    closeYouTubeVideo();
                }
            }
        });

        document.getElementById('youtubeModal').addEventListener('contextmenu', function(e) {
            e.preventDefault();
            return false;
        });

        document.addEventListener('DOMContentLoaded', function() {
            const wrapper = document.getElementById('youtubeWrapper');
            wrapper.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            });
        });
    </script>
</body>
</html>