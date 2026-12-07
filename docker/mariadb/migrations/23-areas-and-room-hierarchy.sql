USE home;

CREATE TABLE IF NOT EXISTS areas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  area_key VARCHAR(64) NOT NULL UNIQUE,
  area_name VARCHAR(128) NOT NULL,
  area_type VARCHAR(32) NOT NULL DEFAULT 'generic',
  area_icon VARCHAR(32) NOT NULL DEFAULT 'home',
  sort_order INT NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_areas_enabled_order (enabled, sort_order, area_name)
);

-- Areas are user-defined. Existing deployments keep their areas; clean installs start empty.

ALTER TABLE rooms
  ADD COLUMN IF NOT EXISTS area_id INT UNSIGNED NULL AFTER id;

ALTER TABLE home_rooms
  ADD COLUMN IF NOT EXISTS area_id INT UNSIGNED NULL AFTER id;

CREATE INDEX IF NOT EXISTS idx_rooms_area_order
  ON rooms (area_id, sort_order, room_name);

CREATE INDEX IF NOT EXISTS idx_home_rooms_area_order
  ON home_rooms (area_id, display_order, room_name);

UPDATE rooms r
JOIN areas a ON a.area_key = 'apartment'
SET r.area_id = a.id
WHERE r.room_key IN ('living', 'room', 'holding_area')
  AND r.area_id IS NULL;

UPDATE home_rooms hr
JOIN areas a ON a.area_key = 'apartment'
SET hr.area_id = a.id
WHERE hr.room_key IN ('living', 'room')
  AND hr.area_id IS NULL;

-- The former runtime rows for Apartment/Greenhouse are now areas, not rooms.
UPDATE rooms
SET enabled = 0
WHERE room_key IN ('apartment', 'greenhouse')
  AND area_id IS NULL;

-- Holding area remains a UI concept for unassigned/undefined devices, not a real room assignment target.
UPDATE rooms
SET enabled = 0
WHERE room_key = 'holding_area';
