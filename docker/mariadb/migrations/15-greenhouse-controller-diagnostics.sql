USE greenhouse;

ALTER TABLE controller_status
  ADD COLUMN IF NOT EXISTS uptime_seconds INT UNSIGNED NULL AFTER controller_time_synchronized,
  ADD COLUMN IF NOT EXISTS free_heap_bytes INT UNSIGNED NULL AFTER uptime_seconds,
  ADD COLUMN IF NOT EXISTS wifi_rssi_dbm SMALLINT NULL AFTER free_heap_bytes,
  ADD COLUMN IF NOT EXISTS local_ip VARCHAR(45) NULL AFTER wifi_rssi_dbm,
  ADD COLUMN IF NOT EXISTS consecutive_http_failures SMALLINT UNSIGNED NULL AFTER local_ip,
  ADD COLUMN IF NOT EXISTS consecutive_websocket_failures SMALLINT UNSIGNED NULL AFTER consecutive_http_failures,
  ADD COLUMN IF NOT EXISTS reset_reason VARCHAR(64) NULL AFTER consecutive_websocket_failures;
