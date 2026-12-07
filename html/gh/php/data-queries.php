<?php
require_once 'db.php';

function greenhouse_local_to_utc(string $timestamp): string {
    $localZone = new DateTimeZone('Europe/Brussels');
    $utcZone = new DateTimeZone('UTC');
    return (new DateTimeImmutable($timestamp, $localZone))
        ->setTimezone($utcZone)
        ->format('Y-m-d H:i:s');
}

function greenhouse_utc_to_local(?string $timestamp): ?string {
    if (!$timestamp) {
        return $timestamp;
    }

    $utcZone = new DateTimeZone('UTC');
    $localZone = new DateTimeZone('Europe/Brussels');
    return (new DateTimeImmutable($timestamp, $utcZone))
        ->setTimezone($localZone)
        ->format('Y-m-d H:i:s');
}

/**
 * Fetch latest N readings
 */
function getLatestSensorData($limit = 20) {
    global $conn;

    $query = "SELECT * FROM (SELECT * FROM sensor_readings ORDER BY timestamp DESC LIMIT ?) as foo ORDER BY foo.timestamp ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
    // Debugging: Print out the row to see its structure

    $data[] = [
      'timestamp' => greenhouse_utc_to_local($row['timestamp']),
      'temp1' => $row['dht1_temp'],
      'hum1' => $row['dht1_humidity'],
      'analog1' => $row['analog1'],
      'temp2' => $row['dht2_temp'],
      'hum2' => $row['dht2_humidity'],
      'analog2' => $row['analog2'],
      'analog3' => $row['analog3']
    ];
    }



    return $data;
}

/**
 * Fetch readings in a specific time range and for selected parameters
 */

function getSensorDataByRange($start, $end, $columns = ['*']) {
    global $conn;

    $validColumns = [
        'timestamp', 'dht1_temp', 'dht1_humidity', 'analog1',
        'dht2_temp', 'dht2_humidity', 'analog2', 'analog3'
    ];

    // If '*' is requested, select all columns
    if (in_array('*', $columns)) {
        $safeColumns = $validColumns;
    } else {
        $safeColumns = array_intersect($columns, $validColumns);

        // Always include timestamp for plotting
        if (!in_array('timestamp', $safeColumns)) {
            array_unshift($safeColumns, 'timestamp');
        }

        // Fallback: if no valid columns provided, select everything
        if (empty($safeColumns)) {
            $safeColumns = $validColumns;
        }
    }

    $columnsString = implode(", ", $safeColumns);

    $query = "SELECT $columnsString FROM sensor_readings WHERE timestamp BETWEEN ? AND ? ORDER BY timestamp ASC";
    $stmt = $conn->prepare($query);
    $startUtc = greenhouse_local_to_utc($start);
    $endUtc = greenhouse_local_to_utc($end);
    $stmt->bind_param("ss", $startUtc, $endUtc);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        if (isset($row['timestamp'])) {
            $row['timestamp'] = greenhouse_utc_to_local($row['timestamp']);
        }
        $data[] = $row; // Just return exactly what you queried
    }

    return $data;
}



?>
