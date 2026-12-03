<?php
require_once 'config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Refresh session activity
if (isset($_POST['ping']) && isset($_SESSION['public_student_id'])) {
    $_SESSION['last_activity'] = time();
    echo json_encode([
        'status' => 'ok', 
        'time' => time(),
        'student_id' => $_SESSION['public_student_id']
    ]);
} else {
    echo json_encode(['status' => 'error']);
}
?>