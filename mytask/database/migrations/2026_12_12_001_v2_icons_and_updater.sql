-- v2.0.0: line icons replace emoji for industries/templates; updater tables (also created on demand).
UPDATE industries SET icon='scissors' WHERE icon='💇';
UPDATE industries SET icon='camera' WHERE icon='📷';
UPDATE industries SET icon='heart' WHERE icon='🩺';
UPDATE industries SET icon='book' WHERE icon='📚';
UPDATE industry_templates SET icon='scissors' WHERE icon='💇';
UPDATE industry_templates SET icon='camera' WHERE icon='📷';
CREATE TABLE IF NOT EXISTS schema_migrations (migration VARCHAR(190) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
