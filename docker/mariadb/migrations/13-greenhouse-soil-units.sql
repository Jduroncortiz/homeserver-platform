USE greenhouse;

ALTER TABLE soil_calibration
  ADD COLUMN IF NOT EXISTS unit_label VARCHAR(24) NOT NULL DEFAULT 'soil' AFTER value_max;

UPDATE soil_calibration
SET unit_label = 'soil'
WHERE unit_label IS NULL OR unit_label = '';
