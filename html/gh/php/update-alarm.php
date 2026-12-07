<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../php/system/admin-guard.php';
require_homeserver_admin();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Method not allowed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$crop = isset($input['crop']) ? (int) $input['crop'] : 0;
$metric = trim((string) ($input['metric'] ?? ''));
$bound = trim((string) ($input['bound'] ?? ''));
$enabled = !empty($input['enabled']) ? 1 : 0;
$thresholdValue = isset($input['thresholdValue']) && $input['thresholdValue'] !== null && is_numeric($input['thresholdValue'])
  ? (float) $input['thresholdValue']
  : null;

if (!in_array($crop, [1, 2], true) || !in_array($metric, ['temperature', 'humidity', 'soil'], true) || !in_array($bound, ['low', 'high'], true)) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Invalid alarm identifier']);
  exit;
}

if ($enabled === 1 && $thresholdValue === null) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Enabled alarms need a threshold']);
  exit;
}

$stmt = $conn->prepare(
  'UPDATE alarm_thresholds
   SET threshold_value = ?, enabled = ?
   WHERE crop = ? AND metric = ? AND bound = ?'
);
$stmt->bind_param('diiss', $thresholdValue, $enabled, $crop, $metric, $bound);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Unable to save alarm']);
  exit;
}

echo json_encode(['success' => true]);
?>
