<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Europe/Brussels');

$deviceId = trim((string) ($_POST['device_id'] ?? ''));
$action = strtoupper(trim((string) ($_POST['action'] ?? '')));
$startingTime = trim((string) ($_POST['starting_time'] ?? ''));

if ($deviceId === '' || !preg_match('/^[A-Za-z0-9_.:-]{1,96}$/', $deviceId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid device id']);
    exit;
}

if (!in_array($action, ['ON', 'OFF'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

$timestamp = strtotime($startingTime);
if ($timestamp === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid schedule time']);
    exit;
}

if ($timestamp <= time()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Schedule time must be in the future']);
    exit;
}

$sqlTime = date('Y-m-d H:i:s', $timestamp);
$conn->begin_transaction();

try {
    $stmt = $conn->prepare('INSERT INTO switch_schedule (device_id, action, starting_time, enabled) VALUES (?, ?, ?, 1)');
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare schedule insert');
    }
    $stmt->bind_param('sss', $deviceId, $action, $sqlTime);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to add schedule');
    }
    $id = $stmt->insert_id;
    $stmt->close();

    $modeStmt = $conn->prepare("UPDATE remote_devices SET mode = 'auto' WHERE device_id = ?");
    if (!$modeStmt) {
        throw new RuntimeException('Unable to prepare mode update');
    }
    $modeStmt->bind_param('s', $deviceId);
    if (!$modeStmt->execute()) {
        throw new RuntimeException('Unable to set Auto mode');
    }
    $modeStmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'id' => (int) $id, 'device_id' => $deviceId, 'action' => $action, 'starting_time' => $sqlTime, 'mode' => 'auto']);
} catch (Throwable $error) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $error->getMessage()]);
}
?>
