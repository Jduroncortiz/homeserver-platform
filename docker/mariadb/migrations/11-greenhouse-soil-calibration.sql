USE greenhouse;

ALTER TABLE sensor_readings
  ADD COLUMN IF NOT EXISTS analog1_raw DECIMAL(8,2) NULL AFTER dht1_humidity,
  ADD COLUMN IF NOT EXISTS analog2_raw DECIMAL(8,2) NULL AFTER dht2_humidity;

UPDATE sensor_readings
SET analog1_raw = analog1
WHERE analog1_raw IS NULL AND analog1 IS NOT NULL;

UPDATE sensor_readings
SET analog2_raw = analog2
WHERE analog2_raw IS NULL AND analog2 IS NOT NULL;

CREATE TABLE IF NOT EXISTS soil_calibration (
  crop TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  raw_min DECIMAL(8,2) NOT NULL,
  raw_max DECIMAL(8,2) NOT NULL,
  value_min DECIMAL(8,2) NOT NULL,
  value_max DECIMAL(8,2) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO soil_calibration (crop, raw_min, raw_max, value_min, value_max)
SELECT 1, 0, 4095, 0, 4095
WHERE NOT EXISTS (SELECT 1 FROM soil_calibration WHERE crop = 1);

INSERT INTO soil_calibration (crop, raw_min, raw_max, value_min, value_max)
SELECT 2, 0, 4095, 0, 4095
WHERE NOT EXISTS (SELECT 1 FROM soil_calibration WHERE crop = 2);
