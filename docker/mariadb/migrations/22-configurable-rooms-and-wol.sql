USE home;

CREATE TABLE IF NOT EXISTS rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  room_key VARCHAR(64) NOT NULL UNIQUE,
  room_name VARCHAR(128) NOT NULL,
  room_type VARCHAR(32) NOT NULL DEFAULT 'generic',
  room_icon VARCHAR(32) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS room_devices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  device_id VARCHAR(64) NOT NULL,
  role VARCHAR(64) NOT NULL DEFAULT 'sensor',
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_room_device_role (room_id, device_id, role),
  CONSTRAINT fk_room_devices_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS wol_devices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  device_key VARCHAR(64) NOT NULL UNIQUE,
  display_name VARCHAR(128) NOT NULL,
  mac_address VARCHAR(32) NOT NULL DEFAULT '',
  host VARCHAR(255) NOT NULL DEFAULT '',
  broadcast VARCHAR(45) NOT NULL DEFAULT '',
  port SMALLINT UNSIGNED NOT NULL DEFAULT 9,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_profiles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  display_name VARCHAR(128) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

ALTER TABLE rooms
  ADD COLUMN IF NOT EXISTS room_icon VARCHAR(32) NOT NULL DEFAULT '' AFTER room_type;

-- No default areas, rooms, or WOL devices are inserted here.
-- Configure them from Setup/System so clean installs can start empty.

INSERT INTO system_settings (setting_key, setting_value)
VALUES
  ('setup_completed', '0'),
  ('setup_site_name', 'HomeServer'),
  ('wifi_ssid', ''),
  ('wifi_password', ''),
  ('wifi_security', 'wpa2'),
  ('wifi_country', 'BE'),
  ('wol_default_broadcast', '192.168.0.255'),
  ('wol_default_port', '9'),
  ('surveillance_url', ''),
  ('dashboard_display_mode', 'standard')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
