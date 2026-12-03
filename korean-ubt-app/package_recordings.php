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
// Category filter (mirrors the same "All / Category / Uncategorized"
// pattern used on student_recordings.php, scoped to only the categories
// that actually have recordings inside this package).
// ------------------------------------------------------------
$filter_category = isset($_GET['category']) ? $_GET['category'] : 'all';

$cat_stmt = $conn->prepare(
    "SELECT DISTINCT rc.id, rc.category_name
       FROM recording_categories rc
       INNER JOIN recordings r ON r.category_id = rc.id
       INNER JOIN course_package_recordings cpr ON cpr.recording_id = r.id
      WHERE cpr.package_id = ?
      ORDER BY rc.category_name ASC"
);
$cat_stmt->bind_param("i", $package_id);
$cat_stmt->execute();
$package_categories = $cat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cat_stmt->close();

// Does this package have any recording with no category assigned?
$uncat_stmt = $conn->prepare(
    "SELECT 1
       FROM recordings r
       INNER JOIN course_package_recordings cpr ON cpr.recording_id = r.id
      WHERE cpr.package_id = ? AND r.category_id IS NULL
      LIMIT 1"
);
$uncat_stmt->bind_param("i", $package_id);
$uncat_stmt->execute();
$package_has_uncategorized = ($uncat_stmt->get_result()->num_rows > 0);
$uncat_stmt->close();

// Encryption function (must match admin side)
function decryptYouTubeLink($encrypted_url) {
    $encryption_key = 'YourSecretKey123!@#'; // Must match admin encryption key
    list($encrypted_data, $iv) = explode('::', base64_decode($encrypted_url), 2);
    return openssl_decrypt($encrypted_data, 'aes-256-cbc', $encryption_key, 0, $iv);
}

// ------------------------------------------------------------
// Recordings assigned to this package, correctly categorised: grouped
// by the recording's category (category_name, then newest-first within
// each category) so recordings line up under the category they were
// actually added under.
// ------------------------------------------------------------
$sql = "SELECT r.*, rc.category_name
        FROM recordings r
        LEFT JOIN recording_categories rc ON r.category_id = rc.id
        INNER JOIN course_package_recordings cpr ON cpr.recording_id = r.id
        WHERE cpr.package_id = ?";

if ($filter_category !== 'all') {
    if ($filter_category === 'uncategorized') {
        $sql .= " AND r.category_id IS NULL";
    } else {
        $sql .= " AND r.category_id = " . intval($filter_category);
    }
}

$sql .= " ORDER BY rc.category_name ASC, r.created_at ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $package_id);
$stmt->execute();
$recordings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_recordings = count($recordings);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title><?php echo htmlspecialchars($package_info['package_name']); ?> Recordings - <?php echo be('site_name'); ?></title>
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
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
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
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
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

        .stats-row { display: flex; gap: 12px; margin-bottom: 6px; }
        .stat-chip {
            flex: 1; background: var(--surface); border-radius: var(--radius-md);
            padding: 16px 18px; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .stat-chip .stat-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; margin-bottom: 10px; background: rgba(227, 167, 46, 0.14); color: var(--gold-dark);
        }
        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        .section-label {
            font-size: 13px; font-weight: 700; color: var(--muted);
            letter-spacing: 0.03em; text-transform: uppercase; margin: 22px 4px 12px;
        }

        .filter-row {
            display: flex; gap: 10px; overflow-x: auto; padding: 2px 2px 6px; scrollbar-width: none;
        }
        .filter-row::-webkit-scrollbar { display: none; }
        .filter-pill {
            flex: 0 0 auto; padding: 10px 18px; border-radius: 999px;
            font-size: 13px; font-weight: 700; background: var(--surface);
            color: var(--ink-soft); border: 1px solid var(--line); transition: all 0.15s ease;
        }
        .filter-pill.active {
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
            color: #fff; border-color: transparent; box-shadow: 0 6px 16px rgba(227, 167, 46, 0.35);
        }

        .category-group-label {
            font-size: 13px; font-weight: 800; color: var(--ink);
            margin: 22px 2px 12px; display: flex; align-items: center; gap: 8px;
            grid-column: 1 / -1;
        }
        .category-group-label:first-child { margin-top: 0; }
        .category-group-label i { color: var(--gold-dark); font-size: 12px; }

        .recordings-grid { display: flex; flex-direction: column; gap: 16px; }

        .recording-card {
            background: var(--surface); border-radius: var(--radius-md);
            overflow: hidden; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .recording-thumbnail { position: relative; width: 100%; aspect-ratio: 16/9; background: var(--canvas-1); }
        .recording-thumbnail img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .play-overlay {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            background: rgba(0,0,0,0.15); color: #fff; font-size: 40px;
        }
        .category-badge {
            position: absolute; top: 10px; left: 10px;
            background: rgba(0,0,0,0.6); color: #fff; font-size: 11px; font-weight: 700;
            padding: 5px 10px; border-radius: 999px;
        }
        .recording-content { padding: 16px; }
        .recording-content h3 { font-size: 15.5px; font-weight: 800; margin-bottom: 6px; }
        .recording-description { font-size: 12.5px; color: var(--muted); line-height: 1.5; margin-bottom: 10px; }
        .recording-meta { font-size: 12px; color: var(--muted); margin-bottom: 14px; }
        .recording-meta i { margin-right: 6px; }

        .watch-btn {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 13.5px; font-weight: 700; padding: 12px 14px;
            border-radius: var(--radius-sm); width: 100%;
            background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%); color: #fff;
        }
        .watch-btn:active { transform: scale(0.97); }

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
        .tab-item.active { color: var(--gold-dark); }
        .tab-item.active .tab-dot {
            position: absolute; top: 6px; width: 4px; height: 4px; border-radius: 50%; background: var(--gold-dark);
        }

        @media (min-width: 640px) {
            .recordings-grid { display: grid; grid-template-columns: repeat(2, 1fr); }
        }
        @media (min-width: 900px) {
            .tabbar { display: none; }
            body { padding-bottom: 24px; }
            .recordings-grid { grid-template-columns: repeat(3, 1fr); }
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
            <div class="hero-icon"><i class="fas fa-video"></i></div>
            <div>
                <h2><?php echo htmlspecialchars($package_info['package_name']); ?></h2>
                <p>Recordings included in this package</p>
            </div>
        </div>

        <div class="alert">
            <i class="fas fa-unlock"></i>
            <span>Unlocked — you've paid for this package.</span>
        </div>

        <div class="stats-row">
            <div class="stat-chip">
                <div class="stat-icon"><i class="fas fa-video"></i></div>
                <div class="stat-number"><?php echo $total_recordings; ?></div>
                <div class="stat-label">Recordings Available</div>
            </div>
        </div>

        <div class="section-label">Recordings In This Package</div>

        <?php if (!empty($package_categories) || $package_has_uncategorized): ?>
        <div class="filter-row">
            <a href="?package_id=<?php echo (int)$package_id; ?>&category=all" class="filter-pill <?php echo $filter_category === 'all' ? 'active' : ''; ?>">All</a>
            <?php foreach ($package_categories as $cat): ?>
                <a href="?package_id=<?php echo (int)$package_id; ?>&category=<?php echo $cat['id']; ?>" class="filter-pill <?php echo $filter_category == $cat['id'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                </a>
            <?php endforeach; ?>
            <?php if ($package_has_uncategorized): ?>
                <a href="?package_id=<?php echo (int)$package_id; ?>&category=uncategorized" class="filter-pill <?php echo $filter_category === 'uncategorized' ? 'active' : ''; ?>">Uncategorized</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="recordings-grid">
            <?php if (empty($recordings)): ?>
                <div class="empty-state">
                    <i class="fas fa-video"></i>
                    <h3>No Recordings Available</h3>
                    <p>This package doesn't have any recordings linked to it yet.</p>
                </div>
            <?php else: ?>
                <?php
                    $current_group = null;
                    foreach ($recordings as $recording):
                        $this_group = $recording['category_name'] ? $recording['category_name'] : 'Uncategorized';
                        if ($filter_category === 'all' && $this_group !== $current_group):
                            $current_group = $this_group;
                ?>
                    <div class="category-group-label"><i class="fas fa-folder"></i> <?php echo htmlspecialchars($current_group); ?></div>
                <?php endif; ?>
                <?php
                    $decrypted_link = decryptYouTubeLink($recording['youtube_link']);
                    $video_id = null;

                    if (preg_match('/youtube\.com\/live\/([^"&?\/\s]{11})/i', $decrypted_link, $matches)) {
                        $video_id = $matches[1];
                    } elseif (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $decrypted_link, $matches)) {
                        $video_id = $matches[1];
                    }

                    $thumbnail = $video_id ? "https://img.youtube.com/vi/{$video_id}/maxresdefault.jpg" : "https://via.placeholder.com/400x225?text=No+Thumbnail";
                    $encoded_id = base64_encode($recording['id']);
                ?>
                <div class="recording-card">
                    <div class="recording-thumbnail">
                        <img src="<?php echo $thumbnail; ?>" alt="<?php echo htmlspecialchars($recording['recording_name']); ?>" onerror="this.src='https://via.placeholder.com/400x225?text=Video+Thumbnail'">
                        <div class="play-overlay"><i class="fas fa-play-circle"></i></div>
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