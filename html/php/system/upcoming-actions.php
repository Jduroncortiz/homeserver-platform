<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
date_default_timezone_set('Europe/Brussels');
mysqli_report(MYSQLI_REPORT_OFF);

function connect_db(string $prefix, string $defaultUser, string $defaultDb): ?mysqli {
    $host = getenv("{$prefix}_DB_HOST") ?: 'mariadb';
    $port = (int) (getenv("{$prefix}_DB_PORT") ?: 3306);
    $user = getenv("{$prefix}_DB_USER") ?: $defaultUser;
    $password = getenv("{$prefix}_DB_PASSWORD") ?: 'changeme';
    $dbname = getenv("{$prefix}_DB_NAME") ?: $defaultDb;

    $conn = @new mysqli($host, $user, $password, $dbname, $port);
    if ($conn->connect_error) {
        error_log("[Upcoming actions] {$defaultDb} DB unavailable: " . $conn->connect_error);
        return null;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function add_action(array &$actions, string $section, string $title, ?string $detail, string $startsAt): void {
    $actions[] = [
        'section' => $section,
        'title' => $title,
        'detail' => $detail,
        'startsAt' => $startsAt,
        'time' => date('H:i', strtotime($startsAt)),
    ];
}

function normalise_action(string $action): string {
    return trim(ucfirst(str_replace('_', ' ', strtolower($action))));
}

function room_label(?mysqli $conn, string $roomKey, string $fallback): string {
    if (!$conn) {
        return $fallback;
    }
    $stmt = $conn->prepare('SELECT room_name FROM rooms WHERE room_key = ? AND enabled = 1 LIMIT 1');
    if (!$stmt) {
        return $fallback;
    }
    $stmt->bind_param('s', $roomKey);
    $label = $fallback;
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $label = trim((string) ($row['room_name'] ?? '')) ?: $fallback;
        }
    }
    $stmt->close();
    return $label;
}

function load_home_schedules(?mysqli $conn, array &$actions, string $now, string $endOfDay): void {
    if (!$conn) {
        return;
    }

    $queries = [
        [
            'sql' => 'SELECT action, setpoint, fan_speed, starting_time FROM airco_schedule WHERE starting_time >= ? AND starting_time <= ? ORDER BY starting_time ASC',
            'section' => 'Cooling',
            'detail' => static function (array $row): ?string {
                $bits = [];
                if ($row['setpoint'] !== null) {
                    $bits[] = $row['setpoint'] . ' °C';
                }
                if (!empty($row['fan_speed'])) {
                    $bits[] = 'Fan ' . $row['fan_speed'];
                }
                return $bits ? implode(' · ', $bits) : null;
            },
        ],
        [
            'sql' => 'SELECT action, setpoint, NULL AS fan_speed, starting_time FROM heater_schedule WHERE starting_time >= ? AND starting_time <= ? ORDER BY starting_time ASC',
            'section' => 'Heating',
            'detail' => static function (array $row): ?string {
                return $row['setpoint'] !== null ? $row['setpoint'] . ' °C' : null;
            },
        ],

        [
            'sql' => 'SELECT s.action, NULL AS setpoint, NULL AS fan_speed, s.starting_time, COALESCE(rd.device_name, s.device_id) AS device_name FROM switch_schedule s LEFT JOIN remote_devices rd ON rd.device_id = s.device_id WHERE s.enabled = 1 AND s.starting_time >= ? AND s.starting_time <= ? ORDER BY s.starting_time ASC',
            'section' => 'Switches',
            'detail' => static function (array $row): ?string {
                return trim((string) ($row['device_name'] ?? '')) ?: null;
            },
        ],
    ];

    foreach ($queries as $query) {
        $stmt = $conn->prepare($query['sql']);
        if (!$stmt) {
            continue;
        }
        $stmt->bind_param('ss', $now, $endOfDay);
        if (!$stmt->execute()) {
            $stmt->close();
            continue;
        }
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            add_action(
                $actions,
                $query['section'],
                normalise_action((string) $row['action']),
                $query['detail']($row),
                (string) $row['starting_time']
            );
        }
        $stmt->close();
    }
}

function load_greenhouse_light_schedules(?mysqli $conn, array &$actions, string $today, string $currentTime, string $sectionLabel): void {
    if (!$conn) {
        return;
    }

    $dayColumns = [
        1 => ['L_on', 'L_off'],
        2 => ['M_on', 'M_off'],
        3 => ['X_on', 'X_off'],
        4 => ['J_on', 'J_off'],
        5 => ['V_on', 'V_off'],
        6 => ['S_on', 'S_off'],
        7 => ['D_on', 'D_off'],
    ];
    [$onColumn, $offColumn] = $dayColumns[(int) date('N')];

    $cropNames = [1 => 'LED 1', 2 => 'LED 2'];
    $nameResult = $conn->query('SELECT name1, name2 FROM current_status WHERE id = 1');
    if ($nameResult && $row = $nameResult->fetch_assoc()) {
        $cropNames[1] = $row['name1'] ?: $cropNames[1];
        $cropNames[2] = $row['name2'] ?: $cropNames[2];
    }

    $sql = "SELECT led, {$onColumn} AS on_time, {$offColumn} AS off_time FROM led_schedule ORDER BY led ASC";
    $result = $conn->query($sql);
    if (!$result) {
        return;
    }

    while ($row = $result->fetch_assoc()) {
        $led = (int) $row['led'];
        $name = $cropNames[$led] ?? "LED {$led}";
        $events = [
            ['time' => $row['on_time'] ?? null, 'title' => "{$name} lights on"],
            ['time' => $row['off_time'] ?? null, 'title' => "{$name} lights off"],
        ];

        foreach ($events as $event) {
            $time = $event['time'];
            if (!$time || $time <= $currentTime) {
                continue;
            }
            add_action(
                $actions,
                $sectionLabel,
                $event['title'],
                'Light schedule',
                "{$today} {$time}"
            );
        }
    }
}

$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$endOfDay = "{$today} 23:59:59";
$currentTime = date('H:i:s');
$actions = [];

$homeConn = connect_db('AP', 'esp32airco', 'home');
$greenhouseConn = connect_db('GH', 'espuser', 'greenhouse');
$greenhouseLabel = room_label($homeConn, 'greenhouse', 'Greenhouse');

load_home_schedules($homeConn, $actions, $now, $endOfDay);
load_greenhouse_light_schedules($greenhouseConn, $actions, $today, $currentTime, $greenhouseLabel);

if ($homeConn) {
    $homeConn->close();
}
if ($greenhouseConn) {
    $greenhouseConn->close();
}

usort($actions, static fn($a, $b) => strcmp($a['startsAt'], $b['startsAt']));

echo json_encode([
    'date' => $today,
    'actions' => $actions,
], JSON_UNESCAPED_UNICODE);
?>
