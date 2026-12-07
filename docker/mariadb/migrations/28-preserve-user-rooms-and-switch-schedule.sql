USE home;

-- Safety net for switch schedule infrastructure. Room enable/disable state is
-- intentionally not forced here; user-managed rooms must stay user-managed.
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
