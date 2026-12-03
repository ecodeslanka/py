<?php
require_once 'config.php';

// Authentication check
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    die("Access denied: User not authenticated");
}

$conn = getDBConnection();
if (!$conn) {
    die("Error: Database connection failed");
}

try {
    $payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($payment_id <= 0) {
        die("Invalid payment ID");
    }
    
    // Get payment slip
    $sql = "SELECT payment_slip, payment_slip_type FROM payments WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $payment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        die("Payment record not found");
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if (empty($row['payment_slip'])) {
        die("No payment slip available");
    }
    
    // Output the image
    header('Content-Type: ' . $row['payment_slip_type']);
    header('Content-Disposition: inline; filename="payment_slip_' . $payment_id . '.jpg"');
    echo $row['payment_slip'];
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

$conn->close();
?>