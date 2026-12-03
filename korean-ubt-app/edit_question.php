<?php
$page_title = "Edit Question";
require_once 'config.php';
include 'header.php';

if (!isset($_GET['id']) || !isset($_GET['quiz_id'])) {
    header("Location: quizzes.php");
    exit;
}

$question_id = intval($_GET['id']);
$quiz_id = intval($_GET['quiz_id']);
$user_id = getCurrentUser();
$conn = getDBConnection();

// Verify ownership and get question details
$sql = "SELECT q.*, qi.id as image_id, qi.image_name 
        FROM questions q 
        LEFT JOIN question_images qi ON q.id = qi.question_id
        JOIN quizzes qz ON q.quiz_id = qz.id 
        WHERE q.id = ? AND q.quiz_id = ? AND qz.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $question_id, $quiz_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$question = $result->fetch_assoc();

if (!$question) {
    $_SESSION['error_message'] = "Question not found!";
    header("Location: add_questions.php?quiz_id=" . $quiz_id);
    exit;
}

// Get options for this question
$opt_sql = "SELECT * FROM options WHERE question_id = ? ORDER BY id";
$opt_stmt = $conn->prepare($opt_sql);
$opt_stmt->bind_param("i", $question_id);
$opt_stmt->execute();
$options_result = $opt_stmt->get_result();
$options = $options_result->fetch_all(MYSQLI_ASSOC);

// Find correct option index
$correct_option_index = 0;
foreach ($options as $index => $option) {
    if ($option['is_correct'] == 1) {
        $correct_option_index = $index;
        break;
    }
}

// Get quiz title
$quiz_sql = "SELECT title FROM quizzes WHERE id = ?";
$quiz_stmt = $conn->prepare($quiz_sql);
$quiz_stmt->bind_param("i", $quiz_id);
$quiz_stmt->execute();
$quiz_result = $quiz_stmt->get_result();
$quiz = $quiz_result->fetch_assoc();
?>

<main class="main-content">
    <div class="container">
        <div class="breadcrumb">
            <a href="add_questions.php?quiz_id=<?php echo $quiz_id; ?>">
                <i class="fas fa-arrow-left"></i> Back to Questions
            </a>
        </div>

        <div class="dashboard-header">
            <div>
                <h1>Edit Question</h1>
                <p>Update question for: <?php echo htmlspecialchars($quiz['title']); ?></p>
            </div>
        </div>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    echo $_SESSION['error_message']; 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form id="editQuestionForm" method="POST" action="update_question.php" enctype="multipart/form-data">
                <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                
                <div class="form-group">
                    <label for="questionText">Question Text *</label>
                    <textarea id="questionText" name="question_text" rows="3" required placeholder="Enter your question here"><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="questionType">Question Type *</label>
                        <select id="questionType" name="question_type" required onchange="handleQuestionTypeChange()">
                            <option value="Reading" <?php echo $question['question_type'] === 'Reading' ? 'selected' : ''; ?>>Reading</option>
                            <option value="Listening" <?php echo $question['question_type'] === 'Listening' ? 'selected' : ''; ?>>Listening</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="questionPoints">Points *</label>
                        <input type="number" id="questionPoints" name="points" min="0.1" step="0.1" value="<?php echo number_format($question['points'], 2); ?>" required>
                        <small>Supports decimal values (e.g., 0.5, 1.5, 2.25)</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="questionImage">
                            <i class="fas fa-image"></i> Upload New Image (Optional)
                        </label>
                        <input type="file" id="questionImage" name="question_image" accept="image/*" onchange="previewImage(this)">
                        <small>Max size: 10MB. Formats: JPG, PNG, GIF, WEBP</small>
                        
                        <?php if ($question['image_id']): ?>
                            <div class="current-image">
                                <p><strong>Current Image:</strong> <?php echo htmlspecialchars($question['image_name']); ?></p>
                                <img src="get_image.php?id=<?php echo $question['image_id']; ?>" alt="Current Image" style="max-width: 200px; max-height: 200px; border-radius: 8px; margin-top: 0.5rem;">
                                <label style="display: block; margin-top: 0.5rem;">
                                    <input type="checkbox" name="remove_image" value="1"> Remove current image
                                </label>
                            </div>
                        <?php endif; ?>
                        
                        <div id="imagePreview" class="file-preview"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="questionAudio">
                            <i class="fas fa-music"></i> Upload New Audio (Optional)
                        </label>
                        <input type="file" id="questionAudio" name="question_audio" accept="audio/*" onchange="previewAudio(this)">
                        <small>Max size: 10MB. Formats: MP3, WAV</small>
                        
                        <?php if ($question['audio_path']): ?>
                            <div class="current-audio">
                                <p><strong>Current Audio:</strong></p>
                                <audio controls style="width: 100%; max-width: 300px; margin-top: 0.5rem;">
                                    <source src="<?php echo $question['audio_path']; ?>" type="audio/mpeg">
                                    Your browser does not support the audio element.
                                </audio>
                                <label style="display: block; margin-top: 0.5rem;">
                                    <input type="checkbox" name="remove_audio" value="1"> Remove current audio
                                </label>
                            </div>
                        <?php endif; ?>
                        
                        <div id="audioPreview" class="file-preview"></div>
                    </div>
                </div>

                <div id="optionsSection" style="<?php echo $question['question_type'] === 'short' ? 'display: none;' : ''; ?>">
                    <div class="form-group">
                        <label>Answer Options *</label>
                        <div id="optionsContainer">
                            <?php if ($question['question_type'] === 'true-false'): ?>
                                <div class="option-input-group-enhanced">
                                    <div class="option-header">
                                        <input type="radio" name="correct_option" value="0" <?php echo $correct_option_index === 0 ? 'checked' : ''; ?> required>
                                        <span class="option-number">True</span>
                                    </div>
                                    <input type="text" name="options[0][text]" value="True" readonly required class="option-text-input">
                                    
                                    <?php 
                                    // Get existing media for True option
                                    $true_option = $options[0] ?? null;
                                    if ($true_option):
                                        $opt_img_sql = "SELECT id, image_name FROM option_images WHERE option_id = ?";
                                        $opt_img_stmt = $conn->prepare($opt_img_sql);
                                        $opt_img_stmt->bind_param("i", $true_option['id']);
                                        $opt_img_stmt->execute();
                                        $opt_img_result = $opt_img_stmt->get_result();
                                        $true_option_image = $opt_img_result->fetch_assoc();
                                        $opt_img_stmt->close();
                                    ?>
                                    
                                    <div class="option-media-upload">
                                        <div class="media-upload-item">
                                            <label>
                                                <i class="fas fa-image"></i> Option Image
                                                <input type="file" name="options[0][image]" accept="image/*" onchange="previewOptionImage(this, 0)" class="option-image-input">
                                            </label>
                                            <?php if (isset($true_option_image) && $true_option_image): ?>
                                                <div class="current-media">
                                                    <img src="get_option_image.php?id=<?php echo $true_option_image['id']; ?>" 
                                                         style="max-width: 150px; max-height: 150px; border-radius: 8px; margin-top: 0.5rem;">
                                                    <label style="display: block; margin-top: 0.5rem;">
                                                        <input type="checkbox" name="options[0][remove_image]" value="1"> Remove image
                                                    </label>
                                                </div>
                                            <?php endif; ?>
                                            <div id="optionImagePreview0" class="option-preview"></div>
                                        </div>
                                        
                                        <div class="media-upload-item">
                                            <label>
                                                <i class="fas fa-music"></i> Option Audio
                                                <input type="file" name="options[0][audio]" accept="audio/*" onchange="previewOptionAudio(this, 0)" class="option-audio-input">
                                            </label>
                                            <?php if (isset($true_option['audio_path']) && $true_option['audio_path']): ?>
                                                <div class="current-media">
                                                    <audio controls style="width: 100%; max-width: 250px; margin-top: 0.5rem;">
                                                        <source src="<?php echo $true_option['audio_path']; ?>" type="audio/mpeg">
                                                    </audio>
                                                    <label style="display: block; margin-top: 0.5rem;">
                                                        <input type="checkbox" name="options[0][remove_audio]" value="1"> Remove audio
                                                    </label>
                                                </div>
                                            <?php endif; ?>
                                            <div id="optionAudioPreview0" class="option-preview"></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="option-input-group-enhanced">
                                    <div class="option-header">
                                        <input type="radio" name="correct_option" value="1" <?php echo $correct_option_index === 1 ? 'checked' : ''; ?> required>
                                        <span class="option-number">False</span>
                                    </div>
                                    <input type="text" name="options[1][text]" value="False" readonly required class="option-text-input">
                                    
                                    <?php 
                                    // Get existing media for False option
                                    $false_option = $options[1] ?? null;
                                    if ($false_option):
                                        $opt_img_sql = "SELECT id, image_name FROM option_images WHERE option_id = ?";
                                        $opt_img_stmt = $conn->prepare($opt_img_sql);
                                        $opt_img_stmt->bind_param("i", $false_option['id']);
                                        $opt_img_stmt->execute();
                                        $opt_img_result = $opt_img_stmt->get_result();
                                        $false_option_image = $opt_img_result->fetch_assoc();
                                        $opt_img_stmt->close();
                                    ?>
                                    
                                    <div class="option-media-upload">
                                        <div class="media-upload-item">
                                            <label>
                                                <i class="fas fa-image"></i> Option Image
                                                <input type="file" name="options[1][image]" accept="image/*" onchange="previewOptionImage(this, 1)" class="option-image-input">
                                            </label>
                                            <?php if (isset($false_option_image) && $false_option_image): ?>
                                                <div class="current-media">
                                                    <img src="get_option_image.php?id=<?php echo $false_option_image['id']; ?>" 
                                                         style="max-width: 150px; max-height: 150px; border-radius: 8px; margin-top: 0.5rem;">
                                                    <label style="display: block; margin-top: 0.5rem;">
                                                        <input type="checkbox" name="options[1][remove_image]" value="1"> Remove image
                                                    </label>
                                                </div>
                                            <?php endif; ?>
                                            <div id="optionImagePreview1" class="option-preview"></div>
                                        </div>
                                        
                                        <div class="media-upload-item">
                                            <label>
                                                <i class="fas fa-music"></i> Option Audio
                                                <input type="file" name="options[1][audio]" accept="audio/*" onchange="previewOptionAudio(this, 1)" class="option-audio-input">
                                            </label>
                                            <?php if (isset($false_option['audio_path']) && $false_option['audio_path']): ?>
                                                <div class="current-media">
                                                    <audio controls style="width: 100%; max-width: 250px; margin-top: 0.5rem;">
                                                        <source src="<?php echo $false_option['audio_path']; ?>" type="audio/mpeg">
                                                    </audio>
                                                    <label style="display: block; margin-top: 0.5rem;">
                                                        <input type="checkbox" name="options[1][remove_audio]" value="1"> Remove audio
                                                    </label>
                                                </div>
                                            <?php endif; ?>
                                            <div id="optionAudioPreview1" class="option-preview"></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <?php foreach ($options as $index => $option): 
                                    // Get option image if exists
                                    $opt_img_sql = "SELECT id, image_name FROM option_images WHERE option_id = ?";
                                    $opt_img_stmt = $conn->prepare($opt_img_sql);
                                    $opt_img_stmt->bind_param("i", $option['id']);
                                    $opt_img_stmt->execute();
                                    $opt_img_result = $opt_img_stmt->get_result();
                                    $option_image = $opt_img_result->fetch_assoc();
                                    $opt_img_stmt->close();
                                ?>
                                    <div class="option-input-group-enhanced">
                                        <input type="hidden" name="options[<?php echo $index; ?>][id]" value="<?php echo $option['id']; ?>">
                                        <div class="option-header">
                                            <input type="radio" name="correct_option" value="<?php echo $index; ?>" <?php echo $option['is_correct'] ? 'checked' : ''; ?> required>
                                            <span class="option-number">Option <?php echo $index + 1; ?></span>
                                            <button type="button" class="btn-icon remove-option-btn" onclick="removeOptionInput(this)" <?php echo $index < 2 ? 'disabled' : ''; ?>>
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <input type="text" name="options[<?php echo $index; ?>][text]" placeholder="Option <?php echo $index + 1; ?>" value="<?php echo htmlspecialchars($option['option_text']); ?>" required class="option-text-input">
                                        
                                        <div class="option-media-upload">
                                            <div class="media-upload-item">
                                                <label>
                                                    <i class="fas fa-image"></i> Option Image
                                                    <input type="file" name="options[<?php echo $index; ?>][image]" accept="image/*" onchange="previewOptionImage(this, <?php echo $index; ?>)" class="option-image-input">
                                                </label>
                                                <?php if ($option_image): ?>
                                                    <div class="current-media">
                                                        <p><strong>Current:</strong> <?php echo htmlspecialchars($option_image['image_name']); ?></p>
                                                        <img src="get_option_image.php?id=<?php echo $option_image['id']; ?>" 
                                                             style="max-width: 150px; max-height: 150px; border-radius: 8px; margin-top: 0.5rem;">
                                                        <label style="display: block; margin-top: 0.5rem;">
                                                            <input type="checkbox" name="options[<?php echo $index; ?>][remove_image]" value="1"> Remove image
                                                        </label>
                                                    </div>
                                                <?php endif; ?>
                                                <div id="optionImagePreview<?php echo $index; ?>" class="option-preview"></div>
                                            </div>
                                            
                                            <div class="media-upload-item">
                                                <label>
                                                    <i class="fas fa-music"></i> Option Audio
                                                    <input type="file" name="options[<?php echo $index; ?>][audio]" accept="audio/*" onchange="previewOptionAudio(this, <?php echo $index; ?>)" class="option-audio-input">
                                                </label>
                                                <?php if ($option['audio_path']): ?>
                                                    <div class="current-media">
                                                        <p><strong>Current Audio:</strong></p>
                                                        <audio controls style="width: 100%; max-width: 250px; margin-top: 0.5rem;">
                                                            <source src="<?php echo $option['audio_path']; ?>" type="audio/mpeg">
                                                        </audio>
                                                        <label style="display: block; margin-top: 0.5rem;">
                                                            <input type="checkbox" name="options[<?php echo $index; ?>][remove_audio]" value="1"> Remove audio
                                                        </label>
                                                    </div>
                                                <?php endif; ?>
                                                <div id="optionAudioPreview<?php echo $index; ?>" class="option-preview"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($question['question_type'] !== 'true-false'): ?>
                            <button type="button" class="btn btn-secondary" id="addOptionBtn" onclick="addOptionInput()">
                                <i class="fas fa-plus"></i> Add Option
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="add_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Question
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<style>
.form-card {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--shadow-md);
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    padding-top: 2rem;
    border-top: 2px solid var(--gray-light);
    margin-top: 2rem;
}

.current-image,
.current-audio {
    margin-top: 1rem;
    padding: 1rem;
    background: var(--light);
    border-radius: 8px;
}

.current-image p,
.current-audio p {
    margin-bottom: 0.5rem;
    color: var(--dark);
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: var(--border-radius);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.alert-error {
    background: #fee2e2;
    color: var(--danger-color);
    border: 1px solid var(--danger-color);
}

.option-input-group-enhanced {
    background: var(--light);
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border: 2px solid var(--gray-light);
    transition: var(--transition);
}

.option-input-group-enhanced:hover {
    border-color: var(--primary-color);
}

.option-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.option-header input[type="radio"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: var(--primary-color);
}

.option-number {
    font-weight: 600;
    color: var(--primary-color);
    flex: 1;
}

.option-text-input {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid var(--gray-light);
    border-radius: 8px;
    font-size: 1rem;
    margin-bottom: 1rem;
}

.option-text-input:focus {
    outline: none;
    border-color: var(--primary-color);
}

.option-media-upload {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.media-upload-item {
    background: var(--white);
    padding: 1rem;
    border-radius: 8px;
    border: 2px dashed var(--gray-light);
}

.media-upload-item label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--dark);
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    cursor: pointer;
}

.media-upload-item label i {
    color: var(--primary-color);
}

.media-upload-item input[type="file"] {
    width: 100%;
    padding: 0.5rem;
    border: none;
    font-size: 0.85rem;
    cursor: pointer;
}

.option-preview {
    margin-top: 0.75rem;
}

.option-preview img {
    max-width: 150px;
    max-height: 150px;
    border-radius: 8px;
    box-shadow: var(--shadow-md);
}

.option-preview audio {
    width: 100%;
    max-width: 250px;
}

.option-preview-item {
    position: relative;
    display: inline-block;
}

.remove-preview-btn {
    position: absolute;
    top: -8px;
    right: -8px;
    background: var(--danger-color);
    color: var(--white);
    border: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
}

.remove-option-btn {
    color: var(--danger-color);
}

.remove-option-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.file-preview {
    margin-top: 0.75rem;
}

.file-preview img {
    max-width: 200px;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: var(--shadow-md);
}

.file-preview audio {
    width: 100%;
    max-width: 300px;
}

.current-media {
    margin-top: 0.5rem;
    padding: 0.75rem;
    background: #f0f9ff;
    border-radius: 6px;
    border: 1px solid #bfdbfe;
}

.current-media p {
    margin-bottom: 0.5rem;
    color: var(--dark);
    font-size: 0.85rem;
}

@media (max-width: 768px) {
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>

<script>
let optionCounter = <?php echo count($options); ?>;

// Preview option image
function previewOptionImage(input, index) {
    const preview = document.getElementById('optionImagePreview' + index);
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        if (file.size > 10485760) {
            alert('Image file size must be less than 10MB');
            input.value = '';
            return;
        }
        
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid image format. Please use JPG, PNG, GIF, or WEBP');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const wrapper = document.createElement('div');
            wrapper.className = 'option-preview-item';
            
            const img = document.createElement('img');
            img.src = e.target.result;
            
            const removeBtn = document.createElement('button');
            removeBtn.className = 'remove-preview-btn';
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.type = 'button';
            removeBtn.onclick = function() {
                input.value = '';
                preview.innerHTML = '';
            };
            
            wrapper.appendChild(img);
            wrapper.appendChild(removeBtn);
            preview.appendChild(wrapper);
        };
        reader.readAsDataURL(file);
    }
}

// Preview option audio
function previewOptionAudio(input, index) {
    const preview = document.getElementById('optionAudioPreview' + index);
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        if (file.size > 10485760) {
            alert('Audio file size must be less than 10MB');
            input.value = '';
            return;
        }
        
        const allowedTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid audio format. Please use MP3 or WAV');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const wrapper = document.createElement('div');
            wrapper.className = 'option-preview-item';
            
            const audio = document.createElement('audio');
            audio.controls = true;
            audio.src = e.target.result;
            
            const removeBtn = document.createElement('button');
            removeBtn.className = 'remove-preview-btn';
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.type = 'button';
            removeBtn.style.position = 'relative';
            removeBtn.style.marginTop = '0.5rem';
            removeBtn.onclick = function() {
                input.value = '';
                preview.innerHTML = '';
            };
            
            wrapper.appendChild(audio);
            wrapper.appendChild(removeBtn);
            preview.appendChild(wrapper);
        };
        reader.readAsDataURL(file);
    }
}

// Handle question type change
function handleQuestionTypeChange() {
    const questionType = document.getElementById('questionType').value;
    const optionsSection = document.getElementById('optionsSection');
    const optionsContainer = document.getElementById('optionsContainer');
    const addOptionBtn = document.getElementById('addOptionBtn');
    
    if (questionType === 'short') {
        optionsSection.style.display = 'none';
    } else if (questionType === 'true-false') {
        optionsSection.style.display = 'block';
        optionsContainer.innerHTML = `
            <div class="option-input-group-enhanced">
                <div class="option-header">
                    <input type="radio" name="correct_option" value="0" required>
                    <span class="option-number">True</span>
                </div>
                <input type="text" name="options[0][text]" value="True" readonly required class="option-text-input">
                <div class="option-media-upload">
                    <div class="media-upload-item">
                        <label><i class="fas fa-image"></i> Option Image
                            <input type="file" name="options[0][image]" accept="image/*" onchange="previewOptionImage(this, 0)" class="option-image-input">
                        </label>
                        <div id="optionImagePreview0" class="option-preview"></div>
                    </div>
                    <div class="media-upload-item">
                        <label><i class="fas fa-music"></i> Option Audio
                            <input type="file" name="options[0][audio]" accept="audio/*" onchange="previewOptionAudio(this, 0)" class="option-audio-input">
                        </label>
                        <div id="optionAudioPreview0" class="option-preview"></div>
                    </div>
                </div>
            </div>
            <div class="option-input-group-enhanced">
                <div class="option-header">
                    <input type="radio" name="correct_option" value="1" required>
                    <span class="option-number">False</span>
                </div>
                <input type="text" name="options[1][text]" value="False" readonly required class="option-text-input">
                <div class="option-media-upload">
                    <div class="media-upload-item">
                        <label><i class="fas fa-image"></i> Option Image
                            <input type="file" name="options[1][image]" accept="image/*" onchange="previewOptionImage(this, 1)" class="option-image-input">
                        </label>
                        <div id="optionImagePreview1" class="option-preview"></div>
                    </div>
                    <div class="media-upload-item">
                        <label><i class="fas fa-music"></i> Option Audio
                            <input type="file" name="options[1][audio]" accept="audio/*" onchange="previewOptionAudio(this, 1)" class="option-audio-input">
                        </label>
                        <div id="optionAudioPreview1" class="option-preview"></div>
                    </div>
                </div>
            </div>
        `;
        if (addOptionBtn) addOptionBtn.style.display = 'none';
        optionCounter = 2;
    } else {
        optionsSection.style.display = 'block';
        if (addOptionBtn) addOptionBtn.style.display = 'inline-flex';
    }
}

// Add option input for edit page
function addOptionInput() {
    const container = document.getElementById('optionsContainer');
    const newOption = document.createElement('div');
    newOption.className = 'option-input-group-enhanced';
    newOption.innerHTML = `
        <div class="option-header">
            <input type="radio" name="correct_option" value="${optionCounter}" required>
            <span class="option-number">Option ${optionCounter + 1}</span>
            <button type="button" class="btn-icon remove-option-btn" onclick="removeOptionInput(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <input type="text" name="options[${optionCounter}][text]" placeholder="Enter option text" required class="option-text-input">
        
        <div class="option-media-upload">
            <div class="media-upload-item">
                <label>
                    <i class="fas fa-image"></i> Option Image
                    <input type="file" name="options[${optionCounter}][image]" accept="image/*" onchange="previewOptionImage(this, ${optionCounter})" class="option-image-input">
                </label>
                <div id="optionImagePreview${optionCounter}" class="option-preview"></div>
            </div>
            
            <div class="media-upload-item">
                <label>
                    <i class="fas fa-music"></i> Option Audio
                    <input type="file" name="options[${optionCounter}][audio]" accept="audio/*" onchange="previewOptionAudio(this, ${optionCounter})" class="option-audio-input">
                </label>
                <div id="optionAudioPreview${optionCounter}" class="option-preview"></div>
            </div>
        </div>
    `;
    
    container.appendChild(newOption);
    optionCounter++;
}

// Remove option input
function removeOptionInput(button) {
    const container = document.getElementById('optionsContainer');
    if (container.children.length > 2) {
        button.closest('.option-input-group-enhanced').remove();
        updateOptionNumbers();
    }
}

// Update option numbers
function updateOptionNumbers() {
    const container = document.getElementById('optionsContainer');
    Array.from(container.children).forEach((option, index) => {
        const radio = option.querySelector('input[type="radio"]');
        const numberSpan = option.querySelector('.option-number');
        const textInput = option.querySelector('.option-text-input');
        const removeBtn = option.querySelector('.remove-option-btn');
        const imageInput = option.querySelector('.option-image-input');
        const audioInput = option.querySelector('.option-audio-input');
        const imagePreview = option.querySelector('[id^="optionImagePreview"]');
        const audioPreview = option.querySelector('[id^="optionAudioPreview"]');
        
        radio.value = index;
        numberSpan.textContent = `Option ${index + 1}`;
        textInput.name = `options[${index}][text]`;
        textInput.placeholder = `Enter option text`;
        
        if (imageInput) {
            imageInput.name = `options[${index}][image]`;
            imageInput.setAttribute('onchange', `previewOptionImage(this, ${index})`);
        }
        
        if (audioInput) {
            audioInput.name = `options[${index}][audio]`;
            audioInput.setAttribute('onchange', `previewOptionAudio(this, ${index})`);
        }
        
        if (imagePreview) {
            imagePreview.id = `optionImagePreview${index}`;
        }
        
        if (audioPreview) {
            audioPreview.id = `optionAudioPreview${index}`;
        }
        
        if (index < 2) {
            removeBtn.disabled = true;
        } else {
            removeBtn.disabled = false;
        }
    });
}

// Preview main question image
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        if (file.size > 10485760) {
            alert('Image file size must be less than 10MB');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    }
}

// Preview main question audio
function previewAudio(input) {
    const preview = document.getElementById('audioPreview');
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        if (file.size > 10485760) {
            alert('Audio file size must be less than 10MB');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const audio = document.createElement('audio');
            audio.controls = true;
            audio.src = e.target.result;
            preview.appendChild(audio);
        };
        reader.readAsDataURL(file);
    }
}
</script>

<?php
$stmt->close();
$opt_stmt->close();
$quiz_stmt->close();
$conn->close();
include 'footer.php';
?>