USE home;

CREATE TABLE IF NOT EXISTS home_rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  room_key VARCHAR(64) NOT NULL UNIQUE,
  room_name VARCHAR(128) NOT NULL,
  display_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_home_rooms_active_order (active, display_order, room_name)
);

INSERT INTO home_rooms (room_key, room_name, display_order)
VALUES
  ('living', 'Living', 10),
  ('room', 'Room', 20)
ON DUPLICATE KEY UPDATE
  room_name = VALUES(room_name),
  display_order = VALUES(display_order),
  active = active;

ALTER TABLE remote_devices
  ADD COLUMN IF NOT EXISTS room_id INT UNSIGNED NULL AFTER ip_address;

CREATE INDEX IF NOT EXISTS idx_remote_devices_room_id
  ON remote_devices (room_id);
