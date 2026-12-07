<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'error' => 'Invalid request']);
  exit;
}

$deviceId = $_POST['device_id'] ?? '';
$type     = $_POST['type'] ?? '';

$allowed = ['Alarm', 'Switch'];
if (!$deviceId || !in_array($type, $allowed, true)) {
  echo json_encode(['success' => false, 'error' => 'Missing/invalid data']);
  exit;
}

$stmt = $conn->prepare("UPDATE remote_devices SET type = ? WHERE device_id = ?");
if (!$stmt) {
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}
$stmt->bind_param('ss', $type, $deviceId);

if ($stmt->execute()) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'error' => 'Update failed']);
}
