USE home;

ALTER TABLE airco_temphum
  ADD COLUMN IF NOT EXISTS solarIntensity DECIMAL(5,2) NULL AFTER weather,
  ADD COLUMN IF NOT EXISTS tadoInsideTimestamp DATETIME NULL AFTER solarIntensity,
  ADD COLUMN IF NOT EXISTS tadoWeatherTimestamp DATETIME NULL AFTER tadoInsideTimestamp;
