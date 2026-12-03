<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: exams.php');
    exit;
}

$student_id    = $_SESSION['student_id'];
$student_name  = $_SESSION['student_name'];
$student_code  = $_SESSION['student_code'];
$student_image = $_SESSION['student_image'] ?? null;

$conn = getDBConnection();

// ------------------------------------------------------------
// package_id is required
// ------------------------------------------------------------
$package_id = isset($_GET['package_id']) ? intval($_GET['package_id']) : 0;

if ($package_id <= 0) {
    header('Location: student_course_packages.php');
    exit;
}

// ------------------------------------------------------------
// Lifetime access check: any payment ever for this student+package
// ------------------------------------------------------------
$pay_stmt = $conn->prepare(
    "SELECT cp.id, pk.id AS package_id, pk.package_name, pk.description
       FROM course_payments cp
       JOIN course_packages pk ON cp.package_id = pk.id
      WHERE cp.student_id = ? AND cp.package_id = ?
      LIMIT 1"
);
$pay_stmt->bind_param("ii", $student_id, $package_id);
$pay_stmt->execute();
$package_info = $pay_stmt->get_result()->fetch_assoc();
$pay_stmt->close();

// Not paid, or package doesn't exist - bounce back to the packages page.
if (!$package_info) {
    header('Location: student_course_packages.php');
    exit;
}

// ------------------------------------------------------------
// Papers (quizzes) assigned to this package, with attempt info
// ------------------------------------------------------------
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
        INNER JOIN course_package_papers cpp ON cpp.paper_id = q.id
        WHERE cpp.package_id = ? AND q.status = 'active'
        ORDER BY q.valid_from DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sssi", $student_code, $student_code, $student_code, $package_id);
$stmt->execute();
$papers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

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

$total_papers = count($papers);
$available_papers = 0;
$completed_papers = 0;
foreach ($papers as $p) {
    $status = getQuizStatus($p);
    if ($status['status'] === 'available') $available_papers++;
    if ($status['status'] === 'completed') $completed_papers++;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title><?php echo htmlspecialchars($package_info['package_name']); ?> Papers - <?php echo be('site_name'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ink: #182146; --ink-soft: #4b5578; --muted: #8891ab;
            --surface: #ffffff; --canvas-1: #eef1fb; --canvas-2: #e3e8f9;
            --blue: #2f5de3; --blue-dark: #1f45c4;
            --red: #ef5c74; --red-dark: #d6435b;
            --gold: #e3a72e; --gold-dark: #c98d16;
            --teal: #17a398; --teal-dark: #0f857b;
            --line: #e7eaf6;
            --radius-lg: 22px; --radius-md: 16px; --radius-sm: 12px;
            --shadow: 0 10px 30px rgba(24, 33, 70, 0.08);
            --shadow-soft: 0 4px 14px rgba(24, 33, 70, 0.06);
            --tab-h: 76px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: linear-gradient(180deg, var(--canvas-1) 0%, var(--canvas-2) 100%);
            color: var(--ink); min-height: 100vh;
            padding-bottom: calc(var(--tab-h) + 24px + env(safe-area-inset-bottom));
        }
        h1, h2, h3 { font-family: 'Manrope', sans-serif; }
        a { text-decoration: none; color: inherit; }

        .app-shell { max-width: 1240px; margin: 0 auto; padding: 18px 18px 0; }

        .topbar {
            position: sticky; top: 0; z-index: 20;
            display: flex; align-items: center; justify-content: space-between; gap: 14px;
            padding: 14px 18px; margin: -18px -18px 20px;
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(24, 33, 70, 0.06);
        }
        .topbar-id { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .avatar-img, .avatar-fallback { width: 44px; height: 44px; border-radius: 14px; object-fit: cover; flex-shrink: 0; }
        .avatar-fallback {
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%);
            color: #fff; font-size: 17px;
        }
        .topbar-text { min-width: 0; }
        .topbar-text .greeting-name { font-size: 14.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .topbar-text .greeting-code { font-size: 12px; color: var(--muted); font-weight: 600; }
        .icon-btn {
            width: 42px; height: 42px; border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; border: 1px solid var(--line);
            background: var(--surface); color: var(--ink-soft); flex-shrink: 0;
        }
        .icon-btn:active { transform: scale(0.94); }

        .page-hero {
            border-radius: var(--radius-lg); padding: 26px 24px; margin-bottom: 18px;
            display: flex; align-items: center; gap: 16px;
            background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%);
            color: #fff; box-shadow: var(--shadow); position: relative; overflow: hidden;
        }
        .page-hero::after {
            content: ""; position: absolute; right: -40px; top: -40px;
            width: 180px; height: 180px; border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,0.16) 0%, rgba(255,255,255,0) 70%);
        }
        .page-hero .hero-icon {
            width: 52px; height: 52px; border-radius: 15px; flex-shrink: 0;
            background: rgba(255,255,255,0.18);
            display: flex; align-items: center; justify-content: center; font-size: 22px;
        }
        .page-hero h2 { font-size: 21px; font-weight: 800; margin-bottom: 4px; }
        .page-hero p { font-size: 13px; color: rgba(255, 255, 255, 0.88); }

        .alert {
            display: flex; align-items: center; gap: 10px;
            background: #e8f5f0; color: #0f857b;
            border-radius: var(--radius-sm); padding: 12px 14px;
            font-size: 12.5px; font-weight: 600; margin-bottom: 16px;
        }
        .alert i { font-size: 15px; flex-shrink: 0; }

        .stats-row { display: flex; gap: 12px; overflow-x: auto; padding: 2px 2px 16px; scrollbar-width: none; }
        .stats-row::-webkit-scrollbar { display: none; }
        .stat-chip {
            flex: 0 0 auto; min-width: 132px;
            background: var(--surface); border-radius: var(--radius-md);
            padding: 16px 18px; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .stat-chip .stat-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; margin-bottom: 10px;
        }
        .stat-chip.total .stat-icon { background: rgba(47, 93, 227, 0.1); color: var(--blue); }
        .stat-chip.available .stat-icon { background: rgba(23, 163, 152, 0.12); color: var(--teal); }
        .stat-chip.completed .stat-icon { background: rgba(227, 167, 46, 0.14); color: var(--gold-dark); }
        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        .section-label {
            font-size: 13px; font-weight: 700; color: var(--muted);
            letter-spacing: 0.03em; text-transform: uppercase; margin: 22px 4px 12px;
        }

        .paper-list { display: flex; flex-direction: column; gap: 14px; }
        .paper-card {
            background: var(--surface); border-radius: var(--radius-md);
            padding: 18px; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .paper-top { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
        .paper-name { font-size: 15.5px; font-weight: 800; margin-bottom: 4px; }
        .paper-sub { font-size: 12px; color: var(--muted); }
        .status-badge {
            font-size: 10.5px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.02em; padding: 4px 10px; border-radius: 999px; white-space: nowrap; height: fit-content;
        }
        .status-badge.success { background: rgba(23, 163, 152, 0.12); color: var(--teal-dark); }
        .status-badge.info { background: rgba(47, 93, 227, 0.1); color: var(--blue); }
        .status-badge.danger { background: rgba(239, 92, 116, 0.12); color: var(--red-dark); }

        .paper-meta { display: flex; gap: 16px; margin: 10px 0 14px; font-size: 12px; color: var(--ink-soft); }
        .paper-meta span { display: flex; align-items: center; gap: 6px; }

        .paper-btn {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 13.5px; font-weight: 700; padding: 12px 14px;
            border-radius: var(--radius-sm); width: 100%;
            background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%); color: #fff;
        }
        .paper-btn:active { transform: scale(0.97); }
        .paper-btn.disabled { background: var(--canvas-1); color: var(--muted); pointer-events: none; }

        .empty-state {
            background: var(--surface); border-radius: var(--radius-lg);
            padding: 40px 24px; text-align: center; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .empty-state i { font-size: 34px; color: var(--muted); margin-bottom: 12px; }
        .empty-state h3 { font-size: 16px; margin-bottom: 6px; }
        .empty-state p { font-size: 13px; color: var(--muted); }

        .footer {
            margin-top: 26px; background: var(--surface); border-radius: var(--radius-md);
            padding: 22px; text-align: center; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .footer-text { font-size: 13px; color: var(--muted); margin: 4px 0; }
        .footer-text a { color: var(--blue); font-weight: 700; }

        .tabbar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 30;
            height: var(--tab-h); padding-bottom: env(safe-area-inset-bottom);
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border-top: 1px solid rgba(24, 33, 70, 0.06);
            display: flex; align-items: stretch; justify-content: space-around;
            box-shadow: 0 -4px 20px rgba(24, 33, 70, 0.06);
        }
        .tab-item {
            flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 4px; font-size: 10.5px; font-weight: 700; color: var(--muted); position: relative;
        }
        .tab-item i { font-size: 18px; }
        .tab-item.active { color: var(--blue); }
        .tab-item.active .tab-dot {
            position: absolute; top: 6px; width: 4px; height: 4px; border-radius: 50%; background: var(--blue);
        }

        @media (min-width: 900px) {
            .tabbar { display: none; }
            body { padding-bottom: 24px; }
        }
    </style>
<?php echo brand_head(); ?>
</head>
<body>
    <div class="app-shell">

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
            <a href="student_course_packages.php" class="icon-btn" title="Back to Packages">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>

        <div class="page-hero">
            <div class="hero-icon"><i class="fas fa-pen-nib"></i></div>
            <div>
                <h2><?php echo htmlspecialchars($package_info['package_name']); ?></h2>
                <p>Papers included in this package</p>
            </div>
        </div>

        <div class="alert">
            <i class="fas fa-unlock"></i>
            <span>Unlocked — you've paid for this package.</span>
        </div>

        <div class="stats-row">
            <div class="stat-chip total">
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-number"><?php echo $total_papers; ?></div>
                <div class="stat-label">Total Papers</div>
            </div>
            <div class="stat-chip available">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-number"><?php echo $available_papers; ?></div>
                <div class="stat-label">Available Now</div>
            </div>
            <div class="stat-chip completed">
                <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                <div class="stat-number"><?php echo $completed_papers; ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>

        <div class="section-label">Papers In This Package</div>

        <?php if (empty($papers)): ?>
            <div class="empty-state">
                <i class="fas fa-pen-nib"></i>
                <h3>No papers assigned yet</h3>
                <p>This package doesn't have any papers linked to it yet.</p>
            </div>
        <?php else: ?>
            <div class="paper-list">
                <?php foreach ($papers as $paper):
                    $status = getQuizStatus($paper);
                    $can_attempt = ($status['status'] === 'available');
                ?>
                <div class="paper-card">
                    <div class="paper-top">
                        <div>
                            <div class="paper-name"><?php echo htmlspecialchars($paper['title']); ?></div>
                            <div class="paper-sub"><?php echo (int)$paper['question_count']; ?> Questions</div>
                        </div>
                        <span class="status-badge <?php echo $status['color']; ?>"><?php echo $status['text']; ?></span>
                    </div>
                    <div class="paper-meta">
                        <span><i class="fas fa-redo"></i> <?php echo (int)$paper['student_attempts']; ?>/<?php echo (int)$paper['can_do_paper']; ?> attempts</span>
                        <?php if ($paper['best_score'] !== null): ?>
                            <span><i class="fas fa-star"></i> Best: <?php echo htmlspecialchars($paper['best_score']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($can_attempt): ?>
                        <a href="exam_start.php?quiz_id=<?php echo (int)$paper['id']; ?>" class="paper-btn">
                            <i class="fas fa-play"></i> Start Paper
                        </a>
                    <?php else: ?>
                        <span class="paper-btn disabled">
                            <i class="fas fa-<?php echo $status['status'] === 'completed' ? 'check' : 'lock'; ?>"></i> <?php echo $status['text']; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="footer">
            <?php echo brand_footer_lines(true); ?>
        </div>
    </div>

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
        <a href="student_course_packages.php" class="tab-item active">
            <i class="fas fa-box-open"></i>
            Packages
            <span class="tab-dot"></span>
        </a>
        <a href="exam_logout.php" class="tab-item">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>
    </nav>
</body>
</html>
