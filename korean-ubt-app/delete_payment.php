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
    // Get payment ID - try multiple methods
    $payment_id = 0;
    
    // Method 1: Standard POST
    if (isset($_POST['payment_id']) && !empty($_POST['payment_id'])) {
        $payment_id = intval($_POST['payment_id']);
    }
    
    // Method 2: If empty, try raw input (for some server configurations)
    if ($payment_id <= 0) {
        $raw_input = file_get_contents('php://input');
        if ($raw_input) {
            parse_str($raw_input, $parsed_data);
            if (isset($parsed_data['payment_id']) && !empty($parsed_data['payment_id'])) {
                $payment_id = intval($parsed_data['payment_id']);
            }
        }
    }
    
    // Method 3: Try JSON input
    if ($payment_id <= 0) {
        $json_input = file_get_contents('php://input');
        if ($json_input) {
            $json_data = json_decode($json_input, true);
            if (isset($json_data['payment_id']) && !empty($json_data['payment_id'])) {
                $payment_id = intval($json_data['payment_id']);
            }
        }
    }
    
    // Log for debugging
    error_log("Delete Payment Attempt - Payment ID: " . $payment_id);
    error_log("POST data: " . print_r($_POST, true));
    
    // Validate payment ID
    if ($payment_id <= 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid payment ID provided. Expected a positive integer.',
            'received_id' => $payment_id,
            'debug_info' => [
                'post_keys' => array_keys($_POST),
                'post_payment_id' => isset($_POST['payment_id']) ? $_POST['payment_id'] : 'not set'
            ]
        ]);
        exit;
    }
    
    // Check if payment exists
    $check_sql = "SELECT id, student_id, payment_amount, payment_month, payment_year FROM payments WHERE id = ?";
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
            'message' => 'Payment record not found in database',
            'payment_id' => $payment_id
        ]);
        $check_stmt->close();
        exit;
    }
    
    // Get payment info for logging
    $payment_info = $check_result->fetch_assoc();
    $check_stmt->close();
    
    // Delete the payment
    $delete_sql = "DELETE FROM payments WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    
    if (!$delete_stmt) {
        echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
        exit;
    }
    
    $delete_stmt->bind_param('i', $payment_id);
    
    if ($delete_stmt->execute()) {
        // Log successful deletion
        error_log("Payment deleted successfully - ID: {$payment_id}, Student ID: {$payment_info['student_id']}, Amount: {$payment_info['payment_amount']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment deleted successfully',
            'deleted_payment' => [
                'id' => $payment_id,
                'student_id' => $payment_info['student_id'],
                'amount' => $payment_info['payment_amount'],
                'month' => $payment_info['payment_month'],
                'year' => $payment_info['payment_year']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete payment: ' . $delete_stmt->error,
            'payment_id' => $payment_id
        ]);
    }
    
    $delete_stmt->close();
    
} catch (Exception $e) {
    error_log("Delete payment exception: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>