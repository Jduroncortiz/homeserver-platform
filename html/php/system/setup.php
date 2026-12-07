<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');

function setup_slug_key(string $name): string {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9_-]+/', '_', $slug);
    return trim((string) $slug, '_-');
}

function setup_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $settings = get_system_settings($conn);
    echo json_encode([
        'success' => true,
        'settings' => public_system_settings($settings),
        'areas' => get_areas($conn),
        'rooms' => get_rooms($conn),
        'roomDevices' => get_room_devices($conn),
        'wolDevices' => get_wol_devices($conn),
        'adminRequired' => admin_profile_count($conn) > 0,
        'adminCount' => admin_profile_count($conn),
        'currentAdmin' => current_admin_profile($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setup_error(405, 'Invalid request method');
}

$adminCount = admin_profile_count($conn);
if ($adminCount > 0) {
    require_admin_profile($conn);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    setup_error(400, 'Invalid JSON body');
}

$siteName = trim((string) ($data['siteName'] ?? 'HomeServer'));
$wifiSsid = trim((string) ($data['wifiSsid'] ?? ''));
$wifiPassword = (string) ($data['wifiPassword'] ?? '');
$wifiSecurity = strtolower(trim((string) ($data['wifiSecurity'] ?? 'wpa2')));
$wifiCountry = strtoupper(trim((string) ($data['wifiCountry'] ?? 'BE')));
$defaultBroadcast = trim((string) ($data['wolDefaultBroadcast'] ?? ''));
$defaultPort = (int) ($data['wolDefaultPort'] ?? 9);
$areas = is_array($data['areas'] ?? null) ? $data['areas'] : [];
$rooms = is_array($data['rooms'] ?? null) ? $data['rooms'] : [];
$adminProfile = is_array($data['adminProfile'] ?? null) ? $data['adminProfile'] : [];

if ($siteName === '' || strlen($siteName) > 128) {
    setup_error(400, 'Enter a site name');
}

if ($adminCount === 0) {
    $adminUsername = strtolower(trim((string) ($adminProfile['username'] ?? '')));
    $adminDisplayName = trim((string) ($adminProfile['displayName'] ?? ''));
    $adminPassword = (string) ($adminProfile['password'] ?? '');

    if (!validate_admin_username($adminUsername)) {
        setup_error(400, 'Create an admin username with at least 3 lowercase letters, numbers, dashes, or underscores');
    }
    if ($adminDisplayName === '' || strlen($adminDisplayName) > 128) {
        setup_error(400, 'Enter an admin display name');
    }
    if (strlen($adminPassword) < 10) {
        setup_error(400, 'Admin password must be at least 10 characters');
    }

    $createdAdmin = create_admin_profile($conn, $adminUsername, $adminDisplayName, $adminPassword);
    if (!$createdAdmin) {
        setup_error(500, 'Failed to create the first admin profile');
    }
    admin_login($conn, $createdAdmin);
}

if (!in_array($wifiSecurity, ['open', 'wpa2', 'wpa3'], true)) {
    setup_error(400, 'Select a valid WiFi security mode');
}

if ($wifiSecurity !== 'open' && $wifiPassword === '' && $adminCount === 0) {
    setup_error(400, 'Enter the WiFi password');
}

if (!preg_match('/^[A-Z]{2}$/', $wifiCountry)) {
    setup_error(400, 'Enter a two-letter WiFi country code');
}

if (!validate_optional_ipv4($defaultBroadcast)) {
    setup_error(400, 'Enter a valid default WOL broadcast address');
}

if (!validate_wol_port($defaultPort)) {
    setup_error(400, 'Enter a Wake-on-LAN port between 1 and 65535');
}

$updates = [
    'setup_completed' => !empty($data['setupCompleted']) ? '1' : '0',
    'setup_site_name' => $siteName,
    'wifi_ssid' => $wifiSsid,
    'wifi_security' => $wifiSecurity,
    'wifi_country' => $wifiCountry,
    'wol_default_broadcast' => $defaultBroadcast,
    'wol_default_port' => (string) $defaultPort,
];

if (array_key_exists('wifiPassword', $data)) {
    $updates['wifi_password'] = $wifiSecurity === 'open' ? '' : $wifiPassword;
}

foreach ($updates as $key => $value) {
    if (!save_system_config_value($conn, $key, $value)) {
        setup_error(500, 'Failed to save setup settings');
    }
}


foreach ($areas as $index => $area) {
    if (!is_array($area)) {
        continue;
    }
    $name = trim((string) ($area['areaName'] ?? ''));
    $key = strtolower(trim((string) ($area['areaKey'] ?? '')));
    if ($key === '') {
        $key = setup_slug_key($name);
    }
    $type = strtolower(trim((string) ($area['areaType'] ?? 'generic')));
    $icon = strtolower(trim((string) ($area['areaIcon'] ?? '')));
    if (!validate_device_key($key) || $name === '' || !preg_match('/^[a-z0-9_-]{1,32}$/', $type)) {
        setup_error(400, 'One or more areas are invalid');
    }
    if (!save_area($conn, [
        'area_key' => $key,
        'area_name' => $name,
        'area_type' => $type,
        'area_icon' => $icon,
        'sort_order' => (int) $index + 1,
        'enabled' => !empty($area['enabled']) ? 1 : 0,
    ])) {
        setup_error(500, 'Failed to save areas');
    }
}

foreach ($rooms as $index => $room) {
    if (!is_array($room)) {
        continue;
    }
    $name = trim((string) ($room['roomName'] ?? ''));
    $key = strtolower(trim((string) ($room['roomKey'] ?? '')));
    if ($key === '') {
        $key = setup_slug_key($name);
    }
    $areaKey = strtolower(trim((string) ($room['areaKey'] ?? '')));
    $type = strtolower(trim((string) ($room['roomType'] ?? 'generic')));
    $icon = strtolower(trim((string) ($room['roomIcon'] ?? '')));
    if (!validate_device_key($key) || !validate_device_key($areaKey) || $name === '' || !preg_match('/^[a-z0-9_-]{1,32}$/', $type)) {
        setup_error(400, 'One or more rooms are invalid');
    }
    if (!save_room($conn, [
        'area_key' => $areaKey,
        'room_key' => $key,
        'room_name' => $name,
        'room_type' => $type,
        'room_icon' => $icon,
        'sort_order' => (int) $index + 1,
        'enabled' => !empty($room['enabled']) ? 1 : 0,
    ])) {
        setup_error(500, 'Failed to save rooms');
    }
}

echo json_encode([
    'success' => true,
    'settings' => public_system_settings(get_system_settings($conn)),
    'areas' => get_areas($conn),
        'rooms' => get_rooms($conn),
    'roomDevices' => get_room_devices($conn),
    'wolDevices' => get_wol_devices($conn),
    'adminRequired' => admin_profile_count($conn) > 0,
    'adminCount' => admin_profile_count($conn),
    'currentAdmin' => current_admin_profile($conn),
]);
?>
