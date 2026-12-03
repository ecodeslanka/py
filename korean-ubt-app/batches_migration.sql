-- ============================================================
-- Batches (Exam Year) migration
-- Optional: the PHP code (batch_helper.php) runs this automatically
-- the first time any batch page loads. Run it manually in phpMyAdmin
-- if you prefer. Safe to run more than once (MariaDB).
-- ============================================================

CREATE TABLE IF NOT EXISTS batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_batch_name (batch_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default batch 2026
INSERT IGNORE INTO batches (batch_name, description, is_active) VALUES ('2026', 'Default batch', 1);
UPDATE batches SET is_default = (batch_name = '2026')
 WHERE NOT EXISTS (SELECT 1 FROM (SELECT id FROM batches WHERE is_default = 1) x);

-- Columns
ALTER TABLE students     ADD COLUMN IF NOT EXISTS batch_id INT NULL, ADD INDEX IF NOT EXISTS idx_students_batch (batch_id);
ALTER TABLE students     ADD COLUMN IF NOT EXISTS category VARCHAR(100) NULL;
ALTER TABLE recordings   ADD COLUMN IF NOT EXISTS batch_id INT NULL, ADD INDEX IF NOT EXISTS idx_recordings_batch (batch_id);
ALTER TABLE live_classes ADD COLUMN IF NOT EXISTS batch_id INT NULL, ADD INDEX IF NOT EXISTS idx_live_batch (batch_id);

-- Existing student category values (e.g. 2025) become batches
INSERT IGNORE INTO batches (batch_name)
SELECT DISTINCT CONVERT(TRIM(category) USING utf8mb4) COLLATE utf8mb4_unicode_ci
  FROM students WHERE batch_id IS NULL AND category IS NOT NULL AND TRIM(category) <> '';

UPDATE students s JOIN batches b
    ON CONVERT(b.batch_name USING utf8mb4) COLLATE utf8mb4_unicode_ci
     = CONVERT(TRIM(s.category) USING utf8mb4) COLLATE utf8mb4_unicode_ci
   SET s.batch_id = b.id WHERE s.batch_id IS NULL;

-- Everything without a batch -> default batch (2026)
SET @def := (SELECT id FROM batches WHERE is_default = 1 ORDER BY id LIMIT 1);
UPDATE students     SET batch_id = @def WHERE batch_id IS NULL;
UPDATE recordings   SET batch_id = @def WHERE batch_id IS NULL;
UPDATE live_classes SET batch_id = @def WHERE batch_id IS NULL;

-- Keep students.category = batch name
UPDATE students s JOIN batches b ON b.id = s.batch_id SET s.category = b.batch_name;

-- ============================================================
-- Multi-batch assignments: papers, packages, recordings, live classes
-- ============================================================
CREATE TABLE IF NOT EXISTS batch_items (
    item_type VARCHAR(20) NOT NULL,      -- paper | package | recording | live
    item_id INT NOT NULL,
    batch_id INT NOT NULL,
    PRIMARY KEY (item_type, item_id, batch_id),
    KEY idx_bi_batch (batch_id, item_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Carry over the single batch of recordings / live classes
INSERT IGNORE INTO batch_items (item_type, item_id, batch_id)
SELECT 'recording', id, batch_id FROM recordings WHERE batch_id IS NOT NULL;
INSERT IGNORE INTO batch_items (item_type, item_id, batch_id)
SELECT 'live', id, batch_id FROM live_classes WHERE batch_id IS NOT NULL;

-- Existing papers and packages -> default batch (2026)
INSERT IGNORE INTO batch_items (item_type, item_id, batch_id)
SELECT 'paper', q.id, @def FROM quizzes q
 WHERE NOT EXISTS (SELECT 1 FROM batch_items bi WHERE bi.item_type = 'paper' AND bi.item_id = q.id);
INSERT IGNORE INTO batch_items (item_type, item_id, batch_id)
SELECT 'package', p.id, @def FROM course_packages p
 WHERE NOT EXISTS (SELECT 1 FROM batch_items bi WHERE bi.item_type = 'package' AND bi.item_id = p.id);
