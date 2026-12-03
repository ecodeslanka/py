// ===========================
// DOM ELEMENTS
// ===========================
const createQuizBtn = document.getElementById('createQuizBtn');
const createQuizModal = document.getElementById('createQuizModal');
const closeModal = document.getElementById('closeModal');
const quizForm = document.getElementById('quizForm');
const addQuestionBtn = document.getElementById('addQuestionBtn');
const questionsContainer = document.getElementById('questionsContainer');
const saveDraftBtn = document.getElementById('saveDraft');
const mobileMenuToggle = document.getElementById('mobileMenuToggle');
const mainNav = document.getElementById('mainNav');
const userDropdown = document.getElementById('userDropdown');

let questionCount = 1;

// ===========================
// MODAL FUNCTIONS
// ===========================
function openModal() {
    createQuizModal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModalFunc() {
    createQuizModal.classList.remove('show');
    document.body.style.overflow = 'auto';
}

// ===========================
// EVENT LISTENERS
// ===========================
if (createQuizBtn) {
    createQuizBtn.addEventListener('click', openModal);
}

if (closeModal) {
    closeModal.addEventListener('click', closeModalFunc);
}

// Close modal when clicking outside
if (createQuizModal) {
    createQuizModal.addEventListener('click', (e) => {
        if (e.target === createQuizModal) {
            closeModalFunc();
        }
    });
}

// ===========================
// QUESTION MANAGEMENT
// ===========================
function createQuestionHTML(questionNumber) {
    return `
        <div class="question-item">
            <div class="question-header">
                <h4>Question ${questionNumber}</h4>
                <button type="button" class="btn-icon remove-question" title="Remove" onclick="removeQuestion(this)">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            <div class="form-group">
                <label>Question Text *</label>
                <input type="text" class="question-text" name="questions[${questionNumber - 1}][text]" required placeholder="Enter your question">
            </div>
            <div class="form-group">
                <label>Question Type *</label>
                <select class="question-type" name="questions[${questionNumber - 1}][type]" onchange="handleQuestionTypeChange(this)">
                    <option value="multiple">Multiple Choice</option>
                    <option value="true-false">True/False</option>
                    <option value="short">Short Answer</option>
                </select>
            </div>
            <div class="options-container">
                <label>Options</label>
                <div class="option-item">
                    <input type="radio" name="questions[${questionNumber - 1}][correct]" value="0">
                    <input type="text" name="questions[${questionNumber - 1}][options][]" placeholder="Option 1" class="option-text">
                    <button type="button" class="btn-icon remove-option" title="Remove" onclick="removeOption(this)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="option-item">
                    <input type="radio" name="questions[${questionNumber - 1}][correct]" value="1">
                    <input type="text" name="questions[${questionNumber - 1}][options][]" placeholder="Option 2" class="option-text">
                    <button type="button" class="btn-icon remove-option" title="Remove" onclick="removeOption(this)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <button type="button" class="btn btn-secondary add-option" onclick="addOption(this)">
                    <i class="fas fa-plus"></i> Add Option
                </button>
            </div>
        </div>
    `;
}

if (addQuestionBtn) {
    addQuestionBtn.addEventListener('click', () => {
        questionCount++;
        const newQuestion = document.createElement('div');
        newQuestion.innerHTML = createQuestionHTML(questionCount);
        questionsContainer.appendChild(newQuestion.firstElementChild);
    });
}

function removeQuestion(button) {
    if (questionsContainer.children.length > 1) {
        button.closest('.question-item').remove();
        updateQuestionNumbers();
    } else {
        alert('You must have at least one question!');
    }
}

function updateQuestionNumbers() {
    const questions = questionsContainer.querySelectorAll('.question-item');
    questions.forEach((question, index) => {
        question.querySelector('h4').textContent = `Question ${index + 1}`;
    });
    questionCount = questions.length;
}

function addOption(button) {
    const optionsContainer = button.closest('.options-container');
    const questionItem = button.closest('.question-item');
    const questionIndex = Array.from(questionsContainer.children).indexOf(questionItem);
    const optionCount = optionsContainer.querySelectorAll('.option-item').length;
    
    const newOption = document.createElement('div');
    newOption.className = 'option-item';
    newOption.innerHTML = `
        <input type="radio" name="questions[${questionIndex}][correct]" value="${optionCount}">
        <input type="text" name="questions[${questionIndex}][options][]" placeholder="Option ${optionCount + 1}" class="option-text">
        <button type="button" class="btn-icon remove-option" title="Remove" onclick="removeOption(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    button.before(newOption);
}

function removeOption(button) {
    const optionsContainer = button.closest('.options-container');
    const optionItems = optionsContainer.querySelectorAll('.option-item');
    
    if (optionItems.length > 2) {
        button.closest('.option-item').remove();
    } else {
        alert('You must have at least two options!');
    }
}

function handleQuestionTypeChange(select) {
    const optionsContainer = select.closest('.question-item').querySelector('.options-container');
    const questionType = select.value;
    
    if (questionType === 'short') {
        optionsContainer.style.display = 'none';
    } else if (questionType === 'true-false') {
        optionsContainer.style.display = 'block';
        // Clear existing options and add True/False
        const existingOptions = optionsContainer.querySelectorAll('.option-item');
        existingOptions.forEach(opt => opt.remove());
        
        const questionItem = select.closest('.question-item');
        const questionIndex = Array.from(questionsContainer.children).indexOf(questionItem);
        
        optionsContainer.querySelector('label').insertAdjacentHTML('afterend', `
            <div class="option-item">
                <input type="radio" name="questions[${questionIndex}][correct]" value="0">
                <input type="text" name="questions[${questionIndex}][options][]" value="True" readonly class="option-text">
            </div>
            <div class="option-item">
                <input type="radio" name="questions[${questionIndex}][correct]" value="1">
                <input type="text" name="questions[${questionIndex}][options][]" value="False" readonly class="option-text">
            </div>
        `);
        optionsContainer.querySelector('.add-option').style.display = 'none';
    } else {
        optionsContainer.style.display = 'block';
        optionsContainer.querySelector('.add-option').style.display = 'inline-flex';
    }
}

// ===========================
// FORM SUBMISSION
// ===========================
if (quizForm) {
    quizForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        // Validate form
        const formData = new FormData(quizForm);
        
        // Show success message
        alert('Quiz created successfully!');
        closeModalFunc();
        quizForm.reset();
        
        // In a real application, you would send this data to your PHP backend
        console.log('Form Data:', Object.fromEntries(formData));
    });
}

if (saveDraftBtn) {
    saveDraftBtn.addEventListener('click', () => {
        alert('Quiz saved as draft!');
        closeModalFunc();
    });
}

// ===========================
// MOBILE MENU TOGGLE
// ===========================
function toggleMobileMenu() {
    if (mainNav) {
        mainNav.classList.toggle('show');
    }
}

// ===========================
// USER DROPDOWN TOGGLE
// ===========================
function toggleUserMenu() {
    if (userDropdown) {
        userDropdown.classList.toggle('show');
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', (e) => {
    if (userDropdown && !e.target.closest('.user-profile') && !e.target.closest('.user-dropdown')) {
        userDropdown.classList.remove('show');
    }
    
    if (mainNav && !e.target.closest('.main-nav') && !e.target.closest('.mobile-menu-toggle')) {
        mainNav.classList.remove('show');
    }
});

// ===========================
// NOTIFICATION TOGGLE
// ===========================
function toggleNotifications() {
    alert('Notifications feature coming soon!');
}

// ===========================
// QUIZ ACTION FUNCTIONS
// ===========================
function editQuiz(quizId) {
    console.log('Editing quiz:', quizId);
    alert(`Edit quiz ${quizId} - This would open the edit modal`);
}

function viewQuiz(quizId) {
    console.log('Viewing quiz:', quizId);
    alert(`View quiz ${quizId} - This would show quiz details`);
}

function deleteQuiz(quizId) {
    if (confirm('Are you sure you want to delete this quiz?')) {
        console.log('Deleting quiz:', quizId);
        alert(`Quiz ${quizId} deleted successfully!`);
        // In real app, make AJAX call to delete
    }
}

// ===========================
// SMOOTH SCROLL
// ===========================
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// ===========================
// INITIALIZE
// ===========================
console.log('Quiz Management Dashboard Loaded Successfully!');