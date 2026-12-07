<?php
require_once __DIR__ . '/../db.php';
require_once 'service.php';
require_once __DIR__ . '/../activity/service.php';

$scope = strtolower(trim((string) ($_GET['scope'] ?? 'config')));
if (!in_array($scope, ['config', 'full'], true)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Invalid backup scope']);
    exit;
}
require_admin_profile($conn);

function backup_json_error(int $status, string $message): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function backup_connect_greenhouse(): mysqli {
    mysqli_report(MYSQLI_REPORT_OFF);
    $host = getenv('GH_DB_HOST') ?: 'mariadb';
    $port = (int) (getenv('GH_DB_PORT') ?: 3306);
    $user = getenv('GH_DB_USER') ?: 'espuser';
    $password = getenv('GH_DB_PASSWORD') ?: 'changeme';
    $dbname = getenv('GH_DB_NAME') ?: 'greenhouse';

    $gh = @new mysqli($host, $user, $password, $dbname, $port);
    if ($gh->connect_error) {
        backup_json_error(500, 'Unable to connect to greenhouse database');
    }
    $gh->set_charset('utf8mb4');
    return $gh;
}

function backup_table_exists(mysqli $db, string $table): bool {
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

function backup_export_table(mysqli $db, string $table, int $limit = 0): array {
    if (!backup_table_exists($db, $table)) {
        return ['exists' => false, 'rows' => []];
    }

    $quoted = '`' . str_replace('`', '``', $table) . '`';
    $sql = "SELECT * FROM $quoted";
    if ($limit > 0) {
        $sql .= ' ORDER BY 1 DESC LIMIT ' . $limit;
    }

    $result = $db->query($sql);
    if (!$result) {
        return ['exists' => true, 'error' => $db->error, 'rows' => []];
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();

    if ($limit > 0) {
        $rows = array_reverse($rows);
    }

    return ['exists' => true, 'rows' => $rows];
}

function backup_export_database(mysqli $db, array $tables, array $limits = []): array {
    $export = [];
    foreach ($tables as $table) {
        $export[$table] = backup_export_table($db, $table, $limits[$table] ?? 0);
    }
    return $export;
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

$homeFullTables = array_values(array_unique(array_merge($homeConfigTables, [
    'airco_temphum',
    'event_log',
    'notification_outbox',
])));
$greenhouseFullTables = array_values(array_unique(array_merge($greenhouseConfigTables, [
    'sensor_readings',
    'led_states',
])));

$homeTables = $scope === 'full' ? $homeFullTables : $homeConfigTables;
$greenhouseTables = $scope === 'full' ? $greenhouseFullTables : $greenhouseConfigTables;

$gh = backup_connect_greenhouse();
$generatedAt = date(DATE_ATOM);
$backup = [
    'format' => 'homeserver-backup',
    'formatVersion' => 1,
    'scope' => $scope,
    'generatedAt' => $generatedAt,
    'appVersion' => getenv('APP_VERSION') ?: 'v1.0.0',
    'timezone' => date_default_timezone_get(),
    'warning' => 'This backup may contain infrastructure addresses and notification credentials. Store it securely.',
    'databases' => [
        'home' => backup_export_database($conn, $homeTables),
        'greenhouse' => backup_export_database($gh, $greenhouseTables),
    ],
];
$gh->close();

$json = json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false) {
    backup_json_error(500, 'Unable to encode backup');
}

$backupDir = getenv('BACKUP_DIR') ?: '/var/lib/homeserver/backups';
if (!is_dir($backupDir) && !mkdir($backupDir, 0770, true) && !is_dir($backupDir)) {
    backup_json_error(500, 'Unable to create backup directory');
}
if (!is_writable($backupDir)) {
    backup_json_error(500, 'Backup directory is not writable');
}

$filename = sprintf('homeserver-%s-backup-%s.json', $scope, date('Ymd-His'));
$path = rtrim($backupDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
if (file_put_contents($path, $json) === false) {
    backup_json_error(500, 'Unable to write backup file');
}
@chmod($path, 0660);

activity_log_event($conn, 'SYSTEM', 'backup', ucfirst($scope) . ' backup generated', [
    'scope' => $scope,
    'file' => $filename,
    'bytes' => filesize($path) ?: strlen($json),
]);

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($json));
header('Cache-Control: no-store');
echo $json;
?>
