<?php
require_once 'service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function hs_fetch_json(string $path, int $timeoutSeconds = 3): array {
    $url = 'http://127.0.0.1' . $path;

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeoutSeconds,
            'header' => implode("\r\n", [
                'Accept: application/json',
                'Cache-Control: no-cache',
            ]),
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    $headers = $http_response_header ?? [];
    $status = 0;

    foreach ($headers as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $matches)) {
            $status = (int) $matches[1];
            break;
        }
    }

    if ($body === false) {
        return [
            'ok' => false,
            'status' => $status,
            'error' => 'request_failed',
            'data' => null,
        ];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        return [
            'ok' => false,
            'status' => $status,
            'error' => 'invalid_json',
            'data' => null,
        ];
    }

    return [
        'ok' => $status >= 200 && $status < 300,
        'status' => $status,
        'error' => null,
        'data' => $decoded,
    ];
}

function hs_data(array $response) {
    return $response['ok'] ? $response['data'] : null;
}

function hs_number_or_null($value): ?float {
    if ($value === null || $value === '') {
        return null;
    }

    return is_numeric($value) ? (float) $value : null;
}

function hs_int_or_null($value): ?int {
    if ($value === null || $value === '') {
        return null;
    }

    return is_numeric($value) ? (int) $value : null;
}

function hs_string_or_null($value): ?string {
    if ($value === null) {
        return null;
    }

    $value = trim((string) $value);
    return $value === '' ? null : $value;
}

$dashboard = hs_fetch_json('/php/system/dashboard-data.php');
$room = hs_fetch_json('/php/airco/get_room_temphum.php');
$airco = hs_fetch_json('/php/airco/get_airco_status.php');
$heater = hs_fetch_json('/php/heater/status.php');
$greenhouse = hs_fetch_json('/gh/php/get-dashboard-status.php');
$printer = hs_fetch_json('/php/printer/status.php');
$systemHealth = hs_fetch_json('/php/system/health.php');
$upcomingActions = hs_fetch_json('/php/system/upcoming-actions.php');
$activeAlarms = hs_fetch_json('/php/ap/get_active_alarms.php');
$alarmHistory = hs_fetch_json('/php/ap/get_alarm_history.php?limit=8');

$dashboardData = hs_data($dashboard) ?? [];
$roomData = hs_data($room);

$response = [
    'generated_at' => gmdate(DATE_ATOM),

    'climate' => [
        'source' => hs_string_or_null($dashboardData['source'] ?? null),
        'diagnostic_source' => hs_string_or_null($dashboardData['diagnosticSource'] ?? null),

        'inside' => [
            'temperature_c' => hs_number_or_null($dashboardData['tempInt'] ?? null),
            'humidity_percent' => hs_number_or_null($dashboardData['humInt'] ?? null),
            'temperature_timestamp' => hs_string_or_null($dashboardData['tempIntTimestamp'] ?? null),
            'humidity_timestamp' => hs_string_or_null($dashboardData['humIntTimestamp'] ?? null),
        ],

        'outside' => [
            'temperature_c' => hs_number_or_null($dashboardData['tempExt'] ?? null),
            'weather' => hs_string_or_null($dashboardData['weather'] ?? null),
            'solar_intensity' => hs_number_or_null($dashboardData['solarIntensity'] ?? ($dashboardData['intExt'] ?? null)),
            'temperature_timestamp' => hs_string_or_null($dashboardData['tempExtTimestamp'] ?? null),
            'weather_timestamp' => hs_string_or_null($dashboardData['weatherTimestamp'] ?? null),
        ],

        'room' => $roomData,

        'tado' => [
            'fresh_fetch' => !empty($dashboardData['tadoFreshFetch']),
            'cache_hit' => !empty($dashboardData['cacheHit']),
            'cache_age_seconds' => hs_int_or_null($dashboardData['cacheAgeSeconds'] ?? null),
            'cache_ttl_seconds' => hs_int_or_null($dashboardData['cacheTtlSeconds'] ?? null),
            'api_checked_at' => hs_string_or_null($dashboardData['tadoApiCheckedAt'] ?? null),
            'fetched_at' => hs_string_or_null($dashboardData['tadoFetchedAt'] ?? null),
            'home_id' => hs_string_or_null($dashboardData['resolvedHomeId'] ?? null),
            'zone_id' => hs_string_or_null($dashboardData['resolvedZoneId'] ?? null),
            'zone_name' => hs_string_or_null($dashboardData['resolvedZoneName'] ?? null),
        ],

        'history' => [
            'status' => hs_string_or_null($dashboardData['climateHistory'] ?? null),
        ],
    ],

    'airco' => hs_data($airco),
    'heater' => hs_data($heater),
    'greenhouse' => hs_data($greenhouse),
    'printer' => hs_data($printer),
    'system' => hs_data($systemHealth),
    'upcoming_actions' => hs_data($upcomingActions),

    'alarms' => [
        'active' => hs_data($activeAlarms),
        'history' => hs_data($alarmHistory),
    ],

    'sources' => [
        'dashboard_data' => [
            'ok' => $dashboard['ok'],
            'status' => $dashboard['status'],
            'error' => $dashboard['error'],
            'path' => '/php/system/dashboard-data.php',
        ],
        'room' => [
            'ok' => $room['ok'],
            'status' => $room['status'],
            'error' => $room['error'],
            'path' => '/php/airco/get_room_temphum.php',
        ],
        'airco' => [
            'ok' => $airco['ok'],
            'status' => $airco['status'],
            'error' => $airco['error'],
            'path' => '/php/airco/get_airco_status.php',
        ],
        'heater' => [
            'ok' => $heater['ok'],
            'status' => $heater['status'],
            'error' => $heater['error'],
            'path' => '/php/heater/status.php',
        ],
        'greenhouse' => [
            'ok' => $greenhouse['ok'],
            'status' => $greenhouse['status'],
            'error' => $greenhouse['error'],
            'path' => '/gh/php/get-dashboard-status.php',
        ],
        'printer' => [
            'ok' => $printer['ok'],
            'status' => $printer['status'],
            'error' => $printer['error'],
            'path' => '/php/printer/status.php',
        ],
        'system' => [
            'ok' => $systemHealth['ok'],
            'status' => $systemHealth['status'],
            'error' => $systemHealth['error'],
            'path' => '/php/system/health.php',
        ],
        'upcoming_actions' => [
            'ok' => $upcomingActions['ok'],
            'status' => $upcomingActions['status'],
            'error' => $upcomingActions['error'],
            'path' => '/php/system/upcoming-actions.php',
        ],
        'active_alarms' => [
            'ok' => $activeAlarms['ok'],
            'status' => $activeAlarms['status'],
            'error' => $activeAlarms['error'],
            'path' => '/php/ap/get_active_alarms.php',
        ],
        'alarm_history' => [
            'ok' => $alarmHistory['ok'],
            'status' => $alarmHistory['status'],
            'error' => $alarmHistory['error'],
            'path' => '/php/ap/get_alarm_history.php?limit=8',
        ],
    ],
];

echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>
