<?php
header('Content-Type: application/json');
require_once 'config.php';

// Enable error logging for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Authentication check
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    // Get payment ID - try multiple methods (form-data, urlencoded, or JSON body)
    $payment_id = 0;

    if (isset($_POST['payment_id']) && !empty($_POST['payment_id'])) {
        $payment_id = intval($_POST['payment_id']);
    }

    if ($payment_id <= 0) {
        $raw_input = file_get_contents('php://input');
        if ($raw_input) {
            parse_str($raw_input, $parsed_data);
            if (isset($parsed_data['payment_id']) && !empty($parsed_data['payment_id'])) {
                $payment_id = intval($parsed_data['payment_id']);
            }
        }
    }

    if ($payment_id <= 0) {
        $raw_input = file_get_contents('php://input');
        if ($raw_input) {
            $json_data = json_decode($raw_input, true);
            if (isset($json_data['payment_id']) && !empty($json_data['payment_id'])) {
                $payment_id = intval($json_data['payment_id']);
            }
        }
    }

    error_log("Delete Course Payment Attempt - Payment ID: " . $payment_id);

    if ($payment_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid payment ID provided. Expected a positive integer.',
            'received_id' => $payment_id
        ]);
        exit;
    }

    // Check the payment exists and belongs to a package owned by this user
    $check_sql = "
        SELECT cp.id, cp.student_id, cp.package_id, cp.payment_amount, cp.payment_month, cp.payment_year, pk.user_id
        FROM course_payments cp
        LEFT JOIN course_packages pk ON cp.package_id = pk.id
        WHERE cp.id = ?
    ";
    $check_stmt = $conn->prepare($check_sql);

    if (!$check_stmt) {
        echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
        exit;
    }

    $check_stmt->bind_param('i', $payment_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Course payment record not found in database',
            'payment_id' => $payment_id
        ]);
        $check_stmt->close();
        exit;
    }

    $payment_info = $check_result->fetch_assoc();
    $check_stmt->close();

    // Ownership check - only allow deleting payments tied to the current user's packages
    if ($payment_info['user_id'] !== null && (int)$payment_info['user_id'] !== (int)$user_id) {
        echo json_encode([
            'success' => false,
            'message' => 'You are not authorized to delete this payment'
        ]);
        exit;
    }

    // Delete the course payment
    $delete_sql = "DELETE FROM course_payments WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);

    if (!$delete_stmt) {
        echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
        exit;
    }

    $delete_stmt->bind_param('i', $payment_id);

    if ($delete_stmt->execute()) {
        error_log("Course payment deleted successfully - ID: {$payment_id}, Student ID: {$payment_info['student_id']}, Amount: {$payment_info['payment_amount']}");

        echo json_encode([
            'success' => true,
            'message' => 'Course payment deleted successfully',
            'deleted_payment' => [
                'id' => $payment_id,
                'student_id' => $payment_info['student_id'],
                'package_id' => $payment_info['package_id'],
                'amount' => $payment_info['payment_amount'],
                'month' => $payment_info['payment_month'],
                'year' => $payment_info['payment_year']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete course payment: ' . $delete_stmt->error,
            'payment_id' => $payment_id
        ]);
    }

    $delete_stmt->close();

} catch (Exception $e) {
    error_log("Delete course payment exception: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
