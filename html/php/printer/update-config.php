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

$mode = trim((string) ($data['connectionMode'] ?? ''));
$server = trim((string) ($data['cupsServer'] ?? ''));
$queue = trim((string) ($data['queue'] ?? ''));
$tray = trim((string) ($data['defaultTray'] ?? 'main'));
$duplex = trim((string) ($data['defaultDuplex'] ?? 'single'));
$resolution = trim((string) ($data['defaultResolution'] ?? '600dpi'));
$density = trim((string) ($data['defaultDensity'] ?? '5'));

if (!in_array($mode, ['local_socket', 'network'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Choose a valid CUPS connection mode']);
    exit;
}

if ($mode === 'network' && !validate_cups_server($server)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid CUPS server host or host:port']);
    exit;
}

if ($queue !== '' && !validate_printer_queue($queue)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Printer queue names cannot contain spaces, /, or #']);
    exit;
}

if (!in_array($tray, ['main', 'mp'], true)
    || !in_array($duplex, ['single', 'double'], true)
    || !in_array($resolution, ['600dpi', '1200dpi'], true)
    || !preg_match('/^(?:[1-9]|10)$/', $density)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'One or more default printer options are invalid']);
    exit;
}

$updates = [
    'printer_connection_mode' => $mode,
    'printer_cups_server' => $mode === 'network' ? $server : '',
    'printer_queue' => $queue,
    'printer_default_tray' => $tray,
    'printer_default_duplex' => $duplex,
    'printer_default_resolution' => $resolution,
    'printer_default_density' => $density,
];

foreach ($updates as $key => $value) {
    if (!save_system_setting($conn, $key, $value)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save printer settings']);
        exit;
    }
}

echo json_encode([
    'success' => true,
    'settings' => get_printer_settings($conn),
]);
?>
