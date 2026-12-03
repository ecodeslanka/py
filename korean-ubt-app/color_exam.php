<?php
$page_title = "Color Test";
require_once 'config.php';

// GET QUIZ ID FROM URL
if (!isset($_GET['quiz_id'])) {
    die("<script>alert('Quiz ID not provided'); window.location.href='index.php';</script>");
}

$quiz_id = intval($_GET['quiz_id']);
$attempts_id = intval($_GET['attempt_id']);

// DB connection
$conn = getDBConnection();

// Get student info from quiz_attempts
$attempt_sql = "SELECT student_id, public_student_id, student_type, student_code, student_name 
                FROM quiz_attempts WHERE id = ? LIMIT 1";
$attempt_stmt = $conn->prepare($attempt_sql);
$attempt_stmt->bind_param("i", $attempts_id);
$attempt_stmt->execute();
$attempt_result = $attempt_stmt->get_result();
$attempt_data = $attempt_result->fetch_assoc();
$attempt_stmt->close();

if (!$attempt_data) {
    die("<script>alert('No attempts found for this quiz'); window.location.href='index.php';</script>");
}

// Determine student type and get student details
$is_public_student = ($attempt_data['student_type'] === 'public');

if ($is_public_student) {
    // Public student
    $public_student_id = intval($attempt_data['public_student_id']);
    $student_identifier = $public_student_id;
    
    // Get student details from public_students
    $student_sql = "SELECT name, mobile FROM public_students WHERE id = ?";
    $student_stmt = $conn->prepare($student_sql);
    $student_stmt->bind_param("i", $public_student_id);
    $student_stmt->execute();
    $student_result = $student_stmt->get_result();
    $student_data = $student_result->fetch_assoc();
    $student_stmt->close();
    
    if (!$student_data) {
        die("<script>alert('Student data not found'); window.location.href='index.php';</script>");
    }
    
    $student_name = $student_data['name'];
    $student_mobile = $student_data['mobile'];
    $student_code_display = $student_mobile;
} else {
    // Registered student
    $student_id = intval($attempt_data['student_id']);
    $student_identifier = $student_id;
    $student_code_display = $attempt_data['student_code'];
    $student_name = $attempt_data['student_name'];
    $student_mobile = ''; // Registered students may not have mobile in quiz_attempts
}

// Get the color test paper assigned to this quiz
$paper_sql = "SELECT ctp.id, ctp.paper_name 
              FROM color_test_papers ctp
              INNER JOIN color_test_paper_quizzes ctpq ON ctp.id = ctpq.paper_id
              WHERE ctpq.quiz_id = ?
              LIMIT 1";

$paper_stmt = $conn->prepare($paper_sql);
$paper_stmt->bind_param("i", $quiz_id);
$paper_stmt->execute();
$paper_result = $paper_stmt->get_result();
$paper = $paper_result->fetch_assoc();
$paper_stmt->close();

if (!$paper) {
    die("<script>alert('No color test paper assigned to this quiz'); window.location.href='index.php';</script>");
}

$paper_id = $paper['id'];
$paper_name = $paper['paper_name'];

// Get all questions for this paper
$q_sql = "SELECT id, question_image, image_type, correct_answer, created_at 
          FROM color_test_questions 
          WHERE paper_id = ? 
          ORDER BY created_at ASC";
$q_stmt = $conn->prepare($q_sql);
$q_stmt->bind_param("i", $paper_id);
$q_stmt->execute();
$questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$q_stmt->close();

$total_questions = count($questions);

// Check if there are no questions
if ($total_questions == 0) {
    die("<script>alert('No questions found for this paper.'); window.location.href='index.php';</script>");
}

// Check previous attempts for this paper using the quiz attempt_id
$attempts_sql = "SELECT COUNT(*) as cnt FROM color_test_attempts WHERE paper_id = ? AND attempt_id = ?";
$attempts_stmt = $conn->prepare($attempts_sql);
$attempts_stmt->bind_param("ii", $paper_id, $attempts_id);
$attempts_stmt->execute();
$attempts_data = $attempts_stmt->get_result()->fetch_assoc();
$attempts_stmt->close();

// If they already did the color test for this quiz attempt, redirect to results
if ($attempts_data['cnt'] > 0) {
    // Get the color attempt id
    $existing_sql = "SELECT id FROM color_test_attempts WHERE paper_id = ? AND attempt_id = ? LIMIT 1";
    $existing_stmt = $conn->prepare($existing_sql);
    $existing_stmt->bind_param("ii", $paper_id, $attempts_id);
    $existing_stmt->execute();
    $existing_result = $existing_stmt->get_result()->fetch_assoc();
    $existing_stmt->close();
    
    if ($existing_result) {
        $color_attempt_id = $existing_result['id'];
        if ($is_public_student) {
            die("<script>alert('You have already completed this color test.'); window.location.href='public_result.php?color_attempt={$color_attempt_id}&attempt_id={$attempts_id}';</script>");
        } else {
            die("<script>alert('You have already completed this color test.'); window.location.href='student_result.php?color_attempt={$color_attempt_id}&attempt_id={$attempts_id}';</script>");
        }
    }
}

$current_attempt = $attempts_data['cnt'] + 1;
$time_limit_seconds = 150; // 2:30 minutes = 150 seconds

// Build question data
$qdata = array();
foreach ($questions as $idx => $q) {
    $qdata[] = array(
        'id' => intval($q['id']),
        'idx' => $idx,
        'correct_answer' => $q['correct_answer']
    );
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Color Test - <?php echo htmlspecialchars($paper_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.0/sweetalert2.all.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.0/sweetalert2.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html, body {
            height: 100%;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f5f5f5;
        }
        body {
            overflow: hidden;
        }
        .container {
            width: 100%;
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: white;
        }
        
        /* HEADER */
        .header {
            background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
            color: white;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        /* MAIN CONTENT */
        .content {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 30px;
            overflow-y: auto;
        }
        
        /* LEFT SIDE - IMAGE */
        .left-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f9f9f9;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .image-container {
            width: 100%;
            max-width: 500px;
            aspect-ratio: 1;
            background: white;
            border: 2px solid #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .image-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .question-counter {
            margin-top: 15px;
            font-size: 14px;
            color: #666;
        }
        
        /* RIGHT SIDE - FORM */
        .right-panel {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        /* STUDENT INFO */
        .student-info {
            background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: 60px 1fr;
            gap: 15px;
            align-items: center;
        }
        .student-photo {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.3);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }
        .student-details h3 {
            font-size: 16px;
            margin-bottom: 3px;
        }
        .student-details p {
            font-size: 12px;
            opacity: 0.9;
        }
        
        /* TIMER */
        .timer-section {
            text-align: center;
            margin-bottom: 20px;
        }
        .timer-label {
            font-size: 12px;
            color: #999;
            margin-bottom: 5px;
        }
        .timer-value {
            font-size: 48px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            color: #0066cc;
            background: #f0f4ff;
            padding: 15px;
            border-radius: 8px;
            border: 3px solid #0066cc;
        }
        .timer-value.warn {
            color: #ff6b6b;
            border-color: #ff6b6b;
            background: #fff5f5;
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        /* ANSWER INPUT */
        .answer-section {
            margin-bottom: 20px;
        }
        .answer-label {
            font-size: 14px;
            color: #333;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .question-number-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            font-weight: bold;
            font-size: 16px;
        }
        .answer-input-box {
            display: flex;
            gap: 8px;
            margin-bottom: 15px;
        }
        .answer-display {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 24px;
            font-weight: bold;
            background: #fff;
            text-align: center;
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0066cc;
        }
        .answer-display.empty {
            color: #ccc;
        }
        
        /* NUMBER PAD */
        .number-pad {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 15px;
        }
        .num-btn {
            padding: 16px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 8px;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            color: #333;
            user-select: none;
        }
        .num-btn:hover {
            background: #f0f4ff;
            border-color: #0066cc;
            transform: translateY(-2px);
        }
        .num-btn:active {
            transform: scale(0.95);
        }
        .num-btn.clear {
            grid-column: 1 / 2;
            background: #f0f0f0;
            color: #666;
        }
        .num-btn.zero {
            grid-column: 2 / 3;
        }
        .num-btn.delete {
            grid-column: 3 / 4;
            background: #f0f0f0;
            color: #666;
            font-size: 18px;
        }
        
        /* BUTTONS */
        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .skip-btn {
            padding: 16px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            background: #ff9800;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .skip-btn:hover {
            background: #f57c00;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 152, 0, 0.3);
        }
        .skip-btn:active {
            transform: translateY(0);
        }
        .ok-btn {
            padding: 16px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            background: #0066cc;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .ok-btn:hover {
            background: #0052a3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 102, 204, 0.3);
        }
        .ok-btn:active {
            transform: translateY(0);
        }
        .ok-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* MOBILE RESPONSIVE */
        @media (max-width: 1024px) {
            .content {
                grid-template-columns: 1fr;
                padding: 20px;
                gap: 20px;
            }
            .timer-value {
                font-size: 36px;
            }
        }
        
        .swal2-popup {
            font-family: 'Segoe UI', Arial, sans-serif;
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>색각 테스트 (Color Test)</h1>
            <p><?php echo htmlspecialchars($paper_name); ?></p>
        </div>
        
        <div class="content">
            <!-- LEFT PANEL - IMAGE -->
            <div class="left-panel">
                <div class="image-container">
                    <img id="testImage" src="" alt="Color Test Image">
                </div>
                <div class="question-counter">
                    Question <span id="currentNum">1</span> / <span id="totalNum"><?php echo $total_questions; ?></span>
                </div>
            </div>
            
            <!-- RIGHT PANEL - FORM -->
            <div class="right-panel">
                <!-- Student Info -->
                <div class="student-info">
                    <div class="student-photo">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="student-details">
                        <h3><?php echo htmlspecialchars($student_name); ?></h3>
                        <p><?php echo htmlspecialchars($student_code_display); ?></p>
                    </div>
                </div>
                
                <!-- Timer -->
                <div class="timer-section">
                    <div class="timer-label">Time Remaining</div>
                    <div class="timer-value" id="timer">2:30</div>
                </div>
                
                <!-- Answer Section -->
                <div class="answer-section">
                    <div class="answer-label">
                        <div class="question-number-badge" id="badgeNum">1</div>
                        <span>What number do you see?</span>
                    </div>
                    <div class="answer-input-box">
                        <div class="answer-display empty" id="answerDisplay">-</div>
                    </div>
                    
                    <!-- Number Pad -->
                    <div class="number-pad">
                        <button type="button" class="num-btn">1</button>
                        <button type="button" class="num-btn">2</button>
                        <button type="button" class="num-btn">3</button>
                        <button type="button" class="num-btn">4</button>
                        <button type="button" class="num-btn">5</button>
                        <button type="button" class="num-btn">6</button>
                        <button type="button" class="num-btn">7</button>
                        <button type="button" class="num-btn">8</button>
                        <button type="button" class="num-btn">9</button>
                        <button type="button" class="num-btn clear">C</button>
                        <button type="button" class="num-btn zero">0</button>
                        <button type="button" class="num-btn delete"><i class="fas fa-backspace"></i></button>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="button-group">
                        <button type="button" class="skip-btn" id="skipBtn">
                            <i class="fas fa-step-forward"></i> SKIP
                        </button>
                        <button type="button" class="ok-btn" id="okBtn">
                            <i class="fas fa-check"></i> OK
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // PHP data
        const QUESTIONS = <?php echo json_encode($qdata, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
        const PAPER_ID = <?php echo $paper_id; ?>;
        const QUIZ_ID = <?php echo $quiz_id; ?>;
        const STUDENT_IDENTIFIER = <?php echo $student_identifier; ?>;
        const IS_PUBLIC_STUDENT = <?php echo $is_public_student ? 'true' : 'false'; ?>;
        const TOTAL = <?php echo $total_questions; ?>;
        const TIME_LIMIT = <?php echo $time_limit_seconds; ?>;
        const ATTEMPT_ID = <?php echo $attempts_id; ?>;

        
        // State
        let currentIndex = 0;
        let userAnswer = '';
        let answers = {};
        let timeLeft = TIME_LIMIT;
        let timerInterval = null;
        
        console.log('Test initialized');
        console.log('Quiz ID:', QUIZ_ID);
        console.log('Paper ID:', PAPER_ID);
        console.log('Total questions:', TOTAL);
        console.log('Student Identifier:', STUDENT_IDENTIFIER);
        console.log('Is Public Student:', IS_PUBLIC_STUDENT);
        
        // Initialize on load
        window.addEventListener('DOMContentLoaded', function() {
            console.log('Starting test...');
            loadQuestion(0);
            startTimer();
            setupEventListeners();
        });
        
        function setupEventListeners() {
            // Number pad buttons
            const numButtons = document.querySelectorAll('.num-btn:not(.clear):not(.delete)');
            numButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const num = this.textContent.trim();
                    addNumber(num);
                });
            });
            
            // Clear button
            document.querySelector('.num-btn.clear').addEventListener('click', function(e) {
                e.preventDefault();
                clearAnswer();
            });
            
            // Delete button
            document.querySelector('.num-btn.delete').addEventListener('click', function(e) {
                e.preventDefault();
                deleteLastDigit();
            });
            
            // Skip button
            document.getElementById('skipBtn').addEventListener('click', function(e) {
                e.preventDefault();
                skipQuestion();
            });
            
            // OK button
            document.getElementById('okBtn').addEventListener('click', function(e) {
                e.preventDefault();
                submitAnswer();
            });
            
            // Keyboard support
            document.addEventListener('keydown', function(e) {
                if (e.key >= '0' && e.key <= '9') {
                    e.preventDefault();
                    addNumber(e.key);
                } else if (e.key === 'Backspace') {
                    e.preventDefault();
                    deleteLastDigit();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    submitAnswer();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    clearAnswer();
                }
            });
        }
        
        function loadQuestion(idx) {
            console.log('Loading question', idx + 1);
            currentIndex = idx;
            const q = QUESTIONS[idx];
            
            // Load image with timestamp to prevent caching issues
            const imageUrl = 'display_color_image.php?id=' + q.id + '&t=' + Date.now();
            console.log('Image URL:', imageUrl);
            document.getElementById('testImage').src = imageUrl;
            
            // Update counters
            document.getElementById('currentNum').textContent = idx + 1;
            document.getElementById('badgeNum').textContent = idx + 1;
            
            // Restore previous answer if exists
            userAnswer = answers[q.id] || '';
            updateAnswerDisplay();
        }
        
        function addNumber(num) {
            if (userAnswer.length < 3) {
                userAnswer += num;
                updateAnswerDisplay();
                console.log('Answer:', userAnswer);
            }
        }
        
        function clearAnswer() {
            userAnswer = '';
            updateAnswerDisplay();
            console.log('Answer cleared');
        }
        
        function deleteLastDigit() {
            if (userAnswer.length > 0) {
                userAnswer = userAnswer.slice(0, -1);
                updateAnswerDisplay();
                console.log('Deleted last digit, answer:', userAnswer);
            }
        }
        
        function updateAnswerDisplay() {
            const display = document.getElementById('answerDisplay');
            if (userAnswer) {
                display.textContent = userAnswer;
                display.classList.remove('empty');
            } else {
                display.textContent = '-';
                display.classList.add('empty');
            }
        }
        
        function skipQuestion() {
            Swal.fire({
                title: 'Skip Question?',
                html: '<p>If you skip, this answer will be marked as <strong>incorrect</strong>.</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff9800',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Skip',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    const q = QUESTIONS[currentIndex];
                    answers[q.id] = '';
                    
                    if (currentIndex < TOTAL - 1) {
                        loadQuestion(currentIndex + 1);
                    } else {
                        completeTest();
                    }
                }
            });
        }
        
        function submitAnswer() {
            if (!userAnswer.trim()) {
                Swal.fire({
                    title: 'Enter Answer',
                    text: 'Please enter your answer before clicking OK.',
                    icon: 'info',
                    confirmButtonColor: '#0066cc'
                });
                return;
            }
            
            const q = QUESTIONS[currentIndex];
            answers[q.id] = userAnswer;
            console.log('Saved answer:', userAnswer, 'for question', q.id);
            
            if (currentIndex < TOTAL - 1) {
                loadQuestion(currentIndex + 1);
            } else {
                completeTest();
            }
        }
        
        function startTimer() {
            console.log('Timer started:', TIME_LIMIT, 'seconds');
            updateTimerDisplay();
            
            timerInterval = setInterval(function() {
                timeLeft--;
                updateTimerDisplay();
                
                if (timeLeft <= 0) {
                    console.log('Time up!');
                    clearInterval(timerInterval);
                    completeTest();
                }
            }, 1000);
        }
        
        function updateTimerDisplay() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            const timerEl = document.getElementById('timer');
            
            const display = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            timerEl.textContent = display;
            
            if (timeLeft <= 30) {
                timerEl.classList.add('warn');
            } else {
                timerEl.classList.remove('warn');
            }
        }
        
        function completeTest() {
            clearInterval(timerInterval);
            console.log('Test completed, submitting...');
            
            Swal.fire({
                title: 'Test Complete',
                html: '<p>Submitting your answers...</p>',
                icon: 'success',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                    submitTest();
                }
            });
        }
        
        function submitTest() {
            const formData = new FormData();
            formData.append('paper_id', PAPER_ID);
            formData.append('quiz_id', QUIZ_ID);
            formData.append('answers', JSON.stringify(answers));
            formData.append('time_taken', TIME_LIMIT - timeLeft);
            formData.append('attempt_id', ATTEMPT_ID);
            
            // Add student identifier based on type
            if (IS_PUBLIC_STUDENT) {
                formData.append('public_student_id', STUDENT_IDENTIFIER);
            } else {
                formData.append('student_id', STUDENT_IDENTIFIER);
            }
            
            console.log('Submitting:', {
                paper_id: PAPER_ID,
                quiz_id: QUIZ_ID,
                student_identifier: STUDENT_IDENTIFIER,
                is_public: IS_PUBLIC_STUDENT,
                answers: answers,
                time_taken: TIME_LIMIT - timeLeft,
                attempt_id: ATTEMPT_ID
            });
            
            fetch('submit_color_test.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Response:', data);
                if (data.success) {
                    Swal.close();
                    Swal.fire({
                        title: 'Submitted!',
                        text: 'Your test has been submitted successfully.',
                        icon: 'success',
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        // Redirect to appropriate result page based on student type
                        if (IS_PUBLIC_STUDENT) {
                            window.location.href = 'public_result.php?color_attempt=' + data.attempt_id + '&attempt_id=' + ATTEMPT_ID;
                        } else {
                            window.location.href = 'student_result.php?color_attempt=' + data.attempt_id + '&attempt_id=' + ATTEMPT_ID;
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: data.message || 'Error submitting test',
                        icon: 'error'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'Network error. Please try again.',
                    icon: 'error'
                });
            });
        }
        
        // Prevent accidental page navigation
        window.addEventListener('beforeunload', function(e) {
            if (Object.keys(answers).length > 0 && timeLeft > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</body>
</html>