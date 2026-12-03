<?php
$page_title = "Color Test";
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['student_id'])) {
    header('Location: exams.php');
    exit;
}

if (!isset($_GET['paper_id'])) {
    header("Location: exam_dashboard.php");
    exit;
}

$paper_id = intval($_GET['paper_id']);
$student_code = $_SESSION['student_code'];
$student_name = $_SESSION['student_name'];

$conn = getDBConnection();

// Get paper info
$paper_sql = "SELECT * FROM color_test_papers WHERE id = ?";
$paper_stmt = $conn->prepare($paper_sql);
$paper_stmt->bind_param("i", $paper_id);
$paper_stmt->execute();
$paper = $paper_stmt->get_result()->fetch_assoc();

if (!$paper) die("Paper not found");

// Get all questions for this paper
$q_sql = "SELECT * FROM color_test_questions WHERE paper_id = ? ORDER BY created_at ASC";
$q_stmt = $conn->prepare($q_sql);
$q_stmt->bind_param("i", $paper_id);
$q_stmt->execute();
$questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($questions)) die("No questions found");

$total_questions = count($questions);
$time_per_question = 12.5; // seconds
$total_time = 150; // 2:30 minutes = 150 seconds

// Prepare questions data
$qdata = array();
foreach ($questions as $idx => $q) {
    $qdata[] = array(
        'id' => intval($q['id']),
        'idx' => $idx,
        'correct_answer' => intval($q['correct_answer'])
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>색각 테스트</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }
        
        html, body {
            height: 100%;
            overflow: hidden;
        }
        
        body {
            font-family: 'Malgun Gothic', 'Apple SD Gothic Neo', Arial, sans-serif;
            background: #0066cc;
        }
        
        .header-bar {
            background: #0066cc;
            color: white;
            text-align: center;
            padding: 15px 20px;
            font-size: 20px;
            font-weight: 700;
            border-bottom: 3px solid #0052a3;
        }
        
        .test-container {
            height: calc(100vh - 60px);
            display: flex;
            background: #f5f5f5;
        }
        
        .left-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: white;
            position: relative;
        }
        
        .color-circle-wrapper {
            width: 100%;
            max-width: 400px;
            aspect-ratio: 1;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .color-image {
            width: 100%;
            height: auto;
            max-height: 85%;
            object-fit: contain;
            border-radius: 50%;
        }
        
        .question-number {
            position: absolute;
            bottom: 15px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 16px;
            font-weight: 600;
            color: #666;
        }
        
        .right-section {
            width: 420px;
            background: white;
            display: flex;
            flex-direction: column;
            padding: 20px;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            gap: 15px;
        }
        
        .student-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .student-photo {
            width: 60px;
            height: 75px;
            background: #f0f0f0;
            border: 2px solid #0066cc;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: hidden;
        }
        
        .student-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .student-info {
            flex: 1;
        }
        
        .student-id {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        
        .student-name {
            font-size: 18px;
            font-weight: 700;
            color: #000;
        }
        
        .student-date {
            font-size: 12px;
            color: #999;
            margin-top: 3px;
        }
        
        .timer-box {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        
        .timer-value {
            font-size: 48px;
            font-weight: 700;
            color: #000;
            font-family: 'Arial', sans-serif;
        }
        
        .timer-value.warning {
            color: #dc2626;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        .answer-display {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            min-height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .answer-number {
            font-size: 48px;
            font-weight: 700;
            color: #dc2626;
            min-width: 60px;
        }
        
        .numpad {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        
        .num-btn {
            aspect-ratio: 1;
            font-size: 24px;
            font-weight: 700;
            border: 2px solid #e0e0e0;
            background: white;
            color: #000;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.1s;
        }
        
        .num-btn:hover {
            background: #f5f5f5;
            border-color: #999;
        }
        
        .num-btn:active {
            transform: scale(0.95);
            background: #e0e0e0;
        }
        
        .num-btn.clear {
            background: #f5f5f5;
            color: #666;
            font-size: 20px;
        }
        
        .num-btn.back {
            background: white;
            color: #666;
            font-size: 20px;
        }
        
        .action-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        
        .btn-skip {
            padding: 18px;
            font-size: 18px;
            font-weight: 700;
            background: #ff8800;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
        }
        
        .btn-skip:hover {
            background: #ff6600;
        }
        
        .btn-skip:active {
            transform: scale(0.98);
        }
        
        .btn-ok {
            padding: 18px;
            font-size: 18px;
            font-weight: 700;
            background: #00aaff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
        }
        
        .btn-ok:hover {
            background: #0088cc;
        }
        
        .btn-ok:active {
            transform: scale(0.98);
        }
        
        .btn-ok:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        
        .btn-submit {
            padding: 18px;
            font-size: 18px;
            font-weight: 700;
            background: #22c55e;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
            width: 100%;
            margin-top: 10px;
        }
        
        .btn-submit:hover {
            background: #16a34a;
        }
        
        .btn-submit:active {
            transform: scale(0.98);
        }
        
        .completion-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.9);
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .completion-overlay.show {
            display: flex;
        }
        
        .completion-content {
            text-align: center;
            color: white;
        }
        
        .completion-icon {
            font-size: 100px;
            color: #10b981;
            margin-bottom: 20px;
        }
        
        .completion-text {
            font-size: 32px;
            font-weight: 700;
        }
        
        /* Mobile Responsive */
        @media (max-width: 1024px) {
            html, body {
                height: auto;
                min-height: 100%;
                overflow-y: auto;
                overflow-x: hidden;
                -webkit-overflow-scrolling: touch;
            }
            
            .test-container {
                flex-direction: column;
                height: auto;
                min-height: calc(100vh - 60px);
            }
            
            .left-section {
                flex: 0 0 auto;
                padding: 15px;
                min-height: 260px;
            }
            
            .right-section {
                width: 100%;
                padding: 15px;
                flex: 1;
            }
            
            .color-circle-wrapper {
                max-width: 320px;
            }
            
            .num-btn {
                max-height: 70px;
            }
        }
        
        @media (max-width: 768px) {
            .header-bar {
                font-size: 18px;
                padding: 12px 15px;
            }
            
            .test-container {
                height: auto;
            }
            
            .left-section {
                padding: 12px;
                min-height: 220px;
            }
            
            .right-section {
                padding: 12px;
                gap: 10px;
            }
            
            .color-circle-wrapper {
                max-width: 240px;
                padding: 12px;
            }
            
            .question-number {
                bottom: 10px;
                font-size: 14px;
            }
            
            .student-card {
                padding: 10px;
                gap: 10px;
            }
            
            .student-photo {
                width: 44px;
                height: 54px;
            }
            
            .student-id {
                font-size: 12px;
            }
            
            .student-name {
                font-size: 15px;
            }
            
            .student-date {
                font-size: 11px;
            }
            
            .timer-box {
                padding: 10px;
            }
            
            .timer-value {
                font-size: 32px;
            }
            
            .answer-display {
                padding: 12px;
                min-height: 56px;
            }
            
            .answer-number {
                font-size: 32px;
            }
            
            .numpad {
                gap: 6px;
            }
            
            .num-btn {
                font-size: 20px;
                max-height: 58px;
            }
            
            .btn-skip, .btn-ok, .btn-submit {
                font-size: 16px;
                padding: 13px;
            }
        }
        
        @media (max-width: 480px) {
            .color-circle-wrapper {
                max-width: 210px;
            }
            
            .left-section {
                min-height: 200px;
            }
            
            .timer-value {
                font-size: 28px;
            }
            
            .answer-display {
                min-height: 48px;
            }
            
            .answer-number {
                font-size: 28px;
            }
            
            .numpad {
                gap: 5px;
            }
            
            .num-btn {
                font-size: 18px;
                max-height: 48px;
            }
            
            .btn-skip, .btn-ok, .btn-submit {
                font-size: 14px;
                padding: 11px;
            }
            
            .action-row {
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="header-bar">색각 테스트</div>
    
    <div class="test-container">
        <div class="left-section">
            <div class="color-circle-wrapper">
                <img src="" class="color-image" id="colorImage" alt="Color Test">
                <div class="question-number">
                    <span id="currentQ">1</span> / <?php echo $total_questions; ?>
                </div>
            </div>
        </div>
        
        <div class="right-section">
            <div class="student-card">
                <div class="student-photo">
                    <?php if (isset($_SESSION['student_image']) && $_SESSION['student_image']): ?>
                        <img src="<?php echo getStudentImageURL($_SESSION['student_image']); ?>" 
                             alt="Student">
                    <?php else: ?>
                        <i class="fas fa-user" style="font-size: 28px; color: #9ca3af;"></i>
                    <?php endif; ?>
                </div>
                <div class="student-info">
                    <div class="student-id"><?php echo htmlspecialchars($student_code); ?></div>
                    <div class="student-name"><?php echo htmlspecialchars($student_name); ?></div>
                    <div class="student-date"><?php echo date('Y.m.d'); ?></div>
                </div>
            </div>
            
            <div class="timer-box">
                <div class="timer-value" id="timer">2:30</div>
            </div>
            
            <div class="answer-display">
                <div class="answer-number" id="answerDisplay"></div>
            </div>
            
            <div class="numpad">
                <button class="num-btn" onclick="pressNum('1')">1</button>
                <button class="num-btn" onclick="pressNum('2')">2</button>
                <button class="num-btn" onclick="pressNum('3')">3</button>
                <button class="num-btn" onclick="pressNum('4')">4</button>
                <button class="num-btn" onclick="pressNum('5')">5</button>
                <button class="num-btn" onclick="pressNum('6')">6</button>
                <button class="num-btn" onclick="pressNum('7')">7</button>
                <button class="num-btn" onclick="pressNum('8')">8</button>
                <button class="num-btn" onclick="pressNum('9')">9</button>
                <button class="num-btn clear" onclick="pressNum('C')">C</button>
                <button class="num-btn" onclick="pressNum('0')">0</button>
                <button class="num-btn back" onclick="pressNum('←')">←</button>
            </div>
            
            <div class="action-row">
                <button class="btn-skip" onclick="skipQuestion()">SKIP</button>
                <button class="btn-ok" id="okButton" onclick="submitAnswer()" disabled>OK</button>
            </div>
            
            <button class="btn-submit" id="submitButton" onclick="finishTest()" style="display: none;">SUBMIT TEST</button>
        </div>
    </div>
    
    <div class="completion-overlay" id="completionOverlay">
        <div class="completion-content">
            <div class="completion-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="completion-text">Test Completed!</div>
        </div>
    </div>

    <script>
        const QUESTIONS = <?php echo json_encode($qdata); ?>;
        const PAPER_ID = <?php echo $paper_id; ?>;
        const STUDENT_CODE = '<?php echo $student_code; ?>';
        const TOTAL_TIME = <?php echo $total_time; ?>;
        const TIME_PER_Q = <?php echo $time_per_question; ?>;
        const TOTAL_Q = <?php echo $total_questions; ?>;
        
        let currentIdx = 0;
        let answers = {};
        let inputVal = '';
        let timeLeft = TOTAL_TIME;
        let qTimer = null;
        let mainTimer = null;
        let allQuestionsAnswered = false;
        
        document.addEventListener('DOMContentLoaded', function() {
            loadQ(0);
            startMainTimer();
        });
        
        function loadQ(idx) {
            if (idx >= TOTAL_Q) {
                showSubmitButton();
                return;
            }
            
            currentIdx = idx;
            inputVal = answers[QUESTIONS[idx].id] !== undefined && answers[QUESTIONS[idx].id] !== -1 
                ? String(answers[QUESTIONS[idx].id]) 
                : '';
            updateDisplay();
            
            const q = QUESTIONS[idx];
            document.getElementById('colorImage').src = 'display_color_image.php?id=' + q.id;
            document.getElementById('currentQ').textContent = idx + 1;
            
            clearTimeout(qTimer);
            qTimer = setTimeout(() => {
                autoNext();
            }, TIME_PER_Q * 1000);
        }
        
        function pressNum(key) {
            if (key === 'C') {
                inputVal = '';
            } else if (key === '←') {
                inputVal = inputVal.slice(0, -1);
            } else if (key >= '0' && key <= '9') {
                if (inputVal.length < 2) {
                    inputVal += key;
                }
            }
            updateDisplay();
        }
        
        function updateDisplay() {
            document.getElementById('answerDisplay').textContent = inputVal || '';
            document.getElementById('okButton').disabled = inputVal === '';
        }
        
        function submitAnswer() {
            if (inputVal === '') return;
            
            clearTimeout(qTimer);
            const q = QUESTIONS[currentIdx];
            answers[q.id] = parseInt(inputVal);
            
            currentIdx++;
            if (currentIdx < TOTAL_Q) {
                loadQ(currentIdx);
            } else {
                showSubmitButton();
            }
        }
        
        function skipQuestion() {
            if (!confirm('If you skip this question, it will be marked as incorrect. Continue?')) {
                return;
            }
            
            clearTimeout(qTimer);
            const q = QUESTIONS[currentIdx];
            answers[q.id] = -1;
            
            currentIdx++;
            if (currentIdx < TOTAL_Q) {
                loadQ(currentIdx);
            } else {
                showSubmitButton();
            }
        }
        
        function autoNext() {
            const q = QUESTIONS[currentIdx];
            if (inputVal !== '') {
                answers[q.id] = parseInt(inputVal);
            } else {
                answers[q.id] = -1;
            }
            
            currentIdx++;
            if (currentIdx < TOTAL_Q) {
                loadQ(currentIdx);
            } else {
                showSubmitButton();
            }
        }
        
        function showSubmitButton() {
            allQuestionsAnswered = true;
            document.getElementById('colorImage').style.opacity = '0.3';
            document.querySelector('.action-row').style.display = 'none';
            document.getElementById('submitButton').style.display = 'block';
            inputVal = '';
            updateDisplay();
        }
        
        function startMainTimer() {
            updateTimer();
            mainTimer = setInterval(() => {
                timeLeft--;
                updateTimer();
                
                if (timeLeft <= 0) {
                    clearInterval(mainTimer);
                    clearTimeout(qTimer);
                    finishTest();
                }
            }, 1000);
        }
        
        function updateTimer() {
            const m = Math.floor(timeLeft / 60);
            const s = timeLeft % 60;
            const display = m + ':' + String(s).padStart(2, '0');
            const timerEl = document.getElementById('timer');
            timerEl.textContent = display;
            
            if (timeLeft <= 30) {
                timerEl.classList.add('warning');
            }
        }
        
        function finishTest() {
            clearInterval(mainTimer);
            clearTimeout(qTimer);
            
            // Ensure all questions have an answer
            QUESTIONS.forEach(q => {
                if (answers[q.id] === undefined) {
                    answers[q.id] = -1;
                }
            });
            
            document.getElementById('completionOverlay').classList.add('show');
            
            const fd = new FormData();
            fd.append('paper_id', PAPER_ID);
            fd.append('student_code', STUDENT_CODE);
            fd.append('answers', JSON.stringify(answers));
            fd.append('time_taken', TOTAL_TIME - timeLeft);
            
            fetch('submit_color_test.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    setTimeout(() => {
                        window.location.href = 'color_test_result.php?attempt_id=' + d.attempt_id;
                    }, 2000);
                } else {
                    alert('Error: ' + d.message);
                }
            })
            .catch(e => {
                console.error(e);
                alert('Error submitting test');
            });
        }
        
        document.addEventListener('keydown', function(e) {
            if (allQuestionsAnswered && e.key === 'Enter') {
                e.preventDefault();
                finishTest();
                return;
            }
            
            if (e.key >= '0' && e.key <= '9') {
                pressNum(e.key);
            } else if (e.key === 'Backspace') {
                e.preventDefault();
                pressNum('←');
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (!document.getElementById('okButton').disabled) {
                    submitAnswer();
                }
            }
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (!allQuestionsAnswered && timeLeft > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</body>
</html>
<?php
$paper_stmt->close();
$q_stmt->close();
$conn->close();
?>