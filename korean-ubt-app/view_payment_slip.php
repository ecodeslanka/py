<?php
require_once 'config.php';

// Authentication check
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : getCurrentUser();
if (!$user_id) {
    die("Unauthorized access");
}

$conn = getDBConnection();
if (!$conn) {
    die("Database connection failed");
}

try {
    // Get payment ID from query parameter
    $payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($payment_id <= 0) {
        die("Invalid payment ID");
    }
    
    // Fetch payment slip
    $sql = "SELECT payment_slip, payment_slip_type FROM payments WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $payment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        die("Payment slip not found");
    }
    
    $row = $result->fetch_assoc();
    
    if (empty($row['payment_slip'])) {
        die("No payment slip available for this payment");
    }
    
    // Set appropriate content type
    $content_type = $row['payment_slip_type'] ?: 'image/jpeg';
    header('Content-Type: ' . $content_type);
    header('Content-Disposition: inline; filename="payment_slip_' . $payment_id . '.jpg"');
    
    // Output the image
    echo $row['payment_slip'];
    
    $stmt->close();
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

$conn->close();
?>
