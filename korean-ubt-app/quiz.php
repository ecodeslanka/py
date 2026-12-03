<?php
require_once 'config.php';

if (!isset($_GET['quiz_id'])) {
    die("Quiz ID required");
}

$quiz_id = intval($_GET['quiz_id']);
$conn = getDBConnection();

$quiz_sql = "SELECT * FROM quizzes WHERE id = ? AND status = 'active'";
$stmt = $conn->prepare($quiz_sql);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$quiz) {
    die("Quiz not found or inactive");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Malgun Gothic', 'Apple SD Gothic Neo', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 500px;
            width: 100%;
            padding: 40px;
            animation: slideUp 0.5s ease;
        }
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo i {
            font-size: 60px;
            color: #667eea;
            margin-bottom: 10px;
        }
        h1 {
            color: #1f2937;
            font-size: 28px;
            text-align: center;
            margin-bottom: 10px;
        }
        .quiz-title {
            text-align: center;
            color: #6b7280;
            font-size: 18px;
            margin-bottom: 30px;
            padding: 15px;
            background: #f3f4f6;
            border-radius: 10px;
            font-weight: 600;
        }
        .info-box {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
        }
        .info-box p {
            color: #1e40af;
            font-size: 14px;
            line-height: 1.6;
            margin: 5px 0;
        }
        .info-box i {
            margin-right: 8px;
            color: #3b82f6;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }
        label .required {
            color: #dc2626;
        }
        input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            font-family: inherit;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        input::placeholder {
            color: #9ca3af;
        }
        .error {
            color: #dc2626;
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }
        .error.show {
            display: block;
        }
        button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        button:active {
            transform: translateY(0);
        }
        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .footer {
            text-align: center;
            margin-top: 25px;
            color: #6b7280;
            font-size: 13px;
        }
        
        @media (max-width: 640px) {
            .container {
                padding: 30px 20px;
            }
            h1 {
                font-size: 24px;
            }
            .quiz-title {
                font-size: 16px;
            }
            .logo i {
                font-size: 50px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <h1>Welcome to Quiz</h1>
        <div class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></div>
        
        <div class="info-box">
            <p><i class="fas fa-clock"></i> Duration: <strong><?php echo $quiz['time_limit']; ?> minutes</strong></p>
            <p><i class="fas fa-question-circle"></i> Total Questions: <strong><?php echo $quiz['total_questions']; ?></strong></p>
            <p><i class="fas fa-redo"></i> Attempts Allowed: <strong><?php echo $quiz['can_do_paper']; ?></strong></p>
        </div>
        
        <form id="entryForm" onsubmit="startQuiz(event)">
            <div class="form-group">
                <label for="mobile">Mobile Number <span class="required">*</span></label>
                <input 
                    type="tel" 
                    id="mobile" 
                    name="mobile" 
                    placeholder="07XXXXXXXX" 
                    pattern="[0-9]{10}"
                    required
                    maxlength="10"
                >
                <div class="error" id="mobileError">Please enter a valid 10-digit mobile number</div>
            </div>
            
            <div class="form-group">
                <label for="name">Student Name <span class="required">*</span></label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    placeholder="Enter your full name" 
                    required
                    minlength="3"
                >
                <div class="error" id="nameError">Please enter your name (at least 3 characters)</div>
            </div>
            
            <button type="submit" id="startBtn">
                <i class="fas fa-play-circle"></i> Start Quiz
            </button>
        </form>
        
        <div class="footer">
            <p>© 2024 DREAM KOREAN ACADEMY</p>
        </div>
    </div>
    
    <script>
        const QUIZ_ID = <?php echo $quiz_id; ?>;
        
        function validateMobile(mobile) {
            return /^[0-9]{10}$/.test(mobile);
        }
        
        function validateName(name) {
            return name.trim().length >= 3;
        }
        
        function startQuiz(e) {
            e.preventDefault();
            
            const mobile = document.getElementById('mobile').value.trim();
            const name = document.getElementById('name').value.trim();
            const startBtn = document.getElementById('startBtn');
            const mobileError = document.getElementById('mobileError');
            const nameError = document.getElementById('nameError');
            
            // Reset errors
            mobileError.classList.remove('show');
            nameError.classList.remove('show');
            
            let hasError = false;
            
            // Validate mobile
            if (!validateMobile(mobile)) {
                mobileError.classList.add('show');
                hasError = true;
            }
            
            // Validate name
            if (!validateName(name)) {
                nameError.classList.add('show');
                hasError = true;
            }
            
            if (hasError) {
                return;
            }
            
            // Disable button
            startBtn.disabled = true;
            startBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Starting...';
            
            // Save to session and redirect
            const formData = new FormData();
            formData.append('quiz_id', QUIZ_ID);
            formData.append('mobile', mobile);
            formData.append('name', name);
            
            fetch('start_common_quiz.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'vquiz.php?quiz_id=' + QUIZ_ID;
                } else {
                    alert(data.message || 'Error starting quiz');
                    startBtn.disabled = false;
                    startBtn.innerHTML = '<i class="fas fa-play-circle"></i> Start Quiz';
                }
            })
            .catch(err => {
                alert('Error: ' + err.message);
                startBtn.disabled = false;
                startBtn.innerHTML = '<i class="fas fa-play-circle"></i> Start Quiz';
            });
        }
        
        // Auto-format mobile number
        document.getElementById('mobile').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').substring(0, 10);
        });
    </script>
</body>
</html>