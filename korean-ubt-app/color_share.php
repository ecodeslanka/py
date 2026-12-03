<?php
require_once 'config.php';

if (!isset($_GET['paper_id'])) {
    die("Color test link is invalid (paper ID missing).");
}

$paper_id = intval($_GET['paper_id']);
$conn = getDBConnection();

// Get the color test paper
$paper_sql = "SELECT * FROM color_test_papers WHERE id = ?";
$paper_stmt = $conn->prepare($paper_sql);
$paper_stmt->bind_param("i", $paper_id);
$paper_stmt->execute();
$paper = $paper_stmt->get_result()->fetch_assoc();
$paper_stmt->close();

if (!$paper) {
    die("Color test not found.");
}

// Count questions in this paper
$q_count_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM color_test_questions WHERE paper_id = ?");
$q_count_stmt->bind_param("i", $paper_id);
$q_count_stmt->execute();
$q_count = $q_count_stmt->get_result()->fetch_assoc()['cnt'];
$q_count_stmt->close();

if ($q_count == 0) {
    die("This color test has no questions yet. Please contact the academy.");
}

$conn->close();

$time_per_question = 12.5; // seconds
$estimated_minutes = ceil(($q_count * $time_per_question) / 60);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($paper['paper_name']); ?> - Color Test</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            font-family: 'Malgun Gothic', 'Apple SD Gothic Neo', Arial, sans-serif;
            background: linear-gradient(135deg, #0066cc 0%, #004999 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: #fff;
            border-radius: 16px;
            padding: 36px 30px;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 20px 50px rgba(0,0,0,0.25);
        }
        .logo { text-align: center; font-size: 46px; color: #0066cc; margin-bottom: 14px; }
        h1 { text-align: center; font-size: 22px; color: #111827; margin-bottom: 4px; }
        .quiz-title { text-align: center; font-size: 15px; color: #6b7280; margin-bottom: 20px; font-weight: 600; }
        .info-box {
            background: #f0f6ff; border: 1px solid #cfe2ff; border-radius: 10px;
            padding: 14px 16px; margin-bottom: 22px; font-size: 13.5px; color: #1e3a8a;
        }
        .info-box p { margin: 4px 0; display: flex; align-items: center; gap: 8px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 6px; }
        .required { color: #dc2626; }
        input {
            width: 100%; padding: 12px 14px; border: 2px solid #e5e7eb; border-radius: 10px;
            font-size: 15px; outline: none; transition: border-color 0.15s;
        }
        input:focus { border-color: #0066cc; }
        .error { color: #dc2626; font-size: 12.5px; margin-top: 5px; display: none; }
        .error.show { display: block; }
        button {
            width: 100%; padding: 14px; font-size: 16px; font-weight: 700; color: #fff;
            background: linear-gradient(135deg, #0066cc 0%, #004999 100%);
            border: none; border-radius: 10px; cursor: pointer; margin-top: 6px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        button:disabled { opacity: 0.7; cursor: not-allowed; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo"><i class="fas fa-eye"></i></div>
        <h1>Color Vision Test</h1>
        <div class="quiz-title"><?php echo htmlspecialchars($paper['paper_name']); ?></div>

        <div class="info-box">
            <p><i class="fas fa-question-circle"></i> Total Questions: <strong><?php echo $q_count; ?></strong></p>
            <p><i class="fas fa-clock"></i> Estimated Time: <strong>~<?php echo $estimated_minutes; ?> min</strong></p>
        </div>

        <form id="entryForm" onsubmit="startTest(event)">
            <div class="form-group">
                <label for="mobile">Mobile Number <span class="required">*</span></label>
                <input type="tel" id="mobile" name="mobile" placeholder="07XXXXXXXX" pattern="[0-9]{10}" required maxlength="10">
                <div class="error" id="mobileError">Please enter a valid 10-digit mobile number</div>
            </div>

            <div class="form-group">
                <label for="name">Your Name <span class="required">*</span></label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required minlength="3">
                <div class="error" id="nameError">Please enter your name (at least 3 characters)</div>
            </div>

            <button type="submit" id="startBtn">
                <i class="fas fa-play-circle"></i> Start Color Test
            </button>
        </form>

        <div class="footer">Powered by <?php echo be('site_name'); ?></div>
    </div>

    <script>
        const PAPER_ID = <?php echo $paper_id; ?>;

        document.getElementById('mobile').addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').substring(0, 10);
        });

        function startTest(e) {
            e.preventDefault();

            const mobile = document.getElementById('mobile').value.trim();
            const name = document.getElementById('name').value.trim();
            const startBtn = document.getElementById('startBtn');
            const mobileError = document.getElementById('mobileError');
            const nameError = document.getElementById('nameError');

            mobileError.classList.remove('show');
            nameError.classList.remove('show');

            let hasError = false;
            if (!/^[0-9]{10}$/.test(mobile)) { mobileError.classList.add('show'); hasError = true; }
            if (name.length < 3) { nameError.classList.add('show'); hasError = true; }
            if (hasError) return;

            startBtn.disabled = true;
            startBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Starting...';

            const fd = new FormData();
            fd.append('paper_id', PAPER_ID);
            fd.append('mobile', mobile);
            fd.append('name', name);

            fetch('color_share_start.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'color_share_test.php?paper_id=' + PAPER_ID;
                    } else {
                        alert(data.message || 'Error starting the test');
                        startBtn.disabled = false;
                        startBtn.innerHTML = '<i class="fas fa-play-circle"></i> Start Color Test';
                    }
                })
                .catch(err => {
                    alert('Error: ' + err.message);
                    startBtn.disabled = false;
                    startBtn.innerHTML = '<i class="fas fa-play-circle"></i> Start Color Test';
                });
        }
    </script>
</body>
</html>
