<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Europe/Brussels');

$deviceId = trim((string) ($_GET['device_id'] ?? ''));
if ($deviceId === '' || !preg_match('/^[A-Za-z0-9_.:-]{1,96}$/', $deviceId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid device id']);
    exit;
}

$now = date('Y-m-d H:i:s');
$stmt = $conn->prepare("\n    SELECT id, device_id, action, starting_time, enabled\n    FROM switch_schedule\n    WHERE device_id = ? AND enabled = 1 AND starting_time >= ?\n    ORDER BY starting_time ASC, id ASC\n    LIMIT 30\n");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to prepare schedule query']);
    exit;
}
$stmt->bind_param('ss', $deviceId, $now);
$stmt->execute();
$result = $stmt->get_result();
$schedules = [];
while ($row = $result->fetch_assoc()) {
    $startingTime = (string) $row['starting_time'];
    $schedules[] = [
        'id' => (int) $row['id'],
        'device_id' => $row['device_id'],
        'action' => strtoupper((string) $row['action']),
        'starting_time' => $startingTime,
        'enabled' => (int) $row['enabled'] === 1,
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'schedules' => $schedules, 'now' => $now]);
?>
