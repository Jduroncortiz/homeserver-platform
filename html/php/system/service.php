<?php
require_once __DIR__ . '/../db.php';

function system_defaults(): array {
    return [
        'nas_host' => '192.0.2.41',
        'server_host' => '192.0.2.66',
        'server_public_url' => '',
        'setup_completed' => '0',
        'setup_site_name' => 'HomeServer',
        'wifi_ssid' => '',
        'wifi_password' => '',
        'wifi_security' => 'wpa2',
        'wifi_country' => 'BE',
        'wol_default_broadcast' => '192.168.0.255',
        'wol_default_port' => '9',
        'surveillance_url' => '',
        'dashboard_display_mode' => 'standard',
        'homestatus_night_enabled' => '1',
        'homestatus_night_start' => '00:00',
        'homestatus_night_end' => '08:00',
        'homestatus_night_opacity' => '0.78',
        'homestatus_night_brightness' => '0.55',
    ];
}

function notification_defaults(): array {
    return [
        'telegram_enabled' => '0',
        'telegram_bot_token' => '',
        'telegram_chat_id' => '',
        'email_enabled' => '0',
        'email_host' => '',
        'email_port' => '587',
        'email_secure' => '0',
        'email_username' => '',
        'email_password' => '',
        'email_from' => '',
        'email_to' => '',
    ];
}

function get_system_settings(mysqli $conn): array {
    $settings = system_defaults();
    $keys = array_keys($settings);
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $types = str_repeat('s', count($keys));

    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ($placeholders)");
    if (!$stmt) {
        return $settings;
    }

    $stmt->bind_param($types, ...$keys);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    $stmt->close();

    return $settings;
}

function save_system_config_value(mysqli $conn, string $key, string $value): bool {
    $stmt = $conn->prepare("
        INSERT INTO system_settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ss', $key, $value);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function get_notification_settings(mysqli $conn): array {
    $settings = notification_defaults();
    $keys = array_keys($settings);
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $types = str_repeat('s', count($keys));

    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ($placeholders)");
    if (!$stmt) {
        return $settings;
    }

    $stmt->bind_param($types, ...$keys);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    $stmt->close();

    return $settings;
}

function validate_host_or_ip(string $value): bool {
    return $value !== '' && preg_match('/^[A-Za-z0-9.-]+$/', $value) === 1;
}

function validate_optional_url(string $value): bool {
    if ($value === '') {
        return true;
    }

    return filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true);
}

function validate_optional_email(string $value): bool {
    return $value === '' || filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function allowed_room_icons(): array {
    return ['home', 'apartment', 'greenhouse', 'server', 'devices', 'printer', 'bed', 'car', 'table', 'computer', 'garage', 'light', 'thermometer', 'fan', 'plug', 'wifi', 'leaf'];
}

function default_room_icon(string $roomType, string $roomKey = ''): string {
    if ($roomKey === 'apartment') {
        return 'apartment';
    }
    if ($roomKey === 'greenhouse' || $roomType === 'greenhouse') {
        return 'greenhouse';
    }
    if ($roomType === 'living_space') {
        return 'apartment';
    }
    if ($roomType === 'utility') {
        return 'server';
    }
    return 'home';
}

function normalize_room_icon(string $icon, string $roomType, string $roomKey = ''): string {
    $icon = strtolower(trim($icon));
    return in_array($icon, allowed_room_icons(), true) ? $icon : default_room_icon($roomType, $roomKey);
}

function room_display_order(int $sortOrder): int {
    if ($sortOrder > 0 && $sortOrder % 10 === 0) {
        return (int) ($sortOrder / 10);
    }
    return max(1, $sortOrder);
}

function room_storage_order(int $displayOrder): int {
    return max(1, $displayOrder) * 10;
}

function public_system_settings(array $settings): array {
    $public = $settings;
    $public['wifi_password_configured'] = !empty($settings['wifi_password']) ? '1' : '0';
    unset($public['wifi_password']);
    return $public;
}

function normalize_mac_address(string $mac): ?string {
    $hex = preg_replace('/[^0-9a-fA-F]/', '', $mac);
    if (!preg_match('/^[0-9a-fA-F]{12}$/', $hex)) {
        return null;
    }

    return implode(':', str_split(strtolower($hex), 2));
}

function validate_device_key(string $value): bool {
    return preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $value) === 1;
}

function validate_admin_username(string $value): bool {
    return preg_match('/^[a-z0-9][a-z0-9_-]{2,63}$/', $value) === 1;
}

function validate_optional_ipv4(string $value): bool {
    return $value === '' || filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
}

function validate_wol_port(int $port): bool {
    return $port >= 1 && $port <= 65535;
}

function broadcast_from_host(string $host): ?string {
    if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return null;
    }

    $parts = explode('.', $host);
    $first = (int) $parts[0];
    $second = (int) $parts[1];
    $isPrivate = $first === 10
        || ($first === 172 && $second >= 16 && $second <= 31)
        || ($first === 192 && $second === 168);

    if (!$isPrivate) {
        return null;
    }

    return sprintf('%d.%d.%d.255', $parts[0], $parts[1], $parts[2]);
}

function wol_env_defaults(): array {
    return [
        'nas' => getenv('WOL_NAS_MAC') ?: '',
        'server' => getenv('WOL_SERVER_MAC') ?: '',
    ];
}

function row_to_wol_device(array $row): array {
    return [
        'id' => (int) $row['id'],
        'deviceKey' => $row['device_key'],
        'displayName' => $row['display_name'],
        'macAddress' => $row['mac_address'],
        'host' => $row['host'],
        'broadcast' => $row['broadcast'],
        'port' => (int) $row['port'],
        'enabled' => (int) $row['enabled'] === 1,
        'sortOrder' => (int) $row['sort_order'],
    ];
}

function get_wol_devices(mysqli $conn): array {
    $devices = [];
    $envMacs = wol_env_defaults();
    $result = $conn->query("
        SELECT id, device_key, display_name, mac_address, host, broadcast, port, enabled, sort_order
        FROM wol_devices
        ORDER BY sort_order ASC, display_name ASC, id ASC
    ");
    if (!$result) {
        return $devices;
    }

    while ($row = $result->fetch_assoc()) {
        if ($row['mac_address'] === '' && isset($envMacs[$row['device_key']]) && $envMacs[$row['device_key']] !== '') {
            $row['mac_address'] = normalize_mac_address($envMacs[$row['device_key']]) ?? '';
        }
        $devices[] = row_to_wol_device($row);
    }

    return $devices;
}

function get_wol_device(mysqli $conn, string $key): ?array {
    $stmt = $conn->prepare("
        SELECT id, device_key, display_name, mac_address, host, broadcast, port, enabled, sort_order
        FROM wol_devices
        WHERE device_key = ?
        LIMIT 1
    ");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $key);
    $device = null;
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $envMacs = wol_env_defaults();
            if ($row['mac_address'] === '' && isset($envMacs[$row['device_key']]) && $envMacs[$row['device_key']] !== '') {
                $row['mac_address'] = normalize_mac_address($envMacs[$row['device_key']]) ?? '';
            }
            $device = row_to_wol_device($row);
        }
    }
    $stmt->close();

    return $device;
}

function save_wol_device(mysqli $conn, array $device): bool {
    $stmt = $conn->prepare("
        INSERT INTO wol_devices (device_key, display_name, mac_address, host, broadcast, port, enabled, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
          display_name = VALUES(display_name),
          mac_address = VALUES(mac_address),
          host = VALUES(host),
          broadcast = VALUES(broadcast),
          port = VALUES(port),
          enabled = VALUES(enabled),
          sort_order = VALUES(sort_order)
    ");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param(
        'sssssiii',
        $device['device_key'],
        $device['display_name'],
        $device['mac_address'],
        $device['host'],
        $device['broadcast'],
        $device['port'],
        $device['enabled'],
        $device['sort_order']
    );
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function delete_wol_device(mysqli $conn, string $key): bool {
    $stmt = $conn->prepare("DELETE FROM wol_devices WHERE device_key = ?");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $key);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}



function table_exists(mysqli $conn, string $tableName): bool {
    $safe = $conn->real_escape_string($tableName);
    $result = $conn->query("SHOW TABLES LIKE '$safe'");
    return $result && $result->num_rows > 0;
}

function column_exists(mysqli $conn, string $tableName, string $columnName): bool {
    $table = $conn->real_escape_string($tableName);
    $column = $conn->real_escape_string($columnName);
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result && $result->num_rows > 0;
}

function areas_table_exists(mysqli $conn): bool {
    return table_exists($conn, 'areas');
}

function home_rooms_table_exists(mysqli $conn): bool {
    return table_exists($conn, 'home_rooms');
}

function row_to_area(array $row): array {
    return [
        'id' => (int) $row['id'],
        'areaKey' => $row['area_key'],
        'areaName' => $row['area_name'],
        'areaType' => $row['area_type'],
        'areaIcon' => normalize_room_icon((string) ($row['area_icon'] ?? ''), $row['area_type'], $row['area_key']),
        'sortOrder' => room_display_order((int) $row['sort_order']),
        'enabled' => (int) $row['enabled'] === 1,
    ];
}

function get_areas(mysqli $conn): array {
    $areas = [];
    if (!areas_table_exists($conn)) {
        return $areas;
    }

    $result = $conn->query("\n        SELECT id, area_key, area_name, area_type, area_icon, sort_order, enabled\n        FROM areas\n        ORDER BY sort_order ASC, area_name ASC, id ASC\n    ");
    if (!$result) {
        return $areas;
    }

    while ($row = $result->fetch_assoc()) {
        $areas[] = row_to_area($row);
    }

    return $areas;
}

function get_area_by_key(mysqli $conn, string $key): ?array {
    if (!areas_table_exists($conn)) {
        return null;
    }
    $stmt = $conn->prepare("\n        SELECT id, area_key, area_name, area_type, area_icon, sort_order, enabled\n        FROM areas\n        WHERE area_key = ?\n        LIMIT 1\n    ");
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('s', $key);
    $area = null;
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $area = row_to_area($row);
        }
    }
    $stmt->close();
    return $area;
}

function save_area(mysqli $conn, array $area): bool {
    if (!areas_table_exists($conn)) {
        return false;
    }
    $stmt = $conn->prepare("\n        INSERT INTO areas (area_key, area_name, area_type, area_icon, sort_order, enabled)\n        VALUES (?, ?, ?, ?, ?, ?)\n        ON DUPLICATE KEY UPDATE\n          area_name = VALUES(area_name),\n          area_type = VALUES(area_type),\n          area_icon = VALUES(area_icon),\n          sort_order = VALUES(sort_order),\n          enabled = VALUES(enabled)\n    ");
    if (!$stmt) {
        return false;
    }
    $storageOrder = room_storage_order((int) $area['sort_order']);
    $icon = normalize_room_icon((string) ($area['area_icon'] ?? ''), $area['area_type'], $area['area_key']);
    $stmt->bind_param('ssssii', $area['area_key'], $area['area_name'], $area['area_type'], $icon, $storageOrder, $area['enabled']);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function delete_area(mysqli $conn, string $key): bool {
    if (!areas_table_exists($conn)) {
        return false;
    }

    if (column_exists($conn, 'rooms', 'area_id')) {
        $check = $conn->prepare("
            SELECT COUNT(*) AS count
            FROM rooms r
            INNER JOIN areas a ON a.id = r.area_id
            WHERE a.area_key = ? AND r.enabled = 1
        " );
        if (!$check) {
            return false;
        }
        $check->bind_param('s', $key);
        $hasRooms = true;
        if ($check->execute()) {
            $row = $check->get_result()->fetch_assoc();
            $hasRooms = ((int) ($row['count'] ?? 0)) > 0;
        }
        $check->close();
        if ($hasRooms) {
            return false;
        }
    }

    $stmt = $conn->prepare("DELETE FROM areas WHERE area_key = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $key);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function sync_home_room_from_runtime_room(mysqli $conn, string $roomKey, string $roomName, int $displayOrder, int $enabled, ?int $areaId = null): void {
    if ($roomKey === 'holding_area' || !home_rooms_table_exists($conn)) {
        return;
    }

    $hasArea = column_exists($conn, 'home_rooms', 'area_id');
    if ($hasArea) {
        $stmt = $conn->prepare("\n            INSERT INTO home_rooms (area_id, room_key, room_name, display_order, active)\n            VALUES (?, ?, ?, ?, ?)\n            ON DUPLICATE KEY UPDATE\n              area_id = VALUES(area_id),\n              room_name = VALUES(room_name),\n              display_order = VALUES(display_order),\n              active = VALUES(active)\n        ");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('issii', $areaId, $roomKey, $roomName, $displayOrder, $enabled);
    } else {
        $stmt = $conn->prepare("\n            INSERT INTO home_rooms (room_key, room_name, display_order, active)\n            VALUES (?, ?, ?, ?)\n            ON DUPLICATE KEY UPDATE\n              room_name = VALUES(room_name),\n              display_order = VALUES(display_order),\n              active = VALUES(active)\n        ");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('ssii', $roomKey, $roomName, $displayOrder, $enabled);
    }

    $stmt->execute();
    $stmt->close();
}

function deactivate_home_room_for_runtime_room(mysqli $conn, string $roomKey): void {
    if ($roomKey === 'holding_area' || !home_rooms_table_exists($conn)) {
        return;
    }
    $stmt = $conn->prepare('UPDATE home_rooms SET active = 0 WHERE room_key = ?');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('s', $roomKey);
    $stmt->execute();
    $stmt->close();
}

function get_rooms(mysqli $conn): array {
    $rooms = [];
    $hasAreas = areas_table_exists($conn) && column_exists($conn, 'rooms', 'area_id');

    if ($hasAreas) {
        $result = $conn->query("\n            SELECT\n              r.id, r.room_key, r.room_name, r.room_type, r.room_icon, r.sort_order, r.enabled,\n              a.id AS area_id, a.area_key, a.area_name\n            FROM rooms r\n            INNER JOIN areas a ON a.id = r.area_id\n            ORDER BY a.sort_order ASC, r.sort_order ASC, r.room_name ASC, r.id ASC\n        ");
    } else {
        $result = $conn->query("\n            SELECT id, room_key, room_name, room_type, room_icon, sort_order, enabled,\n                   NULL AS area_id, NULL AS area_key, NULL AS area_name\n            FROM rooms\n            WHERE room_key NOT IN ('apartment', 'greenhouse', 'holding_area')\n            ORDER BY sort_order ASC, room_name ASC, id ASC\n        ");
    }

    if (!$result) {
        return $rooms;
    }

    while ($row = $result->fetch_assoc()) {
        $rooms[] = [
            'id' => (int) $row['id'],
            'roomKey' => $row['room_key'],
            'roomName' => $row['room_name'],
            'roomType' => $row['room_type'],
            'roomIcon' => normalize_room_icon((string) ($row['room_icon'] ?? ''), $row['room_type'], $row['room_key']),
            'sortOrder' => room_display_order((int) $row['sort_order']),
            'enabled' => (int) $row['enabled'] === 1,
            'areaId' => $row['area_id'] === null ? null : (int) $row['area_id'],
            'areaKey' => $row['area_key'],
            'areaName' => $row['area_name'],
        ];
    }

    return $rooms;
}

function save_room(mysqli $conn, array $room): bool {
    $hasAreas = areas_table_exists($conn) && column_exists($conn, 'rooms', 'area_id');
    $areaId = null;
    if ($hasAreas) {
        $areaKey = strtolower(trim((string) ($room['area_key'] ?? '')));
        if ($areaKey === '') {
            return false;
        }
        $areaStmt = $conn->prepare("SELECT id FROM areas WHERE area_key = ? AND enabled = 1 LIMIT 1");
        if (!$areaStmt) {
            return false;
        }
        $areaStmt->bind_param('s', $areaKey);
        if ($areaStmt->execute()) {
            $areaResult = $areaStmt->get_result();
            if ($row = $areaResult->fetch_assoc()) {
                $areaId = (int) $row['id'];
            }
        }
        $areaStmt->close();
        if (!$areaId) {
            return false;
        }

        $stmt = $conn->prepare("\n            INSERT INTO rooms (area_id, room_key, room_name, room_type, room_icon, sort_order, enabled)\n            VALUES (?, ?, ?, ?, ?, ?, ?)\n            ON DUPLICATE KEY UPDATE\n              area_id = VALUES(area_id),\n              room_name = VALUES(room_name),\n              room_type = VALUES(room_type),\n              room_icon = VALUES(room_icon),\n              sort_order = VALUES(sort_order),\n              enabled = VALUES(enabled)\n        ");
        if (!$stmt) {
            return false;
        }
        $storageOrder = room_storage_order((int) $room['sort_order']);
        $icon = normalize_room_icon((string) ($room['room_icon'] ?? ''), $room['room_type'], $room['room_key']);
        $stmt->bind_param('issssii', $areaId, $room['room_key'], $room['room_name'], $room['room_type'], $icon, $storageOrder, $room['enabled']);
    } else {
        $stmt = $conn->prepare("\n            INSERT INTO rooms (room_key, room_name, room_type, room_icon, sort_order, enabled)\n            VALUES (?, ?, ?, ?, ?, ?)\n            ON DUPLICATE KEY UPDATE\n              room_name = VALUES(room_name),\n              room_type = VALUES(room_type),\n              room_icon = VALUES(room_icon),\n              sort_order = VALUES(sort_order),\n              enabled = VALUES(enabled)\n        ");
        if (!$stmt) {
            return false;
        }
        $storageOrder = room_storage_order((int) $room['sort_order']);
        $icon = normalize_room_icon((string) ($room['room_icon'] ?? ''), $room['room_type'], $room['room_key']);
        $stmt->bind_param('ssssii', $room['room_key'], $room['room_name'], $room['room_type'], $icon, $storageOrder, $room['enabled']);
    }

    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        sync_home_room_from_runtime_room(
            $conn,
            (string) $room['room_key'],
            (string) $room['room_name'],
            room_display_order($storageOrder),
            (int) $room['enabled'],
            $areaId
        );
    }

    return $ok;
}

function delete_room(mysqli $conn, string $key): bool {
    $stmt = $conn->prepare("DELETE FROM rooms WHERE room_key = ?");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $key);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        deactivate_home_room_for_runtime_room($conn, $key);
    }

    return $ok;
}

function get_room_devices(mysqli $conn): array {
    $devices = [];
    $hasAreas = areas_table_exists($conn) && column_exists($conn, 'rooms', 'area_id');
    $sql = $hasAreas
        ? "\n            SELECT rd.id, r.room_key, r.room_name, a.area_key, a.area_name, rd.device_id, rd.role, rd.enabled\n            FROM room_devices rd\n            INNER JOIN rooms r ON r.id = rd.room_id\n            LEFT JOIN areas a ON a.id = r.area_id\n            ORDER BY a.sort_order ASC, r.sort_order ASC, r.room_name ASC, rd.role ASC, rd.device_id ASC\n        "
        : "\n            SELECT rd.id, r.room_key, r.room_name, NULL AS area_key, NULL AS area_name, rd.device_id, rd.role, rd.enabled\n            FROM room_devices rd\n            INNER JOIN rooms r ON r.id = rd.room_id\n            ORDER BY r.sort_order ASC, r.room_name ASC, rd.role ASC, rd.device_id ASC\n        ";

    $result = $conn->query($sql);
    if (!$result) {
        return $devices;
    }

    while ($row = $result->fetch_assoc()) {
        $devices[] = [
            'id' => (int) $row['id'],
            'roomKey' => $row['room_key'],
            'roomName' => $row['room_name'],
            'areaKey' => $row['area_key'],
            'areaName' => $row['area_name'],
            'deviceId' => $row['device_id'],
            'role' => $row['role'],
            'enabled' => (int) $row['enabled'] === 1,
        ];
    }

    return $devices;
}

function save_room_device(mysqli $conn, array $device): bool {
    $roomStmt = $conn->prepare("SELECT id FROM rooms WHERE room_key = ? LIMIT 1");
    if (!$roomStmt) {
        return false;
    }

    $roomStmt->bind_param('s', $device['room_key']);
    $roomId = null;
    if ($roomStmt->execute()) {
        $result = $roomStmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $roomId = (int) $row['id'];
        }
    }
    $roomStmt->close();
    if (!$roomId) {
        return false;
    }

    $stmt = $conn->prepare("\n        INSERT INTO room_devices (room_id, device_id, role, enabled)\n        VALUES (?, ?, ?, ?)\n        ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)\n    ");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('issi', $roomId, $device['device_id'], $device['role'], $device['enabled']);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function delete_room_device(mysqli $conn, int $id): bool {
    $stmt = $conn->prepare("DELETE FROM room_devices WHERE id = ?");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function admin_session_start(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function admin_profile_count(mysqli $conn): int {
    $result = $conn->query("SELECT COUNT(*) AS count FROM admin_profiles WHERE enabled = 1");
    if (!$result || !($row = $result->fetch_assoc())) {
        return 0;
    }

    return (int) ($row['count'] ?? 0);
}

function row_to_admin_profile(array $row): array {
    return [
        'id' => (int) $row['id'],
        'username' => $row['username'],
        'displayName' => $row['display_name'],
        'enabled' => (int) $row['enabled'] === 1,
        'lastLoginAt' => $row['last_login_at'],
        'createdAt' => $row['created_at'],
    ];
}

function get_admin_profiles(mysqli $conn): array {
    $profiles = [];
    $result = $conn->query("
        SELECT id, username, display_name, enabled, last_login_at, created_at
        FROM admin_profiles
        ORDER BY enabled DESC, display_name ASC, username ASC
    ");
    if (!$result) {
        return $profiles;
    }

    while ($row = $result->fetch_assoc()) {
        $profiles[] = row_to_admin_profile($row);
    }

    return $profiles;
}

function get_admin_profile_by_id(mysqli $conn, int $id): ?array {
    $stmt = $conn->prepare("
        SELECT id, username, display_name, enabled, last_login_at, created_at
        FROM admin_profiles
        WHERE id = ?
        LIMIT 1
    ");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $profile = null;
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $profile = row_to_admin_profile($row);
        }
    }
    $stmt->close();

    return $profile;
}

function current_admin_profile(mysqli $conn): ?array {
    admin_session_start();
    $id = (int) ($_SESSION['admin_profile_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }

    $profile = get_admin_profile_by_id($conn, $id);
    if (!$profile || !$profile['enabled']) {
        unset($_SESSION['admin_profile_id']);
        return null;
    }

    return $profile;
}

function require_admin_profile(mysqli $conn): array {
    $profile = current_admin_profile($conn);
    if ($profile) {
        return $profile;
    }

    // Backward-compatible upgrade path: existing installations may not have
    // created an admin profile yet. Keep configuration writable until the first
    // admin is added from /setup/ or /system/, then enforce login normally.
    if (admin_profile_count($conn) === 0) {
        return [
            'id' => 0,
            'username' => 'legacy-upgrade',
            'displayName' => 'Legacy upgrade mode',
            'enabled' => true,
            'lastLoginAt' => null,
            'createdAt' => null,
        ];
    }

    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Admin login required']);
    exit;
}

function create_admin_profile(mysqli $conn, string $username, string $displayName, string $password): ?array {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if (!$hash) {
        return null;
    }

    $stmt = $conn->prepare("
        INSERT INTO admin_profiles (username, display_name, password_hash)
        VALUES (?, ?, ?)
    ");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('sss', $username, $displayName, $hash);
    $ok = $stmt->execute();
    $id = $ok ? (int) $conn->insert_id : 0;
    $stmt->close();

    return $id > 0 ? get_admin_profile_by_id($conn, $id) : null;
}

function update_admin_profile(mysqli $conn, int $id, string $displayName, bool $enabled, string $password = ''): bool {
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (!$hash) {
            return false;
        }
        $stmt = $conn->prepare("
            UPDATE admin_profiles
            SET display_name = ?, enabled = ?, password_hash = ?
            WHERE id = ?
        ");
        if (!$stmt) {
            return false;
        }
        $enabledInt = $enabled ? 1 : 0;
        $stmt->bind_param('sisi', $displayName, $enabledInt, $hash, $id);
    } else {
        $stmt = $conn->prepare("
            UPDATE admin_profiles
            SET display_name = ?, enabled = ?
            WHERE id = ?
        ");
        if (!$stmt) {
            return false;
        }
        $enabledInt = $enabled ? 1 : 0;
        $stmt->bind_param('sii', $displayName, $enabledInt, $id);
    }

    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function authenticate_admin_profile(mysqli $conn, string $username, string $password): ?array {
    $stmt = $conn->prepare("
        SELECT id, username, display_name, password_hash, enabled, last_login_at, created_at
        FROM admin_profiles
        WHERE username = ?
        LIMIT 1
    ");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $username);
    $profile = null;
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if ((int) $row['enabled'] === 1 && password_verify($password, $row['password_hash'])) {
                $profile = row_to_admin_profile($row);
            }
        }
    }
    $stmt->close();

    if ($profile) {
        $update = $conn->prepare("UPDATE admin_profiles SET last_login_at = NOW() WHERE id = ?");
        if ($update) {
            $update->bind_param('i', $profile['id']);
            $update->execute();
            $update->close();
        }
    }

    return $profile;
}

function admin_login(mysqli $conn, array $profile): void {
    admin_session_start();
    session_regenerate_id(true);
    $_SESSION['admin_profile_id'] = (int) $profile['id'];
}

function admin_logout(): void {
    admin_session_start();
    unset($_SESSION['admin_profile_id']);
    session_regenerate_id(true);
}
?>
