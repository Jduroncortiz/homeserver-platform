USE greenhouse;

CREATE TABLE IF NOT EXISTS controller_status (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  last_seen TIMESTAMP NULL DEFAULT NULL,
  firmware_version VARCHAR(64) NULL,
  ip_address VARCHAR(45) NULL
);

INSERT INTO controller_status (id)
SELECT 1
WHERE NOT EXISTS (SELECT 1 FROM controller_status WHERE id = 1);
