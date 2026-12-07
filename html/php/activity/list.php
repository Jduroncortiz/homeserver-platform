<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db.php';

$limit = (int) ($_GET['limit'] ?? 50);
if ($limit < 1) {
    $limit = 50;
}
if ($limit > 200) {
    $limit = 200;
}

$type = strtoupper(trim((string) ($_GET['type'] ?? '')));
$allowedTypes = ['ALARM', 'GREENHOUSE', 'PRINTER', 'WOL', 'NOTIFICATION', 'SYSTEM', 'TADO'];

$where = '';
$params = [];
$types = '';
if ($type !== '' && in_array($type, $allowedTypes, true)) {
    $where = 'WHERE event_type = ?';
    $params[] = $type;
    $types .= 's';
}

$sql = "
    SELECT id, event_type, device, message, payload_json, active, created_at, acknowledged_at
    FROM event_log
    $where
    ORDER BY created_at DESC, id DESC
    LIMIT ?
";
$params[] = $limit;
$types .= 'i';

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to prepare activity query']);
    exit;
}

$stmt->bind_param($types, ...$params);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load activity']);
    exit;
}

$result = $stmt->get_result();
$events = [];
while ($row = $result->fetch_assoc()) {
    $payload = null;
    if (!empty($row['payload_json'])) {
        $decoded = json_decode($row['payload_json'], true);
        $payload = is_array($decoded) ? $decoded : null;
    }

    $events[] = [
        'id' => (int) $row['id'],
        'event_type' => $row['event_type'],
        'device' => $row['device'],
        'message' => $row['message'],
        'payload' => $payload,
        'active' => (int) $row['active'],
        'created_at' => $row['created_at'],
        'acknowledged_at' => $row['acknowledged_at'],
    ];
}
$stmt->close();

echo json_encode([
    'ok' => true,
    'events' => $events,
]);
?>
