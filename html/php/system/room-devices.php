<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

function room_devices_json_body(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function room_devices_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true,
        'areas' => get_areas($conn),
        'rooms' => get_rooms($conn),
        'devices' => get_room_devices($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    require_admin_profile($conn);
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        room_devices_error(400, 'Invalid assignment ID');
    }

    if (!delete_room_device($conn, $id)) {
        room_devices_error(500, 'Failed to delete room device assignment');
    }

    echo json_encode([
        'success' => true,
        'areas' => get_areas($conn),
        'rooms' => get_rooms($conn),
        'devices' => get_room_devices($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    room_devices_error(405, 'Invalid request method');
}
require_admin_profile($conn);

$data = room_devices_json_body();
$roomKey = strtolower(trim((string) ($data['roomKey'] ?? '')));
$deviceId = trim((string) ($data['deviceId'] ?? ''));
$role = strtolower(trim((string) ($data['role'] ?? 'sensor')));
$enabled = !empty($data['enabled']) ? 1 : 0;

if (!validate_device_key($roomKey)) {
    room_devices_error(400, 'Select a valid room');
}

if ($deviceId === '' || strlen($deviceId) > 64 || !preg_match('/^[A-Za-z0-9_.:-]+$/', $deviceId)) {
    room_devices_error(400, 'Enter a device ID with letters, numbers, dots, dashes, colons, or underscores');
}

if ($role === '' || strlen($role) > 64 || !preg_match('/^[a-z0-9_-]+$/', $role)) {
    room_devices_error(400, 'Enter a valid device role');
}

if (!save_room_device($conn, [
    'room_key' => $roomKey,
    'device_id' => $deviceId,
    'role' => $role,
    'enabled' => $enabled,
])) {
    room_devices_error(500, 'Failed to save room device assignment');
}

echo json_encode([
    'success' => true,
    'rooms' => get_rooms($conn),
    'devices' => get_room_devices($conn),
]);
?>
