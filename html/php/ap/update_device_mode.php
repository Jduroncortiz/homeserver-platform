<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

$deviceId = trim((string) ($_POST['device_id'] ?? ''));
$mode = strtolower(trim((string) ($_POST['mode'] ?? '')));

if ($deviceId === '' || !preg_match('/^[A-Za-z0-9_.:-]{1,96}$/', $deviceId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid device id']);
    exit;
}

if (!in_array($mode, ['manual', 'auto'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid mode']);
    exit;
}

$stmt = $conn->prepare('UPDATE remote_devices SET mode = ? WHERE device_id = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to prepare update']);
    exit;
}
$stmt->bind_param('ss', $mode, $deviceId);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to update mode']);
    $stmt->close();
    exit;
}
$updated = $stmt->affected_rows >= 0;
$stmt->close();

if (!$updated) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Device not found']);
    exit;
}

echo json_encode(['success' => true, 'device_id' => $deviceId, 'mode' => $mode]);
?>
