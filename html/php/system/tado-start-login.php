<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/tado-common.php';
require_once __DIR__ . '/service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required']);
    exit;
}

require_admin_profile($conn);

$result = tado_run_script('start_device_login.py', [], 25);
if (!($result['ok'] ?? false)) {
    http_response_code(500);
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
?>
