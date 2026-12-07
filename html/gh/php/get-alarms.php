<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';

$result = $conn->query(
  'SELECT crop, metric, bound, threshold_value, enabled
   FROM alarm_thresholds
   ORDER BY crop, metric, bound'
);

$thresholds = [];
if ($result) {
  while ($row = $result->fetch_assoc()) {
    $thresholds[] = [
      'crop' => (int) $row['crop'],
      'metric' => $row['metric'],
      'bound' => $row['bound'],
      'thresholdValue' => $row['threshold_value'] !== null ? (float) $row['threshold_value'] : null,
      'enabled' => (int) $row['enabled'] === 1,
    ];
  }
}

$sensorHealthAlarm = [
  'enabled' => false,
  'timeoutSeconds' => 300,
];
$sensorHealthResult = $conn->query(
  'SELECT enabled, timeout_seconds
   FROM sensor_health_alarm_config
   WHERE id = 1
   LIMIT 1'
);
if ($sensorHealthResult && ($row = $sensorHealthResult->fetch_assoc())) {
  $sensorHealthAlarm['enabled'] = (int) $row['enabled'] === 1;
  $sensorHealthAlarm['timeoutSeconds'] = max(30, (int) $row['timeout_seconds']);
}

echo json_encode([
  'success' => true,
  'thresholds' => $thresholds,
  'sensorHealthAlarm' => $sensorHealthAlarm,
]);
?>
