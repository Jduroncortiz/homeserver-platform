<?php
require_once 'service.php';
require_once __DIR__ . '/../activity/service.php';
header('Content-Type: application/json; charset=utf-8');

function import_error(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function import_connect_greenhouse(): mysqli {
    mysqli_report(MYSQLI_REPORT_OFF);
    $host = getenv('GH_DB_HOST') ?: 'mariadb';
    $port = (int) (getenv('GH_DB_PORT') ?: 3306);
    $user = getenv('GH_DB_USER') ?: 'espuser';
    $password = getenv('GH_DB_PASSWORD') ?: 'changeme';
    $dbname = getenv('GH_DB_NAME') ?: 'greenhouse';

    $gh = @new mysqli($host, $user, $password, $dbname, $port);
    if ($gh->connect_error) {
        import_error(500, 'Unable to connect to greenhouse database');
    }
    $gh->set_charset('utf8mb4');
    return $gh;
}

function import_table_exists(mysqli $db, string $table): bool {
    $stmt = $db->prepare('SELECT COUNT(*) AS count FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ((int) ($row['count'] ?? 0)) > 0;
}

function import_table_columns(mysqli $db, string $table): array {
    $quoted = '`' . str_replace('`', '``', $table) . '`';
    $result = $db->query("SHOW COLUMNS FROM $quoted");
    if (!$result) {
        return [];
    }

    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    $result->free();
    return $columns;
}

function import_rows(mysqli $db, string $table, array $rows): int {
    if (!$rows || !import_table_exists($db, $table)) {
        return 0;
    }

    $columns = import_table_columns($db, $table);
    if (!$columns) {
        return 0;
    }

    $imported = 0;
    $quotedTable = '`' . str_replace('`', '``', $table) . '`';
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $rowColumns = array_values(array_filter($columns, static fn($column) => array_key_exists($column, $row)));
        if (!$rowColumns) {
            continue;
        }

        $quotedColumns = implode(', ', array_map(static fn($column) => '`' . str_replace('`', '``', $column) . '`', $rowColumns));
        $placeholders = implode(', ', array_fill(0, count($rowColumns), '?'));
        $updates = implode(', ', array_map(static fn($column) => '`' . str_replace('`', '``', $column) . '` = VALUES(`' . str_replace('`', '``', $column) . '`)', $rowColumns));
        $stmt = $db->prepare("INSERT INTO $quotedTable ($quotedColumns) VALUES ($placeholders) ON DUPLICATE KEY UPDATE $updates");
        if (!$stmt) {
            continue;
        }

        $values = array_map(static fn($column) => $row[$column] === null ? null : (string) $row[$column], $rowColumns);
        $types = str_repeat('s', count($values));
        $refs = [];
        foreach ($values as $index => $value) {
            $refs[$index] = &$values[$index];
        }
        $stmt->bind_param($types, ...$refs);
        if ($stmt->execute()) {
            $imported++;
        }
        $stmt->close();
    }

    return $imported;
}

function import_home_room_devices(mysqli $db, array $rows, array $roomRows): int {
    if (!$rows || !import_table_exists($db, 'room_devices')) {
        return 0;
    }

    $roomKeyByOldId = [];
    foreach ($roomRows as $room) {
        if (is_array($room) && isset($room['id'], $room['room_key'])) {
            $roomKeyByOldId[(string) $room['id']] = (string) $room['room_key'];
        }
    }

    $lookup = $db->prepare('SELECT id FROM rooms WHERE room_key = ? LIMIT 1');
    $upsert = $db->prepare(
        'INSERT INTO room_devices (room_id, device_id, role, enabled)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)'
    );
    if (!$lookup || !$upsert) {
        return 0;
    }

    $imported = 0;
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $roomKey = $roomKeyByOldId[(string) ($row['room_id'] ?? '')] ?? '';
        $deviceId = (string) ($row['device_id'] ?? '');
        $role = (string) ($row['role'] ?? 'sensor');
        $enabled = (int) ($row['enabled'] ?? 1);
        if ($roomKey === '' || $deviceId === '' || $role === '') {
            continue;
        }

        $lookup->bind_param('s', $roomKey);
        $roomId = null;
        if ($lookup->execute()) {
            $result = $lookup->get_result();
            if ($room = $result->fetch_assoc()) {
                $roomId = (int) $room['id'];
            }
        }
        if (!$roomId) {
            continue;
        }

        $upsert->bind_param('issi', $roomId, $deviceId, $role, $enabled);
        if ($upsert->execute()) {
            $imported++;
        }
    }

    $lookup->close();
    $upsert->close();
    return $imported;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    import_error(405, 'Invalid request method');
}
require_admin_profile($conn);

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    import_error(400, 'Invalid backup JSON');
}

if (($payload['format'] ?? '') !== 'homeserver-backup') {
    import_error(400, 'Unsupported backup format');
}

$homeConfigTables = [
    'system_settings',
    'areas',
    'rooms',
    'room_devices',
    'home_rooms',
    'wol_devices',
    'admin_profiles',
    'remote_devices',
    'airco_status',
    'airco_schedule',
    'switch_schedule',
    'heater_status',
    'heater_schedule',
];
$greenhouseConfigTables = [
    'app_settings',
    'current_status',
    'controller_status',
    'led_schedule',
    'soil_calibration',
    'alarm_thresholds',
    'alarm_state',
];

$homeTables = $payload['databases']['home'] ?? null;
$greenhouseTables = $payload['databases']['greenhouse'] ?? null;
if (!is_array($homeTables) && !is_array($greenhouseTables)) {
    import_error(400, 'Backup does not contain importable configuration tables');
}
$homeTables = is_array($homeTables) ? $homeTables : [];
$greenhouseTables = is_array($greenhouseTables) ? $greenhouseTables : [];

$summary = ['home' => [], 'greenhouse' => []];
$conn->begin_transaction();
$conn->query('SET FOREIGN_KEY_CHECKS=0');
try {
    foreach ($homeConfigTables as $table) {
        if ($table === 'room_devices') {
            continue;
        }
        $rows = is_array($homeTables[$table]['rows'] ?? null) ? $homeTables[$table]['rows'] : [];
        $summary['home'][$table] = import_rows($conn, $table, $rows);
    }
    $summary['home']['room_devices'] = import_home_room_devices(
        $conn,
        is_array($homeTables['room_devices']['rows'] ?? null) ? $homeTables['room_devices']['rows'] : [],
        is_array($homeTables['rooms']['rows'] ?? null) ? $homeTables['rooms']['rows'] : []
    );
    $conn->query('SET FOREIGN_KEY_CHECKS=1');
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    $conn->query('SET FOREIGN_KEY_CHECKS=1');
    import_error(500, 'Failed to import home configuration');
}

if (is_array($greenhouseTables)) {
    $gh = import_connect_greenhouse();
    $gh->begin_transaction();
    try {
        foreach ($greenhouseConfigTables as $table) {
            $rows = is_array($greenhouseTables[$table]['rows'] ?? null) ? $greenhouseTables[$table]['rows'] : [];
            $summary['greenhouse'][$table] = import_rows($gh, $table, $rows);
        }
        $gh->commit();
    } catch (Throwable $error) {
        $gh->rollback();
        $gh->close();
        import_error(500, 'Failed to import greenhouse configuration');
    }
    $gh->close();
}

activity_log_event($conn, 'SYSTEM', 'backup-import', 'Configuration backup imported', [
    'formatVersion' => $payload['formatVersion'] ?? null,
    'generatedAt' => $payload['generatedAt'] ?? null,
    'summary' => $summary,
]);

echo json_encode([
    'success' => true,
    'summary' => $summary,
]);
?>
