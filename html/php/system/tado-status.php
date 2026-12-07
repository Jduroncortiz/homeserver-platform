<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/tado-common.php';

$status = tado_run_script('diagnose.py', [], 8);
$error = $status['error'] ?? null;
$needsAuth = false;

if (!$status['ok']) {
    $needsAuth = is_string($error) && (
        stripos($error, 'tokens') !== false ||
        stripos($error, 'refresh_token') !== false ||
        stripos($error, 'device_flow_login') !== false ||
        stripos($error, 'Missing:') !== false
    );
}

echo json_encode([
    'ok' => (bool) ($status['ok'] ?? false),
    'status' => ($status['ok'] ?? false) ? 'connected' : ($needsAuth ? 'needs_auth' : 'error'),
    'message' => ($status['ok'] ?? false)
        ? 'Tado is connected and returning climate data.'
        : ($error ?: 'Tado is not returning climate data.'),
    'needsAuth' => $needsAuth,
    'details' => $status,
], JSON_UNESCAPED_UNICODE);
?>
