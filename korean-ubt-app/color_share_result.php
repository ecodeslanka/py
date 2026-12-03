<?php
require_once 'config.php';

if (!isset($_GET['attempt_id'])) {
    die("Attempt ID required");
}

$attempt_id = intval($_GET['attempt_id']);
$conn = getDBConnection();

$sql = "SELECT cpa.*, ctp.paper_name
        FROM color_test_public_attempts cpa
        LEFT JOIN color_test_papers ctp ON cpa.paper_id = ctp.id
        WHERE cpa.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $attempt_id);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$attempt) {
    die("Result not found");
}

// Same marking convention used elsewhere in the app: marks out of 100, pass at 60
$total_marks    = 100;
$marks_per_q    = $attempt['total_questions'] > 0 ? ($total_marks / $attempt['total_questions']) : 0;
$obtained_marks = round($attempt['correct_answers'] * $marks_per_q, 2);
$pass_correct_count = 7; // 7 or more correct answers = passed (standard color-vision-test convention)
$passed             = (int)$attempt['correct_answers'] >= $pass_correct_count;

$minutes = floor($attempt['time_taken'] / 60);
$seconds = $attempt['time_taken'] % 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Color Test Result</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #0066cc 0%, #004999 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .card {
            background: #fff; border-radius: 18px; max-width: 440px; width: 100%;
            padding: 34px 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.25); text-align: center;
        }
        .result-icon { font-size: 62px; margin-bottom: 12px; }
        .result-icon.pass { color: #16a34a; }
        .result-icon.fail { color: #dc2626; }
        .result-title { font-size: 22px; font-weight: 800; margin-bottom: 4px; }
        .result-title.pass { color: #15803d; }
        .result-title.fail { color: #b91c1c; }
        .result-sub { font-size: 13.5px; color: #6b7280; margin-bottom: 24px; }
        .score-circle {
            width: 140px; height: 140px; border-radius: 50%; margin: 0 auto 22px;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            border: 8px solid <?php echo $passed ? '#16a34a' : '#dc2626'; ?>;
        }
        .score-value { font-size: 36px; font-weight: 800; color: #111827; }
        .score-label { font-size: 11px; color: #9ca3af; font-weight: 700; text-transform: uppercase; }
        .detail-row {
            display: flex; justify-content: space-between; padding: 12px 4px;
            border-bottom: 1px solid #f0f0f0; font-size: 14px;
        }
        .detail-row span:first-child { color: #6b7280; }
        .detail-row span:last-child { font-weight: 700; color: #111827; }
        .visitor-box {
            background: #f9fafb; border-radius: 10px; padding: 12px 16px; margin-top: 18px;
            text-align: left; font-size: 13px; color: #4b5563;
        }
        .footer { margin-top: 22px; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="card">
        <div class="result-icon <?php echo $passed ? 'pass' : 'fail'; ?>">
            <i class="fas <?php echo $passed ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i>
        </div>
        <div class="result-title <?php echo $passed ? 'pass' : 'fail'; ?>">
            <?php echo $passed ? 'Normal Color Vision' : 'Color Vision Deficiency Suspected'; ?>
        </div>
        <div class="result-sub"><?php echo htmlspecialchars($attempt['paper_name'] ?? 'Color Test'); ?></div>

        <div class="score-circle">
            <div class="score-value"><?php echo number_format($obtained_marks, 0); ?></div>
            <div class="score-label">out of 100</div>
        </div>

        <div class="detail-row"><span>Correct Answers</span><span><?php echo (int)$attempt['correct_answers']; ?> / <?php echo (int)$attempt['total_questions']; ?></span></div>
        <div class="detail-row"><span>Time Taken</span><span><?php echo $minutes; ?>m <?php echo $seconds; ?>s</span></div>
        <div class="detail-row"><span>Date</span><span><?php echo date('Y-m-d H:i', strtotime($attempt['created_at'])); ?></span></div>

        <div class="visitor-box">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($attempt['name']); ?><br>
            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($attempt['mobile']); ?>
        </div>

        <div class="footer">Powered by <?php echo be('site_name'); ?></div>
    </div>
</body>
</html>