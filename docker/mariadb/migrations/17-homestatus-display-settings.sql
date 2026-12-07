USE home;

INSERT INTO system_settings (setting_key, setting_value)
VALUES
  ('homestatus_night_enabled', '1'),
  ('homestatus_night_start', '00:00'),
  ('homestatus_night_end', '08:00'),
  ('homestatus_night_opacity', '0.78'),
  ('homestatus_night_brightness', '0.55')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
