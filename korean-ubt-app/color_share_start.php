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

$paper_id = isset($_POST['paper_id']) ? intval($_POST['paper_id']) : 0;
$mobile   = isset($_POST['mobile']) ? trim($_POST['mobile']) : '';
$name     = isset($_POST['name']) ? trim($_POST['name']) : '';

if (!$paper_id || !$mobile || !$name) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $mobile)) {
    echo json_encode(['success' => false, 'message' => 'Invalid mobile number format']);
    exit;
}

if (strlen($name) < 3) {
    echo json_encode(['success' => false, 'message' => 'Name must be at least 3 characters']);
    exit;
}

try {
    $conn = getDBConnection();

    // Self-healing schema: dedicated table for standalone/public color test visitors
    $conn->query("
        CREATE TABLE IF NOT EXISTS color_test_public_students (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mobile VARCHAR(20) NOT NULL,
            name VARCHAR(150) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_mobile (mobile)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Confirm paper exists and has questions
    $paper_stmt = $conn->prepare("SELECT id FROM color_test_papers WHERE id = ?");
    $paper_stmt->bind_param("i", $paper_id);
    $paper_stmt->execute();
    $paper = $paper_stmt->get_result()->fetch_assoc();
    $paper_stmt->close();

    if (!$paper) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Color test not found']);
        exit;
    }

    $qc_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM color_test_questions WHERE paper_id = ?");
    $qc_stmt->bind_param("i", $paper_id);
    $qc_stmt->execute();
    $qc = $qc_stmt->get_result()->fetch_assoc()['cnt'];
    $qc_stmt->close();

    if ($qc == 0) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'This color test has no questions yet']);
        exit;
    }

    // Insert or update the visitor by mobile number
    $check_stmt = $conn->prepare("SELECT id FROM color_test_public_students WHERE mobile = ?");
    $check_stmt->bind_param("s", $mobile);
    $check_stmt->execute();
    $existing = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();

    if ($existing) {
        $public_id = $existing['id'];
        $update_stmt = $conn->prepare("UPDATE color_test_public_students SET name = ? WHERE id = ?");
        $update_stmt->bind_param("si", $name, $public_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO color_test_public_students (mobile, name) VALUES (?, ?)");
        $insert_stmt->bind_param("ss", $mobile, $name);
        $insert_stmt->execute();
        $public_id = $conn->insert_id;
        $insert_stmt->close();
    }

    $conn->close();

    // Store in session — scoped to this specific paper
    $_SESSION['color_public_id']       = $public_id;
    $_SESSION['color_public_mobile']   = $mobile;
    $_SESSION['color_public_name']     = $name;
    $_SESSION['color_public_paper_id'] = $paper_id;

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
exit;
?>
