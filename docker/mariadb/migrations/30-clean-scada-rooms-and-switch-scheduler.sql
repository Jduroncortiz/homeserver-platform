USE home;

-- Final cleanup after the area/room refactor. SCADA and device assignment must
-- follow the editable rooms table; stale home_rooms entries are hidden and any
-- devices still pointing to them are moved to the Holding area.
UPDATE home_rooms hr
LEFT JOIN rooms r ON r.room_key = hr.room_key AND r.enabled = 1
SET hr.active = 0
WHERE hr.room_key <> 'holding_area'
  AND r.id IS NULL;

UPDATE remote_devices rd
LEFT JOIN home_rooms hr ON hr.id = rd.room_id AND hr.active = 1
SET rd.room_id = NULL
WHERE rd.room_id IS NOT NULL
  AND hr.id IS NULL;

UPDATE home_rooms hr
INNER JOIN rooms r ON r.room_key = hr.room_key
LEFT JOIN areas a ON a.id = r.area_id
SET
  hr.area_id = r.area_id,
  hr.room_name = r.room_name,
  hr.display_order = CASE
    WHEN r.sort_order IS NULL OR r.sort_order < 1 THEN 1
    WHEN MOD(r.sort_order, 10) = 0 THEN GREATEST(1, r.sort_order / 10)
    ELSE r.sort_order
  END,
  hr.active = r.enabled
WHERE hr.room_key <> 'holding_area';


CREATE TABLE IF NOT EXISTS switch_schedule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  device_id VARCHAR(64) NOT NULL,
  action VARCHAR(16) NOT NULL,
  starting_time DATETIME NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_switch_schedule_device_time (device_id, enabled, starting_time),
  INDEX idx_switch_schedule_time (enabled, starting_time)
);

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS mode VARCHAR(16) NOT NULL DEFAULT 'manual';

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS display_order INT NOT NULL DEFAULT 100;
