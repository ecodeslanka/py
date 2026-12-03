<?php
/**
 * PROPER SESSION BRIDGE from vquiz.php to color_test_exam.php
 * This ensures session variables are properly transferred
 */

// CRITICAL: Start session FIRST before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verify we have the quiz parameters
$quiz_id = intval($_GET['quiz_id'] ?? 0);

// Check if we're coming from public quiz
if (!isset($_SESSION['public_student_id'])) {
    header('Location: quiz.php');
    exit;
}

if (!$quiz_id) {
    header('Location: quiz.php');
    exit;
}

// IMPORTANT: DO NOT destroy or regenerate session here
// Just transfer the variables

// Copy all public student data to regular student format
$_SESSION['student_id'] = $_SESSION['public_student_id'];
$_SESSION['student_code'] = $_SESSION['public_student_mobile'];
$_SESSION['student_name'] = $_SESSION['public_student_name'];
$_SESSION['student_type'] = 'public';  // Mark as public student
$_SESSION['quiz_id_completed'] = $quiz_id;
$_SESSION['is_transferring_to_color'] = true;  // Flag for debugging

// Optional: Add student image if it exists
if (isset($_SESSION['public_student_image'])) {
    $_SESSION['student_image'] = $_SESSION['public_student_image'];
}

// Don't use absolute redirect - use relative path
$redirect_url = 'color_test_exam.php?paper_id=' . $quiz_id;

// Use meta refresh as fallback if headers are problematic
?><!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="0;url=<?php echo htmlspecialchars($redirect_url); ?>">
</head>
<body>
    <script>
        // JavaScript redirect as secondary backup
        window.location.href = '<?php echo htmlspecialchars($redirect_url); ?>';
    </script>
    <p>Redirecting to Color Test...</p>
</body>
</html>