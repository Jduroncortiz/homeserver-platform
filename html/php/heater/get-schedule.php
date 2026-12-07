<?php
date_default_timezone_set('Europe/Brussels');
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

$now = date('Y-m-d H:i:s');
$stmt = $conn->prepare(
    'SELECT id, action, setpoint, starting_time
     FROM heater_schedule
     WHERE starting_time > ?
     ORDER BY starting_time ASC'
);
$stmt->bind_param('s', $now);
$stmt->execute();
$result = $stmt->get_result();

$schedules = [];
while ($row = $result->fetch_assoc()) {
    $schedules[] = $row;
}

echo json_encode($schedules);
?>
