<?php
require_once __DIR__ . '/../db.php';

function heater_row(mysqli $conn): array {
    $result = $conn->query("SELECT * FROM heater_status WHERE id = 1 LIMIT 1");
    if (!$result) {
        return [];
    }

    $row = $result->fetch_assoc();
    return $row ?: [];
}

function heater_payload(mysqli $conn): array {
    $row = heater_row($conn);
    $lastSeen = $row['last_seen'] ?? null;
    $lastSeenTimestamp = $lastSeen ? strtotime($lastSeen) : false;
    $ageSeconds = $lastSeenTimestamp ? max(0, time() - $lastSeenTimestamp) : null;
    $controllerOnline = $ageSeconds !== null && $ageSeconds <= 45;

    return [
        'enabled' => isset($row['enabled']) ? ((int) $row['enabled'] === 1) : false,
        'mode' => $row['mode'] ?? 'AUTO',
        'setpoint' => isset($row['setpoint']) ? (float) $row['setpoint'] : null,
        'measuredTemperature' => isset($row['measured_temperature']) ? (float) $row['measured_temperature'] : null,
        'outputState' => $row['output_state'] ?? 'OFF',
        'kp' => isset($row['kp']) ? (float) $row['kp'] : null,
        'ki' => isset($row['ki']) ? (float) $row['ki'] : null,
        'kd' => isset($row['kd']) ? (float) $row['kd'] : null,
        'sampleIntervalSeconds' => isset($row['sample_interval_seconds']) ? (int) $row['sample_interval_seconds'] : 5,
        'lastSeen' => $lastSeen,
        'lastSeenAgeSeconds' => $ageSeconds,
        'controllerOnline' => $controllerOnline,
        'healthLabel' => $controllerOnline ? 'Online' : ($lastSeen ? 'Offline' : 'Awaiting controller'),
    ];
}

function heater_bool($value): ?bool {
    if ($value === null) {
        return null;
    }

    if (is_bool($value)) {
        return $value;
    }

    if (in_array($value, [1, '1', 'true', 'TRUE', 'on', 'ON'], true)) {
        return true;
    }

    if (in_array($value, [0, '0', 'false', 'FALSE', 'off', 'OFF'], true)) {
        return false;
    }

    return null;
}
?>
