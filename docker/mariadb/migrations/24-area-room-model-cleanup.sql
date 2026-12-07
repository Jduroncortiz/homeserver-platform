USE home;

-- Additive cleanup for deployments that already ran earlier room/area migrations.
-- It preserves user-created data, but keeps area navigation fully data-driven.

ALTER TABLE rooms
  ADD COLUMN IF NOT EXISTS area_id INT UNSIGNED NULL AFTER id;

ALTER TABLE home_rooms
  ADD COLUMN IF NOT EXISTS area_id INT UNSIGNED NULL AFTER id;

-- Holding area is a UI fallback, not a real physical room.
-- Do not disable user rooms named Apartment or Greenhouse: those names are valid
-- room names when they belong to an area, and this migration is replayed on rebuilds.
UPDATE rooms
SET enabled = 0
WHERE room_key = 'holding_area'
  AND area_id IS NULL;

-- If an Apartment area already exists, preserve the existing Living/Room mapping there.
UPDATE rooms r
JOIN areas a ON a.area_key = 'apartment'
SET r.area_id = a.id
WHERE r.room_key IN ('living', 'room')
  AND r.area_id IS NULL;

UPDATE home_rooms hr
JOIN areas a ON a.area_key = 'apartment'
SET hr.area_id = a.id
WHERE hr.room_key IN ('living', 'room')
  AND hr.area_id IS NULL;
