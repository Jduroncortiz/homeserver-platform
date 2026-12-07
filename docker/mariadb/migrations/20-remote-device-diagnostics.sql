USE home;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS device_type VARCHAR(64) NULL AFTER type;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS firmware_version VARCHAR(64) NULL AFTER device_type;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS wifi_rssi_dbm SMALLINT NULL AFTER firmware_version;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS uptime_seconds INT UNSIGNED NULL AFTER wifi_rssi_dbm;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS free_heap_bytes INT UNSIGNED NULL AFTER uptime_seconds;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS reset_reason VARCHAR(64) NULL AFTER free_heap_bytes;

CREATE INDEX IF NOT EXISTS idx_remote_devices_device_type
  ON remote_devices (device_type);
