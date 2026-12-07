<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

$id = (int) ($_POST['id'] ?? 0);
$deviceId = trim((string) ($_POST['device_id'] ?? ''));

if ($id <= 0 || $deviceId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid schedule']);
    exit;
}

$stmt = $conn->prepare('UPDATE switch_schedule SET enabled = 0 WHERE id = ? AND device_id = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to prepare schedule update']);
    exit;
}
$stmt->bind_param('is', $id, $deviceId);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to delete schedule']);
    $stmt->close();
    exit;
}
$stmt->close();

echo json_encode(['success' => true]);
?>
