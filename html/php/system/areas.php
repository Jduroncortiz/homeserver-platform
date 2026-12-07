<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

function slug_key_from_name(string $name): string {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9_-]+/', '_', $slug);
    $slug = trim((string) $slug, '_-');
    return $slug;
}

function areas_json_body(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function areas_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['success' => true, 'areas' => get_areas($conn)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    require_admin_profile($conn);
    $key = trim((string) ($_GET['key'] ?? ''));
    if (!validate_device_key($key)) {
        areas_error(400, 'Invalid area key');
    }

    if (!delete_area($conn, $key)) {
        areas_error(500, 'Failed to delete area. Remove or reassign its rooms first.');
    }

    echo json_encode(['success' => true, 'areas' => get_areas($conn), 'rooms' => get_rooms($conn)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    areas_error(405, 'Invalid request method');
}
require_admin_profile($conn);

$data = areas_json_body();
$name = trim((string) ($data['areaName'] ?? ''));
$key = strtolower(trim((string) ($data['areaKey'] ?? '')));
if ($key === '') {
    $key = slug_key_from_name($name);
}
$type = strtolower(trim((string) ($data['areaType'] ?? 'generic')));
$icon = strtolower(trim((string) ($data['areaIcon'] ?? '')));
$sortOrder = (int) ($data['sortOrder'] ?? 100);
$enabled = !empty($data['enabled']) ? 1 : 0;

if (!validate_device_key($key)) {
    areas_error(400, 'Enter an area name that can be converted into a key');
}

if ($name === '' || strlen($name) > 128) {
    areas_error(400, 'Enter an area name');
}

if (!preg_match('/^[a-z0-9_-]{1,32}$/', $type)) {
    areas_error(400, 'Invalid area type');
}

if (!save_area($conn, [
    'area_key' => $key,
    'area_name' => $name,
    'area_type' => $type,
    'area_icon' => $icon,
    'sort_order' => $sortOrder,
    'enabled' => $enabled,
])) {
    areas_error(500, 'Failed to save area');
}

echo json_encode(['success' => true, 'areas' => get_areas($conn), 'rooms' => get_rooms($conn)]);
?>
