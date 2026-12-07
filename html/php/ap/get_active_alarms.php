<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

$sql = "
  SELECT
    event_log.device,
    COALESCE(remote_devices.device_name, event_log.device) AS device_name,
    COUNT(*) AS count,
    MAX(event_log.created_at) AS last_time
  FROM event_log
  LEFT JOIN remote_devices ON remote_devices.device_id = event_log.device
  WHERE event_log.event_type = 'ALARM' AND event_log.active = 1
  GROUP BY event_log.device, remote_devices.device_name
  ORDER BY last_time DESC
";
$result = $conn->query($sql);

$alarms = [];
while ($row = $result->fetch_assoc()) {
    $row['count'] = (int) $row['count'];
    $alarms[] = $row;
}

echo json_encode($alarms);
?>
