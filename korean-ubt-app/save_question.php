<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    $user_id = getCurrentUser();
    
    $quiz_id = intval($_POST['quiz_id']);
    $question_text = sanitizeInput($_POST['question_text']);
    $question_type = sanitizeInput($_POST['question_type']);
    $points = intval($_POST['points']);
    
    // Verify quiz ownership
    $check_sql = "SELECT id FROM quizzes WHERE id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $quiz_id, $user_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows === 0) {
        $_SESSION['error_message'] = "Unauthorized access!";
        header("Location: quizzes.php");
        exit;
    }
    
    // Get next order number
    $order_sql = "SELECT COALESCE(MAX(order_number), 0) + 1 as next_order FROM questions WHERE quiz_id = ?";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("i", $quiz_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    $order_number = $order_result->fetch_assoc()['next_order'];
    
    // Handle question audio upload
    $audio_path = null;
    if (isset($_FILES['question_audio']) && $_FILES['question_audio']['error'] === UPLOAD_ERR_OK) {
        $audio_file = $_FILES['question_audio'];
        
        if ($audio_file['size'] <= MAX_FILE_SIZE && in_array($audio_file['type'], ALLOWED_AUDIO_TYPES)) {
            $audio_folder = UPLOAD_DIR . 'quiz_' . $quiz_id;
            if (!file_exists($audio_folder)) {
                mkdir($audio_folder, 0777, true);
            }
            
            $audio_extension = pathinfo($audio_file['name'], PATHINFO_EXTENSION);
            $audio_filename = 'audio_' . time() . '_' . uniqid() . '.' . $audio_extension;
            $audio_path_full = $audio_folder . '/' . $audio_filename;
            
            if (move_uploaded_file($audio_file['tmp_name'], $audio_path_full)) {
                $audio_path = 'uploads/quiz_' . $quiz_id . '/' . $audio_filename;
            }
        }
    }
    
    // Handle question image upload
    $image_data = null;
    $image_name = null;
    $image_type = null;
    $image_size = null;
    
    if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
        $image_file = $_FILES['question_image'];
        
        if ($image_file['size'] <= MAX_FILE_SIZE && in_array($image_file['type'], ALLOWED_IMAGE_TYPES)) {
            $image_data = file_get_contents($image_file['tmp_name']);
            $image_name = $image_file['name'];
            $image_type = $image_file['type'];
            $image_size = $image_file['size'];
        }
    }
    
    // Insert question
    $sql = "INSERT INTO questions (quiz_id, question_text, question_type, points, order_number, audio_path) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        $_SESSION['error_message'] = "Error preparing statement: " . $conn->error;
        header("Location: add_questions.php?quiz_id=" . $quiz_id);
        exit;
    }
    
    // Type definition: i=integer, s=string
    // Parameters: quiz_id(i), question_text(s), question_type(s), points(i), order_number(i), audio_path(s)
    $bind_result = $stmt->bind_param("issdis", $quiz_id, $question_text, $question_type, $points, $order_number, $audio_path);
    
    if ($bind_result === false) {
        $_SESSION['error_message'] = "Error binding parameters: " . $stmt->error;
        header("Location: add_questions.php?quiz_id=" . $quiz_id);
        exit;
    }
    
    if ($stmt->execute()) {
        $question_id = $conn->insert_id;
        
        // Save question image to database if exists
        if ($image_data !== null) {
            $img_sql = "INSERT INTO question_images (question_id, image_data, image_name, image_type, image_size) 
                        VALUES (?, ?, ?, ?, ?)";
            $img_stmt = $conn->prepare($img_sql);
            
            if ($img_stmt !== false) {
                $img_stmt->bind_param("isssi", $question_id, $image_data, $image_name, $image_type, $image_size);
                $img_stmt->execute();
                $img_stmt->close();
            }
        }
        
        // Save options if not short answer
        if ($question_type !== 'short' && isset($_POST['options']) && is_array($_POST['options'])) {
            $correct_option = intval($_POST['correct_option']);
            
            // Create audio folder for options
            $option_audio_folder = UPLOAD_DIR . 'quiz_' . $quiz_id . '/options';
            if (!file_exists($option_audio_folder)) {
                mkdir($option_audio_folder, 0777, true);
            }
            
            foreach ($_POST['options'] as $index => $option) {
                $option_text = sanitizeInput($option['text']);
                if (empty($option_text)) continue;
                
                $is_correct = ($index === $correct_option) ? 1 : 0;
                
                // Handle option audio
                $option_audio_path = null;
                if (isset($_FILES['options']['name'][$index]['audio']) && 
                    $_FILES['options']['error'][$index]['audio'] === UPLOAD_ERR_OK) {
                    
                    $opt_audio_size = $_FILES['options']['size'][$index]['audio'];
                    $opt_audio_type = $_FILES['options']['type'][$index]['audio'];
                    $opt_audio_tmp = $_FILES['options']['tmp_name'][$index]['audio'];
                    
                    if ($opt_audio_size <= MAX_FILE_SIZE && in_array($opt_audio_type, ALLOWED_AUDIO_TYPES)) {
                        $opt_audio_ext = pathinfo($_FILES['options']['name'][$index]['audio'], PATHINFO_EXTENSION);
                        $opt_audio_filename = 'opt_audio_' . time() . '_' . uniqid() . '.' . $opt_audio_ext;
                        $opt_audio_full_path = $option_audio_folder . '/' . $opt_audio_filename;
                        
                        if (move_uploaded_file($opt_audio_tmp, $opt_audio_full_path)) {
                            $option_audio_path = 'uploads/quiz_' . $quiz_id . '/options/' . $opt_audio_filename;
                        }
                    }
                }
                
                // Insert option with audio_path
                $opt_sql = "INSERT INTO options (question_id, option_text, is_correct, audio_path) VALUES (?, ?, ?, ?)";
                $opt_stmt = $conn->prepare($opt_sql);
                
                if ($opt_stmt !== false) {
                    $opt_stmt->bind_param("isis", $question_id, $option_text, $is_correct, $option_audio_path);
                    $opt_stmt->execute();
                    $option_id = $conn->insert_id;
                    
                    // Handle option image
                    if (isset($_FILES['options']['name'][$index]['image']) && 
                        $_FILES['options']['error'][$index]['image'] === UPLOAD_ERR_OK) {
                        
                        $opt_img_size = $_FILES['options']['size'][$index]['image'];
                        $opt_img_type = $_FILES['options']['type'][$index]['image'];
                        $opt_img_tmp = $_FILES['options']['tmp_name'][$index]['image'];
                        
                        if ($opt_img_size <= MAX_FILE_SIZE && in_array($opt_img_type, ALLOWED_IMAGE_TYPES)) {
                            $opt_img_data = file_get_contents($opt_img_tmp);
                            $opt_img_name = $_FILES['options']['name'][$index]['image'];
                            
                            // Insert option image
                            $opt_img_sql = "INSERT INTO option_images (option_id, image_data, image_name, image_type, image_size) 
                                           VALUES (?, ?, ?, ?, ?)";
                            $opt_img_stmt = $conn->prepare($opt_img_sql);
                            
                            if ($opt_img_stmt !== false) {
                                $opt_img_stmt->bind_param("isssi", $option_id, $opt_img_data, $opt_img_name, $opt_img_type, $opt_img_size);
                                $opt_img_stmt->execute();
                                $opt_img_stmt->close();
                            }
                        }
                    }
                    
                    $opt_stmt->close();
                }
            }
        }
        
        $_SESSION['success_message'] = "Question added successfully with all media!";
    } else {
        $_SESSION['error_message'] = "Error adding question: " . $stmt->error;
    }
    
    $stmt->close();
    $order_stmt->close();
    $check_stmt->close();
    $conn->close();
    
    header("Location: add_questions.php?quiz_id=" . $quiz_id);
    exit;
} else {
    header("Location: quizzes.php");
    exit;
}
?>