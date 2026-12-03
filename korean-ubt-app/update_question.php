<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    $user_id = getCurrentUser();
    
    $question_id = intval($_POST['question_id']);
    $quiz_id = intval($_POST['quiz_id']);
    $question_text = sanitizeInput($_POST['question_text']);
    $question_type = sanitizeInput($_POST['question_type']);
    $points = $_POST['points'];
    
    // Verify ownership
    $check_sql = "SELECT q.id, q.audio_path 
                  FROM questions q 
                  JOIN quizzes qz ON q.quiz_id = qz.id 
                  WHERE q.id = ? AND q.quiz_id = ? AND qz.user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("iii", $question_id, $quiz_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $_SESSION['error_message'] = "Unauthorized access!";
        header("Location: quizzes.php");
        exit;
    }
    
    $existing_question = $check_result->fetch_assoc();
    $audio_path = $existing_question['audio_path'];
    
    // Handle question audio removal
    if (isset($_POST['remove_audio']) && $_POST['remove_audio'] == 1) {
        if ($audio_path && file_exists($audio_path)) {
            unlink($audio_path);
        }
        $audio_path = null;
    }
    
    // Handle new question audio upload
    if (isset($_FILES['question_audio']) && $_FILES['question_audio']['error'] === UPLOAD_ERR_OK) {
        $audio_file = $_FILES['question_audio'];
        
        if ($audio_path && file_exists($audio_path)) {
            unlink($audio_path);
        }
        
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
    
    // Handle question image removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == 1) {
        $delete_img_sql = "DELETE FROM question_images WHERE question_id = ?";
        $delete_img_stmt = $conn->prepare($delete_img_sql);
        $delete_img_stmt->bind_param("i", $question_id);
        $delete_img_stmt->execute();
        $delete_img_stmt->close();
    }
    
    // Handle new question image upload
    if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
        $image_file = $_FILES['question_image'];
        
        if ($image_file['size'] <= MAX_FILE_SIZE && in_array($image_file['type'], ALLOWED_IMAGE_TYPES)) {
            $image_data = file_get_contents($image_file['tmp_name']);
            $image_name = $image_file['name'];
            $image_type = $image_file['type'];
            $image_size = $image_file['size'];
            
            // Delete old image
            $delete_img_sql = "DELETE FROM question_images WHERE question_id = ?";
            $delete_img_stmt = $conn->prepare($delete_img_sql);
            $delete_img_stmt->bind_param("i", $question_id);
            $delete_img_stmt->execute();
            $delete_img_stmt->close();
            
            // Insert new image
            $img_sql = "INSERT INTO question_images (question_id, image_data, image_name, image_type, image_size) 
                        VALUES (?, ?, ?, ?, ?)";
            $img_stmt = $conn->prepare($img_sql);
            $img_stmt->bind_param("isssi", $question_id, $image_data, $image_name, $image_type, $image_size);
            $img_stmt->execute();
            $img_stmt->close();
        }
    }
    
    // Update question
    $sql = "UPDATE questions SET question_text = ?, question_type = ?, points = ?, audio_path = ? 
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsi", $question_text, $question_type, $points, $audio_path, $question_id);
    
    if ($stmt->execute()) {
        // Update options if not short answer
        if ($question_type !== 'short' && isset($_POST['options'])) {
            $correct_option = intval($_POST['correct_option']);
            
            // Create folders for option media
            $option_audio_folder = UPLOAD_DIR . 'quiz_' . $quiz_id . '/options';
            if (!file_exists($option_audio_folder)) {
                mkdir($option_audio_folder, 0777, true);
            }
            
            // Get existing option IDs
            $existing_option_ids = [];
            foreach ($_POST['options'] as $index => $option) {
                if (isset($option['id'])) {
                    $existing_option_ids[] = intval($option['id']);
                }
            }
            
            // Delete options not in the list
            if (!empty($existing_option_ids)) {
                $placeholders = implode(',', array_fill(0, count($existing_option_ids), '?'));
                $delete_opt_sql = "DELETE FROM options WHERE question_id = ? AND id NOT IN ($placeholders)";
                $delete_opt_stmt = $conn->prepare($delete_opt_sql);
                
                $types = str_repeat('i', count($existing_option_ids) + 1);
                $params = array_merge([$question_id], $existing_option_ids);
                $delete_opt_stmt->bind_param($types, ...$params);
                $delete_opt_stmt->execute();
                $delete_opt_stmt->close();
            } else {
                // Delete all existing options
                $delete_opt_sql = "DELETE FROM options WHERE question_id = ?";
                $delete_opt_stmt = $conn->prepare($delete_opt_sql);
                $delete_opt_stmt->bind_param("i", $question_id);
                $delete_opt_stmt->execute();
                $delete_opt_stmt->close();
            }
            
            // Process each option
            foreach ($_POST['options'] as $index => $option) {
                $option_text = sanitizeInput($option['text']);
                if (empty($option_text)) continue;
                
                $is_correct = ($index === $correct_option) ? 1 : 0;
                $option_id = isset($option['id']) ? intval($option['id']) : 0;
                
                // Get existing option data
                $existing_audio = null;
                if ($option_id > 0) {
                    $get_opt_sql = "SELECT audio_path FROM options WHERE id = ?";
                    $get_opt_stmt = $conn->prepare($get_opt_sql);
                    $get_opt_stmt->bind_param("i", $option_id);
                    $get_opt_stmt->execute();
                    $get_opt_result = $get_opt_stmt->get_result();
                    if ($get_opt_row = $get_opt_result->fetch_assoc()) {
                        $existing_audio = $get_opt_row['audio_path'];
                    }
                    $get_opt_stmt->close();
                }
                
                $option_audio_path = $existing_audio;
                
                // Handle option audio removal
                if (isset($option['remove_audio']) && $option['remove_audio'] == 1) {
                    if ($option_audio_path && file_exists($option_audio_path)) {
                        unlink($option_audio_path);
                    }
                    $option_audio_path = null;
                }
                
                // Handle new option audio upload
                if (isset($_FILES['options']['name'][$index]['audio']) && 
                    $_FILES['options']['error'][$index]['audio'] === UPLOAD_ERR_OK) {
                    
                    // Delete old audio
                    if ($option_audio_path && file_exists($option_audio_path)) {
                        unlink($option_audio_path);
                    }
                    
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
                
                // Update or insert option
                if ($option_id > 0) {
                    // Update existing option
                    $upd_opt_sql = "UPDATE options SET option_text = ?, is_correct = ?, audio_path = ? WHERE id = ?";
                    $upd_opt_stmt = $conn->prepare($upd_opt_sql);
                    $upd_opt_stmt->bind_param("sisi", $option_text, $is_correct, $option_audio_path, $option_id);
                    $upd_opt_stmt->execute();
                    $upd_opt_stmt->close();
                } else {
                    // Insert new option
                    $ins_opt_sql = "INSERT INTO options (question_id, option_text, is_correct, audio_path) VALUES (?, ?, ?, ?)";
                    $ins_opt_stmt = $conn->prepare($ins_opt_sql);
                    $ins_opt_stmt->bind_param("isis", $question_id, $option_text, $is_correct, $option_audio_path);
                    $ins_opt_stmt->execute();
                    $option_id = $conn->insert_id;
                    $ins_opt_stmt->close();
                }
                
                // Handle option image removal
                if (isset($option['remove_image']) && $option['remove_image'] == 1) {
                    $delete_opt_img_sql = "DELETE FROM option_images WHERE option_id = ?";
                    $delete_opt_img_stmt = $conn->prepare($delete_opt_img_sql);
                    $delete_opt_img_stmt->bind_param("i", $option_id);
                    $delete_opt_img_stmt->execute();
                    $delete_opt_img_stmt->close();
                }
                
                // Handle new option image upload
                if (isset($_FILES['options']['name'][$index]['image']) && 
                    $_FILES['options']['error'][$index]['image'] === UPLOAD_ERR_OK) {
                    
                    $opt_img_size = $_FILES['options']['size'][$index]['image'];
                    $opt_img_type = $_FILES['options']['type'][$index]['image'];
                    $opt_img_tmp = $_FILES['options']['tmp_name'][$index]['image'];
                    
                    if ($opt_img_size <= MAX_FILE_SIZE && in_array($opt_img_type, ALLOWED_IMAGE_TYPES)) {
                        $opt_img_data = file_get_contents($opt_img_tmp);
                        $opt_img_name = $_FILES['options']['name'][$index]['image'];
                        
                        // Delete old option image
                        $delete_opt_img_sql = "DELETE FROM option_images WHERE option_id = ?";
                        $delete_opt_img_stmt = $conn->prepare($delete_opt_img_sql);
                        $delete_opt_img_stmt->bind_param("i", $option_id);
                        $delete_opt_img_stmt->execute();
                        $delete_opt_img_stmt->close();
                        
                        // Insert new option image
                       $opt_img_sql = "INSERT INTO option_images (option_id, image_data, image_name, image_type, image_size) 
                                       VALUES (?, ?, ?, ?, ?)";
                        $opt_img_stmt = $conn->prepare($opt_img_sql);
                        $opt_img_stmt->bind_param("isssi", $option_id, $opt_img_data, $opt_img_name, $opt_img_type, $opt_img_size);
                        $opt_img_stmt->execute();
                        $opt_img_stmt->close();
                    }
                }
            }
        }
        
        $_SESSION['success_message'] = "Question updated successfully with all media!";
    } else {
        $_SESSION['error_message'] = "Error updating question: " . $conn->error;
    }
    
    $stmt->close();
    $check_stmt->close();
    $conn->close();
    
    header("Location: add_questions.php?quiz_id=" . $quiz_id);
    exit;
} else {
    header("Location: quizzes.php");
    exit;
}
?>