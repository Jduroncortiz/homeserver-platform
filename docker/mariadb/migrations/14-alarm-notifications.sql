USE home;

INSERT INTO system_settings (setting_key, setting_value)
VALUES
  ('telegram_enabled', '0'),
  ('telegram_bot_token', ''),
  ('telegram_chat_id', ''),
  ('email_enabled', '0'),
  ('email_host', ''),
  ('email_port', '587'),
  ('email_secure', '0'),
  ('email_username', ''),
  ('email_password', ''),
  ('email_from', ''),
  ('email_to', '')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

CREATE TABLE IF NOT EXISTS notification_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_log_id BIGINT UNSIGNED NOT NULL,
  channel ENUM('TELEGRAM', 'EMAIL') NOT NULL,
  recipient VARCHAR(255) NOT NULL,
  subject VARCHAR(255) NULL,
  message TEXT NOT NULL,
  status ENUM('PENDING', 'SENT', 'FAILED') NOT NULL DEFAULT 'PENDING',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  UNIQUE KEY uq_notification_event_channel (event_log_id, channel),
  INDEX idx_notification_status_created (status, created_at),
  CONSTRAINT fk_notification_outbox_event
    FOREIGN KEY (event_log_id) REFERENCES event_log(id)
    ON DELETE CASCADE
);
