<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../db.php'; // adjust if needed
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$device_id = $_POST['device_id'] ?? '';

if (!$device_id) {
    echo json_encode(['success' => false, 'error' => 'Missing device_id']);
    exit;
}


// Use mysqli instead of PDO
$stmt = $conn->prepare("DELETE FROM remote_devices WHERE device_id = ?");
$stmt->bind_param("s", $device_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Device not found']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Delete failed']);
}
?>
