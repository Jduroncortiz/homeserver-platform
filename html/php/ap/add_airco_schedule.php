<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();

header('Content-Type: application/json');
$data = json_decode(file_get_contents("php://input"), true);

$action = $data['action'] ?? '';
$setpoint = $data['setpoint'] ?? null;
$fan = $data['fan_speed'] ?? '';
$time = $data['starting_time'] ?? '';

if (!$action || !$time || $setpoint === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing fields']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO airco_schedule (action, setpoint, fan_speed, starting_time) VALUES (?, ?, ?, ?)");
$stmt->bind_param("sdss", $action, $setpoint, $fan, $time);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to insert schedule']);
}
?>
