<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

$limit = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 10;
$stmt = $conn->prepare("
  SELECT
    event_log.id,
    event_log.device,
    COALESCE(remote_devices.device_name, event_log.device) AS device_name,
    event_log.message,
    event_log.active,
    event_log.created_at,
    event_log.acknowledged_at
  FROM event_log
  LEFT JOIN remote_devices ON remote_devices.device_id = event_log.device
  WHERE event_log.event_type = 'ALARM'
  ORDER BY event_log.created_at DESC
  LIMIT ?
");
$stmt->bind_param('i', $limit);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $row['active'] = (int) $row['active'] === 1;
    $history[] = $row;
}

echo json_encode($history);
?>
