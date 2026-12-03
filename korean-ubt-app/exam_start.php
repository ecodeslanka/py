<?php
session_start();
require_once 'config.php';
require_once 'batch_helper.php';

// Check if user is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: exams.php');
    exit;
}

if (!isset($_GET['quiz_id'])) {
    header('Location: exam_dashboard.php');
    exit;
}

$quiz_id = intval($_GET['quiz_id']);
$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$student_code = $_SESSION['student_code'];
$student_birthday = $_SESSION['student_birthday'];
$student_image = $_SESSION['student_image'] ?? null;

$conn = getDBConnection();

// Get quiz details
$quiz_sql = "SELECT * FROM quizzes WHERE id = ? AND status = 'active'";
$quiz_stmt = $conn->prepare($quiz_sql);
$quiz_stmt->bind_param("i", $quiz_id);
$quiz_stmt->execute();
$quiz_result = $quiz_stmt->get_result();
$quiz = $quiz_result->fetch_assoc();

if (!$quiz) {
    $_SESSION['error_message'] = "Quiz not found or not active!";
    header("Location: exam_dashboard.php");
    exit;
}

// Batch access: paper must be in the student's batch,
// OR be inside a course package the student has paid for.
if (!itemInBatch($conn, 'paper', $quiz_id, getStudentBatchId($conn, (int)$student_id))) {
    $pkg_ok = false;
    $pk = @$conn->prepare("SELECT 1 FROM course_package_papers cpp
                             JOIN course_payments cp ON cp.package_id = cpp.package_id
                            WHERE cpp.paper_id = ? AND cp.student_id = ? LIMIT 1");
    if ($pk) {
        $sid = (int)$student_id;
        $pk->bind_param("ii", $quiz_id, $sid);
        $pk->execute();
        $pkg_ok = $pk->get_result()->num_rows > 0;
        $pk->close();
    }
    if (!$pkg_ok) {
        $_SESSION['error_message'] = "This paper is not available for your batch.";
        header("Location: exam_dashboard.php");
        exit;
    }
}

// Check attempts
$attempts_sql = "SELECT COUNT(*) as attempt_count FROM quiz_attempts WHERE quiz_id = ? AND student_code = ?";
$attempts_stmt = $conn->prepare($attempts_sql);
$attempts_stmt->bind_param("is", $quiz_id, $student_code);
$attempts_stmt->execute();
$attempts_result = $attempts_stmt->get_result();
$attempts_data = $attempts_result->fetch_assoc();
$current_attempts = $attempts_data['attempt_count'];

// Check if can take exam
if ($current_attempts >= $quiz['can_do_paper']) {
    $_SESSION['error_message'] = "You have used all your attempts for this exam!";
    header("Location: exam_dashboard.php");
    exit;
}

// Check validity
$now = new DateTime();
$valid_from = new DateTime($quiz['valid_from']);
$valid_to = new DateTime($quiz['valid_to']);

if ($now < $valid_from || $now > $valid_to) {
    $_SESSION['error_message'] = "This exam is not available at this time!";
    header("Location: exam_dashboard.php");
    exit;
}

// Get question count
$question_count_sql = "SELECT COUNT(*) as total FROM questions WHERE quiz_id = ?";
$question_stmt = $conn->prepare($question_count_sql);
$question_stmt->bind_param("i", $quiz_id);
$question_stmt->execute();
$question_result = $question_stmt->get_result();
$question_data = $question_result->fetch_assoc();
$total_questions = $question_data['total'];

// Format birthday
$birthday_formatted = date('Y.m.d', strtotime($student_birthday));

$conn->close();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examinee's Information</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Malgun Gothic', '맑은 고딕', 'Arial', sans-serif;
            background: linear-gradient(135deg, #00bfff 0%, #1e90ff 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .exam-info-container {
            background: white;
            border-radius: 0;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 800px;
            overflow: hidden;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #596a8c 0%, #4a5a7a 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-title {
            font-size: 20px;
            font-weight: 400;
            letter-spacing: 0.5px;
        }

        .tutorial-btn {
            background: transparent;
            border: 2px solid white;
            color: white;
            padding: 8px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s;
            font-family: 'Malgun Gothic', '맑은 고딕', 'Arial', sans-serif;
        }

        .tutorial-btn:hover {
            background: white;
            color: #596a8c;
        }

        /* Content */
        .content {
            padding: 50px 40px;
            text-align: center;
        }

        .room-title {
            font-size: 26px;
            font-weight: 400;
            color: #2c3e50;
            margin-bottom: 40px;
            letter-spacing: 1px;
        }

        .info-section {
            display: flex;
            gap: 40px;
            justify-content: center;
            align-items: flex-start;
            margin-bottom: 40px;
        }

        .photo-section {
            flex-shrink: 0;
        }

        .student-photo {
            width: 160px;
            height: 200px;
            border: 1px solid #d1d5db;
            object-fit: cover;
            background: #f3f4f6;
        }

        .no-photo {
            width: 160px;
            height: 200px;
            border: 1px solid #d1d5db;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 64px;
            color: #9ca3af;
        }

        .details-section {
            flex: 1;
            text-align: left;
            max-width: 450px;
        }

        .detail-row {
            margin-bottom: 25px;
        }

        .detail-label {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 8px;
            font-weight: 400;
        }

        .detail-value {
            font-size: 18px;
            color: #1f2937;
            padding-bottom: 8px;
            border-bottom: 1px solid #d1d5db;
            font-weight: 400;
            letter-spacing: 0.3px;
        }

        .detail-value.code {
            color: #2563eb;
            font-weight: 500;
        }

        /* Bottom Info */
        .bottom-info {
            display: flex;
            gap: 60px;
            justify-content: center;
            margin: 40px 0;
            padding: 30px;
            background: #f9fafb;
            border-radius: 0;
        }

        .info-item {
            text-align: left;
        }

        .info-item-label {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .info-item-value {
            font-size: 18px;
            color: #1f2937;
            font-weight: 400;
        }

        /* Start Button Container */
        .start-button-container {
            position: relative;
            display: inline-block;
            margin-top: 20px;
        }

        .step-indicator {
            position: absolute;
            top: -20px;
            left: -30px;
            width: 50px;
            height: 50px;
            background: #dc143c;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(220, 20, 60, 0.4);
            z-index: 10;
        }

        .start-exam-btn {
            padding: 18px 120px;
            background: #00bfff;
            color: white;
            border: 5px solid #dc143c;
            border-radius: 0;
            font-size: 20px;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Malgun Gothic', '맑은 고딕', 'Arial', sans-serif;
            letter-spacing: 1px;
        }

        .start-exam-btn:hover {
            background: #1e90ff;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 191, 255, 0.3);
        }

        /* Bottom Button */
        .bottom-section {
            text-align: center;
            padding: 30px;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
        }

        .bottom-start-btn {
            padding: 16px 100px;
            background: #1e3a8a;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 18px;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Malgun Gothic', '맑은 고딕', 'Arial', sans-serif;
            letter-spacing: 0.5px;
        }

        .bottom-start-btn:hover {
            background: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(30, 58, 138, 0.3);
        }

        /* Footer */
        .footer {
            background: #f3f4f6;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }

        .footer-text {
            font-size: 11px;
            color: #6b7280;
            margin: 3px 0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .info-section {
                flex-direction: column;
                align-items: center;
            }

            .details-section {
                text-align: center;
            }

            .detail-row {
                text-align: left;
            }

            .bottom-info {
                flex-direction: column;
                gap: 20px;
            }

            .start-exam-btn {
                padding: 16px 80px;
                font-size: 18px;
            }

            .content {
                padding: 30px 20px;
            }
        }

        @media (max-width: 480px) {
            .room-title {
                font-size: 22px;
            }

            .student-photo, .no-photo {
                width: 140px;
                height: 175px;
            }

            .start-exam-btn {
                padding: 14px 60px;
                font-size: 16px;
            }

            .step-indicator {
                width: 45px;
                height: 45px;
                font-size: 24px;
                left: -25px;
            }
        }
    </style>
</head>
<body>
    <div class="exam-info-container">
        <!-- Header -->
        <div class="header">
            <div class="header-title">Examinee's Information</div>
            <button class="tutorial-btn" onclick="showTutorial()">Tutorial</button>
        </div>

        <!-- Content -->
        <div class="content">
            <h1 class="room-title"><?php echo strtoupper(htmlspecialchars($quiz['title'])); ?></h1>

            <div class="info-section">
                <!-- Photo -->
                <div class="photo-section">
                    <?php if ($student_image): ?>
                        <img src="<?php echo getStudentImageURL($student_image); ?>" 
                             alt="Student Photo" 
                             class="student-photo">
                    <?php else: ?>
                        <div class="no-photo">👤</div>
                    <?php endif; ?>
                </div>

                <!-- Details -->
                <div class="details-section">
                    <div class="detail-row">
                        <div class="detail-label">응시번호</div>
                        <div class="detail-value code"><?php echo htmlspecialchars($student_code); ?></div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">성명</div>
                        <div class="detail-value"><?php echo strtoupper(htmlspecialchars($student_name)); ?></div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">생년월일</div>
                        <div class="detail-value"><?php echo $birthday_formatted; ?></div>
                    </div>
                </div>
            </div>

            <!-- Bottom Info -->
            <div class="bottom-info">
                <div class="info-item">
                    <div class="info-item-label">업종</div>
                    <div class="info-item-value"><?php echo htmlspecialchars($quiz['category'] ?? 'General'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-item-label">세부업종</div>
                    <div class="info-item-value"><?php echo htmlspecialchars($quiz['difficulty'] ?? 'Standard'); ?></div>
                </div>
            </div>

          
        </div>

        <!-- Bottom Section -->
        <div class="bottom-section">
            <button class="bottom-start-btn" onclick="confirmStartExam()">Start the exam</button>
        </div>

        <!-- Footer -->
        <div class="footer">
            <?php echo brand_footer_lines(false); ?>
        </div>
    </div>

    <script>
        function showTutorial() {
            alert('Tutorial:\n\n' +
                  '1. Please verify your information is correct\n' +
                  '2. You have <?php echo $quiz['can_do_paper'] - $current_attempts; ?> attempt(s) remaining\n' +
                  '3. Time limit: <?php echo $quiz['time_limit']; ?> minutes\n' +
                  '4. Total questions: <?php echo $total_questions; ?>\n' +
                  '5. Passing score: <?php echo $quiz['passing_score']; ?>%\n\n' +
                  'Click "Start the exam" when you are ready to begin.');
        }

        function confirmStartExam() {
            const message = 'Exam Information:\n\n' +
                          '• Questions: <?php echo $total_questions; ?>\n' +
                          '• Time Limit: <?php echo $quiz['time_limit']; ?> minutes\n' +
                          '• Passing Score: <?php echo $quiz['passing_score']; ?>%\n' +
                          '• Attempts Remaining: <?php echo $quiz['can_do_paper'] - $current_attempts; ?>\n\n' +
                          'Are you ready to start the exam?\n\n' +
                          'Note: The timer will start immediately after you click OK.';
            
            if (confirm(message)) {
                // Redirect to actual exam
                window.location.href = 'view_questions.php?quiz_id=<?php echo $quiz_id; ?>';
            }
        }

        // Prevent back button
        history.pushState(null, null, location.href);
        window.onpopstate = function() {
            history.go(1);
        };
    </script>
</body>
</html>