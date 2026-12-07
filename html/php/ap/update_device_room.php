<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Invalid request method']);
  exit;
}

$deviceId = trim((string) ($_POST['device_id'] ?? ''));
$roomIdRaw = trim((string) ($_POST['room_id'] ?? ''));

if ($deviceId === '') {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Missing device_id']);
  exit;
}

$roomId = null;
if ($roomIdRaw !== '') {
  if (!ctype_digit($roomIdRaw)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid room_id']);
    exit;
  }

  $roomId = (int) $roomIdRaw;
  $roomStmt = $conn->prepare('SELECT id FROM home_rooms WHERE id = ? AND active = 1 LIMIT 1');
  if (!$roomStmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Prepare failed']);
    exit;
  }
  $roomStmt->bind_param('i', $roomId);
  $roomStmt->execute();
  $roomResult = $roomStmt->get_result();
  $roomExists = $roomResult && $roomResult->num_rows > 0;
  $roomStmt->close();

  if (!$roomExists) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Room not found']);
    exit;
  }
}

if ($roomId === null) {
  $stmt = $conn->prepare('UPDATE remote_devices SET room_id = NULL WHERE device_id = ?');
  if ($stmt) {
    $stmt->bind_param('s', $deviceId);
  }
} else {
  $stmt = $conn->prepare('UPDATE remote_devices SET room_id = ? WHERE device_id = ?');
  if ($stmt) {
    $stmt->bind_param('is', $roomId, $deviceId);
  }
}

if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Prepare failed']);
  exit;
}

if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Update failed']);
  exit;
}

if ($stmt->affected_rows === 0) {
  // Updating to the same room also reports 0 affected rows; verify the device exists.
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
echo json_encode(['success' => true, 'room_id' => $roomId]);
?>
