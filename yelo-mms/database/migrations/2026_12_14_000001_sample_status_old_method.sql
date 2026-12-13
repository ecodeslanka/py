-- Sample status follows the old system: status = SO / SR / SH / Reason, status2 = the detail
-- (On & Return, Free, member count, reason code ...). On & Hold copies live in their own list (sor = 2).
ALTER TABLE customer_samples
  MODIFY status2 VARCHAR(60) NULL,
  ADD COLUMN sor TINYINT NOT NULL DEFAULT 0 AFTER status2,
  ADD COLUMN seettu_code VARCHAR(60) NULL AFTER sor,
  ADD COLUMN parent_id BIGINT UNSIGNED NULL AFTER seettu_code,
  ADD KEY ix_cs_parent (parent_id);

ALTER TABLE status_history
  MODIFY status2 VARCHAR(60) NULL,
  MODIFY previous_status2 VARCHAR(60) NULL,
  ADD COLUMN status_date DATE NULL AFTER remarks;

-- Statuses saved by 2.0.0 - 2.0.3 used the detail as the status. Move them to the old layout.
UPDATE customer_samples SET status2 = status, status = 'SO' WHERE status IN ('On & Return', '1st premium', 'On & Hold');
UPDATE customer_samples SET status2 = status, status = 'SR' WHERE status IN ('Return - Price Issue', 'Return - Free Issue', 'Other Chit', 'Free', 'Exchange', 'Ready Cash', 'Return');
UPDATE customer_samples SET status = 'Reason' WHERE status = 'Assigned' AND status2 IS NOT NULL AND status2 <> '';
UPDATE status_history SET status2 = status, status = 'SO' WHERE status IN ('On & Return', '1st premium', 'On & Hold');
UPDATE status_history SET status2 = status, status = 'SR' WHERE status IN ('Return - Price Issue', 'Return - Free Issue', 'Other Chit', 'Free', 'Exchange', 'Ready Cash', 'Return');
UPDATE status_history SET previous_status2 = previous_status, previous_status = 'SO' WHERE previous_status IN ('On & Return', '1st premium', 'On & Hold');
UPDATE status_history SET previous_status2 = previous_status, previous_status = 'SR' WHERE previous_status IN ('Return - Price Issue', 'Return - Free Issue', 'Other Chit', 'Free', 'Exchange', 'Ready Cash', 'Return');
