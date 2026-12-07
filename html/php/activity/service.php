<?php
function activity_connection_from_env(): ?mysqli {
    mysqli_report(MYSQLI_REPORT_OFF);

    $host = getenv('AP_DB_HOST') ?: 'mariadb';
    $port = (int) (getenv('AP_DB_PORT') ?: 3306);
    $user = getenv('AP_DB_USER') ?: 'esp32airco';
    $password = getenv('AP_DB_PASSWORD') ?: 'changeme';
    $dbname = getenv('AP_DB_NAME') ?: 'home';

    $conn = @new mysqli($host, $user, $password, $dbname, $port);
    if ($conn->connect_error) {
        error_log('[Activity] Database connection failed: ' . $conn->connect_error);
        return null;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function activity_log_event(?mysqli $conn, string $eventType, string $device, string $message = '', array $payload = [], int $active = 0): void {
    $ownConnection = false;
    if (!$conn) {
        $conn = activity_connection_from_env();
        $ownConnection = true;
    }

    if (!$conn) {
        return;
    }

    $eventType = strtoupper(substr(trim($eventType), 0, 32));
    $device = strtolower(substr(trim($device), 0, 64));
    $message = substr(trim($message), 0, 255);
    $payloadJson = $payload ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
    $active = $active ? 1 : 0;

    if ($eventType === '' || $device === '') {
        return;
    }

    $stmt = $conn->prepare(
        'INSERT INTO event_log (event_type, device, message, payload_json, active, created_at) VALUES (?, ?, ?, ?, ?, NOW())'
    );
    if (!$stmt) {
        error_log('[Activity] Prepare failed: ' . $conn->error);
        return;
    }

    $stmt->bind_param('ssssi', $eventType, $device, $message, $payloadJson, $active);
    if (!$stmt->execute()) {
        error_log('[Activity] Insert failed: ' . $stmt->error);
    }
    $stmt->close();

    if ($ownConnection) {
        $conn->close();
    }
}
?>
