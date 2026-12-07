USE home;

CREATE TABLE IF NOT EXISTS heater_schedule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(16) NOT NULL,
  setpoint DECIMAL(4,1) NULL,
  starting_time DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_heater_schedule_starting_time (starting_time)
);
