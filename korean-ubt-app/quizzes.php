<?php
$page_title = "My Quizzes";
require_once 'config.php';
require_once 'batch_helper.php';
include 'header.php';

$user_id = getCurrentUser();
$conn = getDBConnection();
ensureBatchSchema($conn);
$all_batches   = getAllBatches($conn);
$paper_batches = getBatchMap($conn, 'paper');

// Get the domain URL (you can hardcode this or make it dynamic)
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$domain = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);

// Get all quizzes for current user
$sql = "SELECT q.*, 
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count,
        (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id) as attempt_count
        FROM quizzes q 
        WHERE q.user_id = ? 
        ORDER BY q.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$quizzes = $result->fetch_all(MYSQLI_ASSOC);
?>

<main class="main-content">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>My Quizzes</h1>
                <p>Manage all your quizzes in one place</p>
            </div>
            <button class="btn btn-primary" id="createQuizBtn">
                <i class="fas fa-plus"></i> Create New Quiz
            </button>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="tab-btn active" data-filter="all">All Quizzes</button>
            <button class="tab-btn" data-filter="active">Active</button>
            <button class="tab-btn" data-filter="draft">Draft</button>
            <button class="tab-btn" data-filter="closed">Closed</button>
            <select id="paperBatchFilter" class="tab-btn" style="margin-left:auto;" title="Filter by batch">
                <option value="all">All Batches</option>
                <?php foreach ($all_batches as $b): ?>
                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['batch_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Quizzes Grid -->
        <div class="quiz-grid">
            <?php if (empty($quizzes)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>No Quizzes Yet</h3>
                    <p>Create your first quiz to get started</p>
                    <button class="btn btn-primary" onclick="document.getElementById('createQuizBtn').click()">
                        <i class="fas fa-plus"></i> Create Quiz
                    </button>
                </div>
            <?php else: ?>
                <?php foreach($quizzes as $quiz): ?>
                <div class="quiz-card" data-status="<?php echo $quiz['status']; ?>" data-batches=",<?php echo implode(',', $paper_batches[(int)$quiz['id']]['ids'] ?? []); ?>,">
                    <div class="quiz-header">
                        <span class="quiz-badge <?php echo $quiz['status']; ?>">
                            <?php echo ucfirst($quiz['status']); ?>
                        </span>
                        <div class="quiz-actions">
                            <button onclick="toggleQuizMenu(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div class="quiz-dropdown" id="quiz-menu-<?php echo $quiz['id']; ?>">
                                <a href="add_questions.php?quiz_id=<?php echo $quiz['id']; ?>">
                                    <i class="fas fa-question-circle"></i> Add Questions
                                </a>
                                <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>">
                                    <i class="fas fa-edit"></i> Edit Quiz
                                </a>
                                <a href="view_quiz.php?id=<?php echo $quiz['id']; ?>">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <a href="#" onclick="duplicateQuiz(<?php echo $quiz['id']; ?>)">
                                    <i class="fas fa-copy"></i> Duplicate
                                </a>
                                <a href="#" onclick="deleteQuiz(<?php echo $quiz['id']; ?>)" class="text-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                    <div style="margin:.25rem 0 .5rem;"><?php echo renderBatchBadges($paper_batches[(int)$quiz['id']]['names'] ?? []); ?></div>
                    <p><?php echo htmlspecialchars(substr($quiz['description'], 0, 120)) . '...'; ?></p>
                    
                    <div class="quiz-info-grid">
                        <div class="info-item">
                            <i class="fas fa-question-circle"></i>
                            <span><?php echo $quiz['question_count']; ?> Questions</span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-clock"></i>
                            <span><?php echo $quiz['time_limit'] ?? 'No limit'; ?> min</span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-users"></i>
                            <span><?php echo $quiz['attempt_count']; ?> Attempts</span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-redo"></i>
                            <span><?php echo $quiz['can_do_paper']; ?> Retakes</span>
                        </div>
                    </div>

                    <div class="quiz-validity">
                        <div>
                            <strong>Valid From:</strong> 
                            <?php echo $quiz['valid_from'] ? formatDateTime($quiz['valid_from']) : 'Not set'; ?>
                        </div>
                        <div>
                            <strong>Valid To:</strong> 
                            <?php echo $quiz['valid_to'] ? formatDateTime($quiz['valid_to']) : 'Not set'; ?>
                        </div>
                    </div>

                    <!-- Public Quiz Link Section -->
                    <?php if ($quiz['status'] === 'active' && $quiz['question_count'] > 0): ?>
                    <div class="public-link-section">
                        <div class="public-link-header">
                            <i class="fas fa-link"></i>
                            <strong>Public Quiz Link</strong>
                        </div>
                        <div class="public-link-box">
                            <input 
                                type="text" 
                                class="public-link-input" 
                                id="quiz-link-<?php echo $quiz['id']; ?>" 
                                value="<?php echo $domain; ?>quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                readonly
                            >
                            <button 
                                class="copy-link-btn" 
                                onclick="copyQuizLink(<?php echo $quiz['id']; ?>)"
                                title="Copy link to clipboard"
                            >
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                        <small class="public-link-hint">
                            <i class="fas fa-info-circle"></i> Share this link for public access (no login required)
                        </small>
                    </div>
                    <?php endif; ?>

                    <div class="quiz-footer">
                        <span class="quiz-date">
                            <i class="fas fa-calendar"></i> <?php echo formatDate($quiz['created_at']); ?>
                        </span>
                        <div class="quiz-buttons">
                            <?php if ($quiz['status'] === 'active' && $quiz['question_count'] > 0): ?>
                                <a href="view_questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn-icon" title="Take Quiz" style="background: var(--success-color); color: white;">
                                    <i class="fas fa-play"></i>
                                </a>
                            <?php endif; ?>
                            <a href="add_questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn-icon" title="Add Questions">
                                <i class="fas fa-plus-circle"></i>
                            </a>
                            <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn-icon" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="view_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn-icon" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Create Quiz Modal -->
<div class="modal" id="createQuizModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus-circle"></i> Create New Quiz</h2>
            <button class="close-modal" id="closeModal">&times;</button>
        </div>
        <form id="createQuizForm" method="POST" action="save_quiz.php">
            <div class="form-group">
                <label for="quizTitle">Quiz Title *</label>
                <input type="text" id="quizTitle" name="title" required placeholder="Enter quiz title">
            </div>
            
            <div class="form-group">
                <label for="quizDescription">Description *</label>
                <textarea id="quizDescription" name="description" rows="3" required placeholder="Describe what this quiz is about"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="quizCategory">Category *</label>
                    <select id="quizCategory" name="category" required>
                        <option value="">Select category</option>
                        <option value="programming">Programming</option>
                        <option value="design">Design</option>
                        <option value="marketing">Marketing</option>
                        <option value="business">Business</option>
                        <option value="science">Science</option>
                        <option value="mathematics">Mathematics</option>
                        <option value="languages">Languages</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quizDifficulty">Difficulty *</label>
                    <select id="quizDifficulty" name="difficulty" required>
                        <option value="">Select difficulty</option>
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="timeLimit">Time Limit *</label>
                    <select id="timeLimit" name="time_limit" required>
                        <option value="">Select time limit</option>
                        <option value="15">15 minutes</option>
                        <option value="30">30 minutes</option>
                        <option value="45">45 minutes</option>
                        <option value="60">1 hour</option>
                        <option value="90">1.5 hours</option>
                        <option value="120">2 hours</option>
                        <option value="150">2.5 hours</option>
                        <option value="180">3 hours</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="passingScore">Passing Score (%) *</label>
                    <input type="number" id="passingScore" name="passing_score" min="0" max="100" value="70" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="validFrom">Valid From *</label>
                    <input type="datetime-local" id="validFrom" name="valid_from" required>
                </div>
                
                <div class="form-group">
                    <label for="validTo">Valid To *</label>
                    <input type="datetime-local" id="validTo" name="valid_to" required>
                </div>
            </div>

            <div class="form-group">
                <label for="canDoPaper">Number of Attempts Allowed *</label>
                <input type="number" id="canDoPaper" name="can_do_paper" min="1" value="1" required>
                <small>How many times can a user attempt this quiz?</small>
            </div>

            <div class="form-group">
                <?php echo renderBatchPicker($conn, [], 'batch_ids', 'quizBatchPicker'); ?>
            </div>

            <div class="form-group">
                <label for="termsConditions">Terms & Conditions</label>
                <textarea id="termsConditions" name="terms_conditions" rows="4" placeholder="Enter any terms and conditions for this quiz (optional)"></textarea>
            </div>

            <div class="form-group">
                <label>Quiz Settings</label>
                <div class="checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="shuffleQuestions" name="shuffle_questions" value="1">
                        <span>Shuffle questions order</span>
                    </label>
                    <label class="checkbox-label">
                        <input type="checkbox" id="showResults" name="show_results" value="1" checked>
                        <span>Show results immediately after completion</span>
                    </label>
                    <label class="checkbox-label">
                        <input type="checkbox" id="allowRetake" name="allow_retake" value="1">
                        <span>Allow retakes (if attempts remaining)</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" name="save_as" value="draft">Save as Draft</button>
                <button type="submit" class="btn btn-primary" name="save_as" value="active">Create & Activate Quiz</button>
            </div>
        </form>
    </div>
</div>

<!-- Copy Success Toast -->
<div class="toast" id="copyToast">
    <i class="fas fa-check-circle"></i>
    <span>Link copied to clipboard!</span>
</div>

<style>
.filter-tabs {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
    border-bottom: 2px solid var(--gray-light);
}

.tab-btn {
    padding: 0.75rem 1.5rem;
    background: none;
    border: none;
    color: var(--gray);
    font-weight: 600;
    cursor: pointer;
    position: relative;
    transition: var(--transition);
}

.tab-btn:hover {
    color: var(--primary-color);
}

.tab-btn.active {
    color: var(--primary-color);
}

.tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--primary-color);
}

.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 4rem 2rem;
}

.empty-state i {
    font-size: 5rem;
    color: var(--gray-light);
    margin-bottom: 1rem;
}

.empty-state h3 {
    font-size: 1.5rem;
    color: var(--dark);
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: var(--gray);
    margin-bottom: 2rem;
}

.quiz-info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
    margin: 1rem 0;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray);
    font-size: 0.85rem;
}

.info-item i {
    color: var(--primary-color);
}

.quiz-validity {
    background: var(--light);
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    font-size: 0.85rem;
}

.quiz-validity div {
    margin-bottom: 0.5rem;
}

.quiz-validity div:last-child {
    margin-bottom: 0;
}

.quiz-validity strong {
    color: var(--dark);
}

/* Public Quiz Link Section */
.public-link-section {
    background: linear-gradient(135deg, #eff6ff 0%, #f0f9ff 100%);
    border: 2px solid #3b82f6;
    border-radius: 10px;
    padding: 1rem;
    margin: 1rem 0;
}

.public-link-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #1e40af;
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
}

.public-link-header i {
    font-size: 1.1rem;
}

.public-link-box {
    display: flex;
    gap: 0.5rem;
    background: white;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    overflow: hidden;
}

.public-link-input {
    flex: 1;
    padding: 0.75rem;
    border: none;
    font-size: 0.85rem;
    font-family: 'Courier New', monospace;
    color: #1e40af;
    background: transparent;
}

.public-link-input:focus {
    outline: none;
}

.copy-link-btn {
    padding: 0.75rem 1.25rem;
    background: #3b82f6;
    color: white;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 50px;
}

.copy-link-btn:hover {
    background: #2563eb;
}

.copy-link-btn:active {
    background: #1d4ed8;
    transform: scale(0.95);
}

.copy-link-btn i {
    font-size: 1rem;
}

.public-link-hint {
    display: block;
    margin-top: 0.5rem;
    color: #1e40af;
    font-size: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.public-link-hint i {
    font-size: 0.85rem;
}

/* Toast Notification */
.toast {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    background: #10b981;
    color: white;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    display: none;
    align-items: center;
    gap: 0.75rem;
    z-index: 10000;
    animation: slideInUp 0.3s ease;
}

.toast.show {
    display: flex;
}

@keyframes slideInUp {
    from {
        transform: translateY(100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.toast i {
    font-size: 1.25rem;
}

.quiz-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: var(--white);
    border-radius: 8px;
    box-shadow: var(--shadow-lg);
    min-width: 200px;
    display: none;
    z-index: 100;
}

.quiz-dropdown.show {
    display: block;
}

.quiz-dropdown a {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: var(--dark);
    text-decoration: none;
    transition: var(--transition);
}

.quiz-dropdown a:hover {
    background: var(--light);
}

.quiz-dropdown a.text-danger {
    color: var(--danger-color);
}

.quiz-dropdown a.text-danger:hover {
    background: #fee2e2;
}

/* Modal Form Styling */
#createQuizForm .form-group {
    margin-bottom: 1.5rem;
}

#createQuizForm .form-group:last-of-type {
    margin-bottom: 2rem;
}

#createQuizForm label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--dark);
}

#createQuizForm input,
#createQuizForm select,
#createQuizForm textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--gray-light);
    border-radius: 8px;
    font-size: 1rem;
    transition: var(--transition);
}

#createQuizForm input:focus,
#createQuizForm select:focus,
#createQuizForm textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

#createQuizForm small {
    display: block;
    margin-top: 0.5rem;
    color: var(--gray);
    font-size: 0.875rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-top: 0.5rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    font-weight: 400;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    cursor: pointer;
}

.modal-footer {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid var(--gray-light);
}

/* Responsive */
@media (max-width: 768px) {
    .public-link-section {
        padding: 0.75rem;
    }
    
    .public-link-input {
        font-size: 0.75rem;
        padding: 0.6rem;
    }
    
    .copy-link-btn {
        padding: 0.6rem 1rem;
        min-width: 45px;
    }
    
    .toast {
        bottom: 1rem;
        right: 1rem;
        left: 1rem;
        font-size: 0.9rem;
    }
}
</style>

<script>
// Copy quiz link to clipboard
function copyQuizLink(quizId) {
    const input = document.getElementById('quiz-link-' + quizId);
    input.select();
    input.setSelectionRange(0, 99999); // For mobile devices
    
    // Copy to clipboard
    navigator.clipboard.writeText(input.value).then(function() {
        // Show success toast
        const toast = document.getElementById('copyToast');
        toast.classList.add('show');
        
        // Hide after 3 seconds
        setTimeout(function() {
            toast.classList.remove('show');
        }, 3000);
    }).catch(function(err) {
        // Fallback for older browsers
        document.execCommand('copy');
        alert('Link copied to clipboard!');
    });
}

// Modal handling
document.getElementById('createQuizBtn').addEventListener('click', function() {
    document.getElementById('createQuizModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Set default dates
    const now = new Date();
    const tomorrow = new Date(now.getTime() + 24 * 60 * 60 * 1000);
    const nextMonth = new Date(now.getTime() + 30 * 24 * 60 * 60 * 1000);
    
    document.getElementById('validFrom').value = tomorrow.toISOString().slice(0, 16);
    document.getElementById('validTo').value = nextMonth.toISOString().slice(0, 16);
});

document.getElementById('closeModal').addEventListener('click', function() {
    document.getElementById('createQuizModal').classList.remove('show');
    document.body.style.overflow = 'auto';
});

// Filter tabs
document.querySelectorAll('button.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('button.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        applyQuizFilters();
    });
});
function applyQuizFilters() {
    const active = document.querySelector('button.tab-btn.active');
    const filter = active ? active.dataset.filter : 'all';
    const batch  = document.getElementById('paperBatchFilter').value;
    document.querySelectorAll('.quiz-card').forEach(card => {
        const okStatus = filter === 'all' || card.dataset.status === filter;
        const okBatch  = batch === 'all' || (card.dataset.batches || '').indexOf(',' + batch + ',') !== -1;
        card.style.display = (okStatus && okBatch) ? 'flex' : 'none';
    });
}
document.getElementById('paperBatchFilter').addEventListener('change', applyQuizFilters);

// Quiz menu toggle
function toggleQuizMenu(quizId) {
    const menu = document.getElementById('quiz-menu-' + quizId);
    document.querySelectorAll('.quiz-dropdown').forEach(dropdown => {
        if (dropdown !== menu) {
            dropdown.classList.remove('show');
        }
    });
    menu.classList.toggle('show');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.quiz-actions')) {
        document.querySelectorAll('.quiz-dropdown').forEach(dropdown => {
            dropdown.classList.remove('show');
        });
    }
});

// Delete quiz
function deleteQuiz(quizId) {
    if (confirm('Are you sure you want to delete this quiz? This action cannot be undone.')) {
        window.location.href = 'delete_quiz.php?id=' + quizId;
    }
}

// Duplicate quiz
function duplicateQuiz(quizId) {
    if (confirm('Do you want to create a copy of this quiz?')) {
        window.location.href = 'duplicate_quiz.php?id=' + quizId;
    }
}

// Form submission - add clicked button value
document.querySelectorAll('#createQuizForm button[type="submit"], #createQuizForm button[name="save_as"]').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'save_as';
        input.value = this.value || this.getAttribute('value');
        document.getElementById('createQuizForm').appendChild(input);
    });
});
</script>
<?php echo renderBatchAssets(); ?>

<?php
$stmt->close();
$conn->close();
include 'footer.php';
?>