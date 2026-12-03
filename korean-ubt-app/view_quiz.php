<?php
$page_title = "Take Quiz";
require_once 'config.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_GET['quiz_id'])) {
    header("Location: quizzes.php");
    exit;
}

$quiz_id = intval($_GET['quiz_id']);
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
    header("Location: quizzes.php");
    exit;
}

// Get all questions with options
$questions_sql = "SELECT q.*, qi.id as image_id 
                  FROM questions q 
                  LEFT JOIN question_images qi ON q.id = qi.question_id
                  WHERE q.quiz_id = ? 
                  ORDER BY q.order_number ASC";
$questions_stmt = $conn->prepare($questions_sql);
$questions_stmt->bind_param("i", $quiz_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();
$questions = $questions_result->fetch_all(MYSQLI_ASSOC);

// Get all options for all questions
$question_ids = array_column($questions, 'id');
$options_data = [];
$option_images_data = [];

foreach ($question_ids as $q_id) {
    $opt_sql = "SELECT * FROM options WHERE question_id = ? ORDER BY id";
    $opt_stmt = $conn->prepare($opt_sql);
    $opt_stmt->bind_param("i", $q_id);
    $opt_stmt->execute();
    $opt_result = $opt_stmt->get_result();
    $options_data[$q_id] = $opt_result->fetch_all(MYSQLI_ASSOC);
    $opt_stmt->close();
    
    // Get option images
    foreach ($options_data[$q_id] as $option) {
        $opt_img_sql = "SELECT id, image_name FROM option_images WHERE option_id = ?";
        $opt_img_stmt = $conn->prepare($opt_img_sql);
        $opt_img_stmt->bind_param("i", $option['id']);
        $opt_img_stmt->execute();
        $opt_img_result = $opt_img_stmt->get_result();
        if ($opt_img = $opt_img_result->fetch_assoc()) {
            $option_images_data[$option['id']] = $opt_img;
        }
        $opt_img_stmt->close();
    }
}

$total_questions = count($questions);
$time_limit_seconds = $quiz['time_limit'] * 60; // Convert minutes to seconds
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?> - Quiz</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --blue: #003a66;
            --light: #f5f7fa;
            --border: #d2d7de;
            --btn: #6366f1;
            --btn-hover: #4f46e5;
            --card-bg: #fff;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
        }

        html, body {
            height: 100%;
            margin: 0;
            background: var(--light);
        }

        .wrapper {
            max-width: 1200px;
            margin: 18px auto;
            padding: 16px;
            background: transparent;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 4px solid var(--btn);
            border-bottom: 1px solid var(--border);
            background: #fff;
            padding: 12px 20px;
            border-radius: 8px 8px 0 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .title {
            font-weight: 700;
            font-size: 1.25rem;
            color: var(--blue);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .timer-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .timer {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--btn);
            font-family: 'Courier New', monospace;
            background: var(--light);
            padding: 8px 16px;
            border-radius: 8px;
        }

        .timer.warning {
            color: var(--danger);
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .progress-info {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            color: #666;
        }

        /* Container */
        .container {
            display: flex;
            gap: 16px;
            background: #fff;
            border: 1px solid var(--border);
            border-top: none;
            padding: 20px;
            border-radius: 0 0 8px 8px;
            min-height: 500px;
        }

        /* Left Area */
        .left {
            flex: 1;
            min-width: 0;
        }

        .question-number {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 12px;
            color: var(--blue);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .question-badge {
            background: var(--btn);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
        }

        .question-card {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            background: var(--card-bg);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .question-bubble {
            border-radius: 10px;
            padding: 20px;
            border: 1px solid var(--border);
            background: linear-gradient(180deg, #fff, #fbfdff);
        }

        .question-text {
            line-height: 1.8;
            color: #222;
            font-size: 1.05rem;
            margin-bottom: 16px;
        }

        .question-media {
            margin-top: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .question-image {
            max-width: 100%;
            max-height: 400px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .question-audio {
            width: 100%;
            max-width: 500px;
            border-radius: 8px;
        }

        /* Right Area - Options */
        .right {
            width: 320px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .option {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border: 2px solid var(--border);
            padding: 14px;
            border-radius: 10px;
            background: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .option:hover {
            border-color: var(--btn);
            background: #f8f9ff;
            transform: translateX(-2px);
        }

        .option.selected {
            border-color: var(--btn);
            background: linear-gradient(135deg, #f0f1ff 0%, #f8f9ff 100%);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
        }

        .opt-left {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            flex: 1;
        }

        .circle {
            min-width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #666;
            background: white;
            transition: all 0.3s ease;
        }

        .option.selected .circle {
            background: var(--btn);
            color: white;
            border-color: var(--btn);
        }

        .opt-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .opt-text {
            font-size: 15px;
            line-height: 1.5;
            color: #333;
        }

        .option-image {
            max-width: 100%;
            max-height: 120px;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        .option-audio {
            width: 100%;
        }

        /* Navigation */
        .nav {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .btn {
            flex: 1;
            max-width: 200px;
            padding: 14px 24px;
            border-radius: 8px;
            border: none;
            background: var(--btn);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn:hover {
            background: var(--btn-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn.secondary {
            background: transparent;
            border: 2px solid var(--btn);
            color: var(--btn);
        }

        .btn.secondary:hover {
            background: var(--btn);
            color: white;
        }

        .btn.submit {
            background: var(--success);
            max-width: 250px;
        }

        .btn.submit:hover {
            background: #059669;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Question List Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 600px;
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 2px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: white;
            z-index: 10;
        }

        .modal-header h2 {
            margin: 0;
            color: var(--blue);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: #999;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .close-modal:hover {
            background: var(--light);
            color: var(--danger);
        }

        .modal-body {
            padding: 20px;
        }

        .question-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 10px;
        }

        .question-item {
            aspect-ratio: 1;
            border: 2px solid var(--border);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .question-item:hover {
            border-color: var(--btn);
            transform: scale(1.05);
        }

        .question-item.answered {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        .question-item.current {
            background: var(--btn);
            color: white;
            border-color: var(--btn);
        }

        /* Short Answer Input */
        .short-answer-input {
            width: 100%;
            padding: 14px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .short-answer-input:focus {
            outline: none;
            border-color: var(--btn);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        /* Responsive */
        @media (max-width: 900px) {
            .wrapper {
                margin: 8px;
                padding: 8px;
            }

            .container {
                flex-direction: column;
            }

            .right {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            .nav {
                flex-direction: column;
            }

            .btn {
                max-width: 100%;
            }
        }

        @media (max-width: 480px) {
            .title {
                font-size: 1rem;
            }

            .timer {
                font-size: 1.2rem;
                padding: 6px 12px;
            }

            .option {
                padding: 10px;
            }

            .circle {
                min-width: 35px;
                height: 35px;
            }
        }

        /* Alert Messages */
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert-info {
            background: #e0e7ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Header -->
        <div class="header">
            <div class="title">
                <i class="fas fa-clipboard-list"></i>
                <?php echo htmlspecialchars($quiz['title']); ?>
            </div>
            <div class="timer-container">
                <div class="progress-info">
                    <span id="questionProgress">1 / <?php echo $total_questions; ?></span>
                </div>
                <div class="timer" id="timer">
                    <?php 
                    $hours = floor($quiz['time_limit'] / 60);
                    $minutes = $quiz['time_limit'] % 60;
                    echo sprintf('%02d : %02d : 00', $hours, $minutes); 
                    ?>
                </div>
            </div>
        </div>

        <!-- Quiz Instructions -->
        <?php if ($quiz['terms_conditions']): ?>
        <div class="alert alert-info" style="margin-top: 16px;">
            <i class="fas fa-info-circle"></i>
            <div><?php echo nl2br(htmlspecialchars($quiz['terms_conditions'])); ?></div>
        </div>
        <?php endif; ?>

        <!-- Main Container -->
        <div class="container" role="main">
            <!-- Left - Question Area -->
            <div class="left">
                <div class="question-number">
                    <span id="currentQuestionNumber">Question 1</span>
                    <span class="question-badge" id="questionType">Multiple Choice</span>
                    <span class="question-badge" style="background: var(--success);" id="questionPoints">1 Point</span>
                </div>
                
                <div class="question-card">
                    <div class="question-bubble" id="questionContent">
                        <!-- Question content will be loaded here by JavaScript -->
                    </div>
                </div>
            </div>

            <!-- Right - Options Area -->
            <div class="right" id="optionsContainer">
                <!-- Options will be loaded here by JavaScript -->
            </div>
        </div>

        <!-- Navigation Buttons -->
        <div class="nav">
            <button class="btn secondary" id="prevBtn" disabled>
                <i class="fas fa-chevron-left"></i> Previous
            </button>
            <button class="btn secondary" id="listBtn">
                <i class="fas fa-list"></i> Question List
            </button>
            <button class="btn" id="nextBtn">
                Next <i class="fas fa-chevron-right"></i>
            </button>
            <button class="btn submit" id="submitBtn" style="display: none;">
                <i class="fas fa-check-circle"></i> Submit Quiz
            </button>
        </div>
    </div>

    <!-- Question List Modal -->
    <div class="modal" id="questionListModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-list"></i> Question List</h2>
                <button class="close-modal" id="closeModal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="question-grid" id="questionGrid">
                    <!-- Question grid items will be generated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script>
        // Quiz Data
        const quizData = <?php echo json_encode([
            'quiz_id' => $quiz['id'],
            'title' => $quiz['title'],
            'time_limit' => $time_limit_seconds,
            'total_questions' => $total_questions,
            'questions' => array_map(function($q) use ($options_data, $option_images_data) {
                return [
                    'id' => $q['id'],
                    'text' => $q['question_text'],
                    'type' => $q['question_type'],
                    'points' => $q['points'],
                    'image_id' => $q['image_id'],
                    'audio_path' => $q['audio_path'],
                    'options' => array_map(function($opt) use ($option_images_data) {
                        return [
                            'id' => $opt['id'],
                            'text' => $opt['option_text'],
                            'is_correct' => $opt['is_correct'],
                            'image_id' => $option_images_data[$opt['id']]['id'] ?? null,
                            'audio_path' => $opt['audio_path']
                        ];
                    }, $options_data[$q['id']] ?? [])
                ];
            }, $questions)
        ]); ?>;

        // Quiz State
        let currentQuestion = 0;
        let answers = {};
        let timeRemaining = quizData.time_limit;
        let timerInterval;

        // Initialize Quiz
        document.addEventListener('DOMContentLoaded', function() {
            loadQuestion(currentQuestion);
            generateQuestionGrid();
            startTimer();
        });

        // Load Question
        function loadQuestion(index) {
            const question = quizData.questions[index];
            currentQuestion = index;

            // Update question number and info
            document.getElementById('currentQuestionNumber').textContent = `Question ${index + 1}`;
            document.getElementById('questionProgress').textContent = `${index + 1} / ${quizData.total_questions}`;
            
            // Update question type badge
            const typeText = question.type === 'multiple' ? 'Multiple Choice' : 
                           question.type === 'true-false' ? 'True/False' : 'Short Answer';
            document.getElementById('questionType').textContent = typeText;
            document.getElementById('questionPoints').textContent = `${question.points} Point${question.points > 1 ? 's' : ''}`;

            // Load question content
            let questionHTML = `<p class="question-text">${escapeHtml(question.text)}</p>`;
            
            // Add media if exists
            if (question.image_id || question.audio_path) {
                questionHTML += '<div class="question-media">';
                
                if (question.image_id) {
                    questionHTML += `<img src="get_image.php?id=${question.image_id}" alt="Question Image" class="question-image">`;
                }
                
                if (question.audio_path) {
                    questionHTML += `
                        <audio controls class="question-audio">
                            <source src="${question.audio_path}" type="audio/mpeg">
                            Your browser does not support the audio element.
                        </audio>
                    `;
                }
                
                questionHTML += '</div>';
            }
            
            document.getElementById('questionContent').innerHTML = questionHTML;

            // Load options
            loadOptions(question);

            // Update navigation buttons
            document.getElementById('prevBtn').disabled = (index === 0);
            
            if (index === quizData.total_questions - 1) {
                document.getElementById('nextBtn').style.display = 'none';
                document.getElementById('submitBtn').style.display = 'flex';
            } else {
                document.getElementById('nextBtn').style.display = 'flex';
                document.getElementById('submitBtn').style.display = 'none';
            }
        }

        // Load Options
        function loadOptions(question) {
            const container = document.getElementById('optionsContainer');
            container.innerHTML = '';

            if (question.type === 'short') {
                // Short answer input
                const inputHTML = `
                    <div style="width: 100%;">
                        <textarea 
                            class="short-answer-input" 
                            placeholder="Type your answer here..." 
                            rows="6"
                            id="shortAnswer"
                        >${answers[question.id] || ''}</textarea>
                    </div>
                `;
                container.innerHTML = inputHTML;
                
                document.getElementById('shortAnswer').addEventListener('input', function(e) {
                    answers[question.id] = e.target.value;
                    updateQuestionGrid();
                });
            } else {
                // Multiple choice or True/False
                question.options.forEach((option, idx) => {
                    const isSelected = answers[question.id] === option.id;
                    
                    let optionHTML = `
                        <label class="option ${isSelected ? 'selected' : ''}" data-option-id="${option.id}" tabindex="0">
                            <div class="opt-left">
                                <div class="circle">${idx + 1}</div>
                                <div class="opt-content">
                                    <div class="opt-text">${escapeHtml(option.text)}</div>
                    `;
                    
                    // Add option image if exists
                    if (option.image_id) {
                        optionHTML += `<img src="get_option_image.php?id=${option.image_id}" alt="Option Image" class="option-image">`;
                    }
                    
                    // Add option audio if exists
                    if (option.audio_path) {
                        optionHTML += `
                            <audio controls class="option-audio">
                                <source src="${option.audio_path}" type="audio/mpeg">
                            </audio>
                        `;
                    }
                    
                    optionHTML += `
                                </div>
                            </div>
                            <input type="radio" name="choice" value="${option.id}" ${isSelected ? 'checked' : ''} style="display:none;">
                        </label>
                    `;
                    
                    container.innerHTML += optionHTML;
                });

                // Add click handlers
                container.querySelectorAll('.option').forEach(opt => {
                    opt.addEventListener('click', function() {
                        selectOption(this);
                    });
                    
                    opt.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            selectOption(this);
                        }
                    });
                });
            }
        }

        // Select Option
        function selectOption(element) {
            const question = quizData.questions[currentQuestion];
            const optionId = parseInt(element.getAttribute('data-option-id'));
            
            // Remove selected class from all options
            document.querySelectorAll('.option').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
            
            // Save answer
            answers[question.id] = optionId;
            
            // Update question grid
            updateQuestionGrid();
        }

        // Generate Question Grid
        function generateQuestionGrid() {
            const grid = document.getElementById('questionGrid');
            grid.innerHTML = '';
            
            quizData.questions.forEach((q, idx) => {
                const item = document.createElement('div');
                item.className = 'question-item';
                item.textContent = idx + 1;
                
                if (answers[q.id]) {
                    item.classList.add('answered');
                }
                
                if (idx === currentQuestion) {
                    item.classList.add('current');
                }
                
                item.addEventListener('click', () => {
                    loadQuestion(idx);
                    document.getElementById('questionListModal').classList.remove('show');
                });
                
                grid.appendChild(item);
            });
        }

        // Update Question Grid
        function updateQuestionGrid() {
            generateQuestionGrid();
        }

        // Timer
        function startTimer() {
            timerInterval = setInterval(() => {
                timeRemaining--;
                
                const hours = Math.floor(timeRemaining / 3600);
                const minutes = Math.floor((timeRemaining % 3600) / 60);
                const seconds = timeRemaining % 60;
                
                const timerElement = document.getElementById('timer');
                timerElement.textContent = `${pad(hours)} : ${pad(minutes)} : ${pad(seconds)}`;
                
                // Warning when 5 minutes left
                if (timeRemaining <= 300 && timeRemaining > 0) {
                    timerElement.classList.add('warning');
                }
                
                // Time's up
                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    submitQuiz(true);
                }
            }, 1000);
        }

        function pad(num) {
            return num.toString().padStart(2, '0');
        }

        // Navigation
        document.getElementById('prevBtn').addEventListener('click', () => {
            if (currentQuestion > 0) {
                loadQuestion(currentQuestion - 1);
            }
        });

        document.getElementById('nextBtn').addEventListener('click', () => {
            if (currentQuestion < quizData.total_questions - 1) {
                loadQuestion(currentQuestion + 1);
            }
        });

        // Question List Modal
        document.getElementById('listBtn').addEventListener('click', () => {
            document.getElementById('questionListModal').classList.add('show');
            generateQuestionGrid();
        });

        document.getElementById('closeModal').addEventListener('click', () => {
            document.getElementById('questionListModal').classList.remove('show');
        });

        document.getElementById('questionListModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('questionListModal')) {
                document.getElementById('questionListModal').classList.remove('show');
            }
        });

        // Submit Quiz
        document.getElementById('submitBtn').addEventListener('click', () => {
            submitQuiz(false);
        });

        function submitQuiz(timeUp) {
            const answeredCount = Object.keys(answers).length;
            const unansweredCount = quizData.total_questions - answeredCount;
            
            let message = `You have answered ${answeredCount} out of ${quizData.total_questions} questions.`;
            
            if (unansweredCount > 0) {
                message += `\n\n${unansweredCount} question(s) remain unanswered.`;
            }
            
            if (timeUp) {
                message = 'Time is up!\n\n' + message;
            } else {
                message += '\n\nAre you sure you want to submit?';
            }
            
            if (timeUp || confirm(message)) {
                // Clear timer
                clearInterval(timerInterval);
                
                // Prepare submission data
                const formData = new FormData();
                formData.append('quiz_id', quizData.quiz_id);
                formData.append('answers', JSON.stringify(answers));
              formData.append('time_taken', quizData.time_limit - timeRemaining);
                
                // Submit to server
                fetch('submit_quiz.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'quiz_result.php?attempt_id=' + data.attempt_id;
                    } else {
                        alert('Error submitting quiz: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while submitting the quiz.');
                });
            }
        }

        // Utility function
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Prevent accidental page refresh
        window.addEventListener('beforeunload', (e) => {
            if (Object.keys(answers).length > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            // Arrow keys for navigation
            if (e.key === 'ArrowLeft' && currentQuestion > 0) {
                loadQuestion(currentQuestion - 1);
            } else if (e.key === 'ArrowRight' && currentQuestion < quizData.total_questions - 1) {
                loadQuestion(currentQuestion + 1);
            }
            
            // Number keys for options (1-4)
            if (e.key >= '1' && e.key <= '4') {
                const question = quizData.questions[currentQuestion];
                if (question.type !== 'short') {
                    const optionIndex = parseInt(e.key) - 1;
                    const options = document.querySelectorAll('.option');
                    if (options[optionIndex]) {
                        selectOption(options[optionIndex]);
                    }
                }
            }
        });
    </script>
</body>
</html>