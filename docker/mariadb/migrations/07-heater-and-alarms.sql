USE home;

CREATE TABLE IF NOT EXISTS heater_status (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  mode VARCHAR(16) NOT NULL DEFAULT 'AUTO',
  setpoint DECIMAL(4,1) NULL,
  measured_temperature DECIMAL(5,2) NULL,
  output_state VARCHAR(16) NOT NULL DEFAULT 'OFF',
  kp DECIMAL(8,4) NULL,
  ki DECIMAL(8,4) NULL,
  kd DECIMAL(8,4) NULL,
  sample_interval_seconds INT UNSIGNED NOT NULL DEFAULT 5,
  last_seen DATETIME NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO heater_status (
  id, enabled, mode, setpoint, measured_temperature, output_state,
  kp, ki, kd, sample_interval_seconds, last_seen
)
SELECT 1, 0, 'AUTO', 20.0, NULL, 'OFF', 1.0000, 0.0000, 0.0000, 5, NULL
WHERE NOT EXISTS (SELECT 1 FROM heater_status WHERE id = 1);

CREATE TABLE IF NOT EXISTS event_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_type VARCHAR(32) NOT NULL,
  device VARCHAR(64) NOT NULL,
  message VARCHAR(255) NULL,
  payload_json JSON NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  acknowledged_at DATETIME NULL,
  INDEX idx_event_log_active_type (active, event_type),
  INDEX idx_event_log_device_created (device, created_at)
);
