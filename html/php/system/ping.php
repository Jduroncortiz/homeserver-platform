<?php
header('Content-Type: text/plain; charset=utf-8');
require_once 'service.php';

$target = $_GET['target'] ?? '';
$settings = get_system_settings($conn);
$device = validate_device_key($target) ? get_wol_device($conn, $target) : null;
$targets = [
    'nas' => $settings['nas_host'] ?? '',
    'server' => $settings['server_host'] ?? '',
];

if ($device && $device['host'] !== '') {
    $host = trim($device['host']);
} elseif (array_key_exists($target, $targets)) {
    $host = trim($targets[$target]);
} else {
    http_response_code(400);
    echo 'offline';
    exit;
}

if (!validate_host_or_ip($host)) {
    http_response_code(400);
    echo 'offline';
    exit;
}

$command = sprintf('ping -c 1 -W 1 %s >/dev/null 2>&1', escapeshellarg($host));
exec($command, $output, $code);

echo $code === 0 ? 'online' : 'offline';
