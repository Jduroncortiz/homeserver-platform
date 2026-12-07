USE home;

-- Switch/remote-device automatic mode and one-shot schedule support.
-- This migration is deliberately additive and idempotent because all migrations
-- are replayed by the current db-migrate container on every rebuild.

ALTER TABLE remote_devices
  MODIFY COLUMN mode VARCHAR(16) NULL DEFAULT 'manual';

UPDATE remote_devices
SET mode = 'manual'
WHERE mode IS NULL OR mode = '';

CREATE TABLE IF NOT EXISTS switch_schedule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  device_id VARCHAR(64) NOT NULL,
  action VARCHAR(16) NOT NULL,
  starting_time DATETIME NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_switch_schedule_device_time (device_id, enabled, starting_time),
  INDEX idx_switch_schedule_time (enabled, starting_time)
);

-- Previous migrations used to disable legacy rows called "greenhouse" or
-- "apartment" every rebuild. Real rooms with an area_id must not be touched.
UPDATE rooms
SET enabled = enabled
WHERE area_id IS NOT NULL;
