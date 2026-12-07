<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
header('Content-Type: application/json; charset=utf-8');
require_homeserver_admin();

$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? (int) $data['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$stmt = $conn->prepare('DELETE FROM heater_schedule WHERE id = ?');
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(500);
echo json_encode(['error' => 'Failed to delete heater schedule']);
?>
