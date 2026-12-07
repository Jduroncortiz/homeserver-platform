<?php
require_once '../db.php'; // Make sure this correctly points to your DB connection
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'error' => 'Invalid request']);
  exit;
}

$deviceId = $_POST['device_id'] ?? '';
$deviceName = trim($_POST['device_name'] ?? '');

if (!$deviceId || $deviceName === '') {
  echo json_encode(['success' => false, 'error' => 'Missing data']);
  exit;
}

// Assuming $conn is from mysqli
$stmt = $conn->prepare("UPDATE remote_devices SET device_name = ? WHERE device_id = ?");
$stmt->bind_param('ss', $deviceName, $deviceId);

if ($stmt->execute()) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'error' => 'Update failed']);
}
?>
