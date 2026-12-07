USE home;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS device_icon VARCHAR(32) NULL AFTER device_type;
