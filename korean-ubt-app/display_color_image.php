<?php
require_once 'config.php';

$conn = getDBConnection();

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $sql = "SELECT question_image, image_type FROM color_test_questions WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($image_data, $image_type);
    
    if ($stmt->fetch()) {
        header("Content-Type: " . $image_type);
        echo $image_data;
    }
    
    $stmt->close();
}

$conn->close();
?>