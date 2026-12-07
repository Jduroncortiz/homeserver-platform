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

$enabled = !empty($data['enabled']) ? '1' : '0';
$start = trim((string) ($data['start'] ?? ''));
$end = trim((string) ($data['end'] ?? ''));
$opacity = trim((string) ($data['opacity'] ?? ''));
$brightness = trim((string) ($data['brightness'] ?? ''));

if (!preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $start) || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $end)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Use HH:MM format for start and end times']);
    exit;
}

if (!is_numeric($opacity) || !is_numeric($brightness)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Opacity and brightness must be numbers between 0 and 1']);
    exit;
}

$opacityValue = (float) $opacity;
$brightnessValue = (float) $brightness;
if ($opacityValue < 0 || $opacityValue > 1 || $brightnessValue < 0 || $brightnessValue > 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Opacity and brightness must be between 0 and 1']);
    exit;
}

$updates = [
    'homestatus_night_enabled' => $enabled,
    'homestatus_night_start' => $start,
    'homestatus_night_end' => $end,
    'homestatus_night_opacity' => rtrim(rtrim(number_format($opacityValue, 2, '.', ''), '0'), '.'),
    'homestatus_night_brightness' => rtrim(rtrim(number_format($brightnessValue, 2, '.', ''), '0'), '.'),
];

foreach ($updates as $key => $value) {
    if (!save_system_config_value($conn, $key, $value)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save HomeStatus settings']);
        exit;
    }
}

echo json_encode([
    'success' => true,
    'settings' => get_system_settings($conn),
]);
?>
