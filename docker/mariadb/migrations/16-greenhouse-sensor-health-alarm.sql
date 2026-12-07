USE greenhouse;

CREATE TABLE IF NOT EXISTS sensor_health_alarm_config (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  timeout_seconds INT UNSIGNED NOT NULL DEFAULT 300,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO sensor_health_alarm_config (id, enabled, timeout_seconds)
VALUES (1, 0, 300)
ON DUPLICATE KEY UPDATE id = id;

CREATE TABLE IF NOT EXISTS sensor_health_alarm_state (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  active TINYINT(1) NOT NULL DEFAULT 0,
  missing_signature VARCHAR(255) NULL,
  missing_sensors_json TEXT NULL,
  last_triggered_at DATETIME NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO sensor_health_alarm_state (id, active)
VALUES (1, 0)
ON DUPLICATE KEY UPDATE id = id;
