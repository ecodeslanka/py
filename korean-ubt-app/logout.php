<?php
// Start session
session_start();

// Store a temporary logout message
$_SESSION['success_message'] = "You have been successfully logged out!";

// Get the user's name before destroying session (optional)
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie if it exists
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Delete remember me cookie if it exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Start a new session for the success message
session_start();
$_SESSION['success_message'] = "Goodbye, {$user_name}! You have been successfully logged out.";

// Redirect to login page
header('Location: login.php');
exit;
?>