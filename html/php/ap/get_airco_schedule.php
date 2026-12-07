<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set('Europe/Brussels');

require_once '../db.php';

header('Content-Type: application/json');

$now = date('Y-m-d H:i:s');
$sql = "SELECT id, action, setpoint, fan_speed, starting_time FROM airco_schedule WHERE starting_time > ? ORDER BY starting_time ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $now);
$stmt->execute();
$result = $stmt->get_result();

$schedules = [];
while ($row = $result->fetch_assoc()) {
    $schedules[] = $row;
}

echo json_encode($schedules);
?>
