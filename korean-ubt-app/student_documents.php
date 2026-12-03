<?php
session_start();
require_once 'config.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: exams.php');
    exit;
}

$student_id    = $_SESSION['student_id'];
$student_name  = $_SESSION['student_name'];
$student_code  = $_SESSION['student_code'];
$student_image = $_SESSION['student_image'] ?? null;

$conn = getDBConnection();

// Make sure the table exists (in case this page loads before the admin side ever has)
$conn->query("CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Only show documents that are marked active
$sql = "SELECT * FROM documents WHERE is_active = 1 ORDER BY created_at DESC";
$documents = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$total_documents = count($documents);

$conn->close();

function formatFileSizeStudent($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#182146">
    <title>Documents - <?php echo be('site_name'); ?></title>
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
            background: linear-gradient(135deg, var(--ink) 0%, #2a3a75 55%, var(--blue) 100%);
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

        .stats-row { display: flex; gap: 12px; padding: 2px 2px 16px; }
        .stat-chip {
            flex: 0 0 auto; min-width: 132px;
            background: var(--surface); border-radius: var(--radius-md);
            padding: 16px 18px; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
        }
        .stat-chip .stat-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; margin-bottom: 10px;
            background: rgba(47, 93, 227, 0.1); color: var(--blue);
        }
        .stat-number { font-size: 24px; font-weight: 800; font-family: 'Manrope', sans-serif; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 600; }

        .section-label {
            font-size: 13px; font-weight: 700; color: var(--muted);
            letter-spacing: 0.03em; text-transform: uppercase; margin: 22px 4px 12px;
        }

        .doc-list { display: flex; flex-direction: column; gap: 14px; }
        .doc-card {
            background: var(--surface); border-radius: var(--radius-md);
            padding: 18px; box-shadow: var(--shadow-soft); border: 1px solid var(--line);
            display: flex; align-items: center; gap: 16px;
        }
        .doc-card-icon {
            width: 54px; height: 54px; border-radius: 15px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; color: #fff;
            background: linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%);
        }
        .doc-card-body { flex: 1; min-width: 0; }
        .doc-name { font-size: 15.5px; font-weight: 800; margin-bottom: 4px; word-break: break-word; }
        .doc-desc { font-size: 12.5px; color: var(--ink-soft); margin-bottom: 8px; line-height: 1.5; }
        .doc-meta { display: flex; gap: 14px; font-size: 11.5px; color: var(--muted); font-weight: 600; flex-wrap: wrap; }
        .doc-meta span { display: flex; align-items: center; gap: 5px; }

        .doc-actions { display: flex; flex-direction: column; gap: 8px; flex-shrink: 0; }
        .doc-btn {
            display: flex; align-items: center; justify-content: center; gap: 7px;
            font-size: 12.5px; font-weight: 700; padding: 10px 14px;
            border-radius: var(--radius-sm); white-space: nowrap;
        }
        .doc-btn.view { background: linear-gradient(135deg, var(--blue) 0%, var(--blue-dark) 100%); color: #fff; }
        .doc-btn.download { background: var(--canvas-1); color: var(--ink); }
        .doc-btn:active { transform: scale(0.97); }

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
            gap: 4px; font-size: 10px; font-weight: 700; color: var(--muted); position: relative;
        }
        .tab-item i { font-size: 17px; }
        .tab-item.active { color: var(--blue); }
        .tab-item.active .tab-dot {
            position: absolute; top: 6px; width: 4px; height: 4px; border-radius: 50%; background: var(--blue);
        }

        @media (min-width: 900px) {
            .tabbar { display: none; }
            body { padding-bottom: 24px; }
        }

        @media (max-width: 480px) {
            .doc-card { flex-wrap: wrap; }
            .doc-actions { flex-direction: row; width: 100%; }
            .doc-btn { flex: 1; }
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
            <a href="exam_dashboard.php" class="icon-btn" title="Back to Home">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>

        <div class="page-hero">
            <div class="hero-icon"><i class="fas fa-file-pdf"></i></div>
            <div>
                <h2>Documents</h2>
                <p>Notes, papers & resources shared by your academy</p>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-chip">
                <div class="stat-icon"><i class="fas fa-folder-open"></i></div>
                <div class="stat-number"><?php echo $total_documents; ?></div>
                <div class="stat-label">Documents Available</div>
            </div>
        </div>

        <div class="section-label">All Documents</div>

        <?php if (empty($documents)): ?>
            <div class="empty-state">
                <i class="fas fa-file-pdf"></i>
                <h3>No documents yet</h3>
                <p>Check back later — your academy hasn't shared any documents yet.</p>
            </div>
        <?php else: ?>
            <div class="doc-list">
                <?php foreach ($documents as $doc):
                    $file_url = 'uploads/documents/' . rawurlencode($doc['file_name']);
                ?>
                <div class="doc-card">
                    <div class="doc-card-icon"><i class="fas fa-file-pdf"></i></div>
                    <div class="doc-card-body">
                        <div class="doc-name"><?php echo htmlspecialchars($doc['document_name']); ?></div>
                        <?php if (!empty($doc['description'])): ?>
                        <div class="doc-desc"><?php echo htmlspecialchars(mb_substr($doc['description'], 0, 140)) . (mb_strlen($doc['description']) > 140 ? '…' : ''); ?></div>
                        <?php endif; ?>
                        <div class="doc-meta">
                            <span><i class="fas fa-hdd"></i> <?php echo formatFileSizeStudent((int)$doc['file_size']); ?></span>
                            <span><i class="fas fa-calendar"></i> <?php echo formatDate($doc['created_at']); ?></span>
                        </div>
                    </div>
                    <div class="doc-actions">
                        <a href="<?php echo $file_url; ?>" target="_blank" rel="noopener" class="doc-btn view">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a href="<?php echo $file_url; ?>" download="<?php echo htmlspecialchars($doc['original_name']); ?>" class="doc-btn download">
                            <i class="fas fa-download"></i> Download
                        </a>
                    </div>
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
        <a href="student_course_packages.php" class="tab-item">
            <i class="fas fa-box-open"></i>
            Packages
        </a>
        <a href="student_documents.php" class="tab-item active">
            <i class="fas fa-file-pdf"></i>
            Documents
            <span class="tab-dot"></span>
        </a>
        <a href="exam_logout.php" class="tab-item">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>
    </nav>
</body>
</html>
