USE home;

-- Keep the assignment/SCADA room table in sync with rooms created from Setup/System.
-- This is additive and preserves existing device assignments by keeping home_rooms ids when possible.
INSERT INTO home_rooms (area_id, room_key, room_name, display_order, active)
SELECT
  r.area_id,
  r.room_key,
  r.room_name,
  CASE
    WHEN r.sort_order IS NULL OR r.sort_order < 1 THEN 1
    WHEN MOD(r.sort_order, 10) = 0 THEN GREATEST(1, r.sort_order / 10)
    ELSE r.sort_order
  END AS display_order,
  r.enabled
FROM rooms r
WHERE r.room_key <> 'holding_area'
ON DUPLICATE KEY UPDATE
  area_id = VALUES(area_id),
  room_name = VALUES(room_name),
  display_order = VALUES(display_order),
  active = VALUES(active);

-- Holding area is a UI fallback, not an assignable physical room.
UPDATE home_rooms
SET active = 0
WHERE room_key = 'holding_area';
