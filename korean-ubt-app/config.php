<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default timezone to Sri Lanka
date_default_timezone_set('Asia/Colombo');

// Database Configuration
// Real credentials live in config.local.php (NOT committed to git).
// Copy config.local.example.php -> config.local.php and fill in your values.
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
if (!defined('DB_HOST')) define('DB_HOST', 'p:localhost');
if (!defined('DB_USER')) define('DB_USER', 'your_db_user');
if (!defined('DB_PASS')) define('DB_PASS', 'your_db_password');
if (!defined('DB_NAME')) define('DB_NAME', 'your_db_name');

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('STUDENT_UPLOAD_DIR', __DIR__ . '/uploads/students/');
define('MAX_FILE_SIZE', 10485760); // 10MB
define('MAX_STUDENT_IMAGE_SIZE', 204800); // 200KB for student images
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_AUDIO_TYPES', ['audio/mpeg', 'audio/mp3', 'audio/wav']);

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

if (!file_exists(STUDENT_UPLOAD_DIR)) {
    mkdir(STUDENT_UPLOAD_DIR, 0777, true);
}

// Create database connection
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        
        // Set timezone for MySQL connection as well
        $conn->query("SET time_zone = '+05:30'");
        
        return $conn;
        
    } catch (Exception $e) {
        die("Database connection error: " . $e->getMessage());
    }
}

// Get current user (for demo, using user ID 1)
function getCurrentUser() {
    // In production, get from session
    if (isset($_SESSION['user_id'])) {
        return $_SESSION['user_id'];
    }
    return 1; // Default user for demo
}

// Format date for display (Sri Lanka format)
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

// Format datetime for display (Sri Lanka format with time)
function formatDateTime($datetime) {
    return date('d M Y h:i A', strtotime($datetime));
}

// Format datetime for Sri Lanka (full format)
function formatDateTimeFull($datetime) {
    return date('l, d F Y h:i:s A', strtotime($datetime));
}

// Get current Sri Lanka time
function getCurrentSriLankaTime() {
    return date('Y-m-d H:i:s');
}

// Get current Sri Lanka date
function getCurrentSriLankaDate() {
    return date('Y-m-d');
}

// Sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Validate and upload student image
function uploadStudentImage($file) {
    $response = ['success' => false, 'message' => '', 'filename' => '', 'size_kb' => 0];
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $response['message'] = 'No file uploaded';
        return $response;
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $response['message'] = 'File upload error: ' . $file['error'];
        return $response;
    }
    
    // Get file size in KB
    $fileSizeKB = $file['size'] / 1024;
    
    // Check file size (max 200KB)
    if ($file['size'] > MAX_STUDENT_IMAGE_SIZE) {
        $response['message'] = 'Image size must be less than 200KB. Current size: ' . round($fileSizeKB, 2) . 'KB';
        return $response;
    }
    
    // Check file type
    $imageFileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($imageFileType, $allowedTypes)) {
        $response['message'] = 'Only JPG, JPEG, PNG, GIF & WEBP files are allowed';
        return $response;
    }
    
    // Verify it's actually an image
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        $response['message'] = 'File is not a valid image';
        return $response;
    }
    
    // Generate unique filename
    $newFilename = uniqid('student_', true) . '.' . $imageFileType;
    $targetFile = STUDENT_UPLOAD_DIR . $newFilename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        $response['success'] = true;
        $response['message'] = 'Image uploaded successfully';
        $response['filename'] = $newFilename;
        $response['size_kb'] = round($fileSizeKB, 2);
    } else {
        $response['message'] = 'Failed to move uploaded file';
    }
    
    return $response;
}

// Delete student image
function deleteStudentImage($filename) {
    if (empty($filename)) {
        return false;
    }
    
    $filepath = STUDENT_UPLOAD_DIR . $filename;
    
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    
    return false;
}

// Get student image URL
function getStudentImageURL($filename) {
    if (empty($filename)) {
        return 'assets/default-avatar.png'; // Default image
    }
    
    return 'uploads/students/' . $filename;
}

// Convert datetime to Sri Lanka timezone
function convertToSriLankaTime($datetime) {
    $dt = new DateTime($datetime, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('Asia/Colombo'));
    return $dt->format('Y-m-d H:i:s');
}

// Get time difference in human readable format
function getTimeDifference($datetime) {
    $now = new DateTime('now', new DateTimeZone('Asia/Colombo'));
    $past = new DateTime($datetime, new DateTimeZone('Asia/Colombo'));
    
    $diff = $now->diff($past);
    
    if ($diff->y > 0) {
        return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    } elseif ($diff->m > 0) {
        return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    } elseif ($diff->d > 0) {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    } elseif ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    } elseif ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    } else {
        return 'Just now';
    }
}

// Site branding (name, logo, photo, contact numbers, colours) - editable in Admin > Branding & Theme
require_once __DIR__ . '/branding.php';
