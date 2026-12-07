<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');


function slug_key_from_name(string $name): string {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9_-]+/', '_', $slug);
    $slug = trim((string) $slug, '_-');
    return $slug;
}

function read_json_body(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function respond_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true,
        'devices' => get_wol_devices($conn),
        'settings' => get_system_settings($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    require_admin_profile($conn);
    $key = trim((string) ($_GET['key'] ?? ''));
    if (!validate_device_key($key)) {
        respond_error(400, 'Invalid device key');
    }

    if (!delete_wol_device($conn, $key)) {
        respond_error(500, 'Failed to delete Wake-on-LAN device');
    }

    echo json_encode(['success' => true, 'devices' => get_wol_devices($conn)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_error(405, 'Invalid request method');
}
require_admin_profile($conn);

$data = read_json_body();
$key = strtolower(trim((string) ($data['deviceKey'] ?? '')));
$name = trim((string) ($data['displayName'] ?? ''));
$macInput = trim((string) ($data['macAddress'] ?? ''));
$host = trim((string) ($data['host'] ?? ''));
$broadcast = trim((string) ($data['broadcast'] ?? ''));
$port = (int) ($data['port'] ?? 9);
$enabled = !empty($data['enabled']) ? 1 : 0;
$sortOrder = (int) ($data['sortOrder'] ?? 100);

if (!validate_device_key($key)) {
    respond_error(400, 'Enter a device name that can be converted into a key');
}

if ($name === '' || strlen($name) > 128) {
    respond_error(400, 'Enter a device name');
}

$mac = $macInput === '' ? '' : normalize_mac_address($macInput);
if ($macInput !== '' && !$mac) {
    respond_error(400, 'Enter a valid MAC address');
}

if ($host !== '' && !validate_host_or_ip($host)) {
    respond_error(400, 'Enter a valid host or IP address');
}

if (!validate_optional_ipv4($broadcast)) {
    respond_error(400, 'Enter a valid IPv4 broadcast address');
}

if (!validate_wol_port($port)) {
    respond_error(400, 'Enter a Wake-on-LAN port between 1 and 65535');
}

$device = [
    'device_key' => $key,
    'display_name' => $name,
    'mac_address' => $mac ?: '',
    'host' => $host,
    'broadcast' => $broadcast,
    'port' => $port,
    'enabled' => $enabled,
    'sort_order' => $sortOrder,
];

if (!save_wol_device($conn, $device)) {
    respond_error(500, 'Failed to save Wake-on-LAN device');
}

echo json_encode(['success' => true, 'devices' => get_wol_devices($conn)]);
?>
