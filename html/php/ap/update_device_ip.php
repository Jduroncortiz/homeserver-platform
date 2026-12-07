<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'error' => 'Invalid request method']);
  exit;
}

$deviceId = $_POST['device_id'] ?? '';
$ipAddress = trim($_POST['ip_address'] ?? '');

if (!$deviceId) {
  echo json_encode(['success' => false, 'error' => 'Missing device_id']);
  exit;
}

if ($ipAddress !== '' && filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
  echo json_encode(['success' => false, 'error' => 'Invalid IP address']);
  exit;
}

$value = $ipAddress === '' ? null : $ipAddress;
$stmt = $conn->prepare("UPDATE remote_devices SET ip_address = ? WHERE device_id = ?");
if (!$stmt) {
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}

$stmt->bind_param('ss', $value, $deviceId);
if ($stmt->execute()) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'error' => 'Update failed']);
}
