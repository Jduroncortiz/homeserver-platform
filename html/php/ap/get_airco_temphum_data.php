<?php
require_once '../db.php';

header('Content-Type: application/json');

$data = [];
$utcZone = new DateTimeZone('UTC');
$localZone = new DateTimeZone('Europe/Brussels');
$nowUtc = new DateTimeImmutable('now', $utcZone);
$startUtc = $nowUtc->sub(new DateInterval('PT12H'));
$endUtc = $nowUtc;

$hours = filter_input(INPUT_GET, 'hours', FILTER_VALIDATE_INT);
if ($hours !== false && in_array($hours, [6, 12, 24, 72, 168], true)) {
    $startUtc = $nowUtc->sub(new DateInterval('PT' . $hours . 'H'));
}

$customStart = $_GET['start'] ?? null;
$customEnd = $_GET['end'] ?? null;
if ($customStart && $customEnd) {
    try {
        $startLocal = new DateTimeImmutable($customStart, $localZone);
        $endLocal = new DateTimeImmutable($customEnd, $localZone);
        if ($startLocal < $endLocal) {
            $startUtc = $startLocal->setTimezone($utcZone);
            $endUtc = $endLocal->setTimezone($utcZone);
        }
    } catch (Exception $error) {
        // Invalid custom input falls back to the default interval.
    }
}

$stmt = $conn->prepare(
    "SELECT time_stamp, tempLiving, humLiving, tempRoom, humRoom, tempOutside, weather, solarIntensity, tadoInsideTimestamp, tadoWeatherTimestamp
     FROM airco_temphum
     WHERE time_stamp BETWEEN ? AND ?
     ORDER BY time_stamp ASC"
);
$startParam = $startUtc->format('Y-m-d H:i:s');
$endParam = $endUtc->format('Y-m-d H:i:s');
$stmt->bind_param('ss', $startParam, $endParam);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    if (!empty($row['time_stamp'])) {
        $localTime = (new DateTimeImmutable($row['time_stamp'], $utcZone))->setTimezone($localZone);
        $row['time_stamp_local'] = $localTime->format('Y-m-d H:i:s');
        $row['time_label'] = $localTime->format('H:i');
    }
    $data[] = $row;
}

echo json_encode($data);
?>
