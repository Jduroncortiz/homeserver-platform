<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

$sql = "
  SELECT
    rd.id,
    rd.device_id,
    rd.device_name,
    rd.state,
    rd.last_seen,
    rd.type,
    rd.mode,
    rd.device_icon,
    rd.device_type,
    rd.firmware_version,
    rd.wifi_rssi_dbm,
    rd.uptime_seconds,
    rd.free_heap_bytes,
    rd.reset_reason,
    rd.ip_address,
    CASE WHEN hr.id IS NULL THEN NULL ELSE rd.room_id END AS room_id,
    rd.display_order,
    hr.room_key,
    hr.room_name,
    hr.display_order AS room_display_order,
    a.area_key,
    a.area_name,
    TIMESTAMPDIFF(SECOND, rd.last_seen, NOW()) AS last_seen_age_seconds
  FROM remote_devices rd
  LEFT JOIN home_rooms hr ON hr.id = rd.room_id AND hr.active = 1
  LEFT JOIN areas a ON a.id = hr.area_id
  ORDER BY
    CASE WHEN hr.id IS NULL THEN 1 ELSE 0 END,
    hr.display_order ASC,
    rd.display_order ASC,
    rd.device_name ASC,
    rd.device_id ASC,
    rd.id ASC
";
$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load devices']);
    exit;
}

$devices = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int) $row['id'];
    $row['room_id'] = $row['room_id'] === null ? null : (int) $row['room_id'];
    $row['room_display_order'] = $row['room_display_order'] === null ? null : (int) $row['room_display_order'];
    $row['display_order'] = isset($row['display_order']) ? (int) $row['display_order'] : 100;
    $row['last_seen_age_seconds'] = isset($row['last_seen_age_seconds']) ? (int) $row['last_seen_age_seconds'] : null;
    $row['online'] = $row['last_seen_age_seconds'] !== null && $row['last_seen_age_seconds'] <= 90;
    $devices[] = $row;
}

$result->free();
echo json_encode($devices);
?>
