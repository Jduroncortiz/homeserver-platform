USE greenhouse;

ALTER TABLE controller_status
  ADD COLUMN IF NOT EXISTS controller_local_time DATETIME NULL AFTER ip_address,
  ADD COLUMN IF NOT EXISTS controller_utc_time DATETIME NULL AFTER controller_local_time,
  ADD COLUMN IF NOT EXISTS controller_utc_offset_minutes SMALLINT NULL AFTER controller_utc_time,
  ADD COLUMN IF NOT EXISTS controller_time_synchronized TINYINT(1) NOT NULL DEFAULT 0 AFTER controller_utc_offset_minutes;
