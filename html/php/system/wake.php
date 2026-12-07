<?php
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/../activity/service.php';
require_once __DIR__ . '/service.php';

function log_wol_event(string $target, string $message, array $payload = []): void {
    activity_log_event(null, 'WOL', $target !== '' ? $target : 'infrastructure', $message, $payload);
}

$target = $_GET['target'] ?? '';

if (!validate_device_key($target)) {
    http_response_code(400);
    echo 'unknown target';
    exit;
}

$device = get_wol_device($conn, $target);
if (!$device || !$device['enabled']) {
    http_response_code(400);
    echo 'unknown target';
    exit;
}

$normalizedMac = normalize_mac_address((string) $device['macAddress']);
if (!$normalizedMac) {
    log_wol_event($target, 'Wake request failed: missing or invalid MAC address');
    http_response_code(500);
    echo 'missing or invalid mac';
    exit;
}

$settings = get_system_settings($conn);
$targetHost = (string) ($device['host'] ?? '');
$broadcast = (string) ($device['broadcast'] ?? '')
    ?: broadcast_from_host($targetHost)
    ?: (string) ($settings['wol_default_broadcast'] ?? '')
    ?: (getenv('WOL_BROADCAST') ?: '192.168.0.255');
$port = (int) (($device['port'] ?? 0) ?: ($settings['wol_default_port'] ?? 9) ?: (getenv('WOL_PORT') ?: 9));
$serviceUrl = rtrim(getenv('WOL_SERVICE_URL') ?: '', '/');

if (!validate_optional_ipv4($broadcast) || $broadcast === '' || !validate_wol_port($port)) {
    log_wol_event($target, 'Wake request failed: invalid WOL configuration', ['broadcast' => $broadcast, 'port' => $port]);
    http_response_code(500);
    echo 'invalid wol config';
    exit;
}

if ($serviceUrl !== '') {
    $url = $serviceUrl . '/wake/' . rawurlencode($target) . '?' . http_build_query([
        'mac' => $normalizedMac,
        'broadcast' => $broadcast,
        'port' => $port,
    ]);
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 3,
            'ignore_errors' => true,
        ],
    ]);
    $result = @file_get_contents($url, false, $context);
    $statusLine = $http_response_header[0] ?? '';
    if (preg_match('/\s2\d\d\s/', $statusLine)) {
        log_wol_event($target, 'Wake-on-LAN request sent through service', ['service' => $serviceUrl, 'broadcast' => $broadcast, 'port' => $port]);
        echo trim($result) ?: 'sent';
        exit;
    }

    error_log('[WOL] Service failed: ' . ($statusLine ?: 'no response') . ' ' . trim((string) $result));
}

$command = sprintf(
    'wakeonlan -i %s -p %d %s 2>&1',
    escapeshellarg($broadcast),
    $port,
    escapeshellarg($normalizedMac)
);

exec($command, $output, $code);
if ($code !== 0) {
    log_wol_event($target, 'Wake-on-LAN request failed', ['broadcast' => $broadcast, 'port' => $port, 'output' => implode("\n", $output)]);
    http_response_code(500);
    echo trim(implode("\n", $output)) ?: 'wake failed';
    exit;
}

log_wol_event($target, 'Wake-on-LAN magic packet sent', ['broadcast' => $broadcast, 'port' => $port]);
echo 'sent';
