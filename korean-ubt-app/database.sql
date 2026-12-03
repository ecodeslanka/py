-- =====================================================================
--  Laksiri Rajapaksha Korean - UBT Exam App : full database
--  Import in phpMyAdmin (select your database -> Import -> this file).
--
--  Sample admin login (admin panel: login.php)
--      Username : admin
--      Password : Admin@123      <-- change it after first login (Settings)
--
--  Sample student login (student app: exams.php)
--      Test Number : LR1001
--      Birthday    : 20000115
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Admin users
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    username    VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NULL,
    password    VARCHAR(255) NOT NULL,
    avatar      VARCHAR(255) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Branding & settings
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_branding (
    setting_key   VARCHAR(64) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lms_configuration (
    id                       INT AUTO_INCREMENT PRIMARY KEY,
    user_id                  INT NOT NULL,
    website_name             VARCHAR(255) NULL,
    address                  TEXT NULL,
    email                    VARCHAR(150) NULL,
    contact_no               VARCHAR(30) NULL,
    contact_no_1             VARCHAR(30) NULL,
    contact_no_2             VARCHAR(30) NULL,
    whatsapp_no              VARCHAR(30) NULL,
    telegram_link            VARCHAR(255) NULL,
    facebook_link            VARCHAR(255) NULL,
    youtube_link             VARCHAR(255) NULL,
    show_current_month_only  TINYINT(1) NOT NULL DEFAULT 0,
    created_at               DATETIME NULL,
    updated_at               DATETIME NULL,
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Batches (exam year)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS batches (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    batch_name  VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    is_default  TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_batch_name (batch_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS batch_items (
    item_type VARCHAR(20) NOT NULL,
    item_id   INT NOT NULL,
    batch_id  INT NOT NULL,
    PRIMARY KEY (item_type, item_id, batch_id),
    KEY idx_bi_batch (batch_id, item_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Students
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    student_code    VARCHAR(50) NOT NULL,
    student_name    VARCHAR(150) NOT NULL,
    mobile_no       VARCHAR(20) NOT NULL,
    birthday        DATE NULL,
    image_filename  VARCHAR(255) NULL,
    image_size_kb   DECIMAL(10,2) NULL,
    batch_id        INT NULL,
    category        VARCHAR(100) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_code (student_code),
    KEY idx_mobile (mobile_no),
    KEY idx_students_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS public_students (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    mobile      VARCHAR(20) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Quizzes / UBT papers
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quizzes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    title             VARCHAR(255) NOT NULL,
    description       TEXT NULL,
    category          VARCHAR(100) NULL,
    difficulty        VARCHAR(20) NULL DEFAULT 'medium',
    time_limit        INT NOT NULL DEFAULT 50,
    passing_score     INT NOT NULL DEFAULT 50,
    valid_from        DATETIME NULL,
    valid_to          DATETIME NULL,
    terms_conditions  TEXT NULL,
    shuffle_questions TINYINT(1) NOT NULL DEFAULT 0,
    show_results      TINYINT(1) NOT NULL DEFAULT 1,
    allow_retake      TINYINT(1) NOT NULL DEFAULT 1,
    can_do_paper      TINYINT(1) NOT NULL DEFAULT 1,
    status            VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_user (user_id),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id       INT NOT NULL,
    question_text TEXT NULL,
    question_type VARCHAR(30) NOT NULL DEFAULT 'multiple_choice',
    points        INT NOT NULL DEFAULT 1,
    order_number  INT NOT NULL DEFAULT 0,
    audio_path    VARCHAR(500) NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_quiz (quiz_id, order_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS options (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    option_text TEXT NULL,
    is_correct  TINYINT(1) NOT NULL DEFAULT 0,
    audio_path  VARCHAR(500) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS question_images (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    image_data  LONGBLOB NOT NULL,
    image_name  VARCHAR(255) NULL,
    image_type  VARCHAR(50) NULL,
    image_size  INT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS option_images (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    option_id   INT NOT NULL,
    image_data  LONGBLOB NOT NULL,
    image_name  VARCHAR(255) NULL,
    image_type  VARCHAR(50) NULL,
    image_size  INT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_option (option_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_attempts (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id           INT NOT NULL,
    student_id        INT NULL,
    public_student_id INT NULL,
    user_id           INT NULL,
    student_type      VARCHAR(20) NOT NULL DEFAULT 'registered',
    student_code      VARCHAR(50) NULL,
    student_name      VARCHAR(150) NULL,
    score             DECIMAL(6,2) NOT NULL DEFAULT 0,
    total_questions   INT NOT NULL DEFAULT 0,
    correct_answers   INT NOT NULL DEFAULT 0,
    time_taken        INT NOT NULL DEFAULT 0,
    status            VARCHAR(20) NOT NULL DEFAULT 'completed',
    completed_at      DATETIME NULL,
    submitted_at      DATETIME NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_quiz (quiz_id),
    KEY idx_student_code (student_code),
    KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_answers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id  INT NOT NULL,
    question_id INT NOT NULL,
    option_id   INT NULL,
    answer_text TEXT NULL,
    is_correct  TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NULL,
    KEY idx_attempt (attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Colour tests
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS color_test_papers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    paper_name  VARCHAR(255) NOT NULL,
    created_at  DATETIME NULL,
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_questions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    paper_id        INT NOT NULL,
    question_image  LONGBLOB NULL,
    image_type      VARCHAR(50) NULL,
    correct_answer  VARCHAR(20) NOT NULL,
    created_at      DATETIME NULL,
    KEY idx_paper (paper_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_paper_quizzes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    paper_id    INT NOT NULL,
    quiz_id     INT NOT NULL,
    created_at  DATETIME NULL,
    KEY idx_paper (paper_id),
    KEY idx_quiz (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_attempts (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    paper_id           INT NOT NULL,
    attempt_id         VARCHAR(100) NULL,
    student_id         INT NULL,
    public_student_id  INT NULL,
    student_type       VARCHAR(20) NULL DEFAULT 'registered',
    student_code       VARCHAR(50) NULL,
    student_name       VARCHAR(150) NULL,
    student_mobile     VARCHAR(20) NULL,
    score              DECIMAL(6,2) NULL DEFAULT 0,
    score_percentage   DECIMAL(6,2) NULL DEFAULT 0,
    total_questions    INT NOT NULL DEFAULT 0,
    correct_answers    INT NOT NULL DEFAULT 0,
    incorrect_answers  INT NOT NULL DEFAULT 0,
    skipped_answers    INT NOT NULL DEFAULT 0,
    time_taken         INT NOT NULL DEFAULT 0,
    answers_data       LONGTEXT NULL,
    status             VARCHAR(20) NULL DEFAULT 'completed',
    attempted_at       DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_paper (paper_id),
    KEY idx_attempt (attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_attempt_answers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id      INT NOT NULL,
    question_id     INT NOT NULL,
    user_answer     VARCHAR(20) NULL,
    correct_answer  VARCHAR(20) NULL,
    is_correct      TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempt (attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_public_students (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    mobile      VARCHAR(20) NOT NULL,
    name        VARCHAR(150) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_public_attempts (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    paper_id        INT NOT NULL,
    public_id       INT NOT NULL,
    mobile          VARCHAR(20) NOT NULL,
    name            VARCHAR(150) NOT NULL,
    score           DECIMAL(5,2) NOT NULL DEFAULT 0,
    total_questions INT NOT NULL DEFAULT 0,
    correct_answers INT NOT NULL DEFAULT 0,
    time_taken      INT NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_paper (paper_id),
    INDEX idx_public (public_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS color_test_public_attempt_answers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id      INT NOT NULL,
    question_id     INT NOT NULL,
    user_answer     VARCHAR(20) NOT NULL,
    correct_answer  VARCHAR(20) NOT NULL,
    is_correct      TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attempt (attempt_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Classes, recordings, documents
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS live_classes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    class_name      VARCHAR(255) NOT NULL,
    class_date      DATE NULL,
    class_month     VARCHAR(7) NULL,
    time_from       TIME NULL,
    time_to         TIME NULL,
    duration_hours  DECIMAL(5,2) NULL,
    class_type      VARCHAR(20) NULL DEFAULT 'zoom',
    zoom_link       VARCHAR(500) NULL,
    youtube_link    VARCHAR(500) NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'active',
    batch_id        INT NULL,
    created_at      DATETIME NULL,
    updated_at      DATETIME NULL,
    KEY idx_month (class_month),
    KEY idx_live_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recording_categories (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    user_id       INT NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recordings (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    category_id     INT NULL,
    user_id         INT NOT NULL,
    recording_name  VARCHAR(255) NOT NULL,
    description     TEXT NULL,
    youtube_link    VARCHAR(500) NULL,
    file_path       VARCHAR(500) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    batch_id        INT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category_id (category_id),
    INDEX idx_user_id (user_id),
    INDEX idx_recordings_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documents (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    document_name VARCHAR(255) NOT NULL,
    description   TEXT NULL,
    file_name     VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size     INT NOT NULL DEFAULT 0,
    user_id       INT NOT NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Course packages & payments
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS course_packages (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    package_name VARCHAR(255) NOT NULL,
    price        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description  TEXT NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL,
    updated_at   DATETIME NULL,
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_package_papers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    package_id  INT NOT NULL,
    paper_id    INT NOT NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_package (package_id),
    KEY idx_paper (paper_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_package_recordings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    package_id   INT NOT NULL,
    recording_id INT NOT NULL,
    created_at   DATETIME NOT NULL,
    KEY idx_package (package_id),
    KEY idx_recording (recording_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_package_students (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    package_id  INT NOT NULL,
    student_id  INT NOT NULL,
    enrolled_at DATETIME NOT NULL,
    UNIQUE KEY uniq_package_student (package_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    student_id        INT NOT NULL,
    payment_amount    DECIMAL(10,2) NOT NULL,
    payment_date      DATE NOT NULL,
    payment_month     VARCHAR(20) NOT NULL,
    payment_year      INT NOT NULL,
    payment_slip      LONGBLOB NULL,
    payment_slip_type VARCHAR(50) NULL,
    notes             TEXT NULL,
    created_by        INT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_student (student_id),
    KEY idx_month (payment_year, payment_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_payments (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    student_id        INT NOT NULL,
    package_id        INT NOT NULL,
    payment_amount    DECIMAL(10,2) NOT NULL,
    payment_date      DATE NOT NULL,
    payment_month     VARCHAR(20) NOT NULL,
    payment_year      INT NOT NULL,
    payment_slip      LONGBLOB NULL,
    payment_slip_type VARCHAR(50) NULL,
    notes             TEXT NULL,
    created_by        INT NULL,
    created_at        DATETIME NOT NULL,
    KEY idx_student (student_id),
    KEY idx_package (package_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SAMPLE DATA
-- =====================================================================

-- Admin:  admin / Admin@123
INSERT INTO users (id, name, username, email, password) VALUES
(1, 'Laksiri Rajapaksha', 'admin', NULL, '$2y$10$TIYCnQK/On4G.N4qKISzQ.zrXZ.ZywwfZ.kj9E/RnN58y2JPPRX7K')
ON DUPLICATE KEY UPDATE username = username;

-- Default batch
INSERT IGNORE INTO batches (id, batch_name, description, is_active, is_default) VALUES
(1, '2026', 'Default batch', 1, 1);

-- Legacy LMS configuration row
INSERT INTO lms_configuration (id, user_id, website_name, created_at) VALUES
(1, 1, 'Laksiri Rajapaksha Korean UBT Exam', NOW())
ON DUPLICATE KEY UPDATE id = id;

-- Branding (edit later in Admin > Settings > Branding & Theme)
INSERT IGNORE INTO site_branding (setting_key, setting_value) VALUES
('site_name',     'Laksiri Rajapaksha Korean'),
('app_title',     'UBT Exam'),
('teacher_name',  'Laksiri Rajapaksha'),
('teacher_title', 'Korean Language Lecturer'),
('contact_name',  'Laksiri Rajapaksha'),
('contact_phone', ''),
('whatsapp',      ''),
('color_primary', '#1d4ed8'),
('color_ink',     '#0b1736'),
('color_accent',  '#f5b301'),
('registration_open', '1');

-- Sample student:  LR1001 / 20000115
INSERT IGNORE INTO students (id, student_code, student_name, mobile_no, birthday, batch_id, category) VALUES
(1, 'LR1001', 'Sample Student', '0770000000', '2000-01-15', 1, '2026');

-- Sample UBT paper with 2 questions (visible to the 2026 batch)
INSERT IGNORE INTO quizzes (id, user_id, title, description, category, difficulty, time_limit, passing_score,
                            valid_from, valid_to, shuffle_questions, show_results, allow_retake, can_do_paper, status) VALUES
(1, 1, 'UBT Model Paper 01', 'Sample EPS-TOPIK reading paper', 'Reading', 'medium', 50, 50,
 NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 1 YEAR, 0, 1, 1, 1, 'active');
INSERT IGNORE INTO batch_items (item_type, item_id, batch_id) VALUES ('paper', 1, 1);

INSERT IGNORE INTO questions (id, quiz_id, question_text, question_type, points, order_number) VALUES
(1, 1, '다음 중 "안녕하세요"의 뜻은 무엇입니까?', 'multiple_choice', 1, 1),
(2, 1, '"감사합니다"는 무슨 뜻입니까?',          'multiple_choice', 1, 2);

INSERT IGNORE INTO options (id, question_id, option_text, is_correct) VALUES
(1, 1, 'Hello', 1), (2, 1, 'Goodbye', 0), (3, 1, 'Thank you', 0), (4, 1, 'Sorry', 0),
(5, 2, 'Sorry', 0), (6, 2, 'Thank you', 1), (7, 2, 'Hello', 0), (8, 2, 'Please', 0);
