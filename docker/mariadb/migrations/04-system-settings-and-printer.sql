USE home;

CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO system_settings (setting_key, setting_value)
VALUES
  ('printer_connection_mode', 'local_socket'),
  ('printer_cups_server', ''),
  ('printer_queue', ''),
  ('printer_default_tray', 'main'),
  ('printer_default_duplex', 'single'),
  ('printer_default_resolution', '600dpi'),
  ('printer_default_density', '5')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
