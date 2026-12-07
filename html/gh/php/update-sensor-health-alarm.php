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
if (!is_array($input)) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
  exit;
}

$enabled = !empty($input['enabled']) ? 1 : 0;
$timeoutSeconds = isset($input['timeoutSeconds']) && is_numeric($input['timeoutSeconds'])
  ? (int) $input['timeoutSeconds']
  : 300;

if ($timeoutSeconds < 30 || $timeoutSeconds > 86400) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Timeout must be between 30 seconds and 24 hours']);
  exit;
}

$stmt = $conn->prepare(
  'INSERT INTO sensor_health_alarm_config (id, enabled, timeout_seconds)
   VALUES (1, ?, ?)
   ON DUPLICATE KEY UPDATE
     enabled = VALUES(enabled),
     timeout_seconds = VALUES(timeout_seconds)'
);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}

$stmt->bind_param('ii', $enabled, $timeoutSeconds);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Unable to save sensor alarm']);
  exit;
}

echo json_encode([
  'success' => true,
  'enabled' => $enabled === 1,
  'timeoutSeconds' => $timeoutSeconds,
]);
?>
