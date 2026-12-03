<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = "Please enter both username and password!";
        header('Location: login.php');
        exit;
    }
    
    $conn = getDBConnection();
    
    // Check user credentials
    $sql = "SELECT id, name, username, password FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['login_time'] = time();
            
            // Set remember me cookie
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                setcookie('remember_token', $token, time() + (86400 * 30), "/"); // 30 days
                
                // Store token in database (you should add a remember_tokens table)
                // For now, we'll just set the cookie
            }
            
            $_SESSION['success_message'] = "Welcome back, " . $user['name'] . "!";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error_message'] = "Invalid username or password!";
            header('Location: login.php');
            exit;
        }
    } else {
        $_SESSION['error_message'] = "Invalid username or password!";
        header('Location: login.php');
        exit;
    }
    
    $stmt->close();
    $conn->close();
} else {
    header('Location: login.php');
    exit;
}
?>