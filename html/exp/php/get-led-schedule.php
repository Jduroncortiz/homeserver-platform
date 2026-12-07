<?php
header('Content-Type: application/json');
require 'db.php';

if (!isset($_GET['led']) || !is_numeric($_GET['led'])) {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid LED ID']);
  exit;
}

$led = intval($_GET['led']);

$sql = "SELECT * FROM led_schedule WHERE led = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $led);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  http_response_code(404);
  echo json_encode(['error' => 'No schedule found']);
  exit;
}

$row = $result->fetch_assoc();
echo json_encode($row);

$stmt->close();
$conn->close();
?>
