-- Imports from the old system: one row per run, and the rows each run added (so a run can be undone).
CREATE TABLE IF NOT EXISTS old_import_runs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source VARCHAR(190) NULL,
  parts VARCHAR(255) NULL,
  wiped TINYINT NOT NULL DEFAULT 0,
  backup_file VARCHAR(190) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'running',
  log MEDIUMTEXT NULL,
  started_by BIGINT UNSIGNED NULL,
  started_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  reversed_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS old_import_rows (
  run_id INT UNSIGNED NOT NULL,
  table_name VARCHAR(64) NOT NULL,
  row_id BIGINT UNSIGNED NOT NULL,
  KEY ix_oir (run_id, table_name, row_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
