<?php
$page_title = "Take Quiz";
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if this is a public quiz or regular student quiz
$is_public_quiz = isset($_SESSION['is_public_quiz']) && $_SESSION['is_public_quiz'] === true;

if ($is_public_quiz) {
    // Public quiz authentication
    if (!isset($_SESSION['public_student_id']) || !isset($_SESSION['public_quiz_id'])) {
        header('Location: vquiz.php');
        exit;
    }
    $quiz_id = intval($_SESSION['public_quiz_id']);
    $student_code = $_SESSION['public_student_mobile'];
    $student_name = $_SESSION['public_student_name'];
    $public_student_id = $_SESSION['public_student_id'];
    $student_image = null;
} else {
    // Regular student authentication
    if (!isset($_SESSION['student_id'])) {
        header('Location: exams.php');
        exit;
    }
    if (!isset($_GET['quiz_id'])) {
        header("Location: exam_dashboard.php");
        exit;
    }
    $quiz_id = intval($_GET['quiz_id']);
    $student_code = $_SESSION['student_code'];
    $student_name = $_SESSION['student_name'];
    $student_image = $_SESSION['student_image'] ?? null;
}
$conn = getDBConnection();
$quiz_sql = "SELECT * FROM quizzes WHERE id = ? AND status = 'active'";
$quiz_stmt = $conn->prepare($quiz_sql);
$quiz_stmt->bind_param("i", $quiz_id);
$quiz_stmt->execute();
$quiz = $quiz_stmt->get_result()->fetch_assoc();
if (!$quiz) die("Quiz not found");

// Check attempts based on user type
if ($is_public_quiz) {
    $attempts_sql = "SELECT COUNT(*) as cnt FROM quiz_attempts WHERE quiz_id = ? AND public_student_id = ?";
    $attempts_stmt = $conn->prepare($attempts_sql);
    $attempts_stmt->bind_param("ii", $quiz_id, $public_student_id);
} else {
    $attempts_sql = "SELECT COUNT(*) as cnt FROM quiz_attempts WHERE quiz_id = ? AND student_code = ?";
    $attempts_stmt = $conn->prepare($attempts_sql);
    $attempts_stmt->bind_param("is", $quiz_id, $student_code);
}
$attempts_stmt->execute();
$attempts_data = $attempts_stmt->get_result()->fetch_assoc();
if ($attempts_data['cnt'] >= $quiz['can_do_paper']) die("All attempts used");
$q_sql = "SELECT q.*, qi.id as image_id FROM questions q LEFT JOIN question_images qi ON q.id = qi.question_id WHERE q.quiz_id = ? ORDER BY q.order_number ASC";
$q_stmt = $conn->prepare($q_sql);
$q_stmt->bind_param("i", $quiz_id);
$q_stmt->execute();
$questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$options_data = array();
foreach ($questions as $q) {
    $opt_sql = "SELECT o.*, oi.id as opt_image_id FROM options o LEFT JOIN option_images oi ON o.id = oi.option_id WHERE o.question_id = ? ORDER BY o.id";
    $opt_stmt = $conn->prepare($opt_sql);
    $opt_stmt->bind_param("i", $q['id']);
    $opt_stmt->execute();
    $opts = $opt_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $options_data[$q['id']] = $opts;
}
$total = count($questions);
$time_limit = $quiz['time_limit'] * 60;
$reading_count = 0;
$listening_count = 0;
foreach ($questions as $q) {
    if ($q['question_type'] == 'Reading') {
        $reading_count++;
    } else {
        $listening_count++;
    }
}
$qdata = array();
foreach ($questions as $idx => $q) {
    $opts = array();
    if (isset($options_data[$q['id']])) {
        foreach ($options_data[$q['id']] as $o) {
         $opts[] = array(
    'id' => intval($o['id']),
    'text' => $o['option_text'],
    'is_correct' => intval($o['is_correct']),
    'image_id' => $o['opt_image_id'],
    'audio' => $o['audio_path'] ? $o['audio_path'] : null
);
        }
    }
   $qdata[] = array(
    'id' => intval($q['id']),
    'idx' => $idx,
    'order_no' => intval($q['order_number']),
    'type' => $q['question_type'],
    'text' => $q['question_text'],
    'image_id' => $q['image_id'],
    'audio' => $q['audio_path'] ? $q['audio_path'] : null,
    'options' => $opts
);
}
$student_img = '';
if ($student_image) {
    $student_img = getStudentImageURL($student_image);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Quiz</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.0/sweetalert2.all.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.0/sweetalert2.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            -webkit-tap-highlight-color: transparent;
        }
        html, body { 
            height: 100%; 
            overflow: hidden;
        }
        body { 
            font-family: 'Malgun Gothic', 'Apple SD Gothic Neo', Arial, sans-serif; 
            background: #000; 
            -webkit-font-smoothing: antialiased;
        }
        html {
            -webkit-text-size-adjust: 100%;
            -moz-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }
        
        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            color: white;
        }
        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 5px solid #333;
            border-top: 5px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loading-text {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .loading-progress {
            font-size: 14px;
            color: #9ca3af;
        }
        .loading-bar {
            width: 300px;
            height: 8px;
            background: #333;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 15px;
        }
        .loading-bar-fill {
            height: 100%;
            background: #3b82f6;
            width: 100%;
            transition: width 0.3s;
        }
        
        .container { 
            width: 100%; 
            height: 100vh; 
            display: flex; 
            flex-direction: column;
            background: white;
            border: 3px solid #000;
        }
        
        /* ===== HEADER ===== */
        .header {
            padding: 10px 20px;
            border-bottom: 2px solid #000;
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            background: white;
            gap: 15px;
            flex-shrink: 0;
        }
        .h-left { 
            display: flex; 
            gap: 15px;
            align-items: center;
        }
        .h-photo { 
            width: 60px; 
            height: 70px; 
            border: 1px solid #000; 
            border-radius: 2px; 
            background: #f9fafb; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            flex-shrink: 0;
            object-fit: cover;
            overflow: hidden;
        }
        .h-info-box { 
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .h-quiz-title { 
            font-weight: 600; 
            font-size: 15px;
            color: #111827;
            line-height: 1.3;
        }
        .h-center-text { 
            font-size: 14px;
            color: #6b7280;
            line-height: 1.3;
        }
        .h-center {
            display: flex;
            gap: 20px;
            align-items: center;
            justify-content: center;
        }
        .h-center-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .h-center-label {
            font-size: 13px;
            color: #9ca3af;
            white-space: nowrap;
            font-weight: 500;
        }
        .h-center-value { 
            font-weight: 700; 
            font-size: 26px;
            color: #111827;
        }
        .h-right { 
            display: flex; 
            gap: 15px;
            align-items: center;
        }
        .h-student { 
            text-align: right;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .h-code { 
            font-size: 15px; 
            color: #6b7280;
        }
        .h-name { 
            font-size: 15px; 
            font-weight: 700; 
            color: #111827;
        }
        .timer-box { 
            border: 2px solid #000; 
            padding: 10px 18px; 
            border-radius: 2px;
            font-size: 26px; 
            font-weight: 700; 
            font-family: 'Courier New', monospace;
            text-align: center;
            background: white;
            color: #111827;
            min-width: 110px;
        }
        .timer-box.warn { 
            color: #dc2626;
            border-color: #dc2626;
            animation: pulse 1s infinite; 
        }
        @keyframes pulse { 
            0%, 100% { opacity: 1; } 
            50% { opacity: 0.7; } 
        }
        
        /* ===== MAIN CONTENT ===== */
        .main { 
            flex: 1; 
            display: flex;
            overflow: hidden;
        }
        
        /* GRID VIEW */
        .grid-view { 
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 40px 20px;
            overflow-y: auto;
            background: #f9fafb;
        }
        .grid-view.hide { 
            display: none;
        }
        .grids-container { 
            display: flex; 
            gap: 60px;
            justify-content: center;
            flex-wrap: wrap;
            width: 100%;
            max-width: 1200px;
        }
        .grid-section { 
            flex: 0 1 auto;
        }
        .grid-section-title { 
            font-size: 16px; 
            font-weight: 600; 
            margin-bottom: 18px; 
            display: flex; 
            align-items: center; 
            gap: 8px;
            color: #111827;
            padding: 10px 14px;
            background: white;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .grid-section-title i { 
            font-size: 18px;
        }
        .grid-section-title.reading i {
            color: #3b82f6;
        }
        .grid-section-title.listening i {
            color: #ec4899;
        }
        .questions-grid { 
            display: grid; 
            grid-template-columns: repeat(5, 75px); 
            gap: 10px;
        }
        .q-number-btn { 
            width: 75px; 
            height: 75px; 
            border: 2px solid #d1d5db; 
            background: white; 
            color: #111827;
            border-radius: 4px; 
            font-weight: 700; 
            font-size: 22px; 
            cursor: pointer; 
            transition: all 0.2s;
        }
        .q-number-btn:hover { 
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .q-number-btn.answered { 
            background: #3b82f6; 
            color: white; 
            border-color: #3b82f6;
        }
        .notice-text { 
            background: white; 
            border: 1px solid #d1d5db;
            padding: 16px 22px; 
            margin-top: 40px; 
            font-size: 15px; 
            color: #374151;
            max-width: 600px;
            line-height: 1.6;
            border-radius: 6px;
            text-align: center;
        }
        .submit-btn-area {
            margin-top: 30px;
        }
        .submit-btn-box {
            border: 3px solid #dc2626;
            padding: 16px 60px;
            background: white;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 700;
            color: #111827;
            cursor: pointer;
            transition: all 0.2s;
        }
        .submit-btn-box:hover {
            background: #fee;
            transform: translateY(-1px);
        }
        
        /* QUESTION VIEW */
        .question-view { 
            width: 100%;
            display: none;
            flex-direction: column;
            overflow: hidden;
        }
        .question-view.show { 
            display: flex;
        }
        .q-header { 
            padding: 12px 20px; 
            border-bottom: 1px solid #d1d5db;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            background: white;
            flex-shrink: 0;
        }
        .q-stats { 
            display: flex; 
            gap: 30px;
            align-items: center;
        }
        .q-stat { 
            display: flex; 
            align-items: center;
            gap: 10px;
        }
        .stat-label { 
            color: #9ca3af; 
            font-size: 13px;
            font-weight: 500;
        }
        .stat-value { 
            font-weight: 700; 
            font-size: 24px;
            color: #111827;
        }
        
        /* CONTENT AREA */
        .q-content {
            flex: 1;
            display: flex;
            gap: 0;
            overflow: hidden;
        }
        .q-content-wrapper {
            flex: 1;
            display: flex;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        .q-left {
            flex: 1;
            border-right: 1px solid #e5e7eb;
            padding: 20px;
        }
        .q-right {
            width: 450px;
            padding: 20px;
            background: white;
        }
        .q-number { 
            font-size: 20px; 
            font-weight: 700;
            margin-bottom: 12px;
            color: #111827;
        }
        .q-text { 
            font-size: 18px; 
            line-height: 1.7; 
            color: #111827;
            margin-bottom: 15px;
            font-weight: 500;
            white-space: pre-wrap;
        }
        .answer-section-divider {
            display: none;
            margin: 20px 0 15px 0;
            padding-top: 15px;
            border-top: 3px solid #3b82f6;
        }
        .answer-section-title {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .answer-section-title i {
            color: #3b82f6;
        }
        
        /* IMAGE STYLES */
        .q-image { 
            max-width: 450px;
            max-height: 450px;
            width: auto;
            height: auto;
            margin: 15px 0;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            cursor: pointer;
            transition: all 0.2s;
            display: block;
            object-fit: contain;
            border: 2px solid #e5e7eb;
        }
        .q-image:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .option-image {
            max-width: 150px;
            max-height: 150px;
            width: auto;
            height: auto;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.2s;
            display: block;
            object-fit: contain;
            border: 2px solid #e5e7eb;
        }
        .option-image:hover {
            transform: scale(1.05);
            box-shadow: 0 3px 10px rgba(0,0,0,0.15);
        }
        
        /* IMAGE MODAL */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            animation: fadeIn 0.2s;
        }
        .image-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal-content {
            max-width: 95%;
            max-height: 95%;
            object-fit: contain;
            animation: zoomIn 0.2s;
        }
        @keyframes zoomIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10000;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.5);
            border-radius: 50%;
            transition: all 0.2s;
        }
        .modal-close:hover {
            background: rgba(255,255,255,0.2);
            transform: rotate(90deg);
        }
        .audio-container {
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .audio-icon {
            width: 70px;
            height: 70px;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .audio-icon:hover {
            background: #e5e7eb;
        }
        .audio-icon .headphone-icon {
            font-size: 32px;
            color: #374151;
            margin-bottom: 4px;
        }
        .audio-icon .play-icon {
            font-size: 16px;
            color: #3b82f6;
        }
        .audio-icon.loading {
            background: #fef3c7;
            border-color: #fbbf24;
            cursor: wait;
        }
        .audio-icon.loading .headphone-icon {
            color: #d97706;
            animation: pulse 1s infinite;
        }
        .audio-icon.playing {
            background: #6b7280;
            border-color: #4b5563;
        }
        .audio-icon.playing .headphone-icon {
            color: white;
            margin-bottom: 0;
        }
        .audio-icon.playing .play-icon {
            display: none;
        }
        .audio-icon.playing .pause-icon {
            display: flex;
            gap: 3px;
            margin-top: 4px;
        }
        .pause-icon {
            display: none;
        }
        .pause-bar {
            width: 3px;
            height: 14px;
            background: #3b82f6;
        }
        .audio-icon.completed {
            background: #6b7280;
            border-color: #4b5563;
        }
        .audio-icon.completed .headphone-icon {
            color: white;
        }
        .audio-icon.completed .play-icon {
            display: none;
        }
        .audio-icon.error {
            background: #fee;
            border-color: #dc2626;
        }
        .audio-icon.error .headphone-icon {
            color: #dc2626;
        }
        .q-audio { 
            display: none;
        }
        
        /* OPTIONS */
        .options { 
            display: flex; 
            flex-direction: column; 
            gap: 14px;
            padding-bottom: 80px;
        }
        .option-btn { 
            display: flex; 
            align-items: flex-start; 
            gap: 14px; 
            padding: 14px; 
            border: 2px solid #e5e7eb; 
            background: white; 
            border-radius: 6px; 
            cursor: pointer; 
            transition: all 0.2s;
        }
        .option-btn:hover { 
            border-color: #3b82f6; 
            background: #f8fafc;
        }
        .option-btn.selected { 
            border: 2px solid #dc2626;
            background: #fef2f2;
        }
        .option-circle { 
            width: 38px; 
            height: 38px; 
            border: 2px solid #d1d5db; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 600; 
            font-size: 17px;
            color: #6b7280;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .option-btn.selected .option-circle { 
            background: #3b82f6; 
            border-color: #3b82f6; 
            color: white;
        }
        .option-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }
        .option-text { 
            font-size: 17px;
            color: #111827;
            line-height: 1.6;
            font-weight: 500;
        }
        .option-audio-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .option-audio-icon {
            width: 50px;
            height: 50px;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .option-audio-icon:hover {
            background: #e5e7eb;
        }
        .option-audio-icon .headphone-icon {
            font-size: 24px;
            color: #374151;
        }
        .option-audio-icon .play-icon {
            font-size: 12px;
            color: #3b82f6;
            margin-top: 2px;
        }
        .option-audio-icon.loading {
            background: #fef3c7;
            border-color: #fbbf24;
            cursor: wait;
        }
        .option-audio-icon.loading .headphone-icon {
            color: #d97706;
            animation: pulse 1s infinite;
        }
        .option-audio-icon.playing {
            background: #6b7280;
            border-color: #4b5563;
        }
        .option-audio-icon.playing .headphone-icon {
            color: white;
        }
        .option-audio-icon.playing .play-icon {
            display: none;
        }
        .option-audio-icon.playing .pause-icon {
            display: flex;
            gap: 2px;
            margin-top: 2px;
        }
        .option-audio-icon .pause-icon {
            display: none;
        }
        .option-audio-icon .pause-bar {
            width: 2px;
            height: 10px;
            background: #3b82f6;
        }
        .option-audio-icon.completed {
            background: #6b7280;
            border-color: #4b5563;
        }
        .option-audio-icon.completed .headphone-icon {
            color: white;
        }
        .option-audio-icon.completed .play-icon {
            display: none;
        }
        .option-audio-icon.error {
            background: #fee;
            border-color: #dc2626;
        }
        .option-audio-icon.error .headphone-icon {
            color: #dc2626;
        }
        
        /* FOOTER */
        .q-footer { 
            padding: 12px 20px; 
            border-top: 1px solid #d1d5db;
            display: flex; 
            justify-content: space-between;
            gap: 10px;
            background: white;
            flex-shrink: 0;
            position: relative;
            z-index: 100;
        }
        .footer-btn { 
            padding: 12px 24px; 
            border: 2px solid #3b82f6; 
            background: white; 
            border-radius: 4px; 
            font-size: 15px; 
            font-weight: 600; 
            color: #3b82f6; 
            cursor: pointer; 
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .footer-btn:hover:not(:disabled) { 
            background: #3b82f6;
            color: white;
        }
        .footer-btn:disabled { 
            opacity: 0.3; 
            cursor: not-allowed;
            border-color: #d1d5db;
            color: #9ca3af;
        }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f3f4f6; }
        ::-webkit-scrollbar-thumb { background: #9ca3af; border-radius: 4px; }
        
        /* MOBILE RESPONSIVE */
        @media screen and (max-width: 768px) {
            .container {
                border: none;
            }
            
            .header {
                padding: 6px 10px;
                grid-template-columns: auto 1fr auto;
                gap: 6px;
            }
            
            .h-left {
                gap: 8px;
                flex-shrink: 0;
            }
            
            .h-photo {
                width: 40px;
                height: 48px;
            }
            
            .h-photo i {
                font-size: 20px !important;
            }
            
            .h-info-box {
                gap: 1px;
            }
            
            .h-quiz-title {
                font-size: 11px;
                font-weight: 700;
            }
            
            .h-center-text {
                font-size: 9px;
            }
            
            .h-center {
                gap: 8px;
                justify-content: center;
            }
            
            .h-center-item {
                gap: 4px;
            }
            
            .h-center-label {
                font-size: 9px;
                line-height: 1.1;
            }
            
            .h-center-value {
                font-size: 16px;
            }
            
            .h-right {
                gap: 8px;
                flex-shrink: 0;
            }
            
            .h-student {
                display: none;
            }
            
            .timer-box {
                font-size: 16px;
                padding: 6px 10px;
                min-width: 70px;
            }
            
            .grid-view {
                padding: 20px 10px;
            }
            
            .grids-container {
                gap: 30px;
                flex-direction: column;
            }
            
            .grid-section-title {
                font-size: 14px;
                padding: 8px 12px;
            }
            
            .grid-section-title i {
                font-size: 16px;
            }
            
            .questions-grid {
                grid-template-columns: repeat(5, 1fr);
                gap: 8px;
            }
            
            .q-number-btn {
                width: 100%;
                height: 60px;
                font-size: 18px;
            }
            
            .notice-text {
                font-size: 13px;
                padding: 12px 16px;
                margin-top: 20px;
            }
            
            .submit-btn-area {
                margin-top: 20px;
            }
            
            .submit-btn-box {
                padding: 12px 30px;
                font-size: 14px;
            }
            
            .q-header {
                padding: 8px 10px;
            }
            
            .q-stats {
                gap: 12px;
            }
            
            .stat-label {
                font-size: 10px;
            }
            
            .stat-value {
                font-size: 16px;
            }
            
            .q-content-wrapper {
                flex-direction: column;
            }
            
            .q-left {
                border-right: none;
                border-bottom: 2px solid #e5e7eb;
                padding: 12px;
            }
            
            .q-right {
                width: 100%;
                padding: 12px;
                padding-bottom: 100px;
            }
            
            .q-number {
                font-size: 18px;
                margin-bottom: 8px;
            }
            
            .q-text {
                font-size: 16px;
                margin-bottom: 10px;
            }
            
            .answer-section-divider {
                display: block;
            }
            
            .answer-section-title {
                font-size: 16px;
            }
            
            .q-image {
                max-width: 100%;
                max-height: 250px;
                margin: 10px 0;
            }
            
            .option-image {
                max-width: 100px;
                max-height: 100px;
            }
            
            .audio-icon {
                width: 55px;
                height: 55px;
            }
            
            .audio-icon .headphone-icon {
                font-size: 26px;
            }
            
            .audio-icon .play-icon {
                font-size: 14px;
            }
            
            .options {
                gap: 10px;
                padding-bottom: 100px;
            }
            
            .option-btn {
                padding: 10px;
                gap: 10px;
            }
            
            .option-circle {
                width: 36px;
                height: 36px;
                font-size: 16px;
            }
            
            .option-text {
                font-size: 15px;
            }
            
            .option-audio-icon {
                width: 42px;
                height: 42px;
            }
            
            .option-audio-icon .headphone-icon {
                font-size: 20px;
            }
            
            .option-audio-icon .play-icon {
                font-size: 10px;
            }
            
            .q-footer {
                padding: 10px;
                gap: 8px;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                border-top: 2px solid #3b82f6;
                box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
            }
            
            .footer-btn {
                padding: 12px 8px;
                font-size: 12px;
                flex: 1;
                gap: 4px;
                justify-content: center;
                border-width: 2px;
            }
            
            .footer-btn i {
                font-size: 11px;
            }
            
            .modal-close {
                top: 10px;
                right: 10px;
                width: 40px;
                height: 40px;
                font-size: 30px;
            }
        }
        
        @media screen and (max-width: 375px) {
            .h-quiz-title {
                font-size: 10px;
            }
            
            .h-center-text {
                font-size: 8px;
            }
            
            .h-center-label {
                font-size: 8px;
            }
            
            .h-center-value {
                font-size: 14px;
            }
            
            .timer-box {
                font-size: 14px;
                padding: 5px 8px;
                min-width: 60px;
            }
            
            .q-number-btn {
                height: 55px;
                font-size: 16px;
            }
            
            .footer-btn {
                font-size: 12px;
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div class="loading-text">Initializing Quiz...</div>
        <div class="loading-progress" id="loadingProgress">Ready</div>
        <div class="loading-bar">
            <div class="loading-bar-fill" id="loadingBarFill"></div>
        </div>
    </div>
    
    <div class="image-modal" id="imageModal" onclick="closeModal()">
        <span class="modal-close" onclick="closeModal()">&times;</span>
        <img class="modal-content" id="modalImage" onclick="event.stopPropagation()">
    </div>
    <div class="container">
        <div class="header">
            <div class="h-left">
                <?php if ($student_img): ?>
                    <img src="<?php echo htmlspecialchars($student_img); ?>" class="h-photo" alt="Student">
                <?php else: ?>
                    <div class="h-photo">
                        <i class="fas fa-user" style="font-size: 28px; color: #9ca3af;"></i>
                    </div>
                <?php endif; ?>
                <div class="h-info-box">
                    <div class="h-quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></div>
                    <div class="h-center-text">DREAM KOREAN ACADEMY</div>
                </div>
            </div>
            <div class="h-center">
                <div class="h-center-item">
                    <div class="h-center-label">Total<br>questions</div>
                    <div class="h-center-value"><?php echo $total; ?></div>
                </div>
                <div class="h-center-item">
                    <div class="h-center-label">Remaining<br>questions</div>
                    <div class="h-center-value" id="remainingCount"><?php echo $total; ?></div>
                </div>
            </div>
            <div class="h-right">
                <div class="h-student">
                    <div class="h-code"><?php echo htmlspecialchars($student_code); ?></div>
                    <div class="h-name"><?php echo htmlspecialchars($student_name); ?></div>
                </div>
                <div class="timer-box" id="timer">
                    <?php echo sprintf('%02d:%02d', floor($quiz['time_limit']), $quiz['time_limit'] % 60); ?>
                </div>
            </div>
        </div>
        <div class="main">
            <div class="grid-view" id="gridView">
                <div class="grids-container">
                    <div class="grid-section">
                        <div class="grid-section-title reading">
                            <i class="fas fa-book"></i>
                            <span>Reading (<?php echo $reading_count; ?> questions)</span>
                        </div>
                        <div class="questions-grid" id="readingGrid"></div>
                    </div>
                    <div class="grid-section">
                        <div class="grid-section-title listening">
                            <i class="fas fa-headphones"></i>
                            <span>Listening (<?php echo $listening_count; ?> questions)</span>
                        </div>
                        <div class="questions-grid" id="listeningGrid"></div>
                    </div>
                </div>
                <div class="notice-text">
                    If anything unusual happens, raise your hand immediately and notify the proctor.
                </div>
                <div class="submit-btn-area">
                    <button class="submit-btn-box" onclick="submitQuiz()">සබ්මිට් කරන්න</button>
                </div>
            </div>
            <div class="question-view" id="questionView">
                <div class="q-header">
                    <div class="q-stats">
                        <div class="q-stat">
                            <span class="stat-label">Total questions</span>
                            <span class="stat-value"><?php echo $total; ?></span>
                        </div>
                        <div class="q-stat">
                            <span class="stat-label">Remaining</span>
                            <span class="stat-value" id="rem"><?php echo $total; ?></span>
                        </div>
                    </div>
                </div>
                <div class="q-content">
                    <div class="q-content-wrapper">
                        <div class="q-left">
                            <div class="q-number" id="qnum">1.</div>
                            <div class="q-text" id="qtext"></div>
                            <div id="media"></div>
                        </div>
                        <div class="q-right">
                            <div class="answer-section-divider">
                                <div class="answer-section-title">
                                    <i class="fas fa-list-check"></i> Answer Options
                                </div>
                            </div>
                            <div class="options" id="opts"></div>
                        </div>
                    </div>
                </div>
                <div class="q-footer">
                    <button class="footer-btn" id="prevBtn" onclick="prev()" disabled>
                        <i class="fas fa-chevron-left"></i> පසුපසට 
                    </button>
                    <button class="footer-btn" onclick="backToGrid()">
                        <i class="fas fa-th"></i> සියලුම ප්‍රශ්න
                    </button>
                    <button class="footer-btn" id="nextBtn" onclick="next()">
                        ඉදිරියට <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
        const QUESTIONS = <?php echo json_encode($qdata); ?>;
        const QUIZ_ID = <?php echo $quiz_id; ?>;
        const CODE = '<?php echo $student_code; ?>';
        const IS_PUBLIC_QUIZ = <?php echo $is_public_quiz ? 'true' : 'false'; ?>;
        const PUBLIC_STUDENT_ID = <?php echo $is_public_quiz ? $public_student_id : 'null'; ?>;
        const TOTAL = <?php echo $total; ?>;
        const TIME_LIMIT = <?php echo $time_limit; ?>;
        const READING_COUNT = <?php echo $reading_count; ?>;
        const LISTENING_COUNT = <?php echo $listening_count; ?>;
        
        let current = 0;
        let answers = {};
        let timeLeft = TIME_LIMIT;
        let timer = null;
        let currentAudio = null;
        // audioStates values: undefined -> never played, 'completed'/'disabled' -> already played once (locked)
        let audioStates = {};
        
        // ===== OPTIMIZED AUDIO MANAGEMENT =====
        const audioCache = new Map(); // In-memory blob cache
        const loadingAudio = new Set(); // Track currently loading audio
        const MAX_CONCURRENT_LOADS = 3; // Limit concurrent requests
        let activeAudioLoads = 0; // actually track/enforce concurrency
        const AUDIO_READY_TIMEOUT_MS = 12000; // don't wait forever for canplaythrough
        const AUDIO_FETCH_TIMEOUT_MS = 10000; // per-attempt fetch timeout
        const DB_INIT_TIMEOUT_MS = 3000; // don't let a stuck IndexedDB hang the loading screen
        
        // IndexedDB for persistent caching
        let db = null;
        const DB_NAME = 'QuizAudioCache';
        const STORE_NAME = 'audioFiles';
        
        document.addEventListener('DOMContentLoaded', function() {
            initializeDB().then(() => {
                initializeQuiz();
            }).catch(err => {
                console.error('DB init error, proceeding without cache:', err);
                initializeQuiz();
            });
        });
        
        // Initialize IndexedDB (timeout + onblocked so this can never hang the loading screen)
        async function initializeDB() {
            const openPromise = new Promise((resolve, reject) => {
                const request = indexedDB.open(DB_NAME, 1);

                request.onerror = () => reject(request.error);
                request.onsuccess = () => {
                    db = request.result;
                    resolve(db);
                };
                request.onblocked = () => reject(new Error('IndexedDB open blocked (another tab open?)'));

                request.onupgradeneeded = (event) => {
                    const upDb = event.target.result;
                    if (!upDb.objectStoreNames.contains(STORE_NAME)) {
                        const store = upDb.createObjectStore(STORE_NAME, { keyPath: 'url' });
                        store.createIndex('timestamp', 'timestamp', { unique: false });
                    }
                };
            });

            const timeoutPromise = new Promise((_, reject) => {
                setTimeout(() => reject(new Error('IndexedDB init timed out')), DB_INIT_TIMEOUT_MS);
            });

            return Promise.race([openPromise, timeoutPromise]);
        }
        
        // Get audio from IndexedDB
        async function getFromDB(url) {
            if (!db) return null;
            return new Promise((resolve, reject) => {
                const transaction = db.transaction([STORE_NAME], 'readonly');
                const store = transaction.objectStore(STORE_NAME);
                const request = store.get(url);
                
                request.onsuccess = () => {
                    const result = request.result;
                    if (result) {
                        // Check if cached data is not too old (7 days)
                        const age = Date.now() - result.timestamp;
                        if (age < 7 * 24 * 60 * 60 * 1000) {
                            resolve(result.blob);
                        } else {
                            resolve(null);
                        }
                    } else {
                        resolve(null);
                    }
                };
                request.onerror = () => resolve(null);
            });
        }
        
        // Save audio to IndexedDB
        async function saveToDB(url, blob) {
            if (!db) return;
            return new Promise((resolve) => {
                try {
                    const transaction = db.transaction([STORE_NAME], 'readwrite');
                    const store = transaction.objectStore(STORE_NAME);
                    const data = {
                        url: url,
                        blob: blob,
                        timestamp: Date.now()
                    };
                    store.put(data);
                    transaction.oncomplete = () => resolve();
                    transaction.onerror = () => resolve(); // Fail silently
                } catch(e) {
                    resolve(); // Fail silently
                }
            });
        }
        
        // Load audio with lazy loading, caching, concurrency limiting and timeouts
        async function loadAudio(url, stateKey, iconId) {
            // Check memory cache first
            if (audioCache.has(url)) {
                return audioCache.get(url);
            }
            
            // Check if already loading
            if (loadingAudio.has(url)) {
                return new Promise((resolve) => {
                    const checkInterval = setInterval(() => {
                        if (audioCache.has(url)) {
                            clearInterval(checkInterval);
                            resolve(audioCache.get(url));
                        } else if (!loadingAudio.has(url)) {
                            clearInterval(checkInterval);
                            resolve(null);
                        }
                    }, 100);
                });
            }

            // Enforce MAX_CONCURRENT_LOADS instead of just declaring it.
            // Without this, preloads fire every request at once and can flood
            // the server, causing timeouts/errors and stuck yellow icons.
            while (activeAudioLoads >= MAX_CONCURRENT_LOADS) {
                await new Promise(r => setTimeout(r, 150));
                // If someone else loaded it while we waited, reuse it.
                if (audioCache.has(url)) return audioCache.get(url);
            }
            activeAudioLoads++;
            
            // Add loading indicator
            const icon = document.getElementById(iconId);
            if (icon) icon.classList.add('loading');
            
            loadingAudio.add(url);
            
            try {
                // Check IndexedDB cache
                let blob = await getFromDB(url);
                
                if (!blob) {
                    // Fetch from server with retry
                    blob = await fetchAudioWithRetry(url, 3);
                    
                    if (blob) {
                        // Save to IndexedDB for future use
                        saveToDB(url, blob);
                    }
                }
                
                if (blob) {
                    // Create blob URL and audio element
                    const blobUrl = URL.createObjectURL(blob);
                    const audio = new Audio(blobUrl);
                    audio.preload = 'auto';
                    
                    // Race canplaythrough/error against a timeout so a stalled
                    // decode never leaves the icon stuck yellow forever.
                    await Promise.race([
                        new Promise((resolve, reject) => {
                            audio.addEventListener('canplaythrough', resolve, { once: true });
                            audio.addEventListener('error', () => reject(new Error('audio element error')), { once: true });
                            audio.load();
                        }),
                        new Promise((_, reject) => {
                            setTimeout(() => reject(new Error('audio ready timeout')), AUDIO_READY_TIMEOUT_MS);
                        })
                    ]);
                    
                    // Cache the audio element
                    audioCache.set(url, audio);
                    
                    if (icon) icon.classList.remove('loading');
                    loadingAudio.delete(url);
                    activeAudioLoads--;
                    
                    return audio;
                }
                
            } catch (error) {
                console.error('Audio load error:', url, error);
                if (icon) {
                    icon.classList.remove('loading');
                    icon.classList.add('error');
                }
            }
            
            loadingAudio.delete(url);
            activeAudioLoads--;
            return null;
        }
        
        // Fetch audio with retry logic (per-attempt timeout via AbortController
        // so a hung server response can't block the whole retry chain)
        async function fetchAudioWithRetry(url, maxRetries) {
            for (let attempt = 1; attempt <= maxRetries; attempt++) {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), AUDIO_FETCH_TIMEOUT_MS);
                try {
                    // Add random delay to distribute requests
                    if (attempt > 1) {
                        await new Promise(resolve => setTimeout(resolve, Math.random() * 1000 + 500 * attempt));
                    }
                    
                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'Accept': 'audio/*',
                        },
                        cache: 'force-cache', // Use browser cache
                        signal: controller.signal
                    });
                    
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    
                    const blob = await response.blob();
                    clearTimeout(timeoutId);
                    return blob;
                    
                } catch (error) {
                    console.warn(`Audio fetch attempt ${attempt} failed:`, url, error);
                    if (attempt === maxRetries) {
                        throw error;
                    }
                } finally {
                    clearTimeout(timeoutId);
                }
            }
            return null;
        }
        
        // Preload audio for current and nearby questions.
        // Skips anything already played/locked - no point preloading it again.
        async function preloadNearbyAudio(questionIndex) {
            const toPreload = [];
            
            // Current question
            const current = QUESTIONS[questionIndex];
            if (current?.audio && audioStates['main-' + questionIndex] !== 'disabled') {
                toPreload.push(current.audio);
            }
            if (current?.options) {
                current.options.forEach((o, oi) => {
                    const stateKey = 'opt-' + questionIndex + '-' + oi;
                    if (o.audio && audioStates[stateKey] !== 'disabled') toPreload.push(o.audio);
                });
            }
            
            // Next 2 questions
            for (let i = 1; i <= 2; i++) {
                const nextIdx = questionIndex + i;
                const next = QUESTIONS[nextIdx];
                if (next?.audio && audioStates['main-' + nextIdx] !== 'disabled') {
                    toPreload.push(next.audio);
                }
                if (next?.options) {
                    next.options.forEach((o, oi) => {
                        const stateKey = 'opt-' + nextIdx + '-' + oi;
                        if (o.audio && audioStates[stateKey] !== 'disabled') toPreload.push(o.audio);
                    });
                }
            }
            
            // Load in background (no await - fire and forget).
            // loadAudio() internally queues past MAX_CONCURRENT_LOADS, so
            // this doesn't flood the server with simultaneous requests.
            toPreload.forEach(url => {
                if (!audioCache.has(url) && !loadingAudio.has(url)) {
                    loadAudio(url, 'preload', '').catch(() => {}); // Fail silently
                }
            });
        }
        
        // Lock an audio icon visually once it has been fully played
        function lockAudioIcon(icon, stateKey) {
            icon.classList.remove('playing');
            icon.classList.add('completed');
            icon.style.opacity = '0.5';
            icon.style.cursor = 'not-allowed';
            icon.style.pointerEvents = 'none';
            audioStates[stateKey] = 'disabled';
        }
        
        // Play audio with lazy loading. Each audio clip can only be played once -
        // clicking a locked icon shows a notice instead of replaying it.
        async function toggleAudioLazy(iconId, audioSrc, stateKey) {
            const icon = document.getElementById(iconId);
            if (!icon) return;
            
            // Already played once - refuse to replay
            if (audioStates[stateKey] === 'disabled') {
                Swal.fire({
                    title: 'Audio Already Played',
                    text: 'This audio can only be played once.',
                    icon: 'info',
                    confirmButtonText: 'OK',
                    timer: 2000
                });
                return;
            }
            
            // Stop current audio if playing
            if (currentAudio && currentAudio.src !== audioSrc) {
                currentAudio.pause();
                currentAudio.currentTime = 0;
                const oldIcon = document.querySelector('.audio-icon.playing, .option-audio-icon.playing');
                if (oldIcon) oldIcon.classList.remove('playing');
                currentAudio = null;
            }
            
            // Get or load audio
            let audio = audioCache.get(audioSrc);
            
            if (!audio) {
                icon.classList.remove('error');
                icon.classList.add('loading');
                audio = await loadAudio(audioSrc, stateKey, iconId);
                
                if (!audio) {
                    icon.classList.remove('loading');
                    icon.classList.add('error');
                    Swal.fire({
                        title: 'Audio Error',
                        text: 'Failed to load audio. Tap the icon to try again, or notify the proctor.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        timer: 3000
                    });
                    return;
                }
            }
            
            // Play only - no pause/resume, matching exam rules (one full playthrough)
            if (audio.paused) {
                try {
                    await audio.play();
                    icon.classList.add('playing');
                    icon.classList.remove('completed', 'error', 'loading');
                    currentAudio = audio;
                    
                    audio.onended = () => {
                        lockAudioIcon(icon, stateKey);
                        currentAudio = null;
                    };
                } catch (error) {
                    console.error('Playback error:', error);
                    icon.classList.remove('loading', 'playing');
                    icon.classList.add('error');
                }
            } else {
                // Clicking again mid-playback stops it entirely and locks it,
                // rather than allowing pause/resume.
                audio.pause();
                audio.currentTime = 0;
                lockAudioIcon(icon, stateKey);
                currentAudio = null;
            }
        }
        
        // Initialize quiz (no preloading, instant start)
        function initializeQuiz() {
            document.getElementById('loadingOverlay').style.display = 'none';
            buildGrids();
            startTimer();
        }
        
        function openModal(imageSrc) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.classList.add('show');
            modalImg.src = imageSrc;
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });
        
        function buildGrids() {
            const rGrid = document.getElementById('readingGrid');
            const lGrid = document.getElementById('listeningGrid');
            QUESTIONS.forEach(q => {
                const btn = document.createElement('button');
                btn.className = 'q-number-btn';
                btn.id = 'qbtn-' + q.idx;
                btn.textContent = q.order_no;
                btn.type = 'button';
                btn.onclick = () => loadQuestion(q.idx);
                if (q.type == 'Reading') {
                    rGrid.appendChild(btn);
                } else {
                    lGrid.appendChild(btn);
                }
            });
        }
        
        function loadQuestion(idx) {
            stopAllAudio();
            current = idx;
            const q = QUESTIONS[idx];
            if (!q) return;
            
            // Preload nearby questions' audio
            preloadNearbyAudio(idx);
            
            document.getElementById('gridView').classList.add('hide');
            document.getElementById('questionView').classList.add('show');
            
            document.getElementById('qnum').textContent = q.order_no + '.';
            document.getElementById('qtext').textContent = q.text;
            
            const med = document.getElementById('media');
            med.innerHTML = '';
            
            if (q.image_id) {
                const imgWrapper = document.createElement('div');
                imgWrapper.style.marginBottom = '10px';
                const img = document.createElement('img');
                img.src = 'get_image.php?id=' + q.image_id;
                img.className = 'q-image';
                img.alt = 'Click to enlarge';
                img.title = 'Click to enlarge image';
                img.onclick = function() { openModal(this.src); };
                img.onerror = function() { this.style.display = 'none'; };
                const hint = document.createElement('small');
                hint.style.display = 'block';
                hint.style.color = '#6b7280';
                hint.style.fontSize = '12px';
                hint.style.marginTop = '5px';
                hint.innerHTML = '<i class="fas fa-search-plus"></i> Click image to enlarge';
                imgWrapper.appendChild(img);
                imgWrapper.appendChild(hint);
                med.appendChild(imgWrapper);
            }
            
            if (q.audio) {
                const container = document.createElement('div');
                container.className = 'audio-container';
                const icon = document.createElement('div');
                icon.className = 'audio-icon';
                const mainStateKey = 'main-' + idx;
                if (audioStates[mainStateKey] === 'completed' || audioStates[mainStateKey] === 'disabled') {
                    icon.classList.add('completed');
                }
                if (audioStates[mainStateKey] === 'disabled') {
                    icon.style.opacity = '0.5';
                    icon.style.cursor = 'not-allowed';
                    icon.style.pointerEvents = 'none';
                }
                icon.id = 'mainAudio-' + idx;
                icon.innerHTML = `
                    <i class="fas fa-headphones headphone-icon"></i>
                    <i class="fas fa-play play-icon"></i>
                    <div class="pause-icon">
                        <div class="pause-bar"></div>
                        <div class="pause-bar"></div>
                    </div>
                `;
                icon.onclick = () => toggleAudioLazy('mainAudio-' + idx, q.audio, mainStateKey);
                container.appendChild(icon);
                med.appendChild(container);
            }
            
            const opts = document.getElementById('opts');
            opts.innerHTML = '';
            q.options.forEach((o, oi) => {
                const btn = document.createElement('button');
                btn.className = 'option-btn' + (answers[q.id] == o.id ? ' selected' : '');
                btn.type = 'button';
                btn.onclick = () => selectOption(q.id, o.id, idx);
                
                let content = `<div class="option-circle">${oi + 1}</div><div class="option-content">`;
                if (o.text) content += `<div class="option-text">${esc(o.text)}</div>`;
                
                if (o.image_id) {
                    const optImageId = 'optImg-' + idx + '-' + oi;
                    content += `
                        <div style="margin: 8px 0;">
                            <img src="get_option_image.php?id=${o.image_id}" 
                                 class="option-image" 
                                 alt="Click to enlarge" 
                                 title="Click to enlarge image"
                                 id="${optImageId}"
                                 onclick="event.stopPropagation(); openModal(this.src);"
                                 onerror="this.style.display='none';">
                            <small style="display:block; color:#6b7280; font-size:11px; margin-top:3px;">
                                <i class="fas fa-search-plus"></i> Click to enlarge
                            </small>
                        </div>
                    `;
                }
                
                if (o.audio) {
                    const audioId = 'optAudio-' + idx + '-' + oi;
                    const stateKey = 'opt-' + idx + '-' + oi;
                    const isDisabled = audioStates[stateKey] === 'disabled';
                    const optAudioClass = (audioStates[stateKey] === 'completed' || isDisabled) ? 'completed' : '';
                    const optAudioStyle = isDisabled ? 'style="opacity:0.5;cursor:not-allowed;pointer-events:none;"' : '';
                    content += `
                        <div class="option-audio-container">
                            <div class="option-audio-icon ${optAudioClass}" 
                                 ${optAudioStyle}
                                 id="${audioId}" 
                                 onclick="event.stopPropagation(); toggleAudioLazy('${audioId}', '${o.audio}', '${stateKey}')">
                                <i class="fas fa-headphones headphone-icon"></i>
                                <i class="fas fa-play play-icon"></i>
                                <div class="pause-icon">
                                    <div class="pause-bar"></div>
                                    <div class="pause-bar"></div>
                                </div>
                            </div>
                        </div>
                    `;
                }
                content += `</div>`;
                btn.innerHTML = content;
                opts.appendChild(btn);
            });
            
            document.getElementById('prevBtn').disabled = (idx == 0);
            const nextBtn = document.getElementById('nextBtn');
            if (idx === TOTAL - 1) {
                nextBtn.innerHTML = 'සබ්මිට් කරන්න <i class="fas fa-check"></i>';
                nextBtn.onclick = () => submitQuiz();
            } else {
                nextBtn.innerHTML = 'ඉදිරියට <i class="fas fa-chevron-right"></i>';
                nextBtn.onclick = () => next();
            }
            
            const wrapper = document.querySelector('.q-content-wrapper');
            if (wrapper) wrapper.scrollTop = 0;
            updateStats();
        }
        
        function stopAllAudio() {
            if (currentAudio) {
                currentAudio.pause();
                currentAudio.currentTime = 0;
                currentAudio = null;
            }
            document.querySelectorAll('.audio-icon, .option-audio-icon').forEach(icon => {
                icon.classList.remove('playing');
            });
        }
        
        function selectOption(qid, oid, idx) {
            answers[qid] = oid;
            loadQuestion(idx);
            const btn = document.getElementById('qbtn-' + idx);
            if (btn) btn.classList.add('answered');
        }
        
        function prev() {
            if (current > 0) loadQuestion(current - 1);
        }
        
        function next() {
            if (current < TOTAL - 1) loadQuestion(current + 1);
        }
        
        function backToGrid() {
            stopAllAudio();
            closeModal();
            document.getElementById('questionView').classList.remove('show');
            document.getElementById('gridView').classList.remove('hide');
        }
        
        function startTimer() {
            updateTimer();
            timer = setInterval(() => {
                timeLeft--;
                updateTimer();
                if (timeLeft <= 0) {
                    clearInterval(timer);
                    Swal.fire({
                        title: 'Time is Over!',
                        text: 'Your exam will be submitted automatically.',
                        icon: 'warning',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            setTimeout(() => {
                                submitQuiz(true);
                            }, 1000);
                        }
                    });
                }
            }, 1000);
        }
        
        function updateTimer() {
            const m = Math.floor(timeLeft / 60);
            const s = timeLeft % 60;
            const t = document.getElementById('timer');
            t.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            if (timeLeft <= 300) t.classList.add('warn');
        }
        
        function updateStats() {
            const ans = Object.keys(answers).length;
            const rem = TOTAL - ans;
            document.getElementById('rem').textContent = rem;
            document.getElementById('remainingCount').textContent = rem;
        }
        
        function submitQuiz(auto = false) {
            const ans = Object.keys(answers).length;
            
            const warningHtml = `
                <div style="text-align: center;">
                    <div class="submit-warning-icon">⚠️</div>
                    <p style="margin-bottom: 10px;"><strong>Are you sure you want to submit?</strong></p>
                    <p style="font-size: 14px; margin-bottom: 15px;">
                        You have answered <strong>${ans} of ${TOTAL}</strong> questions.
                    </p>
                    <p style="font-size: 13px; color: #dc2626; font-weight: 600; margin-bottom: 0;">
                        <i class="fas fa-exclamation-circle"></i> This action cannot be undone after submission!
                    </p>
                </div>
            `;
            
            if (!auto) {
                Swal.fire({
                    title: 'Submit Exam',
                    html: warningHtml,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: '<i class="fas fa-check"></i> Yes, Submit',
                    cancelButtonText: 'Cancel',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: (modal) => {
                        modal.querySelectorAll('.swal2-styled').forEach(btn => {
                            btn.style.fontSize = '14px';
                            btn.style.fontWeight = '600';
                            btn.style.padding = '12px 24px';
                        });
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        performSubmit();
                    }
                });
            } else {
                performSubmit();
            }
        }
        
        function performSubmit() {
            stopAllAudio();
            closeModal();
            clearInterval(timer);
            
            const form = new FormData();
            form.append('quiz_id', QUIZ_ID);
            form.append('answers', JSON.stringify(answers));
            form.append('time_taken', TIME_LIMIT - timeLeft);
            
            let submitUrl;
            if (IS_PUBLIC_QUIZ) {
                form.append('public_student_id', PUBLIC_STUDENT_ID);
                submitUrl = 'submit_public_quiz.php';
            } else {
                form.append('student_code', CODE);
                submitUrl = 'submit_quiz.php';
            }
            
            Swal.fire({
                title: 'Submitting...',
                text: 'Please wait while your exam is being submitted.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch(submitUrl, { method: 'POST', body: form })
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        Swal.fire({
                            title: 'Submitted Successfully!',
                            html: '<p style="font-size: 16px;">Your exam has been submitted.</p><p style="font-size: 14px; color: #6b7280;">Redirecting to Color Test...</p>',
                            icon: 'success',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                setTimeout(() => {
                                    window.location.href = 'color_exam.php?quiz_id=' + QUIZ_ID + '&attempt_id=' + d.attempt_id;
                                }, 1500);
                            }
                        });
                    } else {
                        Swal.fire({
                            title: 'Submission Error',
                            text: d.message || 'Error submitting exam. Please try again or contact the proctor.',
                            icon: 'error',
                            confirmButtonText: 'Retry',
                            showCancelButton: true,
                            cancelButtonText: 'Contact Proctor'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                performSubmit();
                            }
                        });
                    }
                })
                .catch(e => { 
                    console.error('Submit error:', e);
                    Swal.fire({
                        title: 'Network Error',
                        text: 'Could not submit exam. Please check your connection and try again.',
                        icon: 'error',
                        confirmButtonText: 'Retry',
                        showCancelButton: true,
                        cancelButtonText: 'Contact Proctor'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            performSubmit();
                        }
                    });
                });
        }
        
        function esc(t) {
            const d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML;
        }
        
        window.addEventListener('beforeunload', e => {
            if (Object.keys(answers).length > 0 && timeLeft > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        
        document.addEventListener('keydown', e => {
            if (document.getElementById('questionView').classList.contains('show')) {
                if (e.key == 'ArrowLeft') prev();
                if (e.key == 'ArrowRight') next();
                if (e.key >= '1' && e.key <= '4') {
                    const obtn = document.querySelectorAll('.option-btn');
                    if (obtn[parseInt(e.key) - 1]) obtn[parseInt(e.key) - 1].click();
                }
            }
        });
        
        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            // Release blob URLs
            audioCache.forEach((audio, url) => {
                if (audio.src.startsWith('blob:')) {
                    URL.revokeObjectURL(audio.src);
                }
            });
        });
    </script>
</body>
</html>
<?php
$q_stmt->close();
$quiz_stmt->close();
$attempts_stmt->close();
$conn->close();
?>