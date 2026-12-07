<?php
require_once '../db.php';
header('Content-Type: application/json; charset=utf-8');

/*
  Assignable/SCADA rooms must come from the runtime rooms table, not from
  old home_rooms leftovers. home_rooms is still used as the stable assignment
  table because remote_devices.room_id points to home_rooms.id, but stale
  entries are hidden unless there is a matching enabled runtime room.
*/
$areaKey = strtolower(trim((string) ($_GET['area'] ?? '')));

$sql = "
  SELECT
    hr.id,
    hr.room_key,
    COALESCE(r.room_name, hr.room_name) AS room_name,
    COALESCE(r.sort_order, hr.display_order * 10) AS sort_order,
    hr.display_order,
    a.area_key,
    a.area_name
  FROM home_rooms hr
  INNER JOIN rooms r ON r.room_key = hr.room_key AND r.enabled = 1
  LEFT JOIN areas a ON a.id = COALESCE(r.area_id, hr.area_id)
  WHERE hr.active = 1
    AND hr.room_key <> 'holding_area'
    AND (? = '' OR a.area_key = ?)
  ORDER BY COALESCE(a.sort_order, 9999) ASC,
           a.area_name ASC,
           COALESCE(r.sort_order, hr.display_order * 10) ASC,
           COALESCE(r.room_name, hr.room_name) ASC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Unable to prepare room query']);
  exit;
}

$stmt->bind_param('ss', $areaKey, $areaKey);
if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Unable to load rooms']);
  exit;
}

$result = $stmt->get_result();
$rooms = [];
while ($row = $result->fetch_assoc()) {
  $rooms[] = [
    'id' => (int) $row['id'],
    'room_key' => $row['room_key'],
    'room_name' => $row['room_name'],
    'display_order' => (int) $row['display_order'],
    'area_key' => $row['area_key'],
    'area_name' => $row['area_name'],
  ];
}

$stmt->close();
echo json_encode(['success' => true, 'rooms' => $rooms]);
?>
