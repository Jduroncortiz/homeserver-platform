<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/tado-common.php';

$result = tado_run_script('diagnose.py', [], 30);
$error = $result['error'] ?? null;
$needsAuth = false;
$needsConfig = false;

if (!($result['ok'] ?? false)) {
    $needsAuth = is_string($error) && (
        stripos($error, 'tokens') !== false ||
        stripos($error, 'refresh_token') !== false ||
        stripos($error, 'device_flow_login') !== false ||
        stripos($error, 'Missing:') !== false ||
        stripos($error, 'Token refresh failed') !== false ||
        stripos($error, 'invalid_grant') !== false
    );
    $needsConfig = is_string($error) && stripos($error, 'CLIENT_ID') !== false;
}

$status = ($result['ok'] ?? false) ? 'connected' : ($needsAuth ? 'needs_auth' : ($needsConfig ? 'needs_config' : 'error'));
$message = ($result['ok'] ?? false)
    ? 'Live Tado API check succeeded.'
    : ($error ?: 'Live Tado API check failed.');

echo json_encode([
    'ok' => (bool) ($result['ok'] ?? false),
    'status' => $status,
    'message' => $message,
    'needsAuth' => $needsAuth,
    'needsConfig' => $needsConfig,
    'details' => $result,
], JSON_UNESCAPED_UNICODE);
?>
