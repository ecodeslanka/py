<?php
session_start();
require_once 'config.php';
require_once 'batch_helper.php';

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

// Exam statistics for this student's batch
$sql = "SELECT
        COUNT(*) as total_exams,
        SUM(CASE WHEN status = 'active' AND NOW() BETWEEN valid_from AND valid_to THEN 1 ELSE 0 END) as available_exams
        FROM quizzes
        WHERE " . batchFilterSql('paper', 'quizzes.id', getStudentBatchId($conn, (int)$student_id));
$result = $conn->query($sql);
$exam_stats = $result->fetch_assoc();

// Completed exams
$stmt = $conn->prepare("SELECT COUNT(DISTINCT quiz_id) as completed_exams FROM quiz_attempts WHERE student_code = ?");
$stmt->bind_param("s", $student_code);
$stmt->execute();
$completed_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

$first_name = trim(explode(' ', trim($student_name))[0] ?? $student_name);
$papers_url = brand('papers_url');

$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$nav = [
    ['exam_dashboard.php',            'fa-house',            'Home'],
    ['exam_list.php',                 'fa-pen-nib',          'Exams'],
    ['student_recordings.php',        'fa-circle-play',      'Recordings'],
    ['live.php',                      'fa-tower-broadcast',  'Live Classes'],
    ['student_course_packages.php',   'fa-box-open',         'Packages'],
    ['student_documents.php',         'fa-file-lines',       'Documents'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php echo brand_student_head('Home'); ?>
</head>
<body>
<div class="app">

    <!-- Desktop sidebar -->
    <aside class="side on-dark">
        <?php echo brand_mark(); ?>
        <nav aria-label="Main">
            <?php foreach ($nav as $i => $n): ?>
            <a href="<?php echo $n[0]; ?>" class="<?php echo $i === 0 ? 'active' : ''; ?>"><i class="fa-solid <?php echo $n[1]; ?>"></i> <?php echo $n[2]; ?></a>
            <?php endforeach; ?>
            <?php if ($papers_url !== ''): ?>
            <a href="<?php echo htmlspecialchars($papers_url); ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf"></i> Papers</a>
            <?php endif; ?>
            <a href="exam_logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
        </nav>
        <div class="side-foot">
            <p>Need help with the app?</p>
            <?php if (brand('contact_phone') !== ''): ?><b><?php echo be('contact_phone'); ?></b><div style="height:10px"></div><?php endif; ?>
            <?php echo brand_social_links(); ?>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <?php echo brand_mark(); ?>
            <div class="page-hello">
                <h1><?php echo $greet; ?>, <?php echo htmlspecialchars($first_name); ?> 👋</h1>
                <p><?php echo date('l, d F Y'); ?></p>
            </div>
            <div class="top-actions">
                <?php if ($papers_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($papers_url); ?>" class="icon-btn" target="_blank" rel="noopener" title="Papers" aria-label="Papers"><i class="fa-solid fa-file-pdf"></i></a>
                <?php endif; ?>
                <a href="exam_logout.php" class="icon-btn danger" title="Logout" aria-label="Logout"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
            </div>
        </header>

        <div class="wrap">
            <div class="dash-grid">
                <div>
                    <!-- Welcome card -->
                    <section class="welcome">
                        <div class="w-copy">
                            <div class="w-eyebrow">환영합니다 · Welcome</div>
                            <h2>안녕하세요!</h2>
                            <div class="w-name"><?php echo htmlspecialchars($student_name); ?></div>
                            <p class="w-msg"><?php echo be('welcome_text'); ?></p>
                            <span class="w-id">
                                <?php if ($student_image): ?>
                                <img src="<?php echo htmlspecialchars(getStudentImageURL($student_image)); ?>" alt="" style="width:20px;height:20px;border-radius:50%;object-fit:cover">
                                <?php else: ?><i class="fa-regular fa-id-card"></i><?php endif; ?>
                                ID: <?php echo htmlspecialchars($student_code); ?>
                            </span>
                        </div>
                        <div class="w-photo">
                            <img src="<?php echo brand_img('teacher_photo'); ?>" alt="<?php echo be('teacher_name'); ?>">
                        </div>
                    </section>

                    <!-- Stats (mobile / tablet) -->
                    <div class="stats mob-only">
                        <div class="stat c1"><div class="s-ico"><i class="fa-solid fa-clipboard-list"></i></div><div><div class="s-num"><?php echo (int)$exam_stats['total_exams']; ?></div><div class="s-lbl">Total exams</div></div></div>
                        <div class="stat c2"><div class="s-ico"><i class="fa-solid fa-circle-check"></i></div><div><div class="s-num"><?php echo (int)$exam_stats['available_exams']; ?></div><div class="s-lbl">Available now</div></div></div>
                        <div class="stat c3"><div class="s-ico"><i class="fa-solid fa-trophy"></i></div><div><div class="s-num"><?php echo (int)$completed_stats['completed_exams']; ?></div><div class="s-lbl">Completed</div></div></div>
                    </div>

                    <div class="sec-title" style="margin-top:24px"><h3>What would you like to do?</h3><span>Tap to open</span></div>
                    <div class="tiles">
                        <a href="exam_list.php" class="tile featured">
                            <span class="t-ico"><i class="fa-solid fa-pen-nib"></i></span>
                            <div><h4>Start a UBT Exam</h4><p><?php echo (int)$exam_stats['available_exams']; ?> exam(s) available now · listening &amp; reading</p></div>
                            <span class="t-go"><i class="fa-solid fa-arrow-right"></i></span>
                        </a>
                        <a href="student_recordings.php" class="tile">
                            <span class="t-ico bg-red"><i class="fa-solid fa-circle-play"></i></span>
                            <span class="t-go"><i class="fa-solid fa-chevron-right"></i></span>
                            <h4>Recordings</h4><p>Watch past classes in HD</p>
                        </a>
                        <a href="live.php" class="tile">
                            <span class="t-ico bg-teal"><i class="fa-solid fa-tower-broadcast"></i></span>
                            <span class="t-go"><i class="fa-solid fa-chevron-right"></i></span>
                            <h4>Live Classes</h4><p>Join live sessions &amp; Q&amp;A</p>
                        </a>
                        <a href="student_course_packages.php" class="tile">
                            <span class="t-ico bg-gold"><i class="fa-solid fa-box-open"></i></span>
                            <span class="t-go"><i class="fa-solid fa-chevron-right"></i></span>
                            <h4>Packages</h4><p>Your courses &amp; validity</p>
                        </a>
                        <a href="student_documents.php" class="tile">
                            <span class="t-ico bg-violet"><i class="fa-solid fa-file-lines"></i></span>
                            <span class="t-go"><i class="fa-solid fa-chevron-right"></i></span>
                            <h4>Documents</h4><p>Notes, papers &amp; PDFs</p>
                        </a>
                    </div>
                </div>

                <!-- Right column on desktop -->
                <div>
                    <div class="stats desk-only">
                        <div class="sec-title"><h3>Your progress</h3></div>
                        <div class="stat c1"><div class="s-ico"><i class="fa-solid fa-clipboard-list"></i></div><div><div class="s-num"><?php echo (int)$exam_stats['total_exams']; ?></div><div class="s-lbl">Total exams</div></div></div>
                        <div class="stat c2" style="margin-top:12px"><div class="s-ico"><i class="fa-solid fa-circle-check"></i></div><div><div class="s-num"><?php echo (int)$exam_stats['available_exams']; ?></div><div class="s-lbl">Available now</div></div></div>
                        <div class="stat c3" style="margin-top:12px"><div class="s-ico"><i class="fa-solid fa-trophy"></i></div><div><div class="s-num"><?php echo (int)$completed_stats['completed_exams']; ?></div><div class="s-lbl">Completed</div></div></div>
                    </div>

                    <div class="help-card">
                        <div class="h-photo"><img src="<?php echo brand_img('teacher_photo'); ?>" alt=""></div>
                        <div class="h-text">
                            <b><?php echo be('teacher_name'); ?></b>
                            <span><?php echo brand('contact_phone') !== '' ? be('contact_phone') : be('teacher_title'); ?></span>
                        </div>
                    </div>
                    <div style="margin-top:12px"><?php echo brand_social_links(); ?></div>
                </div>
            </div>

            <?php echo brand_app_footer(); ?>
        </div>
    </main>
</div>

<!-- Mobile bottom tab bar -->
<nav class="tabbar" aria-label="App">
    <a href="exam_dashboard.php" class="active"><i class="fa-solid fa-house"></i>Home</a>
    <a href="exam_list.php"><i class="fa-solid fa-pen-nib"></i>Exams</a>
    <a href="student_recordings.php"><i class="fa-solid fa-circle-play"></i>Videos</a>
    <a href="live.php"><i class="fa-solid fa-tower-broadcast"></i>Live</a>
    <a href="student_documents.php"><i class="fa-solid fa-file-lines"></i>Docs</a>
</nav>
</body>
</html>
