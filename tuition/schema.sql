-- Tuition Class Manager (SaaS, multi-institute) - MySQL schema v2
-- The app creates these tables automatically on first run (and upgrades a v1
-- database), but you can also import this file:  mysql -u USER -p DBNAME < schema.sql

CREATE TABLE IF NOT EXISTS institutes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NULL,
    email VARCHAR(150) NULL,
    mobile VARCHAR(20) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    name VARCHAR(60) NOT NULL,
    description VARCHAR(255) NULL,
    permissions TEXT NULL,                 -- JSON array of permission keys
    is_admin TINYINT(1) NOT NULL DEFAULT 0, -- full access
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_roles_inst (institute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NULL,                 -- NULL for super admins
    role_id INT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL DEFAULT 'Administrator',
    email VARCHAR(150) NULL,
    mobile VARCHAR(20) NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_super TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_inst (institute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    institute_id INT NOT NULL DEFAULT 0,   -- 0 = platform settings
    skey VARCHAR(64) NOT NULL,
    svalue TEXT NULL,
    PRIMARY KEY (institute_id, skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_grades_inst (institute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_subjects_inst (institute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_teachers_inst (institute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    grade_id INT NULL,
    subject_id INT NULL,
    teacher_id INT NULL,
    fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    teacher_comm_type ENUM('percent','amount') NOT NULL DEFAULT 'percent',
    teacher_comm DECIMAL(10,2) NOT NULL DEFAULT 0,
    inst_comm_type ENUM('percent','amount') NOT NULL DEFAULT 'percent',
    inst_comm DECIMAL(10,2) NOT NULL DEFAULT 0,
    coord_comm_type ENUM('percent','amount') NOT NULL DEFAULT 'percent',
    coord_comm DECIMAL(10,2) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_classes_inst (institute_id),
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE SET NULL,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS class_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    day TINYINT NOT NULL,              -- 0 = Sunday ... 6 = Saturday
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    description VARCHAR(255) NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    student_no INT NOT NULL,                   -- 1, 2, 3 ... per institute
    custom_id VARCHAR(50) NULL,
    qr_code VARCHAR(191) NULL,
    token VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NULL,
    mobile VARCHAR(20) NOT NULL,
    whatsapp VARCHAR(20) NULL,
    birthday DATE NULL,
    parent_name VARCHAR(150) NULL,
    parent_mobile VARCHAR(20) NULL,
    admission_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    sms_attendance TINYINT(1) NOT NULL DEFAULT 1,
    sms_payment TINYINT(1) NOT NULL DEFAULT 1,
    sms_idcard TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_inst_no (institute_id, student_no),
    UNIQUE KEY uq_inst_custom (institute_id, custom_id),
    UNIQUE KEY uq_inst_qr (institute_id, qr_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS student_classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    fee_type ENUM('full','half','free','custom') NOT NULL DEFAULT 'full',
    fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    join_month DATE NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_student_class (student_id, class_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    att_date DATE NOT NULL,
    att_time TIME NOT NULL,
    method VARCHAR(20) NOT NULL DEFAULT 'manual',
    UNIQUE KEY uq_att (student_id, class_id, att_date),
    KEY idx_att_inst_date (institute_id, att_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL,
    student_id INT NOT NULL,
    class_id INT NULL,
    pay_type ENUM('class','admission') NOT NULL DEFAULT 'class',
    month DATE NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    paid_at DATETIME NOT NULL,
    user_id INT NULL,
    note VARCHAR(255) NULL,
    KEY idx_pay_inst_date (institute_id, paid_at),
    KEY idx_month (month),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NOT NULL DEFAULT 0,
    mobile VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    kind VARCHAR(20) NULL,
    status VARCHAR(20) NOT NULL,
    response TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sms_inst (institute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institute_id INT NULL,
    user_id INT NULL,
    user_name VARCHAR(100) NULL,
    action VARCHAR(20) NOT NULL,       -- create, update, delete, login, payment, attendance ...
    entity VARCHAR(40) NOT NULL,       -- student, class, payment, user, role, settings ...
    entity_id INT NULL,
    description VARCHAR(1000) NOT NULL,
    changes TEXT NULL,                 -- JSON list of [field, old, new]
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    KEY idx_audit_inst_date (institute_id, created_at),
    KEY idx_audit_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
