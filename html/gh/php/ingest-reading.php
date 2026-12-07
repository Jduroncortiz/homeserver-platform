<?php
header('Content-Type: application/json; charset=utf-8');
require 'soil-calibration-service.php';
require_once 'device-registry.php';
require_once 'greenhouse-alarm-service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Method not allowed']);
  exit;
}

$expectedToken = getenv('GH_INGEST_TOKEN') ?: '';
if ($expectedToken !== '') {
  $providedToken = $_SERVER['HTTP_X_GREENHOUSE_TOKEN'] ?? '';
  if (!hash_equals($expectedToken, $providedToken)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
  }
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
  exit;
}

function nullable_float(array $input, string $key) {
  if (!array_key_exists($key, $input) || $input[$key] === null || $input[$key] === '') {
    return null;
  }
  return is_numeric($input[$key]) ? (float) $input[$key] : null;
}

$dht1Temp = nullable_float($input, 'dht1_temp');
$dht1Humidity = nullable_float($input, 'dht1_humidity');
$analog1Raw = nullable_float($input, 'analog1');
$dht2Temp = nullable_float($input, 'dht2_temp');
$dht2Humidity = nullable_float($input, 'dht2_humidity');
$analog2Raw = nullable_float($input, 'analog2');
$analog3 = nullable_float($input, 'analog3');

if (
  $dht1Temp === null &&
  $dht1Humidity === null &&
  $analog1Raw === null &&
  $dht2Temp === null &&
  $dht2Humidity === null &&
  $analog2Raw === null
) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'No sensor values provided']);
  exit;
}

$soilCalibration = soil_calibration_rows($conn);
$analog1 = isset($soilCalibration[1]) ? soil_linearized_value($analog1Raw, $soilCalibration[1]) : $analog1Raw;
$analog2 = isset($soilCalibration[2]) ? soil_linearized_value($analog2Raw, $soilCalibration[2]) : $analog2Raw;

$stmt = $conn->prepare(
  'INSERT INTO sensor_readings
    (dht1_temp, dht1_humidity, analog1_raw, analog1, dht2_temp, dht2_humidity, analog2_raw, analog2, analog3)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}

$stmt->bind_param(
  'ddddddddd',
  $dht1Temp,
  $dht1Humidity,
  $analog1Raw,
  $analog1,
  $dht2Temp,
  $dht2Humidity,
  $analog2Raw,
  $analog2,
  $analog3
);

if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Insert failed']);
  exit;
}

evaluate_greenhouse_alarms(
  $conn,
  $dht1Temp,
  $dht1Humidity,
  $analog1,
  $dht2Temp,
  $dht2Humidity,
  $analog2
);

$heartbeatStmt = $conn->prepare(
  'INSERT INTO controller_status (id, last_seen, ip_address)
   VALUES (1, NOW(), ?)
   ON DUPLICATE KEY UPDATE
     last_seen = NOW(),
     ip_address = VALUES(ip_address)'
);
if ($heartbeatStmt) {
  $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
  $heartbeatStmt->bind_param('s', $ipAddress);
  $heartbeatStmt->execute();
  upsert_greenhouse_controller_device($ipAddress);
}

echo json_encode([
  'success' => true,
  'id' => $stmt->insert_id,
]);
