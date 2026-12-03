<?php
session_start();
require_once 'config.php';
require_once 'batch_helper.php';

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

// ============================================================
// Make sure the tables exist (safe if they already do)
// ============================================================
$conn->query("CREATE TABLE IF NOT EXISTS course_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS course_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    package_id INT NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_date DATE NULL,
    payment_month VARCHAR(20) NOT NULL,
    payment_year INT NOT NULL,
    payment_slip LONGBLOB NULL,
    payment_slip_type VARCHAR(50) NULL,
    notes TEXT NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_student (student_id),
    KEY idx_package (package_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ============================================================
// Current month / year (shown for display purposes only — package
// access itself is LIFETIME: once a payment exists for a package,
// it stays unlocked forever, no monthly re-payment required)
// ============================================================
$monthNames = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
$current_month_name = $monthNames[(int)date('n')];
$current_year        = (int)date('Y');

// ============================================================
// All active packages, with paper/recording counts + names
// ============================================================
$sql = "SELECT cp.*, 
        (SELECT COUNT(*) FROM course_package_papers WHERE package_id = cp.id) AS paper_count,
        (SELECT COUNT(*) FROM course_package_recordings WHERE package_id = cp.id) AS recording_count,
        (SELECT GROUP_CONCAT(q.title SEPARATOR ', ')
            FROM course_package_papers cpp
            JOIN quizzes q ON cpp.paper_id = q.id
            WHERE cpp.package_id = cp.id) AS paper_names,
        (SELECT GROUP_CONCAT(r.recording_name SEPARATOR ', ')
            FROM course_package_recordings cpr
            JOIN recordings r ON cpr.recording_id = r.id
            WHERE cpr.package_id = cp.id) AS recording_names
        FROM course_packages cp
        WHERE cp.is_active = 1
        AND (
            " . batchFilterSql('package', 'cp.id', getStudentBatchId($conn, (int)$student_id)) . "
            OR EXISTS (SELECT 1 FROM course_payments pay WHERE pay.package_id = cp.id AND pay.student_id = " . (int)$student_id . ")
        )
        ORDER BY cp.created_at DESC";
$packages = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// ============================================================
// Which packages has this student EVER paid for? (lifetime access
// — once paid, the package stays unlocked, no monthly re-check)
// ============================================================
$paid_package_ids = [];
$pay_stmt = $conn->prepare(
    "SELECT package_id, MIN(payment_date) AS first_payment_date, SUM(payment_amount) AS total_paid
       FROM course_payments
      WHERE student_id = ?
      GROUP BY package_id"
);
$pay_stmt->bind_param("i", $student_id);
$pay_stmt->execute();
$pay_result = $pay_stmt->get_result();
while ($row = $pay_result->fetch_assoc()) {
    $paid_package_ids[(int)$row['package_id']] = $row;
}
$pay_stmt->close();

$total_packages  = count($packages);
$unlocked_count  = 0;
foreach ($packages as $pkg) {
    if (isset($paid_package_ids[(int)$pkg['id']])) {
        $unlocked_count++;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title>Course Packages - <?php echo be('site_name'); ?></title>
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

        /* ---------- Top bar ---------- */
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
            width: 44px; height: 44px; border-radius: 14px;
            object-fit: cover; flex-shrink: 0;
        }

        .avatar-fallback {
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, var(--teal) 0%, var(--teal-dark) 100%);
            color: #fff; font-size: 17px;
        }

        .topbar-text { min-width: 0; }
        .topbar-text .greeting-name {
            font-size: 14.5px; font-weight: 700; color: var(--ink);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .topbar-text .greeting-code { font-size: 12px; color: var(--muted); font-weight: 600; }

        .icon-btn {
            width: 42px; height: 42px; border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; border: 1px solid var(--line);
            background: var(--surface); color: var(--ink-soft);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            flex-shrink: 0;
        }
        .icon-btn:active { transform: scale(0.94); }

        /* ---------- Page hero ---------- */
        .page-hero {
            border-radius: var(--radius-lg);
            padding: 26px 24px;
            margin-bottom: 18px;
            display: flex; align-items: center; gap: 16px;
            background: linear-gradient(135deg, var(--teal) 0%, var(--teal-dark) 100%);
            color: #fff;
            box-shadow: var(--shadow);
            position: relative; overflow: hidden;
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
            background: #fff3e0; color: #a8621a;
            border-radius: var(--radius-sm);
            padding: 12px 14px; font-size: 12.5px; font-weight: 600;
            margin-bottom: 16px;
        }
        .alert i { font-size: 15px; flex-shrink: 0; }

        /* ---------- Stats ---------- */
        .stats-row { display: flex; gap: 12px; margin-bottom: 6px; }
        .stat-chip {
            flex: 1;
            background: var(--surface);
            border-radius: var(--radius-md);
            padding: 16px 18px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }
        .stat-chip .stat-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; margin-bottom: 10px;
        }
        .stat-chip.total .stat-icon { background: rgba(47, 93, 227, 0.1); color: var(--blue); }
        .stat-chip.unlocked .stat-icon { background: rgba(23, 163, 152, 0.12); color: var(--teal); }
        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; line-height: 1; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        .section-label {
            font-size: 13px; font-weight: 700; color: var(--muted);
            letter-spacing: 0.03em; text-transform: uppercase;
            margin: 22px 4px 12px;
        }

        /* ---------- Package cards ---------- */
        .pkg-list { display: flex; flex-direction: column; gap: 16px; }

        .pkg-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
            position: relative;
            overflow: hidden;
        }

        .pkg-card.locked { opacity: 0.92; }

        .pkg-card-top { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 10px; }

        .pkg-icon {
            width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: #fff;
            background: linear-gradient(135deg, var(--violet) 0%, var(--violet-dark) 100%);
        }
        .pkg-card.locked .pkg-icon {
            background: linear-gradient(135deg, #b7bdd6 0%, #9aa1c2 100%);
        }

        .pkg-name { font-size: 16.5px; font-weight: 800; color: var(--ink); margin-bottom: 2px; }
        .pkg-desc { font-size: 12.5px; color: var(--muted); line-height: 1.4; }

        .pkg-price {
            font-size: 15px; font-weight: 800; color: var(--ink);
            white-space: nowrap; flex-shrink: 0; text-align: right;
        }
        .pkg-price small { display: block; font-size: 10.5px; font-weight: 600; color: var(--muted); }

        .pkg-meta {
            display: flex; gap: 8px; flex-wrap: wrap;
            margin: 12px 0;
        }

        .pkg-tag {
            display: inline-flex; align-items: center; gap: 6px;
            background: var(--canvas-1); color: var(--ink-soft);
            font-size: 11.5px; font-weight: 700;
            padding: 6px 10px; border-radius: 999px;
        }
        .pkg-tag i { font-size: 11px; }

        .pkg-included {
            font-size: 12px; color: var(--muted);
            margin-bottom: 14px; line-height: 1.5;
        }
        .pkg-included strong { color: var(--ink-soft); }

        .pkg-status {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 11.5px; font-weight: 800;
            letter-spacing: 0.02em; text-transform: uppercase;
            padding: 5px 11px; border-radius: 999px;
            margin-bottom: 14px;
        }
        .pkg-status.paid { background: rgba(23, 163, 152, 0.12); color: var(--teal-dark); }
        .pkg-status.locked { background: rgba(239, 92, 116, 0.12); color: var(--red-dark); }

        .pkg-actions { display: flex; gap: 10px; }

        .pkg-btn {
            flex: 1;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 13.5px; font-weight: 700;
            padding: 13px 14px; border-radius: var(--radius-sm);
            transition: transform 0.15s ease;
        }
        .pkg-btn:active { transform: scale(0.97); }

        .pkg-btn.papers { background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%); color: #fff; }
        .pkg-btn.recordings { background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%); color: #fff; }

        .pkg-btn.disabled {
            background: var(--canvas-1); color: var(--muted);
            cursor: not-allowed; pointer-events: none;
        }

        .pkg-locked-note {
            display: flex; align-items: center; gap: 10px;
            background: var(--canvas-1);
            border-radius: var(--radius-sm);
            padding: 12px 14px;
            font-size: 12px; color: var(--ink-soft); font-weight: 600;
        }
        .pkg-locked-note i { color: var(--red); font-size: 15px; }

        .lock-ribbon {
            position: absolute; top: 14px; right: -34px;
            background: var(--red);
            color: #fff; font-size: 10.5px; font-weight: 800;
            letter-spacing: 0.03em; text-transform: uppercase;
            padding: 4px 40px; transform: rotate(35deg);
            box-shadow: 0 2px 8px rgba(239, 92, 116, 0.35);
        }

        .empty-state {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 40px 24px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--line);
        }
        .empty-state i { font-size: 34px; color: var(--muted); margin-bottom: 12px; }
        .empty-state h3 { font-size: 16px; margin-bottom: 6px; }
        .empty-state p { font-size: 13px; color: var(--muted); }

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
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 30;
            height: var(--tab-h);
            padding-bottom: env(safe-area-inset-bottom);
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-top: 1px solid rgba(24, 33, 70, 0.06);
            display: flex; align-items: stretch; justify-content: space-around;
            box-shadow: 0 -4px 20px rgba(24, 33, 70, 0.06);
        }

        .tab-item {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 4px;
            font-size: 10.5px; font-weight: 700; color: var(--muted);
            position: relative;
        }
        .tab-item i { font-size: 18px; }
        .tab-item.active { color: var(--teal-dark); }
        .tab-item.active .tab-dot {
            position: absolute; top: 6px; width: 4px; height: 4px;
            border-radius: 50%; background: var(--teal-dark);
        }

        @media (min-width: 720px) {
            .stats-row { max-width: 420px; }
            .pkg-actions { max-width: 420px; }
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
            <div class="hero-icon"><i class="fas fa-box-open"></i></div>
            <div>
                <h2>Course Packages</h2>
                <p>Papers &amp; recordings bundled together — unlocked once paid</p>
            </div>
        </div>

        <?php if ($total_packages > 0): ?>
        <div class="alert" style="background:#eef1fb; color:var(--ink-soft);">
            <i class="fas fa-infinity"></i>
            <span>Once you pay for a package, it's unlocked for good — no monthly re-payment needed.</span>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-chip total">
                <div class="stat-icon"><i class="fas fa-box-open"></i></div>
                <div class="stat-number"><?php echo $total_packages; ?></div>
                <div class="stat-label">Total Packages</div>
            </div>
            <div class="stat-chip unlocked">
                <div class="stat-icon"><i class="fas fa-unlock"></i></div>
                <div class="stat-number"><?php echo $unlocked_count; ?></div>
                <div class="stat-label">Unlocked</div>
            </div>
        </div>

        <div class="section-label">All Packages</div>

        <?php if (empty($packages)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>No packages available yet</h3>
                <p>Check back later — your teacher hasn't published any course packages.</p>
            </div>
        <?php else: ?>
            <div class="pkg-list">
                <?php foreach ($packages as $pkg):
                    $is_paid = isset($paid_package_ids[(int)$pkg['id']]);
                    $has_papers = (int)$pkg['paper_count'] > 0;
                    $has_recordings = (int)$pkg['recording_count'] > 0;
                ?>
                <div class="pkg-card <?php echo $is_paid ? '' : 'locked'; ?>">
                    <?php if (!$is_paid): ?><div class="lock-ribbon">Locked</div><?php endif; ?>

                    <div class="pkg-card-top">
                        <div style="display:flex; gap:12px; min-width:0;">
                            <div class="pkg-icon"><i class="fas fa-<?php echo $is_paid ? 'unlock' : 'lock'; ?>"></i></div>
                            <div style="min-width:0;">
                                <div class="pkg-name"><?php echo htmlspecialchars($pkg['package_name']); ?></div>
                                <?php if (!empty($pkg['description'])): ?>
                                    <div class="pkg-desc"><?php echo htmlspecialchars($pkg['description']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="pkg-price">
                            Rs. <?php echo number_format((float)$pkg['price'], 2); ?>
                            <small>per month</small>
                        </div>
                    </div>

                    <div class="pkg-meta">
                        <span class="pkg-tag"><i class="fas fa-pen-nib"></i> <?php echo (int)$pkg['paper_count']; ?> Paper<?php echo (int)$pkg['paper_count'] === 1 ? '' : 's'; ?></span>
                        <span class="pkg-tag"><i class="fas fa-video"></i> <?php echo (int)$pkg['recording_count']; ?> Recording<?php echo (int)$pkg['recording_count'] === 1 ? '' : 's'; ?></span>
                    </div>

                    <?php if ($has_papers || $has_recordings): ?>
                        <div class="pkg-included">
                            <?php if ($has_papers): ?><strong>Papers:</strong> <?php echo htmlspecialchars($pkg['paper_names']); ?><br><?php endif; ?>
                            <?php if ($has_recordings): ?><strong>Recordings:</strong> <?php echo htmlspecialchars($pkg['recording_names']); ?><?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_paid): ?>
                        <div class="pkg-status paid"><i class="fas fa-check-circle"></i> Paid — Lifetime Access</div>
                        <div class="pkg-actions">
                            <?php if ($has_papers): ?>
                                <a href="package_papers.php?package_id=<?php echo (int)$pkg['id']; ?>" class="pkg-btn papers">
                                    <i class="fas fa-pen-nib"></i> Do Paper
                                </a>
                            <?php else: ?>
                                <span class="pkg-btn disabled"><i class="fas fa-pen-nib"></i> No Papers</span>
                            <?php endif; ?>

                            <?php if ($has_recordings): ?>
                                <a href="package_recordings.php?package_id=<?php echo (int)$pkg['id']; ?>" class="pkg-btn recordings">
                                    <i class="fas fa-video"></i> View Recordings
                                </a>
                            <?php else: ?>
                                <span class="pkg-btn disabled"><i class="fas fa-video"></i> No Recordings</span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="pkg-status locked"><i class="fas fa-lock"></i> Not Paid Yet</div>
                        <div class="pkg-locked-note">
                            <i class="fas fa-info-circle"></i>
                            <span>Pay for this package once to unlock its papers and recordings for good. Contact your academy to make a payment.</span>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <?php echo brand_footer_lines(true); ?>
        </div>
    </div>

    <!-- Bottom tab bar: mobile app navigation -->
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