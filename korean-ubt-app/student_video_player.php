<?php
session_start();
require_once 'config.php';
require_once 'batch_helper.php';

// Check if user is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: exams.php');
    exit;
}

// Check if recording ID is provided
if (!isset($_GET['id'])) {
    header('Location: student_recordings.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$student_code = $_SESSION['student_code'];

$conn = getDBConnection();

// Decode the recording ID
$encoded_id = $_GET['id'];
$recording_id = base64_decode($encoded_id);

// Encryption function (must match admin side)
function decryptYouTubeLink($encrypted_url) {
    $encryption_key = 'YourSecretKey123!@#'; // Must match admin encryption key
    list($encrypted_data, $iv) = explode('::', base64_decode($encrypted_url), 2);
    return openssl_decrypt($encrypted_data, 'aes-256-cbc', $encryption_key, 0, $iv);
}

// Get recording details
$sql = "SELECT r.*, rc.category_name 
        FROM recordings r 
        LEFT JOIN recording_categories rc ON r.category_id = rc.id
        WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $recording_id);
$stmt->execute();
$result = $stmt->get_result();
$recording = $result->fetch_assoc();

if (!$recording) {
    header('Location: student_recordings.php');
    exit;
}

// Batch access: allow if the recording is in the student's batch,
// OR it's part of a course package the student has paid for.
if (!itemInBatch($conn, 'recording', (int)$recording['id'], getStudentBatchId($conn, (int)$student_id))) {
    $has_package_access = false;
    $pkg_stmt = @$conn->prepare(
        "SELECT 1 FROM course_package_recordings cpr
           JOIN course_payments cp ON cp.package_id = cpr.package_id
          WHERE cpr.recording_id = ? AND cp.student_id = ? LIMIT 1"
    );
    if ($pkg_stmt) {
        $rid = (int)$recording['id'];
        $sid = (int)$student_id;
        $pkg_stmt->bind_param("ii", $rid, $sid);
        $pkg_stmt->execute();
        $has_package_access = ($pkg_stmt->get_result()->num_rows > 0);
        $pkg_stmt->close();
    }
    if (!$has_package_access) {
        header('Location: student_recordings.php');
        exit;
    }
}

// Decrypt YouTube link
$decrypted_link = decryptYouTubeLink($recording['youtube_link']);

// Extract YouTube video ID - Handle multiple formats including live videos
$video_id = null;

// Handle youtube.com/live/ format
if (preg_match('/youtube\.com\/live\/([^"&?\/\s]{11})/i', $decrypted_link, $matches)) {
    $video_id = $matches[1];
}
// Handle standard formats
elseif (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $decrypted_link, $matches)) {
    $video_id = $matches[1];
}

if (!$video_id) {
    die("Invalid YouTube link");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($recording['recording_name']); ?> - <?php echo be('site_name'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            user-select: none;
            -webkit-user-select: none;
        }

        input, textarea, [contenteditable="true"] {
            -webkit-user-select: text !important;
            user-select: text !important;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left h1 {
            font-size: 20px;
            color: #2d3748;
        }

        .back-btn {
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        /* Video Section */
        .video-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .video-container {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%;
            background: #000;
            overflow: hidden;
        }

        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
            pointer-events: auto;
        }

        /* Comprehensive overlay system to block YouTube UI elements */
        .video-blocker-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 10;
        }

        /* Block YouTube logo (top-left) */
        .block-logo {
            position: absolute;
            top: 0;
            left: 0;
            width: 150px;
            height: 80px;
            background: transparent;
            pointer-events: auto;
            z-index: 20;
            cursor: default;
        }

        /* Block watch on YouTube button (top-right) */
        .block-watch-button {
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 80px;
            background: transparent;
            pointer-events: auto;
            z-index: 20;
            cursor: default;
        }

        /* Block bottom controls area (share, watch later, etc.) */
        .block-bottom-right {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 300px;
            height: 100px;
            background: transparent;
            pointer-events: auto;
            z-index: 20;
            cursor: default;
        }

        /* Block title and channel name area */
        .block-title-area {
            position: absolute;
            bottom: 0;
            left: 0;
            width: calc(100% - 300px);
            height: 100px;
            background: transparent;
            pointer-events: auto;
            z-index: 20;
            cursor: default;
        }

        /* Additional security overlay */
        .security-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 15;
        }

        .video-info {
            padding: 30px;
        }

        .video-title {
            font-size: 28px;
            color: #2d3748;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .video-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #718096;
            font-size: 14px;
        }

        .meta-item i {
            color: #f59e0b;
            font-size: 16px;
        }

        .category-badge {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .video-description {
            color: #4a5568;
            font-size: 15px;
            line-height: 1.8;
            margin-top: 20px;
        }

        .video-description-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Student Info Box */
        .student-info-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .student-info-title {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .student-details {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .student-details-text {
            color: #718096;
            font-size: 14px;
        }

        .student-details-text strong {
            color: #2d3748;
        }

        /* Warning Box */
        .warning-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .warning-box-title {
            font-weight: 600;
            color: #92400e;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .warning-box-text {
            color: #78350f;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Footer */
        .footer {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .footer-text {
            font-size: 14px;
            color: #718096;
            margin: 5px 0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header {
                flex-direction: column;
                gap: 15px;
                padding: 15px 20px;
            }

            .video-title {
                font-size: 22px;
            }

            .video-info {
                padding: 20px;
            }

            .video-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .block-watch-button {
                width: 150px;
                height: 60px;
            }

            .block-bottom-right {
                width: 200px;
                height: 80px;
            }

            .block-title-area {
                width: calc(100% - 200px);
                height: 80px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1>🎥 <?php echo htmlspecialchars($recording['recording_name']); ?></h1>
            </div>
            <a href="student_recordings.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Recordings
            </a>
        </div>

        <!-- Student Info Box -->
        <div class="student-info-box">
            <div class="student-info-title">
                <i class="fas fa-user"></i> Student Information
            </div>
            <div class="student-details">
                <div class="student-details-text">
                    <strong>Name:</strong> <?php echo htmlspecialchars($student_name); ?>
                </div>
                <div class="student-details-text">
                    <strong>Student ID:</strong> <?php echo htmlspecialchars($student_code); ?>
                </div>
            </div>
        </div>

        <!-- Video Section -->
        <div class="video-section">
            <div class="video-container">
                <!-- YouTube iframe with maximum restrictions -->
                <iframe 
                    id="youtube-player"
                    src="https://www.youtube.com/embed/<?php echo $video_id; ?>?modestbranding=1&rel=0&showinfo=0&fs=1&iv_load_policy=3&disablekb=1&controls=1&autoplay=0&playsinline=1&origin=<?php echo $_SERVER['HTTP_HOST']; ?>&enablejsapi=1"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                    allowfullscreen
                    frameborder="0">
                </iframe>
                
                <!-- Multi-layer blocking system -->
                <div class="video-blocker-overlay">
                    <!-- Block YouTube logo -->
                    <div class="block-logo" 
                         onclick="return false;" 
                         onmousedown="return false;" 
                         oncontextmenu="return false;">
                    </div>
                    
                    <!-- Block "Watch on YouTube" button -->
                    <div class="block-watch-button" 
                         onclick="return false;" 
                         onmousedown="return false;" 
                         oncontextmenu="return false;">
                    </div>
                    
                    <!-- Block bottom right controls -->
                    <div class="block-bottom-right" 
                         onclick="return false;" 
                         onmousedown="return false;" 
                         oncontextmenu="return false;">
                    </div>
                    
                    <!-- Block title and channel area -->
                    <div class="block-title-area" 
                         onclick="return false;" 
                         onmousedown="return false;" 
                         oncontextmenu="return false;">
                    </div>
                </div>

                <!-- Security overlay -->
                <div class="security-overlay"></div>
            </div>

            <div class="video-info">
                <h2 class="video-title"><?php echo htmlspecialchars($recording['recording_name']); ?></h2>
                
                <div class="video-meta">
                    <div class="meta-item">
                        <i class="fas fa-calendar"></i>
                        <?php echo date('F d, Y', strtotime($recording['created_at'])); ?>
                    </div>
                    <?php if ($recording['category_name']): ?>
                    <div class="category-badge">
                        <i class="fas fa-folder"></i>
                        <?php echo htmlspecialchars($recording['category_name']); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($recording['description']): ?>
                <div>
                    <div class="video-description-title">
                        <i class="fas fa-info-circle"></i> Description
                    </div>
                    <div class="video-description">
                        <?php echo nl2br(htmlspecialchars($recording['description'])); ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="warning-box">
                    <div class="warning-box-title">
                        <i class="fas fa-exclamation-triangle"></i> Important Notice
                    </div>
                    <div class="warning-box-text">
                        This video is for educational purposes only. Please do not share or distribute this content without permission from <?php echo be('site_name'); ?>.
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <?php echo brand_footer_lines(true); ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Prevent all interactions with blocking overlays
            const blockers = document.querySelectorAll('.block-logo, .block-watch-button, .block-bottom-right, .block-title-area');
            
            blockers.forEach(blocker => {
                // Prevent clicks
                blocker.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
                
                // Prevent mouse down
                blocker.addEventListener('mousedown', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
                
                // Prevent mouse up
                blocker.addEventListener('mouseup', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
                
                // Prevent context menu
                blocker.addEventListener('contextmenu', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
                
                // Prevent touch events on mobile
                blocker.addEventListener('touchstart', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
                
                blocker.addEventListener('touchend', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
            });

            // Additional protection: monitor iframe for suspicious clicks
            const iframe = document.getElementById('youtube-player');
            let isMouseOverIframe = false;
            
            iframe.addEventListener('mouseenter', function() {
                isMouseOverIframe = true;
            });
            
            iframe.addEventListener('mouseleave', function() {
                isMouseOverIframe = false;
            });

            // Detect if user tries to click through to YouTube
            window.addEventListener('blur', function() {
                if (isMouseOverIframe) {
                    // User might have clicked a YouTube link
                    setTimeout(function() {
                        if (document.hidden) {
                            // Try to bring focus back
                            window.focus();
                        }
                    }, 100);
                }
            });

            // Prevent keyboard shortcuts that might open YouTube
            document.addEventListener('keydown', function(e) {
                // Block Ctrl/Cmd + Click combinations
                if ((e.ctrlKey || e.metaKey) && isMouseOverIframe) {
                    e.preventDefault();
                    return false;
                }
            }, true);
        });

        // Additional security: disable right-click on entire page except inputs
        document.addEventListener('contextmenu', function(e) {
            const tag = e.target.tagName.toLowerCase();
            const isInput = tag === 'input' || tag === 'textarea' || e.target.isContentEditable;
            if (!isInput) {
                e.preventDefault();
                return false;
            }
        });
    </script>
</body>
</html>