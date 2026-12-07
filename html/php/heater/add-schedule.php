<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
header('Content-Type: application/json; charset=utf-8');
require_homeserver_admin();

$data = json_decode(file_get_contents('php://input'), true);
$action = strtoupper(trim((string) ($data['action'] ?? '')));
$setpoint = isset($data['setpoint']) && $data['setpoint'] !== '' ? (float) $data['setpoint'] : null;
$time = trim((string) ($data['starting_time'] ?? ''));

if (!in_array($action, ['TURN_ON', 'TURN_OFF'], true) || $time === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Enter a valid action and time']);
    exit;
}

if ($action === 'TURN_ON' && ($setpoint === null || $setpoint < 5 || $setpoint > 35)) {
    http_response_code(400);
    echo json_encode(['error' => 'Turn-on schedules need a setpoint between 5 and 35 °C']);
    exit;
}

$stmt = $conn->prepare(
    'INSERT INTO heater_schedule (action, setpoint, starting_time) VALUES (?, ?, ?)'
);
$stmt->bind_param('sds', $action, $setpoint, $time);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
    exit;
}

http_response_code(500);
echo json_encode(['error' => 'Failed to insert heater schedule']);
?>
