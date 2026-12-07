<?php
require_once '../db.php';
require_once __DIR__ . '/../system/admin-guard.php';
require_homeserver_admin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$deviceId = trim((string) ($_POST['device_id'] ?? ''));
$deviceIcon = strtolower(trim((string) ($_POST['device_icon'] ?? '')));

$allowedIcons = [
    'dot',
    'power',
    'snowflake',
    'home',
    'apartment',
    'greenhouse',
    'server',
    'devices',
    'printer',
    'bed',
    'car',
    'table',
    'computer',
    'garage',
    'light',
    'thermometer',
    'fan',
    'plug',
    'wifi',
    'leaf',
];

if ($deviceId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing device id']);
    exit;
}

if ($deviceIcon === '' || !in_array($deviceIcon, $allowedIcons, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid device icon']);
    exit;
}

$stmt = $conn->prepare('UPDATE remote_devices SET device_icon = ? WHERE device_id = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to prepare device icon update']);
    exit;
}

$stmt->bind_param('ss', $deviceIcon, $deviceId);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Update failed']);
    exit;
}

echo json_encode(['success' => true, 'device_icon' => $deviceIcon]);
