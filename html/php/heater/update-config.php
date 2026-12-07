<?php
require_once 'service.php';
require_once __DIR__ . '/../system/admin-guard.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}
require_homeserver_admin();

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
    exit;
}

$enabled = heater_bool($data['enabled'] ?? null);
$mode = strtoupper(trim((string) ($data['mode'] ?? '')));
$setpoint = isset($data['setpoint']) && is_numeric($data['setpoint']) ? (float) $data['setpoint'] : null;
$kp = isset($data['kp']) && is_numeric($data['kp']) ? (float) $data['kp'] : null;
$ki = isset($data['ki']) && is_numeric($data['ki']) ? (float) $data['ki'] : null;
$kd = isset($data['kd']) && is_numeric($data['kd']) ? (float) $data['kd'] : null;
$sampleIntervalSeconds = isset($data['sampleIntervalSeconds']) && is_numeric($data['sampleIntervalSeconds'])
    ? (int) $data['sampleIntervalSeconds']
    : null;

if ($enabled === null || !in_array($mode, ['AUTO', 'MANUAL'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid enabled state and mode']);
    exit;
}

if ($setpoint === null || $setpoint < 5 || $setpoint > 35) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Setpoint must be between 5 and 35 °C']);
    exit;
}

if ($kp === null || $ki === null || $kd === null || $kp < 0 || $ki < 0 || $kd < 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'PID values must be zero or greater']);
    exit;
}

if ($sampleIntervalSeconds === null || $sampleIntervalSeconds < 1 || $sampleIntervalSeconds > 3600) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Sample interval must be between 1 and 3600 seconds']);
    exit;
}

$stmt = $conn->prepare("
    UPDATE heater_status
    SET enabled = ?, mode = ?, setpoint = ?, kp = ?, ki = ?, kd = ?, sample_interval_seconds = ?
    WHERE id = 1
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to prepare update']);
    exit;
}

$enabledInt = $enabled ? 1 : 0;
$stmt->bind_param('isddddi', $enabledInt, $mode, $setpoint, $kp, $ki, $kd, $sampleIntervalSeconds);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save heater configuration']);
    exit;
}

echo json_encode([
    'success' => true,
    'status' => heater_payload($conn),
]);
?>
