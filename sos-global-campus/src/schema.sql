CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(80) PRIMARY KEY,
  v MEDIUMTEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(10) NOT NULL UNIQUE,
  mobile VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  map_url VARCHAR(500) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  permissions TEXT NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(100) NOT NULL,
  role_id INT NOT NULL,
  branch_id INT NULL,
  mobile VARCHAR(20) NULL,
  whatsapp VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (role_id), KEY (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  class_type ENUM('physical','online') NOT NULL DEFAULT 'physical',
  branch_id INT NULL,
  monthly_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  course_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  admission_enabled TINYINT(1) NOT NULL DEFAULT 0,
  admission_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  admission_from DATE NULL,
  due_day TINYINT NOT NULL DEFAULT 10,
  schedule VARCHAR(150) NULL,
  teacher VARCHAR(120) NULL,
  description TEXT NULL,
  cover VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  mobile VARCHAR(15) NOT NULL,
  whatsapp VARCHAR(15) NULL,
  email VARCHAR(150) NULL,
  class_type ENUM('physical','online') NOT NULL,
  branch_id INT NULL,
  parent_name VARCHAR(150) NULL,
  parent_mobile VARCHAR(15) NULL,
  pin_hash VARCHAR(100) NOT NULL,
  photo VARCHAR(255) NULL,
  class_id INT NULL,
  class_start CHAR(7) NULL,
  class_joined DATE NULL,
  card_token VARCHAR(40) NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  shareable TINYINT(1) NOT NULL DEFAULT 0,
  reg_link_id INT NULL,
  admission_exempt_class INT NULL,
  course_exempt_class INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (branch_id), KEY (class_id), KEY (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS id_counters (
  prefix VARCHAR(10) PRIMARY KEY,
  last_no INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS class_months (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  month CHAR(7) NOT NULL,
  zoom_link VARCHAR(600) NULL,
  zoom_meeting_id VARCHAR(40) NULL,
  zoom_passcode VARCHAR(40) NULL,
  notes TEXT NULL,
  UNIQUE KEY uq_cm (class_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS class_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  month CHAR(7) NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  session_at DATETIME NULL,
  duration_min INT NOT NULL DEFAULT 60,
  zoom_link VARCHAR(600) NULL,
  zoom_meeting_id VARCHAR(40) NULL,
  zoom_passcode VARCHAR(40) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (class_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS class_materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  month CHAR(7) NOT NULL,
  kind ENUM('document','recording') NOT NULL,
  title VARCHAR(200) NOT NULL,
  source ENUM('file','zoom','youtube','link') NOT NULL DEFAULT 'file',
  file_path VARCHAR(255) NULL,
  url VARCHAR(600) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (class_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  receipt_no VARCHAR(30) NULL UNIQUE,
  student_id INT NOT NULL,
  class_id INT NOT NULL,
  pay_type ENUM('monthly','course','admission') NOT NULL DEFAULT 'monthly',
  month CHAR(7) NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  method ENUM('cash','slip','online','waived') NOT NULL,
  slip_path VARCHAR(255) NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  order_ref VARCHAR(40) NULL,
  gateway_ref VARCHAR(80) NULL,
  note VARCHAR(255) NULL,
  reject_reason VARCHAR(255) NULL,
  created_by INT NULL,
  approved_by INT NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (student_id), KEY (class_id, month), KEY (status), KEY (order_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class_id INT NOT NULL,
  session_id INT NULL,
  att_date DATE NOT NULL,
  month CHAR(7) NOT NULL,
  mode ENUM('qr','online','manual') NOT NULL,
  marked_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_att (student_id, class_id, att_date),
  KEY (class_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  image VARCHAR(255) NULL,
  link VARCHAR(500) NULL,
  audience ENUM('all','online','physical','branch','class','student','staff') NOT NULL DEFAULT 'all',
  target_id INT NULL,
  category VARCHAR(30) NOT NULL DEFAULT 'announcement',
  sent_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (audience, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notification_reads (
  notification_id INT NOT NULL,
  owner_type ENUM('student','user') NOT NULL,
  owner_id INT NOT NULL,
  read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id, owner_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_type ENUM('student','user') NOT NULL,
  owner_id INT NOT NULL,
  endpoint VARCHAR(700) NOT NULL,
  p256dh VARCHAR(200) NOT NULL,
  auth VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ep (endpoint(255)),
  KEY (owner_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS otps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  code VARCHAR(10) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS message_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  channel ENUM('sms','whatsapp','email','push') NOT NULL,
  recipient VARCHAR(200) NOT NULL,
  message TEXT NULL,
  ok TINYINT(1) NOT NULL DEFAULT 0,
  response TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (channel, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wa_queue (
  id INT AUTO_INCREMENT PRIMARY KEY,
  recipient VARCHAR(20) NOT NULL,
  message TEXT NOT NULL,
  image_url VARCHAR(500) NULL,
  priority TINYINT NOT NULL DEFAULT 5,
  status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  attempts TINYINT NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  KEY (status, priority, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reg_links (
  id INT AUTO_INCREMENT PRIMARY KEY,
  token VARCHAR(40) NOT NULL UNIQUE,
  label VARCHAR(150) NOT NULL,
  shareable TINYINT(1) NOT NULL DEFAULT 1,
  class_type ENUM('physical','online') NULL,
  branch_id INT NULL,
  class_id INT NULL,
  max_uses INT NULL,
  uses INT NOT NULL DEFAULT 0,
  expires_on DATE NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  name VARCHAR(200) NOT NULL,
  exam_date DATE NULL,
  max_marks DECIMAL(6,2) NOT NULL DEFAULT 100,
  pass_marks DECIMAL(6,2) NULL,
  description TEXT NULL,
  published TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (class_id, exam_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exam_marks (
  exam_id INT NOT NULL,
  student_id INT NOT NULL,
  marks DECIMAL(6,2) NULL,
  absent TINYINT(1) NOT NULL DEFAULT 0,
  remark VARCHAR(255) NULL,
  updated_by INT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (exam_id, student_id),
  KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS student_class_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class_id INT NOT NULL,
  start_month CHAR(7) NOT NULL,
  joined DATE NULL,
  end_month CHAR(7) NOT NULL,
  admission_exempt TINYINT(1) NOT NULL DEFAULT 0,
  course_exempt TINYINT(1) NOT NULL DEFAULT 0,
  moved_to INT NULL,
  reason VARCHAR(30) NOT NULL DEFAULT 'upgrade',
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (student_id), KEY (class_id, start_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS class_upgrades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  from_class INT NOT NULL,
  to_class INT NOT NULL,
  effective_date DATE NOT NULL,
  options TEXT NULL,
  status ENUM('scheduled','done','cancelled','failed') NOT NULL DEFAULT 'scheduled',
  message VARCHAR(255) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  applied_at DATETIME NULL,
  KEY (status, effective_date), KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS practice_exams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(80) NULL,
  description TEXT NULL,
  time_limit INT NOT NULL DEFAULT 0,
  max_attempts INT NOT NULL DEFAULT 0,
  pass_pct DECIMAL(5,2) NULL,
  show_answers ENUM('after_submit','after_close','never') NOT NULL DEFAULT 'after_submit',
  opens_at DATETIME NULL,
  closes_at DATETIME NULL,
  audience ENUM('all','online','physical','classes') NOT NULL DEFAULT 'classes',
  require_paid TINYINT(1) NOT NULL DEFAULT 0,
  published TINYINT(1) NOT NULL DEFAULT 0,
  ai_level VARCHAR(30) NULL,
  ai_paper VARCHAR(60) NULL,
  ai_meta TEXT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS practice_exam_classes (
  exam_id INT NOT NULL,
  class_id INT NOT NULL,
  PRIMARY KEY (exam_id, class_id),
  KEY (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS practice_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  title VARCHAR(200) NOT NULL,
  instructions TEXT NULL,
  passage MEDIUMTEXT NULL,
  audio VARCHAR(500) NULL,
  image VARCHAR(500) NULL,
  options TEXT NULL,
  image_prompt TEXT NULL,
  transcript MEDIUMTEXT NULL,
  play_limit TINYINT NOT NULL DEFAULT 2,
  ai_spec TEXT NULL,
  ai_status VARCHAR(20) NULL,
  ai_error VARCHAR(500) NULL,
  KEY (exam_id, sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS practice_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  section_id INT NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  qtype ENUM('mcq','tf','gap','match','writing') NOT NULL DEFAULT 'mcq',
  prompt TEXT NULL,
  options TEXT NULL,
  answer TEXT NULL,
  points DECIMAL(6,2) NOT NULL DEFAULT 1,
  explanation TEXT NULL,
  image VARCHAR(500) NULL,
  image_prompt TEXT NULL,
  option_images TEXT NULL,
  option_prompts TEXT NULL,
  KEY (section_id, sort), KEY (exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS practice_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  student_id INT NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deadline DATETIME NULL,
  submitted_at DATETIME NULL,
  answers MEDIUMTEXT NULL,
  marks MEDIUMTEXT NULL,
  score DECIMAL(8,2) NULL,
  max_score DECIMAL(8,2) NULL,
  needs_marking TINYINT(1) NOT NULL DEFAULT 0,
  KEY (exam_id, student_id), KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ai_jobs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('generate','mark','audio','images') NOT NULL DEFAULT 'generate',
  exam_id INT NULL,
  attempt_id INT NULL,
  section_id INT NULL,
  status ENUM('queued','running','done','failed') NOT NULL DEFAULT 'queued',
  total INT NOT NULL DEFAULT 0,
  done_steps INT NOT NULL DEFAULT 0,
  step VARCHAR(255) NULL,
  log MEDIUMTEXT NULL,
  error VARCHAR(500) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  KEY (status, id), KEY (exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pre_class_updates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_id INT NOT NULL,
  teacher_id INT NOT NULL,
  update_date DATE NOT NULL,
  duration VARCHAR(30) NULL,
  warmer_time VARCHAR(40) NULL,
  warmer_desc VARCHAR(500) NULL,
  books TEXT NULL,
  production_time VARCHAR(40) NULL,
  production_skill VARCHAR(80) NULL,
  production_activity VARCHAR(500) NULL,
  hook_time VARCHAR(40) NULL,
  hook_desc VARCHAR(500) NULL,
  lesson_plan VARCHAR(40) NULL,
  lesson_plan_code VARCHAR(20) NULL,
  file_path VARCHAR(600) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY (class_id), KEY (teacher_id), KEY (update_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS update_files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(8) NOT NULL,
  ref_id INT NOT NULL,
  file_path VARCHAR(600) NOT NULL,
  name VARCHAR(200) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (kind, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS post_class_updates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pre_id INT NULL,
  class_id INT NOT NULL,
  teacher_id INT NOT NULL,
  update_date DATE NOT NULL,
  on_time VARCHAR(5) NULL,
  reason VARCHAR(500) NULL,
  students_present VARCHAR(20) NULL,
  teaching_aids VARCHAR(200) NULL,
  warmer VARCHAR(5) NULL,
  content_covered VARCHAR(5) NULL,
  focus_areas VARCHAR(300) NULL,
  production_tasks VARCHAR(200) NULL,
  class_hook VARCHAR(5) NULL,
  assessment VARCHAR(5) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pre (pre_id), KEY (class_id), KEY (teacher_id), KEY (update_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  max_marks DECIMAL(6,2) NULL,
  file_path VARCHAR(600) NULL,
  file_name VARCHAR(200) NULL,
  created_by INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY (created_by), KEY (start_at), KEY (end_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assignment_targets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  type VARCHAR(10) NOT NULL,
  target_id INT NULL,
  KEY (assignment_id), KEY (type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assignment_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  student_id INT NOT NULL,
  answer TEXT NULL,
  file_path VARCHAR(600) NULL,
  file_name VARCHAR(200) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'submitted',
  marks DECIMAL(6,2) NULL,
  feedback TEXT NULL,
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sub (assignment_id, student_id), KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teacher_classes (
  user_id INT NOT NULL,
  class_id INT NOT NULL,
  PRIMARY KEY (user_id, class_id), KEY (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS data_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  type VARCHAR(20) NOT NULL,
  details TEXT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'open',
  response TEXT NULL,
  handled_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  KEY (student_id), KEY (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS data_breaches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  occurred_at DATETIME NULL,
  discovered_at DATETIME NOT NULL,
  description TEXT NOT NULL,
  data_affected VARCHAR(300) NULL,
  people_affected VARCHAR(100) NULL,
  actions TEXT NULL,
  reported_dpa TINYINT(1) NOT NULL DEFAULT 0,
  reported_at DATETIME NULL,
  notified_people TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS absent_months (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class_id INT NULL,
  month CHAR(7) NOT NULL,
  reason VARCHAR(250) NULL,
  marked_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_absent (student_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  user_name VARCHAR(120) NULL,
  action VARCHAR(40) NOT NULL,
  entity VARCHAR(40) NOT NULL,
  entity_id INT NULL,
  summary VARCHAR(300) NULL,
  data MEDIUMTEXT NULL,
  ip VARCHAR(60) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (entity, entity_id),
  KEY (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bulk_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  image VARCHAR(255) NULL,
  link VARCHAR(500) NULL,
  audience VARCHAR(20) NOT NULL DEFAULT 'all',
  target_id INT NULL,
  target_name VARCHAR(200) NULL,
  ch_sms TINYINT(1) NOT NULL DEFAULT 0,
  ch_wa TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('pending','sent','rejected') NOT NULL DEFAULT 'pending',
  requested_by INT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by INT NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(300) NULL,
  notification_id INT NULL,
  recipients INT NULL,
  deleted_at DATETIME NULL,
  deleted_by INT NULL,
  KEY (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
