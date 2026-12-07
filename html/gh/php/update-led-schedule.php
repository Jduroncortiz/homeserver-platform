<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../php/system/admin-guard.php';
require_homeserver_admin();
require 'db.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['led']) || !is_numeric($input['led'])) {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid LED ID']);
  exit;
}

$led = intval($input['led']);
$days = ['L','M','X','J','V','S','D'];

$columns = [];
$values = [];

foreach ($days as $day) {
  $onKey = "{$day}_on";
  $offKey = "{$day}_off";
  if (!isset($input[$onKey]) || !isset($input[$offKey])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing schedule data']);
    exit;
  }
  $columns[] = "{$day}_on = ?";
  $columns[] = "{$day}_off = ?";
  $values[] = $input[$onKey];
  $values[] = $input[$offKey];
}

// Build query
$sql = "UPDATE led_schedule SET " . implode(", ", $columns) . " WHERE led = ?";
$values[] = $led;

$stmt = $conn->prepare($sql);
$types = str_repeat('s', count($values) - 1) . 'i';
$stmt->bind_param($types, ...$values);

if ($stmt->execute()) {
  echo json_encode(['success' => true]);
} else {
  http_response_code(500);
  echo json_encode(['error' => 'Failed to update schedule']);
}

$stmt->close();
$conn->close();
?>
