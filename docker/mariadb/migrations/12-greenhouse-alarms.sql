USE greenhouse;

CREATE TABLE IF NOT EXISTS alarm_thresholds (
  crop TINYINT UNSIGNED NOT NULL,
  metric VARCHAR(16) NOT NULL,
  bound VARCHAR(8) NOT NULL,
  threshold_value DECIMAL(8,2) NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (crop, metric, bound)
);

CREATE TABLE IF NOT EXISTS alarm_state (
  crop TINYINT UNSIGNED NOT NULL,
  metric VARCHAR(16) NOT NULL,
  bound VARCHAR(8) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 0,
  last_value DECIMAL(8,2) NULL,
  last_triggered_at DATETIME NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (crop, metric, bound)
);

INSERT INTO alarm_thresholds (crop, metric, bound)
SELECT crop, metric, bound
FROM (
  SELECT 1 AS crop UNION ALL SELECT 2
) crops
CROSS JOIN (
  SELECT 'temperature' AS metric UNION ALL SELECT 'humidity' UNION ALL SELECT 'soil'
) metrics
CROSS JOIN (
  SELECT 'low' AS bound UNION ALL SELECT 'high'
) bounds
WHERE NOT EXISTS (
  SELECT 1
  FROM alarm_thresholds existing
  WHERE existing.crop = crops.crop
    AND existing.metric = metrics.metric
    AND existing.bound = bounds.bound
);

INSERT INTO alarm_state (crop, metric, bound)
SELECT crop, metric, bound
FROM alarm_thresholds
WHERE NOT EXISTS (
  SELECT 1
  FROM alarm_state existing
  WHERE existing.crop = alarm_thresholds.crop
    AND existing.metric = alarm_thresholds.metric
    AND existing.bound = alarm_thresholds.bound
);
