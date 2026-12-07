USE home;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS display_order INT NOT NULL DEFAULT 100 AFTER room_id;

CREATE INDEX IF NOT EXISTS idx_remote_devices_room_order
  ON remote_devices (room_id, display_order, device_name, device_id);

UPDATE remote_devices
SET display_order = 100
WHERE display_order IS NULL OR display_order < 1;
