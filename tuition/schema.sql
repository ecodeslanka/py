-- Tuition Class Management - MySQL schema
-- The app creates these tables automatically on first run, but you can also
-- import this file manually:  mysql -u USER -p DBNAME < schema.sql

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL DEFAULT 'Administrator',
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    skey VARCHAR(64) PRIMARY KEY,
    svalue TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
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
    student_no INT NOT NULL UNIQUE,            -- 1, 2, 3 ... (no leading zeros)
    custom_id VARCHAR(50) NULL UNIQUE,         -- optional custom student id
    qr_code VARCHAR(191) NULL UNIQUE,          -- optional pre-printed QR card
    token VARCHAR(40) NOT NULL UNIQUE,         -- public ID card link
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    att_date DATE NOT NULL,
    att_time TIME NOT NULL,
    method VARCHAR(20) NOT NULL DEFAULT 'manual',
    UNIQUE KEY uq_att (student_id, class_id, att_date),
    KEY idx_att_date (att_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NULL,
    pay_type ENUM('class','admission') NOT NULL DEFAULT 'class',
    month DATE NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    paid_at DATETIME NOT NULL,
    user_id INT NULL,
    note VARCHAR(255) NULL,
    KEY idx_paid_at (paid_at),
    KEY idx_month (month),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mobile VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    kind VARCHAR(20) NULL,
    status VARCHAR(20) NOT NULL,
    response TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
