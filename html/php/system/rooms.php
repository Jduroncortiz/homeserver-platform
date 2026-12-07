<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

function slug_key_from_name(string $name): string {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9_-]+/', '_', $slug);
    $slug = trim((string) $slug, '_-');
    return $slug;
}

function rooms_json_body(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function rooms_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['success' => true, 'areas' => get_areas($conn), 'rooms' => get_rooms($conn)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    require_admin_profile($conn);
    $key = trim((string) ($_GET['key'] ?? ''));
    if (!validate_device_key($key)) {
        rooms_error(400, 'Invalid room key');
    }

    if (!delete_room($conn, $key)) {
        rooms_error(500, 'Failed to delete room');
    }

    echo json_encode(['success' => true, 'areas' => get_areas($conn), 'rooms' => get_rooms($conn)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rooms_error(405, 'Invalid request method');
}
require_admin_profile($conn);

$data = rooms_json_body();
$name = trim((string) ($data['roomName'] ?? ''));
$key = strtolower(trim((string) ($data['roomKey'] ?? '')));
if ($key === '') {
    $key = slug_key_from_name($name);
}
$areaKey = strtolower(trim((string) ($data['areaKey'] ?? '')));
$type = strtolower(trim((string) ($data['roomType'] ?? 'generic')));
$icon = strtolower(trim((string) ($data['roomIcon'] ?? '')));
$sortOrder = (int) ($data['sortOrder'] ?? 100);
$enabled = !empty($data['enabled']) ? 1 : 0;

if (!validate_device_key($key)) {
    rooms_error(400, 'Enter a room name that can be converted into a key');
}

if ($name === '' || strlen($name) > 128) {
    rooms_error(400, 'Enter a room name');
}

if (!validate_device_key($areaKey)) {
    rooms_error(400, 'Select a valid area');
}

if (!preg_match('/^[a-z0-9_-]{1,32}$/', $type)) {
    rooms_error(400, 'Invalid room type');
}

if (!save_room($conn, [
    'area_key' => $areaKey,
    'room_key' => $key,
    'room_name' => $name,
    'room_type' => $type,
    'room_icon' => $icon,
    'sort_order' => $sortOrder,
    'enabled' => $enabled,
])) {
    rooms_error(500, 'Failed to save room');
}

echo json_encode(['success' => true, 'areas' => get_areas($conn), 'rooms' => get_rooms($conn)]);
?>
