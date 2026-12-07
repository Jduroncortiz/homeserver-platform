<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../php/system/admin-guard.php';
require_homeserver_admin();
require 'soil-calibration-service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Method not allowed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$crop = isset($input['crop']) ? (int) $input['crop'] : 0;
$rawMin = isset($input['rawMin']) && is_numeric($input['rawMin']) ? (float) $input['rawMin'] : null;
$rawMax = isset($input['rawMax']) && is_numeric($input['rawMax']) ? (float) $input['rawMax'] : null;
$valueMin = isset($input['valueMin']) && is_numeric($input['valueMin']) ? (float) $input['valueMin'] : null;
$valueMax = isset($input['valueMax']) && is_numeric($input['valueMax']) ? (float) $input['valueMax'] : null;
$unit = isset($input['unit']) ? trim((string) $input['unit']) : '';

if (
  !in_array($crop, [1, 2], true) ||
  $rawMin === null ||
  $rawMax === null ||
  $valueMin === null ||
  $valueMax === null ||
  $unit === ''
) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Enter the four calibration values and an engineering unit']);
  exit;
}

if (mb_strlen($unit) > 24) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Engineering unit must be 24 characters or fewer']);
  exit;
}

if ($rawMin == $rawMax) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Raw min and raw max must be different']);
  exit;
}

$stmt = $conn->prepare(
  'INSERT INTO soil_calibration (crop, raw_min, raw_max, value_min, value_max, unit_label)
   VALUES (?, ?, ?, ?, ?, ?)
   ON DUPLICATE KEY UPDATE
     raw_min = VALUES(raw_min),
     raw_max = VALUES(raw_max),
     value_min = VALUES(value_min),
     value_max = VALUES(value_max),
     unit_label = VALUES(unit_label)'
);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Unable to prepare calibration update']);
  exit;
}

$stmt->bind_param('idddds', $crop, $rawMin, $rawMax, $valueMin, $valueMax, $unit);
$saved = $stmt->execute();
$stmt->close();

if (!$saved) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Unable to save calibration']);
  exit;
}

$calibration = [
  'rawMin' => $rawMin,
  'rawMax' => $rawMax,
  'valueMin' => $valueMin,
  'valueMax' => $valueMax,
  'unit' => $unit,
];

if (!recalculate_soil_history($conn, $crop, $calibration)) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Calibration saved, but historical values were not recalculated']);
  exit;
}

echo json_encode([
  'success' => true,
  'calibration' => ['crop' => $crop] + $calibration,
]);
?>
