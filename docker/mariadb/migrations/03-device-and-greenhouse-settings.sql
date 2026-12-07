USE home;

CREATE TABLE IF NOT EXISTS remote_devices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  device_id VARCHAR(64) NOT NULL UNIQUE,
  device_name VARCHAR(128) NULL,
  state VARCHAR(16) NOT NULL DEFAULT 'OFF',
  type VARCHAR(32) NOT NULL DEFAULT 'Alarm',
  mode VARCHAR(16) NULL,
  ip_address VARCHAR(45) NULL,
  last_seen TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_remote_devices_type (type),
  INDEX idx_remote_devices_last_seen (last_seen)
);

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) NULL;

USE greenhouse;

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
