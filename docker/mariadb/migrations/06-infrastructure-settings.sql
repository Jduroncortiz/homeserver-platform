USE home;

INSERT INTO system_settings (setting_key, setting_value)
VALUES
  ('nas_host', '192.0.2.41'),
  ('server_host', '192.0.2.66'),
  ('server_public_url', '')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
