<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';
require_once 'soil-calibration-service.php';

function present_or_dash($value) {
  return $value === null ? '-' : $value;
}

$response = [
  'led1Mode' => '-',
  'led2Mode' => '-',
  'logMode' => '-',
  'sampleRate' => '-',
  'led1State' => '-',
  'led1Brightness' => '-',
  'led2State' => '-',
  'led2Brightness' => '-',
  'temp1' => '-',
  'hum1' => '-',
  'analog1' => '-',
  'soilUnit1' => 'soil',
  'temp2' => '-',
  'hum2' => '-',
  'analog2' => '-',
  'soilUnit2' => 'soil',
  'controllerReachable' => false,
  'controllerLastSeenAt' => null,
  'controllerAgeSeconds' => null,
  'controllerLocalTime' => null,
  'controllerUtcTime' => null,
  'controllerUtcOffsetMinutes' => null,
  'controllerTimeSynchronized' => false,
  'controllerFirmwareVersion' => null,
  'controllerIpAddress' => null,
  'controllerLocalIp' => null,
  'controllerUptimeSeconds' => null,
  'controllerFreeHeapBytes' => null,
  'controllerWifiRssiDbm' => null,
  'controllerConsecutiveHttpFailures' => null,
  'controllerConsecutiveWebSocketFailures' => null,
  'controllerResetReason' => null,
  'latestReadingAt' => null,
  'readingAgeSeconds' => null,
  'dataFresh' => false,
  'hasSensorData' => false,
  'healthState' => 'offline',
  'healthLabel' => 'Controller offline',
];

$soilCalibration = soil_calibration_rows($conn);
if (isset($soilCalibration[1]['unit'])) {
  $response['soilUnit1'] = $soilCalibration[1]['unit'];
}
if (isset($soilCalibration[2]['unit'])) {
  $response['soilUnit2'] = $soilCalibration[2]['unit'];
}

$sampleRateSeconds = 30;

$statusStmt = $conn->query("SELECT * FROM current_status ORDER BY id DESC LIMIT 1");
if ($statusStmt && $statusRow = $statusStmt->fetch_assoc()) {
  $response['led1Mode'] = $statusRow['led1_mode'];
  $response['led2Mode'] = $statusRow['led2_mode'];
  $response['logMode'] = $statusRow['log_mode'];
  $response['sampleRate'] = (int) $statusRow['sample_rate'];
  $sampleRateSeconds = max(1, (int) $statusRow['sample_rate']);
}

$controllerStmt = $conn->query(
  "SELECT *,
          TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS controller_age_seconds
   FROM controller_status
   WHERE id = 1
   LIMIT 1"
);
if ($controllerStmt && $controllerRow = $controllerStmt->fetch_assoc()) {
  $response['controllerLastSeenAt'] = $controllerRow['last_seen'];
  $response['controllerLocalTime'] = $controllerRow['controller_local_time'];
  $response['controllerUtcTime'] = $controllerRow['controller_utc_time'];
  $response['controllerUtcOffsetMinutes'] = $controllerRow['controller_utc_offset_minutes'] !== null
    ? (int) $controllerRow['controller_utc_offset_minutes']
    : null;
  $response['controllerTimeSynchronized'] = (int) ($controllerRow['controller_time_synchronized'] ?? 0) === 1;
  $response['controllerFirmwareVersion'] = $controllerRow['firmware_version'] ?? null;
  $response['controllerIpAddress'] = $controllerRow['ip_address'] ?? null;
  $response['controllerLocalIp'] = $controllerRow['local_ip'] ?? null;
  $response['controllerUptimeSeconds'] = isset($controllerRow['uptime_seconds'])
    ? (int) $controllerRow['uptime_seconds']
    : null;
  $response['controllerFreeHeapBytes'] = isset($controllerRow['free_heap_bytes'])
    ? (int) $controllerRow['free_heap_bytes']
    : null;
  $response['controllerWifiRssiDbm'] = isset($controllerRow['wifi_rssi_dbm'])
    ? (int) $controllerRow['wifi_rssi_dbm']
    : null;
  $response['controllerConsecutiveHttpFailures'] = isset($controllerRow['consecutive_http_failures'])
    ? (int) $controllerRow['consecutive_http_failures']
    : null;
  $response['controllerConsecutiveWebSocketFailures'] = isset($controllerRow['consecutive_websocket_failures'])
    ? (int) $controllerRow['consecutive_websocket_failures']
    : null;
  $response['controllerResetReason'] = $controllerRow['reset_reason'] ?? null;
  $response['controllerAgeSeconds'] = $controllerRow['controller_age_seconds'] !== null
    ? (int) $controllerRow['controller_age_seconds']
    : null;
}

$controllerFreshnessThresholdSeconds = 45;
$response['controllerReachable'] =
  $response['controllerAgeSeconds'] !== null &&
  $response['controllerAgeSeconds'] <= $controllerFreshnessThresholdSeconds;

$led1Stmt = $conn->query("SELECT * FROM led_states WHERE led=1 ORDER BY id DESC LIMIT 1");
if ($led1Stmt && $led1Row = $led1Stmt->fetch_assoc()) {
  $response['led1State'] = $led1Row['state'];
  $response['led1Brightness'] = round((((float) $led1Row['value']) / 255) * 100, 1);
}

$led2Stmt = $conn->query("SELECT * FROM led_states WHERE led=2 ORDER BY id DESC LIMIT 1");
if ($led2Stmt && $led2Row = $led2Stmt->fetch_assoc()) {
  $response['led2State'] = $led2Row['state'];
  $response['led2Brightness'] = round((((float) $led2Row['value']) / 255) * 100, 1);
}

$sensorStmt = $conn->query(
  "SELECT *,
          TIMESTAMPDIFF(SECOND, timestamp, NOW()) AS reading_age_seconds
   FROM sensor_readings
   ORDER BY timestamp DESC, id DESC
   LIMIT 1"
);

if ($sensorStmt && $sensorRow = $sensorStmt->fetch_assoc()) {
  $response['temp1'] = present_or_dash($sensorRow['dht1_temp']);
  $response['hum1'] = present_or_dash($sensorRow['dht1_humidity']);
  $response['analog1'] = present_or_dash($sensorRow['analog1']);
  $response['temp2'] = present_or_dash($sensorRow['dht2_temp']);
  $response['hum2'] = present_or_dash($sensorRow['dht2_humidity']);
  $response['analog2'] = present_or_dash($sensorRow['analog2']);
  $response['latestReadingAt'] = $sensorRow['timestamp'];
  $response['readingAgeSeconds'] = isset($sensorRow['reading_age_seconds'])
    ? (int) $sensorRow['reading_age_seconds']
    : null;
  $response['hasSensorData'] =
    $sensorRow['dht1_temp'] !== null ||
    $sensorRow['dht1_humidity'] !== null ||
    $sensorRow['analog1'] !== null ||
    $sensorRow['dht2_temp'] !== null ||
    $sensorRow['dht2_humidity'] !== null ||
    $sensorRow['analog2'] !== null;
}

$freshnessThresholdSeconds = max(90, $sampleRateSeconds * 3);
$response['dataFresh'] =
  $response['hasSensorData'] &&
  $response['readingAgeSeconds'] !== null &&
  $response['readingAgeSeconds'] <= $freshnessThresholdSeconds;

if (!$response['controllerReachable']) {
  $response['healthState'] = 'offline';
  $response['healthLabel'] = 'Controller offline';
} elseif (!$response['hasSensorData']) {
  $response['healthState'] = 'no-data';
  $response['healthLabel'] = 'No data';
} elseif (!$response['dataFresh']) {
  $response['healthState'] = 'stale';
  $response['healthLabel'] = 'Stale';
} else {
  $response['healthState'] = 'good';
  $response['healthLabel'] = 'Good';
}

echo json_encode($response);
