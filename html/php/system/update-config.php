<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}
require_admin_profile($conn);

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
    exit;
}

$serverPublicUrl = trim((string) ($data['serverPublicUrl'] ?? ''));
$surveillanceUrl = trim((string) ($data['surveillanceUrl'] ?? ''));
$wolDefaultBroadcast = trim((string) ($data['wolDefaultBroadcast'] ?? ''));
$wolDefaultPort = (int) ($data['wolDefaultPort'] ?? 9);

if (!validate_optional_url($serverPublicUrl)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Public URL must be a valid http or https URL']);
    exit;
}

if (!validate_optional_url($surveillanceUrl)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Surveillance URL must be a valid http or https URL']);
    exit;
}

if (!validate_optional_ipv4($wolDefaultBroadcast) || $wolDefaultBroadcast === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Default WOL broadcast must be a valid IPv4 address']);
    exit;
}

if (!validate_wol_port($wolDefaultPort)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Default WOL port must be between 1 and 65535']);
    exit;
}

$updates = [
    'server_public_url' => $serverPublicUrl,
    'surveillance_url' => $surveillanceUrl,
    'wol_default_broadcast' => $wolDefaultBroadcast,
    'wol_default_port' => (string) $wolDefaultPort,
];

foreach ($updates as $key => $value) {
    if (!save_system_config_value($conn, $key, $value)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save system settings']);
        exit;
    }
}

echo json_encode([
    'success' => true,
    'settings' => get_system_settings($conn),
]);
?>
