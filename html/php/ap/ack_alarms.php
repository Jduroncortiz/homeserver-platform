<?php
require_once '../db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'error' => 'Invalid request']);
  exit;
}

$device = $_POST['device_id'] ?? '';
if (!$device) {
  echo json_encode(['success' => false, 'error' => 'Missing device_id']);
  exit;
}

$stmt = $conn->prepare("UPDATE event_log SET active = 0, acknowledged_at = NOW() WHERE event_type = 'ALARM' AND device = ? AND active = 1");
if (!$stmt) {
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}
$stmt->bind_param('s', $device);
if ($stmt->execute()) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'error' => 'Update failed']);
}
