<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Invalid request method']);
  exit;
}

$deviceId = trim((string) ($_POST['device_id'] ?? ''));
$orderRaw = trim((string) ($_POST['display_order'] ?? ''));

if ($deviceId === '') {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Missing device_id']);
  exit;
}

if ($orderRaw === '' || !preg_match('/^-?\d+$/', $orderRaw)) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Invalid display_order']);
  exit;
}

$displayOrder = max(1, min(9999, (int) $orderRaw));
$stmt = $conn->prepare('UPDATE remote_devices SET display_order = ? WHERE device_id = ?');
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}

$stmt->bind_param('is', $displayOrder, $deviceId);
if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Update failed']);
  exit;
}

if ($stmt->affected_rows === 0) {
  $checkStmt = $conn->prepare('SELECT id FROM remote_devices WHERE device_id = ? LIMIT 1');
  if (!$checkStmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Prepare failed']);
    exit;
  }
  $checkStmt->bind_param('s', $deviceId);
  $checkStmt->execute();
  $checkResult = $checkStmt->get_result();
  $deviceExists = $checkResult && $checkResult->num_rows > 0;
  $checkStmt->close();

  if (!$deviceExists) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Device not found']);
    exit;
  }
}

$stmt->close();
echo json_encode(['success' => true, 'display_order' => $displayOrder]);
?>
