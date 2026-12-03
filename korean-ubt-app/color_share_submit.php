<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$paper_id   = intval($_POST['paper_id'] ?? 0);
$public_id  = intval($_POST['public_id'] ?? 0);
$answers    = json_decode($_POST['answers'] ?? '[]', true);
$time_taken = intval($_POST['time_taken'] ?? 0);

if (!$paper_id || !$public_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

// Must match the session created by color_share_start.php
if (!isset($_SESSION['color_public_id']) || (int)$_SESSION['color_public_id'] !== $public_id ||
    (int)($_SESSION['color_public_paper_id'] ?? 0) !== $paper_id) {
    echo json_encode(['success' => false, 'message' => 'Session expired. Please start again.']);
    exit;
}

$conn = getDBConnection();

try {
    // Self-healing schema: dedicated tables for standalone/public color test results
    $conn->query("
        CREATE TABLE IF NOT EXISTS color_test_public_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            paper_id INT NOT NULL,
            public_id INT NOT NULL,
            mobile VARCHAR(20) NOT NULL,
            name VARCHAR(150) NOT NULL,
            score DECIMAL(5,2) NOT NULL DEFAULT 0,
            total_questions INT NOT NULL DEFAULT 0,
            correct_answers INT NOT NULL DEFAULT 0,
            time_taken INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_paper (paper_id),
            INDEX idx_public (public_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS color_test_public_attempt_answers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            attempt_id INT NOT NULL,
            question_id INT NOT NULL,
            user_answer VARCHAR(20) NOT NULL,
            correct_answer VARCHAR(20) NOT NULL,
            is_correct TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_attempt (attempt_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Paper + visitor details
    $paper_stmt = $conn->prepare("SELECT * FROM color_test_papers WHERE id = ?");
    $paper_stmt->bind_param("i", $paper_id);
    $paper_stmt->execute();
    $paper = $paper_stmt->get_result()->fetch_assoc();
    $paper_stmt->close();
    if (!$paper) throw new Exception('Paper not found');

    $visitor_stmt = $conn->prepare("SELECT mobile, name FROM color_test_public_students WHERE id = ?");
    $visitor_stmt->bind_param("i", $public_id);
    $visitor_stmt->execute();
    $visitor = $visitor_stmt->get_result()->fetch_assoc();
    $visitor_stmt->close();
    if (!$visitor) throw new Exception('Visitor record not found');

    // Correct answers for this paper
    $questions_stmt = $conn->prepare("SELECT id, correct_answer FROM color_test_questions WHERE paper_id = ?");
    $questions_stmt->bind_param("i", $paper_id);
    $questions_stmt->execute();
    $questions = $questions_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $questions_stmt->close();

    $total_questions = count($questions);
    $correct_answers  = 0;

    foreach ($questions as $question) {
        $qid = $question['id'];
        if (!isset($answers[$qid])) continue;
        $user_answer = trim($answers[$qid]);
        if (strcasecmp($user_answer, $question['correct_answer']) === 0) {
            $correct_answers++;
        }
    }

    $score = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;

    // Save the attempt
    $attempt_stmt = $conn->prepare("
        INSERT INTO color_test_public_attempts
            (paper_id, public_id, mobile, name, score, total_questions, correct_answers, time_taken)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $attempt_stmt->bind_param(
        "iissdiii",
        $paper_id,
        $public_id,
        $visitor['mobile'],
        $visitor['name'],
        $score,
        $total_questions,
        $correct_answers,
        $time_taken
    );
    $attempt_stmt->execute();
    $attempt_id = $conn->insert_id;
    $attempt_stmt->close();

    // Save per-question answers
    foreach ($answers as $question_id => $answer) {
        $qid = intval($question_id);
        $user_answer = trim($answer);

        $correct = '';
        $is_correct = 0;
        foreach ($questions as $q) {
            if ($q['id'] == $qid) {
                $correct = $q['correct_answer'];
                $is_correct = (strcasecmp($user_answer, $correct) === 0) ? 1 : 0;
                break;
            }
        }

        $ans_stmt = $conn->prepare("
            INSERT INTO color_test_public_attempt_answers
                (attempt_id, question_id, user_answer, correct_answer, is_correct)
            VALUES (?, ?, ?, ?, ?)
        ");
        $ans_stmt->bind_param("iissi", $attempt_id, $qid, $user_answer, $correct, $is_correct);
        $ans_stmt->execute();
        $ans_stmt->close();
    }

    // Clear the single-use session for this paper (visitor identity itself stays in the DB)
    unset($_SESSION['color_public_paper_id']);

    echo json_encode([
        'success'          => true,
        'attempt_id'       => $attempt_id,
        'score'            => round($score, 2),
        'correct_answers'  => $correct_answers,
        'total_questions'  => $total_questions
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
