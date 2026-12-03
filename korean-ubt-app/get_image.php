<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    die('Invalid request');
}

$image_id = intval($_GET['id']);
$conn = getDBConnection();

$sql = "SELECT image_data, image_type FROM question_images WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $image_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    header("Content-Type: " . $row['image_type']);
    header("Content-Length: " . strlen($row['image_data']));
    echo $row['image_data'];
} else {
    header("HTTP/1.0 404 Not Found");
    echo "Image not found";
}

$stmt->close();
$conn->close();
?>