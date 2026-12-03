<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($name) || empty($username) || empty($password)) {
        $_SESSION['error_message'] = "All fields are required!";
        header('Location: register.php');
        exit;
    }
    
    if (strlen($username) < 3 || strlen($username) > 20) {
        $_SESSION['error_message'] = "Username must be between 3 and 20 characters!";
        header('Location: register.php');
        exit;
    }
    
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $_SESSION['error_message'] = "Username can only contain letters, numbers, and underscores!";
        header('Location: register.php');
        exit;
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error_message'] = "Password must be at least 6 characters!";
        header('Location: register.php');
        exit;
    }
    
    if ($password !== $confirm_password) {
        $_SESSION['error_message'] = "Passwords do not match!";
        header('Location: register.php');
        exit;
    }
    
    $conn = getDBConnection();
    
    // Check if username already exists
    $check_sql = "SELECT id FROM users WHERE username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        $_SESSION['error_message'] = "Username already exists! Please choose another one.";
        $check_stmt->close();
        $conn->close();
        header('Location: register.php');
        exit;
    }
    $check_stmt->close();
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate avatar
    $avatar = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=6366f1&color=fff";
    
    // Insert new user
    $sql = "INSERT INTO users (name, username, password, avatar) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $name, $username, $hashed_password, $avatar);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Account created successfully! Please login.";
        header('Location: login.php');
        exit;
    } else {
        $_SESSION['error_message'] = "Registration failed! Please try again.";
        header('Location: register.php');
        exit;
    }
    
    $stmt->close();
    $conn->close();
} else {
    header('Location: register.php');
    exit;
}
?>