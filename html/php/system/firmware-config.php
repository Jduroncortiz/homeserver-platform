<?php
require_once 'service.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function request_origin(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function request_host_without_port(): string {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return preg_replace('/:\d+$/', '', $host);
}

function request_port(int $fallback): int {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (preg_match('/:(\d+)$/', $host, $match)) {
        return (int) $match[1];
    }
    return $fallback;
}

function firmware_connect_greenhouse(): ?mysqli {
    $host = getenv('GH_DB_HOST') ?: 'mariadb';
    $port = (int) (getenv('GH_DB_PORT') ?: 3306);
    $user = getenv('GH_DB_USER') ?: 'espuser';
    $password = getenv('GH_DB_PASSWORD') ?: 'changeme';
    $dbname = getenv('GH_DB_NAME') ?: 'greenhouse';

    $gh = @new mysqli($host, $user, $password, $dbname, $port);
    if ($gh->connect_error) {
        return null;
    }
    $gh->set_charset('utf8mb4');
    return $gh;
}

function firmware_greenhouse_config(): array {
    $defaults = [
        'available' => false,
        'sampleRateSeconds' => 30,
        'cropNames' => [1 => 'Set 1', 2 => 'Set 2'],
        'alarmThresholds' => [],
        'sensorHealthAlarm' => ['enabled' => false, 'timeoutSeconds' => 300],
    ];
    $gh = firmware_connect_greenhouse();
    if (!$gh) {
        return $defaults;
    }

    $defaults['available'] = true;
    $status = $gh->query('SELECT sample_rate, name1, name2 FROM current_status LIMIT 1');
    if ($status && ($row = $status->fetch_assoc())) {
        $defaults['sampleRateSeconds'] = max(1, (int) ($row['sample_rate'] ?? 30));
        $defaults['cropNames'] = [
            1 => trim((string) ($row['name1'] ?? '')) ?: 'Set 1',
            2 => trim((string) ($row['name2'] ?? '')) ?: 'Set 2',
        ];
    }

    $thresholds = $gh->query('SELECT crop, metric, bound, threshold_value, enabled FROM alarm_thresholds ORDER BY crop, metric, bound');
    if ($thresholds) {
        while ($row = $thresholds->fetch_assoc()) {
            $defaults['alarmThresholds'][] = [
                'crop' => (int) $row['crop'],
                'metric' => $row['metric'],
                'bound' => $row['bound'],
                'thresholdValue' => $row['threshold_value'] !== null ? (float) $row['threshold_value'] : null,
                'enabled' => (int) $row['enabled'] === 1,
            ];
        }
    }

    $sensorHealth = $gh->query('SELECT enabled, timeout_seconds FROM sensor_health_alarm_config WHERE id = 1 LIMIT 1');
    if ($sensorHealth && ($row = $sensorHealth->fetch_assoc())) {
        $defaults['sensorHealthAlarm'] = [
            'enabled' => (int) $row['enabled'] === 1,
            'timeoutSeconds' => max(30, (int) $row['timeout_seconds']),
        ];
    }

    $gh->close();
    return $defaults;
}

$settings = get_system_settings($conn);
$notifications = get_notification_settings($conn);
$origin = request_origin();
$wsScheme = str_starts_with($origin, 'https://') ? 'wss' : 'ws';
$host = preg_replace('/^https?:\/\//', '', $origin);

echo json_encode([
    'success' => true,
    'format' => 'homeserver-firmware-config',
    'formatVersion' => 1,
    'generatedAt' => date(DATE_ATOM),
    'site' => [
        'name' => $settings['setup_site_name'] ?? 'HomeServer',
        'setupCompleted' => ($settings['setup_completed'] ?? '0') === '1',
    ],
    'network' => [
        'wifiSsid' => $settings['wifi_ssid'] ?? '',
        'wifiSecurity' => $settings['wifi_security'] ?? 'wpa2',
        'wifiCountry' => $settings['wifi_country'] ?? 'BE',
        'webBaseUrl' => $origin,
        'websocketUrl' => $wsScheme . '://' . $host . '/ws',
        'firmwareHost' => request_host_without_port(),
        'firmwareHttpPort' => request_port(8080),
        'firmwareWebsocketPort' => (int) (getenv('WS_HOST_PORT') ?: 8081),
        'surveillanceUrl' => $settings['surveillance_url'] ?? '',
    ],
    'rooms' => get_rooms($conn),
    'roomDevices' => get_room_devices($conn),
    'greenhouse' => firmware_greenhouse_config(),
    'notifications' => [
        'telegramEnabled' => ($notifications['telegram_enabled'] ?? '0') === '1',
        'emailEnabled' => ($notifications['email_enabled'] ?? '0') === '1',
    ],
    'wolDevices' => array_map(static function (array $device): array {
        return [
            'deviceKey' => $device['deviceKey'],
            'displayName' => $device['displayName'],
            'host' => $device['host'],
            'broadcast' => $device['broadcast'],
            'port' => $device['port'],
            'enabled' => $device['enabled'],
        ];
    }, get_wol_devices($conn)),
    'secrets' => [
        'wifiPassword' => !empty($settings['wifi_password']) ? '__configured_on_server__' : '',
        'greenhouseIngestToken' => getenv('GH_INGEST_TOKEN') ? '__configured_on_server__' : '',
        'tadoClientId' => getenv('TADO_CLIENT_ID') ? '__configured_on_server__' : '',
    ],
]);
?>
