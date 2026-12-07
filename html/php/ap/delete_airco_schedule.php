<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();

header('Content-Type: application/json');
$data = json_decode(file_get_contents("php://input"), true);
$id = $data['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM airco_schedule WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to delete']);
}
?>
